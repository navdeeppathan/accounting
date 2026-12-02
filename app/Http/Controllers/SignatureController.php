<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Document;
use App\Models\Invoice;
use App\Models\SignatureRequest;
use App\Services\DocumentStorageService;
use App\Services\ReminderEngineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SignatureController extends Controller
{
    public function index(): View
    {
        $requests = SignatureRequest::with(['client', 'proposal', 'document', 'signedDocument', 'sender'])
            ->latest()
            ->get();

        $clients = Client::orderBy('company_name')->get(['id', 'company_name', 'email']);
        $documents = Document::with('client')->latest()->take(30)->get();

        return view('modules.signatures.index', compact('requests', 'clients', 'documents'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'document_id' => ['nullable', 'exists:documents,id'],
            'signer_name' => ['required', 'string', 'max:191'],
            'signer_email' => ['required', 'email', 'max:191'],
        ]);

        $sig = SignatureRequest::create([
            'client_id' => $validated['client_id'],
            'document_id' => $validated['document_id'] ?? null,
            'sent_by' => auth()->id(),
            'signer_name' => $validated['signer_name'],
            'signer_email' => $validated['signer_email'],
            'token' => Str::random(64),
            'status' => 'pending',
            'sent_at' => now(),
        ]);

        ActivityLog::record('signature.sent', "Sent e-signature request to {$sig->signer_email}.", $sig, auth()->id(), $request);

        return redirect()->route('signatures.index')->with('success', "Signature request sent to {$sig->signer_name}.");
    }

    public function showSigningRoom(string $token): View
    {
        $sig = SignatureRequest::with(['client', 'proposal', 'document'])->where('token', $token)->firstOrFail();

        if ($sig->status === 'pending') {
            $sig->update([
                'status' => 'opened',
                'opened_at' => now(),
            ]);
            if ($sig->proposal && $sig->proposal->status === 'sent') {
                $sig->proposal->update(['status' => 'viewed']);
            }
        }

        return view('modules.signatures.sign', compact('sig'));
    }

    public function submitSignature(
        Request $request,
        string $token,
        DocumentStorageService $storage,
        ReminderEngineService $reminders
    ): RedirectResponse {
        $sig = SignatureRequest::with(['client', 'proposal', 'document'])->where('token', $token)->firstOrFail();

        if ($sig->status === 'signed') {
            return redirect()->route('signatures.room', $token)->with('success', 'This document is already signed.');
        }

        $validated = $request->validate([
            'typed_name' => ['required', 'string', 'max:191'],
            'signature_data' => ['nullable', 'string'],
            'agreed' => ['accepted'],
        ]);

        $sigPath = null;
        if (!empty($validated['signature_data']) && str_starts_with($validated['signature_data'], 'data:image/png;base64,')) {
            $binary = base64_decode(substr($validated['signature_data'], strlen('data:image/png;base64,')));
            if ($binary !== false) {
                $sigPath = "clients/{$sig->client_id}/signatures/sig-{$sig->id}.png";
                Storage::disk('private')->put($sigPath, $binary);
            }
        }

        $signedAt = now();
        $signerIp = $request->ip();
        $userAgent = substr((string) $request->userAgent(), 0, 255);

        // Save signed copy + audit certificate directly into the client's Document Vault
        $documentTitle = $sig->proposal
            ? "Signed Agreement - {$sig->proposal->title}"
            : ($sig->document ? "Signed - {$sig->document->title}" : "Signed Document #{$sig->id}");

        $certificateHtml = view('modules.signatures.certificate', [
            'sig' => $sig,
            'typedName' => $validated['typed_name'],
            'signedAt' => $signedAt,
            'signerIp' => $signerIp,
            'userAgent' => $userAgent,
        ])->render();

        $certPath = "clients/{$sig->client_id}/signatures/certificate-{$sig->id}.html";
        Storage::disk('private')->put($certPath, $certificateHtml);

        $signedDoc = $storage->storeGeneratedContent(
            $sig->client,
            $certificateHtml,
            "signed-{$sig->id}.html",
            $documentTitle,
            'signed_agreement',
            $sig->sent_by
        );

        $sig->update([
            'status' => 'signed',
            'signed_at' => $signedAt,
            'signer_ip' => $signerIp,
            'signer_user_agent' => $userAgent,
            'signature_image_path' => $sigPath,
            'audit_certificate_path' => $certPath,
            'signed_document_id' => $signedDoc->id,
        ]);

        // Module 15 post-acceptance automation: Proposal Signed -> Trigger Onboarding & Initial Billing
        if ($sig->proposal) {
            $proposal = $sig->proposal;
            $proposal->update([
                'status' => 'signed',
                'accepted_at' => $signedAt,
            ]);

            $client = $sig->client;
            if (in_array($client->onboarding_status, ['lead', 'proposal_sent'], true)) {
                $client->update(['onboarding_status' => 'onboarding']);
                $client->provisionDefaultFolders();
                if ($client->tasks()->count() === 0) {
                    $client->provisionOnboardingTasks($sig->sent_by);
                }
            }

            if ((float) $proposal->total_fee > 0) {
                $subtotal = (float) $proposal->total_fee;
                $vat = round($subtotal * 0.20, 2);
                $invoice = Invoice::create([
                    'client_id' => $client->id,
                    'invoice_number' => 'INV-' . date('Y') . '-' . str_pad((string) (Invoice::count() + 1001), 4, '0', STR_PAD_LEFT),
                    'issue_date' => now()->toDateString(),
                    'due_date' => now()->addDays(14)->toDateString(),
                    'subtotal' => $subtotal,
                    'vat_amount' => $vat,
                    'total_amount' => $subtotal + $vat,
                    'amount_paid' => 0,
                    'status' => 'sent',
                    'notes' => "Generated automatically on acceptance of Proposal {$proposal->reference_no}.",
                    'created_by' => $sig->sent_by,
                ]);
                $invoice->items()->create([
                    'description' => "Engagement Fee: {$proposal->title} ({$proposal->billing_frequency})",
                    'quantity' => 1,
                    'unit_price' => $subtotal,
                    'vat_rate' => 20.00,
                    'line_total' => $subtotal,
                ]);
            }
        }

        $reminders->stopRemindersOnClientAction($sig->client, "E-signature completed for {$documentTitle}");

        ActivityLog::record(
            'signature.signed',
            "Document signed by {$validated['typed_name']} from IP {$signerIp}.",
            $sig,
            auth()->id()
        );

        return redirect()->route('signatures.room', $token)
            ->with('success', 'Thank you! Your signature and audit trail have been recorded.');
    }
}
