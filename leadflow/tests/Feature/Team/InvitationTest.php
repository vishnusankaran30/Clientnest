<?php

namespace Tests\Feature\Team;

use App\Enums\UserRole;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\InvitationNotification;
use App\Services\Team\InvitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Str0ng!Passw0rd';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_invites_and_the_invitee_joins_the_company_as_sales(): void
    {
        $token = $this->invite('new@example.com');

        $this->assertNotSame($token, Invitation::sole()->token_hash);
        $this->post('/logout');
        $this->get("/invitations/$token")->assertOk()->assertSee('new@example.com');

        // Extra fields from a crafted request are ignored.
        $this->accept($token, ['email' => 'evil@example.com', 'role' => 'admin', 'company_id' => 999])
            ->assertRedirect(route('dashboard'));

        $user = User::where('email', 'new@example.com')->sole();
        $this->assertSame(UserRole::Sales, $user->role);
        $this->assertSame($this->admin->company_id, $user->company_id);
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('invitations', 0);
    }

    public function test_link_works_only_once(): void
    {
        $token = $this->invite('new@example.com');
        $this->post('/logout');
        $this->accept($token);
        $this->post('/logout');

        $this->get("/invitations/$token")->assertNotFound();
        $this->accept($token)->assertSessionHasErrors(['form' => InvitationService::INVALID_LINK]);
    }

    public function test_link_expires(): void
    {
        $token = $this->invite('new@example.com');
        $this->post('/logout');

        $this->travel(InvitationService::VALID_DAYS + 1)->days();

        $this->get("/invitations/$token")->assertNotFound();
        $this->accept($token)->assertSessionHasErrors('form');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_resending_replaces_the_old_link(): void
    {
        $first = $this->invite('new@example.com');
        $second = $this->invite('new@example.com');
        $this->post('/logout');

        $this->assertDatabaseCount('invitations', 1);
        $this->get("/invitations/$first")->assertNotFound();
        $this->get("/invitations/$second")->assertOk();
    }

    public function test_signed_in_visitor_cannot_accept(): void
    {
        $token = $this->invite('new@example.com');

        $this->accept($token)->assertRedirect(route('invitations.show', $token));
        $this->assertDatabaseCount('users', 1);
    }

    public function test_existing_accounts_cannot_be_invited(): void
    {
        $this->actingAs($this->admin)
            ->post('/team/invitations', ['email' => $this->admin->email])
            ->assertSessionHasErrors('email');

        Notification::assertNothingSent();
    }

    public function test_admin_cannot_touch_another_companys_invitation(): void
    {
        $this->invite('new@example.com');
        $invitation = Invitation::sole();
        $outsider = User::factory()->admin()->create();

        $this->actingAs($outsider)->delete("/team/invitations/{$invitation->id}")->assertNotFound();
        $this->actingAs($outsider)->post("/team/invitations/{$invitation->id}/resend")->assertNotFound();
        $this->assertDatabaseCount('invitations', 1);

        $this->actingAs($this->admin)->delete("/team/invitations/{$invitation->id}")->assertRedirect();
        $this->assertDatabaseCount('invitations', 0);
    }

    /** Send an invitation as the admin and return the emailed token. */
    private function invite(string $email): string
    {
        $this->actingAs($this->admin)->post('/team/invitations', ['email' => $email])->assertSessionHasNoErrors();

        $token = null;
        Notification::assertSentOnDemand(InvitationNotification::class, function ($notification) use (&$token) {
            $token = $notification->token; // keeps the newest

            return true;
        });

        return $token;
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function accept(string $token, array $extra = []): TestResponse
    {
        return $this->post("/invitations/$token", $extra + [
            'name' => 'New Person',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ]);
    }
}
