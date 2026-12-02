<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Document;
use App\Models\DocumentAccessLog;
use App\Models\DocumentFolder;
use App\Models\DocumentVersion;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentStorageService
{
    public function storeNewDocument(
        Client $client,
        UploadedFile $file,
        string $title,
        string $category = 'general',
        ?int $folderId = null,
        ?int $uploadedBy = null,
        bool $clientVisible = true
    ): Document {
        if (!$folderId) {
            $folderName = match ($category) {
                'kyc_id', 'kyc_address' => 'AML & ID',
                'accounts' => 'Accounts',
                'tax' => 'Tax Returns',
                'proposal', 'signed_agreement' => 'Engagement Letters',
                'receipt', 'bank_statement' => 'Receipts & Bank Statements',
                default => 'Accounts',
            };
            $folder = $client->documentFolders()->firstOrCreate(
                ['name' => $folderName],
                ['is_system' => true]
            );
            $folderId = $folder->id;
        }

        $document = Document::create([
            'client_id' => $client->id,
            'folder_id' => $folderId,
            'uploaded_by' => $uploadedBy ?? auth()->id(),
            'title' => $title,
            'category' => $category,
            'current_version' => 1,
            'is_client_visible' => $clientVisible,
        ]);

        $this->storeVersion($document, $file, 1, $uploadedBy);

        return $document;
    }

    public function storeVersion(Document $document, UploadedFile $file, int $versionNumber, ?int $uploadedBy = null): DocumentVersion
    {
        $path = $file->store("clients/{$document->client_id}/documents/{$document->id}", 'private');
        $realPath = $file->getRealPath();
        $checksum = $realPath && is_file($realPath) ? hash_file('sha256', $realPath) : null;

        $version = DocumentVersion::create([
            'document_id' => $document->id,
            'version_number' => $versionNumber,
            'storage_disk' => 'private',
            'file_path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'file_size_bytes' => $file->getSize() ?? 0,
            'checksum_sha256' => $checksum,
            'uploaded_by' => $uploadedBy ?? auth()->id(),
            'created_at' => now(),
        ]);

        $document->update(['current_version' => $versionNumber]);

        DocumentAccessLog::create([
            'document_id' => $document->id,
            'user_id' => $uploadedBy ?? auth()->id(),
            'action' => 'uploaded',
            'ip_address' => request()?->ip(),
            'user_agent' => substr((string) request()?->userAgent(), 0, 255),
            'accessed_at' => now(),
        ]);

        return $version;
    }

    public function downloadLatest(Document $document, ?int $userId = null): StreamedResponse
    {
        $version = $document->latestVersion()->firstOrFail();

        DocumentAccessLog::create([
            'document_id' => $document->id,
            'user_id' => $userId ?? auth()->id(),
            'action' => 'downloaded',
            'ip_address' => request()?->ip(),
            'user_agent' => substr((string) request()?->userAgent(), 0, 255),
            'accessed_at' => now(),
        ]);

        return Storage::disk($version->storage_disk)->download($version->file_path, $version->original_filename);
    }

    public function storeGeneratedContent(
        Client $client,
        string $content,
        string $filename,
        string $title,
        string $category = 'signed_agreement',
        ?int $uploadedBy = null,
        string $mimeType = 'text/html'
    ): Document {
        $folder = $client->documentFolders()->firstOrCreate(
            ['name' => 'Engagement Letters'],
            ['is_system' => true]
        );

        $document = Document::create([
            'client_id' => $client->id,
            'folder_id' => $folder->id,
            'uploaded_by' => $uploadedBy ?? auth()->id(),
            'title' => $title,
            'category' => $category,
            'current_version' => 1,
            'is_client_visible' => true,
        ]);

        $path = "clients/{$client->id}/documents/{$document->id}/" . uniqid('', true) . '-' . $filename;
        Storage::disk('private')->put($path, $content);

        DocumentVersion::create([
            'document_id' => $document->id,
            'version_number' => 1,
            'storage_disk' => 'private',
            'file_path' => $path,
            'original_filename' => $filename,
            'mime_type' => $mimeType,
            'file_size_bytes' => strlen($content),
            'checksum_sha256' => hash('sha256', $content),
            'uploaded_by' => $uploadedBy ?? auth()->id(),
            'created_at' => now(),
        ]);

        return $document;
    }
}
