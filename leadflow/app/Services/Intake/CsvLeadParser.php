<?php

namespace App\Services\Intake;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Services\Leads\LeadDuplicateFinder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Reads and checks a lead CSV. Used twice: for the preview, and again by the
 * import job (data may have changed in between).
 */
class CsvLeadParser
{
    public const MAX_ROWS = 1000;

    private const COLUMNS = ['name', 'email', 'phone', 'status', 'value'];

    public function __construct(private readonly LeadDuplicateFinder $duplicates)
    {
    }

    /**
     * @return array{valid: list<array<string, mixed>>, errors: list<array{line: int, message: string}>}
     *
     * @throws ValidationException when the file as a whole is unusable
     */
    public function parse(string $contents, int $companyId): array
    {
        if (! mb_check_encoding($contents, 'UTF-8')) {
            $this->reject('The file is not UTF-8. In Excel, save it as "CSV UTF-8".');
        }

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, preg_replace('/^\xEF\xBB\xBF/', '', $contents)); // drop Excel's byte order mark
        rewind($handle);

        $header = array_map(fn ($h) => Str::lower(trim((string) $h)), fgetcsv($handle, escape: '') ?: []);

        if (! in_array('name', $header, true) || array_intersect(['email', 'phone'], $header) === []) {
            $this->reject('The first line must name the columns, including "name" and "email" or "phone".');
        }

        $valid = [];
        $errors = [];
        $seen = [];
        $line = 1;
        $rows = 0;

        while (($cells = fgetcsv($handle, escape: '')) !== false) {
            $line++;

            if ($cells === [null]) {
                continue; // blank line
            }

            if (++$rows > self::MAX_ROWS) {
                $this->reject('The file has more than '.self::MAX_ROWS.' rows. Split it into smaller files.');
            }

            $row = $this->toRow($header, $cells);
            $message = $this->check($row) ?? $this->duplicateMessage($row, $companyId, $seen);

            if ($message === null) {
                $valid[] = $row;
            } else {
                $errors[] = ['line' => $line, 'message' => $message];
            }
        }

        fclose($handle);

        return ['valid' => $valid, 'errors' => $errors];
    }

    /**
     * @param  list<string>  $header
     * @param  list<string|null>  $cells
     * @return array<string, mixed>
     */
    private function toRow(array $header, array $cells): array
    {
        $row = [];

        foreach (self::COLUMNS as $column) {
            $index = array_search($column, $header, true);
            $value = $index === false ? '' : trim((string) ($cells[$index] ?? ''));
            // Undo the apostrophe our export adds to formula-like values.
            $value = (string) preg_replace("/^'(?=[=+\-@])/", '', $value);
            $row[$column] = $value === '' ? null : $value;
        }

        $row['email'] = $row['email'] === null ? null : Str::lower($row['email']);
        $row['status'] = Str::lower($row['status'] ?? LeadStatus::New->value);

        return $row;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function check(array $row): ?string
    {
        $validator = Validator::make($row, LeadFields::rules() + ['status' => [Rule::enum(LeadStatus::class)->except(LeadStatus::Converted)]]);

        return $validator->fails() ? implode(' ', $validator->errors()->all()) : null;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, true>  $seen  contacts already accepted from this file
     */
    private function duplicateMessage(array $row, int $companyId, array &$seen): ?string
    {
        $keys = [];

        foreach (['email', 'phone'] as $field) {
            $value = $field === 'phone' ? Lead::normalizePhone($row['phone']) : $row['email'];

            if ($value === null) {
                continue;
            }

            if (isset($seen["$field:$value"])) {
                return "Duplicate {$field} within this file.";
            }

            if ($this->duplicates->find($companyId, $field, $row[$field])) {
                return "A lead with this {$field} already exists.";
            }

            $keys["$field:$value"] = true;
        }

        $seen += $keys;

        return null;
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
