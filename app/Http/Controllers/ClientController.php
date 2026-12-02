<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\ClientType;
use App\Models\CompaniesHouseAlert;
use App\Models\Document;
use App\Models\PortalMagicLink;
use App\Models\PortalMessage;
use App\Models\Role;
use App\Models\User;
use App\Services\CompaniesHouseService;
use App\Services\DocumentStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientController extends Controller
{
    public function index(Request $request): View
    {
        $clientTypes = ClientType::where('is_active', true)->orderBy('name')->get();
        $managers = User::whereHas('role', fn ($q) => $q->whereIn('slug', ['partner', 'manager', 'accountant']))
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $clients = Client::with(['clientType', 'accountManager', 'latestAmlCheck'])
            ->withCount(['companiesHouseAlerts as unacknowledged_alerts_count' => fn ($q) => $q->where('is_acknowledged', false)])
            ->when($request->filled('type'), fn ($q) => $q->where('client_type_id', $request->integer('type')))
            ->when($request->filled('status'), fn ($q) => $q->where('onboarding_status', $request->string('status')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->string('search')->trim() . '%';
                $q->where(fn ($inner) => $inner
                    ->where('company_name', 'like', $term)
                    ->orWhere('company_number', 'like', $term)
                    ->orWhere('utr_number', 'like', $term));
            })
            ->latest()
            ->get();

        return view('modules.clients.index', compact('clients', 'clientTypes', 'managers'));
    }

    public function show(Client $client, Request $request): View
    {
        $tab = $request->string('tab')->toString() ?: 'details';
        if (!in_array($tab, ['details', 'documents', 'tasks', 'billing', 'notes', 'aml', 'portal'], true)) {
            $tab = 'details';
        }

        $client->load([
            'clientType',
            'accountManager',
            'contacts',
            'notes.author',
            'companiesHouseAlerts' => fn ($q) => $q->where('is_acknowledged', false),
            'documentFolders',
            'documents.latestVersion',
            'documents.folder',
            'documents.uploader',
            'tasks.assignee',
            'amlChecks.auditLogs.actor',
            'amlChecks.idDocument',
            'amlChecks.poaDocument',
            'portalMessages.sender.role',
        ]);

        $clientTypes = ClientType::where('is_active', true)->orderBy('name')->get();
        $staff = User::whereHas('role', fn ($q) => $q->where('slug', '!=', 'client'))
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $invoices = DB::table('invoices')->where('client_id', $client->id)->orderByDesc('issue_date')->get();
        $unbilledMinutes = (int) DB::table('time_entries')
            ->where('client_id', $client->id)
            ->where('is_billable', true)
            ->whereNull('invoice_id')
            ->sum('duration_minutes');

        return view('modules.clients.show', compact(
            'client',
            'tab',
            'clientTypes',
            'staff',
            'invoices',
            'unbilledMinutes'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_type_id' => ['required', 'exists:client_types,id'],
            'account_manager_id' => ['nullable', 'exists:users,id'],
            'company_name' => ['required', 'string', 'max:191'],
            'company_number' => ['nullable', 'string', 'max:32'],
            'utr_number' => ['nullable', 'string', 'max:30'],
            'accounting_ref_date' => ['nullable', 'string', 'max:10'],
            'email' => ['nullable', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:40'],
            'onboarding_status' => ['required', 'in:lead,proposal_sent,onboarding,active,inactive'],
        ]);

        $client = Client::create($validated);
        $client->provisionDefaultFolders();
        $client->provisionOnboardingTasks(auth()->id());

        ActivityLog::record('client.created', "Added client {$client->company_name}.", $client, auth()->id(), $request);

        return redirect()->route('clients.show', $client)->with('success', "Client '{$client->company_name}' added with default folders and onboarding checklist.");
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $validated = $request->validate([
            'client_type_id' => ['required', 'exists:client_types,id'],
            'account_manager_id' => ['nullable', 'exists:users,id'],
            'company_name' => ['required', 'string', 'max:191'],
            'trading_name' => ['nullable', 'string', 'max:191'],
            'company_number' => ['nullable', 'string', 'max:32'],
            'utr_number' => ['nullable', 'string', 'max:30'],
            'vat_number' => ['nullable', 'string', 'max:30'],
            'vat_scheme' => ['required', 'in:none,standard,flat_rate,cash_accounting'],
            'paye_reference' => ['nullable', 'string', 'max:40'],
            'accounting_ref_date' => ['nullable', 'string', 'max:10'],
            'address_line_1' => ['nullable', 'string', 'max:191'],
            'address_line_2' => ['nullable', 'string', 'max:191'],
            'city' => ['nullable', 'string', 'max:100'],
            'postcode' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:40'],
            'onboarding_status' => ['required', 'in:lead,proposal_sent,onboarding,active,inactive'],
        ]);

        $client->update($validated);

        ActivityLog::record('client.updated', "Updated details for {$client->company_name}.", $client, auth()->id(), $request);

        return redirect()->route('clients.show', ['client' => $client, 'tab' => 'details'])
            ->with('success', 'Client details saved.');
    }

    public function storeContact(Request $request, Client $client): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'role_title' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:40'],
            'is_primary' => ['nullable', 'boolean'],
        ]);

        if (!empty($validated['is_primary'])) {
            $client->contacts()->update(['is_primary' => false]);
        }

        $client->contacts()->create([
            'name' => $validated['name'],
            'role_title' => $validated['role_title'] ?? null,
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'is_primary' => (bool) ($validated['is_primary'] ?? false),
        ]);

        return redirect()->route('clients.show', ['client' => $client, 'tab' => 'details'])
            ->with('success', 'Contact added.');
    }

    public function storeNote(Request $request, Client $client): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['required', 'string', 'max:5000'],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        $client->notes()->create([
            'user_id' => auth()->id(),
            'note' => $validated['note'],
            'is_pinned' => (bool) ($validated['is_pinned'] ?? false),
        ]);

        return redirect()->route('clients.show', ['client' => $client, 'tab' => 'notes'])
            ->with('success', 'Note added.');
    }

    public function uploadDocument(Request $request, Client $client, DocumentStorageService $storage): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'category' => ['required', 'in:general,receipt,bank_statement,accounts,tax,kyc_id,kyc_address,proposal,signed_agreement'],
            'folder_id' => ['nullable', 'exists:document_folders,id'],
            'file' => ['required', 'file', 'max:15360'],
        ]);

        $storage->storeNewDocument(
            $client,
            $request->file('file'),
            $validated['title'],
            $validated['category'],
            $validated['folder_id'] ?? null,
            auth()->id()
        );

        ActivityLog::record('document.uploaded', "Uploaded '{$validated['title']}' for {$client->company_name}.", $client, auth()->id(), $request);

        return redirect()->route('clients.show', ['client' => $client, 'tab' => 'documents'])
            ->with('success', "Document '{$validated['title']}' uploaded securely.");
    }

    public function downloadDocument(Client $client, Document $document, DocumentStorageService $storage): StreamedResponse
    {
        abort_if($document->client_id !== $client->id, 404);

        return $storage->downloadLatest($document, auth()->id());
    }

    public function storeTask(Request $request, Client $client): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'assignee_id' => ['nullable', 'exists:users,id'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'due_date' => ['nullable', 'date'],
        ]);

        $client->tasks()->create([
            'assignee_id' => $validated['assignee_id'] ?? null,
            'created_by' => auth()->id(),
            'title' => $validated['title'],
            'priority' => $validated['priority'],
            'status' => 'to_do',
            'due_date' => $validated['due_date'] ?? null,
        ]);

        return redirect()->route('clients.show', ['client' => $client, 'tab' => 'tasks'])
            ->with('success', 'Task created for client.');
    }

    public function syncCompaniesHouse(Request $request, Client $client, CompaniesHouseService $ch): RedirectResponse
    {
        if (empty($client->company_number)) {
            return back()->withErrors(['company_number' => 'Add a Companies House number before syncing.']);
        }

        $alerts = $ch->syncClient($client, auth()->id());

        $message = count($alerts) > 0
            ? count($alerts) . ' change(s) detected from Companies House and flagged below.'
            : 'Companies House profile synced — no changes detected.';

        return redirect()->route('clients.show', ['client' => $client, 'tab' => 'details'])
            ->with('success', $message);
    }

    public function acknowledgeAlert(Request $request, Client $client, CompaniesHouseAlert $alert): RedirectResponse
    {
        abort_if($alert->client_id !== $client->id, 404);

        $alert->update([
            'is_acknowledged' => true,
            'acknowledged_by' => auth()->id(),
            'acknowledged_at' => now(),
        ]);

        return redirect()->route('clients.show', ['client' => $client, 'tab' => 'details'])
            ->with('success', 'Companies House alert acknowledged.');
    }

    public function generateMagicLink(Request $request, Client $client): RedirectResponse
    {
        $contact = $client->contacts()->whereNotNull('portal_user_id')->first();
        $portalUser = $contact?->portalUser;

        if (!$portalUser) {
            $clientRole = Role::where('slug', 'client')->firstOrFail();
            $email = $client->email ?: Str::slug($client->company_name) . '@portal.local';
            $portalUser = User::firstOrCreate(
                ['email' => $email],
                [
                    'role_id' => $clientRole->id,
                    'name' => $client->company_name . ' Portal',
                    'password' => Hash::make(Str::random(24)),
                    'job_title' => 'Client Portal User',
                    'is_active' => true,
                ]
            );

            $client->contacts()->firstOrCreate(
                ['portal_user_id' => $portalUser->id],
                ['name' => $portalUser->name, 'email' => $portalUser->email, 'is_primary' => true]
            );
        }

        $link = PortalMagicLink::create([
            'client_id' => $client->id,
            'user_id' => $portalUser->id,
            'token' => Str::random(64),
            'expires_at' => now()->addDays(7),
            'created_at' => now(),
        ]);

        $url = route('portal.magic', $link->token);

        ActivityLog::record('portal.magic_link_created', "Generated 7-day portal access link for {$client->company_name}.", $client, auth()->id(), $request);

        return redirect()->route('clients.show', ['client' => $client, 'tab' => 'portal'])
            ->with('success', "Portal magic link generated: {$url}");
    }

    public function sendPortalMessage(Request $request, Client $client): RedirectResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        PortalMessage::create([
            'client_id' => $client->id,
            'sender_id' => auth()->id(),
            'body' => $validated['body'],
            'created_at' => now(),
        ]);

        return redirect()->route('clients.show', ['client' => $client, 'tab' => 'portal'])
            ->with('success', 'Message sent to client portal.');
    }
}
