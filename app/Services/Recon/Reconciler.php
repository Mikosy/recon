<?php

namespace App\Services\Recon;

use App\Enums\BatchStatus;
use App\Models\Batch;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class Reconciler
{
    /**
     * The settlement engine sends a batch.
     * New batch_no (or none): a batch is created. Existing batch_no: it is updated.
     */
    public function ingest(array $data, User $user): Batch
    {
        try {
            return $this->save($data, $user);
        } catch (UniqueConstraintViolationException) {
            // Two calls for the same new batch_no arrived at the same moment:
            // the second one is now an update.
            return $this->save($data, $user);
        }
    }

    /**
     * Compares the totals of an uploaded file with the batch totals from the engine.
     *
     * @return array{0: array, 1: bool} [differences per total, any difference?]
     */
    public function compare(array $fileTotals, array $expected): array
    {
        $tolerance   = (int) round(config('recon.tolerance') * 100);
        $differences = [];
        $flagged     = false;

        foreach (config('recon.fields') as $key => $cfg) {
            $isCount = $cfg['type'] === 'count';
            $factor  = $isCount ? 1 : 100;
            $allowed = $isCount ? 0 : $tolerance;

            $fileVal = $fileTotals[$key] ?? 0;
            $truth   = $expected[$key] ?? 0;

            $diff = (int) round($fileVal * $factor) - (int) round($truth * $factor);
            $ok   = abs($diff) <= $allowed;

            $differences[$key] = [
                'file'       => $fileVal,
                'system'     => $truth,
                'difference' => round($fileVal - $truth, 2),
                'ok'         => $ok,
            ];

            $flagged = $flagged || ! $ok;
        }

        return [$differences, $flagged];
    }

    /** Re-checks a batch that already has a file against its (possibly new) engine totals. */
    public function refresh(Batch $batch): Batch
    {
        [$differences, $flagged] = $this->compare($batch->file_totals ?? [], $batch->system_totals ?? []);

        $batch->update([
            'differences' => $differences,
            'status'      => $flagged ? BatchStatus::Flagged : BatchStatus::Matched,
        ]);

        return $batch;
    }

    private function save(array $data, User $user): Batch
    {
        return DB::transaction(function () use ($data, $user) {
            $number = isset($data['batch_no']) ? (string) ((int) $data['batch_no']) : null;

            $batch = $number !== null
                ? Batch::where('batch_no', $number)->lockForUpdate()->first()
                : null;

            if ($batch) {
                $batch->revision++;
            } else {
                $batch = new Batch([
                    'batch_no'   => $number ?? $this->nextNumber(),
                    'status'     => BatchStatus::Pending,
                    'origin'     => 'engine',
                    'created_by' => $user->id,
                    'revision'   => 1,
                ]);
            }

            $batch->fill([
                'start_date'    => $data['start_date'],
                'end_date'      => $data['end_date'],
                'system_totals' => Totals::clean($data['totals']),
                'received_at'   => now(),
            ])->save();

            // The new totals may change an earlier result: re-check the file already uploaded
            if ($batch->file_totals) {
                $this->refresh($batch);
            }

            return $batch;
        });
    }

    /** Next free batch number: 1, 2, 3... */
    private function nextNumber(): string
    {
        $max = DB::table('batches')->selectRaw('MAX(CAST(batch_no AS UNSIGNED)) as max_no')->value('max_no');

        return (string) (((int) $max) + 1);
    }
}