<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\ClientType;
use App\Models\PracticeJob;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkflowTemplate;
use App\Services\WorkflowEngineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WorkflowController extends Controller
{
    public function index(): View
    {
        $templates = WorkflowTemplate::with(['clientType', 'steps.defaultRole'])->orderBy('name')->get();
        $recentJobs = PracticeJob::with(['client', 'owner', 'tasks'])->latest()->take(12)->get();

        $clientTypes = ClientType::where('is_active', true)->orderBy('name')->get();
        $roles = Role::where('slug', '!=', 'client')->orderBy('hierarchy_level')->get();
        $clients = Client::orderBy('company_name')->get(['id', 'company_name']);
        $staff = User::whereHas('role', fn ($q) => $q->where('slug', '!=', 'client'))
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('modules.workflows.index', compact(
            'templates',
            'recentJobs',
            'clientTypes',
            'roles',
            'clients',
            'staff'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'client_type_id' => ['nullable', 'exists:client_types,id'],
            'recurrence' => ['required', 'in:one_off,monthly,quarterly,yearly'],
            'steps' => ['required', 'array', 'min:1'],
            'steps.*.title' => ['required', 'string', 'max:191'],
            'steps.*.default_role_id' => ['nullable', 'exists:roles,id'],
            'steps.*.duration_days' => ['required', 'integer', 'min:1', 'max:365'],
            'steps.*.requires_client_upload' => ['nullable', 'boolean'],
        ]);

        $template = DB::transaction(function () use ($validated) {
            $wf = WorkflowTemplate::create([
                'name' => $validated['name'],
                'client_type_id' => $validated['client_type_id'] ?? null,
                'recurrence' => $validated['recurrence'],
                'is_active' => true,
                'created_by' => auth()->id(),
            ]);

            foreach (array_values($validated['steps']) as $idx => $step) {
                $wf->steps()->create([
                    'step_order' => $idx + 1,
                    'title' => $step['title'],
                    'default_role_id' => $step['default_role_id'] ?: null,
                    'duration_days' => (int) $step['duration_days'],
                    'requires_client_upload' => (bool) ($step['requires_client_upload'] ?? false),
                ]);
            }

            return $wf;
        });

        ActivityLog::record('workflow.created', "Created workflow recipe '{$template->name}'.", $template, auth()->id(), $request);

        return redirect()->route('workflows.index')->with('success', "Workflow recipe '{$template->name}' saved.");
    }

    public function startJob(Request $request, WorkflowTemplate $workflow, WorkflowEngineService $engine): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'period_label' => ['nullable', 'string', 'max:60'],
            'owner_id' => ['nullable', 'exists:users,id'],
        ]);

        $client = Client::findOrFail($validated['client_id']);
        $job = $engine->startJobFromTemplate(
            $client,
            $workflow,
            $validated['period_label'] ?? null,
            now(),
            $validated['owner_id'] ?: null,
            auth()->id()
        );

        return redirect()->route('workflows.index')
            ->with('success', "Job '{$job->title}' created for {$client->company_name} with {$workflow->steps()->count()} auto-generated tasks.");
    }
}
