<?php

namespace App\Enums;

enum ContentStatus: string
{
    case Planning = 'planning';
    case ScriptApproved = 'script_approved';
    case PreProduction = 'pre_production';
    case InProduction = 'in_production';
    case Rendering = 'rendering';
    case ReadyForQc = 'ready_for_qc';
    case Revision = 'revision';
    case ReadyForApproval = 'ready_for_approval';
    case Approved = 'approved';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Planning => 'Planning',
            self::ScriptApproved => 'Script Approved',
            self::PreProduction => 'Pre-production',
            self::InProduction => 'In Production',
            self::Rendering => 'Rendering',
            self::ReadyForQc => 'Ready for QC',
            self::Revision => 'Revision',
            self::ReadyForApproval => 'Ready for Approval',
            self::Approved => 'Approved',
            self::Published => 'Published',
        };
    }
}
