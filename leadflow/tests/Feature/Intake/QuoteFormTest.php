<?php

namespace Tests\Feature\Intake;

use App\Enums\LeadSource;
use App\Models\Company;
use App\Models\Lead;
use App\Models\Note;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuoteFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_creates_a_website_lead(): void
    {
        $company = Company::factory()->create();
        $url = "/quote/{$company->public_key}";

        $this->get($url)->assertOk()->assertSee('Get a Free Quote');
        $this->post($url, [
            'name' => 'Visitor', 'email' => 'V@Example.com', 'message' => 'Kitchen',
            'value' => 999, 'status' => 'won', // ignored
        ])->assertSessionHasNoErrors()->assertSessionHas('status');

        $lead = Lead::sole();
        $this->assertSame(LeadSource::Website, $lead->source);
        $this->assertSame($company->id, $lead->company_id);
        $this->assertSame('new', $lead->status->value);
        $this->assertSame('0.00', $lead->value);
        $this->assertNull($lead->assigned_to);
        $this->assertStringContainsString('Kitchen', Note::sole()->body);

        // A repeat enquiry adds a note, not a second lead.
        $this->post($url, ['name' => 'Visitor', 'email' => 'v@example.com', 'message' => 'Wardrobe'])
            ->assertSessionHas('status');
        $this->assertDatabaseCount('leads', 1);
        $this->assertDatabaseCount('notes', 2);
    }

    public function test_honeypot_validation_unknown_key_and_rate_limit(): void
    {
        $company = Company::factory()->create();
        $url = "/quote/{$company->public_key}";

        $this->post($url, ['name' => 'Bot', 'email' => 'b@example.com', 'website_url' => 'http://spam'])
            ->assertSessionHasErrors('form');
        $this->post($url, ['name' => 'No contact'])->assertSessionHasErrors(['email', 'phone']);
        $this->get('/quote/unknown')->assertNotFound();
        $this->assertDatabaseCount('leads', 0);

        $this->post($url, []);
        $this->post($url, [])->assertTooManyRequests();
    }
}
