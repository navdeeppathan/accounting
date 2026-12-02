@extends('layouts.app')

@section('title', 'Practice Dashboard')
@section('page_title', 'Practice Dashboard')

@section('content')
<div class="space-y-6">
    {{-- KPI Grid --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <a href="{{ route('clients.index') }}" class="bg-white rounded-xl border border-slate-200 p-5 hover:border-ledger-cobalt/50 transition shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Active Clients</p>
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
            </div>
            <p class="mt-2 text-3xl font-semibold text-ledger-navy font-mono tabular-nums">{{ $stats['active_clients'] }}</p>
            <p class="mt-1 text-xs text-slate-500 tabular-nums">{{ $stats['onboarding_clients'] }} in onboarding / lead stage</p>
        </a>

        <a href="{{ route('approvals.index') }}" class="bg-white rounded-xl border border-slate-200 p-5 hover:border-amber-400 transition shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Pending Approvals</p>
                <span class="w-2.5 h-2.5 rounded-full {{ $stats['pending_approvals'] > 0 ? 'bg-amber-500' : 'bg-emerald-500' }}"></span>
            </div>
            <p class="mt-2 text-3xl font-semibold text-ledger-navy font-mono tabular-nums">{{ $stats['pending_approvals'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Multi-level Partner / Manager sign-off</p>
        </a>

        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Open &amp; Unassigned Tasks</p>
                <span class="w-2.5 h-2.5 rounded-full {{ $stats['unassigned_tasks'] > 0 ? 'bg-red-500' : 'bg-sky-500' }}"></span>
            </div>
            <p class="mt-2 text-3xl font-semibold text-ledger-navy font-mono tabular-nums">{{ $stats['open_tasks'] }}</p>
            <p class="mt-1 text-xs text-slate-500 tabular-nums">{{ $stats['unassigned_tasks'] }} unassigned · {{ $stats['upcoming_deadlines'] }} deadlines (30d)</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Overdue Receivables</p>
                <span class="w-2.5 h-2.5 rounded-full {{ $stats['overdue_receivables'] > 0 ? 'bg-red-500' : 'bg-ledger-teal' }}"></span>
            </div>
            <p class="mt-2 text-3xl font-semibold text-ledger-navy font-mono tabular-nums">&pound;{{ number_format($stats['overdue_receivables'], 2) }}</p>
            <p class="mt-1 text-xs text-slate-500 tabular-nums">{{ $stats['staff_count'] }} active staff members</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Pending Approvals Card --}}
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="font-semibold text-ledger-navy">Multi-Level Approval Queue</h2>
                    <p class="text-xs text-slate-500">Requests awaiting Partner or Manager decision</p>
                </div>
                <a href="{{ route('approvals.index') }}" class="text-xs font-medium text-ledger-cobalt hover:underline">View all</a>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($pendingApprovals as $approval)
                    <div class="p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                    {{ str_replace('_', ' ', ucfirst($approval->action_type)) }}
                                </span>
                                <span class="text-xs text-slate-500">
                                    Requested by <strong class="text-slate-700">{{ $approval->requester?->name }}</strong>
                                    ({{ $approval->requester?->role?->name }})
                                </span>
                            </div>
                            <p class="mt-1 text-sm text-slate-700">{{ $approval->request_notes }}</p>
                        </div>

                        <a href="{{ route('approvals.index') }}"
                           class="shrink-0 inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-medium bg-ledger-navy text-white hover:bg-ledger-navy-light transition">
                            Review
                        </a>
                    </div>
                @empty
                    <div class="p-8 text-center text-sm text-slate-500">
                        No pending approvals right now.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Recent Activity Feed --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="font-semibold text-ledger-navy">Practice Audit Feed</h2>
                <p class="text-xs text-slate-500">Latest immutable security &amp; workspace events</p>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($recentActivity as $log)
                    <div class="px-5 py-3 text-xs">
                        <div class="flex items-center justify-between text-slate-400">
                            <span class="font-mono text-[11px] text-ledger-teal font-medium">{{ $log->action }}</span>
                            <span>{{ $log->created_at?->diffForHumans() }}</span>
                        </div>
                        <p class="mt-1 text-slate-700">{{ $log->description }}</p>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-slate-500">No activity recorded yet.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Recent Clients --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-ledger-navy">Recent Clients</h2>
                <p class="text-xs text-slate-500">Client records grouped by legal entity type</p>
            </div>
            <a href="{{ route('clients.index') }}" class="text-xs font-medium text-ledger-cobalt hover:underline">Manage clients</a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 text-left">Client Name</th>
                        <th class="px-5 py-3 text-left">Type</th>
                        <th class="px-5 py-3 text-left">Company / UTR</th>
                        <th class="px-5 py-3 text-left">Manager</th>
                        <th class="px-5 py-3 text-left">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentClients as $client)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 font-medium">
                                <a href="{{ route('clients.show', $client) }}" class="text-ledger-cobalt hover:underline">{{ $client->company_name }}</a>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $client->clientType?->name }}</td>
                            <td class="px-5 py-3.5 font-mono text-xs text-slate-600 tabular-nums">
                                {{ $client->company_number ?: ($client->utr_number ?: '—') }}
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $client->accountManager?->name ?? 'Unassigned' }}</td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $client->onboarding_status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-sky-100 text-sky-800' }}">
                                    {{ ucfirst(str_replace('_', ' ', $client->onboarding_status)) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-6 text-center text-slate-500">No clients added yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
