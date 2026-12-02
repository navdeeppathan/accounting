<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\ClientContact;
use App\Models\PortalMagicLink;
use App\Models\PortalMessage;
use App\Models\Task;
use App\Services\DocumentStorageService;
use App\Services\ReminderEngineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function home(Request $request): View
    {
        $client = $this->resolveClientForUser();

        $uploadTasks = collect();
        $recentDocs = collect();
        $messages = collect();
        $pendingSignatures = collect();

        if ($client) {
            $uploadTasks = Task::where('client_id', $client->id)
                ->where('status', 'waiting_for_client')
                ->orderBy('due_date')
                ->get();

            $recentDocs = $client->documents()
                ->where('is_client_visible', true)
                ->with('latestVersion')
                ->take(8)
                ->get();

            $messages = $client->portalMessages()->with('sender.role')->get();

            $pendingSignatures = DB::table('signature_requests')
                ->where('client_id', $client->id)
                ->whereIn('status', ['pending', 'opened'])
                ->get();
        }

        return view('modules.portal.home', compact(
            'client',
            'uploadTasks',
            'recentDocs',
            'messages',
            'pendingSignatures'
        ));
    }

    public function upload(Request $request, DocumentStorageService $storage, ReminderEngineService $reminders): RedirectResponse
    {
        $client = $this->resolveClientForUser();
        abort_if(!$client, 403, 'No client record linked to this portal account.');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'category' => ['required', 'in:receipt,bank_statement,accounts,tax,general'],
            'task_id' => ['nullable', 'exists:tasks,id'],
            'file' => ['required', 'file', 'max:15360'],
        ]);

        $storage->storeNewDocument(
            $client,
            $request->file('file'),
            $validated['title'],
            $validated['category'],
            null,
            auth()->id(),
            true
        );

        if (!empty($validated['task_id'])) {
            $task = Task::where('id', $validated['task_id'])->where('client_id', $client->id)->first();
            if ($task && $task->status === 'waiting_for_client') {
                $task->update(['status' => 'working', 'started_at' => $task->started_at ?? now()]);
            }
        }

        $reminders->stopRemindersOnClientAction($client, "Client uploaded '{$validated['title']}' via portal");

        ActivityLog::record('portal.document_uploaded', "Client uploaded '{$validated['title']}' via portal.", $client, auth()->id(), $request);

        return redirect()->route('portal.home')->with('success', "Thank you! '{$validated['title']}' was uploaded securely and your accountant has been notified.");
    }

    public function sendMessage(Request $request): RedirectResponse
    {
        $client = $this->resolveClientForUser();
        abort_if(!$client, 403, 'No client record linked to this portal account.');

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        PortalMessage::create([
            'client_id' => $client->id,
            'sender_id' => auth()->id(),
            'body' => $validated['body'],
            'created_at' => now(),
        ]);

        return redirect()->route('portal.home')->with('success', 'Message sent to your accounting team.');
    }

    public function accessViaMagicLink(string $token): RedirectResponse
    {
        $link = PortalMagicLink::with(['user', 'client'])->where('token', $token)->first();

        if (!$link || !$link->isValid() || !$link->user) {
            return redirect()->route('login')->withErrors([
                'email' => 'This portal link has expired or is invalid. Please request a fresh link.',
            ]);
        }

        $link->update(['used_at' => now()]);
        Auth::login($link->user);
        session(['portal_client_id' => $link->client_id]);

        ActivityLog::record('portal.magic_login', "Signed into portal via magic link for {$link->client?->company_name}.", $link->client, $link->user_id);

        return redirect()->route('portal.home');
    }

    private function resolveClientForUser(): ?Client
    {
        if (session()->has('portal_client_id')) {
            $client = Client::find(session('portal_client_id'));
            if ($client) {
                return $client;
            }
        }

        $contact = ClientContact::where('portal_user_id', auth()->id())->first();
        if ($contact) {
            return $contact->client;
        }

        return Client::where('email', auth()->user()?->email)->first();
    }
}
