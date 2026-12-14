<?php

namespace App\Enums;

enum BatchStatus: string
{
    case Pending = 'pending'; // received from the engine, waiting for a file
    case Matched = 'matched';
    case Flagged = 'flagged';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Matched => 'Matched',
            self::Flagged => 'Flagged',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'grey',
            self::Matched => 'green',
            self::Flagged => 'red',
        };
    }
}