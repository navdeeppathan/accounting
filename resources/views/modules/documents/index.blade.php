@extends('layouts.app')

@section('title', 'Document Vault')
@section('page_title', 'Module 13: Cloud Document Vault & Access Logs')

@section('content')
<div class="space-y-6">
    <form method="GET" action="{{ route('documents.index') }}" class="flex flex-wrap items-center gap-2">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search title, client, or filename..."
               class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm w-64">
        <select name="client_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">All Clients</option>
            @foreach($clients as $client)
                <option value="{{ $client->id }}" @selected((string) request('client_id') === (string) $client->id)>{{ $client->company_name }}</option>
            @endforeach
        </select>
        <select name="category" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">All Categories</option>
            @foreach(['accounts', 'tax', 'receipt', 'bank_statement', 'kyc_id', 'kyc_address', 'proposal', 'signed_agreement', 'general'] as $cat)
                <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ ucfirst(str_replace('_', ' ', $cat)) }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-medium">Search</button>
    </form>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="font-semibold text-ledger-navy">Centralized Filing Cabinet</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                        <tr>
                            <th class="px-5 py-3 text-left">Document</th>
                            <th class="px-5 py-3 text-left">Client / Folder</th>
                            <th class="px-5 py-3 text-left">Version</th>
                            <th class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($documents as $doc)
                            <tr>
                                <td class="px-5 py-3.5">
                                    <p class="font-medium text-ledger-navy">{{ $doc->title }}</p>
                                    <p class="text-xs text-slate-500">{{ $doc->latestVersion?->original_filename }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-xs">
                                    <a href="{{ route('clients.show', ['client' => $doc->client_id, 'tab' => 'documents']) }}" class="font-medium text-ledger-cobalt hover:underline">
                                        {{ $doc->client?->company_name }}
                                    </a>
                                    <p class="text-slate-500">{{ $doc->folder?->name ?? 'General' }}</p>
                                </td>
                                <td class="px-5 py-3.5 font-mono text-xs text-slate-700">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 font-semibold">v{{ $doc->current_version }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-right space-y-1">
                                    <a href="{{ route('documents.download', $doc) }}" class="inline-block text-xs font-semibold text-ledger-cobalt hover:underline">
                                        Download
                                    </a>
                                    <form method="POST" action="{{ route('documents.version', $doc) }}" enctype="multipart/form-data" class="flex items-center justify-end gap-1">
                                        @csrf
                                        <input type="file" name="file" required class="text-[11px] w-36">
                                        <button type="submit" class="px-2 py-0.5 rounded bg-ledger-navy text-white text-[11px]">+v{{ $doc->current_version + 1 }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-8 text-center text-slate-500">No documents found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="font-semibold text-ledger-navy">Document Access Audit Log</h2>
                <p class="text-xs text-slate-500">Tracks who opened or uploaded each file</p>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($recentAccessLogs as $log)
                    <div class="px-5 py-3 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-ledger-navy">{{ $log->user?->name ?? 'User' }}</span>
                            <span class="font-mono text-[11px] text-ledger-teal">{{ $log->action }}</span>
                        </div>
                        <p class="text-slate-600 truncate mt-0.5">{{ $log->document?->title }} ({{ $log->document?->client?->company_name }})</p>
                        <p class="text-[11px] text-slate-400 font-mono">{{ $log->ip_address }} &middot; {{ $log->accessed_at?->diffForHumans() }}</p>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-slate-500">No file access logged yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
