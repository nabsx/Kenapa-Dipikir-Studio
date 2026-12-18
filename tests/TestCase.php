<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Pengaman: RefreshDatabase menjalankan migrate:fresh dan MENGHAPUS seluruh isi database.
     * Tes ditolak jalan kecuali database yang dipakai berakhiran "_test".
     * Dipanggil sebelum trait seperti RefreshDatabase dijalankan.
     */
    protected function setUpTraits()
    {
        $connection = config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        if ($database !== ':memory:' && ! str_ends_with($database, '_test')) {
            throw new RuntimeException(
                "Tes dihentikan: database '{$database}' bukan database tes. Pakai database berakhiran _test (lihat phpunit.xml), "
                .'agar data aplikasi Anda tidak terhapus.'
            );
        }

        return parent::setUpTraits();
    }
}
