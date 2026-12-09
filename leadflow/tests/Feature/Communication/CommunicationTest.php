<?php

namespace Tests\Feature\Communication;

use App\Enums\CallChannel;
use App\Mail\MeetingInvitation;
use App\Models\ActivityLog;
use App\Models\CallLog;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Meeting;
use App\Models\User;
use App\Models\WhatsappTemplate;
use App\Notifications\MeetingReminderNotification;
use App\Services\Communication\WhatsappMessage;
use App\Support\IcsEvent;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CommunicationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $sales;

    private User $other;

    private Lead $lead;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-15 10:00:00');
        $this->admin = User::factory()->admin()->create();
        $this->sales = User::factory()->create(['company_id' => $this->admin->company_id]);
        $this->other = User::factory()->create(['company_id' => $this->admin->company_id]);
        $this->lead = Lead::factory()->assignedTo($this->sales)->create([
            'name' => 'Ravi Kumar', 'phone' => '098765 43210', 'email' => 'ravi@example.com',
        ]);
    }

    public function test_phone_numbers_become_e164(): void
    {
        foreach (['9876543210', '098765-43210', '+91 98765 43210', '919876543210', '0091 9876543210'] as $typed) {
            $this->assertSame('+919876543210', PhoneNumber::e164($typed), $typed);
        }

        $this->assertSame('+14155552671', PhoneNumber::e164('+1 (415) 555-2671'));
        $this->assertNull(PhoneNumber::e164('12345'));
        $this->assertNull(PhoneNumber::e164(null));
    }

    public function test_record_pages_show_the_buttons_and_tab(): void
    {
        $this->actingAs($this->sales);
        $customer = Customer::factory()->ownedBy($this->sales)->create(['phone' => '9000000001']);

        $this->get("/leads/{$this->lead->id}")->assertSee('tel:+919876543210', false)->assertSee('Log this call');
        $this->get("/leads/{$this->lead->id}?tab=calls")->assertOk()->assertSee('Schedule meeting');
        $this->get("/customers/{$customer->id}")->assertSee('tel:+919000000001', false);
        $this->get("/customers/{$customer->id}?tab=calls")->assertOk()->assertSee('Nothing logged');
    }

    public function test_logging_a_call_saves_log_follow_up_and_activity(): void
    {
        $this->actingAs($this->sales)->post("/leads/{$this->lead->id}/calls", [
            'phone' => '+919876543210', 'outcome' => 'call_back', 'minutes' => '2', 'seconds' => '5',
            'call_notes' => 'Wants a quote', 'follow_up_at' => '2026-06-16T11:00',
        ])->assertSessionHasNoErrors();

        $call = CallLog::sole();
        $this->assertSame([CallChannel::Phone, 125, $this->sales->id, $this->lead->company_id], [$call->channel, $call->duration_seconds, $call->user_id, $call->company_id]);
        $this->assertSame('Call back Ravi Kumar', $this->lead->followUps()->sole()->title);
        $this->assertSame(1, ActivityLog::where('type', ActivityLog::COMMUNICATION)->count());
        $this->get("/leads/{$this->lead->id}")->assertSee('Call to +919876543210');
    }

    public function test_calls_are_authorized(): void
    {
        $data = ['phone' => '+919876543210', 'outcome' => 'answered'];

        foreach ([$this->other, User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->post("/leads/{$this->lead->id}/calls", $data)->assertNotFound();
            $this->post("/leads/{$this->lead->id}/whatsapp", $data)->assertNotFound();
        }

        // A number that is not on the record is refused.
        $this->actingAs($this->sales)->post("/leads/{$this->lead->id}/calls", ['phone' => '+911111111111'] + $data)
            ->assertSessionHasErrorsIn('call', 'phone');

        $this->lead->update(['status' => 'converted']);
        $this->post("/leads/{$this->lead->id}/calls", $data)->assertForbidden();
        $this->assertSame(0, CallLog::count());
    }

    public function test_sales_users_see_and_export_only_their_own_logs(): void
    {
        $theirs = Lead::factory()->assignedTo($this->other)->create();
        CallLog::factory()->for($this->lead, 'callable')->create(['user_id' => $this->sales->id, 'notes' => 'my own note']);
        CallLog::factory()->for($theirs, 'callable')->create(['user_id' => $this->other->id, 'notes' => 'hidden note']);

        $this->actingAs($this->sales)->get("/calls-meetings?user_id={$this->other->id}")->assertOk()->assertDontSee('hidden note');
        $csv = $this->get('/calls-meetings/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('my own note', $csv);
        $this->assertStringNotContainsString('hidden note', $csv);

        $this->actingAs($this->admin)->get('/calls-meetings?channel=phone&from=2026-06-15&to=2026-06-15')
            ->assertSee('my own note')->assertSee('hidden note');
        $this->get('/calls-meetings?channel=video')->assertSee('No calls found');
    }

    public function test_template_placeholders_are_replaced_and_whatsapp_is_logged(): void
    {
        $this->assertSame(
            "Hi Ravi {user}, {$this->sales->name} from {$this->sales->company->name}",
            WhatsappMessage::render('Hi {name}, {user} from {company}', 'Ravi {user}', $this->sales),
        );

        $this->actingAs($this->sales)
            ->postJson("/leads/{$this->lead->id}/whatsapp", ['phone' => '+919876543210', 'message' => 'Hello'])
            ->assertNoContent();

        $this->assertSame(CallChannel::Whatsapp, CallLog::sole()->channel);
    }

    public function test_only_admins_manage_their_company_templates(): void
    {
        $foreign = WhatsappTemplate::factory()->create();

        $this->actingAs($this->sales)->get('/settings/whatsapp-templates')->assertForbidden();

        $this->actingAs($this->admin);
        $this->post('/settings/whatsapp-templates', ['name' => 'Welcome', 'body' => 'Hi {name}'])->assertSessionHasNoErrors();
        $this->post('/settings/whatsapp-templates', ['name' => 'Welcome', 'body' => 'x'])->assertSessionHasErrors('name');
        $this->put("/settings/whatsapp-templates/{$foreign->id}", ['name' => 'x', 'body' => 'x'])->assertNotFound();
        $this->delete("/settings/whatsapp-templates/{$foreign->id}")->assertNotFound();
        $this->get("/leads/{$this->lead->id}")->assertSee('Hi Ravi Kumar');
    }

    public function test_meetings_get_unique_links_an_invitation_and_one_reminder(): void
    {
        Mail::fake();
        Notification::fake();
        $this->actingAs($this->sales);
        $data = ['meeting_title' => 'Demo, part 1', 'scheduled_at' => '2026-06-15T10:20', 'duration_minutes' => '30'];

        $this->post("/leads/{$this->lead->id}/meetings", $data)->assertSessionHasNoErrors();
        $this->post("/leads/{$this->lead->id}/meetings", $data);

        [$first, $second] = Meeting::orderBy('id')->get();
        $this->assertMatchesRegularExpression('#^https://meet\.jit\.si/ClientNest-[A-Za-z0-9]{32}$#', $first->meeting_link);
        $this->assertNotSame($first->meeting_link, $second->meeting_link);
        $this->assertSame(2, CallLog::where('channel', 'video')->count());

        $this->get("/meetings/{$first->id}")->assertOk()->assertSee('Copy link')->assertSee('https://wa.me/919876543210', false);
        $this->post("/meetings/{$first->id}/email", ['email' => 'stranger@example.com'])->assertSessionHasErrors('email');
        $this->post("/meetings/{$first->id}/email", ['email' => 'ravi@example.com'])->assertSessionHasNoErrors();
        Mail::assertSent(MeetingInvitation::class, fn (MeetingInvitation $mail) => $mail->hasTo('ravi@example.com') && count($mail->attachments()) === 1);

        $ics = IcsEvent::for($first);
        $this->assertStringContainsString("DTSTART:20260615T102000Z\r\n", $ics);
        $this->assertStringContainsString('SUMMARY:Demo\, part 1', $ics);

        $this->patch("/meetings/{$second->id}/cancel");
        $this->artisan('meetings:send-reminders')->assertSuccessful();
        $this->artisan('meetings:send-reminders')->assertSuccessful();
        Notification::assertSentToTimes($this->sales, MeetingReminderNotification::class, 1);

        $this->actingAs($this->other)->get("/meetings/{$first->id}")->assertNotFound();
        $this->post("/meetings/{$first->id}/email", ['email' => 'ravi@example.com'])->assertNotFound();
    }

    public function test_the_invitation_email_renders(): void
    {
        $meeting = Meeting::factory()->for($this->lead, 'meetable')->create();

        (new MeetingInvitation($meeting, $this->sales))->assertSeeInHtml($meeting->meeting_link);
    }
}
