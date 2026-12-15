<?php

namespace App\Enums;

enum RoleName: string
{
    case Owner = 'owner';
    case Editor = 'editor';
    case Reviewer = 'reviewer';
    case Publisher = 'publisher';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
