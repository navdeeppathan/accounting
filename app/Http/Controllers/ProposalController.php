<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\ClientType;
use App\Models\Proposal;
use App\Models\ProposalTemplate;
use App\Models\SignatureRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProposalController extends Controller
{
    public function index(): View
    {
        $proposals = Proposal::with(['client', 'template', 'signatureRequest'])
            ->latest()
            ->get();

        $templates = ProposalTemplate::with('clientType')->orderBy('name')->get();
        $clients = Client::orderBy('company_name')->get(['id', 'company_name', 'email']);
        $clientTypes = ClientType::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('modules.proposals.index', compact('proposals', 'templates', 'clients', 'clientTypes'));
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:proposal,engagement_letter,client_letter'],
            'client_type_id' => ['nullable', 'exists:client_types,id'],
            'body_html' => ['required', 'string'],
        ]);

        ProposalTemplate::create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'client_type_id' => $validated['client_type_id'] ?? null,
            'body_html' => $validated['body_html'],
            'is_active' => true,
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('proposals.index')->with('success', "Template '{$validated['name']}' saved.");
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'template_id' => ['required', 'exists:proposal_templates,id'],
            'title' => ['required', 'string', 'max:191'],
            'services' => ['required', 'string', 'max:1000'],
            'billing_frequency' => ['required', 'in:one_off,monthly,quarterly,annual'],
            'total_fee' => ['required', 'numeric', 'min:0'],
        ]);

        $client = Client::findOrFail($validated['client_id']);
        $template = ProposalTemplate::findOrFail($validated['template_id']);

        $servicesArray = array_values(array_filter(array_map('trim', explode("\n", $validated['services']))));
        $servicesHtml = '<ul>' . implode('', array_map(fn ($s) => '<li>' . e($s) . '</li>', $servicesArray)) . '</ul>';

        $rendered = str_replace(
            ['{{company_name}}', '{{total_fee}}', '{{billing_frequency}}', '{{services_list}}', '{{date}}'],
            [e($client->company_name), '£' . number_format((float) $validated['total_fee'], 2), ucfirst($validated['billing_frequency']), $servicesHtml, now()->format('d M Y')],
            $template->body_html
        );

        $proposal = Proposal::create([
            'client_id' => $client->id,
            'template_id' => $template->id,
            'created_by' => auth()->id(),
            'reference_no' => 'PROP-' . date('Y') . '-' . str_pad((string) (Proposal::count() + 101), 4, '0', STR_PAD_LEFT),
            'title' => $validated['title'],
            'services_json' => $servicesArray,
            'billing_frequency' => $validated['billing_frequency'],
            'total_fee' => $validated['total_fee'],
            'rendered_html' => $rendered,
            'status' => 'draft',
        ]);

        ActivityLog::record('proposal.created', "Created proposal {$proposal->reference_no} for {$client->company_name}.", $proposal, auth()->id(), $request);

        return redirect()->route('proposals.index')->with('success', "Proposal {$proposal->reference_no} created.");
    }

    public function sendForSignature(Request $request, Proposal $proposal): RedirectResponse
    {
        $client = $proposal->client;
        $signerEmail = $client->email ?: ($client->contacts()->first()?->email ?? 'client@example.com');
        $signerName = $client->contacts()->first()?->name ?: $client->company_name;

        SignatureRequest::create([
            'client_id' => $client->id,
            'proposal_id' => $proposal->id,
            'sent_by' => auth()->id(),
            'signer_name' => $signerName,
            'signer_email' => $signerEmail,
            'token' => Str::random(64),
            'status' => 'pending',
            'sent_at' => now(),
        ]);

        $proposal->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        if ($client->onboarding_status === 'lead') {
            $client->update(['onboarding_status' => 'proposal_sent']);
        }

        ActivityLog::record('proposal.sent', "Sent proposal {$proposal->reference_no} for e-signature.", $proposal, auth()->id(), $request);

        return redirect()->route('proposals.index')->with('success', "Proposal {$proposal->reference_no} sent for e-signature.");
    }
}
