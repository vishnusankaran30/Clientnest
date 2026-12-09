<?php

namespace Tests\Feature\Customers;

use App\Enums\DealStatus;
use App\Enums\LeadStatus;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use App\Services\Leads\FollowUpService;
use App\Services\Leads\NoteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadConversionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $sales;

    private Lead $lead;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->sales = User::factory()->create(['company_id' => $this->admin->company_id]);
        $this->lead = Lead::factory()->assignedTo($this->sales)->create([
            'name' => 'Ravi Kumar',
            'status' => LeadStatus::Won,
            'value' => 50000,
        ]);
    }

    public function test_the_convert_button_shows_only_for_won_leads(): void
    {
        $this->actingAs($this->sales)->get("/leads/{$this->lead->id}")->assertSee('Convert to customer');

        $this->lead->update(['status' => LeadStatus::Qualified]);

        $this->get("/leads/{$this->lead->id}")->assertDontSee('Convert to customer');
    }

    public function test_converting_creates_customer_contact_deal_and_log(): void
    {
        $response = $this->actingAs($this->admin)->post("/leads/{$this->lead->id}/convert", $this->form([
            'gst_number' => '33abcde1234f1z5',
            'tags' => 'retail, vip, retail,',
        ]));

        $customer = Customer::sole();
        $response->assertRedirect("/customers/{$customer->id}");

        $this->assertSame($this->sales->id, $customer->owner_id);
        $this->assertSame($this->lead->company_id, $customer->company_id);
        $this->assertSame('33ABCDE1234F1Z5', $customer->gst_number);
        $this->assertSame(['retail', 'vip'], $customer->tags);
        $this->assertTrue($customer->contacts()->sole()->is_primary);

        $deal = $customer->deals()->sole();
        $this->assertSame([DealStatus::Won, '50000.00'], [$deal->status, $deal->amount]);

        $this->lead->refresh();
        $this->assertSame(LeadStatus::Converted, $this->lead->status);
        $this->assertSame($customer->id, $this->lead->customer_id);
        $this->assertSame($customer->id, ActivityLog::where('type', ActivityLog::CONVERTED)->sole()->customer_id);

        $this->get("/leads/{$this->lead->id}")
            ->assertSee('This lead was converted and is read-only.')
            ->assertSee('Converted to customer')
            ->assertDontSee('Save note');
        $this->get("/customers/{$customer->id}")->assertOk()->assertSee('Ravi Kumar');
    }

    public function test_a_lead_cannot_be_converted_twice(): void
    {
        $this->actingAs($this->sales)->post("/leads/{$this->lead->id}/convert", $this->form());
        $this->post("/leads/{$this->lead->id}/convert", $this->form())
            ->assertSessionHasErrors(['form' => 'This lead is already a customer.']);

        $this->assertSame(1, Customer::count());
    }

    public function test_only_won_leads_can_be_converted(): void
    {
        foreach ([LeadStatus::New, LeadStatus::Contacted, LeadStatus::Qualified, LeadStatus::Lost] as $status) {
            $this->lead->update(['status' => $status]);

            $this->actingAs($this->sales)->post("/leads/{$this->lead->id}/convert", $this->form())
                ->assertSessionHasErrors(['form' => 'Only a won lead can be converted.']);
        }

        $this->assertSame(0, Customer::count());
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->actingAs($this->sales)
            ->post("/leads/{$this->lead->id}/convert", $this->form(['name' => '', 'gst_number' => 'ABC']))
            ->assertSessionHasErrorsIn('convert', ['name', 'gst_number']);

        $this->assertSame(0, Customer::count());
    }

    public function test_other_users_cannot_convert_or_see_the_customer(): void
    {
        $other = User::factory()->create(['company_id' => $this->admin->company_id]);
        $outsider = User::factory()->admin()->create();

        foreach ([$other, $outsider] as $user) {
            $this->actingAs($user)->post("/leads/{$this->lead->id}/convert", $this->form())->assertNotFound();
        }

        $this->actingAs($this->sales)->post("/leads/{$this->lead->id}/convert", $this->form());
        $customer = Customer::sole();

        foreach ([$other, $outsider] as $user) {
            $this->actingAs($user)->get("/customers/{$customer->id}")->assertNotFound();
        }
    }

    public function test_a_converted_lead_is_read_only(): void
    {
        $note = app(NoteService::class)->add($this->sales, $this->lead, 'Before conversion');
        $followUp = app(FollowUpService::class)
            ->schedule($this->sales, $this->lead, ['title' => 'Send invoice', 'due_at' => now()->addDay()]);
        $this->actingAs($this->admin)->post("/leads/{$this->lead->id}/convert", $this->form());
        $base = "/leads/{$this->lead->id}";

        $this->get("{$base}/edit")->assertForbidden();
        $this->put($base, ['name' => 'Changed', 'email' => 'a@example.com', 'status' => 'won', 'value' => 1])
            ->assertForbidden();
        $this->patchJson("{$base}/status", ['status' => 'lost'])->assertForbidden();
        $this->delete($base)->assertForbidden();
        $this->post("{$base}/notes", ['body' => 'x'])->assertForbidden();
        $this->delete("{$base}/notes/{$note->id}")->assertForbidden();
        $this->post("{$base}/follow-ups", ['title' => 'x', 'due_at' => now()->addDay()->format('Y-m-d\TH:i')])
            ->assertForbidden();
        $this->delete("{$base}/follow-ups/{$followUp->id}")->assertForbidden();

        // Finishing an open task is still allowed.
        $this->patch("{$base}/follow-ups/{$followUp->id}/complete")->assertRedirect();
        $this->assertTrue($followUp->fresh()->isCompleted());

        // The API follows the same rule.
        $this->app['auth']->forgetGuards();
        $this->withToken($this->admin->createToken('t')->plainTextToken)
            ->putJson("/api/v1/leads/{$this->lead->id}", ['name' => 'Changed'])
            ->assertForbidden();
        $this->assertSame('Ravi Kumar', $this->lead->fresh()->name);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function form(array $overrides = []): array
    {
        return $overrides + ['name' => 'Ravi Kumar', 'phone' => '9876543210', 'deal_title' => 'First order'];
    }
}
