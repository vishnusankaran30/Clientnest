<?php

namespace Database\Factories;

use App\Enums\CallChannel;
use App\Enums\CallDirection;
use App\Enums\CallOutcome;
use App\Models\CallLog;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CallLog>
 */
class CallLogFactory extends Factory
{
    /**
     * Attach it to a record with ->for($lead, 'callable').
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'callable_type' => 'lead',
            'callable_id' => Lead::factory(),
            'company_id' => fn (array $attributes) => Relation::getMorphedModel($attributes['callable_type'])::findOrFail($attributes['callable_id'])->company_id,
            'phone' => '+91'.fake()->numerify('9#########'),
            'channel' => CallChannel::Phone,
            'direction' => CallDirection::Outgoing,
            'outcome' => fake()->randomElement(CallOutcome::cases()),
            'duration_seconds' => fake()->numberBetween(0, 900),
            'started_at' => now(),
        ];
    }
}
