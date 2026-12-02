<?php

namespace App\Http\Controllers;

use App\Models\AccountingIntegration;
use App\Models\AccountingSyncLog;
use App\Models\ActivityLog;
use App\Services\AccountingSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

class IntegrationController extends Controller
{
    public function index(): View
    {
        foreach (['xero', 'quickbooks', 'freeagent'] as $provider) {
            AccountingIntegration::firstOrCreate(['provider' => $provider], ['is_connected' => false]);
        }

        $integrations = AccountingIntegration::with('connector')->orderBy('id')->get();
        $syncLogs = AccountingSyncLog::with(['integration', 'client', 'invoice'])
            ->latest('created_at')
            ->take(25)
            ->get();

        return view('modules.integrations.index', compact('integrations', 'syncLogs'));
    }

    public function toggleConnect(Request $request, string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, ['xero', 'quickbooks', 'freeagent'], true), 404);

        $integration = AccountingIntegration::firstOrCreate(['provider' => $provider]);

        if ($integration->is_connected) {
            $integration->update([
                'is_connected' => false,
                'access_token_encrypted' => null,
                'refresh_token_encrypted' => null,
            ]);
            $msg = ucfirst($provider) . ' disconnected.';
        } else {
            $integration->update([
                'is_connected' => true,
                'tenant_id' => strtoupper($provider) . '-UK-' . rand(1000, 9999),
                'tenant_name' => 'LedgerFlow Practice UK (' . ucfirst($provider) . ')',
                'access_token_encrypted' => Crypt::encryptString('demo-oauth-token-' . $provider),
                'token_expires_at' => now()->addHours(12),
                'connected_by' => auth()->id(),
            ]);
            $msg = ucfirst($provider) . ' connected in OAuth sandbox mode.';
        }

        ActivityLog::record('integration.toggled', $msg, $integration, auth()->id(), $request);

        return redirect()->route('integrations.index')->with('success', $msg);
    }

    public function sync(string $provider, AccountingSyncService $syncService): RedirectResponse
    {
        $integration = AccountingIntegration::where('provider', $provider)->firstOrFail();

        if (!$integration->is_connected) {
            return back()->withErrors(['provider' => "Connect {$provider} before running a sync."]);
        }

        $result = $syncService->syncProvider($integration);

        return redirect()->route('integrations.index')
            ->with('success', ucfirst($provider) . " sync finished: {$result['pushed']} pushed, {$result['pulled']} pulled, {$result['failed']} error(s).");
    }
}
