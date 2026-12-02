<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Client Portal') — LedgerFlow Practice</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-ledger-canvas text-slate-900 min-h-screen flex flex-col">
    <header class="bg-ledger-navy text-white border-b border-white/10">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-lg bg-teal-400/20 border border-teal-400/30 flex items-center justify-center text-teal-300">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M3 12h18M3 18h10M16 16l2 2 4-4"/>
                    </svg>
                </span>
                <div>
                    <p class="font-semibold text-sm sm:text-base leading-tight">LedgerFlow Client Room</p>
                    <p class="text-[11px] text-slate-300">Private &amp; Encrypted Document Portal</p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <span class="hidden sm:inline text-xs text-slate-300">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-medium bg-white/10 hover:bg-white/20 text-white transition">
                        Sign out
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 py-8">
        @yield('content')
    </main>
</body>
</html>
