<?php

namespace Database\Factories;

use App\Enums\MeetingStatus;
use App\Models\Lead;
use App\Models\Meeting;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Meeting>
 */
class MeetingFactory extends Factory
{
    /**
     * Attach it to a record with ->for($lead, 'meetable').
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'meetable_type' => 'lead',
            'meetable_id' => Lead::factory(),
            'company_id' => fn (array $attributes) => Relation::getMorphedModel($attributes['meetable_type'])::findOrFail($attributes['meetable_id'])->company_id,
            'title' => 'Meeting: '.fake()->words(2, true),
            'scheduled_at' => now()->addDays(2),
            'duration_minutes' => 30,
            'meeting_link' => 'https://meet.jit.si/ClientNest-'.Str::random(32),
            'status' => MeetingStatus::Scheduled,
        ];
    }
}
