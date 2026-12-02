@extends('layouts.app')

@section('title', 'Clients')
@section('page_title', 'Module 4: Clients Directory')

@section('content')
<div class="space-y-6" x-data="{ showCreate: false }">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <form method="GET" action="{{ route('clients.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search company, number, or UTR..."
                   class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm w-64 focus:border-ledger-cobalt outline-none">
            <select name="type" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm outline-none">
                <option value="">All Client Types</option>
                @foreach($clientTypes as $type)
                    <option value="{{ $type->id }}" @selected((string) request('type') === (string) $type->id)>{{ $type->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-3.5 py-2 rounded-lg bg-slate-800 text-white text-sm font-medium hover:bg-slate-700 transition">
                Filter
            </button>
        </form>

        <button @click="showCreate = true"
                class="px-4 py-2 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-medium transition shadow-sm">
            + Add Client
        </button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 text-left">Company / Client</th>
                        <th class="px-5 py-3 text-left">Type</th>
                        <th class="px-5 py-3 text-left">Company No.</th>
                        <th class="px-5 py-3 text-left">UTR</th>
                        <th class="px-5 py-3 text-left">Manager</th>
                        <th class="px-5 py-3 text-left">Stage</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($clients as $client)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('clients.show', $client) }}" class="font-medium text-ledger-cobalt hover:underline">
                                    {{ $client->company_name }}
                                </a>
                                @if(($client->unacknowledged_alerts_count ?? 0) > 0)
                                    <span class="ml-1.5 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-100 text-amber-800">CH Alert</span>
                                @endif
                                <p class="text-xs text-slate-500">{{ $client->email ?: 'No email' }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-slate-700">{{ $client->clientType?->name }}</td>
                            <td class="px-5 py-3.5 font-mono text-xs tabular-nums text-slate-600">{{ $client->company_number ?: '—' }}</td>
                            <td class="px-5 py-3.5 font-mono text-xs tabular-nums text-slate-600">{{ $client->utr_number ?: '—' }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $client->accountManager?->name ?? 'Unassigned' }}</td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $client->onboarding_status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-sky-100 text-sky-800' }}">
                                    {{ ucfirst(str_replace('_', ' ', $client->onboarding_status)) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-500">No clients found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div x-show="showCreate" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="showCreate = false" class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-ledger-navy">Add New Client</h3>
                <button @click="showCreate = false" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>
            <form method="POST" action="{{ route('clients.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Client / Company Name *</label>
                        <input type="text" name="company_name" required placeholder="e.g. Sunrise Bakery Ltd"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Client Type *</label>
                        <select name="client_type_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach($clientTypes as $type)
                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Onboarding Stage *</label>
                        <select name="onboarding_status" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="lead">Lead</option>
                            <option value="onboarding">Onboarding</option>
                            <option value="active">Active</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Companies House No.</label>
                        <input type="text" name="company_number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">UTR Number</label>
                        <input type="text" name="utr_number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Account Manager</label>
                        <select name="account_manager_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Unassigned</option>
                            @foreach($managers as $mgr)
                                <option value="{{ $mgr->id }}">{{ $mgr->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Primary Email</label>
                        <input type="email" name="email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showCreate = false" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-ledger-cobalt text-white text-sm font-medium hover:bg-ledger-cobalt-hover">Save Client</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
