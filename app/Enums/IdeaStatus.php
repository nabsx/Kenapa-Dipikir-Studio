<?php

namespace App\Enums;

enum IdeaStatus: string
{
    case New = 'new';
    case Selected = 'selected';
    case Rejected = 'rejected';
    case Converted = 'converted';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New Idea',
            self::Selected => 'Selected',
            self::Rejected => 'Rejected',
            self::Converted => 'Converted to Content',
        };
    }
}
