<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\User;
use App\Services\Dashboard\DashboardStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_numbers_are_correct_and_scoped(): void
    {
        $this->travelTo('2026-06-17 12:00:00'); // a Wednesday
        $admin = User::factory()->admin()->create();
        $sales = User::factory()->create(['company_id' => $admin->company_id]);
        $mine = fn (array $attributes) => Lead::factory()->assignedTo($sales)->create($attributes);

        $mine(['status' => 'won', 'source' => 'website', 'value' => 1000, 'created_at' => '2026-06-16']);
        $mine(['status' => 'new', 'source' => 'website', 'value' => 50, 'created_at' => '2026-06-01']);
        Lead::factory()->create([
            'company_id' => $admin->company_id, 'status' => 'won', 'source' => 'import',
            'value' => 500, 'created_at' => '2025-07-10',
        ]);
        Lead::factory()->create(['status' => 'won', 'value' => 9999]); // another company
        $mine(['status' => 'won', 'value' => 777])->delete(); // deleted leads do not count

        $stats = new DashboardStats();

        $this->assertSame(
            ['total' => 3, 'new_this_week' => 1, 'conversion_rate' => 66.7, 'won_value' => 1500.0],
            $stats->cards($admin),
        );
        $this->assertSame(
            ['total' => 2, 'new_this_week' => 1, 'conversion_rate' => 50.0, 'won_value' => 1000.0],
            $stats->cards($sales),
        );
        $this->assertSame([0, 2, 1, 0], $stats->bySource($admin)['values']);
        $this->assertSame([1, 0, 0, 2, 0, 0], $stats->byStatus($admin)['values']);

        $months = $stats->perMonth($admin);
        $this->assertCount(12, $months['values']);
        $this->assertSame(['Jul 2025', 'Jun 2026'], [$months['labels'][0], $months['labels'][11]]);
        $this->assertSame([1, 2], [$months['values'][0], $months['values'][11]]);

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('66.7%')
            ->assertSee('1,500.00')
            ->assertSee('data-chart="pie"', false);
    }

    public function test_empty_dashboard_renders(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')
            ->assertOk()
            ->assertSee('No leads to chart yet.')
            ->assertDontSee('data-chart', false);
    }
}
