<?php

namespace App\Services\Recon;

use App\Enums\BatchStatus;
use App\Enums\IssueType;
use App\Models\Batch;
use App\Models\User;
use App\Services\Recon\Sources\SystemSource;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class Reconciler
{
    public function __construct(
        private FileReader $reader,
        private SystemSource $source,
    ) {}

    /** Create an empty batch (waiting for a file). */
    public function open(Carbon $start, Carbon $end, User $user, string $source = 'web'): Batch
    {
        return Batch::create([
            'batch_no'   => $this->newBatchNo(),
            'start_date' => $start->toDateString(),
            'end_date'   => $end->toDateString(),
            'status'     => BatchStatus::Pending,
            'source'     => $source,
            'created_by' => $user->id,
        ]);
    }

    /** File arrives -> batch is created and checked straight away. */
    public function ingest(UploadedFile $file, User $user, ?string $start, ?string $end): Batch
    {
        $parsed = $this->parse($file);

        $from = $start ? Carbon::parse($start) : $parsed['date_from'];
        $to   = $end ? Carbon::parse($end) : $parsed['date_to'];

        if (! $from || ! $to) {
            throw ValidationException::withMessages([
                'start_date' => 'Could not work out the dates from the file. Please send start_date and end_date.',
            ]);
        }

        $batch = $this->open($from, $to, $user, 'api');

        try {
            return $this->attach($batch, $file, $parsed);
        } catch (ValidationException $e) {
            $batch->delete(); // do not leave an empty batch behind
            throw $e;
        }
    }

    /** Upload a file against an existing batch. */
    public function verify(Batch $batch, UploadedFile $file): Batch
    {
        return $this->attach($batch, $file, $this->parse($file));
    }

    private function parse(UploadedFile $file): array
    {
        try {
            return $this->reader->read($file->getRealPath(), $file->getClientOriginalExtension());
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        } catch (Throwable) {
            throw ValidationException::withMessages(['file' => 'Could not read this file.']);
        }
    }

    private function attach(Batch $batch, UploadedFile $file, array $parsed): Batch
    {
        $fields   = config('recon.fields');
        $max      = (int) config('recon.max_issues');
        $tol      = (int) round(config('recon.tolerance') * 100);
        $fileRows = $parsed['rows']; // key => list of rows

        // How many times each key appears in the file (used to label leftovers)
        $occurrences = array_map('count', $fileRows);

        $issues     = [];
        $issueTotal = 0;

        $push = function (
            IssueType $type,
            string $key,
            ?int $line = null,
            ?string $field = null,
            ?float $fileVal = null,
            ?float $sysVal = null,
        ) use (&$issues, &$issueTotal, $max, $batch) {
            $issueTotal++;
            if (count($issues) < $max) {
                $issues[] = [
                    'batch_id'     => $batch->id,
                    'type'         => $type->value,
                    'row_key'      => $key,
                    'file_line'    => $line,
                    'field'        => $field,
                    'file_value'   => $fileVal,
                    'system_value' => $sysVal,
                ];
            }
        };

        // 1. File rows dated outside the batch period
        $startDay = $batch->start_date->toDateString();
        $endDay   = $batch->end_date->toDateString();
        foreach ($fileRows as $key => $list) {
            foreach ($list as $row) {
                if ($row['date']) {
                    $day = $row['date']->toDateString();
                    if ($day < $startDay || $day > $endDay) {
                        $push(IssueType::DateOutOfRange, (string) $key, $row['line']);
                    }
                }
            }
        }

        // 2. Walk the system records: totals + matching (match first, flag what is left)
        $sysCount = 0;
        $sysMinor = [];
        foreach ($fields as $k => $cfg) {
            if ($cfg['type'] === 'sum') {
                $sysMinor[$k] = 0;
            }
        }
        $keyCols = config('recon.row_key.system');

        try {
            foreach ($this->source->rows($batch->start_date, $batch->end_date) as $row) {
                $sysCount++;

                $vals = [];
                foreach ($sysMinor as $k => $_) {
                    $v = 0;
                    foreach ($fields[$k]['system'] as $col) {
                        $v += Normalize::minor($row[$col] ?? null);
                    }
                    $vals[$k]      = $v;
                    $sysMinor[$k] += $v;
                }

                $key = Normalize::key(array_map(fn ($c) => $row[$c] ?? null, $keyCols));

                // Nothing left in the file to pair this system row with
                if ($key === '' || empty($fileRows[$key])) {
                    $push(IssueType::MissingInFile, $key !== '' ? $key : '(no reference)');
                    continue;
                }

                // Pair with the next unmatched file row that has the same key
                $match = array_shift($fileRows[$key]);

                foreach ($vals as $k => $v) {
                    $f = $match['values'][$k];
                    if (abs($f - $v) > $tol) {
                        $push(
                            IssueType::AmountMismatch,
                            $key,
                            $match['line'],
                            $fields[$k]['label'],
                            $f / 100,
                            $v / 100,
                        );
                    }
                }
            }
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages([
                'system' => 'Could not read the system data: ' . $e->getMessage(),
            ]);
        } catch (Throwable $e) {
            report($e);
            throw ValidationException::withMessages([
                'system' => 'Could not read the system data. Check the source settings (details in storage/logs/laravel.log).',
            ]);
        }

        // 3. File rows that found no partner in the system
        foreach ($fileRows as $key => $list) {
            foreach ($list as $row) {
                $type = ($occurrences[$key] ?? 1) > 1 ? IssueType::DuplicateInFile : IssueType::MissingInSystem;
                $push($type, (string) $key, $row['line']);
            }
        }

        // 4. Totals comparison
        $system = [];
        foreach ($fields as $k => $cfg) {
            $system[$k] = $cfg['type'] === 'count' ? $sysCount : round($sysMinor[$k] / 100, 2);
        }

        $differences = [];
        $flagged     = $issueTotal > 0;

        foreach ($fields as $k => $cfg) {
            $isCount = $cfg['type'] === 'count';
            $factor  = $isCount ? 1 : 100;
            $allowed = $isCount ? 0 : $tol;

            $fileVal   = $parsed['totals'][$k];
            $systemVal = $system[$k];

            $diff = (int) round($fileVal * $factor) - (int) round($systemVal * $factor);
            $ok   = abs($diff) <= $allowed;

            $differences[$k] = [
                'file'       => $fileVal,
                'system'     => $systemVal,
                'difference' => round($fileVal - $systemVal, 2),
                'ok'         => $ok,
            ];

            $flagged = $flagged || ! $ok;
        }

        // 5. Save everything (a re-upload replaces the previous result)
        DB::transaction(function () use ($batch, $file, $parsed, $system, $differences, $flagged, $issues, $issueTotal) {
            DB::table('batch_issues')->where('batch_id', $batch->id)->delete();
            foreach (array_chunk($issues, 500) as $chunk) {
                DB::table('batch_issues')->insert($chunk);
            }

            $batch->update([
                'original_filename' => $file->getClientOriginalName(),
                'stored_path'       => $file->store('batches'),
                'file_totals'       => $parsed['totals'],
                'system_totals'     => $system,
                'differences'       => $differences,
                'issue_count'       => $issueTotal,
                'status'            => $flagged ? BatchStatus::Flagged : BatchStatus::Matched,
                'verified_at'       => now(),
            ]);
        });

        return $batch->refresh();
    }

    private function newBatchNo(): string
    {
        return config('recon.batch_prefix') . '-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));
    }
}