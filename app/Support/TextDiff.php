<?php

namespace App\Support;

class TextDiff
{
    /** @return list<array{type: 'same'|'added'|'removed', text: string}> */
    public static function compare(string $old, string $new): array
    {
        $a = self::split($old);
        $b = self::split($new);
        $n = count($a);
        $m = count($b);
        $lcs = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));

        for ($i = $n - 1; $i >= 0; $i--) {
            for ($j = $m - 1; $j >= 0; $j--) {
                $lcs[$i][$j] = $a[$i] === $b[$j]
                    ? $lcs[$i + 1][$j + 1] + 1
                    : max($lcs[$i + 1][$j], $lcs[$i][$j + 1]);
            }
        }

        $result = [];
        $i = $j = 0;

        while ($i < $n || $j < $m) {
            if ($i < $n && $j < $m && $a[$i] === $b[$j]) {
                $result[] = ['type' => 'same', 'text' => $a[$i]];
                $i++;
                $j++;
            } elseif ($i < $n && ($j >= $m || $lcs[$i + 1][$j] >= $lcs[$i][$j + 1])) {
                $result[] = ['type' => 'removed', 'text' => $a[$i++]];
            } else {
                $result[] = ['type' => 'added', 'text' => $b[$j++]];
            }
        }

        return $result;
    }

    /** Pecah per baris dan per kalimat. */
    private static function split(string $text): array
    {
        return preg_split('/\R+|(?<=[.!?])\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }
}
