@extends('layouts.app')

@section('title', 'Accounting Integrations')
@section('page_title', 'Module 17: Xero, QuickBooks & FreeAgent Two-Way Sync')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        @foreach($integrations as $integration)
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between space-y-4">
                <div>
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-ledger-navy">{{ ucfirst($integration->provider) }}</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $integration->is_connected ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                            {{ $integration->is_connected ? 'Connected' : 'Not Connected' }}
                        </span>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        @if($integration->is_connected)
                            Organisation: <strong class="text-slate-700">{{ $integration->tenant_name }}</strong><br>
                            Last sync: {{ $integration->last_synced_at?->diffForHumans() ?? 'Never' }}
                        @else
                            Connect to sync client details, invoices, and payment statuses automatically in both directions.
                        @endif
                    </p>
                </div>

                <div class="flex items-center gap-2 pt-3 border-t border-slate-100">
                    <form method="POST" action="{{ route('integrations.toggle', $integration->provider) }}">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-lg text-xs font-semibold {{ $integration->is_connected ? 'border border-slate-300 text-slate-700 hover:bg-slate-50' : 'bg-ledger-cobalt text-white hover:bg-ledger-cobalt-hover' }}">
                            {{ $integration->is_connected ? 'Disconnect' : 'Connect ' . ucfirst($integration->provider) }}
                        </button>
                    </form>

                    @if($integration->is_connected)
                        <form method="POST" action="{{ route('integrations.sync', $integration->provider) }}">
                            @csrf
                            <button type="submit" class="px-3.5 py-2 rounded-lg bg-ledger-teal hover:bg-teal-700 text-white text-xs font-semibold">
                                Sync Now
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="font-semibold text-ledger-navy">Two-Way Sync &amp; Error Resolution Log</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 text-left">Provider</th>
                        <th class="px-5 py-3 text-left">Direction</th>
                        <th class="px-5 py-3 text-left">Client / Invoice</th>
                        <th class="px-5 py-3 text-left">Status</th>
                        <th class="px-5 py-3 text-left">Details / Fix Required</th>
                        <th class="px-5 py-3 text-right">Time</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($syncLogs as $log)
                        <tr class="{{ $log->status === 'failed' ? 'bg-red-50/40' : '' }}">
                            <td class="px-5 py-3 font-semibold uppercase text-ledger-navy">{{ $log->integration?->provider }}</td>
                            <td class="px-5 py-3 font-mono">{{ strtoupper($log->direction) }} ({{ $log->entity_type }})</td>
                            <td class="px-5 py-3">
                                {{ $log->client?->company_name }}
                                @if($log->invoice)
                                    &middot; <span class="font-mono">{{ $log->invoice->invoice_number }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                <span class="px-2 py-0.5 rounded-full font-semibold {{ $log->status === 'success' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                    {{ ucfirst($log->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-slate-700">
                                {{ $log->error_message ?: json_encode($log->payload) }}
                            </td>
                            <td class="px-5 py-3 text-right font-mono text-slate-400">{{ $log->created_at?->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">No sync events recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
