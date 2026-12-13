<?php

namespace App\Services\Recon\Sources;

use Illuminate\Support\Carbon;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use RuntimeException;
use Throwable;

class FileSource implements SystemSource
{
    public function rows(Carbon $start, Carbon $end): iterable
    {
        $cfg  = config('recon.file');
        $path = $cfg['path'] ?? null;

        if (empty($path)) {
            throw new RuntimeException('RECON_FILE_PATH is not set.');
        }

        // Relative paths are relative to the project folder
        if (! preg_match('~^([A-Za-z]:[\\\\/]|[\\\\/])~', $path)) {
            $path = base_path($path);
        }

        if (! is_file($path)) {
            throw new RuntimeException("System file not found: {$path}");
        }

        $reader = strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'xlsx'
            ? new XlsxReader()
            : new CsvReader();
        $reader->open($path);

        $from    = $start->copy()->startOfDay();
        $to      = $end->copy()->endOfDay();
        $dateKey = $cfg['date_column'];
        $header  = null;

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $cells = $row->toArray();

                    if ($header === null) {
                        // "Terminal ID" -> terminal_id, "Amount Due Origin State" -> amount_due_origin_state
                        $header = array_map(fn ($h) => $this->slug($h), $cells);
                        continue;
                    }

                    if (! array_filter($cells, fn ($c) => $c !== null && $c !== '')) {
                        continue;
                    }

                    $record = [];
                    foreach ($header as $i => $name) {
                        if ($name !== '') {
                            $record[$name] = $cells[$i] ?? null;
                        }
                    }

                    // Only rows inside the batch period (rows without a readable date are kept)
                    $date = $this->toDate($record[$dateKey] ?? null);
                    if ($date && ($date->lt($from) || $date->gt($to))) {
                        continue;
                    }

                    yield $record;
                }
                break; // first sheet only
            }
        } finally {
            $reader->close();
        }
    }

    private function slug(mixed $header): string
    {
        return strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '_', (string) $header), '_'));
    }

    private function toDate(mixed $value): ?Carbon
    {
        try {
            if ($value instanceof \DateTimeInterface) {
                return Carbon::instance($value);
            }

            return ($value !== null && $value !== '') ? Carbon::parse((string) $value) : null;
        } catch (Throwable) {
            return null;
        }
    }
}