@extends('layouts.app')

@section('title', 'Companies House Onboarding')
@section('page_title', 'Module 5: Client Onboarding & Companies House')

@section('content')
<div class="space-y-6">
    {{-- Search Card --}}
    <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
            <div>
                <h2 class="text-base font-semibold text-ledger-navy">UK Companies House Lookup</h2>
                <p class="text-xs text-slate-500">Search by company name or registration number to auto-fill address, directors, and year-end dates.</p>
            </div>
            <span class="px-2.5 py-1 rounded-full text-xs font-medium {{ $hasLiveKey ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                {{ $hasLiveKey ? 'Live Companies House API' : 'Sandbox Registry Mode (set COMPANIES_HOUSE_API_KEY for live)' }}
            </span>
        </div>

        <form method="GET" action="{{ route('onboarding.index') }}" class="flex flex-col sm:flex-row gap-3">
            <input type="text" name="q" value="{{ $query }}" placeholder="Try 'Thames Valley', 'Greenleaf', or '09876543'..."
                   class="flex-1 rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-ledger-cobalt focus:ring-2 focus:ring-ledger-cobalt/20 outline-none">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-medium transition shadow-sm">
                Search Companies House
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Search Results --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h3 class="font-semibold text-ledger-navy text-sm">Search Results</h3>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($results['items'] as $item)
                    <div class="p-4 flex items-center justify-between gap-4 hover:bg-slate-50/70">
                        <div class="min-w-0">
                            <p class="font-semibold text-ledger-navy text-sm truncate">{{ $item['company_name'] }}</p>
                            <p class="text-xs text-slate-500 font-mono">
                                #{{ $item['company_number'] }} &middot; {{ $item['company_status'] }}
                            </p>
                            <p class="text-xs text-slate-500 truncate mt-0.5">{{ $item['address_snippet'] }}</p>
                        </div>
                        <a href="{{ route('onboarding.index', ['q' => $query, 'company_number' => $item['company_number']]) }}"
                           class="shrink-0 px-3 py-1.5 rounded-lg bg-ledger-navy hover:bg-ledger-navy-light text-white text-xs font-medium transition">
                            Select
                        </a>
                    </div>
                @empty
                    <div class="p-8 text-center text-sm text-slate-500">
                        @if($query !== '')
                            No companies found for "{{ $query }}".
                        @else
                            Enter a company name or 8-digit number above to begin onboarding.
                        @endif
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Selected Company Onboarding Form --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
            <h3 class="font-semibold text-ledger-navy text-base mb-4">Auto-Filled Onboarding Profile</h3>
            @if($selectedProfile)
                <div class="mb-4 p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold text-ledger-navy text-sm">{{ $selectedProfile['company_name'] }}</span>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-medium">{{ $selectedProfile['company_status'] }}</span>
                    </div>
                    <p class="font-mono text-slate-600">
                        No: {{ $selectedProfile['company_number'] }} &middot;
                        Inc: {{ $selectedProfile['incorporation_date'] ?? '—' }} &middot;
                        Year-End: {{ $selectedProfile['accounting_ref_date'] ?? '—' }}
                    </p>
                    <p class="text-slate-600">
                        {{ implode(', ', array_filter([$selectedProfile['address_line_1'] ?? null, $selectedProfile['city'] ?? null, $selectedProfile['postcode'] ?? null])) }}
                    </p>
                    @if(!empty($selectedProfile['officers']))
                        <p class="text-slate-600 pt-1">
                            <strong>Officers:</strong>
                            {{ collect($selectedProfile['officers'])->map(fn ($o) => "{$o['name']} ({$o['role']})")->implode(', ') }}
                        </p>
                    @endif
                </div>

                <form method="POST" action="{{ route('onboarding.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="company_number" value="{{ $selectedProfile['company_number'] }}">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Client Type *</label>
                            <select name="client_type_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                @foreach($clientTypes as $type)
                                    <option value="{{ $type->id }}" @selected($type->slug === 'company')>{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Account Manager</label>
                            <select name="account_manager_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                @foreach($managers as $mgr)
                                    <option value="{{ $mgr->id }}">{{ $mgr->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Primary Email</label>
                            <input type="email" name="email" placeholder="director@company.co.uk" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Phone</label>
                            <input type="text" name="phone" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">UTR Number</label>
                            <input type="text" name="utr_number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">VAT Number</label>
                            <input type="text" name="vat_number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                        </div>
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-medium transition shadow-sm">
                        Create Client &amp; Start Onboarding Checklist
                    </button>
                </form>
            @else
                <div class="py-10 text-center text-sm text-slate-500">
                    Select a company from the search results to auto-fill its Companies House profile and launch its onboarding checklist.
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
