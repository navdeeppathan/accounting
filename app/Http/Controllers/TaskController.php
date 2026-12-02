<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $scope = $request->string('scope')->toString() ?: 'mine';
        $statusFilter = $request->string('status')->toString();

        $tasks = Task::with(['client', 'assignee', 'practiceJob'])
            ->when($scope === 'mine', fn ($q) => $q->where('assignee_id', auth()->id()))
            ->when($scope === 'unassigned', fn ($q) => $q->whereNull('assignee_id')->where('status', '!=', 'done'))
            ->when($scope === 'overdue', fn ($q) => $q->where('status', '!=', 'done')->whereDate('due_date', '<', now()->toDateString()))
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->when($request->filled('client_id'), fn ($q) => $q->where('client_id', $request->integer('client_id')))
            ->orderByRaw("CASE WHEN status = 'done' THEN 1 ELSE 0 END")
            ->orderBy('due_date')
            ->get();

        $counts = [
            'mine' => Task::where('assignee_id', auth()->id())->where('status', '!=', 'done')->count(),
            'unassigned' => Task::whereNull('assignee_id')->where('status', '!=', 'done')->count(),
            'overdue' => Task::where('status', '!=', 'done')->whereDate('due_date', '<', now()->toDateString())->count(),
            'all' => Task::where('status', '!=', 'done')->count(),
        ];

        $clients = Client::orderBy('company_name')->get(['id', 'company_name']);
        $staff = User::whereHas('role', fn ($q) => $q->where('slug', '!=', 'client'))
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('modules.tasks.index', compact('tasks', 'scope', 'counts', 'clients', 'staff'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'assignee_id' => ['nullable', 'exists:users,id'],
            'title' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string', 'max:2000'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'due_date' => ['nullable', 'date'],
        ]);

        $task = Task::create([
            'client_id' => $validated['client_id'],
            'assignee_id' => $validated['assignee_id'] ?? null,
            'created_by' => auth()->id(),
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'status' => 'to_do',
            'priority' => $validated['priority'],
            'due_date' => $validated['due_date'] ?? null,
        ]);

        ActivityLog::record('task.created', "Created task '{$task->title}'.", $task, auth()->id(), $request);

        return back()->with('success', "Task '{$task->title}' created.");
    }

    public function updateStatus(Request $request, Task $task): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:to_do,working,waiting_for_client,done'],
        ]);

        $updates = ['status' => $validated['status']];
        if ($validated['status'] === 'working' && !$task->started_at) {
            $updates['started_at'] = now();
        }
        if ($validated['status'] === 'done') {
            $updates['completed_at'] = now();
        } else {
            $updates['completed_at'] = null;
        }

        $task->update($updates);

        return back()->with('success', "Task moved to '" . str_replace('_', ' ', $validated['status']) . "'.");
    }

    public function assign(Request $request, Task $task): RedirectResponse
    {
        $validated = $request->validate([
            'assignee_id' => ['nullable', 'exists:users,id'],
        ]);

        $task->update(['assignee_id' => $validated['assignee_id'] ?: null]);

        return back()->with('success', 'Task owner updated.');
    }
}
