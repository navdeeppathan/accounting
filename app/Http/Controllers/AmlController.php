<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AmlCheck;
use App\Models\Client;
use App\Services\DocumentStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AmlController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = $request->string('status')->toString();

        $checks = AmlCheck::with(['client', 'verifier', 'idDocument', 'poaDocument', 'auditLogs.actor'])
            ->when($statusFilter !== '', fn ($q) => $q->where('verification_status', $statusFilter))
            ->when($request->filled('risk'), fn ($q) => $q->where('risk_level', $request->string('risk')))
            ->latest()
            ->get();

        $clients = Client::orderBy('company_name')->get(['id', 'company_name']);

        $metrics = [
            'verified' => AmlCheck::where('verification_status', 'verified')->count(),
            'pending' => AmlCheck::whereIn('verification_status', ['pending_docs', 'in_review'])->count(),
            'high_risk' => AmlCheck::where('risk_level', 'high')->count(),
            'due_recheck' => AmlCheck::whereNotNull('next_review_at')->where('next_review_at', '<=', now()->addDays(30)->toDateString())->count(),
        ];

        return view('modules.aml.index', compact('checks', 'clients', 'metrics'));
    }

    public function store(Request $request, DocumentStorageService $storage): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'subject_name' => ['required', 'string', 'max:191'],
            'risk_level' => ['required', 'in:low,medium,high'],
            'source_of_funds' => ['required', 'string', 'max:255'],
            'pep_status' => ['required', 'in:no,yes'],
            'cash_intensive' => ['required', 'in:no,yes'],
            'id_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'poa_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $client = Client::findOrFail($validated['client_id']);

        $idDocId = null;
        if ($request->hasFile('id_document')) {
            $idDoc = $storage->storeNewDocument(
                $client,
                $request->file('id_document'),
                "AML Photo ID - {$validated['subject_name']}",
                'kyc_id',
                null,
                auth()->id(),
                false
            );
            $idDocId = $idDoc->id;
        }

        $poaDocId = null;
        if ($request->hasFile('poa_document')) {
            $poaDoc = $storage->storeNewDocument(
                $client,
                $request->file('poa_document'),
                "AML Proof of Address - {$validated['subject_name']}",
                'kyc_address',
                null,
                auth()->id(),
                false
            );
            $poaDocId = $poaDoc->id;
        }

        // Escalate risk automatically if PEP or cash-intensive business is flagged
        $risk = $validated['risk_level'];
        if ($validated['pep_status'] === 'yes') {
            $risk = 'high';
        } elseif ($validated['cash_intensive'] === 'yes' && $risk === 'low') {
            $risk = 'medium';
        }

        $hasBothDocs = $idDocId !== null && $poaDocId !== null;

        $aml = AmlCheck::create([
            'client_id' => $client->id,
            'subject_name' => $validated['subject_name'],
            'id_document_id' => $idDocId,
            'poa_document_id' => $poaDocId,
            'verification_status' => $hasBothDocs ? 'in_review' : 'pending_docs',
            'risk_level' => $risk,
            'questionnaire_answers' => [
                'source_of_funds' => $validated['source_of_funds'],
                'pep_status' => $validated['pep_status'],
                'cash_intensive' => $validated['cash_intensive'],
            ],
            'verification_provider' => 'manual',
        ]);

        $aml->recordAudit(
            'check_initiated',
            "Started AML/KYC check for {$aml->subject_name} (Risk: {$risk}).",
            auth()->id()
        );

        if ($hasBothDocs) {
            $aml->recordAudit('kyc_documents_uploaded', 'Uploaded ID and Proof of Address into private vault.', auth()->id());
        }

        ActivityLog::record('aml.created', "Initiated AML/KYC check for {$client->company_name} ({$aml->subject_name}).", $aml, auth()->id(), $request);

        return $this->redirectBackToSource($request, $client, "AML/KYC record created for {$aml->subject_name}.");
    }

    public function verify(Request $request, AmlCheck $amlCheck): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:verified,failed'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $monthsUntilReview = match ($amlCheck->risk_level) {
            'high' => 6,
            'medium' => 12,
            default => 24,
        };

        $amlCheck->update([
            'verification_status' => $validated['decision'],
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'next_review_at' => $validated['decision'] === 'verified'
                ? now()->addMonths($monthsUntilReview)->toDateString()
                : null,
        ]);

        $amlCheck->recordAudit(
            "aml_{$validated['decision']}",
            $validated['notes'] ?: "AML check marked as {$validated['decision']} (Next review: {$amlCheck->next_review_at?->toDateString()}).",
            auth()->id()
        );

        ActivityLog::record(
            "aml.{$validated['decision']}",
            "Marked AML check #{$amlCheck->id} ({$amlCheck->subject_name}) as {$validated['decision']}.",
            $amlCheck,
            auth()->id(),
            $request
        );

        return $this->redirectBackToSource($request, $amlCheck->client, "AML check marked as {$validated['decision']}.");
    }

    public function recheck(Request $request, AmlCheck $amlCheck): RedirectResponse
    {
        $amlCheck->update([
            'verification_status' => 'in_review',
        ]);

        $amlCheck->recordAudit('recheck_triggered', 'Periodic AML re-verification initiated.', auth()->id());

        return $this->redirectBackToSource($request, $amlCheck->client, 'Periodic re-check triggered.');
    }

    private function redirectBackToSource(Request $request, Client $client, string $message): RedirectResponse
    {
        if ($request->input('redirect_to') === 'client') {
            return redirect()->route('clients.show', ['client' => $client, 'tab' => 'aml'])->with('success', $message);
        }

        return redirect()->route('aml.index')->with('success', $message);
    }
}
