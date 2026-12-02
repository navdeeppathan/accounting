<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ClientType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClientTypeController extends Controller
{
    public const AVAILABLE_DEADLINES = [
        'self_assessment' => 'Self Assessment Tax Return',
        'annual_accounts' => 'Annual Accounts',
        'corporation_tax' => 'Corporation Tax (CT600)',
        'confirmation_statement' => 'Companies House Confirmation Statement',
        'vat' => 'VAT Return',
        'payroll' => 'PAYE / Payroll',
        'tax_return' => 'Partnership Tax Return',
    ];

    public function index(): View
    {
        $clientTypes = ClientType::withCount('clients')->orderBy('name')->get();
        $availableDeadlines = self::AVAILABLE_DEADLINES;

        return view('modules.client_types.index', compact('clientTypes', 'availableDeadlines'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:client_types,name'],
            'description' => ['nullable', 'string', 'max:255'],
            'default_deadlines' => ['nullable', 'array'],
            'default_deadlines.*' => ['string', Rule::in(array_keys(self::AVAILABLE_DEADLINES))],
        ]);

        $clientType = ClientType::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name'], '_'),
            'description' => $validated['description'] ?? null,
            'default_deadlines' => $validated['default_deadlines'] ?? [],
            'required_fields_schema' => [
                ['name' => 'utr_number', 'label' => 'UTR Number', 'required' => true],
            ],
            'is_active' => true,
        ]);

        ActivityLog::record('client_type.created', "Created client type {$clientType->name}.", $clientType, auth()->id(), $request);

        return redirect()->route('client-types.index')->with('success', "Client type '{$clientType->name}' created.");
    }

    public function update(Request $request, ClientType $clientType): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('client_types', 'name')->ignore($clientType->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'default_deadlines' => ['nullable', 'array'],
            'default_deadlines.*' => ['string', Rule::in(array_keys(self::AVAILABLE_DEADLINES))],
            'is_active' => ['required', 'boolean'],
        ]);

        $clientType->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'default_deadlines' => $validated['default_deadlines'] ?? [],
            'is_active' => $validated['is_active'],
        ]);

        ActivityLog::record('client_type.updated', "Updated client type {$clientType->name}.", $clientType, auth()->id(), $request);

        return redirect()->route('client-types.index')->with('success', "Updated '{$clientType->name}'.");
    }
}
