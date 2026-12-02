<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\PracticeJob;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkflowTemplate;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class WorkflowEngineService
{
    public function startJobFromTemplate(
        Client $client,
        WorkflowTemplate $template,
        ?string $periodLabel = null,
        ?Carbon $startDate = null,
        ?int $ownerId = null,
        ?int $creatorId = null
    ): PracticeJob {
        $template->loadMissing('steps');
        $start = ($startDate ?? now())->copy()->startOfDay();
        $totalDays = max(1, (int) $template->steps->sum('duration_days'));

        return DB::transaction(function () use ($client, $template, $periodLabel, $start, $totalDays, $ownerId, $creatorId) {
            $nextRecurrence = match ($template->recurrence) {
                'monthly' => $start->copy()->addMonth(),
                'quarterly' => $start->copy()->addMonths(3),
                'yearly' => $start->copy()->addYear(),
                default => null,
            };

            $job = PracticeJob::create([
                'client_id' => $client->id,
                'workflow_template_id' => $template->id,
                'owner_id' => $ownerId ?? $client->account_manager_id,
                'title' => trim($template->name . ($periodLabel ? " ({$periodLabel})" : '')),
                'period_label' => $periodLabel,
                'scheduled_start_date' => $start->toDateString(),
                'due_date' => $start->copy()->addDays($totalDays)->toDateString(),
                'recurrence' => $template->recurrence,
                'next_recurrence_date' => $nextRecurrence?->toDateString(),
                'status' => 'planned',
            ]);

            $cursor = $start->copy();
            foreach ($template->steps as $step) {
                $cursor->addDays(max(1, (int) $step->duration_days));
                $assigneeId = $this->resolveAssignee($step->default_role_id, $client, $ownerId);

                Task::create([
                    'practice_job_id' => $job->id,
                    'client_id' => $client->id,
                    'assignee_id' => $assigneeId,
                    'created_by' => $creatorId ?? auth()->id(),
                    'title' => $step->title,
                    'description' => $step->description,
                    'status' => $step->requires_client_upload ? 'waiting_for_client' : 'to_do',
                    'priority' => 'normal',
                    'due_date' => $cursor->toDateString(),
                ]);
            }

            ActivityLog::record(
                'workflow.job_started',
                "Started job '{$job->title}' for {$client->company_name} with {$template->steps->count()} tasks.",
                $job,
                $creatorId ?? auth()->id()
            );

            return $job;
        });
    }

    public function generateDueRecurringJobs(): int
    {
        $dueJobs = PracticeJob::with(['client', 'workflowTemplate'])
            ->where('recurrence', '!=', 'one_off')
            ->whereNotNull('next_recurrence_date')
            ->where('next_recurrence_date', '<=', now()->toDateString())
            ->whereNotNull('workflow_template_id')
            ->get();

        $created = 0;
        foreach ($dueJobs as $job) {
            if (!$job->client || !$job->workflowTemplate) {
                continue;
            }

            $runDate = $job->next_recurrence_date->copy();
            $this->startJobFromTemplate(
                $job->client,
                $job->workflowTemplate,
                $runDate->format('M Y'),
                $runDate,
                $job->owner_id
            );

            $job->update(['next_recurrence_date' => null]);
            $created++;
        }

        return $created;
    }

    private function resolveAssignee(?int $roleId, Client $client, ?int $fallbackOwnerId): ?int
    {
        if ($roleId) {
            $user = User::where('role_id', $roleId)->where('is_active', true)->orderBy('id')->first();
            if ($user) {
                return $user->id;
            }
        }

        return $fallbackOwnerId ?? $client->account_manager_id;
    }
}
