<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\Auth\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Str0ng!Passw0rd';

    private function currentCode(User $user): string
    {
        return app(Google2FA::class)->getCurrentOtp($user->fresh()->two_factor_secret);
    }

    /**
     * @return array{0: User, 1: list<string>} the user (2FA on) and their plain recovery codes
     */
    private function userWithTwoFactor(): array
    {
        $user = User::factory()->create([
            'email' => 'jane@example.com',
            'password' => Hash::make(self::PASSWORD),
        ]);

        $service = app(TwoFactorService::class);
        $service->beginSetup($user);
        $codes = $service->confirmSetup($user, $this->currentCode($user));

        return [$user->fresh(), $codes];
    }

    private function passwordStep(): void
    {
        $this->post('/login', ['email' => 'jane@example.com', 'password' => self::PASSWORD]);
    }

    public function test_security_page_requires_login(): void
    {
        $this->get('/settings/security')->assertRedirect(route('login'));
    }

    public function test_user_can_enable_two_factor_and_receives_recovery_codes(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/settings/security/two-factor', ['current_password' => 'wrong'])
            ->assertSessionHasErrorsIn('enableTwoFactor', 'current_password');
        $this->assertNull($user->fresh()->two_factor_secret);

        $this->actingAs($user)->post('/settings/security/two-factor', ['current_password' => 'password']);
        $user->refresh();
        $this->assertNotNull($user->two_factor_secret);
        $this->assertFalse($user->hasTwoFactorEnabled()); // not active until confirmed

        $this->actingAs($user)->get('/settings/security')->assertOk()->assertSee('<svg', false);

        $this->actingAs($user)->post('/settings/security/two-factor/confirm', ['code' => '000000'])
            ->assertSessionHasErrors('code');
        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());

        $response = $this->actingAs($user)
            ->post('/settings/security/two-factor/confirm', ['code' => $this->currentCode($user)]);

        $response->assertRedirect(route('security.show'));
        $this->assertCount(8, session('recovery_codes'));
        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());
    }

    public function test_secret_and_recovery_codes_are_encrypted_at_rest(): void
    {
        [$user, $codes] = $this->userWithTwoFactor();

        $raw = DB::table('users')->where('id', $user->id)->first();

        $this->assertNotSame($user->two_factor_secret, $raw->two_factor_secret);
        $this->assertStringNotContainsString($codes[0], $raw->two_factor_recovery_codes);
    }

    public function test_login_with_two_factor_requires_the_second_step(): void
    {
        [$user] = $this->userWithTwoFactor();

        $this->passwordStep();
        $this->assertGuest();
        $this->get('/two-factor-challenge')->assertOk();

        $this->post('/two-factor-challenge', ['code' => $this->currentCode($user)])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_code_is_rejected_and_logged(): void
    {
        [$user] = $this->userWithTwoFactor();

        $this->passwordStep();
        $this->post('/two-factor-challenge', ['code' => '123456'])->assertSessionHasErrors('code');

        $this->assertGuest();
        $this->assertDatabaseHas('login_histories', ['user_id' => $user->id, 'successful' => false]);
    }

    public function test_a_used_code_cannot_be_replayed(): void
    {
        [$user] = $this->userWithTwoFactor();
        $code = $this->currentCode($user);

        $this->passwordStep();
        $this->post('/two-factor-challenge', ['code' => $code])->assertRedirect(route('dashboard'));
        $this->post('/logout');

        $this->passwordStep();
        $this->post('/two-factor-challenge', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_recovery_code_works_once(): void
    {
        [$user, $codes] = $this->userWithTwoFactor();

        $this->passwordStep();
        $this->post('/two-factor-challenge', ['recovery_code' => strtoupper($codes[0])])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertSame(7, app(TwoFactorService::class)->recoveryCodesRemaining($user->fresh()));
        $this->post('/logout');

        $this->passwordStep();
        $this->post('/two-factor-challenge', ['recovery_code' => $codes[0]])
            ->assertSessionHasErrors('recovery_code');
        $this->assertGuest();
    }

    public function test_challenge_page_redirects_when_password_step_was_skipped(): void
    {
        $this->get('/two-factor-challenge')->assertRedirect(route('login'));
        $this->post('/two-factor-challenge', ['code' => '123456'])->assertRedirect(route('login'));
    }

    public function test_disabling_requires_the_current_password(): void
    {
        [$user] = $this->userWithTwoFactor();

        $this->actingAs($user)->delete('/settings/security/two-factor', ['current_password' => 'nope'])
            ->assertSessionHasErrors('current_password');
        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());

        $this->actingAs($user)->delete('/settings/security/two-factor', ['current_password' => self::PASSWORD])
            ->assertRedirect(route('security.show'));

        $fresh = $user->fresh();
        $this->assertFalse($fresh->hasTwoFactorEnabled());
        $this->assertNull($fresh->two_factor_secret);
    }
}
