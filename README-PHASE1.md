# Kenapa Dipikir? Studio, Phase 1 (Fondasi)

Status: hanya dicek sintaksnya (php -l, PHP 8.3). BELUM dijalankan dan BELUM diuji,
karena ruang kerja pembuat tidak bisa mengakses Packagist.

## Kebutuhan
PHP 8.2 (ekstensi pdo_mysql, pdo_sqlite, mbstring), Composer 2, Node.js 20.19+ atau 22.12+, MySQL 8.

## 1. Cek lingkungan
    php -v
    composer -V
    node -v
    mysql --version

## 2. Buat proyek
    composer create-project laravel/laravel kdp-studio "^12.0"
    cd kdp-studio
    composer config platform.php 8.2.0
    composer update
    composer require "livewire/livewire:^4.0"

## 3. Salin file paket ini
Salin folder app, bootstrap, database, resources, routes, tests ke dalam kdp-studio
dan timpa file yang sama. Lakukan hanya pada proyek baru.

File bawaan Laravel yang ditimpa:
bootstrap/app.php, routes/web.php, app/Models/User.php, app/Providers/AppServiceProvider.php,
database/seeders/DatabaseSeeder.php, resources/css/app.css, tests/Feature/ExampleTest.php

## 4. MySQL
    CREATE DATABASE kdp_studio CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

Di file .env:
    APP_NAME="Kenapa Dipikir Studio"
    APP_URL=http://127.0.0.1:8000
    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=kdp_studio
    DB_USERNAME=isi_user
    DB_PASSWORD=isi_password
    MAIL_MAILER=log

## 5. Jalankan
    php artisan migrate --seed
    php artisan kdp:create-owner
    npm install
    npm run build
    php artisan serve

Buka http://127.0.0.1:8000

## 6. Uji
    php artisan test

Cek manual:
1. Masuk sebagai Owner; Dashboard dan menu Settings tampil.
2. Tambah, ubah, hapus kategori.
3. Buat user Editor; masuk sebagai Editor; menu Settings hilang dan /settings/users memberi 403.
4. Coba nonaktifkan satu-satunya Owner; harus ditolak.
5. Lupa password: tautan reset tertulis di storage/logs/laravel.log.
6. Perkecil jendela; tombol menu tampil.

## Perubahan database
- users: kolom is_active
- tabel baru: roles, role_user, categories
- data awal: 4 role, 6 kategori (tanpa user)

## Sebelum online
APP_ENV=production, APP_DEBUG=false, HTTPS, SESSION_SECURE_COOKIE=true, mailer asli.
