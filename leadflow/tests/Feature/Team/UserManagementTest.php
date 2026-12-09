<?php

namespace Tests\Feature\Team;

use App\Jobs\SendPasswordResetLink;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_users_cannot_reach_team_pages(): void
    {
        $sales = User::factory()->create();
        $colleague = User::factory()->create(['company_id' => $sales->company_id]);

        $this->actingAs($sales)->get('/team')->assertForbidden();
        $this->post('/team/invitations', ['email' => 'x@example.com'])->assertForbidden();
        $this->patch("/team/users/{$colleague->id}/deactivate")->assertForbidden();
        $this->get('/dashboard')->assertDontSee(route('team.index'));
        $this->assertTrue($colleague->refresh()->isActive());
    }

    public function test_admin_sees_only_own_company(): void
    {
        $admin = User::factory()->admin()->create();
        $mine = User::factory()->create(['company_id' => $admin->company_id]);
        $other = User::factory()->create();

        $this->actingAs($admin)->get('/team')->assertOk()->assertSee($mine->email)->assertDontSee($other->email);
        $this->patch("/team/users/{$other->id}/deactivate")->assertNotFound();
        $this->assertTrue($other->refresh()->isActive());
    }

    public function test_admin_cannot_deactivate_themselves(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patch("/team/users/{$admin->id}/deactivate")->assertForbidden();
    }

    public function test_deactivation_ends_access_and_activation_restores_it(): void
    {
        $admin = User::factory()->admin()->create();
        $sales = User::factory()->create(['company_id' => $admin->company_id]);
        UserSession::query()->insert(['id' => 'sales', 'user_id' => $sales->id, 'payload' => '', 'last_activity' => time()]);

        $this->actingAs($admin)->patch("/team/users/{$sales->id}/deactivate")->assertRedirect();

        $this->assertFalse($sales->refresh()->isActive());
        $this->assertDatabaseMissing('sessions', ['id' => 'sales']);

        // A leftover session is ended on its next request.
        $this->actingAs($sales)->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();

        // Signing in fails with the same generic message.
        $this->post('/login', ['email' => $sales->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Invalid credentials.']);
        $this->assertGuest();

        $this->actingAs($admin)->patch("/team/users/{$sales->id}/activate");
        $this->post('/logout');
        $this->post('/login', ['email' => $sales->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
    }

    public function test_deactivated_users_get_no_reset_email(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $user->deactivated_at = now();
        $user->save();

        SendPasswordResetLink::dispatch($user->email);

        Notification::assertNothingSent();
    }
}
