<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Services\CompaniesHouseService;
use Illuminate\Console\Command;

class SyncCompaniesHouseCommand extends Command
{
    protected $signature = 'clients:sync-companies-house';

    protected $description = 'Nightly sync of registered UK companies against Companies House to detect address or status changes';

    public function handle(CompaniesHouseService $companiesHouse): int
    {
        $clients = Client::whereNotNull('company_number')
            ->where('company_number', '!=', '')
            ->get();

        $totalAlerts = 0;

        foreach ($clients as $client) {
            $alerts = $companiesHouse->syncClient($client);
            $totalAlerts += count($alerts);
        }

        $this->info("Synced {$clients->count()} client(s); detected {$totalAlerts} change alert(s).");

        return self::SUCCESS;
    }
}
