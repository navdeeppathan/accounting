@extends('layouts.app')

@section('title', 'Time & Billing')
@section('page_title', 'Module 16: Time Tracking, TnM Billing & Profitability')

@section('content')
<div class="space-y-6" x-data="{
    running: false,
    seconds: 0,
    timerId: null,
    toggleTimer() {
        if (this.running) {
            clearInterval(this.timerId);
            this.running = false;
            const hrs = Math.max(0.05, Math.round((this.seconds / 3600) * 100) / 100);
            this.$refs.hoursInput.value = hrs.toFixed(2);
        } else {
            this.running = true;
            this.timerId = setInterval(() => this.seconds++, 1000);
        }
    },
    formatTime() {
        const h = String(Math.floor(this.seconds / 3600)).padStart(2, '0');
        const m = String(Math.floor((this.seconds % 3600) / 60)).padStart(2, '0');
        const s = String(this.seconds % 60).padStart(2, '0');
        return `${h}:${m}:${s}`;
    }
}">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Log Time + Live Timer --}}
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-ledger-navy">Log Staff Time</h2>
                <div class="flex items-center gap-2">
                    <span class="font-mono text-sm font-semibold text-ledger-navy tabular-nums" x-text="formatTime()"></span>
                    <button type="button" @click="toggleTimer()"
                            class="px-2.5 py-1 rounded-lg text-xs font-semibold text-white transition"
                            :class="running ? 'bg-red-600 hover:bg-red-700' : 'bg-ledger-teal hover:bg-teal-700'">
                        <span x-text="running ? 'Stop & Fill' : 'Start Timer'"></span>
                    </button>
                </div>
            </div>

            <form method="POST" action="{{ route('billing.time.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Client *</label>
                    <select name="client_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($clients as $client)
                            <option value="{{ $client->id }}">{{ $client->company_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Staff Member</label>
                        <select name="user_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach($staff as $member)
                                <option value="{{ $member->id }}" @selected($member->id === auth()->id())>{{ $member->name }} (&pound;{{ number_format((float)$member->hourly_rate, 0) }}/h)</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Hours *</label>
                        <input type="number" step="0.05" min="0.05" name="hours" x-ref="hoursInput" value="1.00" required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3 items-center">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Work Date *</label>
                        <input type="date" name="work_date" value="{{ now()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs text-slate-700 pt-5">
                        <input type="checkbox" name="is_billable" value="1" checked class="rounded border-slate-300 text-ledger-cobalt">
                        <span>Billable (TnM)</span>
                    </label>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Work Description *</label>
                    <input type="text" name="description" required placeholder="e.g. Monthly bookkeeping & VAT reconciliation" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="w-full py-2 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-medium">
                    Save Time Entry
                </button>
            </form>
        </div>

        {{-- Unbilled Time -> Month-End Batch Invoice Builder --}}
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                    <div>
                        <h2 class="font-semibold text-ledger-navy">Unbilled Billable Time (Ready to Invoice)</h2>
                        <p class="text-xs text-slate-500">Gathers unbilled TnM hours and generates a VAT invoice in one click.</p>
                    </div>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($unbilledByClient as $row)
                        <div class="px-5 py-3.5 flex items-center justify-between gap-4">
                            <div>
                                <p class="font-semibold text-ledger-navy text-sm">{{ $row['client']?->company_name }}</p>
                                <p class="text-xs text-slate-500 tabular-nums">
                                    {{ $row['count'] }} entr{{ $row['count'] === 1 ? 'y' : 'ies' }} &middot;
                                    <span class="font-mono">{{ number_format($row['hours'], 2) }} hrs</span> &middot;
                                    Subtotal: <strong class="font-mono text-ledger-navy">&pound;{{ number_format($row['amount'], 2) }}</strong>
                                </p>
                            </div>
                            <form method="POST" action="{{ route('billing.invoices.generate') }}">
                                @csrf
                                <input type="hidden" name="client_id" value="{{ $row['client']?->id }}">
                                <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                                    Build Invoice
                                </button>
                            </form>
                        </div>
                    @empty
                        <div class="p-6 text-center text-sm text-slate-500">All billable time has been invoiced.</div>
                    @endforelse
                </div>
            </div>

            {{-- Staff Profitability --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200">
                    <h2 class="font-semibold text-ledger-navy">Staff Time &amp; Profitability</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 font-semibold uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-2.5 text-left">Staff Member</th>
                                <th class="px-5 py-2.5 text-right">Hours Logged</th>
                                <th class="px-5 py-2.5 text-right">Billable Value</th>
                                <th class="px-5 py-2.5 text-right">Invoiced</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($staffProfitability as $sp)
                                <tr>
                                    <td class="px-5 py-2.5 font-medium text-ledger-navy">{{ $sp['user']?->name }}</td>
                                    <td class="px-5 py-2.5 text-right font-mono tabular-nums">{{ number_format($sp['hours'], 2) }}</td>
                                    <td class="px-5 py-2.5 text-right font-mono tabular-nums">&pound;{{ number_format($sp['billable_value'], 2) }}</td>
                                    <td class="px-5 py-2.5 text-right font-mono tabular-nums text-emerald-700 font-semibold">&pound;{{ number_format($sp['billed_value'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-5 py-4 text-center text-slate-500">No time logged yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Invoices Table --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="font-semibold text-ledger-navy">Client Invoices &amp; Payments</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 text-left">Invoice #</th>
                        <th class="px-5 py-3 text-left">Client</th>
                        <th class="px-5 py-3 text-right">Total (inc VAT)</th>
                        <th class="px-5 py-3 text-right">Paid</th>
                        <th class="px-5 py-3 text-left">Status</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($invoices as $inv)
                        @php
                            $badge = match($inv->status) {
                                'paid' => 'bg-emerald-100 text-emerald-800',
                                'part_paid' => 'bg-amber-100 text-amber-800',
                                'overdue', 'pending_cancel_approval' => 'bg-red-100 text-red-800',
                                'cancelled' => 'bg-slate-200 text-slate-600',
                                default => 'bg-sky-100 text-sky-800',
                            };
                        @endphp
                        <tr>
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-ledger-navy">
                                {{ $inv->invoice_number }}
                                @if($inv->external_invoice_id)
                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-teal-100 text-teal-800 text-[10px]">{{ strtoupper($inv->external_provider) }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">{{ $inv->client?->company_name }}</td>
                            <td class="px-5 py-3.5 text-right font-mono tabular-nums">&pound;{{ number_format((float) $inv->total_amount, 2) }}</td>
                            <td class="px-5 py-3.5 text-right font-mono tabular-nums text-emerald-700">&pound;{{ number_format((float) $inv->amount_paid, 2) }}</td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $badge }}">
                                    {{ str_replace('_', ' ', ucfirst($inv->status)) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-2">
                                @if(!in_array($inv->status, ['paid', 'cancelled', 'pending_cancel_approval'], true))
                                    <form method="POST" action="{{ route('billing.invoices.pay', $inv) }}" class="inline-flex items-center gap-1">
                                        @csrf
                                        <input type="hidden" name="payment_date" value="{{ now()->toDateString() }}">
                                        <input type="hidden" name="method" value="bank_transfer">
                                        <input type="number" step="0.01" min="0.01" name="amount" value="{{ $inv->balanceDue() }}" class="w-20 rounded border border-slate-300 px-2 py-1 text-xs font-mono">
                                        <button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 text-white text-xs font-semibold">Pay</button>
                                    </form>
                                    <form method="POST" action="{{ route('billing.invoices.cancel', $inv) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded border border-red-300 text-red-700 text-xs font-medium hover:bg-red-50">
                                            Cancel
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">No invoices generated yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
