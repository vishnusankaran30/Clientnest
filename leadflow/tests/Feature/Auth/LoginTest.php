<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\AccountLockedNotification;
use App\Notifications\NewDeviceLoginNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Str0ng!Passw0rd';

    private function makeUser(): User
    {
        return User::factory()->create([
            'email' => 'jane@example.com',
            'password' => Hash::make(self::PASSWORD),
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function login(array $overrides = [], string $ip = '127.0.0.1', string $agent = 'TestBrowser/1.0'): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->withHeader('User-Agent', $agent)
            ->post('/login', array_merge(['email' => 'jane@example.com', 'password' => self::PASSWORD], $overrides));
    }

    public function test_login_form_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in');
    }

    public function test_user_can_log_in_and_history_is_recorded(): void
    {
        $user = $this->makeUser();

        $this->login()->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('login_histories', [
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'TestBrowser/1.0',
            'successful' => true,
        ]);
    }

    public function test_session_id_changes_on_login(): void
    {
        $this->makeUser();

        $this->get('/login');
        $before = session()->getId();

        $this->login();

        $this->assertNotSame($before, session()->getId());
    }

    public function test_remember_me_sets_the_remember_cookie(): void
    {
        $this->makeUser();

        $cookies = collect($this->login(['remember' => '1'])->headers->getCookies())->map->getName();
        $this->assertTrue($cookies->contains(fn ($name) => str_starts_with($name, 'remember_web_')));
    }

    public function test_no_remember_cookie_without_the_checkbox(): void
    {
        $this->makeUser();

        $cookies = collect($this->login()->headers->getCookies())->map->getName();
        $this->assertFalse($cookies->contains(fn ($name) => str_starts_with($name, 'remember_web_')));
    }

    public function test_wrong_password_and_unknown_email_give_the_same_generic_error(): void
    {
        $user = $this->makeUser();

        $this->login(['password' => 'wrong'])->assertSessionHasErrors(['email' => 'Invalid credentials.']);
        $this->login(['email' => 'nobody@example.com'], ip: '10.0.0.9')
            ->assertSessionHasErrors(['email' => 'Invalid credentials.']);

        $this->assertGuest();
        // Failures for a real account are logged; unknown emails are not.
        $this->assertDatabaseHas('login_histories', ['user_id' => $user->id, 'successful' => false]);
        $this->assertDatabaseCount('login_histories', 1);
    }

    public function test_login_is_rate_limited_after_five_failures(): void
    {
        $this->makeUser();

        for ($i = 0; $i < 5; $i++) {
            $this->login(['password' => 'wrong'])->assertSessionHasErrors(['email' => 'Invalid credentials.']);
        }

        // Even the CORRECT password is refused while rate limited.
        $response = $this->login();
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
        // The remaining wait is shown, e.g. "1 minute" or "45 seconds".
        $this->assertMatchesRegularExpression('/\d+ (second|minute)/', session('errors')->first('email'));
        $response->assertSessionHas('retry_after');
        $this->assertGuest();
    }

    public function test_rate_limit_is_per_email_and_ip(): void
    {
        $this->makeUser();

        for ($i = 0; $i < 5; $i++) {
            $this->login(['password' => 'wrong']);
        }

        // Same email from a different IP is not rate limited.
        $this->login(ip: '10.0.0.5')->assertRedirect(route('dashboard'));
    }

    public function test_account_locks_after_ten_consecutive_failures_and_owner_is_emailed(): void
    {
        Notification::fake();
        $user = $this->makeUser();

        // A new IP each time sidesteps the 5/min limiter so we can reach 10 failures.
        for ($i = 1; $i <= 10; $i++) {
            $this->login(['password' => 'wrong'], ip: "10.0.1.$i");
        }

        $this->login(ip: '10.0.1.99')->assertSessionHasErrors('email');
        $this->assertStringContainsString('temporarily locked', session('errors')->first('email'));
        $this->assertGuest();

        Notification::assertSentToTimes($user, AccountLockedNotification::class, 1);
    }

    public function test_unknown_emails_get_the_same_lockout_behaviour(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->login(['email' => 'ghost@example.com', 'password' => 'x'], ip: "10.0.2.$i");
        }

        $this->login(['email' => 'ghost@example.com'], ip: '10.0.2.99')->assertSessionHasErrors('email');
        $this->assertStringContainsString('temporarily locked', session('errors')->first('email'));
    }

    public function test_successful_login_resets_the_failure_counter(): void
    {
        $this->makeUser();

        for ($i = 1; $i <= 9; $i++) {
            $this->login(['password' => 'wrong'], ip: "10.0.3.$i");
        }

        $this->login(ip: '10.0.3.50')->assertRedirect(route('dashboard'));
        $this->post('/logout');

        // Another nine failures would lock the account if the counter had not been reset.
        for ($i = 1; $i <= 9; $i++) {
            $this->login(['password' => 'wrong'], ip: "10.0.4.$i");
        }

        $this->login(ip: '10.0.4.50')->assertRedirect(route('dashboard'));
    }

    public function test_login_from_a_new_device_sends_an_alert_but_the_first_login_does_not(): void
    {
        Notification::fake();
        $user = $this->makeUser();

        $this->login(ip: '10.0.5.1', agent: 'Browser A');
        Notification::assertNothingSent(); // first ever login: nothing to compare with
        $this->post('/logout');

        $this->login(ip: '10.0.5.1', agent: 'Browser A');
        Notification::assertNothingSent(); // same device
        $this->post('/logout');

        $this->login(ip: '10.0.5.2', agent: 'Browser A');
        Notification::assertSentToTimes($user, NewDeviceLoginNotification::class, 1);
    }

    public function test_logout_ends_the_session(): void
    {
        $this->makeUser();
        $this->login();

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_logged_in_users_are_redirected_away_from_login(): void
    {
        $this->actingAs($this->makeUser())->get('/login')->assertRedirect(route('dashboard'));
    }

    public function test_validation_requires_both_fields(): void
    {
        $this->post('/login', [])->assertSessionHasErrors(['email', 'password']);
    }
}
