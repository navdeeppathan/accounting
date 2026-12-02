<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LedgerFlow Practice — UK Accounting Practice Management Platform</title>
    <meta name="description" content="The complete digital office for UK accounting firms: Companies House onboarding, AML/KYC compliance, statutory deadlines, automated reminders, client portal, e-signatures, TnM billing, Xero/QuickBooks sync, and AI insights.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-ledger-canvas text-slate-900 antialiased" x-data="{ mobileMenu: false, activeCategory: 'all', journeyStep: 0 }">

{{-- Top Navigation --}}
<header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
        <a href="{{ url('/') }}" class="flex items-center gap-2.5">
            <span class="w-9 h-9 rounded-xl bg-ledger-navy flex items-center justify-center text-teal-300 shadow-sm">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M3 12h18M3 18h10M16 16l2 2 4-4"/>
                </svg>
            </span>
            <div>
                <span class="font-bold text-ledger-navy tracking-tight text-lg block leading-none">LedgerFlow</span>
                <span class="text-[10px] font-semibold uppercase tracking-widest text-ledger-teal">Practice Suite</span>
            </div>
        </a>

        <nav class="hidden md:flex items-center gap-7 text-sm font-medium text-slate-600">
            <a href="#journey" class="hover:text-ledger-navy transition">Client Journey</a>
            <a href="#modules" class="hover:text-ledger-navy transition">22 Modules</a>
            <a href="#dual-experience" class="hover:text-ledger-navy transition">Client Portal</a>
            <a href="#security" class="hover:text-ledger-navy transition">AML &amp; Security</a>
        </nav>

        <div class="hidden md:flex items-center gap-3">
            <a href="{{ route('login') }}" class="px-3.5 py-2 rounded-lg text-sm font-medium text-slate-700 hover:bg-slate-100 transition">
                Client Portal
            </a>
            <a href="{{ route('login') }}" class="px-4 py-2 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-semibold shadow-sm transition">
                Staff Sign In
            </a>
        </div>

        <button @click="mobileMenu = !mobileMenu" class="md:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100" aria-label="Toggle Menu">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>
    </div>

    {{-- Mobile Menu --}}
    <div x-show="mobileMenu" style="display: none;" class="md:hidden border-t border-slate-200 bg-white px-4 py-4 space-y-3 text-sm">
        <a href="#journey" @click="mobileMenu = false" class="block py-1.5 font-medium text-slate-700">Client Journey</a>
        <a href="#modules" @click="mobileMenu = false" class="block py-1.5 font-medium text-slate-700">22 Modules</a>
        <a href="#dual-experience" @click="mobileMenu = false" class="block py-1.5 font-medium text-slate-700">Client Portal</a>
        <a href="#security" @click="mobileMenu = false" class="block py-1.5 font-medium text-slate-700">AML &amp; Security</a>
        <div class="pt-2 border-t border-slate-100 flex flex-col gap-2">
            <a href="{{ route('login') }}" class="w-full text-center py-2.5 rounded-lg bg-ledger-cobalt text-white font-semibold">Sign In</a>
        </div>
    </div>
</header>

{{-- Hero Section --}}
<section class="relative overflow-hidden bg-gradient-to-b from-ledger-navy via-ledger-navy to-ledger-navy-dark text-white">
    <div class="absolute inset-0 opacity-10" style="background-image: radial-gradient(#94a3b8 1px, transparent 1px); background-size: 28px 28px;"></div>
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-24 grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
        <div class="lg:col-span-7 space-y-6">
            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/10 border border-white/15 text-xs font-medium text-teal-300">
                <span class="w-2 h-2 rounded-full bg-teal-400"></span>
                <span>Purpose-Built for UK Accounting &amp; Bookkeeping Firms</span>
            </div>

            <h1 class="text-3xl sm:text-5xl font-bold tracking-tight leading-tight">
                Your entire accounting office, unified in one intelligent workspace.
            </h1>

            <p class="text-base sm:text-lg text-slate-300 max-w-2xl leading-relaxed">
                Replace scattered spreadsheets, manual deadline tracking, and email attachments. Manage Companies House onboarding, AML/KYC checks, statutory deadlines, client portal uploads, e-signatures, TnM invoicing, and Xero/QuickBooks sync in one place.
            </p>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <a href="{{ route('login') }}"
                   class="px-6 py-3 rounded-xl bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white font-semibold text-sm shadow-lg shadow-blue-900/30 transition">
                    Launch Practice Workspace
                </a>
                <a href="#modules"
                   class="px-6 py-3 rounded-xl bg-white/10 hover:bg-white/15 border border-white/20 text-white font-semibold text-sm transition">
                    Explore All 22 Modules
                </a>
            </div>

            <div class="pt-4 grid grid-cols-2 sm:grid-cols-4 gap-4 border-t border-white/10 text-xs text-slate-300">
                <div>
                    <p class="font-mono text-lg font-bold text-white">22</p>
                    <p>Integrated Modules</p>
                </div>
                <div>
                    <p class="font-mono text-lg font-bold text-teal-300">6 Roles</p>
                    <p>Multi-Level Approvals</p>
                </div>
                <div>
                    <p class="font-mono text-lg font-bold text-white">UK Ready</p>
                    <p>Companies House &amp; HMRC</p>
                </div>
                <div>
                    <p class="font-mono text-lg font-bold text-teal-300">2-Way</p>
                    <p>Xero &amp; QuickBooks Sync</p>
                </div>
            </div>
        </div>

        {{-- Live Practice Preview Card --}}
        <div class="lg:col-span-5">
            <div class="bg-white text-slate-900 rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
                <div class="bg-slate-50 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                        <span class="text-xs font-semibold text-ledger-navy">Live Practice Snapshot</span>
                    </div>
                    <span class="text-[11px] font-mono text-slate-500">Companies House Synced 02:00</span>
                </div>

                <div class="p-5 space-y-4">
                    {{-- KPI Strip --}}
                    <div class="grid grid-cols-2 gap-3">
                        <div class="p-3 rounded-xl bg-ledger-canvas border border-slate-200">
                            <p class="text-[11px] font-semibold uppercase text-slate-500">Next 30d Deadlines</p>
                            <p class="mt-1 text-2xl font-bold text-ledger-navy font-mono tabular-nums">12</p>
                            <p class="text-[11px] text-amber-700 font-medium">3 coming soon</p>
                        </div>
                        <div class="p-3 rounded-xl bg-ledger-canvas border border-slate-200">
                            <p class="text-[11px] font-semibold uppercase text-slate-500">Monthly Billed</p>
                            <p class="mt-1 text-2xl font-bold text-ledger-teal font-mono tabular-nums">&pound;24,850</p>
                            <p class="text-[11px] text-emerald-700 font-medium">Xero 2-way synced</p>
                        </div>
                    </div>

                    {{-- Traffic Light Deadlines --}}
                    <div class="space-y-2">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Statutory Filing Diary</p>
                        <div class="p-2.5 rounded-lg border border-slate-200 flex items-center justify-between text-xs">
                            <span class="font-medium text-ledger-navy">Sunrise Bakery Ltd — VAT Return</span>
                            <span class="px-2 py-0.5 rounded-full font-semibold bg-amber-100 text-amber-800">Due in 6d</span>
                        </div>
                        <div class="p-2.5 rounded-lg border border-slate-200 flex items-center justify-between text-xs">
                            <span class="font-medium text-ledger-navy">Thames Valley Logistics — CT600</span>
                            <span class="px-2 py-0.5 rounded-full font-semibold bg-emerald-100 text-emerald-800">Safe (48d)</span>
                        </div>
                        <div class="p-2.5 rounded-lg border border-red-200 bg-red-50/50 flex items-center justify-between text-xs">
                            <span class="font-medium text-ledger-navy">Oakwood Carpentry — Self Assessment</span>
                            <span class="px-2 py-0.5 rounded-full font-semibold bg-red-100 text-red-800">Partner Approval</span>
                        </div>
                    </div>

                    {{-- AI Briefing Pill --}}
                    <div class="p-3.5 rounded-xl bg-ledger-navy text-white text-xs space-y-1">
                        <p class="font-semibold text-teal-300">AI Monday Briefing</p>
                        <p class="text-slate-200 leading-relaxed">
                            "All client uploads received for Q1 VAT. Zero unassigned deadlines this week; review stage is clear."
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Interactive Client Journey Section --}}
<section id="journey" class="py-16 lg:py-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center max-w-2xl mx-auto mb-12">
        <span class="text-xs font-semibold uppercase tracking-widest text-ledger-teal">End-to-End Automation</span>
        <h2 class="mt-2 text-2xl sm:text-3xl font-bold text-ledger-navy">One Client's Journey, Fully Connected</h2>
        <p class="mt-2 text-sm sm:text-base text-slate-600">
            See how a client moves from first proposal to paid invoice without manual re-entry.
        </p>
    </div>

    @php
        $journeySteps = [
            ['step' => '01', 'title' => 'Proposal & E-Sign', 'summary' => 'Pick an engagement letter template, auto-fill fees, and send for browser/mobile signature with IP & timestamp audit proof.', 'outcome' => 'Signing automatically triggers onboarding & initial invoice generation.'],
            ['step' => '02', 'title' => 'Companies House & AML', 'summary' => 'Search by company name or number to auto-fill address, directors, and year-end. Collect Photo ID & Proof of Address with risk scoring.', 'outcome' => 'Nightly background sync alerts staff to any director or address changes.'],
            ['step' => '03', 'title' => 'Deadlines & Workflows', 'summary' => 'Client type automatically generates VAT, PAYE, Corporation Tax, Self Assessment, and Confirmation Statement dates plus step-by-step tasks.', 'outcome' => 'Traffic-light calendar flags upcoming (orange) and overdue (red) filings.'],
            ['step' => '04', 'title' => 'Client Room & Reminders', 'summary' => 'Clients open a branded magic-link room to upload receipts from their phone. Polite reminders chase missing files and stop automatically on upload.', 'outcome' => 'Replaces messy email attachments with an encrypted versioned vault.'],
            ['step' => '05', 'title' => 'Time, Billing & AI Insights', 'summary' => 'Staff log TnM hours with client rate overrides, batch-build VAT invoices, sync two-way with Xero/QuickBooks, and read Monday AI briefings.', 'outcome' => 'Spot under-billed clients, 30/60/90+ day AR aging, and team bottlenecks.'],
        ];
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-5 space-y-2.5">
            @foreach($journeySteps as $idx => $item)
                <button type="button" @click="journeyStep = {{ $idx }}"
                        class="w-full text-left p-4 rounded-xl border transition flex items-center gap-4"
                        :class="journeyStep === {{ $idx }} ? 'bg-ledger-navy text-white border-ledger-navy shadow-md' : 'bg-white text-slate-800 border-slate-200 hover:border-ledger-cobalt/40'">
                    <span class="font-mono text-sm font-bold px-2.5 py-1 rounded-lg"
                          :class="journeyStep === {{ $idx }} ? 'bg-teal-400/20 text-teal-300' : 'bg-slate-100 text-slate-500'">
                        {{ $item['step'] }}
                    </span>
                    <span class="font-semibold text-sm sm:text-base">{{ $item['title'] }}</span>
                </button>
            @endforeach
        </div>

        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm min-h-[260px] flex flex-col justify-between">
            @foreach($journeySteps as $idx => $item)
                <div x-show="journeyStep === {{ $idx }}" style="{{ $idx === 0 ? '' : 'display: none;' }}" class="space-y-4">
                    <span class="inline-flex px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                        Step {{ $item['step'] }}
                    </span>
                    <h3 class="text-xl sm:text-2xl font-bold text-ledger-navy">{{ $item['title'] }}</h3>
                    <p class="text-slate-600 leading-relaxed">{{ $item['summary'] }}</p>
                    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-sm text-emerald-900">
                        <strong>Automated Result:</strong> {{ $item['outcome'] }}
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- 22 Modules Showcase --}}
<section id="modules" class="py-16 bg-white border-y border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-10">
            <div>
                <span class="text-xs font-semibold uppercase tracking-widest text-ledger-teal">Complete Practice Blueprint</span>
                <h2 class="mt-2 text-2xl sm:text-3xl font-bold text-ledger-navy">All 22 Modules Included</h2>
                <p class="mt-2 text-sm text-slate-600 max-w-2xl">
                    Every operational layer from Stage 1 core practice management through Stage 2 analytics and AI reporting.
                </p>
            </div>

            <div class="flex flex-wrap gap-1.5 bg-ledger-canvas p-1.5 rounded-xl border border-slate-200 text-xs font-medium">
                @foreach([
                    'all' => 'All (22)',
                    'people' => 'People & AML',
                    'work' => 'Work & Deadlines',
                    'docs' => 'Portal & Signing',
                    'money' => 'Money & Sync',
                    'stage2' => 'Stage 2 AI',
                ] as $catKey => $catLabel)
                    <button type="button" @click="activeCategory = '{{ $catKey }}'"
                            class="px-3 py-1.5 rounded-lg transition"
                            :class="activeCategory === '{{ $catKey }}' ? 'bg-ledger-navy text-white' : 'text-slate-600 hover:text-ledger-navy'">
                        {{ $catLabel }}
                    </button>
                @endforeach
            </div>
        </div>

        @php
            $modules = [
                ['num' => '01', 'cat' => 'people', 'name' => 'User Management & Approvals', 'desc' => '6-role hierarchy (Partner to Client) with multi-level Partner approval gates on sensitive actions.'],
                ['num' => '02', 'cat' => 'people', 'name' => 'Client Type Engine', 'desc' => 'Solo Practice, Limited Company, and Partnership templates driving dynamic forms and deadlines.'],
                ['num' => '03', 'cat' => 'people', 'name' => 'Practice Dashboard', 'desc' => 'Real-time overview of open tasks, unassigned items, pending approvals, deadlines, and receivables.'],
                ['num' => '04', 'cat' => 'people', 'name' => 'Client Management', 'desc' => 'Unified client file folder with Details, Documents, Tasks, Billing, Notes, AML, and Portal tabs.'],
                ['num' => '05', 'cat' => 'people', 'name' => 'Companies House Onboarding', 'desc' => 'Instant UK registry lookup, auto-filled directors & year-end, plus nightly change alerts.'],
                ['num' => '06', 'cat' => 'people', 'name' => 'Bulk CSV Onboarding', 'desc' => 'Sample template, pre-import row validation, inline mistake fixing, and batch import.'],
                ['num' => '07', 'cat' => 'people', 'name' => 'AML / KYC Compliance', 'desc' => 'Photo ID & Proof of Address vault, risk scoring (Low/Med/High), re-check dates, and immutable logs.'],
                ['num' => '08', 'cat' => 'work', 'name' => 'Task Management', 'desc' => 'My Tasks, Unassigned, and Overdue filters with To do, Working, Waiting for client, and Done states.'],
                ['num' => '09', 'cat' => 'work', 'name' => 'Workflow Recipes', 'desc' => 'Reusable multi-step job templates that generate tasks automatically on monthly/quarterly/yearly cycles.'],
                ['num' => '10', 'cat' => 'work', 'name' => 'Deadline Management', 'desc' => 'Traffic-light UK diary for VAT, PAYE, Self Assessment, CT600, Annual Accounts, and Confirmation Statements.'],
                ['num' => '11', 'cat' => 'work', 'name' => 'Automated Reminders', 'desc' => 'Configurable chase intervals that auto-stop on upload/filing and escalate to managers if ignored.'],
                ['num' => '12', 'cat' => 'docs', 'name' => 'Branded Client Portal', 'desc' => 'Private room with magic-link access: Please Upload, Please Sign, and Accountant Messages.'],
                ['num' => '13', 'cat' => 'docs', 'name' => 'Document Management', 'desc' => 'Encrypted private vault with client folders, version history (v1, v2...), and access audit logs.'],
                ['num' => '14', 'cat' => 'docs', 'name' => 'E-Signatures', 'desc' => 'Touch/mouse canvas signing with IP address, user-agent, timestamp, and archived audit certificate.'],
                ['num' => '15', 'cat' => 'docs', 'name' => 'Proposals & Engagement Letters', 'desc' => 'Merge-tag templates that trigger onboarding and initial billing automatically upon client signature.'],
                ['num' => '16', 'cat' => 'money', 'name' => 'Time & TnM Billing', 'desc' => 'Live work timer, client hourly rate overrides, batch VAT invoice builder, and payment tracking.'],
                ['num' => '17', 'cat' => 'money', 'name' => 'Xero, QuickBooks & FreeAgent', 'desc' => 'Two-way invoice and payment sync with transparent sync error surfacing.'],
                ['num' => '18', 'cat' => 'stage2', 'name' => 'Performance Dashboards', 'desc' => 'Customizable widgets for team capacity, workflow stage bottlenecks, and MoM comparisons.'],
                ['num' => '19', 'cat' => 'work', 'name' => 'Job Scheduling', 'desc' => '30-day lookahead work calendar with staff capacity strips and inline job rescheduling.'],
                ['num' => '20', 'cat' => 'money', 'name' => 'Commercial Management', 'desc' => '30/60/90+ day AR aging buckets, WIP visibility, unassigned jobs, and under-billed client alerts.'],
                ['num' => '21', 'cat' => 'stage2', 'name' => 'Employee Engagement Pulse', 'desc' => 'Anonymous monthly team wellbeing & workload surveys with leadership trend aggregation.'],
                ['num' => '22', 'cat' => 'stage2', 'name' => 'AI Practice Summary & Q&A', 'desc' => 'Monday morning executive briefings and natural-language Q&A backed by live practice data.'],
            ];
        @endphp

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($modules as $mod)
                <div x-show="activeCategory === 'all' || activeCategory === '{{ $mod['cat'] }}'"
                     class="p-5 rounded-xl border border-slate-200 bg-ledger-canvas/60 hover:bg-white hover:border-ledger-cobalt/40 hover:shadow-sm transition">
                    <div class="flex items-center justify-between mb-2">
                        <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-ledger-navy text-white">MOD {{ $mod['num'] }}</span>
                        @if($mod['cat'] === 'stage2')
                            <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-teal-100 text-teal-800">Stage 2</span>
                        @endif
                    </div>
                    <h3 class="font-semibold text-ledger-navy text-base">{{ $mod['name'] }}</h3>
                    <p class="mt-1.5 text-xs sm:text-sm text-slate-600 leading-relaxed">{{ $mod['desc'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Dual Experience Section --}}
<section id="dual-experience" class="py-16 lg:py-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-ledger-navy text-white rounded-2xl p-8 shadow-sm space-y-4">
            <span class="inline-flex px-3 py-1 rounded-full text-xs font-semibold bg-white/10 text-teal-300">For Practice Staff &amp; Partners</span>
            <h3 class="text-2xl font-bold">Total Operational Clarity</h3>
            <ul class="space-y-2.5 text-sm text-slate-200">
                <li class="flex items-start gap-2.5"><span class="text-teal-400 font-bold">&check;</span> Role-based permissions with Partner sign-off on invoice cancellations.</li>
                <li class="flex items-start gap-2.5"><span class="text-teal-400 font-bold">&check;</span> Automated workflow recipes so annual accounts and VAT cycles never slip.</li>
                <li class="flex items-start gap-2.5"><span class="text-teal-400 font-bold">&check;</span> Commercial WIP, 30/60/90+ AR aging, and scope-creep profitability flags.</li>
            </ul>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-8 shadow-sm space-y-4">
            <span class="inline-flex px-3 py-1 rounded-full text-xs font-semibold bg-teal-100 text-teal-800">For Your Clients</span>
            <h3 class="text-2xl font-bold text-ledger-navy">Zero-Jargon Client Room</h3>
            <ul class="space-y-2.5 text-sm text-slate-600">
                <li class="flex items-start gap-2.5"><span class="text-ledger-teal font-bold">&check;</span> One-click 7-day magic links—no forgotten passwords or clunky portals.</li>
                <li class="flex items-start gap-2.5"><span class="text-ledger-teal font-bold">&check;</span> Three clear cards: <strong>Please Upload</strong>, <strong>Please Sign</strong>, and <strong>Messages</strong>.</li>
                <li class="flex items-start gap-2.5"><span class="text-ledger-teal font-bold">&check;</span> Uploading receipts immediately stops automated chasing reminders.</li>
            </ul>
        </div>
    </div>
</section>

{{-- Security & Compliance Section --}}
<section id="security" class="py-12 bg-slate-100 border-t border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 md:grid-cols-3 gap-6 text-sm">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <p class="font-semibold text-ledger-navy">Private Encrypted Vault</p>
            <p class="mt-1 text-xs text-slate-600">All client IDs, bank statements, and signed contracts are stored outside public web roots with SHA-256 checksums and download audit logs.</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <p class="font-semibold text-ledger-navy">Inspector-Ready AML Trails</p>
            <p class="mt-1 text-xs text-slate-600">Every identity check, PEP escalation, and periodic re-check writes an immutable timestamped record for regulatory inspection.</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <p class="font-semibold text-ledger-navy">Verifiable E-Signatures</p>
            <p class="mt-1 text-xs text-slate-600">Every executed engagement letter records sent, opened, and signed timestamps alongside the signer's IP address and certificate.</p>
        </div>
    </div>
</section>

{{-- Final CTA & Footer --}}
<footer class="bg-ledger-navy-dark text-slate-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 flex flex-col sm:flex-row items-center justify-between gap-6 border-b border-white/10">
        <div>
            <h2 class="text-xl font-bold text-white">Ready to run your accounting practice in one place?</h2>
            <p class="text-sm text-slate-400 mt-1">Sign in as Partner, Manager, Accountant, or Client to explore the live system.</p>
        </div>
        <a href="{{ route('login') }}" class="px-6 py-3 rounded-xl bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-semibold shadow-sm shrink-0">
            Sign In Now
        </a>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-400">
        <span>&copy; {{ date('Y') }} LedgerFlow Practice. UK Accounting Practice Management Suite.</span>
        <span>Modules 1–22 &middot; Stage 1 &amp; Stage 2 Ready</span>
    </div>
</footer>
</body>
</html>
