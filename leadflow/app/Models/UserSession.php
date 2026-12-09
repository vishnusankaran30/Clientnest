<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A row of the "sessions" table, written by Laravel when SESSION_DRIVER=database.
 * Deleting a row signs that browser out.
 */
class UserSession extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'string';

    public function getTable(): string
    {
        return config('session.table', 'sessions');
    }

    public function getConnectionName(): ?string
    {
        return config('session.connection');
    }

    public function lastActiveAt(): Carbon
    {
        return Carbon::createFromTimestamp($this->last_activity);
    }

    /**
     * A "query scope": reusable query, called as UserSession::query()->activeFor($user).
     * Expired rows can linger until Laravel cleans them up, so filter them out.
     */
    #[Scope]
    protected function activeFor(Builder $query, User $user): void
    {
        $query->where('user_id', $user->id)
            ->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime'))->timestamp)
            ->orderByDesc('last_activity');
    }
}
