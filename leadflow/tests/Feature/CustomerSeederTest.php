<?php

namespace Tests\Feature;

use App\Enums\CallChannel;
use App\Enums\LeadStatus;
use App\Enums\MeetingStatus;
use App\Enums\PaymentStatus;
use App\Models\CallLog;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\Meeting;
use App\Models\Payment;
use App\Models\User;
use App\Models\WhatsappTemplate;
use Database\Seeders\CustomerDemoSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\QueryException;
use Tests\TestCase;

class CustomerSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_a_realistic_customer_side(): void
    {
        $this->seed();

        $this->assertSame(30, Customer::count());
        $this->assertSame(12, Customer::whereNotNull('lead_id')->count());
        $this->assertSame(12, Lead::where('status', LeadStatus::Converted)->whereNotNull('customer_id')->count());
        $this->assertSame(0, Customer::whereDoesntHave('contacts')->count());
        $this->assertSame(30, CustomerContact::where('is_primary', true)->count());
        $this->assertGreaterThanOrEqual(30, Deal::count());
        $this->assertSame(3, Payment::distinct()->count('status'));
        $this->assertGreaterThan(0, Payment::where('status', PaymentStatus::Paid)->whereMonth('paid_on', now()->month)->count());
        $this->assertSame(4, WhatsappTemplate::count());
        $this->assertSame(CallLog::count(), CallLog::where('company_id', User::first()->company_id)->count());
        $this->assertGreaterThan(0, CallLog::where('started_at', '>=', now()->startOfDay())->count());
        $this->assertSame(3, CallLog::distinct()->count('channel'));
        $this->assertGreaterThan(0, Meeting::where('status', MeetingStatus::Scheduled)->where('scheduled_at', '>', now())->count());
        $this->assertGreaterThan(0, Meeting::where('scheduled_at', '<', now())->count());
        $this->assertSame(Meeting::count(), Meeting::distinct()->count('meeting_link'));
        $this->assertSame(0, CallLog::where('channel', '!=', CallChannel::Phone)->whereNotNull('outcome')->count());
    }

    public function test_lifetime_value_matches_paid_payments(): void
    {
        $this->seed();

        foreach (Customer::all() as $customer) {
            $paid = $customer->payments()->where('payments.status', PaymentStatus::Paid)->sum('payments.amount');
            $this->assertEqualsWithDelta((float) $paid, (float) $customer->lifetime_value, 0.01);
        }
    }

    public function test_running_it_twice_adds_nothing(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(30, Customer::count());
        $this->assertSame(4, WhatsappTemplate::count());
    }

    public function test_it_does_nothing_without_the_demo_company(): void
    {
        $this->seed(CustomerDemoSeeder::class);

        $this->assertSame(0, Customer::count());
    }

    public function test_the_database_refuses_a_duplicate_meeting_link(): void
    {
        $this->seed(DemoSeeder::class);
        $first = Meeting::factory()->create();

        $this->expectException(QueryException::class);
        Meeting::factory()->create(['meeting_link' => $first->meeting_link]);
    }
}
