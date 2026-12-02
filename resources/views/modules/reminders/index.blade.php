@extends('layouts.app')

@section('title', 'Automated Reminders')
@section('page_title', 'Module 11: Automated Reminders & Escalation')

@section('content')
<div class="space-y-6" x-data="{ showCreate: false }">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <p class="text-sm text-slate-600">
            Polite automated nudges that stop automatically when a client uploads records or files are submitted, and escalate to managers if ignored.
        </p>
        <div class="flex items-center gap-2 shrink-0">
            <form method="POST" action="{{ route('reminders.dispatch') }}">
                @csrf
                <button type="submit" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-ledger-navy">
                    Run Reminder Check Now
                </button>
            </form>
            <button @click="showCreate = true" class="px-4 py-2 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-medium shadow-sm">
                + New Rule
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Rules --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="font-semibold text-ledger-navy text-base">Active Reminder Rules</h2>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($rules as $rule)
                    <div class="p-4 flex items-start justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <h3 class="font-semibold text-ledger-navy text-sm">{{ $rule->name }}</h3>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $rule->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $rule->is_active ? 'Active' : 'Paused' }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500">
                                Trigger: <strong>{{ str_replace('_', ' ', $rule->trigger_type) }}</strong> &middot;
                                Offsets: <span class="font-mono">{{ implode(', ', $rule->days_before_json ?? []) }}d before</span> &middot;
                                Escalate after {{ $rule->escalate_to_manager_after_days }}d
                            </p>
                            <p class="text-xs text-slate-600 italic">"{{ $rule->message_template }}"</p>
                        </div>
                        <form method="POST" action="{{ route('reminders.toggle', $rule) }}">
                            @csrf
                            <button type="submit" class="px-2.5 py-1 rounded border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                {{ $rule->is_active ? 'Pause' : 'Enable' }}
                            </button>
                        </form>
                    </div>
                @empty
                    <div class="p-8 text-center text-sm text-slate-500">No reminder rules configured yet.</div>
                @endforelse
            </div>
        </div>

        {{-- Dispatch & Auto-Stop Logs --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="font-semibold text-ledger-navy text-base">Reminder &amp; Escalation Log</h2>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($logs as $log)
                    @php
                        $badge = match($log->status) {
                            'escalated' => 'bg-red-100 text-red-800',
                            'stopped_resolved' => 'bg-teal-100 text-teal-800',
                            'sent' => 'bg-emerald-100 text-emerald-800',
                            default => 'bg-slate-100 text-slate-700',
                        };
                    @endphp
                    <div class="px-5 py-3 text-xs flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full font-semibold {{ $badge }}">{{ str_replace('_', ' ', ucfirst($log->status)) }}</span>
                                <span class="font-semibold text-ledger-navy truncate">{{ $log->client?->company_name }}</span>
                            </div>
                            <p class="mt-1 text-slate-700">{{ $log->subject }}</p>
                            <p class="text-[11px] text-slate-400">To: {{ $log->recipient_email }}</p>
                        </div>
                        <span class="font-mono text-[11px] text-slate-400 shrink-0">{{ $log->created_at?->diffForHumans() }}</span>
                    </div>
                @empty
                    <div class="p-8 text-center text-sm text-slate-500">No reminders sent yet.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Create Rule Modal --}}
    <div x-show="showCreate" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="showCreate = false" class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-ledger-navy">New Automated Reminder Rule</h3>
                <button @click="showCreate = false" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>
            <form method="POST" action="{{ route('reminders.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Rule Name *</label>
                    <input type="text" name="name" required placeholder="e.g. VAT & Tax Deadline Chase" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Trigger *</label>
                        <select name="trigger_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="deadline">Upcoming / Overdue Deadline</option>
                            <option value="missing_document">Missing Client Upload</option>
                            <option value="signature_pending">Pending E-Signature</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Days Before (comma-separated) *</label>
                        <input type="text" name="days_before" value="14, 7, 3" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Recipient *</label>
                        <select name="recipient_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="client">Client</option>
                            <option value="staff">Assigned Staff</option>
                            <option value="both">Both</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Escalate After (days overdue) *</label>
                        <input type="number" min="1" name="escalate_to_manager_after_days" value="14" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                </div>
                <input type="hidden" name="channel" value="both">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Message Template *</label>
                    <textarea name="message_template" rows="2" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">Reminder for @{{company_name}}: @{{deadline_type}} is due on @{{due_date}}.</textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="showCreate = false" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-ledger-cobalt text-white text-sm font-medium">Create Rule</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
