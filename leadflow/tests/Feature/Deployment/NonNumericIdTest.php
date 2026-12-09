<?php

namespace Tests\Feature\Deployment;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NonNumericIdTest extends TestCase
{
    use RefreshDatabase;

    /** PostgreSQL would raise a database error for "abc" as an id; the route must refuse it first. */
    public function test_a_non_numeric_id_is_a_404_not_a_500(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->get('/leads/abc')->assertNotFound();
        $this->actingAs($user)->get('/customers/abc')->assertNotFound();
    }
}
