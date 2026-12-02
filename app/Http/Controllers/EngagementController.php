<?php

namespace App\Http\Controllers;

use App\Models\EngagementSurvey;
use App\Models\EngagementSurveyParticipant;
use App\Models\EngagementSurveyResponse;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EngagementController extends Controller
{
    public function index(): View
    {
        $userId = auth()->id();
        $totalStaff = User::whereHas('role', fn ($q) => $q->where('slug', '!=', 'client'))
            ->where('is_active', true)
            ->count();

        $surveys = EngagementSurvey::withCount(['responses', 'participants'])
            ->orderByDesc('period_month')
            ->latest()
            ->get()
            ->map(function (EngagementSurvey $survey) use ($userId, $totalStaff) {
                $avgScore = $survey->responses()->avg('overall_score');
                $avgWorkload = $survey->responses()->get()->avg(fn ($r) => $r->answers_json['workload_balance'] ?? null);

                return [
                    'survey' => $survey,
                    'already_submitted' => $survey->hasParticipated($userId),
                    'avg_score' => $avgScore ? round((float) $avgScore, 2) : null,
                    'avg_workload' => $avgWorkload ? round((float) $avgWorkload, 2) : null,
                    'participation_pct' => $totalStaff > 0 ? round(($survey->participants_count / $totalStaff) * 100) : 0,
                    'anonymous_comments' => $survey->responses()
                        ->get()
                        ->pluck('answers_json.comment')
                        ->filter()
                        ->values()
                        ->all(),
                ];
            });

        return view('modules.engagement.index', compact('surveys', 'totalStaff'));
    }

    public function storeSurvey(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'period_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'closes_at' => ['nullable', 'date'],
        ]);

        EngagementSurvey::create([
            'title' => $validated['title'],
            'period_month' => $validated['period_month'],
            'questions_json' => [
                'How was your week overall? (1-5)',
                'How manageable is your current workload? (1-5)',
                'Optional anonymous feedback for leadership',
            ],
            'status' => 'open',
            'created_by' => auth()->id(),
            'closes_at' => $validated['closes_at'] ?? now()->addDays(14)->toDateString(),
        ]);

        return redirect()->route('engagement.index')->with('success', "Pulse survey '{$validated['title']}' launched.");
    }

    public function submitResponse(Request $request, EngagementSurvey $survey): RedirectResponse
    {
        if ($survey->status !== 'open') {
            return back()->withErrors(['survey' => 'This survey is closed.']);
        }

        if ($survey->hasParticipated(auth()->id())) {
            return back()->withErrors(['survey' => 'You have already submitted an anonymous response for this survey.']);
        }

        $validated = $request->validate([
            'overall_score' => ['required', 'integer', 'min:1', 'max:5'],
            'workload_balance' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($survey, $validated) {
            // Anonymity Guarantee: Responses store NO user_id; Participants store ONLY completion status.
            EngagementSurveyResponse::create([
                'survey_id' => $survey->id,
                'overall_score' => (int) $validated['overall_score'],
                'answers_json' => [
                    'workload_balance' => (int) $validated['workload_balance'],
                    'comment' => $validated['comment'] ?? null,
                ],
                'submitted_at' => now(),
            ]);

            EngagementSurveyParticipant::create([
                'survey_id' => $survey->id,
                'user_id' => auth()->id(),
                'completed_at' => now(),
            ]);
        });

        return redirect()->route('engagement.index')->with('success', 'Thank you! Your anonymous response has been recorded.');
    }

    public function closeSurvey(EngagementSurvey $survey): RedirectResponse
    {
        $survey->update(['status' => 'closed']);

        return redirect()->route('engagement.index')->with('success', "Survey '{$survey->title}' closed.");
    }
}
