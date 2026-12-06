<?php

namespace App\Enums;

enum AttemptStatus: string
{
    case Invited = 'invited';
    case InProgress = 'in_progress';
    case Submitted = 'submitted';

    public function label(): string
    {
        return match ($this) {
            self::Invited => 'Not started',
            self::InProgress => 'In progress',
            self::Submitted => 'Submitted',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Invited => 'bg-secondary-lt',
            self::InProgress => 'bg-yellow-lt',
            self::Submitted => 'bg-green-lt',
        };
    }
}
