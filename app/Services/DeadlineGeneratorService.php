<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Deadline;
use Carbon\Carbon;

class DeadlineGeneratorService
{
    public function generateForClient(Client $client): int
    {
        $client->loadMissing('clientType');
        $types = $client->clientType?->default_deadlines ?? ['self_assessment'];
        $created = 0;

        foreach ($types as $type) {
            $exists = Deadline::where('client_id', $client->id)
                ->where('deadline_type', $type)
                ->where('status', '!=', 'filed')
                ->exists();

            if ($exists) {
                continue;
            }

            [$periodEnd, $dueDate] = $this->calculateDates($client, $type);

            $deadline = new Deadline([
                'client_id' => $client->id,
                'deadline_type' => $type,
                'period_end_date' => $periodEnd?->toDateString(),
                'due_date' => $dueDate->toDateString(),
                'status' => 'upcoming',
            ]);
            $deadline->status = $deadline->computeTrafficStatus();
            $deadline->save();
            $created++;
        }

        return $created;
    }

    public function refreshStatuses(): int
    {
        $updated = 0;
        Deadline::where('status', '!=', 'filed')->chunkById(100, function ($deadlines) use (&$updated) {
            foreach ($deadlines as $deadline) {
                $newStatus = $deadline->computeTrafficStatus();
                if ($deadline->status !== $newStatus) {
                    $deadline->update(['status' => $newStatus]);
                    $updated++;
                }
            }
        });

        return $updated;
    }

    /**
     * @return array{0: ?Carbon, 1: Carbon}
     */
    private function calculateDates(Client $client, string $type): array
    {
        $now = now()->startOfDay();
        $yearEnd = $this->resolveYearEnd($client->accounting_ref_date, $now);

        return match ($type) {
            'annual_accounts' => [$yearEnd, $yearEnd->copy()->addMonths(9)],
            'corporation_tax' => [$yearEnd, $yearEnd->copy()->addMonths(9)->addDay()],
            'confirmation_statement' => [
                $client->incorporation_date?->copy()->year($now->year) ?? $now,
                ($client->incorporation_date?->copy()->year($now->year) ?? $now->copy()->addMonths(2))->addDays(14),
            ],
            'self_assessment', 'tax_return' => [
                Carbon::create($now->month >= 4 ? $now->year : $now->year - 1, 4, 5),
                Carbon::create($now->month >= 2 ? $now->year + 1 : $now->year, 1, 31),
            ],
            'vat' => [
                $now->copy()->endOfQuarter(),
                $now->copy()->endOfQuarter()->addMonth()->addDays(7),
            ],
            'payroll' => [
                $now->copy()->endOfMonth(),
                $now->copy()->addMonthNoOverflow()->day(19),
            ],
            default => [$now, $now->copy()->addDays(30)],
        };
    }

    private function resolveYearEnd(?string $refDate, Carbon $now): Carbon
    {
        if ($refDate && preg_match('/^(\d{2})-(\d{2})$/', $refDate, $m)) {
            $candidate = Carbon::create($now->year, (int) $m[1], (int) $m[2]);
            if ($candidate->copy()->addMonths(9)->isPast()) {
                $candidate->addYear();
            }

            return $candidate;
        }

        return Carbon::create($now->year, 3, 31);
    }
}
