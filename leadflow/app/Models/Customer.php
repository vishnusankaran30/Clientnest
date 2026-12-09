<?php

namespace App\Models;

use App\Enums\CustomerStatus;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

// company_id, lead_id, owner_id and lifetime_value are set by services, never by a request.
#[Fillable(['name', 'company_name', 'email', 'phone', 'gst_number', 'address', 'city', 'tags', 'status'])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;
    use SoftDeletes;

    protected $attributes = [
        'status' => 'active',
        'lifetime_value' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CustomerStatus::class,
            'tags' => 'array',
            'lifetime_value' => 'decimal:2',
        ];
    }

    /** Admins see their company's customers; sales users only those they own. */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $query->where('company_id', $user->company_id);

        if (! $user->isAdmin()) {
            $query->where('owner_id', $user->id);
        }
    }

    /**
     * List filters. Expects values validated by FilterCustomersRequest.
     *
     * @param  array<string, mixed>  $filters
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['search'] ?? null, function (Builder $query, string $term) {
                // Grouped, so these ORs cannot escape visibleTo().
                $query->where(function (Builder $query) use ($term) {
                    foreach (['name', 'company_name', 'email', 'phone', 'gst_number'] as $column) {
                        $query->orWhereLike($column, "%{$term}%"); // ILIKE on PostgreSQL
                    }
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['tag'] ?? null, fn (Builder $q, string $tag) => $q->whereJsonContains('tags', $tag))
            ->when($filters['city'] ?? null, fn (Builder $q, string $city) => $q->where('city', $city))
            ->when($filters['owner_id'] ?? null, fn (Builder $q, string|int $id) => $q->where('owner_id', (int) $id));
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** The lead this customer was converted from, if any. */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(CustomerContact::class);
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }

    /** Payments hang off deals; this reaches them in one step. */
    public function payments(): HasManyThrough
    {
        return $this->hasManyThrough(Payment::class, Deal::class);
    }

    public function notes(): MorphMany
    {
        return $this->morphMany(Note::class, 'notable');
    }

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
}
