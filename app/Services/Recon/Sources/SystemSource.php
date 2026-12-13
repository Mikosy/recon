<?php

namespace App\Services\Recon\Sources;

use Illuminate\Support\Carbon;

interface SystemSource
{
    /**
     * Every system record between the two dates (inclusive).
     * Each row is an array keyed by the system column names in config/recon.php.
     *
     * @return iterable<array>
     */
    public function rows(Carbon $start, Carbon $end): iterable;
}