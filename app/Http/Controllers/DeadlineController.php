<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Deadline;
use App\Services\DeadlineGeneratorService;
use App\Services\ReminderEngineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeadlineController extends Controller
{
    public const DEADLINE_LABELS = [
        'vat' => 'VAT Return',
        'payroll' => 'PAYE / Payroll',
        'tax_return' => 'Tax Return',
        'self_assessment' => 'Self Assessment',
        'corporation_tax' => 'Corporation Tax',
        'confirmation_statement' => 'Confirmation Statement',
        'annual_accounts' => 'Annual Accounts',
    ];

    public function index(Request $request): View
    {
        $filter = $request->string('filter')->toString() ?: 'all';

        $deadlines = Deadline::with(['client', 'filer'])
            ->when($filter === 'next_30', fn ($q) => $q->where('status', '!=', 'filed')->whereBetween('due_date', [now()->toDateString(), now()->addDays(30)->toDateString()]))
            ->when($filter === 'overdue', fn ($q) => $q->where('status', 'overdue'))
            ->when($filter === 'due_soon', fn ($q) => $q->where('status', 'due_soon'))
            ->when($filter === 'filed', fn ($q) => $q->where('status', 'filed'))
            ->orderByRaw("CASE WHEN status = 'filed' THEN 1 ELSE 0 END")
            ->orderBy('due_date')
            ->get();

        $counts = [
            'upcoming' => Deadline::where('status', 'upcoming')->count(),
            'due_soon' => Deadline::where('status', 'due_soon')->count(),
            'overdue' => Deadline::where('status', 'overdue')->count(),
            'filed' => Deadline::where('status', 'filed')->count(),
        ];

        $clients = Client::orderBy('company_name')->get(['id', 'company_name']);
        $labels = self::DEADLINE_LABELS;

        return view('modules.deadlines.index', compact('deadlines', 'filter', 'counts', 'clients', 'labels'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'deadline_type' => ['required', 'in:vat,payroll,tax_return,self_assessment,corporation_tax,confirmation_statement,annual_accounts'],
            'period_end_date' => ['nullable', 'date'],
            'due_date' => ['required', 'date'],
        ]);

        $deadline = new Deadline($validated);
        $deadline->status = $deadline->computeTrafficStatus();
        $deadline->save();

        return redirect()->route('deadlines.index')->with('success', 'Deadline added to practice diary.');
    }

    public function generateAll(DeadlineGeneratorService $generator): RedirectResponse
    {
        $clients = Client::whereIn('onboarding_status', ['onboarding', 'active'])->get();
        $total = 0;
        foreach ($clients as $client) {
            $total += $generator->generateForClient($client);
        }

        return redirect()->route('deadlines.index')
            ->with('success', "Generated {$total} statutory deadline(s) across {$clients->count()} client(s).");
    }

    public function markFiled(Request $request, Deadline $deadline, ReminderEngineService $reminders): RedirectResponse
    {
        $validated = $request->validate([
            'filing_reference' => ['required', 'string', 'max:120'],
        ]);

        $deadline->update([
            'status' => 'filed',
            'filing_reference' => $validated['filing_reference'],
            'filed_by' => auth()->id(),
            'filed_at' => now(),
        ]);

        if ($deadline->client) {
            $reminders->stopRemindersOnClientAction($deadline->client, "Deadline {$deadline->deadline_type} filed");
        }

        ActivityLog::record(
            'deadline.filed',
            "Marked {$deadline->deadline_type} filed (Ref: {$validated['filing_reference']}).",
            $deadline,
            auth()->id(),
            $request
        );

        return redirect()->route('deadlines.index')->with('success', "Deadline marked filed (Ref: {$validated['filing_reference']}).");
    }
}
