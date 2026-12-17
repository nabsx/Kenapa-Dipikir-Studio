# Phase 2: Inti Konten

Status: sintaks dicek (php -l, PHP 8.3) dan fungsi hitung kata serta perbandingan teks diuji terpisah.
Aplikasi dan file tes BELUM dijalankan.

## Pasang (di atas proyek Phase 1)
1. Cadangkan proyek dan database (atau commit ke Git).
2. Salin folder app, config, database, resources, routes, tests ke proyek dan timpa.
3. Jalankan:

    php artisan optimize:clear
    php artisan migrate
    npm run build
    php artisan test

Opsional di .env: KDP_WPM=150 (kecepatan voice-over, kata per menit).

## File Phase 1 yang ditimpa
routes/web.php, app/Providers/AppServiceProvider.php, app/Livewire/Dashboard/Overview.php,
app/Livewire/Settings/CategoryManager.php, resources/views/layouts/app.blade.php,
resources/views/components/nav-link.blade.php, resources/views/livewire/dashboard/overview.blade.php.
Jika Anda sudah mengubah salah satunya, gabungkan manual.

## Database (hanya tabel baru)
content_ideas, content_sequences, contents, scripts, prompt_templates, activity_logs.
Tambahan dari rancangan: scripts.lock_version (cegah saling timpa), prompt_templates.is_latest.
Rollback: php artisan migrate:rollback --step=5 (menghapus data Phase 2).

## Uji manual
1. Idea Bank: buat ide, ubah status ke Selected, Convert to Content; kode KDP-2026-0001.
2. Tab Script: tulis naskah berisi <short pause>, tunggu 2 detik (autosave), muat ulang; tag tetap ada.
3. Kirim untuk review, Approve sebagai Owner; status konten menjadi Script Approved.
4. Ubah naskah approved lalu Simpan; muncul v2; bandingkan v1 dan v2.
5. Prompt Library: simpan Style Bible, ubah isinya; muncul v2 di Riwayat.
6. Masuk sebagai Editor: tombol Approve tidak ada. Sebagai Reviewer: menu Idea Bank tidak ada.
7. Kategori yang sudah dipakai tidak bisa dihapus.

## Belum ada di Phase 2
Tab Storyboard, Assets, Production, QC, Approval, Publishing, Analytics (phase berikutnya).
Kecepatan bicara diatur lewat .env, belum lewat halaman Settings.
