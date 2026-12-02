@extends('layouts.app')

@section('title', 'Workflows')
@section('page_title', 'Module 9: Workflow Recipes & Recurring Jobs')

@section('content')
<div class="space-y-6" x-data="{
    showCreate: false,
    startJobTemplate: null,
    steps: [
        { title: 'Collect client records & bank statements', default_role_id: '', duration_days: 5, requires_client_upload: true },
        { title: 'Prepare working papers & draft return', default_role_id: '', duration_days: 7, requires_client_upload: false },
        { title: 'Manager / Partner review & file', default_role_id: '', duration_days: 3, requires_client_upload: false }
    ],
    addStep() {
        this.steps.push({ title: '', default_role_id: '', duration_days: 3, requires_client_upload: false });
    },
    removeStep(idx) {
        if (this.steps.length > 1) this.steps.splice(idx, 1);
    }
}">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <p class="text-sm text-slate-600">
            Define reusable step-by-step recipes once, then spin up full client jobs and tasks in one click.
        </p>
        <button @click="showCreate = true"
                class="shrink-0 px-4 py-2 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-medium shadow-sm">
            + New Workflow Recipe
        </button>
    </div>

    {{-- Workflow Recipes Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($templates as $tpl)
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3 class="font-semibold text-ledger-navy">{{ $tpl->name }}</h3>
                            <p class="text-xs text-slate-500">
                                {{ $tpl->clientType?->name ?? 'All Client Types' }} &middot; Repeats {{ ucfirst(str_replace('_', ' ', $tpl->recurrence)) }}
                            </p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                            {{ $tpl->steps->count() }} steps
                        </span>
                    </div>

                    <ol class="mt-4 space-y-2 text-xs text-slate-700">
                        @foreach($tpl->steps as $step)
                            <li class="flex items-center justify-between gap-2 bg-slate-50 rounded-lg px-3 py-2 border border-slate-100">
                                <span class="truncate">
                                    <strong class="text-slate-400 mr-1">{{ $step->step_order }}.</strong>
                                    {{ $step->title }}
                                    @if($step->requires_client_upload)
                                        <span class="ml-1 text-[10px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-800">Client Upload</span>
                                    @endif
                                </span>
                                <span class="font-mono text-[11px] text-slate-500 shrink-0">+{{ $step->duration_days }}d</span>
                            </li>
                        @endforeach
                    </ol>
                </div>

                <div class="mt-5 pt-4 border-t border-slate-100">
                    <button type="button"
                            @click="startJobTemplate = {{ Js::from(['id' => $tpl->id, 'name' => $tpl->name]) }}"
                            class="w-full py-2 rounded-lg bg-ledger-navy hover:bg-ledger-navy-light text-white text-xs font-semibold transition">
                        Start Job from Recipe
                    </button>
                </div>
            </div>
        @empty
            <div class="md:col-span-3 bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                No workflow recipes created yet.
            </div>
        @endforelse
    </div>

    {{-- Recent Generated Jobs --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h3 class="font-semibold text-ledger-navy">Active &amp; Recurring Jobs</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 text-left">Job Title</th>
                        <th class="px-5 py-3 text-left">Client</th>
                        <th class="px-5 py-3 text-left">Owner</th>
                        <th class="px-5 py-3 text-left">Tasks</th>
                        <th class="px-5 py-3 text-left">Due Date</th>
                        <th class="px-5 py-3 text-left">Next Cycle</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentJobs as $job)
                        <tr>
                            <td class="px-5 py-3 font-medium text-ledger-navy">{{ $job->title }}</td>
                            <td class="px-5 py-3">
                                <a href="{{ route('clients.show', ['client' => $job->client_id, 'tab' => 'tasks']) }}" class="text-ledger-cobalt hover:underline">
                                    {{ $job->client?->company_name }}
                                </a>
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-600">{{ $job->owner?->name ?? 'Unassigned' }}</td>
                            <td class="px-5 py-3 font-mono text-xs text-slate-600 tabular-nums">
                                {{ $job->tasks->where('status', 'done')->count() }}/{{ $job->tasks->count() }} done
                            </td>
                            <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $job->due_date?->format('d M Y') ?? '—' }}</td>
                            <td class="px-5 py-3 font-mono text-xs text-slate-500">{{ $job->next_recurrence_date?->format('d M Y') ?? 'One-off' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-6 text-center text-slate-500">No workflow jobs started yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Create Recipe Modal --}}
    <div x-show="showCreate" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="showCreate = false" class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-2xl p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-ledger-navy">New Workflow Recipe</h3>
                <button @click="showCreate = false" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>
            <form method="POST" action="{{ route('workflows.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Recipe Name *</label>
                        <input type="text" name="name" required placeholder="e.g. Monthly Bookkeeping & VAT" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Recurrence *</label>
                        <select name="recurrence" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="yearly">Yearly</option>
                            <option value="quarterly">Quarterly</option>
                            <option value="monthly">Monthly</option>
                            <option value="one_off">One-off</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Default Client Type (optional)</label>
                    <select name="client_type_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Applies to any client type</option>
                        @foreach($clientTypes as $ct)
                            <option value="{{ $ct->id }}">{{ $ct->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-semibold uppercase tracking-wider text-slate-500">Ordered Steps</label>
                        <button type="button" @click="addStep()" class="text-xs font-semibold text-ledger-cobalt hover:underline">+ Add Step</button>
                    </div>

                    <template x-for="(step, idx) in steps" :key="idx">
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center bg-slate-50 p-2.5 rounded-lg border border-slate-200">
                            <div class="sm:col-span-5">
                                <input type="text" :name="`steps[${idx}][title]`" x-model="step.title" required placeholder="Step title"
                                       class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">
                            </div>
                            <div class="sm:col-span-3">
                                <select :name="`steps[${idx}][default_role_id]`" x-model="step.default_role_id" class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs">
                                    <option value="">Account Manager</option>
                                    @foreach($roles as $role)
                                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <input type="number" min="1" :name="`steps[${idx}][duration_days]`" x-model="step.duration_days" required
                                       class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs font-mono" title="Days">
                            </div>
                            <div class="sm:col-span-2 flex items-center justify-between gap-1">
                                <label class="inline-flex items-center gap-1 text-[11px] text-slate-600">
                                    <input type="checkbox" :name="`steps[${idx}][requires_client_upload]`" value="1" x-model="step.requires_client_upload">
                                    <span>Upload</span>
                                </label>
                                <button type="button" @click="removeStep(idx)" class="text-red-500 text-xs px-1">&times;</button>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showCreate = false" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-ledger-cobalt text-white text-sm font-medium">Save Recipe</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Start Job Modal --}}
    <div x-show="startJobTemplate !== null" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="startJobTemplate = null" class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md p-6" x-if="startJobTemplate">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-ledger-navy">Start Job: <span x-text="startJobTemplate.name"></span></h3>
                <button @click="startJobTemplate = null" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>
            <form method="POST" :action="`/workflows/${startJobTemplate.id}/start-job`" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Client *</label>
                    <select name="client_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($clients as $client)
                            <option value="{{ $client->id }}">{{ $client->company_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Period Label (optional)</label>
                    <input type="text" name="period_label" placeholder="e.g. FY 2025/26 or Q1 2026" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Job Owner</label>
                    <select name="owner_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Use Client's Account Manager</option>
                        @foreach($staff as $member)
                            <option value="{{ $member->id }}">{{ $member->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="startJobTemplate = null" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-ledger-cobalt text-white text-sm font-medium">Generate Job &amp; Tasks</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
