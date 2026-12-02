<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Initiate New AML/KYC Check --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h3 class="text-base font-semibold text-ledger-navy mb-1">New AML / KYC Check</h3>
        <p class="text-xs text-slate-500 mb-4">Collect Photo ID, Proof of Address, and risk assessment.</p>

        <form method="POST" action="{{ route('aml.store') }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <input type="hidden" name="client_id" value="{{ $client->id }}">
            <input type="hidden" name="redirect_to" value="{{ $redirectTo ?? 'client' }}">

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Beneficial Owner / Director Name *</label>
                <input type="text" name="subject_name" required placeholder="e.g. Oliver Baker" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Initial Risk *</label>
                    <select name="risk_level" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="low">Low (24m)</option>
                        <option value="medium">Medium (12m)</option>
                        <option value="high">High (6m)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">PEP Status *</label>
                    <select name="pep_status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="no">Not a PEP</option>
                        <option value="yes">PEP (Auto-High)</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Cash-Intensive Business? *</label>
                <select name="cash_intensive" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="no">No</option>
                    <option value="yes">Yes (Escalates Low -> Medium)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Source of Funds *</label>
                <input type="text" name="source_of_funds" required value="UK Trading Revenue" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Passport / Driving Licence</label>
                <input type="file" name="id_document" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs text-slate-600">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Proof of Address</label>
                <input type="file" name="poa_document" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs text-slate-600">
            </div>

            <button type="submit" class="w-full py-2 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-medium">
                Save AML / KYC Record
            </button>
        </form>
    </div>

    {{-- AML Records & Immutable Audit Trail --}}
    <div class="lg:col-span-2 space-y-4">
        @forelse($client->amlChecks as $check)
            @php
                $statusBadge = match($check->verification_status) {
                    'verified' => 'bg-emerald-100 text-emerald-800',
                    'failed', 'expired' => 'bg-red-100 text-red-800',
                    default => 'bg-amber-100 text-amber-800',
                };
                $riskBadge = match($check->risk_level) {
                    'high' => 'bg-red-100 text-red-800',
                    'medium' => 'bg-amber-100 text-amber-800',
                    default => 'bg-emerald-100 text-emerald-800',
                };
            @endphp
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h4 class="font-semibold text-ledger-navy">{{ $check->subject_name }}</h4>
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $statusBadge }}">{{ ucfirst(str_replace('_', ' ', $check->verification_status)) }}</span>
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $riskBadge }}">Risk: {{ strtoupper($check->risk_level) }}</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">
                            Source of Funds: {{ $check->questionnaire_answers['source_of_funds'] ?? '—' }}
                            @if($check->next_review_at)
                                &middot; Next Re-check: <strong class="font-mono text-slate-700">{{ $check->next_review_at->format('d M Y') }}</strong>
                            @endif
                        </p>
                    </div>

                    @if($check->verification_status !== 'verified')
                        <form method="POST" action="{{ route('aml.verify', $check) }}" class="flex items-center gap-2">
                            @csrf
                            <input type="hidden" name="redirect_to" value="{{ $redirectTo ?? 'client' }}">
                            <button type="submit" name="decision" value="verified" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                                Mark Verified
                            </button>
                            <button type="submit" name="decision" value="failed" class="px-3 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold">
                                Fail
                            </button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('aml.recheck', $check) }}">
                            @csrf
                            <input type="hidden" name="redirect_to" value="{{ $redirectTo ?? 'client' }}">
                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                Trigger Re-Check
                            </button>
                        </form>
                    @endif
                </div>

                {{-- Linked KYC Documents --}}
                <div class="flex flex-wrap gap-3 text-xs">
                    @if($check->idDocument)
                        <a href="{{ route('clients.documents.download', [$client, $check->idDocument]) }}" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-ledger-cobalt font-medium">
                            Download ID Proof
                        </a>
                    @endif
                    @if($check->poaDocument)
                        <a href="{{ route('clients.documents.download', [$client, $check->poaDocument]) }}" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-ledger-cobalt font-medium">
                            Download Proof of Address
                        </a>
                    @endif
                </div>

                {{-- Immutable Audit Log --}}
                <div class="pt-3 border-t border-slate-100">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2">Immutable AML Audit Trail</p>
                    <div class="space-y-1.5">
                        @foreach($check->auditLogs as $log)
                            <div class="text-xs text-slate-600 flex items-center justify-between gap-2">
                                <span>
                                    <span class="font-mono text-[11px] text-ledger-teal">{{ $log->event }}</span>
                                    — {{ $log->notes }} ({{ $log->actor?->name ?? 'System' }})
                                </span>
                                <span class="font-mono text-[11px] text-slate-400 shrink-0">{{ $log->created_at?->format('d M Y H:i') }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                No AML / KYC checks started for this client yet.
            </div>
        @endforelse
    </div>
</div>
