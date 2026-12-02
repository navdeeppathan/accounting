<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — LedgerFlow Practice</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-ledger-canvas text-slate-900 h-screen overflow-hidden" x-data="{ sidebarOpen: false }">
@php
    $currentUser = auth()->user();
    $pendingApprovalsCount = \App\Models\ApprovalRequest::where('status', 'pending')->count();
@endphp

<div class="h-screen overflow-hidden flex">
    {{-- Mobile Backdrop --}}
    <div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false"
         class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden" style="display: none;"></div>

    {{-- Left Sidebar (Fixed Deep Ledger Navy with Scrollable Nav Tabs) --}}
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-40 w-64 h-full bg-ledger-navy text-slate-200 flex flex-col transition-transform duration-200 ease-in-out lg:translate-x-0 lg:static shrink-0">
        {{-- Brand --}}
        <div class="h-16 shrink-0 px-5 flex items-center justify-between border-b border-white/10">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 text-white font-semibold tracking-tight">
                <span class="w-8 h-8 rounded-lg bg-ledger-teal/20 border border-teal-400/30 flex items-center justify-center text-teal-300">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M3 12h18M3 18h10M16 16l2 2 4-4"/>
                    </svg>
                </span>
                <span>LedgerFlow</span>
            </a>
            <button @click="sidebarOpen = false" class="lg:hidden text-slate-300 hover:text-white">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Navigation --}}
        <nav class="flex-1 min-h-0 px-3 py-4 space-y-6 overflow-y-auto sidebar-scroll text-sm">
            <div>
                <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Practice Office</p>
                <div class="space-y-1">
                    <a href="{{ route('dashboard') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('dashboard') ? 'bg-ledger-navy-light text-white font-medium border-l-2 border-teal-400' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                        </svg>
                        <span>Practice Dashboard</span>
                    </a>

                    <a href="{{ route('clients.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('clients.*') ? 'bg-ledger-navy-light text-white font-medium border-l-2 border-teal-400' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                        <span>Clients</span>
                    </a>

                    <a href="{{ route('onboarding.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('onboarding.*') ? 'bg-ledger-navy-light text-white font-medium border-l-2 border-teal-400' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <span>Companies House</span>
                    </a>

                    <a href="{{ route('bulk-onboarding.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('bulk-onboarding.*') ? 'bg-ledger-navy-light text-white font-medium border-l-2 border-teal-400' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                        </svg>
                        <span>Bulk Import</span>
                    </a>

                    <a href="{{ route('aml.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('aml.*') ? 'bg-ledger-navy-light text-white font-medium border-l-2 border-teal-400' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>AML / KYC</span>
                    </a>
                </div>
            </div>

            <div>
                <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Work &amp; Deadlines</p>
                <div class="space-y-1">
                    <a href="{{ route('tasks.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('tasks.*') ? 'bg-ledger-navy-light text-white font-medium border-l-2 border-teal-400' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                        </svg>
                        <span>My Tasks</span>
                    </a>

                    <a href="{{ route('workflows.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('workflows.*') ? 'bg-ledger-navy-light text-white font-medium border-l-2 border-teal-400' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                        </svg>
                        <span>Workflows</span>
                    </a>

                    <a href="{{ route('deadlines.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('deadlines.*') ? 'bg-ledger-navy-light text-white font-medium border-l-2 border-teal-400' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span>Deadlines</span>
                    </a>

                    <a href="{{ route('reminders.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('reminders.*') ? 'bg-ledger-navy-light text-white font-medium border-l-2 border-teal-400' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                        <span>Reminders</span>
                    </a>

                    <a href="{{ route('schedule.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('schedule.*') ? 'bg-ledger-navy-light text-white font-medium border-l-2 border-teal-400' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Job Schedule</span>
                    </a>
                </div>
            </div>

            <div>
                <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Docs, Signing &amp; Money</p>
                <div class="space-y-1">
                    <a href="{{ route('documents.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('documents.*') ? 'bg-ledger-navy-light text-white font-medium border-l-2 border-teal-400' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        </svg>
                        <span>Document Vault</span>
                    </a>

                    <a href="{{ route('proposals.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('proposals.*') ? 'bg-ledger-navy-light text-white font-medium border-l-2 border-teal-400' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span>Proposals &amp; Letters</span>
                    </a>

                    <a href="{{ route('signatures.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('signatures.*') ? 'bg-ledger-navy-light text-white font-medium border-l-2 border-teal-400' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                        </svg>
                        <span>E-Signatures</span>
                    </a>

                    <a href="{{ route('billing.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('billing.*') ? 'bg-ledger-navy-light text-white font-medium border-l-2 border-teal-400' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Time &amp; Billing</span>
                    </a>

                    <a href="{{ route('commercial.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('commercial.*') ? 'bg-ledger-navy-light text-white font-medium border-l-2 border-teal-400' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/>
                        </svg>
                        <span>Commercial Health</span>
                    </a>

                    <a href="{{ route('integrations.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('integrations.*') ? 'bg-ledger-navy-light text-white font-medium border-l-2 border-teal-400' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                        </svg>
                        <span>Xero &amp; QuickBooks</span>
                    </a>
                </div>
            </div>

            <div>
                <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Governance &amp; Setup</p>
                <div class="space-y-1">
                    <a href="{{ route('users.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('users.*') ? 'bg-ledger-navy-light text-white font-medium border-l-2 border-teal-400' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span>Users &amp; Roles</span>
                    </a>

                    <a href="{{ route('approvals.index') }}"
                       class="flex items-center justify-between px-3 py-2 rounded-lg transition {{ request()->routeIs('approvals.*') ? 'bg-ledger-navy-light text-white font-medium border-l-2 border-teal-400' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <span class="flex items-center gap-3">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                            <span>Approvals</span>
                        </span>
                        @if($pendingApprovalsCount > 0)
                            <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-amber-400 text-amber-950 tabular-nums">
                                {{ $pendingApprovalsCount }}
                            </span>
                        @endif
                    </a>

                    <a href="{{ route('client-types.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('client-types.*') ? 'bg-ledger-navy-light text-white font-medium border-l-2 border-teal-400' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                        </svg>
                        <span>Client Types</span>
                    </a>
                </div>
            </div>

            <div>
                <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Stage 2 Insights</p>
                <div class="space-y-1">
                    <a href="{{ route('performance.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('performance.*') ? 'bg-ledger-navy-light text-white font-medium border-l-2 border-teal-400' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                        <span>Performance</span>
                    </a>

                    <a href="{{ route('engagement.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('engagement.*') ? 'bg-ledger-navy-light text-white font-medium border-l-2 border-teal-400' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Employee Pulse</span>
                    </a>

                    <a href="{{ route('ai-summary.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ request()->routeIs('ai-summary.*') ? 'bg-ledger-navy-light text-white font-medium border-l-2 border-teal-400' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                        <span>AI Practice Summary</span>
                    </a>
                </div>
            </div>
        </nav>

        {{-- Logged-in User Footer --}}
        <div class="shrink-0 p-4 border-t border-white/10 bg-ledger-navy-dark">
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-white truncate">{{ $currentUser->name }}</p>
                    <p class="text-xs text-teal-300 truncate">{{ $currentUser->role?->name }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Sign out" class="p-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Main Workspace --}}
    <div class="flex-1 flex flex-col min-w-0 h-full overflow-hidden">
        {{-- Top Bar --}}
        <header class="h-16 shrink-0 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between gap-4 z-20">
            <div class="flex items-center gap-3 min-w-0">
                <button @click="sidebarOpen = true" class="lg:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <div class="min-w-0">
                    <h1 class="text-lg font-semibold text-ledger-navy truncate">@yield('page_title', 'Practice Overview')</h1>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <span class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                    <span class="w-2 h-2 rounded-full bg-ledger-teal"></span>
                    {{ $currentUser->role?->name }}
                </span>

                @if($pendingApprovalsCount > 0 && $currentUser->canApproveLevel(\App\Models\Role::LEVEL_MANAGER))
                    <a href="{{ route('approvals.index') }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-amber-100 text-amber-800 hover:bg-amber-200 transition tabular-nums">
                        <span>{{ $pendingApprovalsCount }} Pending Approval{{ $pendingApprovalsCount > 1 ? 's' : '' }}</span>
                    </a>
                @endif
            </div>
        </header>

        {{-- Scrollable Main Area --}}
        <div class="flex-1 min-h-0 overflow-y-auto">
            {{-- Alerts --}}
            <div class="px-4 sm:px-6 pt-5 space-y-3">
                @if(session('success'))
                    <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center justify-between">
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm">
                        <p class="font-semibold mb-1">Please fix the following:</p>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            {{-- Page Content --}}
            <main class="p-4 sm:p-6">
                @yield('content')
            </main>
        </div>
    </div>
</div>
</body>
</html>
