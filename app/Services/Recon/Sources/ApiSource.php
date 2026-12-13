<?php

namespace App\Services\Recon\Sources;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ApiSource implements SystemSource
{
    public function rows(Carbon $start, Carbon $end): iterable
    {
        $cfg = config('recon.api');

        if (empty($cfg['url'])) {
            throw new RuntimeException('RECON_API_URL is not set.');
        }

        $http = Http::acceptJson()->timeout($cfg['timeout']);
        if (! empty($cfg['token'])) {
            $http = $http->withToken($cfg['token']);
        }

        $page = 1;
        do {
            $response = $http->get($cfg['url'], [
                'start_date' => $start->toDateString(),
                'end_date'   => $end->toDateString(),
                'page'       => $page,
            ]);

            if ($response->failed()) {
                throw new RuntimeException("System API returned HTTP {$response->status()}.");
            }

            $json = $response->json();

            foreach ($json['data'] ?? [] as $row) {
                yield $row;
            }

            $page = $json['next_page'] ?? null;
        } while ($page);
    }
}