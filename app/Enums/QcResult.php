<?php

namespace App\Enums;

enum QcResult: string
{
    case Pending = 'pending';
    case Passed = 'passed';
    case Failed = 'failed';
    case NeedsRevision = 'needs_revision';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Passed => 'Passed',
            self::Failed => 'Failed',
            self::NeedsRevision => 'Needs Revision',
        };
    }
}
