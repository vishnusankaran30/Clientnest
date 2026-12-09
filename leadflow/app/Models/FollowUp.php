<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['title', 'due_at'])]
class FollowUp extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * The lead or customer this belongs to.
     */
    public function followable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** "leads" or "customers": the first part of the route names for this follow-up. */
    public function routePrefix(): string
    {
        return $this->followable_type === 'customer' ? 'customers' : 'leads';
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    public function isOverdue(): bool
    {
        return ! $this->isCompleted() && $this->due_at->lt(today());
    }

    /** Only follow-ups on records the user may see (also hides deleted ones). */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $query->whereHasMorph('followable', [Lead::class, Customer::class], fn (Builder $subject) => $subject->visibleTo($user));
    }

    /** Not done, due any time today (app timezone). */
    #[Scope]
    protected function dueToday(Builder $query): void
    {
        $query->whereNull('completed_at')->whereBetween('due_at', [today(), today()->endOfDay()]);
    }

    /** Not done, due before today. */
    #[Scope]
    protected function overdue(Builder $query): void
    {
        $query->whereNull('completed_at')->where('due_at', '<', today());
    }
}
