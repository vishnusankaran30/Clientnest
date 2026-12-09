<?php

namespace Tests\Feature\Leads;

use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\Note;
use App\Models\User;
use App\Notifications\FollowUpReminderNotification;
use App\Services\Leads\FollowUpService;
use App\Services\Leads\NoteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ActivityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $sales;

    private Lead $lead;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-15 10:00:00');
        $this->admin = User::factory()->admin()->create();
        $this->sales = User::factory()->create(['company_id' => $this->admin->company_id]);
        $this->lead = Lead::factory()->assignedTo($this->sales)->create(['name' => 'Acme Lead', 'status' => 'new']);
    }

    public function test_timeline_shows_notes_status_changes_and_follow_ups_escaped(): void
    {
        $this->actingAs($this->sales);

        $this->post("/leads/{$this->lead->id}/notes", ['body' => '<script>alert(1)</script>'])->assertSessionHasNoErrors();
        $this->post("/leads/{$this->lead->id}/follow-ups", ['title' => 'Call back', 'due_at' => '2026-06-16T09:30'])
            ->assertSessionHasNoErrors();
        $this->patchJson("/leads/{$this->lead->id}/status", ['status' => 'contacted'])->assertOk();

        $this->get("/leads/{$this->lead->id}")
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('Call back')
            ->assertSeeInOrder(['Status changed from', 'Lead created']);
    }

    public function test_follow_up_cannot_be_scheduled_in_the_past(): void
    {
        $this->actingAs($this->sales)
            ->post("/leads/{$this->lead->id}/follow-ups", ['title' => 'x', 'due_at' => '2026-06-14T09:00'])
            ->assertSessionHasErrors('due_at');
    }

    public function test_outsiders_cannot_add_change_or_delete_activity(): void
    {
        $note = $this->note($this->sales);
        $followUp = $this->followUp('2026-06-15 15:00');
        $outsider = User::factory()->create(['company_id' => $this->admin->company_id]);
        $base = "/leads/{$this->lead->id}";
        $this->actingAs($outsider);

        $this->post("$base/notes", ['body' => 'x'])->assertNotFound();
        $this->post("$base/follow-ups", ['title' => 'x', 'due_at' => '2026-06-16T09:00'])->assertNotFound();
        $this->delete("$base/notes/{$note->id}")->assertNotFound();
        $this->patch("$base/follow-ups/{$followUp->id}/complete")->assertNotFound();
        $this->delete("$base/follow-ups/{$followUp->id}")->assertNotFound();

        // A record cannot be reached through a different lead the user does own.
        $own = Lead::factory()->assignedTo($outsider)->create();
        $this->delete("/leads/{$own->id}/notes/{$note->id}")->assertNotFound();
        $this->patch("/leads/{$own->id}/follow-ups/{$followUp->id}/complete")->assertNotFound();

        $this->assertModelExists($note);
        $this->assertNull($followUp->fresh()->completed_at);
    }

    public function test_only_author_or_admin_can_delete(): void
    {
        $note = $this->note($this->admin);

        $this->actingAs($this->sales)->delete("/leads/{$this->lead->id}/notes/{$note->id}")->assertForbidden();
        $this->actingAs($this->admin)->delete("/leads/{$this->lead->id}/notes/{$note->id}")->assertRedirect();

        $this->assertModelMissing($note);
    }

    public function test_dashboard_widgets_split_today_and_overdue_and_respect_visibility(): void
    {
        $this->followUp('2026-06-15 08:00', 'Today task');
        $this->followUp('2026-06-14 08:00', 'Late task');
        $this->followUp('2026-06-16 08:00', 'Future task');
        $done = $this->followUp('2026-06-15 09:00', 'Finished task');

        $this->actingAs($this->sales)->patch("/leads/{$this->lead->id}/follow-ups/{$done->id}/complete");

        $this->get('/dashboard')
            ->assertOk()
            ->assertSeeInOrder(['Late task', 'Today task'])
            ->assertDontSee('Future task')
            ->assertDontSee('Finished task');

        $this->actingAs(User::factory()->create(['company_id' => $this->admin->company_id]))
            ->get('/dashboard')->assertDontSee('Today task');

        $this->lead->delete();
        $this->actingAs($this->admin)->get('/dashboard')->assertDontSee('Today task');
    }

    public function test_reminder_command_emails_the_right_people(): void
    {
        Notification::fake();
        $this->followUp('2026-06-15 15:00');
        $this->followUp('2026-06-10 15:00');
        $this->followUp('2026-06-20 15:00'); // future: not included

        $unassigned = Lead::factory()->create(['company_id' => $this->admin->company_id]);
        $this->followUp('2026-06-15 11:00', lead: $unassigned);

        $idle = User::factory()->create();

        $this->artisan('follow-ups:send-reminders')->assertSuccessful();

        Notification::assertSentTo($this->sales, FollowUpReminderNotification::class, fn ($n) => $n->followUps->count() === 2);
        Notification::assertSentTo($this->admin, FollowUpReminderNotification::class, fn ($n) => $n->followUps->count() === 1);
        Notification::assertNotSentTo($idle, FollowUpReminderNotification::class);
    }

    public function test_reminder_email_strips_markdown_links(): void
    {
        $this->lead->update(['name' => '[Click me](http://evil.test)']);
        $this->followUp('2026-06-15 15:00');

        $mail = (new FollowUpReminderNotification(FollowUp::with('followable')->get()))->toMail($this->sales);

        $this->assertStringNotContainsString('](', implode(' ', $mail->introLines));
    }

    private function note(User $author): Note
    {
        return app(NoteService::class)->add($author, $this->lead, 'A note');
    }

    private function followUp(string $due, string $title = 'Task', ?Lead $lead = null): FollowUp
    {
        return app(FollowUpService::class)->schedule($this->admin, $lead ?? $this->lead, ['title' => $title, 'due_at' => $due]);
    }
}
