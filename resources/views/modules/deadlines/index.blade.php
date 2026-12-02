@extends('layouts.app')

@section('title', 'Statutory Deadlines')
@section('page_title', 'Module 10: UK Statutory Deadline Diary')

@section('content')
<div class="space-y-6" x-data="{ showCreate: false }">
    {{-- Traffic-Light Summary Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('deadlines.index', ['filter' => 'all']) }}" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm hover:border-emerald-400 transition">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold uppercase text-slate-500">Safe (&gt;14d)</p>
                <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
            </div>
            <p class="mt-1 text-2xl font-semibold text-emerald-700 font-mono tabular-nums">{{ $counts['upcoming'] }}</p>
        </a>

        <a href="{{ route('deadlines.index', ['filter' => 'due_soon']) }}" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm hover:border-amber-400 transition">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold uppercase text-slate-500">Coming Soon (&le;14d)</p>
                <span class="w-3 h-3 rounded-full bg-amber-500"></span>
            </div>
            <p class="mt-1 text-2xl font-semibold text-amber-700 font-mono tabular-nums">{{ $counts['due_soon'] }}</p>
        </a>

        <a href="{{ route('deadlines.index', ['filter' => 'overdue']) }}" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm hover:border-red-400 transition">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold uppercase text-slate-500">Overdue</p>
                <span class="w-3 h-3 rounded-full bg-red-600"></span>
            </div>
            <p class="mt-1 text-2xl font-semibold text-red-700 font-mono tabular-nums">{{ $counts['overdue'] }}</p>
        </a>

        <a href="{{ route('deadlines.index', ['filter' => 'filed']) }}" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm hover:border-ledger-teal transition">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold uppercase text-slate-500">Filed</p>
                <span class="w-3 h-3 rounded-full bg-ledger-teal"></span>
            </div>
            <p class="mt-1 text-2xl font-semibold text-ledger-navy font-mono tabular-nums">{{ $counts['filed'] }}</p>
        </a>
    </div>

    {{-- Filter & Actions --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="inline-flex rounded-xl bg-white border border-slate-200 p-1 shadow-sm gap-1">
            @foreach(['all' => 'All', 'next_30' => 'Next 30 Days', 'due_soon' => 'Due Soon', 'overdue' => 'Overdue', 'filed' => 'Filed'] as $key => $label)
                <a href="{{ route('deadlines.index', ['filter' => $key]) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-medium transition {{ $filter === $key ? 'bg-ledger-navy text-white' : 'text-slate-600 hover:text-ledger-navy' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <div class="flex items-center gap-2">
            <form method="POST" action="{{ route('deadlines.generate-all') }}">
                @csrf
                <button type="submit" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-ledger-navy">
                    Auto-Generate Client Deadlines
                </button>
            </form>
            <button @click="showCreate = true" class="px-4 py-2 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-medium shadow-sm">
                + Add Deadline
            </button>
        </div>
    </div>

    {{-- Deadlines Table --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 text-left">Traffic Light</th>
                        <th class="px-5 py-3 text-left">Client</th>
                        <th class="px-5 py-3 text-left">Filing Type</th>
                        <th class="px-5 py-3 text-left">Due Date</th>
                        <th class="px-5 py-3 text-left">Reference</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($deadlines as $deadline)
                        @php
                            $pill = match($deadline->status) {
                                'overdue' => 'bg-red-100 text-red-800',
                                'due_soon' => 'bg-amber-100 text-amber-800',
                                'filed' => 'bg-teal-100 text-teal-800',
                                default => 'bg-emerald-100 text-emerald-800',
                            };
                            $dot = match($deadline->status) {
                                'overdue' => 'bg-red-600',
                                'due_soon' => 'bg-amber-500',
                                'filed' => 'bg-teal-600',
                                default => 'bg-emerald-500',
                            };
                        @endphp
                        <tr>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $pill }}">
                                    <span class="w-2 h-2 rounded-full {{ $dot }}"></span>
                                    {{ ucfirst(str_replace('_', ' ', $deadline->status)) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <a href="{{ route('clients.show', $deadline->client_id) }}" class="font-medium text-ledger-cobalt hover:underline">
                                    {{ $deadline->client?->company_name }}
                                </a>
                            </td>
                            <td class="px-5 py-3.5 font-medium text-ledger-navy">
                                {{ $labels[$deadline->deadline_type] ?? ucfirst($deadline->deadline_type) }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs tabular-nums text-slate-700">
                                {{ $deadline->due_date->format('d M Y') }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs text-slate-600">
                                {{ $deadline->filing_reference ?: '—' }}
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                @if($deadline->status !== 'filed')
                                    <form method="POST" action="{{ route('deadlines.file', $deadline) }}" class="inline-flex items-center gap-1.5">
                                        @csrf
                                        <input type="text" name="filing_reference" required placeholder="HMRC / CH Ref"
                                               class="rounded border border-slate-300 px-2 py-1 text-xs w-32 font-mono">
                                        <button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                                            Mark Filed
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-400">Filed {{ $deadline->filed_at?->format('d M Y') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-500">No deadlines in this filter. Click "Auto-Generate Client Deadlines" to populate from client types.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Add Deadline Modal --}}
    <div x-show="showCreate" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="showCreate = false" class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-ledger-navy">Add Statutory Deadline</h3>
                <button @click="showCreate = false" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>
            <form method="POST" action="{{ route('deadlines.store') }}" class="space-y-4">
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
                    <label class="block text-xs font-medium text-slate-700 mb-1">Deadline Type *</label>
                    <select name="deadline_type" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($labels as $slug => $label)
                            <option value="{{ $slug }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Due Date *</label>
                    <input type="date" name="due_date" required value="{{ now()->addDays(10)->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="showCreate = false" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-ledger-cobalt text-white text-sm font-medium">Save Deadline</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
