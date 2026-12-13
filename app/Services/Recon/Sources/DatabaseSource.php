<?php

namespace App\Services\Recon\Sources;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DatabaseSource implements SystemSource
{
    public function rows(Carbon $start, Carbon $end): iterable
    {
        $cfg = config('recon.database');

        $query = $this->connection()
            ->table($cfg['table'])
            ->select($this->columns())
            ->whereBetween($cfg['date_column'], [
                $start->copy()->startOfDay(),
                $end->copy()->endOfDay(),
            ]);

        foreach ($query->cursor() as $row) {
            yield (array) $row;
        }
    }

    private function columns(): array
    {
        $cols = config('recon.row_key.system');

        foreach (config('recon.fields') as $field) {
            foreach ($field['system'] ?? [] as $col) {
                $cols[] = $col;
            }
        }

        return array_values(array_unique($cols));
    }

    private function connection(): ConnectionInterface
    {
        $cfg = config('recon.database');

        // A different MySQL database: built from .env, no need to touch config/database.php
        if (! empty($cfg['host'])) {
            config(['database.connections.recon_system' => [
                'driver'    => 'mysql',
                'host'      => $cfg['host'],
                'port'      => $cfg['port'],
                'database'  => $cfg['name'],
                'username'  => $cfg['username'],
                'password'  => $cfg['password'],
                'charset'   => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
                'prefix'    => '',
                'strict'    => true,
            ]]);

            return DB::connection('recon_system');
        }

        return DB::connection($cfg['connection']);
    }
}