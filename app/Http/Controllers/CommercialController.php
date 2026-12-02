<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\PracticeJob;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\View\View;

class CommercialController extends Controller
{
    public function index(): View
    {
        $clients = Client::with(['clientType', 'accountManager', 'timeEntries', 'invoices'])->orderBy('company_name')->get();

        $clientCommercials = $clients->map(function (Client $client) {
            $hoursSpent = round($client->timeEntries->sum('duration_minutes') / 60, 2);
            $timeValue = round($client->timeEntries->sum(fn (TimeEntry $t) => $t->billableAmount()), 2);
            $wipValue = round($client->timeEntries->where('is_billable', true)->whereNull('invoice_id')->sum(fn (TimeEntry $t) => $t->billableAmount()), 2);
            $feesBilled = round((float) $client->invoices->where('status', '!=', 'cancelled')->sum('total_amount'), 2);
            $collected = round((float) $client->invoices->where('status', '!=', 'cancelled')->sum('amount_paid'), 2);
            $overServiced = $timeValue > 0 && $feesBilled > 0 && $timeValue > ($feesBilled * 1.1);

            return [
                'client' => $client,
                'hours_spent' => $hoursSpent,
                'time_value' => $timeValue,
                'wip_value' => $wipValue,
                'fees_billed' => $feesBilled,
                'collected' => $collected,
                'over_serviced' => $overServiced,
            ];
        });

        // AR Aging Buckets (0-30, 31-60, 61-90, 90+ days)
        $openInvoices = Invoice::with('client')
            ->whereIn('status', ['sent', 'part_paid', 'overdue'])
            ->get();

        $aging = [
            'current' => 0.0,
            '30_days' => 0.0,
            '60_days' => 0.0,
            '90_plus' => 0.0,
        ];

        foreach ($openInvoices as $inv) {
            $due = $inv->balanceDue();
            $days = $inv->daysOverdue();
            if ($days <= 30) {
                $aging['current'] += $due;
            } elseif ($days <= 60) {
                $aging['30_days'] += $due;
            } elseif ($days <= 90) {
                $aging['60_days'] += $due;
            } else {
                $aging['90_plus'] += $due;
            }
        }

        $unassignedJobs = PracticeJob::with('client')
            ->whereNull('owner_id')
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->get();

        $staff = User::whereHas('role', fn ($q) => $q->where('slug', '!=', 'client'))
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('modules.commercial.index', compact(
            'clientCommercials',
            'aging',
            'unassignedJobs',
            'staff'
        ));
    }
}
