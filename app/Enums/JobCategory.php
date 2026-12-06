<?php

namespace App\Enums;

enum JobCategory: string
{
    case Academic = 'academic';
    case SeniorNonTeaching = 'senior_non_teaching';
    case JuniorNonTeaching = 'junior_non_teaching';
    case Clinical = 'clinical';

    public function label(): string
    {
        return match ($this) {
            self::Academic => 'Academic Staff',
            self::SeniorNonTeaching => 'Senior Non-Teaching Staff',
            self::JuniorNonTeaching => 'Junior Non-Teaching Staff',
            self::Clinical => 'Clinical / Health Professional',
        };
    }
}
