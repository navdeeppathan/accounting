<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign In') — LedgerFlow Practice</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-ledger-canvas text-slate-900 flex flex-col justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="sm:mx-auto sm:w-full sm:max-w-md text-center">
        <a href="{{ route('landing') }}" class="inline-flex items-center gap-3 px-4 py-2 rounded-xl bg-ledger-navy text-white shadow-sm hover:bg-ledger-navy-light transition">
            <svg class="w-6 h-6 text-teal-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M3 12h18M3 18h10M16 16l2 2 4-4"/>
            </svg>
            <span class="font-semibold tracking-tight text-lg">LedgerFlow Practice</span>
        </a>
        <p class="mt-3 text-sm text-slate-500">UK Accounting Practice Management &amp; Client Portal</p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white py-8 px-6 shadow-sm border border-slate-200 rounded-2xl sm:px-8">
            @yield('content')
        </div>
    </div>
</body>
</html>
