<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use App\Notifications\EmailChangedNotification;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_name_can_change_without_password_or_reverification(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/settings/profile')->assertOk();
        $this->actingAs($user)->put('/settings/profile', ['name' => 'New Name', 'email' => $user->email])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors();

        $this->assertSame('New Name', $user->refresh()->name);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_changing_email_needs_the_password(): void
    {
        $user = User::factory()->create(['email' => 'old@example.com']);

        $this->actingAs($user)->put('/settings/profile', ['name' => $user->name, 'email' => 'new@example.com'])
            ->assertSessionHasErrorsIn('updateProfile', 'current_password');

        $this->assertSame('old@example.com', $user->refresh()->email);
    }

    public function test_changing_email_requires_verification_again_and_warns_the_old_address(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'old@example.com']);

        $this->actingAs($user)->put('/settings/profile', [
            'name' => $user->name,
            'email' => 'new@example.com',
            'current_password' => 'password',
        ])->assertRedirect(route('verification.notice'));

        $this->assertNull($user->refresh()->email_verified_at);
        $this->get('/dashboard')->assertRedirect(route('verification.notice'));
        Notification::assertSentTo($user, VerifyEmail::class);
        Notification::assertSentTo(
            new AnonymousNotifiable(),
            EmailChangedNotification::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'old@example.com',
        );
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs(User::factory()->create())
            ->put('/settings/profile', ['name' => 'A', 'email' => 'taken@example.com', 'current_password' => 'password'])
            ->assertSessionHasErrorsIn('updateProfile', 'email');
    }

    public function test_avatar_is_redrawn_and_stored_privately_and_old_one_deleted(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)->post('/settings/profile/avatar', [
            'avatar' => UploadedFile::fake()->image('me.png', 600, 400),
        ])->assertSessionHasNoErrors();

        $first = $user->refresh()->avatar_path;
        Storage::disk('local')->assertExists($first);
        $this->assertStringEndsWith('.jpg', $first);
        $this->assertSame([256, 256], array_slice(getimagesizefromstring(Storage::disk('local')->get($first)), 0, 2));

        $this->post('/settings/profile/avatar', ['avatar' => UploadedFile::fake()->image('two.jpg')]);

        Storage::disk('local')->assertMissing($first);
        $this->get($user->refresh()->avatarUrl())->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->delete('/settings/profile/avatar');
        $this->assertNull($user->refresh()->avatar_path);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_dangerous_or_oversized_uploads_are_rejected(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());

        $files = [
            UploadedFile::fake()->createWithContent('shell.jpg', '<?php echo 1;'),
            UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'),
            UploadedFile::fake()->image('big.jpg')->size(3000),
            UploadedFile::fake()->image('huge.png', 4001, 10),
        ];

        foreach ($files as $file) {
            $this->post('/settings/profile/avatar', ['avatar' => $file])
                ->assertSessionHasErrorsIn('updateAvatar', 'avatar');
            $this->travel(61)->seconds(); // stay under the rate limit
        }

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_avatars_are_hidden_from_other_companies(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $this->actingAs($owner)->post('/settings/profile/avatar', ['avatar' => UploadedFile::fake()->image('a.jpg')]);
        $url = $owner->refresh()->avatarUrl();

        $colleague = User::factory()->create(['company_id' => $owner->company_id]);

        $this->actingAs($colleague)->get($url)->assertOk();
        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
    }
}
