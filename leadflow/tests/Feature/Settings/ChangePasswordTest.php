<?php

namespace Tests\Feature\Settings;

use App\Models\PasswordResetToken;
use App\Models\User;
use App\Models\UserSession;
use App\Notifications\PasswordChangedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ChangePasswordTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PASSWORD = 'N3w!Passw0rd-xyz';

    public function test_password_can_be_changed(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        UserSession::query()->insert(['id' => 'elsewhere', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $record = new PasswordResetToken();
        $record->email = $user->email;
        $record->token = 'x';
        $record->save();

        $this->change($user)->assertRedirect(route('security.show'))->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->refresh()->password));
        $this->assertAuthenticatedAs($user); // this browser stays signed in
        $this->assertDatabaseMissing('sessions', ['id' => 'elsewhere']);
        $this->assertDatabaseCount('password_reset_tokens', 0);
        Notification::assertSentTo($user, PasswordChangedNotification::class);
    }

    public function test_current_password_is_required_and_checked(): void
    {
        $user = User::factory()->create();

        $this->change($user, current: 'wrong')
            ->assertSessionHasErrorsIn('updatePassword', 'current_password');

        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }

    public function test_new_password_must_be_strong(): void
    {
        $this->change(User::factory()->create(), new: 'weak')
            ->assertSessionHasErrorsIn('updatePassword', 'password');
    }

    public function test_guessing_the_current_password_is_throttled(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->change($user, current: 'wrong');
        }

        $this->change($user, current: 'wrong')->assertTooManyRequests();
    }

    private function change(User $user, string $current = 'password', string $new = self::NEW_PASSWORD): TestResponse
    {
        return $this->actingAs($user)->put('/settings/security/password', [
            'current_password' => $current,
            'password' => $new,
            'password_confirmation' => $new,
        ]);
    }
}
