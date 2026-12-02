<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ApprovalRequest;
use App\Models\Client;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'active_clients' => Client::where('onboarding_status', 'active')->count(),
            'onboarding_clients' => Client::whereIn('onboarding_status', ['lead', 'proposal_sent', 'onboarding'])->count(),
            'staff_count' => User::whereHas('role', fn ($q) => $q->where('slug', '!=', 'client'))->where('is_active', true)->count(),
            'pending_approvals' => ApprovalRequest::where('status', 'pending')->count(),
            'open_tasks' => DB::table('tasks')->where('status', '!=', 'done')->count(),
            'unassigned_tasks' => DB::table('tasks')->whereNull('assignee_id')->where('status', '!=', 'done')->count(),
            'upcoming_deadlines' => DB::table('deadlines')->where('status', '!=', 'filed')->where('due_date', '<=', now()->addDays(30)->toDateString())->count(),
            'overdue_receivables' => (float) DB::table('invoices')->where('status', 'overdue')->sum(DB::raw('total_amount - amount_paid')),
        ];

        $recentClients = Client::with(['clientType', 'accountManager'])
            ->latest()
            ->take(5)
            ->get();

        $pendingApprovals = ApprovalRequest::with(['requester.role'])
            ->where('status', 'pending')
            ->latest()
            ->take(5)
            ->get();

        $recentActivity = ActivityLog::with('user')
            ->latest('created_at')
            ->take(8)
            ->get();

        return view('modules.dashboard.index', compact(
            'stats',
            'recentClients',
            'pendingApprovals',
            'recentActivity'
        ));
    }
}
