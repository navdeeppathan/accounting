@extends('layouts.app')

@section('title', 'Commercial & Practice Management')
@section('page_title', 'Module 20: Commercial Health & AR Aging')

@section('content')
<div class="space-y-6">
    {{-- AR Aging Buckets --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase text-slate-500">Current (0–30d)</p>
            <p class="mt-1 text-2xl font-semibold text-ledger-navy font-mono tabular-nums">&pound;{{ number_format($aging['current'], 2) }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase text-slate-500">31–60 Days Late</p>
            <p class="mt-1 text-2xl font-semibold text-amber-700 font-mono tabular-nums">&pound;{{ number_format($aging['30_days'], 2) }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase text-slate-500">61–90 Days Late</p>
            <p class="mt-1 text-2xl font-semibold text-orange-700 font-mono tabular-nums">&pound;{{ number_format($aging['60_days'], 2) }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase text-slate-500">90+ Days Overdue</p>
            <p class="mt-1 text-2xl font-semibold text-red-700 font-mono tabular-nums">&pound;{{ number_format($aging['90_plus'], 2) }}</p>
        </div>
    </div>

    {{-- Unassigned Jobs --}}
    @if($unassignedJobs->isNotEmpty())
        <div class="bg-amber-50 rounded-xl border border-amber-200 p-5 space-y-3">
            <h2 class="font-semibold text-amber-950 text-sm">Jobs With No Owner ({{ $unassignedJobs->count() }})</h2>
            <div class="space-y-2">
                @foreach($unassignedJobs as $job)
                    <form method="POST" action="{{ route('schedule.reschedule', $job) }}" class="flex flex-wrap items-center justify-between gap-3 bg-white p-3 rounded-lg border border-amber-200 text-xs">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="{{ $job->status }}">
                        <div>
                            <strong class="text-ledger-navy">{{ $job->title }}</strong> — {{ $job->client?->company_name }}
                        </div>
                        <div class="flex items-center gap-2">
                            <select name="owner_id" required class="rounded border border-slate-300 px-2 py-1 text-xs">
                                <option value="">Choose Owner...</option>
                                @foreach($staff as $member)
                                    <option value="{{ $member->id }}">{{ $member->name }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="px-3 py-1 rounded bg-ledger-navy text-white font-semibold">Assign</button>
                        </div>
                    </form>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Client Workload vs. Billed Profitability --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="font-semibold text-ledger-navy">Client Workload, WIP &amp; Fee Realisation</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 text-left">Client</th>
                        <th class="px-5 py-3 text-right">Hours Spent</th>
                        <th class="px-5 py-3 text-right">Time Cost / Value</th>
                        <th class="px-5 py-3 text-right">Unbilled WIP</th>
                        <th class="px-5 py-3 text-right">Fees Billed</th>
                        <th class="px-5 py-3 text-right">Collected</th>
                        <th class="px-5 py-3 text-left">Margin Health</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($clientCommercials as $row)
                        <tr>
                            <td class="px-5 py-3.5">
                                <a href="{{ route('clients.show', ['client' => $row['client']->id, 'tab' => 'billing']) }}" class="font-medium text-ledger-cobalt hover:underline">
                                    {{ $row['client']->company_name }}
                                </a>
                            </td>
                            <td class="px-5 py-3.5 text-right font-mono tabular-nums">{{ number_format($row['hours_spent'], 2) }}</td>
                            <td class="px-5 py-3.5 text-right font-mono tabular-nums">&pound;{{ number_format($row['time_value'], 2) }}</td>
                            <td class="px-5 py-3.5 text-right font-mono tabular-nums text-amber-700">&pound;{{ number_format($row['wip_value'], 2) }}</td>
                            <td class="px-5 py-3.5 text-right font-mono tabular-nums">&pound;{{ number_format($row['fees_billed'], 2) }}</td>
                            <td class="px-5 py-3.5 text-right font-mono tabular-nums text-emerald-700">&pound;{{ number_format($row['collected'], 2) }}</td>
                            <td class="px-5 py-3.5">
                                @if($row['over_serviced'])
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-800">Under-billed (Review Fee)</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Healthy</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
