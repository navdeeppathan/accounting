<?php

namespace Tests\Feature;

use App\Models\AccountingIntegration;
use App\Models\ApprovalRequest;
use App\Models\Client;
use App\Models\ClientType;
use App\Models\Document;
use App\Models\Invoice;
use App\Models\PracticeJob;
use App\Models\Proposal;
use App\Models\ProposalTemplate;
use App\Models\SignatureRequest;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseFourCommercialDocsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_document_vault_versioning_and_search(): void
    {
        Storage::fake('private');
        $accountant = User::where('email', 'priya@ledgerflow.test')->firstOrFail();
        $client = Client::where('company_name', 'Sunrise Bakery Ltd')->firstOrFail();

        $this->actingAs($accountant)->post("/clients/{$client->id}/documents", [
            'title' => 'VAT Workings Q1',
            'category' => 'tax',
            'file' => UploadedFile::fake()->create('vat-v1.pdf', 50, 'application/pdf'),
        ])->assertRedirect();

        $doc = Document::where('title', 'VAT Workings Q1')->latest('id')->firstOrFail();
        $this->assertEquals(1, $doc->current_version);

        $this->actingAs($accountant)->post("/documents/{$doc->id}/version", [
            'file' => UploadedFile::fake()->create('vat-v2.pdf', 60, 'application/pdf'),
        ])->assertRedirect('/documents');

        $this->assertEquals(2, $doc->fresh()->current_version);
        $this->actingAs($accountant)->get('/documents?search=VAT+Workings')->assertOk()->assertSee('VAT Workings Q1');
    }

    public function test_proposal_sent_and_esigned_triggers_onboarding_vault_and_invoice(): void
    {
        Storage::fake('private');
        $manager = User::where('email', 'manager@ledgerflow.test')->firstOrFail();
        $companyType = ClientType::where('slug', 'company')->firstOrFail();
        $template = ProposalTemplate::firstOrFail();

        $lead = Client::create([
            'client_type_id' => $companyType->id,
            'account_manager_id' => $manager->id,
            'company_name' => 'Copper Kettle Coffee Ltd',
            'email' => 'founder@copperkettle.co.uk',
            'onboarding_status' => 'lead',
        ]);

        $this->actingAs($manager)->post('/proposals', [
            'client_id' => $lead->id,
            'template_id' => $template->id,
            'title' => '2026 Full Accounting Package',
            'services' => "Annual Accounts\nQuarterly VAT",
            'billing_frequency' => 'annual',
            'total_fee' => '1500.00',
        ])->assertRedirect('/proposals');

        $proposal = Proposal::where('client_id', $lead->id)->latest('id')->firstOrFail();
        $this->actingAs($manager)->post("/proposals/{$proposal->id}/send")->assertRedirect('/proposals');
        $this->assertEquals('proposal_sent', $lead->fresh()->onboarding_status);

        $sig = SignatureRequest::where('proposal_id', $proposal->id)->firstOrFail();

        // Client opens signing room -> status transitions to opened
        $this->get("/sign/{$sig->token}")->assertOk()->assertSee('Copper Kettle Coffee Ltd');
        $this->assertEquals('opened', $sig->fresh()->status);

        // Client signs with canvas data & IP
        $this->post("/sign/{$sig->token}", [
            'typed_name' => 'Maya Lin',
            'signature_data' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
            'agreed' => '1',
        ])->assertRedirect("/sign/{$sig->token}");

        $sig->refresh();
        $this->assertEquals('signed', $sig->status);
        $this->assertNotNull($sig->signed_document_id);
        $this->assertEquals('signed', $proposal->fresh()->status);
        $this->assertEquals('onboarding', $lead->fresh()->onboarding_status);
        $this->assertGreaterThanOrEqual(3, $lead->tasks()->count());

        // Verify £1,500 + 20% VAT (£1,800) invoice created automatically
        $this->assertDatabaseHas('invoices', [
            'client_id' => $lead->id,
            'subtotal' => '1500.00',
            'total_amount' => '1800.00',
            'status' => 'sent',
        ]);
    }

    public function test_time_billing_rate_override_payments_and_partner_cancel_approval(): void
    {
        $partner = User::where('email', 'partner@ledgerflow.test')->firstOrFail();
        $junior = User::where('email', 'ravi@ledgerflow.test')->firstOrFail();
        $client = Client::where('company_name', 'Sunrise Bakery Ltd')->firstOrFail();

        // Set special client rate £80/hr for Junior
        $this->actingAs($partner)->post('/billing/rate-override', [
            'client_id' => $client->id,
            'user_id' => $junior->id,
            'hourly_rate' => '80.00',
        ])->assertRedirect('/billing');

        // Junior logs 2.5 hours -> £200.00 subtotal (+20% VAT = £240.00)
        $this->actingAs($junior)->post('/billing/time', [
            'client_id' => $client->id,
            'user_id' => $junior->id,
            'work_date' => now()->toDateString(),
            'hours' => '2.5',
            'is_billable' => '1',
            'description' => 'Bank reconciliation',
        ])->assertRedirect('/billing');

        $entry = TimeEntry::where('client_id', $client->id)->latest('id')->firstOrFail();
        $this->assertEquals('80.00', $entry->hourly_rate);

        $this->actingAs($partner)->post('/billing/invoices/generate', [
            'client_id' => $client->id,
        ])->assertRedirect('/billing');

        $invoice = Invoice::where('client_id', $client->id)->latest('id')->firstOrFail();
        $this->assertEquals('240.00', $invoice->total_amount);

        // Partial payment -> part_paid
        $this->actingAs($partner)->post("/billing/invoices/{$invoice->id}/payments", [
            'amount' => '100.00',
            'payment_date' => now()->toDateString(),
            'method' => 'bank_transfer',
        ])->assertRedirect('/billing');
        $this->assertEquals('part_paid', $invoice->fresh()->status);

        // Junior tries to cancel -> routed to Partner approval
        $this->actingAs($junior)->post("/billing/invoices/{$invoice->id}/cancel")->assertRedirect('/billing');
        $this->assertEquals('pending_cancel_approval', $invoice->fresh()->status);

        $approval = ApprovalRequest::where('approvable_type', Invoice::class)
            ->where('approvable_id', $invoice->id)
            ->latest('id')
            ->firstOrFail();

        // Partner approves cancellation -> invoice becomes cancelled
        $this->actingAs($partner)->post("/approvals/{$approval->id}/decide", [
            'decision' => 'approved',
        ])->assertRedirect('/approvals');
        $this->assertEquals('cancelled', $invoice->fresh()->status);
    }

    public function test_job_scheduling_commercial_and_xero_two_way_sync(): void
    {
        $manager = User::where('email', 'manager@ledgerflow.test')->firstOrFail();
        $accountant = User::where('email', 'priya@ledgerflow.test')->firstOrFail();
        $client = Client::where('company_name', 'Sunrise Bakery Ltd')->firstOrFail();

        $job = PracticeJob::create([
            'client_id' => $client->id,
            'owner_id' => null,
            'title' => 'VAT Return Q2',
            'scheduled_start_date' => now()->addDays(2)->toDateString(),
            'due_date' => now()->addDays(12)->toDateString(),
            'status' => 'planned',
        ]);

        $this->actingAs($manager)->patch("/schedule/jobs/{$job->id}", [
            'owner_id' => $accountant->id,
            'scheduled_start_date' => now()->addDays(4)->toDateString(),
            'due_date' => now()->addDays(15)->toDateString(),
            'status' => 'in_progress',
        ])->assertRedirect('/schedule');

        $this->assertEquals($accountant->id, $job->fresh()->owner_id);
        $this->actingAs($manager)->get('/commercial')->assertOk()->assertSee('Sunrise Bakery Ltd');

        // Xero two-way sync: push invoice, then pull payment
        $invoice = Invoice::create([
            'client_id' => $client->id,
            'invoice_number' => 'INV-XERO-TEST-01',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(14)->toDateString(),
            'subtotal' => 500.00,
            'vat_amount' => 100.00,
            'total_amount' => 600.00,
            'amount_paid' => 0.00,
            'status' => 'sent',
            'notes' => '[EXTERNAL_PAID]',
        ]);

        $this->actingAs($manager)->post('/integrations/xero/toggle')->assertRedirect('/integrations');
        $this->assertTrue(AccountingIntegration::where('provider', 'xero')->firstOrFail()->is_connected);

        $this->actingAs($manager)->post('/integrations/xero/sync')->assertRedirect('/integrations');

        $invoice->refresh();
        $this->assertEquals('xero', $invoice->external_provider);
        $this->assertNotNull($invoice->external_invoice_id);
        $this->assertEquals('paid', $invoice->status);
    }
}
