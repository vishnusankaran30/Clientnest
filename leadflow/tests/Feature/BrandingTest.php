<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\PasswordChangedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.name' => 'ClientNest']);
    }

    public function test_pages_show_the_logo_favicons_and_font(): void
    {
        $response = $this->get('/login')
            ->assertSee('images/logo.svg')
            ->assertSee('favicon-32x32.png')
            ->assertSee('site.webmanifest')
            ->assertSee('Welcome back to ClientNest.');

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("font-src 'self' https://fonts.gstatic.com", $csp);
    }

    public function test_every_password_field_has_a_show_button(): void
    {
        foreach (['/login' => 1, '/register' => 2, '/reset-password/token' => 2] as $url => $fields) {
            $html = $this->get($url)->assertOk()->getContent();

            $this->assertSame($fields, substr_count($html, 'aria-label="Show password"'), $url);
            $this->assertSame($fields, substr_count($html, 'type="password"'), $url);
        }

        // Change password (3), enable 2FA (1) and log out other devices (1).
        $html = $this->actingAs(User::factory()->create())->get('/settings/security')->getContent();
        $this->assertSame(5, substr_count($html, 'aria-label="Show password"'));
        $this->assertSame(5, substr_count($html, 'type="password"'));

        foreach (['current_password', 'password', 'password_confirmation'] as $name) {
            $this->assertStringContainsString('name="'.$name.'"', $html);
        }

        $html = $this->get('/settings/profile')->getContent();
        $this->assertSame(1, substr_count($html, 'aria-label="Show password"'));
    }

    public function test_passwords_are_never_refilled(): void
    {
        $this->from('/register')->post('/register', ['password' => 'Secret@12345']);

        $this->get('/register')->assertDontSee('Secret@12345');
    }

    public function test_emails_carry_the_name_and_logo(): void
    {
        $mail = (new PasswordChangedNotification('127.0.0.1', now()));
        $message = $mail->toMail(User::factory()->create());

        $this->assertStringContainsString('ClientNest', $message->subject);
        $this->assertStringContainsString('images/logo.png', (string) $message->render());
    }
}
