<?php

namespace Database\Factories;

use App\Enums\CustomerStatus;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => fake()->name(),
            'company_name' => fake()->company(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('9#########'),
            'city' => fake()->city(),
            'tags' => [],
            'status' => CustomerStatus::Active,
        ];
    }

    /** A customer of this user's company, owned by them. */
    public function ownedBy(User $user): static
    {
        return $this->state(fn () => ['company_id' => $user->company_id, 'owner_id' => $user->id]);
    }
}
