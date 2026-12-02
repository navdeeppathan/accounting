@extends('layouts.app')

@section('title', 'Bulk Import Review')
@section('page_title', 'Module 6: Pre-Import Validation Review')

@section('content')
<div class="space-y-6">
    {{-- Summary Bar --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-semibold text-ledger-navy">{{ $batch->filename }}</h2>
            <p class="text-xs text-slate-500 tabular-nums">
                Total: {{ $batch->total_rows }} &middot;
                <span class="text-emerald-700 font-semibold">{{ $batch->valid_rows }} valid</span> &middot;
                <span class="text-red-700 font-semibold">{{ $batch->error_rows }} error(s)</span>
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('bulk-onboarding.index') }}" class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-medium text-slate-700">
                Back to Uploads
            </a>
            @if($batch->valid_rows > 0 && $batch->status !== 'completed')
                <form method="POST" action="{{ route('bulk-onboarding.commit', $batch) }}">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition shadow-sm">
                        Import {{ $batch->valid_rows }} Valid Client{{ $batch->valid_rows === 1 ? '' : 's' }}
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Rows Table --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Row</th>
                        <th class="px-4 py-3 text-left">Company Name</th>
                        <th class="px-4 py-3 text-left">Type Slug</th>
                        <th class="px-4 py-3 text-left">Email</th>
                        <th class="px-4 py-3 text-left">Validation / Status</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($batch->rows as $row)
                        @php
                            $data = $row->raw_data ?? [];
                            $badge = match($row->status) {
                                'imported' => 'bg-emerald-100 text-emerald-800',
                                'valid' => 'bg-sky-100 text-sky-800',
                                'error' => 'bg-red-100 text-red-800',
                                default => 'bg-slate-100 text-slate-700',
                            };
                        @endphp
                        <tr class="{{ $row->status === 'error' ? 'bg-red-50/40' : '' }}">
                            <td class="px-4 py-3 font-mono text-slate-500">#{{ $row->row_number }}</td>
                            @if($row->status === 'error')
                                <td colspan="5" class="px-4 py-3">
                                    <form method="POST" action="{{ route('bulk-onboarding.fix-row', [$batch, $row]) }}" class="grid grid-cols-1 md:grid-cols-6 gap-2 items-center">
                                        @csrf
                                        @method('PUT')
                                        <input type="text" name="company_name" value="{{ $data['company_name'] ?? '' }}" placeholder="Company Name" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                        <select name="client_type_slug" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                            @foreach($clientTypes as $ct)
                                                <option value="{{ $ct->slug }}" @selected(($data['client_type_slug'] ?? '') === $ct->slug)>{{ $ct->slug }}</option>
                                            @endforeach
                                        </select>
                                        <input type="email" name="email" value="{{ $data['email'] ?? '' }}" placeholder="Email" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                        <div class="md:col-span-2 text-red-700 font-medium">
                                            {{ implode(' ', $row->validation_errors ?? []) }}
                                        </div>
                                        <button type="submit" class="px-3 py-1.5 rounded bg-ledger-cobalt text-white font-semibold text-xs hover:bg-ledger-cobalt-hover">
                                            Fix &amp; Re-check
                                        </button>
                                    </form>
                                </td>
                            @else
                                <td class="px-4 py-3 font-medium text-ledger-navy">{{ $data['company_name'] ?? '—' }}</td>
                                <td class="px-4 py-3 font-mono text-slate-600">{{ $data['client_type_slug'] ?? '—' }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $data['email'] ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-full font-semibold {{ $badge }}">{{ ucfirst($row->status) }}</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @if($row->created_client_id)
                                        <a href="{{ route('clients.show', $row->created_client_id) }}" class="text-ledger-cobalt font-medium hover:underline">
                                            Open Client
                                        </a>
                                    @else
                                        <span class="text-slate-400">Ready</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
