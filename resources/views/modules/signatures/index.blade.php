@extends('layouts.app')

@section('title', 'E-Signatures')
@section('page_title', 'Module 14: Electronic Signatures & Audit Trails')

@section('content')
<div class="space-y-6" x-data="{ showModal: false }">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <p class="text-sm text-slate-600">
            Track when agreements were sent, opened, and signed with signer IP address and timestamp audit certificates.
        </p>
        <button @click="showModal = true" class="px-4 py-2 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-medium shadow-sm">
            + Send Document to Sign
        </button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 text-left">Client &amp; Signer</th>
                        <th class="px-5 py-3 text-left">Agreement / Document</th>
                        <th class="px-5 py-3 text-left">Status</th>
                        <th class="px-5 py-3 text-left">Audit Trail</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($requests as $req)
                        @php
                            $badge = match($req->status) {
                                'signed' => 'bg-emerald-100 text-emerald-800',
                                'opened' => 'bg-amber-100 text-amber-800',
                                'declined', 'expired' => 'bg-red-100 text-red-800',
                                default => 'bg-sky-100 text-sky-800',
                            };
                        @endphp
                        <tr>
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-ledger-navy">{{ $req->client?->company_name }}</p>
                                <p class="text-xs text-slate-500">{{ $req->signer_name }} ({{ $req->signer_email }})</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-700">
                                {{ $req->proposal?->title ?? ($req->document?->title ?? 'Agreement #' . $req->id) }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $badge }}">{{ ucfirst($req->status) }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-500 font-mono">
                                Sent: {{ $req->sent_at?->format('d M H:i') ?? '—' }}
                                @if($req->signed_at)
                                    <br>Signed: {{ $req->signed_at->format('d M H:i') }} (IP: {{ $req->signer_ip }})
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-2">
                                <a href="{{ route('signatures.room', $req->token) }}" target="_blank" class="text-xs font-semibold text-ledger-cobalt hover:underline">
                                    {{ $req->status === 'signed' ? 'View Signed' : 'Signing Link' }}
                                </a>
                                @if($req->signed_document_id)
                                    <a href="{{ route('documents.download', $req->signed_document_id) }}" class="text-xs font-semibold text-ledger-teal hover:underline">
                                        Audit Copy
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500">No e-signature requests sent yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div x-show="showModal" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="showModal = false" class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-ledger-navy">Send Document for E-Signature</h3>
                <button @click="showModal = false" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>
            <form method="POST" action="{{ route('signatures.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Client *</label>
                    <select name="client_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($clients as $client)
                            <option value="{{ $client->id }}">{{ $client->company_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Document (optional)</label>
                    <select name="document_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">General Authorization</option>
                        @foreach($documents as $doc)
                            <option value="{{ $doc->id }}">{{ $doc->client?->company_name }} — {{ $doc->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Signer Name *</label>
                    <input type="text" name="signer_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Signer Email *</label>
                    <input type="email" name="signer_email" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="showModal = false" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-ledger-cobalt text-white text-sm font-medium">Send Request</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
