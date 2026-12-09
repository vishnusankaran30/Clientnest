<?php

namespace Tests\Feature\Auth;

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Jobs\SendPasswordResetLink;
use App\Models\PasswordResetToken;
use App\Models\User;
use App\Models\UserSession;
use App\Notifications\PasswordChangedNotification;
use App\Notifications\ResetPasswordNotification;
use App\Services\Auth\PasswordResetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PASSWORD = 'N3w!Passw0rd-xyz';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->user = User::factory()->create(['email' => 'jane@example.com']);
    }

    public function test_pages_render(): void
    {
        $this->get('/forgot-password')->assertOk()->assertSee('Send reset link');
        $this->get('/reset-password/abc?email=jane@example.com')
            ->assertOk()
            ->assertSee('jane@example.com')
            ->assertHeader('Referrer-Policy', 'no-referrer');
    }

    public function test_token_is_stored_hashed(): void
    {
        $token = $this->requestToken();
        $stored = PasswordResetToken::findOrFail('jane@example.com')->token;

        $this->assertNotSame($token, $stored);
        $this->assertTrue(Hash::check($token, $stored));
    }

    public function test_known_and_unknown_emails_get_the_same_response(): void
    {
        $this->post('/forgot-password', ['email' => 'jane@example.com'])
            ->assertSessionHas('status', ForgotPasswordController::STATUS);
        $this->post('/forgot-password', ['email' => 'nobody@example.com'])
            ->assertSessionHas('status', ForgotPasswordController::STATUS)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('password_reset_tokens', 1);
        Notification::assertCount(1);
    }

    public function test_the_request_only_queues_a_job(): void
    {
        Queue::fake();

        $this->post('/forgot-password', ['email' => 'nobody@example.com']);

        Queue::assertPushed(SendPasswordResetLink::class);
    }

    public function test_one_email_per_address_per_minute(): void
    {
        $this->requestToken();
        $this->post('/forgot-password', ['email' => 'jane@example.com']);
        Notification::assertSentToTimes($this->user, ResetPasswordNotification::class, 1);

        $this->travel(61)->seconds();
        $this->post('/forgot-password', ['email' => 'jane@example.com']);
        Notification::assertSentToTimes($this->user, ResetPasswordNotification::class, 2);
    }

    public function test_requests_are_throttled_per_ip(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->post('/forgot-password', ['email' => "x$i@example.com"])->assertRedirect();
        }

        $this->post('/forgot-password', ['email' => 'x3@example.com'])->assertTooManyRequests();
    }

    public function test_password_can_be_reset_and_all_sessions_end(): void
    {
        $other = User::factory()->create();

        foreach (['a' => $this->user, 'b' => $this->user, 'c' => $other] as $id => $owner) {
            UserSession::query()->insert(['id' => $id, 'user_id' => $owner->id, 'payload' => '', 'last_activity' => time()]);
        }

        $oldRememberToken = $this->user->remember_token;

        $this->reset($this->requestToken())->assertRedirect(route('login'));

        $this->user->refresh();
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $this->user->password));
        $this->assertNotSame($oldRememberToken, $this->user->remember_token);
        $this->assertSame(['c'], UserSession::query()->pluck('id')->all());
        $this->assertGuest();
        Notification::assertSentTo($this->user, PasswordChangedNotification::class);
    }

    public function test_token_works_only_once(): void
    {
        $token = $this->requestToken();
        $this->reset($token)->assertSessionHasNoErrors();

        $this->reset($token, 'An0ther!Passw0rd')
            ->assertSessionHasErrors(['form' => PasswordResetService::INVALID_LINK]);
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $this->user->refresh()->password));
    }

    public function test_token_expires_after_sixty_minutes(): void
    {
        $token = $this->requestToken();

        $this->travel(61)->minutes();

        $this->reset($token)->assertSessionHasErrors(['form' => PasswordResetService::INVALID_LINK]);
    }

    public function test_wrong_token_is_rejected(): void
    {
        $this->requestToken();

        $this->reset('not-the-token')->assertSessionHasErrors('form');
        $this->assertTrue(Hash::check('password', $this->user->refresh()->password));
    }

    public function test_weak_password_does_not_use_up_the_token(): void
    {
        $token = $this->requestToken();

        $this->reset($token, 'weak')->assertSessionHasErrors('password');
        $this->reset($token)->assertSessionHasNoErrors();
    }

    public function test_reset_link_uses_app_url_not_the_host_header(): void
    {
        config(['app.url' => 'https://crm.example.test']);

        $url = (new ResetPasswordNotification('abc', 60))->url('jane@example.com');

        $this->assertStringStartsWith('https://crm.example.test/reset-password/abc', $url);
    }

    public function test_pending_two_factor_login_dies_when_the_password_changes(): void
    {
        $this->user->two_factor_secret = 'JBSWY3DPEHPK3PXP';
        $this->user->two_factor_confirmed_at = now();
        $this->user->save();

        // Someone who knows the old password is waiting at the 2FA step.
        $this->post('/login', ['email' => 'jane@example.com', 'password' => 'password'])
            ->assertRedirect(route('two-factor.challenge'));

        $this->user->password = Hash::make(self::NEW_PASSWORD);
        $this->user->save();

        $this->get('/two-factor-challenge')->assertRedirect(route('login'));
    }

    private function requestToken(): string
    {
        $this->post('/forgot-password', ['email' => 'jane@example.com']);

        return Notification::sent($this->user, ResetPasswordNotification::class)->last()->token;
    }

    private function reset(string $token, string $password = self::NEW_PASSWORD): TestResponse
    {
        return $this->post('/reset-password', [
            'token' => $token,
            'email' => 'jane@example.com',
            'password' => $password,
            'password_confirmation' => $password,
        ]);
    }
}
