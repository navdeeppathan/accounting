<?php

use App\Http\Controllers\AiSummaryController;
use App\Http\Controllers\AmlController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BulkOnboardingController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ClientTypeController;
use App\Http\Controllers\CommercialController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeadlineController;
use App\Http\Controllers\DocumentVaultController;
use App\Http\Controllers\EngagementController;
use App\Http\Controllers\IntegrationController;
use App\Http\Controllers\JobScheduleController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PerformanceDashboardController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ProposalController;
use App\Http\Controllers\ReminderController;
use App\Http\Controllers\SignatureController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\WorkflowController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return auth()->user()->isClient()
            ? redirect()->route('portal.home')
            : redirect()->route('dashboard');
    }

    return view('welcome');
})->name('landing');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Module 12: Public Magic Link Entry for Clients
Route::get('/portal/access/{token}', [PortalController::class, 'accessViaMagicLink'])->name('portal.magic');

// Module 14: Public / Client E-Signature Signing Room
Route::get('/sign/{token}', [SignatureController::class, 'showSigningRoom'])->name('signatures.room');
Route::post('/sign/{token}', [SignatureController::class, 'submitSignature'])->name('signatures.submit');

/*
|--------------------------------------------------------------------------
| Staff Workspace Routes (Protected from Client Role)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'staff'])->group(function () {
    // Module 3: Practice Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Module 4: Client Management (Workspace + Actions)
    Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
    Route::post('/clients', [ClientController::class, 'store'])->name('clients.store');
    Route::get('/clients/{client}', [ClientController::class, 'show'])->name('clients.show');
    Route::put('/clients/{client}', [ClientController::class, 'update'])->name('clients.update');
    Route::post('/clients/{client}/contacts', [ClientController::class, 'storeContact'])->name('clients.contacts.store');
    Route::post('/clients/{client}/notes', [ClientController::class, 'storeNote'])->name('clients.notes.store');
    Route::post('/clients/{client}/documents', [ClientController::class, 'uploadDocument'])->name('clients.documents.store');
    Route::get('/clients/{client}/documents/{document}/download', [ClientController::class, 'downloadDocument'])->name('clients.documents.download');
    Route::post('/clients/{client}/tasks', [ClientController::class, 'storeTask'])->name('clients.tasks.store');
    Route::post('/clients/{client}/sync-companies-house', [ClientController::class, 'syncCompaniesHouse'])->name('clients.ch.sync');
    Route::post('/clients/{client}/alerts/{alert}/acknowledge', [ClientController::class, 'acknowledgeAlert'])->name('clients.alerts.acknowledge');
    Route::post('/clients/{client}/portal-link', [ClientController::class, 'generateMagicLink'])->name('clients.portal.link');
    Route::post('/clients/{client}/portal-messages', [ClientController::class, 'sendPortalMessage'])->name('clients.portal.message');

    // Module 5: Client Onboarding & Companies House Lookup
    Route::get('/onboarding', [OnboardingController::class, 'index'])->name('onboarding.index');
    Route::get('/onboarding/lookup', [OnboardingController::class, 'lookup'])->name('onboarding.lookup');
    Route::post('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');

    // Module 6: Bulk Onboarding (CSV Template, Validation & Import)
    Route::get('/bulk-onboarding', [BulkOnboardingController::class, 'index'])->name('bulk-onboarding.index');
    Route::get('/bulk-onboarding/template', [BulkOnboardingController::class, 'downloadTemplate'])->name('bulk-onboarding.template');
    Route::post('/bulk-onboarding/upload', [BulkOnboardingController::class, 'upload'])->name('bulk-onboarding.upload');
    Route::get('/bulk-onboarding/{batch}', [BulkOnboardingController::class, 'show'])->name('bulk-onboarding.show');
    Route::put('/bulk-onboarding/{batch}/rows/{row}', [BulkOnboardingController::class, 'fixRow'])->name('bulk-onboarding.fix-row');
    Route::post('/bulk-onboarding/{batch}/commit', [BulkOnboardingController::class, 'commit'])->name('bulk-onboarding.commit');

    // Module 7: AML / KYC Compliance
    Route::get('/aml', [AmlController::class, 'index'])->name('aml.index');
    Route::post('/aml', [AmlController::class, 'store'])->name('aml.store');
    Route::post('/aml/{amlCheck}/verify', [AmlController::class, 'verify'])->name('aml.verify');
    Route::post('/aml/{amlCheck}/recheck', [AmlController::class, 'recheck'])->name('aml.recheck');

    // Module 8: Task Management
    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.status');
    Route::patch('/tasks/{task}/assign', [TaskController::class, 'assign'])->name('tasks.assign');

    // Module 9: Workflow Management
    Route::get('/workflows', [WorkflowController::class, 'index'])->name('workflows.index');
    Route::post('/workflows', [WorkflowController::class, 'store'])->name('workflows.store');
    Route::post('/workflows/{workflow}/start-job', [WorkflowController::class, 'startJob'])->name('workflows.start-job');

    // Module 10: Deadline Management
    Route::get('/deadlines', [DeadlineController::class, 'index'])->name('deadlines.index');
    Route::post('/deadlines', [DeadlineController::class, 'store'])->name('deadlines.store');
    Route::post('/deadlines/generate-all', [DeadlineController::class, 'generateAll'])->name('deadlines.generate-all');
    Route::post('/deadlines/{deadline}/file', [DeadlineController::class, 'markFiled'])->name('deadlines.file');

    // Module 11: Automated Reminders
    Route::get('/reminders', [ReminderController::class, 'index'])->name('reminders.index');
    Route::post('/reminders', [ReminderController::class, 'store'])->name('reminders.store');
    Route::post('/reminders/{rule}/toggle', [ReminderController::class, 'toggle'])->name('reminders.toggle');
    Route::post('/reminders/dispatch', [ReminderController::class, 'dispatchNow'])->name('reminders.dispatch');

    // Module 13: Document Vault
    Route::get('/documents', [DocumentVaultController::class, 'index'])->name('documents.index');
    Route::post('/documents/{document}/version', [DocumentVaultController::class, 'uploadNewVersion'])->name('documents.version');
    Route::get('/documents/{document}/download', [DocumentVaultController::class, 'download'])->name('documents.download');

    // Module 14: E-Signatures Management
    Route::get('/signatures', [SignatureController::class, 'index'])->name('signatures.index');
    Route::post('/signatures', [SignatureController::class, 'store'])->name('signatures.store');

    // Module 15: Proposals & Engagement Letters
    Route::get('/proposals', [ProposalController::class, 'index'])->name('proposals.index');
    Route::post('/proposals/templates', [ProposalController::class, 'storeTemplate'])->name('proposals.templates.store');
    Route::post('/proposals', [ProposalController::class, 'store'])->name('proposals.store');
    Route::post('/proposals/{proposal}/send', [ProposalController::class, 'sendForSignature'])->name('proposals.send');

    // Module 16: Time & Billing
    Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
    Route::post('/billing/time', [BillingController::class, 'logTime'])->name('billing.time.store');
    Route::post('/billing/rate-override', [BillingController::class, 'setRateOverride'])->name('billing.rate.store');
    Route::post('/billing/invoices/generate', [BillingController::class, 'generateInvoiceFromTime'])->name('billing.invoices.generate');
    Route::post('/billing/invoices/{invoice}/payments', [BillingController::class, 'recordPayment'])->name('billing.invoices.pay');
    Route::post('/billing/invoices/{invoice}/cancel', [BillingController::class, 'cancelInvoice'])->name('billing.invoices.cancel');

    // Module 17: Accounting Integrations
    Route::get('/integrations', [IntegrationController::class, 'index'])->name('integrations.index');
    Route::post('/integrations/{provider}/toggle', [IntegrationController::class, 'toggleConnect'])->name('integrations.toggle');
    Route::post('/integrations/{provider}/sync', [IntegrationController::class, 'sync'])->name('integrations.sync');

    // Module 19: Job Scheduling
    Route::get('/schedule', [JobScheduleController::class, 'index'])->name('schedule.index');
    Route::patch('/schedule/jobs/{job}', [JobScheduleController::class, 'reschedule'])->name('schedule.reschedule');

    // Module 20: Commercial / Practice Management
    Route::get('/commercial', [CommercialController::class, 'index'])->name('commercial.index');

    // Stage 2 - Module 18: Performance Dashboards
    Route::get('/performance', [PerformanceDashboardController::class, 'index'])->name('performance.index');
    Route::post('/performance/layout', [PerformanceDashboardController::class, 'saveLayout'])->name('performance.layout');

    // Stage 2 - Module 21: Employee Engagement Report
    Route::get('/engagement', [EngagementController::class, 'index'])->name('engagement.index');
    Route::post('/engagement/{survey}/respond', [EngagementController::class, 'submitResponse'])->name('engagement.respond');
    Route::middleware('role.level:2')->group(function () {
        Route::post('/engagement/surveys', [EngagementController::class, 'storeSurvey'])->name('engagement.store');
        Route::post('/engagement/{survey}/close', [EngagementController::class, 'closeSurvey'])->name('engagement.close');
    });

    // Stage 2 - Module 22: AI-Generated Practice Status & Statistics
    Route::get('/ai-summary', [AiSummaryController::class, 'index'])->name('ai-summary.index');
    Route::post('/ai-summary/generate', [AiSummaryController::class, 'generateWeekly'])->name('ai-summary.generate');
    Route::post('/ai-summary/ask', [AiSummaryController::class, 'ask'])->name('ai-summary.ask');

    // Module 1: Users & Roles
    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::middleware('role.level:2')->group(function () {
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
    });

    // Module 1: Multi-Level Approvals
    Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
    Route::post('/approvals', [ApprovalController::class, 'store'])->name('approvals.store');
    Route::post('/approvals/{approvalRequest}/decide', [ApprovalController::class, 'decide'])
        ->middleware('role.level:2')
        ->name('approvals.decide');

    // Module 2: Client Types
    Route::get('/client-types', [ClientTypeController::class, 'index'])->name('client-types.index');
    Route::middleware('role.level:2')->group(function () {
        Route::post('/client-types', [ClientTypeController::class, 'store'])->name('client-types.store');
        Route::put('/client-types/{clientType}', [ClientTypeController::class, 'update'])->name('client-types.update');
    });
});

/*
|--------------------------------------------------------------------------
| Module 12: Client Portal Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->prefix('portal')->name('portal.')->group(function () {
    Route::get('/', [PortalController::class, 'home'])->name('home');
    Route::post('/upload', [PortalController::class, 'upload'])->name('upload');
    Route::post('/messages', [PortalController::class, 'sendMessage'])->name('messages.store');
});
