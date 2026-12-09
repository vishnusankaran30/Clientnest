<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Deal;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'deal_id' => Deal::factory(),
            'company_id' => fn (array $attributes) => Deal::findOrFail($attributes['deal_id'])->company_id,
            'amount' => fake()->numberBetween(1, 100) * 1000,
            'due_date' => today()->addDays(15),
            'status' => PaymentStatus::Pending,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn () => [
            'status' => PaymentStatus::Paid,
            'paid_on' => today(),
            'method' => 'bank_transfer',
        ]);
    }
}
