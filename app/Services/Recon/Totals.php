<?php

namespace App\Services\Recon;

class Totals
{
    /** Keeps only the configured totals, as the right number type. */
    public static function clean(array $input): array
    {
        $out = [];
        foreach (config('recon.fields') as $key => $cfg) {
            $value     = $input[$key] ?? 0;
            $out[$key] = $cfg['type'] === 'count' ? (int) $value : round((float) $value, 2);
        }

        return $out;
    }

    /** Validation rules for a "totals" input, built from config/recon.php. */
    public static function rules(): array
    {
        $rules = [];
        foreach (config('recon.fields') as $key => $cfg) {
            $rules["totals.{$key}"] = ['required', $cfg['type'] === 'count' ? 'integer' : 'numeric', 'min:0'];
        }

        return $rules;
    }
}