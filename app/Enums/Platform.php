<?php

namespace App\Enums;

enum Platform: string
{
    case YoutubeShorts = 'youtube_shorts';
    case Tiktok = 'tiktok';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::YoutubeShorts => 'YouTube Shorts',
            self::Tiktok => 'TikTok',
            self::Both => 'YouTube Shorts dan TikTok',
        };
    }
}
