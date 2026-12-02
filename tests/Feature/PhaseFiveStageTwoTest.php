<?php

namespace Tests\Feature;

use App\Models\AiPracticeReport;
use App\Models\EngagementSurvey;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PhaseFiveStageTwoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_performance_dashboard_loads_and_saves_custom_widget_layout(): void
    {
        $manager = User::where('email', 'manager@ledgerflow.test')->firstOrFail();

        $this->actingAs($manager)
            ->get('/performance')
            ->assertOk()
            ->assertSee('Team Capacity')
            ->assertSee('Workflow Stage Bottlenecks');

        $this->actingAs($manager)->post('/performance/layout', [
            'widgets' => ['bottlenecks'],
        ])->assertRedirect('/performance');

        $this->actingAs($manager)
            ->get('/performance')
            ->assertOk()
            ->assertSee('Workflow Stage Bottlenecks')
            ->assertDontSee('Fees Billed (This Month vs Last)');
    }

    public function test_employee_engagement_survey_prevents_duplicates_and_preserves_anonymity(): void
    {
        $manager = User::where('email', 'manager@ledgerflow.test')->firstOrFail();
        $junior = User::where('email', 'ravi@ledgerflow.test')->firstOrFail();

        $this->actingAs($manager)->post('/engagement/surveys', [
            'title' => 'Tax Season Check-In',
            'period_month' => '2026-12',
        ])->assertRedirect('/engagement');

        $survey = EngagementSurvey::where('title', 'Tax Season Check-In')->firstOrFail();

        $this->actingAs($junior)->post("/engagement/{$survey->id}/respond", [
            'overall_score' => 4,
            'workload_balance' => 3,
            'comment' => 'Busy week but manageable.',
        ])->assertRedirect('/engagement');

        $this->assertDatabaseHas('engagement_survey_responses', [
            'survey_id' => $survey->id,
            'overall_score' => 4,
        ]);
        $this->assertDatabaseHas('engagement_survey_participants', [
            'survey_id' => $survey->id,
            'user_id' => $junior->id,
        ]);

        // Duplicate submission blocked
        $this->actingAs($junior)->post("/engagement/{$survey->id}/respond", [
            'overall_score' => 5,
            'workload_balance' => 5,
        ])->assertSessionHasErrors('survey');

        $this->actingAs($manager)
            ->get('/engagement')
            ->assertOk()
            ->assertSee('4/5')
            ->assertSee('Busy week but manageable.');
    }

    public function test_ai_practice_summary_weekly_command_and_adhoc_qa(): void
    {
        $partner = User::where('email', 'partner@ledgerflow.test')->firstOrFail();

        $this->artisan('practice:generate-weekly-summary')->assertExitCode(0);

        $this->actingAs($partner)
            ->get('/ai-summary')
            ->assertOk()
            ->assertSee('Weekly Practice Briefing');

        $this->actingAs($partner)->post('/ai-summary/ask', [
            'question' => 'Who is most overloaded?',
        ])->assertRedirect('/ai-summary');

        $latestQa = AiPracticeReport::where('report_type', 'adhoc_qa')->latest('id')->firstOrFail();
        $this->assertStringContainsString('Who is most overloaded?', $latestQa->summary_markdown);
        $this->assertNotEmpty($latestQa->metrics_snapshot);
    }
}
