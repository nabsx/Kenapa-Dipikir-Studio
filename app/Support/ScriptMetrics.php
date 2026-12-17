<?php

namespace App\Support;

class ScriptMetrics
{
    /** Tag TTS seperti <short pause> diabaikan HANYA saat menghitung; teks asli tidak diubah. */
    public static function wordCount(string $text): int
    {
        $clean = preg_replace('/<\p{L}[^<>\r\n]{0,39}>/u', ' ', $text) ?? $text;
        $tokens = preg_split('/\s+/u', $clean, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return count(array_filter($tokens, fn (string $token) => preg_match('/[\p{L}\p{N}]/u', $token) === 1));
    }

    public static function estimateSeconds(string $text, int $wordsPerMinute): int
    {
        return (int) ceil(self::wordCount($text) * 60 / max(1, $wordsPerMinute));
    }
}
