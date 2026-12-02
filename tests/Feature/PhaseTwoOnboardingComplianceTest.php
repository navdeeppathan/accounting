<?php

namespace Tests\Feature;

use App\Models\AmlCheck;
use App\Models\BulkImportBatch;
use App\Models\Client;
use App\Models\ClientType;
use App\Models\CompaniesHouseAlert;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseTwoOnboardingComplianceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_client_workspace_tabs_notes_contacts_and_private_documents(): void
    {
        Storage::fake('private');
        $accountant = User::where('email', 'priya@ledgerflow.test')->firstOrFail();
        $client = Client::where('company_name', 'Sunrise Bakery Ltd')->firstOrFail();

        foreach (['details', 'documents', 'tasks', 'billing', 'notes', 'aml'] as $tab) {
            $this->actingAs($accountant)
                ->get("/clients/{$client->id}?tab={$tab}")
                ->assertOk();
        }

        $this->actingAs($accountant)->post("/clients/{$client->id}/contacts", [
            'name' => 'Oliver Baker',
            'role_title' => 'Managing Director',
            'email' => 'oliver@sunrisebakery.co.uk',
            'is_primary' => '1',
        ])->assertRedirect("/clients/{$client->id}?tab=details");

        $this->assertDatabaseHas('client_contacts', [
            'client_id' => $client->id,
            'name' => 'Oliver Baker',
        ]);

        $this->actingAs($accountant)->post("/clients/{$client->id}/notes", [
            'note' => 'Client prefers quarterly VAT summary via portal.',
            'is_pinned' => '1',
        ])->assertRedirect("/clients/{$client->id}?tab=notes");

        $this->assertDatabaseHas('client_notes', [
            'client_id' => $client->id,
            'is_pinned' => 1,
        ]);

        $file = UploadedFile::fake()->create('accounts-2025.pdf', 120, 'application/pdf');
        $this->actingAs($accountant)->post("/clients/{$client->id}/documents", [
            'title' => '2025 Year-End Accounts',
            'category' => 'accounts',
            'file' => $file,
        ])->assertRedirect("/clients/{$client->id}?tab=documents");

        $doc = Document::where('client_id', $client->id)->where('title', '2025 Year-End Accounts')->firstOrFail();
        Storage::disk('private')->assertExists($doc->latestVersion->file_path);

        $this->actingAs($accountant)
            ->get("/clients/{$client->id}/documents/{$doc->id}/download")
            ->assertOk();

        $this->assertDatabaseHas('document_access_logs', [
            'document_id' => $doc->id,
            'action' => 'downloaded',
        ]);
    }

    public function test_companies_house_onboarding_and_nightly_change_detection(): void
    {
        $manager = User::where('email', 'manager@ledgerflow.test')->firstOrFail();
        $companyType = ClientType::where('slug', 'company')->firstOrFail();

        $this->actingAs($manager)
            ->get('/onboarding?q=Thames+Valley&company_number=09876543')
            ->assertOk()
            ->assertSee('Thames Valley Logistics Ltd');

        $this->actingAs($manager)->post('/onboarding', [
            'company_number' => '09876543',
            'client_type_id' => $companyType->id,
            'account_manager_id' => $manager->id,
            'email' => 'finance@thamesvalley.co.uk',
        ])->assertRedirect();

        $client = Client::where('company_number', '09876543')->firstOrFail();
        $this->assertEquals('Thames Valley Logistics Ltd', $client->company_name);
        $this->assertGreaterThanOrEqual(2, $client->contacts()->count());
        $this->assertGreaterThanOrEqual(3, $client->tasks()->count());

        // Simulate address drift locally and run nightly sync command
        $client->update(['address_line_1' => '1 Old Street', 'postcode' => 'RG1 1AA']);

        $this->artisan('clients:sync-companies-house')->assertExitCode(0);

        $alert = CompaniesHouseAlert::where('client_id', $client->id)->firstOrFail();
        $this->assertEquals('address_changed', $alert->change_type);
        $this->assertFalse($alert->is_acknowledged);

        $this->actingAs($manager)
            ->post("/clients/{$client->id}/alerts/{$alert->id}/acknowledge")
            ->assertRedirect("/clients/{$client->id}?tab=details");

        $this->assertTrue($alert->fresh()->is_acknowledged);
    }

    public function test_bulk_csv_onboarding_validates_fixes_errors_and_commits(): void
    {
        $manager = User::where('email', 'manager@ledgerflow.test')->firstOrFail();

        $this->actingAs($manager)->get('/bulk-onboarding/template')->assertOk();

        $csvContent = implode("\n", [
            'company_name,client_type_slug,company_number,utr_number,email,phone,city,postcode,onboarding_status',
            'Harbour Bakery Ltd,company,55443322,1231231231,info@harbourbakery.co.uk,02070001111,Bristol,BS1 1AA,active',
            'Bad Email Trader,solo_practice,,9998887776,not-an-email,07700900111,York,YO1 1AA,onboarding',
        ]);

        $csvFile = UploadedFile::fake()->createWithContent('import.csv', $csvContent);

        $this->actingAs($manager)->post('/bulk-onboarding/upload', [
            'csv_file' => $csvFile,
        ])->assertRedirect();

        $batch = BulkImportBatch::latest('id')->firstOrFail();
        $this->assertEquals(2, $batch->total_rows);
        $this->assertEquals(1, $batch->valid_rows);
        $this->assertEquals(1, $batch->error_rows);

        $errorRow = $batch->rows()->where('status', 'error')->firstOrFail();

        // Fix the invalid email inline
        $this->actingAs($manager)->put("/bulk-onboarding/{$batch->id}/rows/{$errorRow->id}", [
            'company_name' => 'Good Email Trader',
            'client_type_slug' => 'solo_practice',
            'email' => 'trader@goodemail.co.uk',
        ])->assertRedirect("/bulk-onboarding/{$batch->id}");

        $this->assertEquals(2, $batch->fresh()->valid_rows);
        $this->assertEquals(0, $batch->fresh()->error_rows);

        // Commit batch
        $this->actingAs($manager)->post("/bulk-onboarding/{$batch->id}/commit")
            ->assertRedirect("/bulk-onboarding/{$batch->id}");

        $this->assertDatabaseHas('clients', ['company_name' => 'Harbour Bakery Ltd']);
        $this->assertDatabaseHas('clients', ['company_name' => 'Good Email Trader']);
    }

    public function test_aml_kyc_check_uploads_docs_escalates_pep_risk_and_logs_immutable_audit(): void
    {
        Storage::fake('private');
        $accountant = User::where('email', 'priya@ledgerflow.test')->firstOrFail();
        $client = Client::where('company_name', 'Sunrise Bakery Ltd')->firstOrFail();

        $this->actingAs($accountant)->post('/aml', [
            'client_id' => $client->id,
            'subject_name' => 'Oliver Baker',
            'risk_level' => 'low',
            'pep_status' => 'yes', // Forces auto-escalation to high risk
            'cash_intensive' => 'no',
            'source_of_funds' => 'Bakery retail sales',
            'id_document' => UploadedFile::fake()->create('passport.pdf', 100, 'application/pdf'),
            'poa_document' => UploadedFile::fake()->create('utility-bill.pdf', 100, 'application/pdf'),
            'redirect_to' => 'client',
        ])->assertRedirect("/clients/{$client->id}?tab=aml");

        $aml = AmlCheck::where('client_id', $client->id)->latest('id')->firstOrFail();
        $this->assertEquals('high', $aml->risk_level);
        $this->assertEquals('in_review', $aml->verification_status);
        $this->assertNotNull($aml->id_document_id);
        $this->assertNotNull($aml->poa_document_id);

        $this->actingAs($accountant)->post("/aml/{$aml->id}/verify", [
            'decision' => 'verified',
            'notes' => 'Passport and utility bill verified.',
            'redirect_to' => 'client',
        ])->assertRedirect("/clients/{$client->id}?tab=aml");

        $aml->refresh();
        $this->assertEquals('verified', $aml->verification_status);
        $this->assertNotNull($aml->next_review_at);
        $this->assertGreaterThanOrEqual(3, $aml->auditLogs()->count());
    }
}
