<?php

namespace App\Support;

final class FileKind
{
    public static function fromExtension(string $extension): string
    {
        return match (strtolower($extension)) {
            'jpg', 'jpeg', 'png', 'webp' => 'image',
            'mp3', 'wav', 'm4a' => 'audio',
            'mp4', 'webm' => 'video',
            default => 'file',
        };
    }
}
