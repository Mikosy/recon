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
     * @return array{
     *   totals: array, date_from: ?Carbon, date_to: ?Carbon,
     *   rows: array<string, array<int, array{line:int, values:array, date:?Carbon}>>
     * }
     */
    public function read(string $path, string $extension): array
    {
        $fields  = config('recon.fields');
        $keyCols = config('recon.row_key.file');

        $reader = strtolower($extension) === 'xlsx' ? new XlsxReader() : new CsvReader();
        $reader->open($path);

        $count = 0;
        $sums  = [];
        foreach ($fields as $key => $cfg) {
            if ($cfg['type'] === 'sum') {
                $sums[$key] = 0; // minor units (kobo)
            }
        }

        $index   = null;
        $keyIdx  = [];
        $dateIdx = null;
        $from    = null;
        $to      = null;
        $rows    = [];
        $line    = 0;

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $line++;
                    $cells = $row->toArray();

                    if ($index === null) {
                        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $cells);
                        $index  = array_flip($header);

                        $required = $keyCols;
                        foreach ($fields as $cfg) {
                            foreach ($cfg['file'] ?? [] as $col) {
                                $required[] = $col;
                            }
                        }

                        $missing = [];
                        foreach (array_unique($required) as $col) {
                            if (! isset($index[strtolower($col)])) {
                                $missing[] = $col;
                            }
                        }
                        if ($missing) {
                            throw new RuntimeException('Missing column(s) in file: ' . implode(', ', $missing));
                        }

                        $keyIdx  = array_map(fn ($c) => $index[strtolower($c)], $keyCols);
                        $dateIdx = $index[strtolower(config('recon.file_date_column'))] ?? null;
                        continue;
                    }

                    if (! array_filter($cells, fn ($c) => $c !== null && $c !== '')) {
                        continue; // empty row
                    }

                    $count++;

                    $values = [];
                    foreach ($fields as $key => $cfg) {
                        if ($cfg['type'] !== 'sum') {
                            continue;
                        }
                        $v = 0;
                        foreach ($cfg['file'] as $col) {
                            $v += Normalize::minor($cells[$index[strtolower($col)]] ?? null);
                        }
                        $values[$key] = $v;
                        $sums[$key]  += $v;
                    }

                    $date = $dateIdx !== null ? $this->toDate($cells[$dateIdx] ?? null) : null;
                    if ($date && (! $from || $date->lt($from))) {
                        $from = $date;
                    }
                    if ($date && (! $to || $date->gt($to))) {
                        $to = $date;
                    }

                    $rowKey = Normalize::key(array_map(fn ($i) => $cells[$i] ?? null, $keyIdx))
                        ?: 'LINE-' . $line;

                    $rows[$rowKey][] = ['line' => $line, 'values' => $values, 'date' => $date];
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

        return [
            'totals'    => $totals,
            'date_from' => $from,
            'date_to'   => $to,
            'rows'      => $rows,
        ];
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