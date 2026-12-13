<?php

namespace App\Enums;

enum IssueType: string
{
    case DuplicateInFile = 'duplicate_in_file';
    case DateOutOfRange  = 'date_out_of_range';
    case MissingInSystem = 'missing_in_system';
    case MissingInFile   = 'missing_in_file';
    case AmountMismatch  = 'amount_mismatch';

    public function label(): string
    {
        return match ($this) {
            self::DuplicateInFile => 'Duplicate row in file',
            self::DateOutOfRange  => 'Date outside batch period',
            self::MissingInSystem => 'In file, not in system',
            self::MissingInFile   => 'In system, not in file',
            self::AmountMismatch  => 'Amount mismatch',
        };
    }
}