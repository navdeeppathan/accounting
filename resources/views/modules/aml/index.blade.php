@extends('layouts.app')

@section('title', 'AML / KYC Compliance')
@section('page_title', 'Module 7: AML / KYC Compliance Register')

@section('content')
<div class="space-y-6" x-data="{ showModal: false }">
    {{-- KPI Strip --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase text-slate-500">Verified Checks</p>
            <p class="mt-1 text-2xl font-semibold text-emerald-700 font-mono tabular-nums">{{ $metrics['verified'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase text-slate-500">Pending Review</p>
            <p class="mt-1 text-2xl font-semibold text-amber-700 font-mono tabular-nums">{{ $metrics['pending'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase text-slate-500">High-Risk Subjects</p>
            <p class="mt-1 text-2xl font-semibold text-red-700 font-mono tabular-nums">{{ $metrics['high_risk'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase text-slate-500">Re-Check Due (30d)</p>
            <p class="mt-1 text-2xl font-semibold text-ledger-navy font-mono tabular-nums">{{ $metrics['due_recheck'] }}</p>
        </div>
    </div>

    {{-- Filters & New Check Button --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <form method="GET" action="{{ route('aml.index') }}" class="flex flex-wrap items-center gap-2">
            <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">All Statuses</option>
                @foreach(['pending_docs', 'in_review', 'verified', 'failed', 'expired'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                @endforeach
            </select>
            <select name="risk" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">All Risk Levels</option>
                <option value="low" @selected(request('risk') === 'low')>Low</option>
                <option value="medium" @selected(request('risk') === 'medium')>Medium</option>
                <option value="high" @selected(request('risk') === 'high')>High</option>
            </select>
            <button type="submit" class="px-3.5 py-2 rounded-lg bg-slate-800 text-white text-sm font-medium">Filter</button>
        </form>

        <button @click="showModal = true" class="px-4 py-2 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-medium shadow-sm">
            + Start AML / KYC Check
        </button>
    </div>

    {{-- Compliance Table --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 text-left">Client &amp; Subject</th>
                        <th class="px-5 py-3 text-left">Risk</th>
                        <th class="px-5 py-3 text-left">Status</th>
                        <th class="px-5 py-3 text-left">Next Review</th>
                        <th class="px-5 py-3 text-left">Audit Logs</th>
                        <th class="px-5 py-3 text-right">Decision</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($checks as $check)
                        <tr>
                            <td class="px-5 py-3.5">
                                <a href="{{ route('clients.show', ['client' => $check->client_id, 'tab' => 'aml']) }}" class="font-medium text-ledger-cobalt hover:underline">
                                    {{ $check->client?->company_name }}
                                </a>
                                <p class="text-xs text-slate-500">{{ $check->subject_name }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $check->risk_level === 'high' ? 'bg-red-100 text-red-800' : ($check->risk_level === 'medium' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800') }}">
                                    {{ strtoupper($check->risk_level) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $check->verification_status === 'verified' ? 'bg-emerald-100 text-emerald-800' : ($check->verification_status === 'failed' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') }}">
                                    {{ ucfirst(str_replace('_', ' ', $check->verification_status)) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs text-slate-600">
                                {{ $check->next_review_at?->format('d M Y') ?? '—' }}
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-500">
                                {{ $check->auditLogs->count() }} immutable event(s)
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                @if($check->verification_status !== 'verified')
                                    <form method="POST" action="{{ route('aml.verify', $check) }}" class="inline-flex gap-1.5">
                                        @csrf
                                        <button type="submit" name="decision" value="verified" class="px-2.5 py-1 rounded bg-emerald-600 text-white text-xs font-semibold">Verify</button>
                                        <button type="submit" name="decision" value="failed" class="px-2.5 py-1 rounded bg-red-600 text-white text-xs font-semibold">Fail</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('aml.recheck', $check) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded border border-slate-300 text-xs text-slate-700 hover:bg-slate-50">Re-check</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-500">No AML / KYC checks recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Start AML Modal --}}
    <div x-show="showModal" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="showModal = false" class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-ledger-navy">Start AML / KYC Check</h3>
                <button @click="showModal = false" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>
            <form method="POST" action="{{ route('aml.store') }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Client *</label>
                        <select name="client_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach($clients as $client)
                                <option value="{{ $client->id }}">{{ $client->company_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Director / Owner Name *</label>
                        <input type="text" name="subject_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Initial Risk *</label>
                        <select name="risk_level" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">PEP Status *</label>
                        <select name="pep_status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="no">No</option>
                            <option value="yes">Yes (Auto-High)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Cash Intensive? *</label>
                        <select name="cash_intensive" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="no">No</option>
                            <option value="yes">Yes</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Source of Funds *</label>
                        <input type="text" name="source_of_funds" required value="UK Trading Revenue" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Photo ID</label>
                        <input type="file" name="id_document" class="w-full text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Proof of Address</label>
                        <input type="file" name="poa_document" class="w-full text-xs">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showModal = false" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-ledger-cobalt text-white text-sm font-medium">Create Check</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
