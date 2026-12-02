@extends('layouts.app')

@section('title', $client->company_name)
@section('page_title', 'Module 4: Client File Folder')

@section('content')
@php
    $latestAml = $client->amlChecks->first();
    $amlColor = match($latestAml?->verification_status) {
        'verified' => 'bg-emerald-100 text-emerald-800',
        'failed', 'expired' => 'bg-red-100 text-red-800',
        'in_review', 'pending_docs' => 'bg-amber-100 text-amber-800',
        default => 'bg-slate-100 text-slate-700',
    };
@endphp

<div class="space-y-6">
    {{-- Client Header Card --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h2 class="text-xl font-semibold text-ledger-navy">{{ $client->company_name }}</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                        {{ $client->clientType?->name }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $client->onboarding_status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-sky-100 text-sky-800' }}">
                        {{ ucfirst(str_replace('_', ' ', $client->onboarding_status)) }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $amlColor }}">
                        AML: {{ $latestAml ? ucfirst(str_replace('_', ' ', $latestAml->verification_status)) . ' (' . strtoupper($latestAml->risk_level) . ')' : 'Not Started' }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 font-mono tabular-nums">
                    Co. No: {{ $client->company_number ?: '—' }} &middot;
                    UTR: {{ $client->utr_number ?: '—' }} &middot;
                    Year-End: {{ $client->accounting_ref_date ?: '—' }} &middot;
                    Manager: <span class="font-sans text-slate-700">{{ $client->accountManager?->name ?? 'Unassigned' }}</span>
                </p>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                @if($client->company_number)
                    <form method="POST" action="{{ route('clients.ch.sync', $client) }}">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-medium text-ledger-navy transition">
                            Sync Companies House
                        </button>
                    </form>
                @endif
                <a href="{{ route('clients.index') }}" class="px-3.5 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-medium text-slate-700 transition">
                    All Clients
                </a>
            </div>
        </div>

        {{-- Unacknowledged Companies House Alerts --}}
        @if($client->companiesHouseAlerts->isNotEmpty())
            <div class="mt-4 space-y-2">
                @foreach($client->companiesHouseAlerts as $alert)
                    <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                        <div>
                            <span class="font-semibold text-amber-900">Companies House Change ({{ str_replace('_', ' ', $alert->change_type) }}):</span>
                            <span class="text-amber-800">Changed from <em>{{ $alert->old_value ?: '—' }}</em> to <strong>{{ $alert->new_value }}</strong></span>
                        </div>
                        <form method="POST" action="{{ route('clients.alerts.acknowledge', [$client, $alert]) }}">
                            @csrf
                            <button type="submit" class="px-2.5 py-1 rounded bg-amber-200 hover:bg-amber-300 text-amber-950 font-semibold">
                                Acknowledge
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- 5 Core Tabs + AML Tab --}}
        <div class="mt-5 border-t border-slate-200 pt-3 flex items-center gap-1 overflow-x-auto text-sm">
            @foreach([
                'details' => 'Details',
                'documents' => 'Documents (' . $client->documents->count() . ')',
                'tasks' => 'Tasks (' . $client->tasks->where('status', '!=', 'done')->count() . ')',
                'billing' => 'Billing',
                'notes' => 'Notes (' . $client->notes->count() . ')',
                'aml' => 'AML / KYC',
                'portal' => 'Client Portal',
            ] as $key => $label)
                <a href="{{ route('clients.show', ['client' => $client, 'tab' => $key]) }}"
                   class="px-3.5 py-2 rounded-lg font-medium whitespace-nowrap transition {{ $tab === $key ? 'bg-ledger-navy text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- TAB 1: DETAILS & CONTACTS --}}
    @if($tab === 'details')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                <h3 class="text-base font-semibold text-ledger-navy mb-4">Company &amp; Tax Details</h3>
                <form method="POST" action="{{ route('clients.update', $client) }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-slate-700 mb-1">Company / Client Name *</label>
                            <input type="text" name="company_name" value="{{ old('company_name', $client->company_name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Client Type *</label>
                            <select name="client_type_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                @foreach($clientTypes as $type)
                                    <option value="{{ $type->id }}" @selected($client->client_type_id === $type->id)>{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Onboarding Status *</label>
                            <select name="onboarding_status" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                @foreach(['lead', 'proposal_sent', 'onboarding', 'active', 'inactive'] as $st)
                                    <option value="{{ $st }}" @selected($client->onboarding_status === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Account Manager</label>
                            <select name="account_manager_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">Unassigned</option>
                                @foreach($staff as $member)
                                    <option value="{{ $member->id }}" @selected($client->account_manager_id === $member->id)>{{ $member->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Companies House No.</label>
                            <input type="text" name="company_number" value="{{ old('company_number', $client->company_number) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">UTR Number</label>
                            <input type="text" name="utr_number" value="{{ old('utr_number', $client->utr_number) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">VAT Number</label>
                            <input type="text" name="vat_number" value="{{ old('vat_number', $client->vat_number) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">VAT Scheme</label>
                            <select name="vat_scheme" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                @foreach(['none' => 'Not VAT Registered', 'standard' => 'Standard VAT', 'flat_rate' => 'Flat Rate Scheme', 'cash_accounting' => 'Cash Accounting'] as $k => $v)
                                    <option value="{{ $k }}" @selected($client->vat_scheme === $k)>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Year-End Date (MM-DD)</label>
                            <input type="text" name="accounting_ref_date" value="{{ old('accounting_ref_date', $client->accounting_ref_date) }}" placeholder="03-31" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Email</label>
                            <input type="email" name="email" value="{{ old('email', $client->email) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Phone</label>
                            <input type="text" name="phone" value="{{ old('phone', $client->phone) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Address Line 1</label>
                            <input type="text" name="address_line_1" value="{{ old('address_line_1', $client->address_line_1) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">City</label>
                            <input type="text" name="city" value="{{ old('city', $client->city) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Postcode</label>
                            <input type="text" name="postcode" value="{{ old('postcode', $client->postcode) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                        </div>
                    </div>
                    <div class="pt-2">
                        <button type="submit" class="px-4 py-2 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-medium transition">
                            Save Details
                        </button>
                    </div>
                </form>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-5">
                <div>
                    <h3 class="text-base font-semibold text-ledger-navy mb-3">Directors &amp; Contacts</h3>
                    <div class="space-y-2.5">
                        @forelse($client->contacts as $contact)
                            <div class="p-3 rounded-lg border border-slate-200 bg-slate-50/70 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="font-semibold text-ledger-navy">{{ $contact->name }}</span>
                                    @if($contact->is_primary)
                                        <span class="px-1.5 py-0.5 rounded bg-teal-100 text-teal-800 text-[10px] font-semibold">Primary</span>
                                    @endif
                                </div>
                                <p class="text-slate-500">{{ $contact->role_title ?: 'Contact' }}</p>
                                @if($contact->email)
                                    <p class="mt-1 text-slate-700">{{ $contact->email }}</p>
                                @endif
                            </div>
                        @empty
                            <p class="text-xs text-slate-500">No contacts added yet.</p>
                        @endforelse
                    </div>
                </div>

                <form method="POST" action="{{ route('clients.contacts.store', $client) }}" class="pt-4 border-t border-slate-200 space-y-3">
                    @csrf
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Add Contact</h4>
                    <input type="text" name="name" required placeholder="Full Name" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    <input type="text" name="role_title" placeholder="Role (e.g. Director)" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    <input type="email" name="email" placeholder="Email" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    <label class="inline-flex items-center gap-2 text-xs text-slate-600">
                        <input type="checkbox" name="is_primary" value="1" class="rounded border-slate-300 text-ledger-cobalt">
                        <span>Set as primary contact</span>
                    </label>
                    <button type="submit" class="w-full py-2 rounded-lg bg-ledger-navy hover:bg-ledger-navy-light text-white text-xs font-medium">
                        + Add Contact
                    </button>
                </form>
            </div>
        </div>
    @endif

    {{-- TAB 2: DOCUMENTS --}}
    @if($tab === 'documents')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <h3 class="text-base font-semibold text-ledger-navy mb-3">Upload Document</h3>
                <form method="POST" action="{{ route('clients.documents.store', $client) }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Title *</label>
                        <input type="text" name="title" required placeholder="e.g. 2025 Year-End Accounts" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Category *</label>
                        <select name="category" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="accounts">Accounts</option>
                            <option value="tax">Tax Returns</option>
                            <option value="bank_statement">Bank Statement</option>
                            <option value="receipt">Receipt</option>
                            <option value="kyc_id">AML Photo ID</option>
                            <option value="kyc_address">AML Proof of Address</option>
                            <option value="proposal">Proposal / Engagement</option>
                            <option value="general">General</option>
                        </select>
                    </div>
                    @if($client->documentFolders->isNotEmpty())
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Folder (optional)</label>
                        <select name="folder_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Auto-route by category</option>
                            @foreach($client->documentFolders as $folder)
                                <option value="{{ $folder->id }}">{{ $folder->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">File (max 15 MB) *</label>
                        <input type="file" name="file" required class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                    </div>
                    <button type="submit" class="w-full py-2 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-medium">
                        Upload to Private Vault
                    </button>
                </form>
            </div>

            <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200">
                    <h3 class="text-base font-semibold text-ledger-navy">Client Filing Cabinet</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3 text-left">Document</th>
                                <th class="px-5 py-3 text-left">Folder</th>
                                <th class="px-5 py-3 text-left">Version</th>
                                <th class="px-5 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($client->documents as $doc)
                                <tr>
                                    <td class="px-5 py-3">
                                        <p class="font-medium text-ledger-navy">{{ $doc->title }}</p>
                                        <p class="text-xs text-slate-500">{{ $doc->latestVersion?->original_filename }}</p>
                                    </td>
                                    <td class="px-5 py-3 text-xs text-slate-600">{{ $doc->folder?->name ?? 'General' }}</td>
                                    <td class="px-5 py-3 font-mono text-xs text-slate-600">v{{ $doc->current_version }}</td>
                                    <td class="px-5 py-3 text-right">
                                        <a href="{{ route('clients.documents.download', [$client, $doc]) }}"
                                           class="text-xs font-medium text-ledger-cobalt hover:underline">
                                            Download
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-8 text-center text-slate-500">No documents uploaded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- TAB 3: TASKS --}}
    @if($tab === 'tasks')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <h3 class="text-base font-semibold text-ledger-navy mb-3">Quick Add Task</h3>
                <form method="POST" action="{{ route('clients.tasks.store', $client) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Task Title *</label>
                        <input type="text" name="title" required placeholder="e.g. Collect Q1 VAT receipts" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Assignee</label>
                        <select name="assignee_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Unassigned</option>
                            @foreach($staff as $member)
                                <option value="{{ $member->id }}">{{ $member->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Priority</label>
                            <select name="priority" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="normal">Normal</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                                <option value="low">Low</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Due Date</label>
                            <input type="date" name="due_date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <button type="submit" class="w-full py-2 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-medium">
                        + Create Task
                    </button>
                </form>
            </div>

            <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200">
                    <h3 class="text-base font-semibold text-ledger-navy">Client Tasks</h3>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($client->tasks as $task)
                        <div class="px-5 py-3.5 flex items-center justify-between gap-4 text-sm">
                            <div>
                                <p class="font-medium text-ledger-navy">{{ $task->title }}</p>
                                <p class="text-xs text-slate-500">
                                    Owner: {{ $task->assignee?->name ?? 'Unassigned' }}
                                    @if($task->due_date)
                                        &middot; Due <span class="font-mono">{{ $task->due_date->format('d M Y') }}</span>
                                    @endif
                                </p>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $task->status === 'done' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ ucfirst(str_replace('_', ' ', $task->status)) }}
                            </span>
                        </div>
                    @empty
                        <div class="p-8 text-center text-sm text-slate-500">No tasks for this client yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    {{-- TAB 4: BILLING --}}
    @if($tab === 'billing')
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h3 class="text-base font-semibold text-ledger-navy">Client Billing &amp; WIP</h3>
                    <p class="text-xs text-slate-500">Unbilled billable time logged: <strong class="font-mono text-ledger-navy">{{ number_format($unbilledMinutes / 60, 2) }} hrs</strong> (Full TnM invoicing builds in Phase 4 / Week 8)</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Invoice #</th>
                            <th class="px-4 py-2.5 text-left">Issue Date</th>
                            <th class="px-4 py-2.5 text-right">Total</th>
                            <th class="px-4 py-2.5 text-left">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($invoices as $inv)
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs">{{ $inv->invoice_number }}</td>
                                <td class="px-4 py-3 text-xs text-slate-600">{{ $inv->issue_date }}</td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums">&pound;{{ number_format((float) $inv->total_amount, 2) }}</td>
                                <td class="px-4 py-3 text-xs">{{ ucfirst($inv->status) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-slate-500">No invoices issued for this client yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB 5: NOTES --}}
    @if($tab === 'notes')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <h3 class="text-base font-semibold text-ledger-navy mb-3">Add Internal Note</h3>
                <form method="POST" action="{{ route('clients.notes.store', $client) }}" class="space-y-3">
                    @csrf
                    <textarea name="note" rows="4" required placeholder="Call summary, HMRC correspondence, special billing notes..."
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                        <input type="checkbox" name="is_pinned" value="1" class="rounded border-slate-300 text-ledger-cobalt">
                        <span>Pin note to top</span>
                    </label>
                    <button type="submit" class="w-full py-2 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-medium">
                        Save Note
                    </button>
                </form>
            </div>

            <div class="lg:col-span-2 space-y-3">
                @forelse($client->notes as $note)
                    <div class="bg-white rounded-xl border {{ $note->is_pinned ? 'border-amber-300 bg-amber-50/30' : 'border-slate-200' }} p-4 shadow-sm">
                        <div class="flex items-center justify-between text-xs text-slate-500 mb-1.5">
                            <span><strong class="text-ledger-navy">{{ $note->author?->name ?? 'Staff' }}</strong> &middot; {{ $note->created_at->diffForHumans() }}</span>
                            @if($note->is_pinned)
                                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-semibold">Pinned</span>
                            @endif
                        </div>
                        <p class="text-sm text-slate-800 whitespace-pre-line">{{ $note->note }}</p>
                    </div>
                @empty
                    <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                        No notes recorded for this client yet.
                    </div>
                @endforelse
            </div>
        </div>
    @endif

    {{-- TAB 6: AML / KYC --}}
    @if($tab === 'aml')
        @include('modules.aml._client_panel', ['client' => $client, 'redirectTo' => 'client'])
    @endif

    {{-- TAB 7: CLIENT PORTAL & MESSAGES --}}
    @if($tab === 'portal')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
                <div>
                    <h3 class="text-base font-semibold text-ledger-navy">Client Portal Access</h3>
                    <p class="mt-1 text-xs text-slate-500">Generate a secure 7-day magic link so the client can upload receipts or sign documents without typing a password.</p>
                </div>
                <form method="POST" action="{{ route('clients.portal.link', $client) }}">
                    @csrf
                    <button type="submit" class="w-full py-2 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-medium">
                        Generate 7-Day Magic Link
                    </button>
                </form>
            </div>

            <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
                <h3 class="text-base font-semibold text-ledger-navy">Portal Messages</h3>
                <div class="space-y-2.5 max-h-80 overflow-y-auto pr-1">
                    @forelse($client->portalMessages as $msg)
                        <div class="p-3 rounded-lg border {{ $msg->sender?->isClient() ? 'bg-teal-50/50 border-teal-200' : 'bg-slate-50 border-slate-200' }}">
                            <div class="flex items-center justify-between text-xs text-slate-500 mb-1">
                                <span class="font-semibold text-ledger-navy">{{ $msg->sender?->name ?? 'User' }} ({{ $msg->sender?->role?->name }})</span>
                                <span>{{ $msg->created_at?->diffForHumans() }}</span>
                            </div>
                            <p class="text-sm text-slate-800">{{ $msg->body }}</p>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">No messages exchanged with this client yet.</p>
                    @endforelse
                </div>

                <form method="POST" action="{{ route('clients.portal.message', $client) }}" class="pt-3 border-t border-slate-200 flex gap-2">
                    @csrf
                    <input type="text" name="body" required placeholder="Write a message visible in the client's portal..."
                           class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <button type="submit" class="px-4 py-2 rounded-lg bg-ledger-navy hover:bg-ledger-navy-light text-white text-sm font-medium">
                        Send
                    </button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
