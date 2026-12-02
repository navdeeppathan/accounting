<?php

namespace App\Http\Controllers;

use App\Models\AiPracticeReport;
use App\Services\PracticeAiInsightsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AiSummaryController extends Controller
{
    public function index(PracticeAiInsightsService $ai): View
    {
        $reports = AiPracticeReport::with('user')->latest('created_at')->take(12)->get();
        $snapshot = $ai->collectSnapshot();

        return view('modules.ai_summary.index', compact('reports', 'snapshot'));
    }

    public function generateWeekly(PracticeAiInsightsService $ai): RedirectResponse
    {
        $ai->generateWeeklySummary(auth()->user());

        return redirect()->route('ai-summary.index')->with('success', 'Generated new practice status summary from live data.');
    }

    public function ask(Request $request, PracticeAiInsightsService $ai): RedirectResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:500'],
        ]);

        $ai->answerQuestion($validated['question'], auth()->user());

        return redirect()->route('ai-summary.index')->with('success', 'AI answer generated from live practice metrics.');
    }
}
