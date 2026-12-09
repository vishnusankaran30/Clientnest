<?php

namespace App\Services\Leads;

use App\Models\Lead;

/**
 * Finds an existing lead in the same company with the same email or phone.
 * Soft-deleted leads do not count. Reused by import and webhook in Phase 10.
 */
class LeadDuplicateFinder
{
    public function find(int $companyId, string $field, ?string $value, ?int $ignoreId = null): ?Lead
    {
        $column = $field === 'phone' ? 'phone_normalized' : 'email';
        $value = $field === 'phone' ? Lead::normalizePhone($value) : $value;

        if (blank($value)) {
            return null;
        }

        return Lead::query()
            ->where('company_id', $companyId)
            ->where($column, $value)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->first();
    }
}
