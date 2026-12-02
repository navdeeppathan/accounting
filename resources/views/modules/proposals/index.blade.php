@extends('layouts.app')

@section('title', 'Proposals & Engagement Letters')
@section('page_title', 'Module 15: Proposals & Engagement Letters')

@section('content')
<div class="space-y-6" x-data="{ showProposal: false, showTemplate: false }">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <p class="text-sm text-slate-600">
            Generate proposals from templates and send for e-signature. Once signed, onboarding and billing start automatically.
        </p>
        <div class="flex items-center gap-2 shrink-0">
            <button @click="showTemplate = true" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-ledger-navy">
                + New Template
            </button>
            <button @click="showProposal = true" class="px-4 py-2 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-medium shadow-sm">
                + New Proposal
            </button>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 text-left">Ref &amp; Title</th>
                        <th class="px-5 py-3 text-left">Client</th>
                        <th class="px-5 py-3 text-right">Fee</th>
                        <th class="px-5 py-3 text-left">Status</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($proposals as $prop)
                        @php
                            $badge = match($prop->status) {
                                'signed' => 'bg-emerald-100 text-emerald-800',
                                'sent', 'viewed' => 'bg-sky-100 text-sky-800',
                                'declined' => 'bg-red-100 text-red-800',
                                default => 'bg-slate-100 text-slate-700',
                            };
                        @endphp
                        <tr>
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-ledger-navy">{{ $prop->title }}</p>
                                <p class="text-xs font-mono text-slate-500">{{ $prop->reference_no }} &middot; {{ ucfirst($prop->billing_frequency) }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-slate-700">{{ $prop->client?->company_name }}</td>
                            <td class="px-5 py-3.5 text-right font-mono tabular-nums font-semibold text-ledger-navy">
                                &pound;{{ number_format((float) $prop->total_fee, 2) }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $badge }}">{{ ucfirst($prop->status) }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                @if($prop->status === 'draft')
                                    <form method="POST" action="{{ route('proposals.send', $prop) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-ledger-cobalt text-white text-xs font-semibold hover:bg-ledger-cobalt-hover">
                                            Send for E-Sign
                                        </button>
                                    </form>
                                @elseif($prop->signatureRequest)
                                    <a href="{{ route('signatures.room', $prop->signatureRequest->token) }}" target="_blank" class="text-xs font-medium text-ledger-cobalt hover:underline">
                                        Open Signing Link
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500">No proposals created yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- New Proposal Modal --}}
    <div x-show="showProposal" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="showProposal = false" class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-ledger-navy">Create Proposal / Engagement Letter</h3>
                <button @click="showProposal = false" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>
            <form method="POST" action="{{ route('proposals.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Client *</label>
                        <select name="client_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach($clients as $client)
                                <option value="{{ $client->id }}">{{ $client->company_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Template *</label>
                        <select name="template_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach($templates as $tpl)
                                <option value="{{ $tpl->id }}">{{ $tpl->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Proposal Title *</label>
                        <input type="text" name="title" required value="Annual Accounting & VAT Engagement" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Billing Frequency *</label>
                        <select name="billing_frequency" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="monthly">Monthly</option>
                            <option value="quarterly">Quarterly</option>
                            <option value="annual">Annual</option>
                            <option value="one_off">One-off</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Total Fee (&pound; ex VAT) *</label>
                        <input type="number" step="0.01" min="0" name="total_fee" required value="1200.00" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Included Services (one per line) *</label>
                    <textarea name="services" rows="3" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">Annual Statutory Accounts &amp; CT600
Quarterly MTD VAT Returns
Confirmation Statement Filing</textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="showProposal = false" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-ledger-cobalt text-white text-sm font-medium">Generate Proposal</button>
                </div>
            </form>
        </div>
    </div>

    {{-- New Template Modal --}}
    <div x-show="showTemplate" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="showTemplate = false" class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-ledger-navy">New Proposal / Letter Template</h3>
                <button @click="showTemplate = false" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>
            <form method="POST" action="{{ route('proposals.templates.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Template Name *</label>
                        <input type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Type *</label>
                        <select name="type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="engagement_letter">Engagement Letter</option>
                            <option value="proposal">Proposal</option>
                            <option value="client_letter">Client Letter</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Template HTML (supports @{{company_name}}, @{{total_fee}}, @{{services_list}}, @{{date}}) *</label>
                    <textarea name="body_html" rows="5" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono"><h2>Engagement Letter for @{{company_name}}</h2><p>Date: @{{date}}</p><p>Scope of Services:</p>@{{services_list}}<p>Agreed Fee: <strong>@{{total_fee}}</strong> (@{{billing_frequency}})</p></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="showTemplate = false" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-ledger-cobalt text-white text-sm font-medium">Save Template</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
