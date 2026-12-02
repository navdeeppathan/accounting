<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Deadline;
use App\Models\PortalMessage;
use App\Models\ReminderLog;
use App\Models\ReminderRule;
use App\Models\Task;
use App\Models\User;

class ReminderEngineService
{
    /**
     * Evaluate active reminder rules against upcoming/overdue deadlines and waiting tasks.
     *
     * @return array{sent: int, escalated: int, stopped: int}
     */
    public function dispatchPendingReminders(): array
    {
        $rules = ReminderRule::where('is_active', true)->get();
        $sent = 0;
        $escalated = 0;
        $stopped = 0;

        foreach ($rules as $rule) {
            if ($rule->trigger_type === 'deadline') {
                $deadlines = Deadline::with(['client.accountManager'])
                    ->where('status', '!=', 'filed')
                    ->get();

                foreach ($deadlines as $deadline) {
                    $daysUntil = (int) now()->startOfDay()->diffInDays($deadline->due_date->copy()->startOfDay(), false);
                    $offsets = array_map('intval', $rule->days_before_json ?? [14, 7, 3]);

                    if (in_array($daysUntil, $offsets, true) || $daysUntil === 0) {
                        $alreadySentToday = ReminderLog::where('reminder_rule_id', $rule->id)
                            ->where('deadline_id', $deadline->id)
                            ->whereDate('created_at', now()->toDateString())
                            ->exists();

                        if ($alreadySentToday) {
                            continue;
                        }

                        $recipientEmail = $deadline->client?->email ?: $deadline->client?->accountManager?->email;
                        if (!$recipientEmail) {
                            continue;
                        }

                        $subject = $this->renderMessage($rule->message_template, $deadline->client, $deadline);

                        ReminderLog::create([
                            'reminder_rule_id' => $rule->id,
                            'client_id' => $deadline->client_id,
                            'deadline_id' => $deadline->id,
                            'recipient_user_id' => $deadline->client?->account_manager_id,
                            'recipient_email' => $recipientEmail,
                            'subject' => $subject,
                            'status' => 'sent',
                            'sent_at' => now(),
                            'created_at' => now(),
                        ]);
                        $sent++;
                    }

                    // Escalate to manager if overdue past threshold
                    $escDays = (int) ($rule->escalate_to_manager_after_days ?? 14);
                    if ($daysUntil < 0 && abs($daysUntil) >= $escDays) {
                        $alreadyEscalated = ReminderLog::where('deadline_id', $deadline->id)
                            ->where('status', 'escalated')
                            ->exists();

                        if (!$alreadyEscalated && $deadline->client) {
                            $manager = $deadline->client->accountManager
                                ?? User::whereHas('role', fn ($q) => $q->where('slug', 'manager'))->first();

                            if ($manager) {
                                ReminderLog::create([
                                    'reminder_rule_id' => $rule->id,
                                    'client_id' => $deadline->client_id,
                                    'deadline_id' => $deadline->id,
                                    'recipient_user_id' => $manager->id,
                                    'recipient_email' => $manager->email,
                                    'subject' => "[ESCALATION] {$deadline->client->company_name} deadline overdue by " . abs($daysUntil) . " days",
                                    'status' => 'escalated',
                                    'sent_at' => now(),
                                    'created_at' => now(),
                                ]);
                                $escalated++;
                            }
                        }
                    }
                }
            }

            if ($rule->trigger_type === 'missing_document') {
                $waitingTasks = Task::with(['client.accountManager'])
                    ->where('status', 'waiting_for_client')
                    ->whereNotNull('due_date')
                    ->get();

                foreach ($waitingTasks as $task) {
                    $alreadySentToday = ReminderLog::where('reminder_rule_id', $rule->id)
                        ->where('client_id', $task->client_id)
                        ->whereDate('created_at', now()->toDateString())
                        ->exists();

                    if ($alreadySentToday || !$task->client?->email) {
                        continue;
                    }

                    $daysOverdue = (int) $task->due_date->copy()->startOfDay()->diffInDays(now()->startOfDay(), false);
                    $escDays = (int) ($rule->escalate_to_manager_after_days ?? 14);

                    $isEscalation = $daysOverdue >= $escDays;
                    $manager = $task->client->accountManager;

                    ReminderLog::create([
                        'reminder_rule_id' => $rule->id,
                        'client_id' => $task->client_id,
                        'recipient_user_id' => $isEscalation ? $manager?->id : null,
                        'recipient_email' => $isEscalation && $manager ? $manager->email : $task->client->email,
                        'subject' => $isEscalation
                            ? "[ESCALATION] Phone {$task->client->company_name} — missing upload for '{$task->title}'"
                            : "Reminder: Please upload documents for '{$task->title}'",
                        'status' => $isEscalation ? 'escalated' : 'sent',
                        'sent_at' => now(),
                        'created_at' => now(),
                    ]);

                    $isEscalation ? $escalated++ : $sent++;
                }
            }
        }

        // Auto-stop scheduled reminders if deadline was filed
        $stopped = ReminderLog::where('status', 'scheduled')
            ->whereHas('deadline', fn ($q) => $q->where('status', 'filed'))
            ->update(['status' => 'stopped_resolved']);

        if ($sent > 0 || $escalated > 0) {
            ActivityLog::record(
                'reminders.dispatched',
                "Dispatched {$sent} automated reminder(s) and {$escalated} manager escalation(s)."
            );
        }

        return compact('sent', 'escalated', 'stopped');
    }

    public function stopRemindersOnClientAction(Client $client, string $reason = 'Client completed requested action'): int
    {
        $stoppedCount = ReminderLog::where('client_id', $client->id)
            ->where('status', 'scheduled')
            ->update(['status' => 'stopped_resolved']);

        if ($stoppedCount > 0) {
            ActivityLog::record('reminders.auto_stopped', "{$reason} — auto-stopped {$stoppedCount} pending reminder(s).", $client);
        }

        return $stoppedCount;
    }

    private function renderMessage(string $template, ?Client $client, Deadline $deadline): string
    {
        $typeLabel = strtoupper(str_replace('_', ' ', $deadline->deadline_type));

        return str_replace(
            ['{{company_name}}', '{{deadline_type}}', '{{due_date}}'],
            [$client?->company_name ?? 'Client', $typeLabel, $deadline->due_date->format('d M Y')],
            $template
        );
    }
}
