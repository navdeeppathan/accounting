@extends('layouts.app')

@section('title', 'Employee Engagement Report')
@section('page_title', 'Module 21: Employee Engagement Pulse (Anonymous)')

@section('content')
@php
    $canManage = auth()->user()->canApproveLevel(\App\Models\Role::LEVEL_MANAGER);
@endphp

<div class="space-y-6" x-data="{ showCreate: false }">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <p class="text-sm text-slate-600">
            Monthly anonymous team check-ins so leadership can spot burnout early during busy tax seasons. Individual answers are never linked to staff identities.
        </p>
        @if($canManage)
            <button @click="showCreate = true" class="shrink-0 px-4 py-2 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-medium shadow-sm">
                + Launch Monthly Survey
            </button>
        @endif
    </div>

    <div class="space-y-4">
        @forelse($surveys as $item)
            @php
                $survey = $item['survey'];
            @endphp
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-base font-semibold text-ledger-navy">{{ $survey->title }}</h2>
                            <span class="px-2 py-0.5 rounded-full text-xs font-mono bg-slate-100 text-slate-700">{{ $survey->period_month }}</span>
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $survey->status === 'open' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                                {{ ucfirst($survey->status) }}
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500 tabular-nums">
                            Responses: {{ $survey->responses_count }} / {{ $totalStaff }} staff ({{ $item['participation_pct'] }}%)
                            @if($item['avg_score'] !== null)
                                &middot; Avg Happiness: <strong class="text-ledger-navy font-mono">{{ $item['avg_score'] }}/5</strong>
                                &middot; Avg Workload Balance: <strong class="text-ledger-navy font-mono">{{ $item['avg_workload'] ?? '—' }}/5</strong>
                            @endif
                        </p>
                    </div>

                    @if($canManage && $survey->status === 'open')
                        <form method="POST" action="{{ route('engagement.close', $survey) }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                Close Survey
                            </button>
                        </form>
                    @endif
                </div>

                @if($survey->status === 'open' && !$item['already_submitted'])
                    <form method="POST" action="{{ route('engagement.respond', $survey) }}" class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                        @csrf
                        <p class="text-xs font-semibold text-ledger-navy">Submit Your Anonymous Pulse Check</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">How was your week overall? (1–5) *</label>
                                <select name="overall_score" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                    <option value="5">5 — Great</option>
                                    <option value="4">4 — Good</option>
                                    <option value="3">3 — Okay</option>
                                    <option value="2">2 — Stressed</option>
                                    <option value="1">1 — Overwhelmed</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">Workload Manageability (1–5) *</label>
                                <select name="workload_balance" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                    <option value="5">5 — Very manageable</option>
                                    <option value="4">4 — Manageable</option>
                                    <option value="3">3 — Busy</option>
                                    <option value="2">2 — Too heavy</option>
                                    <option value="1">1 — Unsustainable</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Anonymous Feedback (optional)</label>
                            <input type="text" name="comment" placeholder="Any blockers or support needed?" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        </div>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-ledger-cobalt text-white text-xs font-semibold hover:bg-ledger-cobalt-hover">
                            Submit Anonymously
                        </button>
                    </form>
                @elseif($item['already_submitted'])
                    <p class="text-xs text-emerald-700 font-medium">You have submitted your anonymous response for this period.</p>
                @endif

                @if($canManage && !empty($item['anonymous_comments']))
                    <div class="pt-3 border-t border-slate-100">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2">Aggregated Anonymous Comments</p>
                        <ul class="space-y-1.5 text-xs text-slate-700">
                            @foreach($item['anonymous_comments'] as $comment)
                                <li class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">"{{ $comment }}"</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                No engagement surveys created yet.
            </div>
        @endforelse
    </div>

    @if($canManage)
    <div x-show="showCreate" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="showCreate = false" class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-ledger-navy">Launch Monthly Engagement Survey</h3>
                <button @click="showCreate = false" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>
            <form method="POST" action="{{ route('engagement.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Survey Title *</label>
                    <input type="text" name="title" required value="{{ now()->format('F Y') }} Team Pulse" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Period Month (YYYY-MM) *</label>
                    <input type="text" name="period_month" required value="{{ now()->format('Y-m') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="showCreate = false" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-ledger-cobalt text-white text-sm font-medium">Launch Survey</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
@endsection
