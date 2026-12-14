<?php

namespace App\Services\Recon;

use Illuminate\Support\Carbon;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use RuntimeException;
use Throwable;

class FileReader
{
    /**
     * Adds up the configured totals of a CSV/Excel file.
     *
     * @return array{totals: array, date_from: ?Carbon, date_to: ?Carbon}
     */
    public function read(string $path, string $extension): array
    {
        $fields = config('recon.fields');

        $reader = strtolower($extension) === 'xlsx' ? new XlsxReader() : new CsvReader();
        $reader->open($path);

        $count = 0;
        $sums  = [];
        foreach ($fields as $key => $cfg) {
            if ($cfg['type'] === 'sum') {
                $sums[$key] = 0; // minor units (kobo), so sums never drift
            }
        }

        $index   = null;
        $dateIdx = null;
        $from    = null;
        $to      = null;

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $cells = $row->toArray();

                    if ($index === null) {
                        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $cells);
                        $index  = array_flip($header);

                        $missing = [];
                        foreach ($fields as $cfg) {
                            foreach ($cfg['columns'] ?? [] as $col) {
                                if (! isset($index[strtolower($col)])) {
                                    $missing[$col] = $col;
                                }
                            }
                        }
                        if ($missing) {
                            throw new RuntimeException('Missing column(s) in file: ' . implode(', ', $missing));
                        }

                        $dateIdx = $index[strtolower(config('recon.date_column'))] ?? null;
                        continue;
                    }

                    if (! array_filter($cells, fn ($c) => $c !== null && $c !== '')) {
                        continue; // empty row
                    }

                    $count++;

                    foreach ($fields as $key => $cfg) {
                        if ($cfg['type'] !== 'sum') {
                            continue;
                        }
                        foreach ($cfg['columns'] as $col) {
                            $sums[$key] += $this->toMinor($cells[$index[strtolower($col)]] ?? null);
                        }
                    }

                    if ($dateIdx !== null) {
                        $d = $this->toDate($cells[$dateIdx] ?? null);
                        if ($d && (! $from || $d->lt($from))) {
                            $from = $d;
                        }
                        if ($d && (! $to || $d->gt($to))) {
                            $to = $d;
                        }
                    }
                }
                break; // first sheet only
            }
        } finally {
            $reader->close();
        }

        if ($index === null) {
            throw new RuntimeException('The file is empty.');
        }

        $totals = [];
        foreach ($fields as $key => $cfg) {
            $totals[$key] = $cfg['type'] === 'count' ? $count : round($sums[$key] / 100, 2);
        }

        return ['totals' => $totals, 'date_from' => $from, 'date_to' => $to];
    }

    private function toMinor(mixed $value): int
    {
        if (is_string($value)) {
            $value = str_replace([',', ' '], '', $value);
        }

        return is_numeric($value) ? (int) round(((float) $value) * 100) : 0;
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