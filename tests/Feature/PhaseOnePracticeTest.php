<?php

namespace Tests\Feature;

use App\Models\ApprovalRequest;
use App\Models\Client;
use App\Models\ClientType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PhaseOnePracticeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_partner_can_sign_in_and_view_practice_dashboard(): void
    {
        $partner = User::where('email', 'partner@ledgerflow.test')->firstOrFail();

        $response = $this->post('/login', [
            'email' => $partner->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');

        $this->actingAs($partner)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Practice Dashboard')
            ->assertSee('Sunrise Bakery Ltd');
    }

    public function test_client_user_is_redirected_to_portal_and_blocked_from_staff_routes(): void
    {
        $clientUser = User::where('email', 'bakery@sunrise.test')->firstOrFail();

        $this->post('/login', [
            'email' => $clientUser->email,
            'password' => 'password',
        ])->assertRedirect('/portal');

        $this->actingAs($clientUser)
            ->get('/dashboard')
            ->assertRedirect('/portal');

        $this->actingAs($clientUser)
            ->get('/portal')
            ->assertOk()
            ->assertSee('Please Upload')
            ->assertSee('Please Sign');
    }

    public function test_multi_level_approval_enforces_partner_authority(): void
    {
        $junior = User::where('email', 'ravi@ledgerflow.test')->firstOrFail();
        $manager = User::where('email', 'manager@ledgerflow.test')->firstOrFail();
        $partner = User::where('email', 'partner@ledgerflow.test')->firstOrFail();
        $client = Client::where('company_name', 'Sunrise Bakery Ltd')->firstOrFail();

        // Junior submits a Partner-level approval request
        $this->actingAs($junior)->post('/approvals', [
            'action_type' => 'cancel_invoice',
            'client_id' => $client->id,
            'required_role_level' => Role::LEVEL_PARTNER,
            'amount' => '2000.00',
            'request_notes' => 'Duplicate invoice cancellation test',
        ])->assertRedirect('/approvals');

        $approval = ApprovalRequest::latest('id')->firstOrFail();

        // Junior cannot approve
        $this->actingAs($junior)
            ->post("/approvals/{$approval->id}/decide", ['decision' => 'approved'])
            ->assertForbidden();

        // Manager cannot approve a Partner-only request
        $this->actingAs($manager)
            ->post("/approvals/{$approval->id}/decide", ['decision' => 'approved'])
            ->assertForbidden();

        // Partner approves cleanly
        $this->actingAs($partner)
            ->post("/approvals/{$approval->id}/decide", [
                'decision' => 'approved',
                'review_notes' => 'Verified duplicate entry.',
            ])
            ->assertRedirect('/approvals');

        $this->assertEquals('approved', $approval->fresh()->status);
        $this->assertEquals($partner->id, $approval->fresh()->reviewed_by);
    }

    public function test_manager_can_create_user_and_client_type(): void
    {
        $manager = User::where('email', 'manager@ledgerflow.test')->firstOrFail();
        $accountantRole = Role::where('slug', 'accountant')->firstOrFail();

        $this->actingAs($manager)->post('/users', [
            'name' => 'Test Accountant',
            'email' => 'new.accountant@ledgerflow.test',
            'role_id' => $accountantRole->id,
            'job_title' => 'Tax Accountant',
            'hourly_rate' => '75.00',
            'password' => 'secretpass123',
        ])->assertRedirect('/users');

        $this->assertDatabaseHas('users', [
            'email' => 'new.accountant@ledgerflow.test',
            'hourly_rate' => '75.00',
        ]);

        $this->actingAs($manager)->post('/client-types', [
            'name' => 'Charity / CIO',
            'description' => 'Charitable Incorporated Organisation',
            'default_deadlines' => ['annual_accounts', 'vat'],
        ])->assertRedirect('/client-types');

        $this->assertDatabaseHas('client_types', [
            'slug' => 'charity_cio',
        ]);
    }

    public function test_staff_can_add_client(): void
    {
        $accountant = User::where('email', 'priya@ledgerflow.test')->firstOrFail();
        $companyType = ClientType::where('slug', 'company')->firstOrFail();

        $response = $this->actingAs($accountant)->post('/clients', [
            'client_type_id' => $companyType->id,
            'account_manager_id' => $accountant->id,
            'company_name' => 'Apex Design Studio Ltd',
            'company_number' => '87654321',
            'utr_number' => '5544332211',
            'email' => 'finance@apexdesign.test',
            'onboarding_status' => 'onboarding',
        ]);

        $created = Client::where('company_name', 'Apex Design Studio Ltd')->firstOrFail();
        $response->assertRedirect(route('clients.show', $created));

        $this->assertDatabaseHas('clients', [
            'company_name' => 'Apex Design Studio Ltd',
            'company_number' => '87654321',
        ]);
    }
}
