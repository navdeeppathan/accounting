@extends('layouts.app')

@section('title', 'Performance Dashboards')
@section('page_title', 'Module 18: Performance & Bottleneck Analytics')

@section('content')
<div class="space-y-6" x-data="{ showCustomize: false }">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <p class="text-sm text-slate-600">
            Track team capacity, workflow bottlenecks, and month-over-month practice momentum.
        </p>
        <button @click="showCustomize = !showCustomize"
                class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-ledger-navy">
            Customize Dashboard Widgets
        </button>
    </div>

    {{-- Customize Layout Drawer --}}
    <div x-show="showCustomize" style="display: none;" class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <form method="POST" action="{{ route('performance.layout') }}" class="flex flex-wrap items-center justify-between gap-4">
            @csrf
            <div class="flex flex-wrap items-center gap-4 text-sm">
                @foreach($availableWidgets as $key => $label)
                    <label class="inline-flex items-center gap-2 text-slate-700">
                        <input type="checkbox" name="widgets[]" value="{{ $key }}" @checked(in_array($key, $activeWidgets, true))
                               class="rounded border-slate-300 text-ledger-cobalt">
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            <button type="submit" class="px-4 py-2 rounded-lg bg-ledger-cobalt text-white text-xs font-semibold hover:bg-ledger-cobalt-hover">
                Save Layout
            </button>
        </form>
    </div>

    {{-- WIDGET 1: Month-over-Month Comparison --}}
    @if(in_array('mom_comparison', $activeWidgets, true))
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase text-slate-500">Fees Billed (This Month vs Last)</p>
                <div class="mt-2 flex items-baseline justify-between">
                    <span class="text-2xl font-semibold text-ledger-navy font-mono tabular-nums">&pound;{{ number_format($mom['billed_this_month'], 2) }}</span>
                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $mom['billed_delta_pct'] >= 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                        {{ $mom['billed_delta_pct'] >= 0 ? '+' : '' }}{{ $mom['billed_delta_pct'] }}%
                    </span>
                </div>
                <p class="mt-1 text-xs text-slate-500 font-mono">Last month: &pound;{{ number_format($mom['billed_last_month'], 2) }}</p>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase text-slate-500">Logged Hours (This Month vs Last)</p>
                <p class="mt-2 text-2xl font-semibold text-ledger-navy font-mono tabular-nums">{{ number_format($mom['hours_this_month'], 1) }} hrs</p>
                <p class="mt-1 text-xs text-slate-500 font-mono">Last month: {{ number_format($mom['hours_last_month'], 1) }} hrs</p>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase text-slate-500">Completed Tasks (This Month vs Last)</p>
                <p class="mt-2 text-2xl font-semibold text-ledger-teal font-mono tabular-nums">{{ $mom['completed_this_month'] }}</p>
                <p class="mt-1 text-xs text-slate-500 font-mono">Last month: {{ $mom['completed_last_month'] }}</p>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- WIDGET 2: Team Capacity & Overload --}}
        @if(in_array('team_capacity', $activeWidgets, true))
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200">
                    <h2 class="font-semibold text-ledger-navy">Team Capacity &amp; Workload</h2>
                    <p class="text-xs text-slate-500">Spot overloaded staff and spare capacity</p>
                </div>
                <div class="p-5 space-y-4">
                    @foreach($snapshot['staff_workload'] as $person)
                        @php
                            $pct = min(100, $person['load_score'] * 6);
                            $barColor = $person['load_score'] >= 12 ? 'bg-red-500' : ($person['load_score'] >= 6 ? 'bg-amber-500' : 'bg-ledger-teal');
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-semibold text-ledger-navy">{{ $person['name'] }}</span>
                                <span class="font-mono text-slate-600 tabular-nums">
                                    {{ $person['open_tasks'] }} tasks &middot; {{ $person['active_jobs'] }} jobs &middot; {{ $person['hours_this_month'] }}h
                                </span>
                            </div>
                            <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full {{ $barColor }} rounded-full" style="width: {{ max(4, $pct) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- WIDGET 3: Workflow Stage Bottlenecks --}}
        @if(in_array('bottlenecks', $activeWidgets, true))
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                    <div>
                        <h2 class="font-semibold text-ledger-navy">Workflow Stage Bottlenecks</h2>
                        <p class="text-xs text-slate-500">Average days items wait in each stage</p>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                        Slowest: {{ $snapshot['bottleneck_stage'] === 'none' ? 'None' : ucfirst(str_replace('_', ' ', $snapshot['bottleneck_stage'])) }}
                    </span>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach($snapshot['stage_stats'] as $stage => $stat)
                        <div class="px-5 py-3.5 flex items-center justify-between text-sm">
                            <span class="font-medium text-ledger-navy">{{ ucfirst(str_replace('_', ' ', $stage)) }}</span>
                            <div class="flex items-center gap-4 font-mono text-xs tabular-nums">
                                <span class="text-slate-600">{{ $stat['count'] }} item(s)</span>
                                <span class="px-2 py-0.5 rounded {{ $stat['avg_age_days'] >= 7 ? 'bg-red-100 text-red-800 font-semibold' : 'bg-slate-100 text-slate-700' }}">
                                    avg {{ $stat['avg_age_days'] }}d
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
