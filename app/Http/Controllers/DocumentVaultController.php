<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Document;
use App\Models\DocumentAccessLog;
use App\Services\DocumentStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentVaultController extends Controller
{
    public function index(Request $request): View
    {
        $documents = Document::with(['client', 'folder', 'latestVersion', 'versions.uploader', 'accessLogs.user'])
            ->when($request->filled('client_id'), fn ($q) => $q->where('client_id', $request->integer('client_id')))
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->string('search')->trim() . '%';
                $q->where(fn ($inner) => $inner
                    ->where('title', 'like', $term)
                    ->orWhereHas('client', fn ($c) => $c->where('company_name', 'like', $term))
                    ->orWhereHas('latestVersion', fn ($v) => $v->where('original_filename', 'like', $term)));
            })
            ->latest()
            ->get();

        $clients = Client::orderBy('company_name')->get(['id', 'company_name']);
        $recentAccessLogs = DocumentAccessLog::with(['document.client', 'user'])
            ->latest('accessed_at')
            ->take(15)
            ->get();

        return view('modules.documents.index', compact('documents', 'clients', 'recentAccessLogs'));
    }

    public function uploadNewVersion(Request $request, Document $document, DocumentStorageService $storage): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:15360'],
        ]);

        $nextVersion = ((int) $document->current_version) + 1;
        $storage->storeVersion($document, $request->file('file'), $nextVersion, auth()->id());

        ActivityLog::record(
            'document.version_uploaded',
            "Uploaded v{$nextVersion} for '{$document->title}'.",
            $document,
            auth()->id(),
            $request
        );

        return redirect()->route('documents.index')->with('success', "Uploaded v{$nextVersion} of '{$document->title}'.");
    }

    public function download(Document $document, DocumentStorageService $storage): StreamedResponse
    {
        return $storage->downloadLatest($document, auth()->id());
    }
}
