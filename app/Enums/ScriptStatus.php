<?php

namespace App\Enums;

enum ScriptStatus: string
{
    case Draft = 'draft';
    case Review = 'review';
    case Approved = 'approved';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Review => 'Review',
            self::Approved => 'Approved',
        };
    }
}
