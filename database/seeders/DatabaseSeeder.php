<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Sengaja tidak membuat user. Gunakan: php artisan kdp:create-owner
        $this->call([RoleSeeder::class, CategorySeeder::class, QcChecklistSeeder::class]);
    }
}
