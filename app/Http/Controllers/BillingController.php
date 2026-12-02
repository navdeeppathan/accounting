<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ApprovalRequest;
use App\Models\Client;
use App\Models\ClientRateOverride;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Role;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function index(): View
    {
        $timeEntries = TimeEntry::with(['user', 'client', 'task', 'invoice'])
            ->latest('work_date')
            ->latest('id')
            ->take(30)
            ->get();

        $unbilledByClient = TimeEntry::with('client')
            ->where('is_billable', true)
            ->whereNull('invoice_id')
            ->get()
            ->groupBy('client_id')
            ->map(function ($entries) {
                $client = $entries->first()->client;
                $hours = round($entries->sum('duration_minutes') / 60, 2);
                $amount = round($entries->sum(fn ($e) => $e->billableAmount()), 2);

                return [
                    'client' => $client,
                    'count' => $entries->count(),
                    'hours' => $hours,
                    'amount' => $amount,
                ];
            })
            ->values();

        $invoices = Invoice::with(['client', 'payments'])->latest('issue_date')->latest('id')->get();
        $clients = Client::orderBy('company_name')->get(['id', 'company_name']);
        $staff = User::whereHas('role', fn ($q) => $q->where('slug', '!=', 'client'))
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'hourly_rate']);

        $staffProfitability = TimeEntry::with('user')
            ->get()
            ->groupBy('user_id')
            ->map(fn ($rows) => [
                'user' => $rows->first()->user,
                'hours' => round($rows->sum('duration_minutes') / 60, 2),
                'billable_value' => round($rows->where('is_billable', true)->sum(fn ($r) => $r->billableAmount()), 2),
                'billed_value' => round($rows->whereNotNull('invoice_id')->sum(fn ($r) => $r->billableAmount()), 2),
            ])
            ->values();

        return view('modules.billing.index', compact(
            'timeEntries',
            'unbilledByClient',
            'invoices',
            'clients',
            'staff',
            'staffProfitability'
        ));
    }

    public function logTime(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'work_date' => ['required', 'date'],
            'hours' => ['required', 'numeric', 'min:0.05', 'max:24'],
            'is_billable' => ['nullable', 'boolean'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        $staffUser = !empty($validated['user_id'])
            ? User::findOrFail($validated['user_id'])
            : auth()->user();

        // Resolve client-specific rate override -> flat client override -> user hourly rate
        $override = ClientRateOverride::where('client_id', $validated['client_id'])
            ->where(fn ($q) => $q->where('user_id', $staffUser->id)->orWhereNull('user_id'))
            ->orderByRaw('user_id IS NULL ASC')
            ->first();

        $rate = $override ? (float) $override->hourly_rate : (float) $staffUser->hourly_rate;
        $minutes = (int) round(((float) $validated['hours']) * 60);

        $entry = TimeEntry::create([
            'user_id' => $staffUser->id,
            'client_id' => $validated['client_id'],
            'work_date' => $validated['work_date'],
            'duration_minutes' => $minutes,
            'hourly_rate' => $rate,
            'is_billable' => (bool) ($validated['is_billable'] ?? true),
            'description' => $validated['description'],
        ]);

        ActivityLog::record('billing.time_logged', "Logged {$validated['hours']}h at £{$rate}/hr.", $entry, auth()->id(), $request);

        return redirect()->route('billing.index')->with('success', "Logged {$validated['hours']} hour(s) at £" . number_format($rate, 2) . '/hr.');
    }

    public function setRateOverride(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'hourly_rate' => ['required', 'numeric', 'min:0', 'max:9999.99'],
        ]);

        ClientRateOverride::updateOrCreate(
            ['client_id' => $validated['client_id'], 'user_id' => $validated['user_id'] ?: null],
            ['hourly_rate' => $validated['hourly_rate']]
        );

        return redirect()->route('billing.index')->with('success', 'Client hourly rate override saved.');
    }

    public function generateInvoiceFromTime(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
        ]);

        $client = Client::findOrFail($validated['client_id']);
        $entries = TimeEntry::with('user')
            ->where('client_id', $client->id)
            ->where('is_billable', true)
            ->whereNull('invoice_id')
            ->get();

        if ($entries->isEmpty()) {
            return back()->withErrors(['client_id' => 'No unbilled time entries found for this client.']);
        }

        $invoice = DB::transaction(function () use ($client, $entries) {
            $subtotal = round($entries->sum(fn ($e) => $e->billableAmount()), 2);
            $vat = round($subtotal * 0.20, 2);

            $invoice = Invoice::create([
                'client_id' => $client->id,
                'invoice_number' => 'INV-' . date('Y') . '-' . str_pad((string) (Invoice::count() + 1001), 4, '0', STR_PAD_LEFT),
                'issue_date' => now()->toDateString(),
                'due_date' => now()->addDays(14)->toDateString(),
                'subtotal' => $subtotal,
                'vat_amount' => $vat,
                'total_amount' => $subtotal + $vat,
                'amount_paid' => 0.00,
                'status' => 'sent',
                'notes' => 'Time & Materials batch invoice.',
                'created_by' => auth()->id(),
            ]);

            foreach ($entries as $entry) {
                $hours = round($entry->duration_minutes / 60, 2);
                $lineTotal = $entry->billableAmount();
                $invoice->items()->create([
                    'description' => "{$entry->user?->name}: {$entry->description} ({$entry->work_date->format('d M Y')})",
                    'quantity' => $hours,
                    'unit_price' => $entry->hourly_rate,
                    'vat_rate' => 20.00,
                    'line_total' => $lineTotal,
                ]);
                $entry->update(['invoice_id' => $invoice->id]);
            }

            return $invoice;
        });

        ActivityLog::record('billing.invoice_created', "Generated invoice {$invoice->invoice_number} (£{$invoice->total_amount}) for {$client->company_name}.", $invoice, auth()->id(), $request);

        return redirect()->route('billing.index')->with('success', "Invoice {$invoice->invoice_number} created (£" . number_format((float) $invoice->total_amount, 2) . ').');
    }

    public function recordPayment(Request $request, Invoice $invoice): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['required', 'date'],
            'method' => ['required', 'in:bank_transfer,card,direct_debit,cash'],
            'reference' => ['nullable', 'string', 'max:120'],
        ]);

        Payment::create([
            'invoice_id' => $invoice->id,
            'amount' => $validated['amount'],
            'payment_date' => $validated['payment_date'],
            'method' => $validated['method'],
            'reference' => $validated['reference'] ?? null,
            'recorded_by' => auth()->id(),
            'created_at' => now(),
        ]);

        $newPaid = round((float) $invoice->amount_paid + (float) $validated['amount'], 2);
        $newStatus = $newPaid >= (float) $invoice->total_amount ? 'paid' : 'part_paid';

        $invoice->update([
            'amount_paid' => min($newPaid, (float) $invoice->total_amount),
            'status' => $newStatus,
        ]);

        ActivityLog::record('billing.payment_recorded', "Recorded £{$validated['amount']} payment on {$invoice->invoice_number}.", $invoice, auth()->id(), $request);

        return redirect()->route('billing.index')->with('success', "Payment recorded on {$invoice->invoice_number}.");
    }

    public function cancelInvoice(Request $request, Invoice $invoice): RedirectResponse
    {
        if (in_array($invoice->status, ['paid', 'cancelled'], true)) {
            return back()->withErrors(['invoice' => 'Paid or already cancelled invoices cannot be cancelled.']);
        }

        // Partners can cancel directly; Junior Accountants / Accountants / Bookkeepers require Partner approval (Module 1)
        if ($request->user()->canApproveLevel(Role::LEVEL_PARTNER)) {
            $invoice->update([
                'status' => 'cancelled',
                'approved_by' => auth()->id(),
            ]);

            ActivityLog::record('billing.invoice_cancelled', "Partner cancelled invoice {$invoice->invoice_number}.", $invoice, auth()->id(), $request);

            return redirect()->route('billing.index')->with('success', "Invoice {$invoice->invoice_number} cancelled.");
        }

        $previousStatus = $invoice->status;
        $invoice->update(['status' => 'pending_cancel_approval']);

        ApprovalRequest::create([
            'action_type' => 'cancel_invoice',
            'approvable_type' => Invoice::class,
            'approvable_id' => $invoice->id,
            'requested_by' => auth()->id(),
            'required_role_level' => Role::LEVEL_PARTNER,
            'status' => 'pending',
            'request_notes' => "Requesting Partner approval to cancel invoice {$invoice->invoice_number} (£{$invoice->total_amount}).",
            'payload' => [
                'invoice_number' => $invoice->invoice_number,
                'amount' => (string) $invoice->total_amount,
                'previous_status' => $previousStatus,
            ],
        ]);

        return redirect()->route('billing.index')
            ->with('success', "Cancellation of {$invoice->invoice_number} requires Partner approval and has been sent to the Approval Queue.");
    }
}
