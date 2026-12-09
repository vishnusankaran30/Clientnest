<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\CustomerContact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerContact>
 */
class CustomerContactFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            // Always the same company as the customer.
            'company_id' => fn (array $attributes) => Customer::findOrFail($attributes['customer_id'])->company_id,
            'name' => fake()->name(),
            'designation' => fake()->jobTitle(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->numerify('9#########'),
            'is_primary' => false,
        ];
    }
}
