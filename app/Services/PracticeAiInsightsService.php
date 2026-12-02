<?php

namespace App\Services;

use App\Models\AiPracticeReport;
use App\Models\AmlCheck;
use App\Models\ApprovalRequest;
use App\Models\Client;
use App\Models\Deadline;
use App\Models\Invoice;
use App\Models\PracticeJob;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;

class PracticeAiInsightsService
{
    /**
     * Collect live operational numbers across the entire practice.
     *
     * @return array<string, mixed>
     */
    public function collectSnapshot(): array
    {
        $now = now();
        $weekEnd = $now->copy()->addDays(7)->toDateString();

        $activeClients = Client::where('onboarding_status', 'active')->count();
        $openTasks = Task::where('status', '!=', 'done')->count();
        $unassignedTasks = Task::whereNull('assignee_id')->where('status', '!=', 'done')->count();
        $overdueTasks = Task::where('status', '!=', 'done')->whereDate('due_date', '<', $now->toDateString())->count();

        $deadlinesThisWeek = Deadline::with('client')
            ->where('status', '!=', 'filed')
            ->whereBetween('due_date', [$now->toDateString(), $weekEnd])
            ->get();

        $deadlinesThisWeekUnowned = $deadlinesThisWeek->filter(fn ($d) => $d->client && $d->client->account_manager_id === null)->count();
        $overdueDeadlines = Deadline::where('status', 'overdue')->count();

        $openReceivables = (float) Invoice::whereIn('status', ['sent', 'part_paid', 'overdue'])
            ->get()
            ->sum(fn (Invoice $i) => $i->balanceDue());

        $thisMonthBilled = (float) Invoice::where('status', '!=', 'cancelled')
            ->whereBetween('issue_date', [$now->copy()->startOfMonth()->toDateString(), $now->copy()->endOfMonth()->toDateString()])
            ->sum('total_amount');

        $lastMonthBilled = (float) Invoice::where('status', '!=', 'cancelled')
            ->whereBetween('issue_date', [$now->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(), $now->copy()->subMonthNoOverflow()->endOfMonth()->toDateString()])
            ->sum('total_amount');

        $billedDeltaPct = $lastMonthBilled > 0
            ? round((($thisMonthBilled - $lastMonthBilled) / $lastMonthBilled) * 100, 1)
            : ($thisMonthBilled > 0 ? 100.0 : 0.0);

        $staffWorkload = User::whereHas('role', fn ($q) => $q->where('slug', '!=', 'client'))
            ->where('is_active', true)
            ->get()
            ->map(function (User $u) use ($now) {
                $openTaskCount = Task::where('assignee_id', $u->id)->where('status', '!=', 'done')->count();
                $activeJobCount = PracticeJob::where('owner_id', $u->id)->whereNotIn('status', ['completed', 'cancelled'])->count();
                $hoursThisMonth = round(
                    TimeEntry::where('user_id', $u->id)
                        ->whereBetween('work_date', [$now->copy()->startOfMonth()->toDateString(), $now->copy()->endOfMonth()->toDateString()])
                        ->sum('duration_minutes') / 60,
                    1
                );

                return [
                    'name' => $u->name,
                    'open_tasks' => $openTaskCount,
                    'active_jobs' => $activeJobCount,
                    'hours_this_month' => $hoursThisMonth,
                    'load_score' => ($openTaskCount * 2) + ($activeJobCount * 3),
                ];
            })
            ->sortByDesc('load_score')
            ->values()
            ->all();

        $stageStats = [];
        foreach (['to_do', 'working', 'waiting_for_client'] as $stage) {
            $rows = Task::where('status', $stage)->get();
            $avgDays = $rows->isEmpty()
                ? 0.0
                : round($rows->avg(fn (Task $t) => $t->created_at ? $t->created_at->diffInDays($now) : 0), 1);

            $stageStats[$stage] = [
                'count' => $rows->count(),
                'avg_age_days' => $avgDays,
            ];
        }

        $reviewJobs = PracticeJob::where('status', 'in_review')->get();
        $stageStats['in_review'] = [
            'count' => $reviewJobs->count(),
            'avg_age_days' => $reviewJobs->isEmpty()
                ? 0.0
                : round($reviewJobs->avg(fn (PracticeJob $j) => $j->updated_at ? $j->updated_at->diffInDays($now) : 0), 1),
        ];

        $bottleneckStage = collect($stageStats)
            ->filter(fn ($s) => $s['count'] > 0)
            ->sortByDesc('avg_age_days')
            ->keys()
            ->first() ?? 'none';

        return [
            'generated_at' => $now->toDateTimeString(),
            'active_clients' => $activeClients,
            'open_tasks' => $openTasks,
            'unassigned_tasks' => $unassignedTasks,
            'overdue_tasks' => $overdueTasks,
            'deadlines_this_week' => $deadlinesThisWeek->count(),
            'deadlines_this_week_unowned' => $deadlinesThisWeekUnowned,
            'overdue_deadlines' => $overdueDeadlines,
            'open_receivables' => round($openReceivables, 2),
            'this_month_billed' => round($thisMonthBilled, 2),
            'last_month_billed' => round($lastMonthBilled, 2),
            'billed_delta_pct' => $billedDeltaPct,
            'pending_approvals' => ApprovalRequest::where('status', 'pending')->count(),
            'aml_rechecks_due' => AmlCheck::whereNotNull('next_review_at')->where('next_review_at', '<=', $now->copy()->addDays(30)->toDateString())->count(),
            'staff_workload' => $staffWorkload,
            'stage_stats' => $stageStats,
            'bottleneck_stage' => $bottleneckStage,
        ];
    }

    public function generateWeeklySummary(?User $user = null): AiPracticeReport
    {
        $s = $this->collectSnapshot();
        $busiest = $s['staff_workload'][0] ?? null;

        $lines = [];
        $lines[] = "## Weekly Practice Briefing (" . now()->format('d M Y') . ")";
        $lines[] = "";
        $lines[] = "**1. Deadlines & Compliance Risk**";
        $lines[] = "- **{$s['deadlines_this_week']}** statutory deadline(s) are due within the next 7 days" . ($s['deadlines_this_week_unowned'] > 0 ? " (**{$s['deadlines_this_week_unowned']}** have no assigned account manager)." : '.');
        $lines[] = "- **{$s['overdue_deadlines']}** deadline(s) and **{$s['overdue_tasks']}** task(s) are currently overdue, with **{$s['unassigned_tasks']}** unassigned task(s) awaiting an owner.";
        if ($s['aml_rechecks_due'] > 0) {
            $lines[] = "- **{$s['aml_rechecks_due']}** AML/KYC record(s) require periodic re-check within 30 days.";
        }

        $lines[] = "";
        $lines[] = "**2. Team Capacity & Bottlenecks**";
        if ($busiest && $busiest['load_score'] > 0) {
            $lines[] = "- Most loaded team member: **{$busiest['name']}** ({$busiest['open_tasks']} open tasks, {$busiest['active_jobs']} active jobs, {$busiest['hours_this_month']} hrs logged this month).";
        } else {
            $lines[] = "- Workload across the team is currently light with no overloaded staff.";
        }
        $bottleneckLabel = $s['bottleneck_stage'] === 'none' ? 'None detected' : ucfirst(str_replace('_', ' ', $s['bottleneck_stage']));
        $lines[] = "- Primary workflow bottleneck stage: **{$bottleneckLabel}**.";

        $lines[] = "";
        $lines[] = "**3. Financials & Governance**";
        $lines[] = "- Outstanding receivables: **£" . number_format($s['open_receivables'], 2) . "**.";
        $lines[] = "- Billed this month: **£" . number_format($s['this_month_billed'], 2) . "** (MoM change: **{$s['billed_delta_pct']}%**).";
        $lines[] = "- Pending multi-level approvals: **{$s['pending_approvals']}**.";

        return AiPracticeReport::create([
            'generated_for_user_id' => $user?->id ?? auth()->id(),
            'report_type' => 'weekly_summary',
            'prompt_question' => null,
            'summary_markdown' => implode("\n", $lines),
            'metrics_snapshot' => $s,
            'created_at' => now(),
        ]);
    }

    public function answerQuestion(string $question, ?User $user = null): AiPracticeReport
    {
        $s = $this->collectSnapshot();
        $q = strtolower($question);

        $answerParts = ["### Answer to: \"{$question}\""];

        if (str_contains($q, 'overload') || str_contains($q, 'busy') || str_contains($q, 'capacity') || str_contains($q, 'staff')) {
            $top = array_slice($s['staff_workload'], 0, 3);
            $answerParts[] = "Based on open tasks and active jobs right now:";
            foreach ($top as $idx => $person) {
                $rank = $idx + 1;
                $answerParts[] = "{$rank}. **{$person['name']}** — {$person['open_tasks']} open task(s), {$person['active_jobs']} active job(s), {$person['hours_this_month']} hrs this month.";
            }
        } elseif (str_contains($q, 'receivable') || str_contains($q, 'money') || str_contains($q, 'owe') || str_contains($q, 'invoice') || str_contains($q, 'bill')) {
            $answerParts[] = "- Open receivables stand at **£" . number_format($s['open_receivables'], 2) . "**.";
            $answerParts[] = "- Fees billed this month: **£" . number_format($s['this_month_billed'], 2) . "** vs last month **£" . number_format($s['last_month_billed'], 2) . "** ({$s['billed_delta_pct']}% MoM).";
        } elseif (str_contains($q, 'bottleneck') || str_contains($q, 'stuck') || str_contains($q, 'slow')) {
            $answerParts[] = "Primary bottleneck stage: **" . ucfirst(str_replace('_', ' ', $s['bottleneck_stage'])) . "**.";
            foreach ($s['stage_stats'] as $stage => $stat) {
                $label = ucfirst(str_replace('_', ' ', $stage));
                $answerParts[] = "- **{$label}:** {$stat['count']} item(s), avg age {$stat['avg_age_days']} day(s).";
            }
        } elseif (str_contains($q, 'deadline') || str_contains($q, 'overdue') || str_contains($q, 'risk') || str_contains($q, 'aml')) {
            $answerParts[] = "- **{$s['deadlines_this_week']}** deadline(s) due in the next 7 days (**{$s['deadlines_this_week_unowned']}** unowned).";
            $answerParts[] = "- **{$s['overdue_deadlines']}** overdue deadline(s) and **{$s['overdue_tasks']}** overdue task(s).";
            $answerParts[] = "- **{$s['aml_rechecks_due']}** AML/KYC re-check(s) due within 30 days.";
        } else {
            $busiest = $s['staff_workload'][0] ?? null;
            $answerParts[] = "- **Active Clients:** {$s['active_clients']} | **Open Tasks:** {$s['open_tasks']} ({$s['unassigned_tasks']} unassigned, {$s['overdue_tasks']} overdue)";
            $answerParts[] = "- **Deadlines (7d):** {$s['deadlines_this_week']} | **Overdue Deadlines:** {$s['overdue_deadlines']}";
            $answerParts[] = "- **Open Receivables:** £" . number_format($s['open_receivables'], 2) . " | **Pending Approvals:** {$s['pending_approvals']}";
            if ($busiest) {
                $answerParts[] = "- **Highest Workload:** {$busiest['name']} ({$busiest['open_tasks']} open tasks, {$busiest['active_jobs']} jobs)";
            }
        }

        return AiPracticeReport::create([
            'generated_for_user_id' => $user?->id ?? auth()->id(),
            'report_type' => 'adhoc_qa',
            'prompt_question' => $question,
            'summary_markdown' => implode("\n", $answerParts),
            'metrics_snapshot' => $s,
            'created_at' => now(),
        ]);
    }
}
