<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * PENGAMAN: RefreshDatabase menghapus seluruh tabel. Tes hanya boleh berjalan
     * pada database yang namanya berakhiran "_test". Pengecekan dilakukan saat
     * aplikasi dibuat, sebelum trait database sempat menyentuh database.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $default = $app['config']->get('database.default');
        $db = (string) $app['config']->get("database.connections.$default.database");

        if (! in_array($default, ['mysql', 'pgsql'], true) || ! str_ends_with($db, '_test')) {
            throw new \RuntimeException(
                "Tes dihentikan: database '$db' ($default) bukan database tes MySQL/PostgreSQL. Periksa phpunit.xml (DB_DATABASE=desaininaja_test)."
            );
        }

        return $app;
    }
}
