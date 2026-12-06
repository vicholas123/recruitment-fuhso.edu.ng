<?php

namespace App\Enums;

enum VacancyStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Closed = 'closed';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function badge(): string
    {
        return match ($this) {
            self::Draft => 'bg-secondary-lt',
            self::Published => 'bg-green-lt',
            self::Closed => 'bg-red-lt',
        };
    }
}
