@extends('layouts.app')

@section('title', 'Bulk Onboarding')
@section('page_title', 'Module 6: Bulk Client Onboarding (CSV)')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Step 1 & 2: Download & Upload --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
            <div>
                <h2 class="text-base font-semibold text-ledger-navy">Import Clients from Spreadsheet / CSV</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Download the sample CSV, fill in your client rows, and upload. We check for missing emails, invalid client types, and duplicates before importing.
                </p>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('bulk-onboarding.template') }}"
                   class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-ledger-navy transition">
                    Download Sample CSV Template
                </a>
                <span class="text-xs text-slate-500">Valid <code class="font-mono">client_type_slug</code>: {{ $clientTypes->pluck('slug')->implode(', ') }}</span>
            </div>

            <form method="POST" action="{{ route('bulk-onboarding.upload') }}" enctype="multipart/form-data" class="pt-3 border-t border-slate-200 space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Upload CSV File *</label>
                    <input type="file" name="csv_file" accept=".csv,.txt" required
                           class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                </div>
                <button type="submit" class="px-4 py-2 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-medium transition">
                    Upload &amp; Validate Rows
                </button>
            </form>
        </div>

        {{-- Recent Batches --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h3 class="text-base font-semibold text-ledger-navy">Recent Import Batches</h3>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($batches as $batch)
                    <a href="{{ route('bulk-onboarding.show', $batch) }}" class="px-5 py-3.5 flex items-center justify-between hover:bg-slate-50/70 transition">
                        <div>
                            <p class="text-sm font-medium text-ledger-navy">{{ $batch->filename }}</p>
                            <p class="text-xs text-slate-500 tabular-nums">
                                {{ $batch->total_rows }} rows ({{ $batch->valid_rows }} valid, {{ $batch->error_rows }} errors)
                                &middot; {{ $batch->created_at->diffForHumans() }}
                            </p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $batch->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                            {{ ucfirst($batch->status) }}
                        </span>
                    </a>
                @empty
                    <div class="p-8 text-center text-sm text-slate-500">No CSV import batches uploaded yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
