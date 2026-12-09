<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Asha Kumar',
            'company_name' => 'Acme Interiors',
            'email' => 'asha@example.com',
            'password' => 'Str0ng!Passw0rd',
            'password_confirmation' => 'Str0ng!Passw0rd',
        ], $overrides);
    }

    public function test_registration_form_renders(): void
    {
        $this->get('/register')->assertOk()->assertSee('Create your account');
    }

    public function test_user_can_register_and_becomes_company_admin(): void
    {
        Notification::fake();

        $response = $this->post('/register', $this->validData());

        $response->assertRedirect(route('verification.notice'));
        $this->assertAuthenticated();

        $user = User::where('email', 'asha@example.com')->firstOrFail();
        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertSame('Acme Interiors', $user->company->name);
        $this->assertNull($user->email_verified_at);

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_password_is_stored_hashed(): void
    {
        $this->post('/register', $this->validData());

        $user = User::firstWhere('email', 'asha@example.com');
        $this->assertNotSame('Str0ng!Passw0rd', $user->password);
        $this->assertTrue(Hash::check('Str0ng!Passw0rd', $user->password));
    }

    public function test_each_signup_creates_its_own_company(): void
    {
        $this->post('/register', $this->validData());
        auth()->logout();
        $this->post('/register', $this->validData(['email' => 'second@example.com']));

        $this->assertSame(2, Company::count());
        $this->assertSame(2, User::where('role', UserRole::Admin)->count());
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function weakPasswords(): array
    {
        return [
            'too short' => ['Ab1!'],
            'no uppercase' => ['str0ng!passw0rd'],
            'no lowercase' => ['STR0NG!PASSW0RD'],
            'no number' => ['Strong!Password'],
            'no symbol' => ['Str0ngPassw0rd'],
        ];
    }

    #[DataProvider('weakPasswords')]
    public function test_weak_passwords_are_rejected(string $password): void
    {
        $this->post('/register', $this->validData([
            'password' => $password,
            'password_confirmation' => $password,
        ]))->assertSessionHasErrors('password');

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_password_confirmation_must_match(): void
    {
        $this->post('/register', $this->validData(['password_confirmation' => 'Different1!Pass']))
            ->assertSessionHasErrors('password');
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'asha@example.com']);

        $this->post('/register', $this->validData(['email' => 'ASHA@example.com']))
            ->assertSessionHasErrors('email');
    }

    public function test_required_fields_are_validated(): void
    {
        $this->post('/register', [])
            ->assertSessionHasErrors(['name', 'company_name', 'email', 'password']);
    }

    public function test_honeypot_blocks_bots(): void
    {
        $this->post('/register', $this->validData(['website_url' => 'http://spam.example']))
            ->assertSessionHasErrors('form');

        $this->assertSame(0, User::count());
        $this->assertGuest();
    }

    public function test_signup_is_rate_limited(): void
    {
        // Limit is 3 per minute per IP; failed attempts count too.
        for ($i = 0; $i < 3; $i++) {
            $this->post('/register', []);
        }

        $this->post('/register', $this->validData())->assertStatus(429);
        $this->assertSame(0, User::count());
    }

    public function test_logged_in_users_cannot_see_the_register_page(): void
    {
        $this->actingAs(User::factory()->create())->get('/register')
            ->assertRedirect(route('dashboard'));
    }
}
