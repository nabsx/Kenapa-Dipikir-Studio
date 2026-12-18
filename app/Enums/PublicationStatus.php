<?php

namespace App\Enums;

enum PublicationStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Published = 'published';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Scheduled => 'Scheduled',
            self::Published => 'Published',
            self::Failed => 'Failed',
            self::Cancelled => 'Cancelled',
        };
    }

    /** Status yang masih "memakai" slot platform untuk konten itu. */
    public function isActive(): bool
    {
        return in_array($this, [self::Draft, self::Scheduled, self::Published], true);
    }
}
