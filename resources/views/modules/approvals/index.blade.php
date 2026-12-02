@extends('layouts.app')

@section('title', 'Multi-Level Approvals')
@section('page_title', 'Module 1: Multi-Level Approval Queue')

@section('content')
<div class="space-y-6" x-data="{ showRequestModal: false }">
    {{-- Filter Tabs + Submit Request --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="inline-flex rounded-xl bg-white border border-slate-200 p-1 shadow-sm">
            @foreach(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $key => $label)
                <a href="{{ route('approvals.index', ['status' => $key]) }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-medium transition {{ $status === $key ? 'bg-ledger-navy text-white' : 'text-slate-600 hover:text-ledger-navy' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <button @click="showRequestModal = true"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-medium transition shadow-sm">
            + Request Approval
        </button>
    </div>

    {{-- Approvals List --}}
    <div class="space-y-3">
        @forelse($approvals as $approval)
            @php
                $canDecide = $approval->status === 'pending' && auth()->user()->canApproveLevel($approval->required_role_level);
                $badgeClass = match($approval->status) {
                    'approved' => 'bg-emerald-100 text-emerald-800',
                    'rejected' => 'bg-red-100 text-red-800',
                    default => 'bg-amber-100 text-amber-800',
                };
            @endphp
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-1.5">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $badgeClass }}">
                                {{ ucfirst($approval->status) }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700">
                                {{ str_replace('_', ' ', ucfirst($approval->action_type)) }}
                            </span>
                            <span class="text-xs text-slate-500">
                                Requires: <strong class="text-ledger-navy">{{ $approval->required_role_level === 1 ? 'Owner / Partner' : 'Manager or Partner' }}</strong>
                            </span>
                            @if(!empty($approval->payload['amount']))
                                <span class="text-xs font-mono font-semibold text-ledger-navy tabular-nums">
                                    &pound;{{ number_format((float) $approval->payload['amount'], 2) }}
                                </span>
                            @endif
                        </div>

                        <p class="text-sm text-slate-800">{{ $approval->request_notes }}</p>

                        <p class="text-xs text-slate-500">
                            Requested by <strong>{{ $approval->requester?->name }}</strong> ({{ $approval->requester?->role?->name }})
                            &middot; {{ $approval->created_at->diffForHumans() }}
                            @if($approval->reviewer)
                                &middot; Decided by <strong>{{ $approval->reviewer->name }}</strong> ({{ $approval->reviewed_at?->diffForHumans() }})
                            @endif
                        </p>

                        @if($approval->review_notes)
                            <p class="text-xs text-slate-600 bg-slate-50 rounded-lg px-3 py-2 border border-slate-200 mt-2">
                                Review note: {{ $approval->review_notes }}
                            </p>
                        @endif
                    </div>

                    @if($canDecide)
                        <form method="POST" action="{{ route('approvals.decide', $approval) }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 shrink-0">
                            @csrf
                            <input type="text" name="review_notes" placeholder="Optional note..."
                                   class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs w-full sm:w-44">
                            <button type="submit" name="decision" value="approved"
                                    class="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition">
                                Approve
                            </button>
                            <button type="submit" name="decision" value="rejected"
                                    class="px-3.5 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold transition">
                                Reject
                            </button>
                        </form>
                    @elseif($approval->status === 'pending')
                        <span class="text-xs font-medium text-amber-700 bg-amber-50 border border-amber-200 px-3 py-1.5 rounded-lg shrink-0">
                            Awaiting {{ $approval->required_role_level === 1 ? 'Partner' : 'Manager' }} Authority
                        </span>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl border border-slate-200 p-10 text-center text-sm text-slate-500">
                No approval requests found in this view.
            </div>
        @endforelse
    </div>

    {{-- Submit Approval Request Modal --}}
    <div x-show="showRequestModal" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="showRequestModal = false" class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-ledger-navy">Submit Action for Senior Approval</h3>
                <button @click="showRequestModal = false" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>
            <form method="POST" action="{{ route('approvals.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Action Type *</label>
                        <select name="action_type" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="cancel_invoice">Cancel Invoice</option>
                            <option value="delete_client">Delete Client Record</option>
                            <option value="write_off_time">Write Off Unbilled Time</option>
                            <option value="fee_discount">Apply Fee Discount</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Client *</label>
                        <select name="client_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach($clients as $client)
                                <option value="{{ $client->id }}">{{ $client->company_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Required Authority *</label>
                        <select name="required_role_level" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="1">Owner / Partner Approval</option>
                            <option value="2">Manager or Partner Approval</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Amount (&pound;, optional)</label>
                        <input type="number" step="0.01" min="0" name="amount" placeholder="2000.00"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Reason / Justification *</label>
                    <textarea name="request_notes" rows="3" required placeholder="Explain why this action is needed..."
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="showRequestModal = false" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-ledger-cobalt text-white text-sm font-medium hover:bg-ledger-cobalt-hover">Submit Request</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
