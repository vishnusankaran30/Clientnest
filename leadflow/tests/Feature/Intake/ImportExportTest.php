<?php

namespace Tests\Feature\Intake;

use App\Jobs\ImportLeads;
use App\Models\Lead;
use App\Models\LeadImport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ImportExportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->admin = User::factory()->admin()->create();
    }

    public function test_sample_file_is_previewed_then_imported(): void
    {
        $this->upload(file_get_contents(storage_path('samples/leads.csv')))->assertRedirect();
        $import = LeadImport::sole();

        $this->get("/leads/import/{$import->id}")
            ->assertOk()
            ->assertViewHas('result', fn ($r) => count($r['valid']) === 4 && count($r['errors']) === 2)
            ->assertSee('Line 6')
            ->assertSee('Duplicate email within this file');
        $this->assertDatabaseCount('leads', 0); // preview changes nothing

        $this->post("/leads/import/{$import->id}/confirm"); // queue is "sync" in tests

        $this->assertSame(4, Lead::where('source', 'import')->where('company_id', $this->admin->company_id)->count());
        $this->assertSame([LeadImport::COMPLETED, 4, 2], [
            $import->refresh()->status, $import->imported_count, $import->skipped_count,
        ]);
        Storage::disk('local')->assertMissing($import->path);

        $this->post("/leads/import/{$import->id}/confirm");
        $this->assertDatabaseCount('leads', 4);
    }

    public function test_confirm_queues_one_job(): void
    {
        Queue::fake();
        $this->upload("name,email\nA,a@example.com\n");
        $id = LeadImport::sole()->id;

        $this->post("/leads/import/$id/confirm");
        $this->post("/leads/import/$id/confirm");

        Queue::assertPushed(ImportLeads::class, 1);
    }

    public function test_bad_files_and_other_users_are_refused(): void
    {
        $this->upload("foo,bar\n1,2\n")->assertSessionHasErrors('file');
        $this->upload("name,email\nA,a@example.com\n", 'x.php')->assertSessionHasErrors('file');
        $this->assertDatabaseCount('lead_imports', 0);

        $this->upload("name,email\nA,a@example.com\n");
        $id = LeadImport::sole()->id;

        $this->actingAs(User::factory()->admin()->create())->get("/leads/import/$id")->assertNotFound();
        $this->post("/leads/import/$id/confirm")->assertNotFound();
        $this->actingAs(User::factory()->create())->get('/leads/import')->assertForbidden();
    }

    public function test_export_respects_visibility_filters_and_neutralises_formulas(): void
    {
        $sales = User::factory()->create(['company_id' => $this->admin->company_id]);
        Lead::factory()->assignedTo($sales)->create(['name' => '=HYPERLINK("x")', 'status' => 'won']);
        Lead::factory()->assignedTo($sales)->create(['name' => 'Filtered Out', 'status' => 'new']);
        Lead::factory()->create(['company_id' => $this->admin->company_id, 'name' => 'Not Mine', 'status' => 'won']);
        Lead::factory()->create(['name' => 'Foreign', 'status' => 'won']);

        $csv = $this->actingAs($sales)->get('/leads/export?status=won')->assertOk()->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString('Filtered Out', $csv);
        $this->assertStringNotContainsString('Not Mine', $csv);
        $this->assertStringNotContainsString('Foreign', $csv);
    }

    private function upload(string $contents, string $name = 'leads.csv'): TestResponse
    {
        return $this->actingAs($this->admin)
            ->post('/leads/import', ['file' => UploadedFile::fake()->createWithContent($name, $contents)]);
    }
}
