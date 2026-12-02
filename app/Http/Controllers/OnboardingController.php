<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\ClientType;
use App\Models\User;
use App\Services\CompaniesHouseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function index(Request $request, CompaniesHouseService $companiesHouse): View
    {
        $query = $request->string('q')->trim()->toString();
        $results = $query !== '' ? $companiesHouse->searchCompanies($query) : ['source' => $companiesHouse->hasLiveKey() ? 'live' : 'demo', 'items' => []];

        $selectedProfile = null;
        if ($request->filled('company_number')) {
            $selectedProfile = $companiesHouse->getCompanyProfile($request->string('company_number')->toString());
        }

        $clientTypes = ClientType::where('is_active', true)->orderBy('name')->get();
        $managers = User::whereHas('role', fn ($q) => $q->whereIn('slug', ['partner', 'manager', 'accountant']))
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('modules.onboarding.index', [
            'query' => $query,
            'results' => $results,
            'selectedProfile' => $selectedProfile,
            'clientTypes' => $clientTypes,
            'managers' => $managers,
            'hasLiveKey' => $companiesHouse->hasLiveKey(),
        ]);
    }

    public function lookup(Request $request, CompaniesHouseService $companiesHouse): JsonResponse
    {
        $query = $request->string('q')->trim()->toString();

        return response()->json($companiesHouse->searchCompanies($query));
    }

    public function store(Request $request, CompaniesHouseService $companiesHouse): RedirectResponse
    {
        $validated = $request->validate([
            'company_number' => ['required', 'string', 'max:32'],
            'client_type_id' => ['required', 'exists:client_types,id'],
            'account_manager_id' => ['nullable', 'exists:users,id'],
            'email' => ['nullable', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:40'],
            'utr_number' => ['nullable', 'string', 'max:30'],
            'vat_number' => ['nullable', 'string', 'max:30'],
        ]);

        $existing = Client::where('company_number', $validated['company_number'])->first();
        if ($existing) {
            return redirect()->route('clients.show', $existing)
                ->withErrors(['company_number' => "Company {$validated['company_number']} is already onboarded as {$existing->company_name}."]);
        }

        $profile = $companiesHouse->getCompanyProfile($validated['company_number']);
        if (!$profile) {
            return back()->withErrors(['company_number' => 'Could not fetch company details from Companies House.']);
        }

        $client = Client::create([
            'client_type_id' => $validated['client_type_id'],
            'account_manager_id' => $validated['account_manager_id'] ?? auth()->id(),
            'company_name' => $profile['company_name'],
            'company_number' => $profile['company_number'],
            'company_status' => $profile['company_status'] ?? 'Active',
            'incorporation_date' => $profile['incorporation_date'] ?? null,
            'accounting_ref_date' => $profile['accounting_ref_date'] ?? null,
            'utr_number' => $validated['utr_number'] ?? null,
            'vat_number' => $validated['vat_number'] ?? null,
            'address_line_1' => $profile['address_line_1'] ?? null,
            'address_line_2' => $profile['address_line_2'] ?? null,
            'city' => $profile['city'] ?? null,
            'postcode' => $profile['postcode'] ?? null,
            'country' => $profile['country'] ?? 'United Kingdom',
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'onboarding_status' => 'onboarding',
            'companies_house_payload' => $profile,
            'companies_house_synced_at' => now(),
        ]);

        foreach (($profile['officers'] ?? []) as $idx => $officer) {
            $client->contacts()->create([
                'name' => $officer['name'] ?? 'Director',
                'role_title' => $officer['role'] ?? 'Director',
                'email' => $idx === 0 ? ($validated['email'] ?? null) : null,
                'is_primary' => $idx === 0,
            ]);
        }

        $client->provisionDefaultFolders();
        $client->provisionOnboardingTasks(auth()->id());

        ActivityLog::record(
            'client.onboarded_ch',
            "Onboarded {$client->company_name} (#{$client->company_number}) via Companies House lookup.",
            $client,
            auth()->id(),
            $request
        );

        return redirect()->route('clients.show', $client)
            ->with('success', "{$client->company_name} onboarded with Companies House data, folders, and onboarding checklist.");
    }
}
