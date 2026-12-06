<?php

namespace App\Enums;

enum EmploymentType: string
{
    case Permanent = 'permanent';
    case Contract = 'contract';
    case Temporary = 'temporary';
    case Visiting = 'visiting';
    case Sabbatical = 'sabbatical';

    public function label(): string
    {
        return match ($this) {
            self::Permanent => 'Permanent & Pensionable',
            self::Contract => 'Contract',
            self::Temporary => 'Temporary',
            self::Visiting => 'Visiting',
            self::Sabbatical => 'Sabbatical',
        };
    }
}
