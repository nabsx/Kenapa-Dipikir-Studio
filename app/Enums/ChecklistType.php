<?php

namespace App\Enums;

enum ChecklistType: string
{
    case Technical = 'technical';
    case Creative = 'creative';

    public function label(): string
    {
        return match ($this) {
            self::Technical => 'Teknis',
            self::Creative => 'Kreatif',
        };
    }
}
