<?php

namespace Tests\Feature\Customers;

use App\Enums\PaymentStatus;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\FollowUpReminderNotification;
use App\Notifications\OverduePaymentsNotification;
use App\Notifications\RenewalReminderNotification;
use App\Services\Leads\NoteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CustomerModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $sales;

    private User $other;

    private Customer $customer;

    private string $base;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-15 10:00:00');
        $this->admin = User::factory()->admin()->create();
        $this->sales = User::factory()->create(['company_id' => $this->admin->company_id]);
        $this->other = User::factory()->create(['company_id' => $this->admin->company_id]);
        $this->customer = Customer::factory()->ownedBy($this->sales)->create([
            'name' => 'Acme Traders', 'city' => 'Chennai', 'tags' => ['vip'],
        ]);
        $this->base = "/customers/{$this->customer->id}";
    }

    public function test_list_is_scoped_and_filterable(): void
    {
        Customer::factory()->ownedBy($this->other)->create(['name' => 'Hidden Co', 'city' => 'Madurai']);
        Customer::factory()->create(['name' => 'Other Company']);

        $this->actingAs($this->sales)->get('/customers')
            ->assertSee('Acme Traders')->assertDontSee('Hidden Co')->assertDontSee('Other Company');

        $this->actingAs($this->admin)->get('/customers')->assertSee('Hidden Co')->assertDontSee('Other Company');

        foreach (['tag=vip', 'city=Chennai', "owner_id={$this->sales->id}", 'search=Acme', 'status=active&tag=vip'] as $query) {
            $this->get("/customers?{$query}")->assertSee('Acme Traders')->assertDontSee('Hidden Co');
        }

        $this->get('/customers?status=inactive')->assertSee('No customers found');
        // A search term must not widen what a sales user sees.
        $this->actingAs($this->sales)->get('/customers?search=Hidden')->assertSee('No customers found');
    }

    public function test_export_contains_only_visible_customers_and_neutralises_formulas(): void
    {
        Customer::factory()->ownedBy($this->sales)->create(['name' => '=2+5']);
        Customer::factory()->ownedBy($this->other)->create(['name' => 'Hidden Co']);

        $csv = $this->actingAs($this->sales)->get('/customers/export')->assertOk()->streamedContent();

        $this->assertStringContainsString('Acme Traders', $csv);
        $this->assertStringContainsString("'=2+5", $csv);
        $this->assertStringNotContainsString('Hidden Co', $csv);
    }

    public function test_every_tab_renders_and_hidden_customers_are_404(): void
    {
        $this->actingAs($this->sales);

        foreach (['overview', 'contacts', 'deals', 'payments', 'calls', 'activity', 'nonsense'] as $tab) {
            $this->get("{$this->base}?tab={$tab}")->assertOk();
        }

        foreach ([$this->other, User::factory()->admin()->create()] as $user) {
            $this->actingAs($user);
            $this->get($this->base)->assertNotFound();
            $this->get("{$this->base}/edit")->assertNotFound();
            $this->put($this->base, ['name' => 'x', 'status' => 'active'])->assertNotFound();
            $this->post("{$this->base}/contacts", ['name' => 'x'])->assertNotFound();
            $this->post("{$this->base}/deals", ['title' => 'x', 'amount' => 1, 'status' => 'open'])->assertNotFound();
            $this->post("{$this->base}/notes", ['body' => 'x'])->assertNotFound();
        }
    }

    public function test_only_admins_reassign_and_delete(): void
    {
        $deal = $this->deal();
        $update = ['name' => 'Acme Traders', 'status' => 'inactive', 'owner_id' => $this->other->id, 'tags' => 'a, b'];

        $this->actingAs($this->sales)->put($this->base, $update)->assertSessionHasNoErrors();
        $this->assertSame($this->sales->id, $this->customer->fresh()->owner_id);
        $this->delete($this->base)->assertForbidden();

        $this->actingAs($this->admin)->put($this->base, $update)->assertSessionHasNoErrors();
        $this->assertSame($this->other->id, $this->customer->fresh()->owner_id);
        $this->assertSame($this->other->id, $deal->fresh()->owner_id);

        $this->delete($this->base)->assertRedirect('/customers');
        $this->assertSoftDeleted($this->customer);
    }

    public function test_there_is_always_one_primary_contact(): void
    {
        $this->actingAs($this->sales);
        $this->post("{$this->base}/contacts", ['name' => 'First'])->assertSessionHasNoErrors();
        $this->post("{$this->base}/contacts", ['name' => 'Second', 'is_primary' => '1']);

        [$first, $second] = $this->customer->contacts()->orderBy('id')->get();
        $this->assertSame([false, true], [$first->is_primary, $second->is_primary]);

        $this->delete("{$this->base}/contacts/{$second->id}")->assertSessionHasErrors('form');
        $this->put("{$this->base}/contacts/{$second->id}", ['name' => 'Second']); // unticking is ignored
        $this->assertTrue($second->fresh()->is_primary);

        $this->delete("{$this->base}/contacts/{$first->id}");
        $this->assertSame(1, $this->customer->contacts()->count());
    }

    public function test_lifetime_value_follows_paid_payments(): void
    {
        $deal = $this->deal();
        $this->actingAs($this->sales);
        $pay = fn (array $data) => $data + ['deal_id' => $deal->id, 'amount' => '1000', 'paid' => '1'];

        $this->post("{$this->base}/payments", $pay([]))->assertSessionHasNoErrors();
        $this->post("{$this->base}/payments", $pay(['amount' => '250', 'paid' => '0', 'due_date' => '2026-07-01']));
        $this->assertSame('1000.00', $this->customer->fresh()->lifetime_value);

        $unpaid = Payment::where('amount', 250)->sole();
        $this->put("{$this->base}/payments/{$unpaid->id}", $pay(['amount' => '250']));
        $this->assertSame('1250.00', $this->customer->fresh()->lifetime_value);
        $this->assertSame('2026-06-15', $unpaid->fresh()->paid_on->format('Y-m-d'));

        $this->delete("{$this->base}/payments/{$unpaid->id}");
        $this->assertSame('1000.00', $this->customer->fresh()->lifetime_value);

        // A deal with payments cannot be removed.
        $this->delete("{$this->base}/deals/{$deal->id}")->assertSessionHasErrors('form');
        $this->assertModelExists($deal);
    }

    public function test_unpaid_payments_need_a_due_date_and_a_past_one_is_overdue(): void
    {
        $deal = $this->deal();
        $this->actingAs($this->sales);

        $this->post("{$this->base}/payments", ['deal_id' => $deal->id, 'amount' => '5', 'paid' => '0'])
            ->assertSessionHasErrors('due_date');
        $this->post("{$this->base}/payments", ['deal_id' => $deal->id, 'amount' => '5', 'paid' => '0', 'due_date' => '2026-06-01']);

        $this->assertSame(PaymentStatus::Overdue, Payment::sole()->status);
    }

    public function test_records_of_another_customer_cannot_be_used(): void
    {
        $theirs = Customer::factory()->ownedBy($this->other)->create();
        $deal = Deal::factory()->create(['customer_id' => $theirs->id]);
        $payment = Payment::factory()->create(['deal_id' => $deal->id]);
        $contact = CustomerContact::factory()->create(['customer_id' => $theirs->id]);
        $this->actingAs($this->sales);

        $this->delete("{$this->base}/deals/{$deal->id}")->assertNotFound();
        $this->delete("{$this->base}/payments/{$payment->id}")->assertNotFound();
        $this->delete("{$this->base}/contacts/{$contact->id}")->assertNotFound();
        $this->post("{$this->base}/payments", ['deal_id' => $deal->id, 'amount' => '1', 'paid' => '1'])
            ->assertSessionHasErrors('deal_id');
    }

    public function test_timeline_joins_lead_and_customer_history(): void
    {
        $lead = Lead::factory()->assignedTo($this->sales)->create(['status' => 'won']);
        app(NoteService::class)->add($this->sales, $lead, 'Said while still a lead');
        $this->actingAs($this->sales)->post("/leads/{$lead->id}/convert", ['name' => 'Ravi', 'deal_title' => 'Order']);
        $customer = Customer::whereNotNull('lead_id')->sole();

        $this->post("/customers/{$customer->id}/notes", ['body' => 'Said as a customer'])->assertSessionHasNoErrors();

        $this->get("/customers/{$customer->id}?tab=activity")
            ->assertSeeInOrder(['Said as a customer', 'Lead history', 'Said while still a lead'])
            ->assertSee('Converted from lead to customer');
    }

    public function test_customer_follow_ups_reach_the_dashboard_and_reminder_email(): void
    {
        Notification::fake();
        $this->actingAs($this->sales);
        $this->post("{$this->base}/follow-ups", ['title' => 'Renew AMC', 'due_at' => '2026-06-15T15:00']);
        $followUp = $this->customer->followUps()->sole();

        $this->get('/dashboard')->assertSee('Renew AMC')->assertSee("{$this->base}/follow-ups/{$followUp->id}/complete");
        $this->actingAs($this->other)->get('/dashboard')->assertDontSee('Renew AMC');

        $this->artisan('follow-ups:send-reminders')->assertSuccessful();
        Notification::assertSentTo($this->sales, FollowUpReminderNotification::class);
        Notification::assertNotSentTo($this->other, FollowUpReminderNotification::class);
    }

    public function test_overdue_payments_are_marked_and_reported_once(): void
    {
        Notification::fake();
        $deal = $this->deal();
        $late = Payment::factory()->create(['deal_id' => $deal->id, 'due_date' => '2026-06-14']);
        $today = Payment::factory()->create(['deal_id' => $deal->id, 'due_date' => '2026-06-15']);

        $this->artisan('payments:mark-overdue')->assertSuccessful();
        $this->artisan('payments:mark-overdue')->assertSuccessful();

        $this->assertSame(PaymentStatus::Overdue, $late->fresh()->status);
        $this->assertSame(PaymentStatus::Pending, $today->fresh()->status);
        Notification::assertSentToTimes($this->sales, OverduePaymentsNotification::class, 1);
    }

    public function test_renewal_reminders_go_out_once_within_seven_days(): void
    {
        Notification::fake();
        $due = $this->deal(['renewal_date' => '2026-06-22']);
        $this->deal(['renewal_date' => '2026-06-23']); // eight days away
        $this->deal(['renewal_date' => '2026-06-20', 'status' => 'lost']);

        $this->artisan('deals:send-renewal-reminders')->assertSuccessful();
        $this->artisan('deals:send-renewal-reminders')->assertSuccessful();

        Notification::assertSentToTimes($this->sales, RenewalReminderNotification::class, 1);
        $this->assertNotNull($due->fresh()->renewal_reminded_at);
    }

    public function test_reminders_skip_deactivated_owners_and_go_to_admins(): void
    {
        Notification::fake();
        $this->deal(['renewal_date' => '2026-06-18']);
        $this->sales->forceFill(['deactivated_at' => now()])->save();

        $this->artisan('deals:send-renewal-reminders')->assertSuccessful();

        Notification::assertSentTo($this->admin, RenewalReminderNotification::class);
        Notification::assertNotSentTo($this->sales, RenewalReminderNotification::class);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function deal(array $attributes = []): Deal
    {
        $deal = Deal::factory()->won()->make($attributes + ['customer_id' => $this->customer->id]);
        $deal->owner_id = $this->sales->id;
        $deal->save();

        return $deal;
    }
}
