@extends('layouts.app')

@section('title', 'Client Types')
@section('page_title', 'Module 2: Client Types & Compliance Rules')

@section('content')
@php
    $canManage = auth()->user()->canApproveLevel(\App\Models\Role::LEVEL_MANAGER);
@endphp

<div class="space-y-6" x-data="{ showCreate: false }">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <p class="text-sm text-slate-600">
            Choosing a client type automatically selects the onboarding fields, tax deadlines, and workflow recipes.
        </p>
        @if($canManage)
            <button @click="showCreate = true"
                    class="shrink-0 px-4 py-2 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-medium transition shadow-sm">
                + New Client Type
            </button>
        @endif
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        @foreach($clientTypes as $type)
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="text-base font-semibold text-ledger-navy">{{ $type->name }}</h2>
                            <p class="text-xs font-mono text-slate-400">{{ $type->slug }}</p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold tabular-nums {{ $type->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                            {{ $type->clients_count }} client{{ $type->clients_count === 1 ? '' : 's' }}
                        </span>
                    </div>

                    <p class="mt-2 text-sm text-slate-600">{{ $type->description }}</p>

                    <div class="mt-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2">Auto-Generated Statutory Deadlines</p>
                        <div class="flex flex-wrap gap-1.5">
                            @forelse(($type->default_deadlines ?? []) as $deadline)
                                <span class="px-2 py-0.5 rounded-md text-xs font-medium bg-blue-50 text-blue-800 border border-blue-200/70">
                                    {{ $availableDeadlines[$deadline] ?? ucfirst(str_replace('_', ' ', $deadline)) }}
                                </span>
                            @empty
                                <span class="text-xs text-slate-400">None configured</span>
                            @endforelse
                        </div>
                    </div>

                    <div class="mt-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Required Onboarding Fields</p>
                        <ul class="text-xs text-slate-600 space-y-1">
                            @forelse(($type->required_fields_schema ?? []) as $field)
                                <li class="flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full {{ !empty($field['required']) ? 'bg-ledger-teal' : 'bg-slate-300' }}"></span>
                                    <span>{{ $field['label'] ?? $field['name'] }}</span>
                                    @if(!empty($field['required']))
                                        <span class="text-[10px] text-slate-400">(required)</span>
                                    @endif
                                </li>
                            @empty
                                <li class="text-slate-400">Standard company details</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if($canManage)
    <div x-show="showCreate" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="showCreate = false" class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-ledger-navy">Add Client Type</h3>
                <button @click="showCreate = false" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>
            <form method="POST" action="{{ route('client-types.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Type Name *</label>
                    <input type="text" name="name" required placeholder="e.g. Charity / Non-Profit"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Description</label>
                    <input type="text" name="description" placeholder="Short summary of entity rules"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-2">Default Statutory Deadlines</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        @foreach($availableDeadlines as $slug => $label)
                            <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                                <input type="checkbox" name="default_deadlines[]" value="{{ $slug }}" class="rounded border-slate-300 text-ledger-cobalt">
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showCreate = false" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-ledger-cobalt text-white text-sm font-medium hover:bg-ledger-cobalt-hover">Create Type</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
@endsection
