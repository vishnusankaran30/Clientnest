<?php

namespace Tests\Feature\Leads;

use App\Enums\LeadStatus;
use App\Models\ActivityLog;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PipelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_board_shows_only_visible_leads(): void
    {
        $sales = User::factory()->create();
        Lead::factory()->assignedTo($sales)->create(['name' => 'Mine Card']);
        Lead::factory()->create(['company_id' => $sales->company_id, 'name' => 'Unassigned Card']);
        Lead::factory()->create(['name' => 'Foreign Card']);

        $this->actingAs($sales)->get('/pipeline')
            ->assertOk()
            ->assertSee('Mine Card')
            ->assertDontSee('Unassigned Card')
            ->assertDontSee('Foreign Card');
    }

    public function test_status_change_is_saved_and_logged(): void
    {
        $sales = User::factory()->create();
        $lead = Lead::factory()->assignedTo($sales)->create(['status' => 'new', 'value' => 250]);

        $this->actingAs($sales)->patchJson("/leads/{$lead->id}/status", ['status' => 'won'])
            ->assertOk()
            ->assertJsonPath('status', 'won')
            ->assertJsonPath('columns.won.count', 1)
            ->assertJsonPath('columns.won.total', 250)
            ->assertJsonPath('columns.new.count', 0);

        $this->assertSame(LeadStatus::Won, $lead->fresh()->status);

        $log = ActivityLog::sole();
        $this->assertSame($sales->id, $log->user_id);
        $this->assertSame($lead->id, $log->lead_id);
        $this->assertSame(['from' => 'new', 'to' => 'won'], $log->properties);
    }

    public function test_same_status_is_not_logged(): void
    {
        $admin = User::factory()->admin()->create();
        $lead = Lead::factory()->create(['company_id' => $admin->company_id, 'status' => 'new']);

        $this->actingAs($admin)->patchJson("/leads/{$lead->id}/status", ['status' => 'new'])->assertOk();

        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_status_change_from_the_edit_form_is_logged_too(): void
    {
        $admin = User::factory()->admin()->create();
        $lead = Lead::factory()->create(['company_id' => $admin->company_id, 'status' => 'new']);

        $this->actingAs($admin)->put("/leads/{$lead->id}", [
            'name' => $lead->name,
            'email' => $lead->email,
            'phone' => $lead->phone,
            'value' => '10',
            'status' => 'contacted',
        ])->assertSessionHasNoErrors();

        $this->assertSame(['from' => 'new', 'to' => 'contacted'], ActivityLog::sole()->properties);
    }

    public function test_hidden_leads_cannot_be_moved_and_bad_status_is_rejected(): void
    {
        $sales = User::factory()->create();
        $mine = Lead::factory()->assignedTo($sales)->create(['status' => 'new']);
        $foreign = Lead::factory()->create(['status' => 'new']);
        $this->actingAs($sales);

        $this->patchJson("/leads/{$foreign->id}/status", ['status' => 'won'])->assertNotFound();
        $this->patchJson("/leads/{$mine->id}/status", ['status' => 'nope'])->assertUnprocessable();

        $this->assertSame(LeadStatus::New, $foreign->fresh()->status);
        $this->assertDatabaseCount('activity_logs', 0);
    }
}
