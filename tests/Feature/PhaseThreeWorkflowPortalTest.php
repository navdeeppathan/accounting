<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Deadline;
use App\Models\PracticeJob;
use App\Models\ReminderLog;
use App\Models\ReminderRule;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkflowTemplate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseThreeWorkflowPortalTest extends TestCase
{
    use DatabaseTransactions;

    public function test_task_management_filters_assignment_and_status_transitions(): void
    {
        $manager = User::where('email', 'manager@ledgerflow.test')->firstOrFail();
        $junior = User::where('email', 'ravi@ledgerflow.test')->firstOrFail();
        $client = Client::where('company_name', 'Sunrise Bakery Ltd')->firstOrFail();

        // Create an overdue unassigned task
        $this->actingAs($manager)->post('/tasks', [
            'client_id' => $client->id,
            'assignee_id' => null,
            'title' => 'Chase overdue VAT invoice',
            'priority' => 'urgent',
            'due_date' => now()->subDays(3)->toDateString(),
        ])->assertRedirect();

        $task = Task::where('title', 'Chase overdue VAT invoice')->latest('id')->firstOrFail();

        $this->actingAs($manager)->get('/tasks?scope=unassigned')->assertOk()->assertSee('Chase overdue VAT invoice');
        $this->actingAs($manager)->get('/tasks?scope=overdue')->assertOk()->assertSee('Chase overdue VAT invoice');

        // Assign to junior and transition to working -> done
        $this->actingAs($manager)->patch("/tasks/{$task->id}/assign", ['assignee_id' => $junior->id])->assertRedirect();
        $this->actingAs($junior)->patch("/tasks/{$task->id}/status", ['status' => 'working'])->assertRedirect();
        $this->assertEquals('working', $task->fresh()->status);
        $this->assertNotNull($task->fresh()->started_at);

        $this->actingAs($junior)->patch("/tasks/{$task->id}/status", ['status' => 'done'])->assertRedirect();
        $this->assertEquals('done', $task->fresh()->status);
        $this->assertNotNull($task->fresh()->completed_at);
    }

    public function test_workflow_recipe_creates_job_tasks_and_recurring_generation(): void
    {
        $manager = User::where('email', 'manager@ledgerflow.test')->firstOrFail();
        $accountantRole = Role::where('slug', 'accountant')->firstOrFail();
        $client = Client::where('company_name', 'Sunrise Bakery Ltd')->firstOrFail();

        $this->actingAs($manager)->post('/workflows', [
            'name' => 'Quarterly VAT Return Recipe',
            'recurrence' => 'quarterly',
            'steps' => [
                ['title' => 'Upload sales & purchase receipts', 'default_role_id' => $accountantRole->id, 'duration_days' => 4, 'requires_client_upload' => '1'],
                ['title' => 'Reconcile & submit MTD VAT return', 'default_role_id' => $accountantRole->id, 'duration_days' => 3, 'requires_client_upload' => '0'],
            ],
        ])->assertRedirect('/workflows');

        $template = WorkflowTemplate::where('name', 'Quarterly VAT Return Recipe')->firstOrFail();

        $this->actingAs($manager)->post("/workflows/{$template->id}/start-job", [
            'client_id' => $client->id,
            'period_label' => 'Q1 2026',
            'owner_id' => $manager->id,
        ])->assertRedirect('/workflows');

        $job = PracticeJob::where('workflow_template_id', $template->id)->latest('id')->firstOrFail();
        $this->assertEquals(2, $job->tasks()->count());
        $this->assertEquals('waiting_for_client', $job->tasks()->first()->status);

        // Simulate recurrence due date arrived and run recurring command
        $job->update(['next_recurrence_date' => now()->subDay()->toDateString()]);
        $this->artisan('jobs:generate-recurring')->assertExitCode(0);
        $this->assertEquals(2, PracticeJob::where('workflow_template_id', $template->id)->count());
    }

    public function test_deadlines_traffic_lights_and_automated_reminders_with_escalation(): void
    {
        $accountant = User::where('email', 'priya@ledgerflow.test')->firstOrFail();
        $client = Client::where('company_name', 'Sunrise Bakery Ltd')->firstOrFail();

        // Create a due_soon deadline (7 days out, matches [14,7,3] rule) and an overdue deadline (20 days past, triggers escalation)
        $this->actingAs($accountant)->post('/deadlines', [
            'client_id' => $client->id,
            'deadline_type' => 'vat',
            'due_date' => now()->addDays(7)->toDateString(),
        ])->assertRedirect('/deadlines');

        $dueSoon = Deadline::where('client_id', $client->id)->where('deadline_type', 'vat')->latest('id')->firstOrFail();
        $this->assertEquals('due_soon', $dueSoon->status);

        $overdue = Deadline::create([
            'client_id' => $client->id,
            'deadline_type' => 'payroll',
            'due_date' => now()->subDays(20)->toDateString(),
            'status' => 'upcoming',
        ]);

        $this->artisan('deadlines:refresh-statuses')->assertExitCode(0);
        $this->assertEquals('overdue', $overdue->fresh()->status);

        $this->actingAs($accountant)->post('/reminders/dispatch')->assertRedirect('/reminders');

        $this->assertDatabaseHas('reminder_logs', [
            'deadline_id' => $dueSoon->id,
            'status' => 'sent',
        ]);
        $this->assertDatabaseHas('reminder_logs', [
            'deadline_id' => $overdue->id,
            'status' => 'escalated',
        ]);

        // Mark filed -> stores filing reference and auto-stops scheduled reminders
        ReminderLog::create([
            'client_id' => $client->id,
            'deadline_id' => $dueSoon->id,
            'recipient_email' => 'owner@sunrisebakery.co.uk',
            'subject' => 'Scheduled chase',
            'status' => 'scheduled',
            'created_at' => now(),
        ]);

        $this->actingAs($accountant)->post("/deadlines/{$dueSoon->id}/file", [
            'filing_reference' => 'HMRC-VAT-992211',
        ])->assertRedirect('/deadlines');

        $this->assertEquals('filed', $dueSoon->fresh()->status);
        $this->assertEquals('HMRC-VAT-992211', $dueSoon->fresh()->filing_reference);
        $this->assertDatabaseHas('reminder_logs', [
            'deadline_id' => $dueSoon->id,
            'status' => 'stopped_resolved',
        ]);
    }

    public function test_client_portal_magic_link_upload_auto_stops_reminders_and_messaging(): void
    {
        Storage::fake('private');
        $accountant = User::where('email', 'priya@ledgerflow.test')->firstOrFail();
        $client = Client::where('company_name', 'Sunrise Bakery Ltd')->firstOrFail();

        $waitingTask = Task::create([
            'client_id' => $client->id,
            'assignee_id' => $accountant->id,
            'created_by' => $accountant->id,
            'title' => 'Upload Q1 bakery receipts',
            'status' => 'waiting_for_client',
            'due_date' => now()->addDays(4)->toDateString(),
        ]);

        $scheduledReminder = ReminderLog::create([
            'client_id' => $client->id,
            'recipient_email' => 'owner@sunrisebakery.co.uk',
            'subject' => 'Please upload receipts',
            'status' => 'scheduled',
            'created_at' => now(),
        ]);

        // Staff generates magic link
        $response = $this->actingAs($accountant)->post("/clients/{$client->id}/portal-link");
        $response->assertRedirect("/clients/{$client->id}?tab=portal");

        $magicLink = \App\Models\PortalMagicLink::where('client_id', $client->id)->latest('id')->firstOrFail();

        // Log out staff and open magic link as client
        auth()->logout();

        $this->get("/portal/access/{$magicLink->token}")->assertRedirect('/portal');
        $this->get('/portal')->assertOk()->assertSee('Upload Q1 bakery receipts');

        // Client uploads receipt linked to waitingTask
        $this->post('/portal/upload', [
            'title' => 'Q1 Bakery Receipts Bundle',
            'category' => 'receipt',
            'task_id' => $waitingTask->id,
            'file' => UploadedFile::fake()->create('q1-receipts.pdf', 80, 'application/pdf'),
        ])->assertRedirect('/portal');

        $this->assertEquals('working', $waitingTask->fresh()->status);
        $this->assertEquals('stopped_resolved', $scheduledReminder->fresh()->status);

        // Client sends message and accountant replies
        $this->post('/portal/messages', [
            'body' => 'Uploaded all March receipts just now.',
        ])->assertRedirect('/portal');

        $this->assertDatabaseHas('portal_messages', [
            'client_id' => $client->id,
            'body' => 'Uploaded all March receipts just now.',
        ]);
    }
}
