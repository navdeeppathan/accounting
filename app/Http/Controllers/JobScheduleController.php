<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\PracticeJob;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JobScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $ownerFilter = $request->input('owner_id');
        $clientFilter = $request->input('client_id');
        $window = $request->string('window')->toString() ?: '30d';

        $jobs = PracticeJob::with(['client', 'owner', 'tasks'])
            ->where('status', '!=', 'cancelled')
            ->when($ownerFilter === 'unassigned', fn ($q) => $q->whereNull('owner_id'))
            ->when(is_numeric($ownerFilter), fn ($q) => $q->where('owner_id', (int) $ownerFilter))
            ->when(is_numeric($clientFilter), fn ($q) => $q->where('client_id', (int) $clientFilter))
            ->when($window === '30d', fn ($q) => $q->where(fn ($inner) => $inner
                ->whereNull('due_date')
                ->orWhere('due_date', '<=', now()->addDays(30)->toDateString())))
            ->orderBy('scheduled_start_date')
            ->orderBy('due_date')
            ->get();

        $staffLoad = User::whereHas('role', fn ($q) => $q->where('slug', '!=', 'client'))
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn ($u) => [
                'user' => $u,
                'active_jobs' => PracticeJob::where('owner_id', $u->id)->whereNotIn('status', ['completed', 'cancelled'])->count(),
            ]);

        $clients = Client::orderBy('company_name')->get(['id', 'company_name']);
        $staff = User::whereHas('role', fn ($q) => $q->where('slug', '!=', 'client'))
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('modules.schedule.index', compact('jobs', 'staffLoad', 'clients', 'staff', 'window'));
    }

    public function reschedule(Request $request, PracticeJob $job): RedirectResponse
    {
        $validated = $request->validate([
            'owner_id' => ['nullable', 'exists:users,id'],
            'scheduled_start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'status' => ['required', 'in:planned,in_progress,waiting_client,in_review,completed,cancelled'],
        ]);

        $job->update([
            'owner_id' => $validated['owner_id'] ?: null,
            'scheduled_start_date' => $validated['scheduled_start_date'] ?? $job->scheduled_start_date,
            'due_date' => $validated['due_date'] ?? $job->due_date,
            'status' => $validated['status'],
        ]);

        ActivityLog::record('schedule.job_updated', "Rescheduled job '{$job->title}'.", $job, auth()->id(), $request);

        return redirect()->route('schedule.index')->with('success', "Updated schedule for '{$job->title}'.");
    }
}
