<?php

namespace App\Enums;

enum DepartmentType: string
{
    case Academic = 'academic';
    case Administrative = 'administrative';
    case Clinical = 'clinical';

    public function label(): string
    {
        return match ($this) {
            self::Academic => 'Academic Department',
            self::Administrative => 'Administrative Unit',
            self::Clinical => 'Clinical / Health Services',
        };
    }
}
