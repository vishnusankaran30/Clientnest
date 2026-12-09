<?php

namespace Tests\Feature;

use App\Enums\CallOutcome;
use App\Models\CallLog;
use App\Models\Customer;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\Meeting;
use App\Models\Payment;
use App\Models\User;
use App\Services\Dashboard\CustomerDashboardStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $sales;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-17 12:00:00');
        $this->admin = User::factory()->admin()->create(['name' => 'Asha Admin']);
        $this->sales = User::factory()->create(['company_id' => $this->admin->company_id, 'name' => 'Sam Sales']);
    }

    private function payment(User $owner, string $status, int $amount, ?string $paidOn = null): Payment
    {
        $customer = Customer::factory()->create(['company_id' => $owner->company_id, 'owner_id' => $owner->id]);
        $deal = Deal::factory()->create(['customer_id' => $customer->id]);

        return Payment::factory()->create([
            'deal_id' => $deal->id, 'status' => $status, 'amount' => $amount, 'paid_on' => $paidOn,
        ]);
    }

    public function test_cards_are_correct_and_scoped(): void
    {
        $this->payment($this->sales, 'paid', 1000, '2026-06-02');
        $this->payment($this->sales, 'paid', 400, '2026-05-30');   // last month: no revenue now
        $this->payment($this->sales, 'pending', 250);
        $this->payment($this->admin, 'overdue', 100);
        $this->payment($this->admin, 'paid', 5000, '2026-06-10');
        Payment::factory()->create(['status' => 'pending', 'amount' => 9999]); // another company

        $own = Lead::factory()->assignedTo($this->sales)->create();
        CallLog::factory()->create(['callable_id' => $own->id, 'user_id' => $this->sales->id, 'started_at' => '2026-06-17 09:00:00']);
        CallLog::factory()->create(['callable_id' => $own->id, 'user_id' => $this->admin->id, 'started_at' => '2026-06-17 10:00:00']);
        CallLog::factory()->create(['callable_id' => $own->id, 'user_id' => $this->sales->id, 'started_at' => '2026-06-16 10:00:00']);

        Meeting::factory()->create(['meetable_id' => $own->id, 'user_id' => $this->sales->id]);
        Meeting::factory()->create(['meetable_id' => $own->id, 'user_id' => $this->admin->id]);
        Meeting::factory()->create(['meetable_id' => $own->id, 'user_id' => $this->sales->id, 'scheduled_at' => '2026-06-10 10:00:00']);
        Meeting::factory()->create(['meetable_id' => $own->id, 'user_id' => $this->sales->id, 'status' => 'cancelled']);

        $stats = new CustomerDashboardStats();

        $this->assertSame(
            ['customers' => 5, 'revenue' => 6000.0, 'unpaid' => 350.0, 'overdue' => 1, 'calls_today' => 2, 'meetings' => 2],
            $stats->cards($this->admin),
        );
        $this->assertSame(
            ['customers' => 3, 'revenue' => 1000.0, 'unpaid' => 250.0, 'overdue' => 0, 'calls_today' => 1, 'meetings' => 1],
            $stats->cards($this->sales),
        );
    }

    public function test_conversion_rate_per_month(): void
    {
        $customer = Customer::factory()->create(['company_id' => $this->admin->company_id]);
        $lead = fn (string $created, bool $converted) => Lead::factory()->create([
            'company_id' => $this->admin->company_id,
            'created_at' => $created,
            'customer_id' => $converted ? $customer->id : null,
        ]);

        $lead('2026-06-01', true);
        $lead('2026-06-02', false);
        $lead('2026-06-03', false);
        $lead('2026-06-04', false);
        $lead('2026-05-10', true);

        $series = (new CustomerDashboardStats())->conversionPerMonth($this->admin);

        $this->assertCount(12, $series['values']);
        $this->assertSame('Jun 2026', $series['labels'][11]);
        $this->assertSame([100.0, 25.0, '%'], [$series['values'][10], $series['values'][11], $series['unit']]);
        $this->assertSame(0.0, $series['values'][0]);
    }

    public function test_call_charts_use_the_last_thirty_days_and_admin_gets_per_user(): void
    {
        $lead = Lead::factory()->assignedTo($this->sales)->create();
        $call = fn (User $user, CallOutcome $outcome, string $at) => CallLog::factory()->create([
            'callable_id' => $lead->id, 'user_id' => $user->id, 'outcome' => $outcome, 'started_at' => $at,
        ]);
        $call($this->sales, CallOutcome::Answered, '2026-06-16 10:00:00');
        $call($this->sales, CallOutcome::Answered, '2026-06-01 10:00:00');
        $call($this->admin, CallOutcome::Busy, '2026-06-10 10:00:00');
        $call($this->admin, CallOutcome::Busy, '2026-04-01 10:00:00'); // too old

        $stats = new CustomerDashboardStats();

        $this->assertSame([2, 0, 1, 0, 0], $stats->callOutcomes($this->admin)['values']);
        $this->assertSame([2, 0, 0, 0, 0], $stats->callOutcomes($this->sales)['values']); // own calls only

        $perUser = $stats->callsPerUser($this->admin);
        $this->assertSame(['Asha Admin', 'Sam Sales'], $perUser['labels']);
        $this->assertSame([1, 2], $perUser['values']);
        $this->assertNull($stats->callsPerUser($this->sales));
    }

    public function test_dashboard_page_shows_charts_by_role(): void
    {
        $this->actingAs($this->admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Total customers')
            ->assertSee('Pending payments')
            ->assertSee('Upcoming meetings')
            ->assertSee('Lead-to-customer conversion per month')
            ->assertSee('Calls per user')
            ->assertSee('No calls logged in the last 30 days.');

        $this->actingAs($this->sales)->get('/dashboard')
            ->assertOk()
            ->assertSee('Call outcomes')
            ->assertDontSee('Calls per user');
    }
}
