<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Models\CallLog;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Lead;
use App\Models\Meeting;
use App\Models\Payment;
use App\Models\User;
use App\Models\WhatsappTemplate;
use App\Services\Leads\NoteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_factories_keep_related_rows_in_one_company(): void
    {
        $payment = Payment::factory()->paid()->create();
        $contact = CustomerContact::factory()->create();
        $lead = Lead::factory()->create();
        $call = CallLog::factory()->for($lead, 'callable')->create();
        $meeting = Meeting::factory()->for($lead, 'meetable')->create();

        $this->assertSame($payment->deal->customer->company_id, $payment->company_id);
        $this->assertSame($contact->customer->company_id, $contact->company_id);
        $this->assertSame($lead->company_id, $call->company_id);
        $this->assertSame($lead->company_id, $meeting->company_id);
        $this->assertCount(1, $payment->deal->customer->payments);
        $this->assertNotNull(WhatsappTemplate::factory()->create()->company);
    }

    public function test_notes_work_for_leads_and_customers_and_store_short_type_names(): void
    {
        $user = User::factory()->create();
        $lead = Lead::factory()->assignedTo($user)->create();
        $customer = Customer::factory()->ownedBy($user)->create();
        $notes = app(NoteService::class);

        $this->assertSame('lead', $notes->add($user, $lead, 'On the lead')->notable_type);
        $this->assertSame('customer', $notes->add($user, $customer, 'On the customer')->notable_type);
        $this->assertCount(1, $lead->notes()->get());
        $this->assertCount(1, $customer->notes()->get());
    }

    public function test_sales_users_only_see_their_own_customers(): void
    {
        $admin = User::factory()->admin()->create();
        $sales = User::factory()->create(['company_id' => $admin->company_id]);
        Customer::factory()->ownedBy($sales)->create();
        Customer::factory()->ownedBy($admin)->create();
        Customer::factory()->create(); // another company

        $this->assertSame(2, Customer::query()->visibleTo($admin)->count());
        $this->assertSame(1, Customer::query()->visibleTo($sales)->count());
    }

    public function test_converted_cannot_be_chosen_by_hand(): void
    {
        $admin = User::factory()->admin()->create();
        $lead = Lead::factory()->assignedTo($admin)->create(['status' => LeadStatus::Won]);

        $this->actingAs($admin)
            ->patchJson("/leads/{$lead->id}/status", ['status' => 'converted'])
            ->assertJsonValidationErrors('status');

        $this->assertSame(LeadStatus::Won, $lead->fresh()->status);
    }
}
