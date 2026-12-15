<?php

namespace App\Enums;

enum BatchEventType: string
{
    case Received = 'received'; // the engine sent a new batch
    case Updated  = 'updated';  // the engine sent an existing batch again
    case Uploaded = 'uploaded'; // a user uploaded a file
    case Reviewed = 'reviewed'; // a user marked a flagged batch as reviewed
    case Reopened = 'reopened'; // the review was removed

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Received',
            self::Updated  => 'Updated by engine',
            self::Uploaded => 'File uploaded',
            self::Reviewed => 'Reviewed',
            self::Reopened => 'Review removed',
        };
    }
}