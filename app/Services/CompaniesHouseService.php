<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\CompaniesHouseAlert;
use Illuminate\Support\Facades\Http;

class CompaniesHouseService
{
    private ?string $apiKey;
    private string $baseUrl;

    public function __construct()
    {
        $this->apiKey = config('services.companies_house.api_key');
        $this->baseUrl = rtrim((string) config('services.companies_house.base_url', 'https://api.company-information.service.gov.uk'), '/');
    }

    public function hasLiveKey(): bool
    {
        return !empty($this->apiKey);
    }

    /**
     * Search Companies House by company name or number.
     *
     * @return array{source: string, items: array<int, array<string, mixed>>}
     */
    public function searchCompanies(string $query): array
    {
        $query = trim($query);
        if ($query === '') {
            return ['source' => $this->hasLiveKey() ? 'live' : 'demo', 'items' => []];
        }

        if ($this->hasLiveKey()) {
            $response = Http::withBasicAuth($this->apiKey, '')
                ->timeout(10)
                ->get("{$this->baseUrl}/search/companies", [
                    'q' => $query,
                    'items_per_page' => 10,
                ]);

            if ($response->successful()) {
                $items = collect($response->json('items', []))->map(function (array $item) {
                    $address = $item['address'] ?? [];
                    return [
                        'company_number' => $item['company_number'] ?? '',
                        'company_name' => $item['title'] ?? '',
                        'company_status' => ucfirst((string) ($item['company_status'] ?? 'active')),
                        'incorporation_date' => $item['date_of_creation'] ?? null,
                        'address_snippet' => $item['address_snippet'] ?? trim(implode(', ', array_filter([
                            $address['address_line_1'] ?? null,
                            $address['locality'] ?? null,
                            $address['postal_code'] ?? null,
                        ]))),
                    ];
                })->values()->all();

                return ['source' => 'live', 'items' => $items];
            }
        }

        // Sandbox / Demo UK Registry fallback when COMPANIES_HOUSE_API_KEY is not configured
        $demoCatalog = $this->demoCatalog();
        $needle = strtolower($query);
        $matched = array_values(array_filter($demoCatalog, function (array $row) use ($needle) {
            return str_contains(strtolower($row['company_name']), $needle)
                || str_contains(strtolower($row['company_number']), $needle);
        }));

        if (empty($matched) && preg_match('/^[0-9A-Za-z]{6,10}$/', $query)) {
            $matched[] = [
                'company_number' => strtoupper($query),
                'company_name' => 'Demo UK Company ' . strtoupper($query) . ' Ltd',
                'company_status' => 'Active',
                'incorporation_date' => '2021-04-12',
                'address_snippet' => '10 Bishopsgate, London, EC2N 4BQ',
            ];
        }

        return ['source' => 'demo', 'items' => $matched];
    }

    /**
     * Fetch full company profile & active officers.
     *
     * @return array<string, mixed>|null
     */
    public function getCompanyProfile(string $companyNumber): ?array
    {
        $companyNumber = strtoupper(trim($companyNumber));
        if ($companyNumber === '') {
            return null;
        }

        if ($this->hasLiveKey()) {
            $profileResp = Http::withBasicAuth($this->apiKey, '')
                ->timeout(10)
                ->get("{$this->baseUrl}/company/{$companyNumber}");

            if ($profileResp->successful()) {
                $data = $profileResp->json();
                $officersResp = Http::withBasicAuth($this->apiKey, '')
                    ->timeout(10)
                    ->get("{$this->baseUrl}/company/{$companyNumber}/officers");

                $officers = [];
                if ($officersResp->successful()) {
                    $officers = collect($officersResp->json('items', []))
                        ->whereNull('resigned_on')
                        ->take(5)
                        ->map(fn (array $o) => [
                            'name' => $o['name'] ?? 'Director',
                            'role' => ucfirst(str_replace('-', ' ', (string) ($o['officer_role'] ?? 'director'))),
                        ])
                        ->values()
                        ->all();
                }

                $addr = $data['registered_office_address'] ?? [];
                $ard = $data['accounts']['accounting_reference_date'] ?? null;
                $ardFormatted = $ard && isset($ard['month'], $ard['day'])
                    ? sprintf('%02d-%02d', (int) $ard['month'], (int) $ard['day'])
                    : null;

                return [
                    'source' => 'live',
                    'company_number' => $data['company_number'] ?? $companyNumber,
                    'company_name' => $data['company_name'] ?? '',
                    'company_status' => ucfirst((string) ($data['company_status'] ?? 'Active')),
                    'incorporation_date' => $data['date_of_creation'] ?? null,
                    'accounting_ref_date' => $ardFormatted,
                    'address_line_1' => $addr['address_line_1'] ?? null,
                    'address_line_2' => $addr['address_line_2'] ?? null,
                    'city' => $addr['locality'] ?? null,
                    'postcode' => $addr['postal_code'] ?? null,
                    'country' => $addr['country'] ?? 'United Kingdom',
                    'officers' => $officers,
                    'raw' => $data,
                ];
            }
        }

        foreach ($this->demoCatalog() as $item) {
            if (strtoupper($item['company_number']) === $companyNumber) {
                return $item['profile'];
            }
        }

        return [
            'source' => 'demo',
            'company_number' => $companyNumber,
            'company_name' => 'Demo UK Company ' . $companyNumber . ' Ltd',
            'company_status' => 'Active',
            'incorporation_date' => '2021-04-12',
            'accounting_ref_date' => '03-31',
            'address_line_1' => '10 Bishopsgate',
            'address_line_2' => 'Suite 400',
            'city' => 'London',
            'postcode' => 'EC2N 4BQ',
            'country' => 'United Kingdom',
            'officers' => [
                ['name' => 'Alex Morgan', 'role' => 'Director'],
            ],
            'raw' => ['demo' => true],
        ];
    }

    /**
     * Nightly or on-demand sync: detects changes and generates alerts.
     *
     * @return array<int, CompaniesHouseAlert>
     */
    public function syncClient(Client $client, ?int $actorId = null): array
    {
        if (empty($client->company_number)) {
            return [];
        }

        $profile = $this->getCompanyProfile($client->company_number);
        if (!$profile) {
            return [];
        }

        $alerts = [];

        $oldAddress = trim(implode(', ', array_filter([$client->address_line_1, $client->city, $client->postcode])));
        $newAddress = trim(implode(', ', array_filter([$profile['address_line_1'] ?? null, $profile['city'] ?? null, $profile['postcode'] ?? null])));

        if ($oldAddress !== '' && $newAddress !== '' && strcasecmp($oldAddress, $newAddress) !== 0) {
            $alerts[] = CompaniesHouseAlert::create([
                'client_id' => $client->id,
                'change_type' => 'address_changed',
                'old_value' => $oldAddress,
                'new_value' => $newAddress,
                'detected_at' => now(),
            ]);
        }

        if (!empty($client->company_status) && !empty($profile['company_status']) && strcasecmp($client->company_status, $profile['company_status']) !== 0) {
            $alerts[] = CompaniesHouseAlert::create([
                'client_id' => $client->id,
                'change_type' => 'status_changed',
                'old_value' => $client->company_status,
                'new_value' => $profile['company_status'],
                'detected_at' => now(),
            ]);
        }

        $client->update([
            'company_status' => $profile['company_status'] ?? $client->company_status,
            'incorporation_date' => $profile['incorporation_date'] ?? $client->incorporation_date,
            'accounting_ref_date' => $profile['accounting_ref_date'] ?? $client->accounting_ref_date,
            'address_line_1' => $profile['address_line_1'] ?? $client->address_line_1,
            'address_line_2' => $profile['address_line_2'] ?? $client->address_line_2,
            'city' => $profile['city'] ?? $client->city,
            'postcode' => $profile['postcode'] ?? $client->postcode,
            'companies_house_payload' => $profile,
            'companies_house_synced_at' => now(),
        ]);

        if (!empty($alerts)) {
            ActivityLog::record(
                'companies_house.changes_detected',
                count($alerts) . " Companies House change(s) detected for {$client->company_name}.",
                $client,
                $actorId
            );
        }

        return $alerts;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function demoCatalog(): array
    {
        return [
            [
                'company_number' => '12345678',
                'company_name' => 'Sunrise Bakery Ltd',
                'company_status' => 'Active',
                'incorporation_date' => '2019-06-15',
                'address_snippet' => '42 High Street, London, E1 6AN',
                'profile' => [
                    'source' => 'demo',
                    'company_number' => '12345678',
                    'company_name' => 'Sunrise Bakery Ltd',
                    'company_status' => 'Active',
                    'incorporation_date' => '2019-06-15',
                    'accounting_ref_date' => '03-31',
                    'address_line_1' => '42 High Street',
                    'address_line_2' => null,
                    'city' => 'London',
                    'postcode' => 'E1 6AN',
                    'country' => 'United Kingdom',
                    'officers' => [
                        ['name' => 'Oliver Baker', 'role' => 'Director'],
                    ],
                    'raw' => ['demo' => true],
                ],
            ],
            [
                'company_number' => '09876543',
                'company_name' => 'Thames Valley Logistics Ltd',
                'company_status' => 'Active',
                'incorporation_date' => '2017-11-02',
                'address_snippet' => '88 King Street, Reading, RG1 2HF',
                'profile' => [
                    'source' => 'demo',
                    'company_number' => '09876543',
                    'company_name' => 'Thames Valley Logistics Ltd',
                    'company_status' => 'Active',
                    'incorporation_date' => '2017-11-02',
                    'accounting_ref_date' => '12-31',
                    'address_line_1' => '88 King Street',
                    'address_line_2' => 'Unit 4',
                    'city' => 'Reading',
                    'postcode' => 'RG1 2HF',
                    'country' => 'United Kingdom',
                    'officers' => [
                        ['name' => 'Claire Bennett', 'role' => 'Managing Director'],
                        ['name' => 'David Patel', 'role' => 'Finance Director'],
                    ],
                    'raw' => ['demo' => true],
                ],
            ],
            [
                'company_number' => '11223344',
                'company_name' => 'Greenleaf Artisan Roasters Ltd',
                'company_status' => 'Active',
                'incorporation_date' => '2022-02-18',
                'address_snippet' => '19 Harbour Road, Bristol, BS1 4TR',
                'profile' => [
                    'source' => 'demo',
                    'company_number' => '11223344',
                    'company_name' => 'Greenleaf Artisan Roasters Ltd',
                    'company_status' => 'Active',
                    'incorporation_date' => '2022-02-18',
                    'accounting_ref_date' => '09-30',
                    'address_line_1' => '19 Harbour Road',
                    'address_line_2' => null,
                    'city' => 'Bristol',
                    'postcode' => 'BS1 4TR',
                    'country' => 'United Kingdom',
                    'officers' => [
                        ['name' => 'Hannah Green', 'role' => 'Director'],
                    ],
                    'raw' => ['demo' => true],
                ],
            ],
        ];
    }
}
