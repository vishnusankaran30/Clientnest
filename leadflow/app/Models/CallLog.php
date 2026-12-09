<?php

namespace App\Models;

use App\Enums\CallChannel;
use App\Enums\CallDirection;
use App\Enums\CallOutcome;
use Database\Factories\CallLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['phone', 'channel', 'direction', 'outcome', 'duration_seconds', 'notes', 'started_at'])]
class CallLog extends Model
{
    /** @use HasFactory<CallLogFactory> */
    use HasFactory;

    protected $attributes = ['direction' => 'outgoing'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => CallChannel::class,
            'direction' => CallDirection::class,
            'outcome' => CallOutcome::class,
            'duration_seconds' => 'integer',
            'started_at' => 'datetime',
        ];
    }

    /** The lead or customer that was contacted. */
    public function callable(): MorphTo
    {
        return $this->morphTo();
    }

    /** Admins see the company's logs; sales users only the ones they made. */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $query->where('company_id', $user->company_id);

        if (! $user->isAdmin()) {
            $query->where('user_id', $user->id);
        }
    }

    /**
     * Expects values validated by FilterCallsRequest.
     *
     * @param  array<string, mixed>  $filters
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['user_id'] ?? null, fn (Builder $q, string|int $id) => $q->where('user_id', (int) $id))
            ->when($filters['channel'] ?? null, fn (Builder $q, string $channel) => $q->where('channel', $channel))
            ->when($filters['outcome'] ?? null, fn (Builder $q, string $outcome) => $q->where('outcome', $outcome))
            ->when($filters['from'] ?? null, fn (Builder $q, string $date) => $q->whereDate('started_at', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $q, string $date) => $q->whereDate('started_at', '<=', $date));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
