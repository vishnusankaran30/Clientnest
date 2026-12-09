<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Observers\PaymentObserver;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy(PaymentObserver::class)]
#[Fillable(['amount', 'due_date', 'paid_on', 'method', 'reference', 'status'])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    protected $attributes = ['status' => 'pending'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'amount' => 'decimal:2',
            'due_date' => 'date',
            'paid_on' => 'date',
        ];
    }

    /** Admins see the company's payments; sales users only those of customers they own. */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $query->where('payments.company_id', $user->company_id);

        if (! $user->isAdmin()) {
            $query->whereHas('deal.customer', fn (Builder $customer) => $customer->where('owner_id', $user->id));
        }
    }

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }
}
