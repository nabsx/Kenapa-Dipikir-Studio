# Phase 5: Publishing, Analytics, Activity Log (+ perbaikan akun yang hilang)

## 0. WAJIB DULU: akun hilang setiap kali `php artisan test`
**Penyebab:** di Laravel 12 `phpunit.xml` bawaan tidak menetapkan database tes, jadi `php artisan test` memakai database di `.env` Anda. Tes memakai `RefreshDatabase` yang menjalankan `migrate:fresh`, yaitu **menghapus semua tabel dan datanya**, termasuk akun Owner. Setiap kali tes jalan, akun hilang.

**Perbaikan (paket ini):**
1. `phpunit.xml` kini memakai database terpisah `kdp_studio_test` (host, user, password tetap dari `.env`).
2. `tests/TestCase.php` menolak menjalankan tes bila nama database tidak berakhiran `_test`, jadi kejadian ini tidak bisa terulang walau `phpunit.xml` berubah.

**Langkah (sekali saja):**
1. Nyalakan Laragon (Start All).
2. Buat database tes. Di Laragon: Menu > Terminal, lalu
   `mysql -u root -e "CREATE DATABASE kdp_studio_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"`
   (tambahkan `-p` bila root punya password). Atau buat lewat HeidiSQL.
3. Pulihkan database aplikasi Anda: `php artisan migrate`, lalu `php artisan db:seed`, lalu `php artisan kdp:create-owner` (buat akun Owner lagi).
4. `php artisan test`. Akun Anda tidak lagi tersentuh. Data konten yang terhapus sebelumnya tidak bisa dipulihkan dari sini, kecuali Anda punya backup database.

Jika setelah ini masih tidak bisa login saat baru menyalakan laptop **tanpa** menjalankan tes, kirimkan pesan error persisnya di halaman login. Itu masalah lain.

## Perbaikan tes
`QualityPhaseTest::test_deleting_a_template_keeps_review_history` gagal karena kesalahan di tes (membandingkan item pertama yang urutannya berbeda), bukan di aplikasi. Sudah diperbaiki.

## Instalasi
1. Ekstrak zip ke root proyek, timpa file yang sama.
2. `php artisan migrate`
3. `php artisan view:clear`

## File yang menimpa file lama
`phpunit.xml`, `tests/TestCase.php`, `tests/Feature/QualityPhaseTest.php`, `app/Services/ContentWorkflowService.php`, `app/Providers/AppServiceProvider.php`, `app/Models/Content.php`, `app/Models/ActivityLog.php`, `app/Livewire/Dashboard/Overview.php`, `resources/views/livewire/dashboard/overview.blade.php`, `routes/web.php`, `resources/views/layouts/app.blade.php`, `resources/views/livewire/contents/content-show.blade.php`.

## Database baru
`publications` dan `content_analytics`.

## Aturan
**Publishing Calendar** (`/publishing`, kalender bulanan dan daftar):
- Publikasi dilakukan **manual**; sistem hanya mencatat jadwal, status, dan URL. Tidak ada upload otomatis.
- Hanya Owner dan Publisher yang boleh membuat/mengubah; peran lain hanya melihat.
- Hanya konten **Approved** yang bisa dijadwalkan. Satu konten bisa di beberapa platform, tetapi hanya satu publikasi aktif (Draft/Scheduled/Published) per platform.
- Scheduled wajib jadwal. Published wajib waktu terbit (tidak di masa depan) dan URL http/https yang valid.
- Status: Draft, Scheduled, Published, Failed, Cancelled. Published bersifat final (hanya URL, caption, hashtags yang bisa diubah). Cancelled hanya bisa kembali ke Draft.
- Publikasi pertama yang Published mengubah konten menjadi **Published**. Setelah itu video final dan thumbnail terkunci.
- Jam diinput dan ditampilkan dalam WIB, disimpan UTC.

**Analytics** (`/analytics`): input manual per video yang Published dan terbit di platform itu. Setiap catatan adalah angka kumulatif pada tanggalnya; ringkasan (total views, engagement, per kategori, terbaik/terendah) memakai catatan **terbaru** per video dan platform, bukan jumlah seluruh riwayat. Terendah baru tampil bila ada minimal dua video. Tanpa data: empty state, tidak ada data contoh.

**Activity Log** (`/activity-log`, Owner): filter pengguna, jenis, kata kunci, rentang tanggal. Jadwal ulang dicatat dengan nilai lama dan baru.

**Dashboard**: tambahan kartu "Jadwal publikasi", Upcoming Publishing, dan Performance Overview.

## Tes manual
1. Login Publisher (atau Owner). Konten Approved: Publishing Calendar > Tambah publikasi, Scheduled dengan jadwal. Muncul di kalender sesuai tanggal WIB.
2. Ubah jadwal; cek Activity Log (Owner) menampilkan `publication.rescheduled`.
3. Ubah ke Published tanpa URL: ditolak. Isi URL valid: konten menjadi Published.
4. Tambah platform kedua untuk konten yang sama; coba duplikat platform yang sama: ditolak.
5. Analytics > Catat analytics; coba angka negatif atau tanggal besok: ditolak. Catat dua kali di tanggal berbeda: ringkasan memakai yang terbaru.
6. Login Editor: kalender dan analytics terbaca, tombol tambah tidak ada.
7. `php artisan test` dan pastikan akun Owner Anda masih bisa login sesudahnya.

## Batasan
- **Kode belum dijalankan oleh saya.** Hanya `php -l` dan pemeriksaan tag Blade. `PublishingPhaseTest` (16 tes) belum pernah dieksekusi; di Phase 4, tes yang saya tulis ternyata 22 dari 23 lolos saat Anda jalankan.
- Ringkasan analytics dihitung di PHP dari semua snapshot terbaru; cukup untuk satu channel, perlu dioptimalkan bila datanya puluhan ribu video.
- Kalender menampilkan 3 entri per hari; sisanya ada di tampilan Daftar.
