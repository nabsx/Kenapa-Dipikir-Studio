<?php

namespace App\Support;

final class Reorder
{
    /**
     * Memindahkan $id ke indeks $position (mulai 0) pada daftar $ids.
     * Jika $id belum ada, disisipkan. Posisi di luar batas dipaksa masuk batas.
     *
     * @param  list<int>  $ids
     * @return list<int>
     */
    public static function place(array $ids, int $id, int $position): array
    {
        $current = array_search($id, $ids, true);

        if ($current !== false) {
            array_splice($ids, $current, 1);
        }

        $position = max(0, min($position, count($ids)));
        array_splice($ids, $position, 0, [$id]);

        return array_values($ids);
    }
}
