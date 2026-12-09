<?php

namespace Database\Factories;

use App\Enums\DealStatus;
use App\Models\Customer;
use App\Models\Deal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Deal>
 */
class DealFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'company_id' => fn (array $attributes) => Customer::findOrFail($attributes['customer_id'])->company_id,
            'title' => ucfirst(fake()->words(3, true)),
            'amount' => fake()->numberBetween(10, 500) * 1000,
            'status' => DealStatus::Open,
            'expected_close_date' => today()->addDays(fake()->numberBetween(5, 60)),
        ];
    }

    public function won(): static
    {
        return $this->state(fn () => ['status' => DealStatus::Won, 'closed_at' => now()]);
    }
}
