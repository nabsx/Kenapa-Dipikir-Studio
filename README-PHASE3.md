# Phase 3: Produksi (Storyboard, Asset Manager, Production Board, Brand Assets)

Status: sintaks PHP semua file dicek (php -l, PHP 8.3) dan fungsi urutan (Reorder) diuji terpisah.
Aplikasi, migrasi, dan file tes BELUM dijalankan. Jalankan php artisan test di komputer Anda.

## 0. Perbaikan bug Phase 2
Error "Access level to ScriptEditor::transition() must be public": Livewire 4 sudah punya method
transition(). Perbaikan sudah ada di paket ini. Nama method lain yang berisiko bentrok juga diganti:
ScriptEditor (submit, approve, load, persist, remember menjadi submitForReview, approveScript,
loadVersion, persistDraft, rememberBase) dan PromptLibrary (history menjadi toggleHistory).
PromptLibrary::render() tidak lagi memakai injeksi parameter.
Karena PHP berhenti di error fatal pertama, mungkin masih ada bentrok lain yang belum terlihat.
Jika muncul lagi, kirim pesan error-nya.

## 1. Pasang (di atas Phase 1 + 2)
1. Cadangkan proyek dan database.
2. Salin isi paket (app, config, database, resources, routes, tests) ke proyek dan timpa.
3. php artisan optimize:clear
4. php artisan migrate
5. npm run build
6. php artisan test

## 2. File Phase 1 dan 2 yang ditimpa
app/Livewire/Scripts/ScriptEditor.php, app/Livewire/Prompts/PromptLibrary.php,
app/Services/ContentWorkflowService.php,
app/Models/Content.php, app/Providers/AppServiceProvider.php, routes/web.php, config/kdp.php,
resources/views/layouts/app.blade.php, resources/views/livewire/scripts/script-editor.blade.php,
resources/views/livewire/prompts/prompt-library.blade.php,
resources/views/livewire/contents/content-show.blade.php, tests/Feature/CoreContentTest.php.
Jika Anda mengubah salah satunya, gabungkan manual.

## 3. Database
Tabel baru: storyboards, content_assets, brand_assets, production_tasks.
Kolom baru pada contents: final_asset_id, thumbnail_asset_id.
Rollback: php artisan migrate:rollback --step=5 (menghapus data Phase 3 saja).

## 4. PENTING: batas upload PHP
Video besar gagal diunggah jika batas PHP kecil (bawaan biasanya 2 MB atau 8 MB).
Di php.ini (cari dengan: php --ini), untuk PHP yang menjalankan php artisan serve:

    upload_max_filesize = 1100M
    post_max_size = 1200M
    max_execution_time = 300
    memory_limit = 512M

Restart server (Laragon/XAMPP: restart Apache). Jika post_max_size terlampaui, PHP membuang seluruh
form dan Laravel menampilkan halaman "419 Page Expired". Itu tanda batas PHP terlalu kecil.
Batas aplikasi (di .env, dalam MB): KDP_UPLOAD_IMAGE_MB=10, KDP_UPLOAD_AUDIO_MB=100,
KDP_UPLOAD_VIDEO_MB=1024, KDP_UPLOAD_FILE_MB=20, KDP_UPLOAD_BRAND_MB=200.
Upload memakai form biasa (bukan upload sementara Livewire yang dibatasi 12 MB) dan belum ada bar progres.
File disimpan di storage/app/private (tidak bisa dibuka lewat URL langsung).
Disk dapat diganti lewat KDP_STORAGE_DISK=s3 setelah disk S3 dikonfigurasi.

## 5. Uji manual
1. Konten baru, tab Storyboard: tambah 3 scene; seret untuk mengurutkan; coba juga Naik/Turun;
   Duplikat; Hapus; Preview storyboard.
2. Tab Assets: unggah voice over .mp3, thumbnail .png, final video .mp4; preview dan unduh;
   klik Jadikan video final dan Jadikan thumbnail; coba hapus video final (harus ditolak).
3. Unggah file .php atau .exe (harus ditolak) dan .mp3 pada kategori Final Video (harus ditolak).
4. Tab Production: tambah tugas, ubah status, lihat progres.
5. Production Board: konten Planning tidak bisa dipindah ke Published. Setujui naskah (Phase 2),
   lalu pindahkan Script Approved, Pre-production (butuh scene), In Production, Rendering,
   Ready for QC (butuh video final). Coba seret kartu, dan coba menu "Pindahkan ke".
6. Brand Assets sebagai Owner: unggah logo. Editor bisa melihat dan mengunduh tetapi tidak bisa mengelola.
7. Masuk sebagai Reviewer: semua halaman bisa dilihat, tombol edit tidak ada.

## 6. Keputusan yang saya ambil
- Pindah status lewat board mengikuti aturan di dokumen rancangan. Ready for QC ke atas baru lengkap di Phase 4.
  Sementara itu hanya Owner yang bisa menarik konten dari Ready for QC kembali ke Rendering, agar tidak buntu.
- Setelah Ready for QC, video final dan thumbnail tidak bisa diganti (Phase 4 menambah jalur revisi).
- Brand Assets hanya dikelola Owner; semua peran bisa melihat dan mengunduh.
- Menghapus aset menghapus file fisik permanen. Barisnya tetap ada (soft delete) untuk jejak audit.
- Drag and drop di board nonaktif saat pencarian atau filter aktif (posisi kartu jadi tidak akurat);
  menu "Pindahkan ke" tetap bisa dipakai. Tiap kolom menampilkan 25 kartu pertama.
- File video dilayani dengan dukungan Range sehingga bisa di-seek di pemutar.

## 7. Belum ada
Bar progres upload, kompresi atau thumbnail otomatis, pemindaian virus, upload langsung ke object storage.
