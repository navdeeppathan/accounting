<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\ApprovalRequest;
use App\Models\Client;
use App\Models\ClientType;
use App\Models\Deadline;
use App\Models\EngagementSurvey;
use App\Models\ProposalTemplate;
use App\Models\ReminderRule;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkflowTemplate;
use App\Services\DeadlineGeneratorService;
use App\Services\PracticeAiInsightsService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $partnerRole = Role::firstOrCreate(
            ['slug' => 'partner'],
            ['name' => 'Owner / Partner', 'hierarchy_level' => 1, 'description' => 'Full system access and final multi-level approval authority']
        );
        $managerRole = Role::firstOrCreate(
            ['slug' => 'manager'],
            ['name' => 'Manager', 'hierarchy_level' => 2, 'description' => 'Manage teams, assign jobs/tasks, review work, approve operations']
        );
        $accountantRole = Role::firstOrCreate(
            ['slug' => 'accountant'],
            ['name' => 'Accountant', 'hierarchy_level' => 3, 'description' => 'Manage assigned clients, accounts, tax filings, and billing']
        );
        $juniorRole = Role::firstOrCreate(
            ['slug' => 'junior_accountant'],
            ['name' => 'Junior Accountant', 'hierarchy_level' => 4, 'description' => 'Prepare work and tasks; major deletions/cancellations require approval']
        );
        $bookkeeperRole = Role::firstOrCreate(
            ['slug' => 'bookkeeper'],
            ['name' => 'Bookkeeper', 'hierarchy_level' => 5, 'description' => 'Manage bookkeeping records, receipts, and client bank entries']
        );
        $clientRole = Role::firstOrCreate(
            ['slug' => 'client'],
            ['name' => 'Client', 'hierarchy_level' => 9, 'description' => 'Client portal access restricted strictly to own company records']
        );

        $soloType = ClientType::firstOrCreate(
            ['slug' => 'solo_practice'],
            [
                'name' => 'Solo Practice',
                'description' => 'Sole trader / self-employed individual',
                'required_fields_schema' => [
                    ['name' => 'utr_number', 'label' => 'UTR Number', 'required' => true],
                    ['name' => 'trading_name', 'label' => 'Trading Name', 'required' => false],
                ],
                'default_deadlines' => ['self_assessment', 'vat', 'payroll'],
                'is_active' => true,
            ]
        );

        $companyType = ClientType::firstOrCreate(
            ['slug' => 'company'],
            [
                'name' => 'Limited Company',
                'description' => 'UK private limited company registered at Companies House',
                'required_fields_schema' => [
                    ['name' => 'company_number', 'label' => 'Companies House Number', 'required' => true],
                    ['name' => 'utr_number', 'label' => 'Corporation Tax UTR', 'required' => true],
                    ['name' => 'accounting_ref_date', 'label' => 'Year-End Date (MM-DD)', 'required' => true],
                ],
                'default_deadlines' => ['annual_accounts', 'corporation_tax', 'confirmation_statement', 'vat', 'payroll'],
                'is_active' => true,
            ]
        );

        ClientType::firstOrCreate(
            ['slug' => 'partnership'],
            [
                'name' => 'Partnership',
                'description' => 'General or limited liability partnership (LLP)',
                'required_fields_schema' => [
                    ['name' => 'utr_number', 'label' => 'Partnership UTR', 'required' => true],
                    ['name' => 'company_number', 'label' => 'LLP Number (if LLP)', 'required' => false],
                ],
                'default_deadlines' => ['self_assessment', 'tax_return', 'vat', 'payroll'],
                'is_active' => true,
            ]
        );

        $password = Hash::make('password');

        $partner = User::updateOrCreate(
            ['email' => 'partner@ledgerflow.test'],
            ['role_id' => $partnerRole->id, 'name' => 'Fahad Patel (Partner)', 'password' => $password, 'job_title' => 'Managing Partner', 'hourly_rate' => 150.00, 'is_active' => true]
        );
        $manager = User::updateOrCreate(
            ['email' => 'manager@ledgerflow.test'],
            ['role_id' => $managerRole->id, 'name' => 'Sarah Jenkins', 'password' => $password, 'job_title' => 'Practice Manager', 'hourly_rate' => 110.00, 'is_active' => true]
        );
        $accountant = User::updateOrCreate(
            ['email' => 'priya@ledgerflow.test'],
            ['role_id' => $accountantRole->id, 'name' => 'Priya Sharma', 'password' => $password, 'job_title' => 'Senior Accountant', 'hourly_rate' => 60.00, 'is_active' => true]
        );
        $junior = User::updateOrCreate(
            ['email' => 'ravi@ledgerflow.test'],
            ['role_id' => $juniorRole->id, 'name' => 'Ravi Verma', 'password' => $password, 'job_title' => 'Junior Accountant', 'hourly_rate' => 40.00, 'is_active' => true]
        );
        $bookkeeper = User::updateOrCreate(
            ['email' => 'arun@ledgerflow.test'],
            ['role_id' => $bookkeeperRole->id, 'name' => 'Arun Nair', 'password' => $password, 'job_title' => 'Bookkeeper', 'hourly_rate' => 35.00, 'is_active' => true]
        );
        $clientUser = User::updateOrCreate(
            ['email' => 'bakery@sunrise.test'],
            ['role_id' => $clientRole->id, 'name' => 'Sunrise Bakery Owner', 'password' => $password, 'job_title' => 'Client Portal User', 'hourly_rate' => 0.00, 'is_active' => true]
        );

        $sunrise = Client::firstOrCreate(
            ['company_name' => 'Sunrise Bakery Ltd'],
            [
                'client_type_id' => $companyType->id,
                'account_manager_id' => $accountant->id,
                'company_number' => '12345678',
                'company_status' => 'Active',
                'accounting_ref_date' => '03-31',
                'utr_number' => '9876543210',
                'vat_number' => 'GB123456789',
                'vat_scheme' => 'standard',
                'address_line_1' => '42 High Street',
                'city' => 'London',
                'postcode' => 'E1 6AN',
                'email' => 'owner@sunrisebakery.co.uk',
                'onboarding_status' => 'active',
            ]
        );
        $sunrise->provisionDefaultFolders();

        $sunrise->contacts()->firstOrCreate(
            ['portal_user_id' => $clientUser->id],
            [
                'name' => 'Oliver Baker',
                'role_title' => 'Director',
                'email' => 'bakery@sunrise.test',
                'is_primary' => true,
            ]
        );

        $oakwood = Client::firstOrCreate(
            ['company_name' => 'Oakwood Carpentry'],
            [
                'client_type_id' => $soloType->id,
                'account_manager_id' => $manager->id,
                'utr_number' => '1122334455',
                'vat_scheme' => 'none',
                'address_line_1' => '14 Mill Lane',
                'city' => 'Manchester',
                'postcode' => 'M1 4BT',
                'email' => 'hello@oakwoodcarpentry.co.uk',
                'onboarding_status' => 'onboarding',
            ]
        );
        $oakwood->provisionDefaultFolders();

        if (ApprovalRequest::count() === 0) {
            ApprovalRequest::create([
                'action_type' => 'cancel_invoice',
                'approvable_type' => Client::class,
                'approvable_id' => $sunrise->id,
                'requested_by' => $junior->id,
                'required_role_level' => Role::LEVEL_PARTNER,
                'status' => 'pending',
                'request_notes' => 'Requesting Partner approval to cancel duplicate £2,000.00 draft invoice for Sunrise Bakery Ltd.',
                'payload' => [
                    'client_name' => $sunrise->company_name,
                    'amount' => '2000.00',
                    'currency' => 'GBP',
                ],
            ]);

            ActivityLog::record(
                'system.seeded',
                'Initial practice roles, client types, staff team, and sample client seeded.',
                $sunrise,
                $partner->id
            );
        }

        // Phase 3 Starter Workflow Recipes
        if (WorkflowTemplate::count() === 0) {
            $yearlyAccounts = WorkflowTemplate::create([
                'name' => 'Yearly Accounts & CT600',
                'client_type_id' => $companyType->id,
                'recurrence' => 'yearly',
                'is_active' => true,
                'created_by' => $partner->id,
            ]);
            $yearlyAccounts->steps()->createMany([
                ['step_order' => 1, 'title' => 'Collect bank statements & year-end records', 'default_role_id' => $bookkeeper->role_id, 'duration_days' => 5, 'requires_client_upload' => true],
                ['step_order' => 2, 'title' => 'Prepare statutory accounts & tax computation', 'default_role_id' => $junior->role_id, 'duration_days' => 7, 'requires_client_upload' => false],
                ['step_order' => 3, 'title' => 'Manager review & query resolution', 'default_role_id' => $manager->role_id, 'duration_days' => 3, 'requires_client_upload' => false],
                ['step_order' => 4, 'title' => 'Send to client for e-signature & file with HMRC/CH', 'default_role_id' => $accountant->role_id, 'duration_days' => 4, 'requires_client_upload' => false],
            ]);

            $selfAssessment = WorkflowTemplate::create([
                'name' => 'Self Assessment Tax Return',
                'client_type_id' => $soloType->id,
                'recurrence' => 'yearly',
                'is_active' => true,
                'created_by' => $partner->id,
            ]);
            $selfAssessment->steps()->createMany([
                ['step_order' => 1, 'title' => 'Request P60, dividend & expense records', 'default_role_id' => $accountant->role_id, 'duration_days' => 5, 'requires_client_upload' => true],
                ['step_order' => 2, 'title' => 'Prepare SA100 return', 'default_role_id' => $junior->role_id, 'duration_days' => 5, 'requires_client_upload' => false],
                ['step_order' => 3, 'title' => 'Approve & submit to HMRC', 'default_role_id' => $manager->role_id, 'duration_days' => 3, 'requires_client_upload' => false],
            ]);
        }

        // Phase 3 Starter Tasks & Deadlines
        if (Task::count() === 0) {
            Task::create([
                'client_id' => $sunrise->id,
                'assignee_id' => $accountant->id,
                'created_by' => $manager->id,
                'title' => 'Collect March bank statement & receipts',
                'status' => 'waiting_for_client',
                'priority' => 'high',
                'due_date' => now()->addDays(3)->toDateString(),
            ]);

            Task::create([
                'client_id' => $oakwood->id,
                'assignee_id' => null,
                'created_by' => $manager->id,
                'title' => 'Review opening balances from previous accountant',
                'status' => 'to_do',
                'priority' => 'normal',
                'due_date' => now()->addDays(6)->toDateString(),
            ]);
        }

        if (Deadline::count() === 0) {
            $gen = app(DeadlineGeneratorService::class);
            $gen->generateForClient($sunrise);
            $gen->generateForClient($oakwood);
        }

        if (ReminderRule::count() === 0) {
            ReminderRule::create([
                'name' => 'Standard Statutory Deadline Chase',
                'trigger_type' => 'deadline',
                'recipient_type' => 'client',
                'days_before_json' => [14, 7, 3],
                'escalate_to_manager_after_days' => 14,
                'channel' => 'both',
                'message_template' => 'Friendly reminder for {{company_name}}: your {{deadline_type}} is due on {{due_date}}. Please upload any remaining records in your portal.',
                'is_active' => true,
            ]);

            ReminderRule::create([
                'name' => 'Missing Client Records Follow-up',
                'trigger_type' => 'missing_document',
                'recipient_type' => 'client',
                'days_before_json' => [7, 3, 1],
                'escalate_to_manager_after_days' => 14,
                'channel' => 'both',
                'message_template' => 'Please upload your requested records in the Client Room so we can keep your filing on schedule.',
                'is_active' => true,
            ]);
        }

        if (ProposalTemplate::count() === 0) {
            ProposalTemplate::create([
                'name' => 'Standard Engagement Letter',
                'type' => 'engagement_letter',
                'client_type_id' => $companyType->id,
                'body_html' => '<h2>Letter of Engagement — {{company_name}}</h2><p>Date: {{date}}</p><p>We are pleased to confirm our appointment to provide the following accounting &amp; tax services:</p>{{services_list}}<p><strong>Agreed Fee:</strong> {{total_fee}} ({{billing_frequency}}, exclusive of VAT).</p>',
                'is_active' => true,
                'created_by' => $partner->id,
            ]);
        }

        if (EngagementSurvey::count() === 0) {
            EngagementSurvey::create([
                'title' => now()->format('F Y') . ' Team Pulse',
                'period_month' => now()->format('Y-m'),
                'questions_json' => [
                    'How was your week overall? (1-5)',
                    'How manageable is your current workload? (1-5)',
                ],
                'status' => 'open',
                'created_by' => $partner->id,
                'closes_at' => now()->addDays(14)->toDateString(),
            ]);
        }

        if (\App\Models\AiPracticeReport::count() === 0) {
            app(PracticeAiInsightsService::class)->generateWeeklySummary($partner);
        }
    }
}
