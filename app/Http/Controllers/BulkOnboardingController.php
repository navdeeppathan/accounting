<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BulkImportBatch;
use App\Models\BulkImportRow;
use App\Models\Client;
use App\Models\ClientType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BulkOnboardingController extends Controller
{
    public function index(): View
    {
        $batches = BulkImportBatch::with('uploader')->latest()->take(15)->get();
        $clientTypes = ClientType::where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug']);

        return view('modules.bulk_onboarding.index', compact('batches', 'clientTypes'));
    }

    public function downloadTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="clients-import-template.csv"',
        ];

        return response()->stream(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'company_name',
                'client_type_slug',
                'company_number',
                'utr_number',
                'email',
                'phone',
                'city',
                'postcode',
                'onboarding_status',
            ]);
            fputcsv($out, [
                'Northgate Bakery Ltd',
                'company',
                '14556677',
                '4455667788',
                'accounts@northgatebakery.co.uk',
                '02079460011',
                'London',
                'EC1A 1BB',
                'active',
            ]);
            fputcsv($out, [
                'Samira Khan Consulting',
                'solo_practice',
                '',
                '9988776655',
                'samira@khanconsulting.co.uk',
                '07700900123',
                'Leeds',
                'LS1 4AP',
                'onboarding',
            ]);
            fclose($out);
        }, 200, $headers);
    }

    public function upload(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $file = $request->file('csv_file');
        $handle = fopen($file->getRealPath(), 'r');
        if ($handle === false) {
            return back()->withErrors(['csv_file' => 'Unable to read uploaded CSV file.']);
        }

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return back()->withErrors(['csv_file' => 'The CSV file is empty.']);
        }

        $normalizedHeader = array_map(fn ($col) => strtolower(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $col))), $header);

        $batch = BulkImportBatch::create([
            'uploaded_by' => auth()->id(),
            'filename' => $file->getClientOriginalName(),
            'status' => 'validated',
        ]);

        $clientTypesBySlug = ClientType::pluck('id', 'slug')->all();
        $existingNames = Client::pluck('company_name')->map(fn ($v) => strtolower(trim($v)))->all();
        $existingNumbers = Client::whereNotNull('company_number')->pluck('company_number')->map(fn ($v) => strtoupper(trim($v)))->all();
        $seenInBatch = [];

        $rowNum = 1;
        $validCount = 0;
        $errorCount = 0;

        while (($cells = fgetcsv($handle)) !== false) {
            $rowNum++;
            if (count(array_filter($cells, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $assoc = [];
            foreach ($normalizedHeader as $idx => $colName) {
                $assoc[$colName] = isset($cells[$idx]) ? trim((string) $cells[$idx]) : '';
            }

            $errors = $this->validateRow($assoc, $clientTypesBySlug, $existingNames, $existingNumbers, $seenInBatch);

            if (!empty($assoc['company_name'])) {
                $seenInBatch[] = strtolower($assoc['company_name']);
            }

            $isValid = empty($errors);
            $isValid ? $validCount++ : $errorCount++;

            BulkImportRow::create([
                'batch_id' => $batch->id,
                'row_number' => $rowNum,
                'raw_data' => $assoc,
                'validation_errors' => $errors,
                'status' => $isValid ? 'valid' : 'error',
            ]);
        }
        fclose($handle);

        $batch->update([
            'total_rows' => $validCount + $errorCount,
            'valid_rows' => $validCount,
            'error_rows' => $errorCount,
        ]);

        return redirect()->route('bulk-onboarding.show', $batch)
            ->with('success', "Parsed {$batch->total_rows} row(s): {$validCount} valid, {$errorCount} need review.");
    }

    public function show(BulkImportBatch $batch): View
    {
        $batch->load(['rows', 'uploader']);
        $clientTypes = ClientType::where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug']);

        return view('modules.bulk_onboarding.show', compact('batch', 'clientTypes'));
    }

    public function fixRow(Request $request, BulkImportBatch $batch, BulkImportRow $row): RedirectResponse
    {
        abort_if($row->batch_id !== $batch->id, 404);

        $validated = $request->validate([
            'company_name' => ['nullable', 'string', 'max:191'],
            'client_type_slug' => ['nullable', 'string', 'max:100'],
            'company_number' => ['nullable', 'string', 'max:32'],
            'utr_number' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'max:191'],
            'city' => ['nullable', 'string', 'max:100'],
            'postcode' => ['nullable', 'string', 'max:20'],
        ]);

        $rawData = array_merge($row->raw_data ?? [], array_map(fn ($v) => trim((string) $v), $validated));

        $clientTypesBySlug = ClientType::pluck('id', 'slug')->all();
        $existingNames = Client::pluck('company_name')->map(fn ($v) => strtolower(trim($v)))->all();
        $existingNumbers = Client::whereNotNull('company_number')->pluck('company_number')->map(fn ($v) => strtoupper(trim($v)))->all();

        $errors = $this->validateRow($rawData, $clientTypesBySlug, $existingNames, $existingNumbers, []);

        $row->update([
            'raw_data' => $rawData,
            'validation_errors' => $errors,
            'status' => empty($errors) ? 'valid' : 'error',
        ]);

        $this->refreshBatchCounts($batch);

        return redirect()->route('bulk-onboarding.show', $batch)
            ->with('success', empty($errors) ? "Row #{$row->row_number} fixed and marked valid." : "Row #{$row->row_number} still has validation issues.");
    }

    public function commit(Request $request, BulkImportBatch $batch): RedirectResponse
    {
        $validRows = $batch->rows()->where('status', 'valid')->get();
        if ($validRows->isEmpty()) {
            return back()->withErrors(['batch' => 'There are no valid rows ready to import.']);
        }

        $clientTypesBySlug = ClientType::pluck('id', 'slug')->all();
        $importedCount = 0;

        DB::transaction(function () use ($validRows, $clientTypesBySlug, &$importedCount) {
            foreach ($validRows as $row) {
                $data = $row->raw_data;
                $typeId = $clientTypesBySlug[$data['client_type_slug'] ?? ''] ?? null;
                if (!$typeId) {
                    continue;
                }

                $status = in_array($data['onboarding_status'] ?? '', ['lead', 'proposal_sent', 'onboarding', 'active'], true)
                    ? $data['onboarding_status']
                    : 'active';

                $client = Client::create([
                    'client_type_id' => $typeId,
                    'account_manager_id' => auth()->id(),
                    'company_name' => $data['company_name'],
                    'company_number' => ($data['company_number'] ?? '') !== '' ? $data['company_number'] : null,
                    'utr_number' => ($data['utr_number'] ?? '') !== '' ? $data['utr_number'] : null,
                    'email' => ($data['email'] ?? '') !== '' ? $data['email'] : null,
                    'phone' => ($data['phone'] ?? '') !== '' ? $data['phone'] : null,
                    'city' => ($data['city'] ?? '') !== '' ? $data['city'] : null,
                    'postcode' => ($data['postcode'] ?? '') !== '' ? $data['postcode'] : null,
                    'onboarding_status' => $status,
                ]);

                $client->provisionDefaultFolders();

                $row->update([
                    'status' => 'imported',
                    'created_client_id' => $client->id,
                ]);
                $importedCount++;
            }
        });

        $batch->update(['status' => 'completed']);
        $this->refreshBatchCounts($batch);

        ActivityLog::record(
            'client.bulk_imported',
            "Bulk imported {$importedCount} client(s) from {$batch->filename}.",
            $batch,
            auth()->id(),
            $request
        );

        return redirect()->route('bulk-onboarding.show', $batch)
            ->with('success', "Successfully imported {$importedCount} client(s).");
    }

    /**
     * @param array<string, string> $data
     * @param array<string, int> $clientTypesBySlug
     * @param array<int, string> $existingNames
     * @param array<int, string> $existingNumbers
     * @param array<int, string> $seenInBatch
     * @return array<int, string>
     */
    private function validateRow(
        array $data,
        array $clientTypesBySlug,
        array $existingNames,
        array $existingNumbers,
        array $seenInBatch
    ): array {
        $errors = [];

        $companyName = trim((string) ($data['company_name'] ?? ''));
        if ($companyName === '') {
            $errors[] = 'Missing company_name.';
        } else {
            if (in_array(strtolower($companyName), $existingNames, true)) {
                $errors[] = 'Client already exists in database.';
            }
            if (in_array(strtolower($companyName), $seenInBatch, true)) {
                $errors[] = 'Duplicate company_name inside CSV.';
            }
        }

        $typeSlug = trim((string) ($data['client_type_slug'] ?? ''));
        if ($typeSlug === '' || !isset($clientTypesBySlug[$typeSlug])) {
            $errors[] = 'Invalid client_type_slug (use: ' . implode(', ', array_keys($clientTypesBySlug)) . ').';
        }

        $email = trim((string) ($data['email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Missing or invalid email address.';
        }

        $companyNum = strtoupper(trim((string) ($data['company_number'] ?? '')));
        if ($companyNum !== '' && in_array($companyNum, $existingNumbers, true)) {
            $errors[] = "Company number {$companyNum} already exists.";
        }

        return $errors;
    }

    private function refreshBatchCounts(BulkImportBatch $batch): void
    {
        $batch->update([
            'valid_rows' => $batch->rows()->where('status', 'valid')->count(),
            'error_rows' => $batch->rows()->where('status', 'error')->count(),
        ]);
    }
}
