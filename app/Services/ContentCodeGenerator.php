<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use LogicException;

class ContentCodeGenerator
{
    /** Wajib dipanggil di dalam transaksi agar nomor tidak ganda. */
    public function next(): string
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('ContentCodeGenerator membutuhkan transaksi.');
        }

        $year = (int) now('Asia/Jakarta')->year;

        DB::table('content_sequences')->insertOrIgnore([
            'year' => $year, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $number = (int) DB::table('content_sequences')->where('year', $year)->lockForUpdate()->value('last_number') + 1;

        DB::table('content_sequences')->where('year', $year)->update(['last_number' => $number, 'updated_at' => now()]);

        return sprintf('KDP-%d-%04d', $year, $number);
    }
}
