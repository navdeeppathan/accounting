<?php

namespace App\Http\Controllers;

use App\Models\ReminderLog;
use App\Models\ReminderRule;
use App\Services\ReminderEngineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReminderController extends Controller
{
    public function index(): View
    {
        $rules = ReminderRule::orderByDesc('is_active')->orderBy('name')->get();
        $logs = ReminderLog::with(['client', 'rule', 'recipient'])->latest('created_at')->take(30)->get();

        return view('modules.reminders.index', compact('rules', 'logs'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'trigger_type' => ['required', 'in:deadline,missing_document,signature_pending,tax_payment,overdue_invoice'],
            'recipient_type' => ['required', 'in:client,staff,both'],
            'days_before' => ['required', 'string', 'max:60'],
            'escalate_to_manager_after_days' => ['required', 'integer', 'min:1', 'max:90'],
            'channel' => ['required', 'in:email,portal,both'],
            'message_template' => ['required', 'string', 'max:1000'],
        ]);

        $offsets = array_values(array_filter(array_map('intval', explode(',', $validated['days_before'])), fn ($n) => $n >= 0));
        if (empty($offsets)) {
            $offsets = [14, 7, 3];
        }

        ReminderRule::create([
            'name' => $validated['name'],
            'trigger_type' => $validated['trigger_type'],
            'recipient_type' => $validated['recipient_type'],
            'days_before_json' => $offsets,
            'escalate_to_manager_after_days' => $validated['escalate_to_manager_after_days'],
            'channel' => $validated['channel'],
            'message_template' => $validated['message_template'],
            'is_active' => true,
        ]);

        return redirect()->route('reminders.index')->with('success', "Reminder rule '{$validated['name']}' created.");
    }

    public function toggle(ReminderRule $rule): RedirectResponse
    {
        $rule->update(['is_active' => !$rule->is_active]);

        return redirect()->route('reminders.index')->with('success', 'Reminder rule status updated.');
    }

    public function dispatchNow(ReminderEngineService $engine): RedirectResponse
    {
        $result = $engine->dispatchPendingReminders();

        return redirect()->route('reminders.index')
            ->with('success', "Reminder check complete: {$result['sent']} sent, {$result['escalated']} escalated, {$result['stopped']} auto-stopped.");
    }
}
