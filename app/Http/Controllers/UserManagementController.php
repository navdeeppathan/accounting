<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $roles = Role::orderBy('hierarchy_level')->get();

        $users = User::with('role')
            ->when($request->filled('role'), function ($query) use ($request) {
                $query->whereHas('role', fn ($r) => $r->where('slug', $request->string('role')));
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%' . $request->string('search')->trim() . '%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('modules.users.index', compact('users', 'roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'role_id' => ['required', 'exists:roles,id'],
            'job_title' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:40'],
            'hourly_rate' => ['required', 'numeric', 'min:0', 'max:9999.99'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role_id' => $validated['role_id'],
            'job_title' => $validated['job_title'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'hourly_rate' => $validated['hourly_rate'],
            'password' => Hash::make($validated['password']),
            'is_active' => true,
        ]);

        ActivityLog::record('user.created', "Added user {$user->name} ({$user->email}).", $user, auth()->id(), $request);

        return redirect()->route('users.index')->with('success', "{$user->name} has been added to the team.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($user->id)],
            'role_id' => ['required', 'exists:roles,id'],
            'job_title' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:40'],
            'hourly_rate' => ['required', 'numeric', 'min:0', 'max:9999.99'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($user->id === auth()->id() && !$validated['is_active']) {
            return back()->withErrors(['is_active' => 'You cannot deactivate your own active account.']);
        }

        $user->update($validated);

        ActivityLog::record('user.updated', "Updated profile/role for {$user->name}.", $user, auth()->id(), $request);

        return redirect()->route('users.index')->with('success', "Updated {$user->name}.");
    }
}
