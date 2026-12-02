@extends('layouts.guest')

@section('title', 'Sign In')

@section('content')
<div x-data="{ email: '{{ old('email') }}', password: '' }">
    <h2 class="text-xl font-semibold text-ledger-navy mb-1">Sign in to your account</h2>
    <p class="text-sm text-slate-500 mb-6">Access the practice workspace or your client room.</p>

    @if($errors->any())
        <div class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email address</label>
            <input id="email" name="email" type="email" x-model="email" required autofocus
                   class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-ledger-cobalt focus:ring-2 focus:ring-ledger-cobalt/20 outline-none">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
            <input id="password" name="password" type="password" x-model="password" required
                   class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-ledger-cobalt focus:ring-2 focus:ring-ledger-cobalt/20 outline-none">
        </div>

        <div class="flex items-center justify-between text-sm">
            <label class="inline-flex items-center gap-2 text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-ledger-cobalt focus:ring-ledger-cobalt">
                <span>Remember me</span>
            </label>
        </div>

        <button type="submit"
                class="w-full py-2.5 px-4 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white font-medium text-sm transition shadow-sm">
            Sign in
        </button>
    </form>

    @if(app()->environment('local'))
        <div class="mt-6 pt-5 border-t border-slate-200">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2.5">Local Demo Accounts (Password: <code class="font-mono text-slate-600">password</code>)</p>
            <div class="grid grid-cols-2 gap-2 text-xs">
                <button type="button" @click="email='partner@ledgerflow.test'; password='password'"
                        class="text-left px-2.5 py-2 rounded-lg border border-slate-200 hover:border-ledger-cobalt hover:bg-blue-50/40 transition">
                    <span class="font-semibold text-ledger-navy block">Partner</span>
                    <span class="text-slate-500 truncate block">partner@ledgerflow.test</span>
                </button>
                <button type="button" @click="email='manager@ledgerflow.test'; password='password'"
                        class="text-left px-2.5 py-2 rounded-lg border border-slate-200 hover:border-ledger-cobalt hover:bg-blue-50/40 transition">
                    <span class="font-semibold text-ledger-navy block">Manager</span>
                    <span class="text-slate-500 truncate block">manager@ledgerflow.test</span>
                </button>
                <button type="button" @click="email='ravi@ledgerflow.test'; password='password'"
                        class="text-left px-2.5 py-2 rounded-lg border border-slate-200 hover:border-ledger-cobalt hover:bg-blue-50/40 transition">
                    <span class="font-semibold text-ledger-navy block">Jr. Accountant</span>
                    <span class="text-slate-500 truncate block">ravi@ledgerflow.test</span>
                </button>
                <button type="button" @click="email='bakery@sunrise.test'; password='password'"
                        class="text-left px-2.5 py-2 rounded-lg border border-slate-200 hover:border-ledger-cobalt hover:bg-blue-50/40 transition">
                    <span class="font-semibold text-ledger-teal block">Client Portal</span>
                    <span class="text-slate-500 truncate block">bakery@sunrise.test</span>
                </button>
            </div>
        </div>
    @endif
</div>
@endsection
