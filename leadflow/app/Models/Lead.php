<?php

namespace App\Models;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

// company_id, assigned_to and source are NOT fillable: LeadService decides them.
#[Fillable(['name', 'email', 'phone', 'status', 'value'])]
class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use HasFactory;
    use SoftDeletes;

    /** Defaults for a new model, matching the database defaults. */
    protected $attributes = [
        'source' => 'manual',
        'status' => 'new',
        'value' => 0,
    ];

    /**
     * Digits only, keeping the last 10, so "+91 98765-43210" and "9876543210" match.
     */
    public static function normalizePhone(?string $phone): ?string
    {
        $digits = (string) preg_replace('/\D/', '', (string) $phone);

        return $digits === '' ? null : substr($digits, -10);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => LeadSource::class,
            'status' => LeadStatus::class,
            'value' => 'decimal:2',
        ];
    }

    public function isConverted(): bool
    {
        return $this->status === LeadStatus::Converted;
    }

    /** A "mutator": setting phone also keeps phone_normalized in step. */
    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $value) => [
            'phone' => $value,
            'phone_normalized' => self::normalizePhone($value),
        ]);
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return HasMany<ActivityLog, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    /**
     * @return MorphMany<Note, $this>
     */
    public function notes(): MorphMany
    {
        return $this->morphMany(Note::class, 'notable');
    }

    /**
     * @return MorphMany<FollowUp, $this>
     */
    public function followUps(): MorphMany
    {
        return $this->morphMany(FollowUp::class, 'followable');
    }

    public function callLogs(): MorphMany
    {
        return $this->morphMany(CallLog::class, 'callable');
    }

    public function meetings(): MorphMany
    {
        return $this->morphMany(Meeting::class, 'meetable');
    }

    /** The customer this lead was converted into. customer_id is never fillable. */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * THE rule for who sees what. Every list, count or export must start here.
     * Admins see their company's leads; sales users only those assigned to them.
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $query->where('company_id', $user->company_id);

        if (! $user->isAdmin()) {
            $query->where('assigned_to', $user->id);
        }
    }

    /**
     * Apply the list filters. Expects values validated by FilterLeadsRequest.
     *
     * @param  array<string, mixed>  $filters
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['search'] ?? null, function (Builder $query, string $term) {
                // Grouped in a closure so these ORs cannot escape visibleTo().
                $query->where(function (Builder $query) use ($term) {
                    // whereLike is case-insensitive on every driver (ILIKE on PostgreSQL).
                    $query->whereLike('name', "%{$term}%")
                        ->orWhereLike('email', "%{$term}%")
                        ->orWhereLike('phone', "%{$term}%");

                    if (preg_match('/^[\d\s+\-().]{4,}$/', $term)) {
                        $query->orWhereLike('phone_normalized', '%'.self::normalizePhone($term).'%');
                    }
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['source'] ?? null, fn (Builder $q, string $source) => $q->where('source', $source))
            ->when($filters['assigned_to'] ?? null, fn (Builder $q, string $id) => $id === 'unassigned'
                ? $q->whereNull('assigned_to')
                : $q->where('assigned_to', (int) $id))
            ->when($filters['from'] ?? null, fn (Builder $q, string $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $q, string $date) => $q->whereDate('created_at', '<=', $date));
    }
}
