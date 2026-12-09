<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * History of what happened to a lead or customer. Rows are only ever added.
 * Nothing is mass assignable: services set each column themselves.
 */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    public const STATUS_CHANGED = 'status_changed';

    public const CONVERTED = 'converted';

    public const CUSTOMER_EVENT = 'customer_event';

    /** Calls, WhatsApp and meetings, on a lead or a customer. */
    public const COMMUNICATION = 'communication';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Lead, $this>
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
