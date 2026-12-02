@extends('layouts.app')

@section('title', 'Job Scheduling')
@section('page_title', 'Module 19: Job Scheduling & Work Calendar')

@section('content')
<div class="space-y-6">
    {{-- Staff Capacity Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
        @foreach($staffLoad as $item)
            <a href="{{ route('schedule.index', ['owner_id' => $item['user']->id, 'window' => $window]) }}"
               class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm hover:border-ledger-cobalt transition">
                <p class="text-xs font-semibold text-ledger-navy truncate">{{ $item['user']->name }}</p>
                <p class="mt-1 text-2xl font-semibold font-mono tabular-nums {{ $item['active_jobs'] >= 5 ? 'text-amber-700' : 'text-ledger-teal' }}">
                    {{ $item['active_jobs'] }}
                </p>
                <p class="text-[11px] text-slate-500">active scheduled job(s)</p>
            </a>
        @endforeach
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('schedule.index') }}" class="flex flex-wrap items-center gap-2">
        <select name="window" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="30d" @selected($window === '30d')>Coming in Next 30 Days</option>
            <option value="all" @selected($window === 'all')>All Scheduled Jobs</option>
        </select>
        <select name="owner_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">All Staff Owners</option>
            <option value="unassigned" @selected(request('owner_id') === 'unassigned')>Unassigned Only</option>
            @foreach($staff as $member)
                <option value="{{ $member->id }}" @selected((string) request('owner_id') === (string) $member->id)>{{ $member->name }}</option>
            @endforeach
        </select>
        <select name="client_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">All Clients</option>
            @foreach($clients as $client)
                <option value="{{ $client->id }}" @selected((string) request('client_id') === (string) $client->id)>{{ $client->company_name }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-medium">Apply</button>
    </form>

    {{-- Schedule Table with Inline Reschedule & Reassign --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 text-left">Job &amp; Client</th>
                        <th class="px-5 py-3 text-left">Owner</th>
                        <th class="px-5 py-3 text-left">Start Date</th>
                        <th class="px-5 py-3 text-left">Due Date</th>
                        <th class="px-5 py-3 text-left">Status</th>
                        <th class="px-5 py-3 text-right">Save</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($jobs as $job)
                        <tr>
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-ledger-navy">{{ $job->title }}</p>
                                <p class="text-xs text-slate-500">{{ $job->client?->company_name }}</p>
                            </td>
                            <form method="POST" action="{{ route('schedule.reschedule', $job) }}">
                                @csrf
                                @method('PATCH')
                                <td class="px-5 py-3.5">
                                    <select name="owner_id" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                        <option value="">Unassigned</option>
                                        @foreach($staff as $member)
                                            <option value="{{ $member->id }}" @selected($job->owner_id === $member->id)>{{ $member->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-5 py-3.5">
                                    <input type="date" name="scheduled_start_date" value="{{ $job->scheduled_start_date?->toDateString() }}" class="rounded border border-slate-300 px-2 py-1 text-xs font-mono">
                                </td>
                                <td class="px-5 py-3.5">
                                    <input type="date" name="due_date" value="{{ $job->due_date?->toDateString() }}" class="rounded border border-slate-300 px-2 py-1 text-xs font-mono">
                                </td>
                                <td class="px-5 py-3.5">
                                    <select name="status" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                        @foreach(['planned', 'in_progress', 'waiting_client', 'in_review', 'completed'] as $st)
                                            <option value="{{ $st }}" @selected($job->status === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <button type="submit" class="px-3 py-1 rounded bg-ledger-cobalt text-white text-xs font-semibold hover:bg-ledger-cobalt-hover">
                                        Update
                                    </button>
                                </td>
                            </form>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-500">No scheduled jobs in this window. Start a job from Workflows to populate the schedule.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
