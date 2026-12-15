<?php

namespace App\Services\Recon;

use App\Enums\BatchEventType;
use App\Enums\BatchStatus;
use App\Models\Batch;
use App\Models\BatchEvent;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class Reconciler
{
    public function __construct(private FileReader $reader) {}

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
     * A user uploads a file for a batch: its totals are compared with the
     * engine's totals. Uploading again replaces the previous result and file.
     */
    public function verify(Batch $batch, UploadedFile $file, User $user): Batch
    {
        try {
            $parsed = $this->reader->read($file->getRealPath(), $file->getClientOriginalExtension());
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        } catch (Throwable) {
            throw ValidationException::withMessages(['file' => 'Could not read this file.']);
        }

        [$differences, $flagged] = $this->compare($parsed['totals'], $batch->system_totals ?? []);

        $oldPath = $batch->stored_path;
        $cleared = $batch->isReviewed();
        $status  = $flagged ? BatchStatus::Flagged : BatchStatus::Matched;

        $batch->update([
            'original_filename' => $file->getClientOriginalName(),
            'stored_path'       => $file->store('batches'),
            'file_totals'       => $parsed['totals'],
            'differences'       => $differences,
            'status'            => $status,
            'verified_at'       => now(),
            'reviewed_by'       => null, // a new result: an earlier review no longer applies
            'reviewed_at'       => null,
            'review_note'       => null,
        ]);

        if ($oldPath) {
            Storage::delete($oldPath);
        }

        $this->record($batch, $user, BatchEventType::Uploaded, [
            'filename'       => $file->getClientOriginalName(),
            'status'         => $status->value,
            'differing'      => $this->differing($differences),
            'review_cleared' => $cleared,
        ]);

        return $batch;
    }

    /** Marks a flagged batch as reviewed, with a note. */
    public function review(Batch $batch, User $user, string $note): Batch
    {
        if ($batch->status !== BatchStatus::Flagged) {
            throw ValidationException::withMessages(['note' => 'Only a flagged batch can be reviewed.']);
        }

        $batch->update([
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
            'review_note' => $note,
        ]);

        $this->record($batch, $user, BatchEventType::Reviewed, ['note' => $note]);

        return $batch;
    }

    /** Removes the review. */
    public function reopen(Batch $batch, User $user): Batch
    {
        $batch->update(['reviewed_by' => null, 'reviewed_at' => null, 'review_note' => null]);

        $this->record($batch, $user, BatchEventType::Reopened);

        return $batch;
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
            'reviewed_by' => null, // a new result: an earlier review no longer applies
            'reviewed_at' => null,
            'review_note' => null,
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

            $isNew  = $batch === null;
            $before = null;

            if ($isNew) {
                $batch = new Batch([
                    'batch_no'   => $number ?? $this->nextNumber(),
                    'status'     => BatchStatus::Pending,
                    'origin'     => 'engine',
                    'created_by' => $user->id,
                    'revision'   => 1,
                ]);
            } else {
                $before = [
                    'system_totals' => $batch->system_totals ?? [],
                    'start_date'    => $batch->start_date->toDateString(),
                    'end_date'      => $batch->end_date->toDateString(),
                ];
                $batch->revision++;
            }

            $batch->fill([
                'start_date'    => $data['start_date'],
                'end_date'      => $data['end_date'],
                'system_totals' => Totals::clean($data['totals']),
                'received_at'   => now(),
            ])->save();

            if ($isNew) {
                $this->record($batch, $user, BatchEventType::Received, [
                    'totals'     => $batch->system_totals,
                    'start_date' => $batch->start_date->toDateString(),
                    'end_date'   => $batch->end_date->toDateString(),
                ]);

                return $batch;
            }

            $changes = $this->changes($before, $batch);
            $status  = null;
            $cleared = false;

            // The new totals may change an earlier result: re-check the file already uploaded
            if ($changes && $batch->file_totals) {
                $cleared = $batch->isReviewed();
                $this->refresh($batch);
                $status = $batch->status->value;
            }

            $this->record($batch, $user, BatchEventType::Updated, [
                'revision'       => $batch->revision,
                'changes'        => $changes,
                'status'         => $status,
                'review_cleared' => $cleared,
            ]);

            return $batch;
        });
    }

    /** What the engine changed: the period and/or any total. */
    private function changes(array $before, Batch $batch): array
    {
        $changes   = [];
        $oldPeriod = $before['start_date'] . ' to ' . $before['end_date'];
        $newPeriod = $batch->start_date->toDateString() . ' to ' . $batch->end_date->toDateString();

        if ($oldPeriod !== $newPeriod) {
            $changes[] = ['key' => 'period', 'label' => 'Period', 'from' => $oldPeriod, 'to' => $newPeriod];
        }

        foreach (config('recon.fields') as $key => $cfg) {
            $from = $before['system_totals'][$key] ?? 0;
            $to   = $batch->system_totals[$key] ?? 0;

            if (round((float) $from, 2) !== round((float) $to, 2)) {
                $changes[] = ['key' => $key, 'label' => $cfg['label'], 'from' => $from, 'to' => $to];
            }
        }

        return $changes;
    }

    /** The totals that differ, for the activity log. */
    private function differing(array $differences): array
    {
        $out = [];
        foreach ($differences as $key => $d) {
            if (! $d['ok']) {
                $out[] = [
                    'key'        => $key,
                    'label'      => config("recon.fields.{$key}.label"),
                    'difference' => $d['difference'],
                ];
            }
        }

        return $out;
    }

    private function record(Batch $batch, ?User $user, BatchEventType $type, array $data = []): void
    {
        BatchEvent::create([
            'batch_id' => $batch->id,
            'user_id'  => $user?->id,
            'type'     => $type,
            'data'     => $data ?: null,
        ]);
    }

    /** Next free batch number: 1, 2, 3... */
    private function nextNumber(): string
    {
        $max = DB::table('batches')->selectRaw('MAX(CAST(batch_no AS UNSIGNED)) as max_no')->value('max_no');

        return (string) (((int) $max) + 1);
    }
}