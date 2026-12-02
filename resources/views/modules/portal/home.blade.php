@extends('layouts.portal')

@section('title', 'Your Client Room')

@section('content')
<div class="space-y-6">
    @if(session('success'))
        <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-ledger-navy">
                Welcome, {{ auth()->user()->name }}
            </h1>
            <p class="mt-1 text-sm text-slate-600">
                @if($client)
                    Private portal for <strong class="text-ledger-navy">{{ $client->company_name }}</strong>. Upload receipts, sign agreements, or message your accountant.
                @else
                    Your private client room.
                @endif
            </p>
        </div>
        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-teal-100 text-teal-800 shrink-0">
            Encrypted Private Room
        </span>
    </div>

    @if($client)
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- 1. PLEASE UPLOAD --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5">
            <div class="flex items-center justify-between">
                <div>
                    <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">Please Upload</span>
                    <h2 class="mt-2 text-lg font-semibold text-ledger-navy">Send Receipts &amp; Statements</h2>
                </div>
            </div>

            @if($uploadTasks->isNotEmpty())
                <div class="space-y-2">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Requested by your accountant</p>
                    @foreach($uploadTasks as $task)
                        <div class="p-3 rounded-xl bg-amber-50/70 border border-amber-200 flex items-center justify-between text-sm">
                            <span class="font-medium text-amber-950">{{ $task->title }}</span>
                            @if($task->due_date)
                                <span class="text-xs font-mono text-amber-800">Due {{ $task->due_date->format('d M') }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('portal.upload') }}" enctype="multipart/form-data" class="space-y-4 pt-2 border-t border-slate-100">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">What are you uploading? *</label>
                        <input type="text" name="title" required placeholder="e.g. March Bakery Receipts" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Document Type *</label>
                        <select name="category" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="receipt">Receipts / Invoices</option>
                            <option value="bank_statement">Bank Statement</option>
                            <option value="accounts">Accounts Paperwork</option>
                            <option value="tax">Tax Document</option>
                            <option value="general">Other</option>
                        </select>
                    </div>
                </div>

                @if($uploadTasks->isNotEmpty())
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Completes Request (optional)</label>
                        <select name="task_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">General upload</option>
                            @foreach($uploadTasks as $task)
                                <option value="{{ $task->id }}">{{ $task->title }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Choose File or Photo *</label>
                    <input type="file" name="file" required class="w-full text-sm text-slate-600 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:bg-ledger-navy file:text-white hover:file:bg-ledger-navy-light">
                </div>

                <button type="submit" class="w-full sm:w-auto px-6 py-2.5 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-semibold shadow-sm transition">
                    Upload Securely
                </button>
            </form>

            @if($recentDocs->isNotEmpty())
                <div class="pt-4 border-t border-slate-100">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Recently Shared Documents</p>
                    <div class="divide-y divide-slate-100 text-xs">
                        @foreach($recentDocs as $doc)
                            <div class="py-2 flex items-center justify-between">
                                <span class="font-medium text-ledger-navy">{{ $doc->title }}</span>
                                <span class="text-slate-400">{{ $doc->created_at->format('d M Y') }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- 2. PLEASE SIGN & 3. MESSAGES --}}
        <div class="space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold bg-sky-100 text-sky-800">Please Sign</span>
                <h2 class="text-base font-semibold text-ledger-navy">Documents to Sign</h2>
                @forelse($pendingSignatures as $sig)
                    <div class="p-3 rounded-xl bg-sky-50 border border-sky-200 text-xs flex items-center justify-between gap-2">
                        <div>
                            <p class="font-semibold text-sky-950">Signature Request #{{ $sig->id }}</p>
                            <p class="text-sky-800 mt-0.5">Awaiting your signature</p>
                        </div>
                        <a href="{{ route('signatures.room', $sig->token) }}" class="px-3 py-1.5 rounded-lg bg-ledger-cobalt text-white font-semibold hover:bg-ledger-cobalt-hover shrink-0">
                            Review &amp; Sign
                        </a>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">Nothing waiting for your signature right now.</p>
                @endforelse
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
                <div>
                    <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Messages</span>
                    <h2 class="mt-2 text-base font-semibold text-ledger-navy">Ask Your Accountant</h2>
                </div>

                <div class="space-y-2.5 max-h-64 overflow-y-auto">
                    @forelse($messages as $msg)
                        <div class="p-3 rounded-xl text-xs {{ $msg->sender_id === auth()->id() ? 'bg-blue-50 border border-blue-200' : 'bg-slate-50 border border-slate-200' }}">
                            <p class="font-semibold text-ledger-navy">{{ $msg->sender?->name }}</p>
                            <p class="mt-1 text-slate-700">{{ $msg->body }}</p>
                            <p class="mt-1 text-[10px] text-slate-400">{{ $msg->created_at?->diffForHumans() }}</p>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">No messages yet. Send a quick question below.</p>
                    @endforelse
                </div>

                <form method="POST" action="{{ route('portal.messages.store') }}" class="space-y-2">
                    @csrf
                    <textarea name="body" rows="2" required placeholder="Type a message..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
                    <button type="submit" class="w-full py-2 rounded-lg bg-ledger-navy hover:bg-ledger-navy-light text-white text-xs font-semibold">
                        Send Message
                    </button>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
