<?php

namespace Tests\Feature\Leads;

use App\Enums\LeadSource;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $sales;

    private User $otherSales;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->sales = User::factory()->create(['company_id' => $this->admin->company_id]);
        $this->otherSales = User::factory()->create(['company_id' => $this->admin->company_id]);
    }

    public function test_sales_user_sees_only_assigned_leads_and_admin_sees_the_company(): void
    {
        Lead::factory()->assignedTo($this->sales)->create(['name' => 'Mine Lead']);
        Lead::factory()->assignedTo($this->otherSales)->create(['name' => 'Colleague Lead']);
        Lead::factory()->create(['name' => 'Foreign Lead']);

        $this->actingAs($this->sales)->get('/leads')
            ->assertSee('Mine Lead')->assertDontSee('Colleague Lead')->assertDontSee('Foreign Lead');
        $this->actingAs($this->admin)->get('/leads')
            ->assertSee('Mine Lead')->assertSee('Colleague Lead')->assertDontSee('Foreign Lead');
    }

    public function test_hidden_leads_cannot_be_read_changed_or_deleted(): void
    {
        $colleagues = Lead::factory()->assignedTo($this->otherSales)->create();
        $foreign = Lead::factory()->create();

        foreach ([[$this->sales, $colleagues], [$this->sales, $foreign], [$this->admin, $foreign]] as [$user, $lead]) {
            $this->actingAs($user);
            $this->get("/leads/{$lead->id}")->assertNotFound();
            $this->get("/leads/{$lead->id}/edit")->assertNotFound();
            $this->put("/leads/{$lead->id}", $this->payload())->assertNotFound();
            $this->delete("/leads/{$lead->id}")->assertNotFound();
        }

        $this->assertNotSoftDeleted($colleagues);
        $this->assertSame($foreign->name, $foreign->fresh()->name);
    }

    public function test_search_cannot_reveal_other_peoples_leads(): void
    {
        Lead::factory()->assignedTo($this->otherSales)->create(['name' => 'Zebra Secret']);

        $this->actingAs($this->sales)->get('/leads?search=Zebra&assigned_to='.$this->otherSales->id)
            ->assertOk()->assertDontSee('Zebra Secret');
    }

    public function test_sales_user_creates_a_lead_for_themselves_only(): void
    {
        $this->actingAs($this->sales)->post('/leads', $this->payload([
            'assigned_to' => $this->otherSales->id,
            'company_id' => 999,
            'source' => 'webhook',
        ]))->assertSessionHasNoErrors();

        $lead = Lead::sole();
        $this->assertSame($this->sales->id, $lead->assigned_to);
        $this->assertSame($this->sales->company_id, $lead->company_id);
        $this->assertSame(LeadSource::Manual, $lead->source);
    }

    public function test_admin_cannot_assign_to_another_company_or_a_deactivated_user(): void
    {
        $this->otherSales->deactivated_at = now();
        $this->otherSales->save();
        $this->actingAs($this->admin);

        foreach ([User::factory()->create()->id, $this->otherSales->id] as $id) {
            $this->post('/leads', $this->payload(['assigned_to' => $id]))->assertSessionHasErrors('assigned_to');
        }

        $this->assertDatabaseCount('leads', 0);
    }

    public function test_duplicates_are_blocked_by_email_or_phone_within_a_company(): void
    {
        Lead::factory()->assignedTo($this->otherSales)->create([
            'name' => 'Hidden Name', 'email' => 'a@example.com', 'phone' => '9876543210',
        ]);

        $this->actingAs($this->sales)
            ->post('/leads', $this->payload(['email' => 'A@Example.com', 'phone' => '+91 98765-43210']))
            ->assertSessionHasErrors([
                'email' => 'A lead with this email already exists.', // no name: not their lead
                'phone' => 'A lead with this phone already exists.',
            ]);

        // Another company may hold the same contact.
        $this->actingAs(User::factory()->admin()->create())
            ->post('/leads', $this->payload(['email' => 'a@example.com', 'phone' => '9876543210']))
            ->assertSessionHasNoErrors();
    }

    public function test_updating_a_lead_does_not_flag_itself_as_duplicate(): void
    {
        $lead = Lead::factory()->assignedTo($this->sales)->create(['email' => 'a@example.com']);

        $this->actingAs($this->sales)
            ->put("/leads/{$lead->id}", $this->payload(['email' => 'a@example.com', 'phone' => $lead->phone, 'status' => 'won']))
            ->assertSessionHasNoErrors();

        $this->assertSame('won', $lead->fresh()->status->value);
        $this->assertSame($this->sales->id, $lead->fresh()->assigned_to);
    }

    public function test_email_or_phone_is_required(): void
    {
        $this->actingAs($this->admin)->post('/leads', $this->payload(['email' => '', 'phone' => '']))
            ->assertSessionHasErrors(['email', 'phone']);
    }

    public function test_only_admin_can_delete_and_delete_is_soft(): void
    {
        $lead = Lead::factory()->assignedTo($this->sales)->create();

        $this->actingAs($this->sales)->delete("/leads/{$lead->id}")->assertForbidden();
        $this->actingAs($this->admin)->delete("/leads/{$lead->id}")->assertRedirect(route('leads.index'));

        $this->assertSoftDeleted($lead);
    }

    public function test_filters(): void
    {
        Lead::factory()->assignedTo($this->sales)->create([
            'name' => 'Alpha', 'status' => 'won', 'source' => 'website', 'created_at' => '2026-01-10',
        ]);
        Lead::factory()->create([
            'company_id' => $this->admin->company_id,
            'name' => 'Bravo', 'status' => 'new', 'source' => 'import', 'created_at' => '2026-03-10',
        ]);
        $this->actingAs($this->admin);

        $queries = [
            'status=won' => ['Alpha', 'Bravo'],
            'source=import' => ['Bravo', 'Alpha'],
            'assigned_to=unassigned' => ['Bravo', 'Alpha'],
            'assigned_to='.$this->sales->id => ['Alpha', 'Bravo'],
            'from=2026-02-01' => ['Bravo', 'Alpha'],
            'to=2026-02-01' => ['Alpha', 'Bravo'],
            'search=alph' => ['Alpha', 'Bravo'],
        ];

        foreach ($queries as $query => [$shown, $hidden]) {
            $this->get('/leads?'.$query)->assertOk()->assertSee($shown)->assertDontSee($hidden);
        }

        $this->get('/leads?status=nonsense')->assertRedirect(route('leads.index'));
    }

    public function test_list_is_paginated_and_pages_render(): void
    {
        Lead::factory()->count(16)->create(['company_id' => $this->admin->company_id]);
        $this->actingAs($this->admin);

        $this->get('/leads?status=')->assertOk()->assertViewHas('leads', fn ($leads) => $leads->count() === 15);
        $this->get('/leads/create')->assertOk();
        $this->get('/leads/'.Lead::first()->id)->assertOk();
        $this->get('/leads/'.Lead::first()->id.'/edit')->assertOk();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test Lead',
            'email' => 'lead@example.com',
            'phone' => '9000000001',
            'status' => 'new',
            'value' => '1500',
        ], $overrides);
    }
}
