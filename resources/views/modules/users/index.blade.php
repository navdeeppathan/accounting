@extends('layouts.app')

@section('title', 'Users & Roles')
@section('page_title', 'Module 1: Users & Role Hierarchy')

@section('content')
@php
    $canManage = auth()->user()->canApproveLevel(\App\Models\Role::LEVEL_MANAGER);
@endphp

<div class="space-y-6" x-data="{ showCreate: false, editUser: null }">
    {{-- Header Actions --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <form method="GET" action="{{ route('users.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name or email..."
                   class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-ledger-cobalt focus:ring-2 focus:ring-ledger-cobalt/20 outline-none">
            <select name="role" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-ledger-cobalt outline-none">
                <option value="">All Roles</option>
                @foreach($roles as $role)
                    <option value="{{ $role->slug }}" @selected(request('role') === $role->slug)>{{ $role->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-3.5 py-2 rounded-lg bg-slate-800 text-white text-sm font-medium hover:bg-slate-700 transition">
                Filter
            </button>
        </form>

        @if($canManage)
            <button @click="showCreate = true"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-medium transition shadow-sm">
                <span>+ Add Team / Client User</span>
            </button>
        @endif
    </div>

    {{-- Role Hierarchy Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        @foreach($roles as $role)
            <div class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-mono uppercase text-slate-400">Lvl {{ $role->hierarchy_level }}</span>
                    <span class="w-2 h-2 rounded-full {{ $role->hierarchy_level <= 2 ? 'bg-ledger-cobalt' : ($role->slug === 'client' ? 'bg-ledger-teal' : 'bg-slate-400') }}"></span>
                </div>
                <p class="mt-1 text-sm font-semibold text-ledger-navy">{{ $role->name }}</p>
                <p class="mt-0.5 text-[11px] text-slate-500 line-clamp-2">{{ $role->description }}</p>
            </div>
        @endforeach
    </div>

    {{-- Users Table --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 text-left">Name</th>
                        <th class="px-5 py-3 text-left">Role</th>
                        <th class="px-5 py-3 text-left">Job Title</th>
                        <th class="px-5 py-3 text-right">Hourly Rate</th>
                        <th class="px-5 py-3 text-left">Status</th>
                        @if($canManage)
                            <th class="px-5 py-3 text-right">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($users as $user)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-ledger-navy">{{ $user->name }}</p>
                                <p class="text-xs text-slate-500">{{ $user->email }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $user->role?->hierarchy_level <= 2 ? 'bg-blue-100 text-blue-800' : ($user->isClient() ? 'bg-teal-100 text-teal-800' : 'bg-slate-100 text-slate-700') }}">
                                    {{ $user->role?->name }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $user->job_title ?: '—' }}</td>
                            <td class="px-5 py-3.5 text-right font-mono tabular-nums text-slate-700">
                                &pound;{{ number_format((float) $user->hourly_rate, 2) }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $user->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                    {{ $user->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            @if($canManage)
                                <td class="px-5 py-3.5 text-right">
                                    <button type="button"
                                            @click="editUser = {{ Js::from([
                                                'id' => $user->id,
                                                'name' => $user->name,
                                                'email' => $user->email,
                                                'role_id' => $user->role_id,
                                                'job_title' => $user->job_title,
                                                'phone' => $user->phone,
                                                'hourly_rate' => $user->hourly_rate,
                                                'is_active' => $user->is_active ? '1' : '0',
                                            ]) }}"
                                            class="text-xs font-medium text-ledger-cobalt hover:underline">
                                        Edit
                                    </button>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-500">No users matched your filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Create User Modal --}}
    @if($canManage)
    <div x-show="showCreate" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="showCreate = false" class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-ledger-navy">Add User</h3>
                <button @click="showCreate = false" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>
            <form method="POST" action="{{ route('users.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Full Name *</label>
                        <input type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Email *</label>
                        <input type="email" name="email" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Role *</label>
                        <select name="role_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Hourly Rate (&pound;) *</label>
                        <input type="number" step="0.01" min="0" name="hourly_rate" value="50.00" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Job Title</label>
                        <input type="text" name="job_title" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Temporary Password *</label>
                        <input type="password" name="password" minlength="8" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showCreate = false" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-ledger-cobalt text-white text-sm font-medium hover:bg-ledger-cobalt-hover">Create User</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Edit User Modal --}}
    <div x-show="editUser !== null" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="editUser = null" class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg p-6" x-if="editUser">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-ledger-navy">Edit User</h3>
                <button @click="editUser = null" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>
            <form method="POST" :action="'/users/' + editUser.id" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Full Name *</label>
                        <input type="text" name="name" x-model="editUser.name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Email *</label>
                        <input type="email" name="email" x-model="editUser.email" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Role *</label>
                        <select name="role_id" x-model="editUser.role_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Hourly Rate (&pound;) *</label>
                        <input type="number" step="0.01" min="0" name="hourly_rate" x-model="editUser.hourly_rate" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Job Title</label>
                        <input type="text" name="job_title" x-model="editUser.job_title" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Account Status</label>
                        <select name="is_active" x-model="editUser.is_active" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editUser = null" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-ledger-cobalt text-white text-sm font-medium hover:bg-ledger-cobalt-hover">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
@endsection
