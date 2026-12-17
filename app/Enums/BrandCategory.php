<?php

namespace App\Enums;

enum BrandCategory: string
{
    case Logo = 'logo';
    case MasterCharacter = 'master_character';
    case ExpressionSheet = 'expression_sheet';
    case ColorPalette = 'color_palette';
    case Typography = 'typography';
    case StyleBible = 'style_bible';
    case ReferenceAnimation = 'reference_animation';
    case OpeningTemplate = 'opening_template';
    case EndingTemplate = 'ending_template';

    public function label(): string
    {
        return match ($this) {
            self::Logo => 'Logo resmi',
            self::MasterCharacter => 'Master character reference',
            self::ExpressionSheet => 'Character expression sheet',
            self::ColorPalette => 'Color palette',
            self::Typography => 'Typography guidelines',
            self::StyleBible => 'Visual Style Bible',
            self::ReferenceAnimation => 'Reference animation',
            self::OpeningTemplate => 'Opening template',
            self::EndingTemplate => 'Ending template',
        };
    }

    /** @return list<string> */
    public static function extensions(): array
    {
        return ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'mp4', 'txt'];
    }

    public static function maxKb(): int
    {
        return (int) config('kdp.uploads.brand_mb') * 1024;
    }
}
