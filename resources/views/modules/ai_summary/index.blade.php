@extends('layouts.app')

@section('title', 'AI Practice Summary')
@section('page_title', 'Module 22: AI Practice Status & Statistics')

@section('content')
<div class="space-y-6">
    {{-- Top Live Action Bar + Question Prompt --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-ledger-navy">Ask About Practice Health</h2>
                    <p class="text-xs text-slate-500">Ask plain-English questions backed directly by live tasks, deadlines, receivables, and capacity.</p>
                </div>
                <form method="POST" action="{{ route('ai-summary.generate') }}">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 rounded-lg bg-ledger-navy hover:bg-ledger-navy-light text-white text-xs font-semibold shrink-0">
                        Generate Weekly Summary
                    </button>
                </form>
            </div>

            <form method="POST" action="{{ route('ai-summary.ask') }}" class="flex flex-col sm:flex-row gap-2">
                @csrf
                <input type="text" name="question" required placeholder="e.g. Who is most overloaded? or Where are our bottlenecks?"
                       class="flex-1 rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-ledger-cobalt outline-none">
                <button type="submit" class="px-5 py-2.5 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-medium">
                    Ask AI Assistant
                </button>
            </form>

            <div class="flex flex-wrap gap-2 text-xs">
                @foreach(['Who is most overloaded?', 'Which deadlines are at risk?', 'How are receivables looking?', 'Where are our bottlenecks?'] as $sampleQ)
                    <form method="POST" action="{{ route('ai-summary.ask') }}" class="inline">
                        @csrf
                        <input type="hidden" name="question" value="{{ $sampleQ }}">
                        <button type="submit" class="px-2.5 py-1 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                            {{ $sampleQ }}
                        </button>
                    </form>
                @endforeach
            </div>
        </div>

        {{-- Live Snapshot Card --}}
        <div class="bg-ledger-navy text-white rounded-xl p-5 shadow-sm space-y-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-teal-300">Live Practice Snapshot</p>
            <div class="grid grid-cols-2 gap-3 text-xs font-mono tabular-nums">
                <div>
                    <p class="text-slate-300 font-sans">Open Tasks</p>
                    <p class="text-xl font-semibold">{{ $snapshot['open_tasks'] }}</p>
                </div>
                <div>
                    <p class="text-slate-300 font-sans">Deadlines (7d)</p>
                    <p class="text-xl font-semibold">{{ $snapshot['deadlines_this_week'] }}</p>
                </div>
                <div>
                    <p class="text-slate-300 font-sans">Receivables</p>
                    <p class="text-xl font-semibold">&pound;{{ number_format($snapshot['open_receivables'], 0) }}</p>
                </div>
                <div>
                    <p class="text-slate-300 font-sans">Approvals</p>
                    <p class="text-xl font-semibold">{{ $snapshot['pending_approvals'] }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Reports Feed --}}
    <div class="space-y-4">
        @forelse($reports as $report)
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $report->report_type === 'weekly_summary' ? 'bg-blue-100 text-blue-800' : 'bg-teal-100 text-teal-800' }}">
                        {{ $report->report_type === 'weekly_summary' ? 'Weekly Executive Summary' : 'Ad-Hoc Q&A' }}
                    </span>
                    <span class="text-xs font-mono text-slate-400">{{ $report->created_at?->format('d M Y H:i') }}</span>
                </div>
                <div class="text-sm text-slate-800 whitespace-pre-line leading-relaxed font-sans">{{ $report->summary_markdown }}</div>
            </div>
        @empty
            <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                Click "Generate Weekly Summary" or ask a question above to create your first AI practice report.
            </div>
        @endforelse
    </div>
</div>
@endsection
