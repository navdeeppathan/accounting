@extends('layouts.app')

@section('title', 'Task Management')
@section('page_title', 'Module 8: Task Management')

@section('content')
<div class="space-y-6" x-data="{ showCreate: false }">
    {{-- Scope Tabs & Actions --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="inline-flex flex-wrap rounded-xl bg-white border border-slate-200 p-1 shadow-sm gap-1">
            <a href="{{ route('tasks.index', ['scope' => 'mine']) }}"
               class="px-3.5 py-1.5 rounded-lg text-xs font-medium transition {{ $scope === 'mine' ? 'bg-ledger-navy text-white' : 'text-slate-600 hover:text-ledger-navy' }}">
                My Tasks ({{ $counts['mine'] }})
            </a>
            <a href="{{ route('tasks.index', ['scope' => 'unassigned']) }}"
               class="px-3.5 py-1.5 rounded-lg text-xs font-medium transition {{ $scope === 'unassigned' ? 'bg-amber-600 text-white' : 'text-amber-700 hover:bg-amber-50' }}">
                Unassigned ({{ $counts['unassigned'] }})
            </a>
            <a href="{{ route('tasks.index', ['scope' => 'overdue']) }}"
               class="px-3.5 py-1.5 rounded-lg text-xs font-medium transition {{ $scope === 'overdue' ? 'bg-red-600 text-white' : 'text-red-700 hover:bg-red-50' }}">
                Overdue ({{ $counts['overdue'] }})
            </a>
            <a href="{{ route('tasks.index', ['scope' => 'all']) }}"
               class="px-3.5 py-1.5 rounded-lg text-xs font-medium transition {{ $scope === 'all' ? 'bg-ledger-navy text-white' : 'text-slate-600 hover:text-ledger-navy' }}">
                All Open ({{ $counts['all'] }})
            </a>
        </div>

        <button @click="showCreate = true"
                class="px-4 py-2 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-medium shadow-sm">
            + New Task
        </button>
    </div>

    {{-- Task Table --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 text-left">Task</th>
                        <th class="px-5 py-3 text-left">Client</th>
                        <th class="px-5 py-3 text-left">Owner</th>
                        <th class="px-5 py-3 text-left">Due Date</th>
                        <th class="px-5 py-3 text-left">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($tasks as $task)
                        @php
                            $overdue = $task->isOverdue();
                            $statusBadge = match($task->status) {
                                'done' => 'bg-emerald-100 text-emerald-800',
                                'waiting_for_client' => 'bg-amber-100 text-amber-800',
                                'working' => 'bg-sky-100 text-sky-800',
                                default => 'bg-slate-100 text-slate-700',
                            };
                        @endphp
                        <tr class="{{ $overdue ? 'bg-red-50/50' : 'hover:bg-slate-50/70' }}">
                            <td class="px-5 py-3.5">
                                <p class="font-medium {{ $task->status === 'done' ? 'line-through text-slate-400' : 'text-ledger-navy' }}">{{ $task->title }}</p>
                                @if($task->practiceJob)
                                    <p class="text-xs text-slate-400">Job: {{ $task->practiceJob->title }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <a href="{{ route('clients.show', ['client' => $task->client_id, 'tab' => 'tasks']) }}" class="text-ledger-cobalt hover:underline font-medium">
                                    {{ $task->client?->company_name }}
                                </a>
                            </td>
                            <td class="px-5 py-3.5">
                                <form method="POST" action="{{ route('tasks.assign', $task) }}">
                                    @csrf
                                    @method('PATCH')
                                    <select name="assignee_id" onchange="this.form.submit()"
                                            class="rounded-lg border {{ !$task->assignee_id ? 'border-amber-300 bg-amber-50 text-amber-900' : 'border-slate-200 bg-white text-slate-700' }} px-2.5 py-1 text-xs">
                                        <option value="">Unassigned</option>
                                        @foreach($staff as $member)
                                            <option value="{{ $member->id }}" @selected($task->assignee_id === $member->id)>{{ $member->name }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs tabular-nums {{ $overdue ? 'text-red-700 font-semibold' : 'text-slate-600' }}">
                                {{ $task->due_date?->format('d M Y') ?? '—' }}
                                @if($overdue)
                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-red-100 text-red-800 font-sans text-[10px]">Overdue</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <form method="POST" action="{{ route('tasks.status', $task) }}">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" onchange="this.form.submit()"
                                            class="rounded-full px-3 py-1 text-xs font-semibold border-0 cursor-pointer {{ $statusBadge }}">
                                        <option value="to_do" @selected($task->status === 'to_do')>To do</option>
                                        <option value="working" @selected($task->status === 'working')>Working</option>
                                        <option value="waiting_for_client" @selected($task->status === 'waiting_for_client')>Waiting for client</option>
                                        <option value="done" @selected($task->status === 'done')>Done</option>
                                    </select>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-500">No tasks in this view.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- New Task Modal --}}
    <div x-show="showCreate" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="showCreate = false" class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-ledger-navy">Create Task</h3>
                <button @click="showCreate = false" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>
            <form method="POST" action="{{ route('tasks.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Task Title *</label>
                    <input type="text" name="title" required placeholder="e.g. Collect March bank statement" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Client *</label>
                        <select name="client_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach($clients as $client)
                                <option value="{{ $client->id }}">{{ $client->company_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Assign To</label>
                        <select name="assignee_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Unassigned</option>
                            @foreach($staff as $member)
                                <option value="{{ $member->id }}">{{ $member->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Priority *</label>
                        <select name="priority" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="normal">Normal</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                            <option value="low">Low</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Due Date</label>
                        <input type="date" name="due_date" value="{{ now()->addDays(5)->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="showCreate = false" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-ledger-cobalt text-white text-sm font-medium">Create Task</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
