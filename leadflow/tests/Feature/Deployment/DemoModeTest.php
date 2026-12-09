<?php

namespace Tests\Feature\Deployment;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoModeTest extends TestCase
{
    use RefreshDatabase;

    private function demoOn(): void
    {
        config(['demo.enabled' => true, 'demo.avatar_uploads' => false]);
    }

    public function test_banner_and_credentials_are_hidden_when_demo_mode_is_off(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('data resets daily')
            ->assertDontSee(config('demo.password'));
    }

    public function test_banner_and_credentials_show_in_demo_mode(): void
    {
        $this->demoOn();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Demo')
            ->assertSee('data resets daily')
            ->assertSee(config('demo.email'))
            ->assertSee(config('demo.password'));
    }

    public function test_demo_account_cannot_change_password_or_email(): void
    {
        $this->demoOn();
        $demo = User::factory()->create(['email' => config('demo.email'), 'email_verified_at' => now()]);

        $this->actingAs($demo)->put(route('security.password.update'), [
            'current_password' => 'password', 'password' => 'New@Passw0rd!', 'password_confirmation' => 'New@Passw0rd!',
        ])->assertSessionHasErrors('form');

        $this->actingAs($demo)->put(route('profile.update'), [
            'name' => 'Hacker', 'email' => 'attacker@example.com', 'current_password' => 'password',
        ])->assertSessionHasErrors('form');

        $this->assertSame(config('demo.email'), $demo->fresh()->email);
    }

    public function test_demo_account_can_still_rename_itself(): void
    {
        $this->demoOn();
        $demo = User::factory()->create(['email' => config('demo.email'), 'email_verified_at' => now()]);

        $this->actingAs($demo)->put(route('profile.update'), ['name' => 'Renamed', 'email' => config('demo.email')])
            ->assertSessionHasNoErrors();

        $this->assertSame('Renamed', $demo->fresh()->name);
    }

    public function test_other_users_are_not_restricted_in_demo_mode(): void
    {
        $this->demoOn();
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->put(route('profile.update'), ['name' => 'Fine', 'email' => $user->email])
            ->assertSessionHasNoErrors();
    }

    public function test_avatar_upload_is_refused_when_disabled(): void
    {
        $this->demoOn();
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->post(route('profile.avatar.update'))->assertRedirect(route('profile.edit'));
        $this->actingAs($user)->get(route('profile.edit'))->assertSee('Photo uploads are turned off');
    }

    public function test_reset_command_refuses_to_run_outside_demo_mode(): void
    {
        User::factory()->create();

        $this->artisan('demo:reset', ['--force' => true])->assertFailed();

        $this->assertSame(1, User::count());
    }

    public function test_reset_command_wipes_and_reseeds_in_demo_mode(): void
    {
        $this->demoOn();
        DB::rollBack(); // migrate:fresh cannot run inside RefreshDatabase's transaction on SQLite
        User::factory()->create(['email' => 'stranger@example.com']);

        $this->artisan('demo:reset', ['--force' => true])->assertSuccessful();

        $this->assertDatabaseMissing('users', ['email' => 'stranger@example.com']);
        $this->assertDatabaseHas('users', ['email' => config('demo.email')]);
    }

    public function test_if_empty_option_never_wipes_existing_data(): void
    {
        $this->demoOn();
        User::factory()->create(['email' => 'keep@example.com']);

        $this->artisan('demo:reset', ['--if-empty' => true])->assertSuccessful();

        $this->assertDatabaseHas('users', ['email' => 'keep@example.com']);
        $this->assertDatabaseMissing('users', ['email' => config('demo.email')]);
    }

    public function test_seeders_run_in_production_only_in_demo_mode(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->runSeeder();
        $this->assertDatabaseMissing('users', ['email' => config('demo.email')]);

        $this->demoOn();
        $this->runSeeder();
        $this->assertDatabaseHas('users', ['email' => config('demo.email')]);
    }

    /** db:seed would ask for confirmation in production, so call the seeder directly. */
    private function runSeeder(): void
    {
        app(DatabaseSeeder::class)->setContainer($this->app)->__invoke();
    }
}
