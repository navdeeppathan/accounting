<?php

namespace App\Services;

use App\Models\AccountingIntegration;
use App\Models\AccountingSyncLog;
use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Payment;

class AccountingSyncService
{
    /**
     * Two-way sync between LedgerFlow and a connected accounting provider (Xero / QuickBooks / FreeAgent).
     *
     * @return array{pushed: int, pulled: int, failed: int}
     */
    public function syncProvider(AccountingIntegration $integration): array
    {
        if (!$integration->is_connected) {
            return ['pushed' => 0, 'pulled' => 0, 'failed' => 0];
        }

        $pushed = 0;
        $pulled = 0;
        $failed = 0;

        // 1. Push unsynced sent/part_paid/overdue invoices
        $invoicesToPush = Invoice::with('client')
            ->whereIn('status', ['sent', 'part_paid', 'overdue'])
            ->where(function ($q) use ($integration) {
                $q->where('external_provider', 'none')
                    ->orWhere(fn ($inner) => $inner->where('external_provider', $integration->provider)->whereNull('external_invoice_id'));
            })
            ->get();

        foreach ($invoicesToPush as $invoice) {
            // Surface validation error cleanly if client has no email (mirrors real API contact requirement)
            if (!$invoice->client || empty($invoice->client->email)) {
                AccountingSyncLog::create([
                    'integration_id' => $integration->id,
                    'client_id' => $invoice->client_id,
                    'invoice_id' => $invoice->id,
                    'direction' => 'push',
                    'entity_type' => 'invoice',
                    'status' => 'failed',
                    'error_message' => "Client '{$invoice->client?->company_name}' is missing a billing email required by {$integration->provider}.",
                    'created_at' => now(),
                ]);
                $failed++;
                continue;
            }

            $externalId = strtoupper(substr($integration->provider, 0, 2)) . '-' . str_pad((string) $invoice->id, 6, '0', STR_PAD_LEFT);
            $invoice->update([
                'external_provider' => $integration->provider,
                'external_invoice_id' => $externalId,
            ]);

            AccountingSyncLog::create([
                'integration_id' => $integration->id,
                'client_id' => $invoice->client_id,
                'invoice_id' => $invoice->id,
                'direction' => 'push',
                'entity_type' => 'invoice',
                'status' => 'success',
                'payload' => ['external_invoice_id' => $externalId, 'total' => $invoice->total_amount],
                'created_at' => now(),
            ]);
            $pushed++;
        }

        // 2. Pull simulated external payment settlement for already-synced invoices tagged for pull
        $syncedInvoices = Invoice::where('external_provider', $integration->provider)
            ->whereNotNull('external_invoice_id')
            ->whereIn('status', ['sent', 'part_paid'])
            ->get();

        foreach ($syncedInvoices as $invoice) {
            if ($invoice->notes && str_contains($invoice->notes, '[EXTERNAL_PAID]')) {
                $balance = $invoice->balanceDue();
                if ($balance > 0) {
                    Payment::create([
                        'invoice_id' => $invoice->id,
                        'amount' => $balance,
                        'payment_date' => now()->toDateString(),
                        'method' => $integration->provider === 'quickbooks' ? 'quickbooks_sync' : 'xero_sync',
                        'reference' => "Synced from {$integration->provider} ({$invoice->external_invoice_id})",
                        'created_at' => now(),
                    ]);

                    $invoice->update([
                        'amount_paid' => $invoice->total_amount,
                        'status' => 'paid',
                    ]);

                    AccountingSyncLog::create([
                        'integration_id' => $integration->id,
                        'client_id' => $invoice->client_id,
                        'invoice_id' => $invoice->id,
                        'direction' => 'pull',
                        'entity_type' => 'payment',
                        'status' => 'success',
                        'payload' => ['amount_paid' => $balance],
                        'created_at' => now(),
                    ]);
                    $pulled++;
                }
            }
        }

        $integration->update(['last_synced_at' => now()]);

        ActivityLog::record(
            'integration.synced',
            ucfirst($integration->provider) . " sync: {$pushed} pushed, {$pulled} pulled, {$failed} failed.",
            $integration
        );

        return compact('pushed', 'pulled', 'failed');
    }
}
