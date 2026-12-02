<?php

namespace App\Http\Controllers;

use App\Models\DashboardLayout;
use App\Models\Invoice;
use App\Models\PracticeJob;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Services\PracticeAiInsightsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PerformanceDashboardController extends Controller
{
    public const AVAILABLE_WIDGETS = [
        'mom_comparison' => 'Month-over-Month Practice Performance',
        'team_capacity' => 'Team Capacity & Overload',
        'bottlenecks' => 'Workflow Stage Bottlenecks',
    ];

    public function index(PracticeAiInsightsService $insights): View
    {
        $layout = DashboardLayout::firstOrCreate(
            ['user_id' => auth()->id()],
            [
                'name' => 'My Performance View',
                'widgets_config' => array_keys(self::AVAILABLE_WIDGETS),
            ]
        );

        $snapshot = $insights->collectSnapshot();
        $now = now();

        $hoursThisMonth = round(
            TimeEntry::whereBetween('work_date', [$now->copy()->startOfMonth()->toDateString(), $now->copy()->endOfMonth()->toDateString()])
                ->sum('duration_minutes') / 60,
            1
        );
        $hoursLastMonth = round(
            TimeEntry::whereBetween('work_date', [$now->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(), $now->copy()->subMonthNoOverflow()->endOfMonth()->toDateString()])
                ->sum('duration_minutes') / 60,
            1
        );

        $completedThisMonth = Task::where('status', 'done')
            ->whereBetween('completed_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->count();
        $completedLastMonth = Task::where('status', 'done')
            ->whereBetween('completed_at', [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()])
            ->count();

        $mom = [
            'billed_this_month' => $snapshot['this_month_billed'],
            'billed_last_month' => $snapshot['last_month_billed'],
            'billed_delta_pct' => $snapshot['billed_delta_pct'],
            'hours_this_month' => $hoursThisMonth,
            'hours_last_month' => $hoursLastMonth,
            'completed_this_month' => $completedThisMonth,
            'completed_last_month' => $completedLastMonth,
        ];

        return view('modules.performance.index', [
            'layout' => $layout,
            'availableWidgets' => self::AVAILABLE_WIDGETS,
            'activeWidgets' => $layout->widgets_config ?? array_keys(self::AVAILABLE_WIDGETS),
            'snapshot' => $snapshot,
            'mom' => $mom,
        ]);
    }

    public function saveLayout(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'widgets' => ['nullable', 'array'],
            'widgets.*' => ['string', 'in:' . implode(',', array_keys(self::AVAILABLE_WIDGETS))],
        ]);

        DashboardLayout::updateOrCreate(
            ['user_id' => auth()->id()],
            [
                'name' => 'My Performance View',
                'widgets_config' => $validated['widgets'] ?? [],
            ]
        );

        return redirect()->route('performance.index')->with('success', 'Dashboard layout customized.');
    }
}
