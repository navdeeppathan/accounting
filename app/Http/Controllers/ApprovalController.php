<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ApprovalRequest;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString() ?: 'pending';

        $approvals = ApprovalRequest::with(['requester.role', 'reviewer.role'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest()
            ->get();

        $clients = Client::orderBy('company_name')->get(['id', 'company_name']);

        return view('modules.approvals.index', compact('approvals', 'status', 'clients'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action_type' => ['required', 'in:cancel_invoice,delete_client,write_off_time,fee_discount'],
            'client_id' => ['required', 'exists:clients,id'],
            'required_role_level' => ['required', 'integer', 'in:1,2'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'request_notes' => ['required', 'string', 'max:1000'],
        ]);

        $client = Client::findOrFail($validated['client_id']);

        $approval = ApprovalRequest::create([
            'action_type' => $validated['action_type'],
            'approvable_type' => Client::class,
            'approvable_id' => $client->id,
            'requested_by' => auth()->id(),
            'required_role_level' => (int) $validated['required_role_level'],
            'status' => 'pending',
            'request_notes' => $validated['request_notes'],
            'payload' => [
                'client_name' => $client->company_name,
                'amount' => $validated['amount'] ?? null,
                'currency' => 'GBP',
            ],
        ]);

        ActivityLog::record(
            'approval.requested',
            "Submitted {$approval->action_type} approval request for {$client->company_name}.",
            $approval,
            auth()->id(),
            $request
        );

        return redirect()->route('approvals.index')->with('success', 'Approval request submitted for senior review.');
    }

    public function decide(Request $request, ApprovalRequest $approvalRequest): RedirectResponse
    {
        if (!$request->user()->canApproveLevel($approvalRequest->required_role_level)) {
            abort(403, 'A higher role level (e.g. Owner/Partner) is required to decide this request.');
        }

        if ($approvalRequest->status !== 'pending') {
            return back()->withErrors(['status' => 'This approval request has already been decided.']);
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $approvalRequest->update([
            'status' => $validated['decision'],
            'reviewed_by' => auth()->id(),
            'review_notes' => $validated['review_notes'] ?? null,
            'reviewed_at' => now(),
        ]);

        if ($approvalRequest->action_type === 'cancel_invoice' && $approvalRequest->approvable_type === Invoice::class) {
            $invoice = Invoice::find($approvalRequest->approvable_id);
            if ($invoice) {
                $invoice->update([
                    'status' => $validated['decision'] === 'approved' ? 'cancelled' : ($approvalRequest->payload['previous_status'] ?? 'sent'),
                    'approved_by' => $validated['decision'] === 'approved' ? auth()->id() : $invoice->approved_by,
                ]);
            }
        }

        ActivityLog::record(
            "approval.{$validated['decision']}",
            ucfirst($validated['decision']) . " {$approvalRequest->action_type} request #{$approvalRequest->id}.",
            $approvalRequest,
            auth()->id(),
            $request
        );

        return redirect()->route('approvals.index')->with('success', "Request #{$approvalRequest->id} marked as {$validated['decision']}.");
    }
}
