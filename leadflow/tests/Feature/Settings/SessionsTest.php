<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use App\Models\UserSession;
use App\Support\DeviceName;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionsTest extends TestCase
{
    use RefreshDatabase;

    private function addSession(string $id, User $user, string $ip, ?int $lastActivity = null): void
    {
        UserSession::query()->insert([
            'id' => $id,
            'user_id' => $user->id,
            'ip_address' => $ip,
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0) Firefox/130.0',
            'payload' => '',
            'last_activity' => $lastActivity ?? time(),
        ]);
    }

    public function test_security_page_shows_only_my_sessions_and_history(): void
    {
        $user = User::factory()->create();
        $stranger = User::factory()->create();

        $this->addSession('mine', $user, '10.1.1.1');
        $this->addSession('expired', $user, '10.2.2.2', time() - 86400);
        $this->addSession('theirs', $stranger, '10.3.3.3');
        $user->loginHistories()->create(['ip_address' => '10.4.4.4', 'user_agent' => '', 'successful' => false]);
        $stranger->loginHistories()->create(['ip_address' => '10.5.5.5', 'user_agent' => '', 'successful' => true]);

        $this->actingAs($user)->get('/settings/security')
            ->assertOk()
            ->assertSee('10.1.1.1')
            ->assertSee('Firefox on Windows')
            ->assertSee('10.4.4.4')
            ->assertDontSee('10.2.2.2')
            ->assertDontSee('10.3.3.3')
            ->assertDontSee('10.5.5.5');
    }

    public function test_other_devices_can_be_signed_out(): void
    {
        $user = User::factory()->create();
        $stranger = User::factory()->create();
        $this->addSession('old-laptop', $user, '10.1.1.1');
        $this->addSession('theirs', $stranger, '10.3.3.3');
        $token = $user->remember_token;

        $this->actingAs($user)
            ->delete('/settings/security/other-sessions', ['current_password' => 'password'])
            ->assertRedirect(route('security.show'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseMissing('sessions', ['id' => 'old-laptop']);
        $this->assertDatabaseHas('sessions', ['id' => 'theirs']);
        $this->assertNotSame($token, $user->refresh()->remember_token);
    }

    public function test_signing_out_other_devices_needs_the_password(): void
    {
        $user = User::factory()->create();
        $this->addSession('old-laptop', $user, '10.1.1.1');

        $this->actingAs($user)
            ->delete('/settings/security/other-sessions', ['current_password' => 'wrong'])
            ->assertSessionHasErrorsIn('logoutDevices', 'current_password');

        $this->assertDatabaseHas('sessions', ['id' => 'old-laptop']);
    }

    public function test_device_names(): void
    {
        $this->assertSame('Edge on Windows', DeviceName::from('Windows NT 10.0 Chrome/130 Safari/537 Edg/130'));
        $this->assertSame('Safari on iPhone', DeviceName::from('(iPhone; CPU iPhone OS like Mac OS X) Safari/604'));
        $this->assertSame('Unknown browser on unknown device', DeviceName::from(null));
    }
}
