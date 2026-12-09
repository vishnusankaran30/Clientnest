<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\Note;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_the_demo_company_users_and_leads(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertSame(1, Company::count());
        $this->assertSame(4, User::count());
        $this->assertSame(1, User::where('role', 'admin')->count());
        $this->assertSame(100, Lead::count());
        $this->assertSame(5, Lead::distinct()->count('status'));
        $this->assertSame(4, Lead::distinct()->count('source'));
        $this->assertGreaterThanOrEqual(12, Lead::where('created_at', '>=', now()->startOfWeek())->count());
        $this->assertSame(0, Lead::where('created_at', '>', now())->count());
        $this->assertGreaterThan(0, Note::count());
        $this->assertSame(80, ActivityLog::count());
        $this->assertGreaterThan(0, FollowUp::query()->overdue()->count());
        $this->assertGreaterThan(0, FollowUp::query()->dueToday()->count());
    }

    public function test_running_it_twice_adds_nothing(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertSame(4, User::count());
        $this->assertSame(100, Lead::count());
    }

    public function test_it_fills_a_demo_company_that_has_no_leads_yet(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'demo@clientnest.test']);

        $this->seed(DemoSeeder::class);

        $this->assertSame(1, Company::count());
        $this->assertSame(100, $admin->company->leads()->count());
    }

    public function test_the_demo_login_works(): void
    {
        $this->seed(DemoSeeder::class);

        $this->post('/login', ['email' => 'demo@clientnest.test', 'password' => 'Demo@1234'])
            ->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk();
    }

    public function test_nothing_is_seeded_in_production(): void
    {
        $this->app['env'] = 'production';

        // Run the seeder directly: db:seed itself asks for confirmation in production.
        (new \Database\Seeders\DemoSeeder())->run();

        $this->assertSame(0, User::count());
    }
}
