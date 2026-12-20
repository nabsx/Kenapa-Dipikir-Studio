# Phase 6: Pengujian dan finalisasi

## Perbaikan tes Phase 5
Tiga tes di `PublishingPhaseTest` gagal karena kesalahan di **tes**, bukan di aplikasi: dua memakai operator `+` pada array (nilai yang sama tidak tertimpa), satu memfilter grup log yang tidak ada di data tes. Sudah diperbaiki.

## Instalasi
1. Ekstrak zip ke root proyek, timpa file yang sama.
2. `php artisan view:clear`
3. Pastikan `.env` berisi `APP_TIMEZONE=UTC` (bawaan Laravel). Tanggal disimpan UTC dan ditampilkan WIB; zona lain menggeser jadwal.
4. `php artisan kdp:doctor` (lihat di bawah), lalu `php artisan test`.

Tidak ada migration baru di fase ini.

## File yang menimpa file lama
`bootstrap/app.php` (menambah middleware header keamanan), `phpunit.xml` (menambah `APP_TIMEZONE=UTC`), `resources/views/layouts/app.blade.php` dan `resources/views/components/nav-link.blade.php` (ikon sidebar), `tests/Feature/PublishingPhaseTest.php`.

## Yang baru
- **Header keamanan** (`SecurityHeaders`): X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy, dan HSTS bila HTTPS. CSP sengaja belum dipasang karena Livewire dan Alpine memakai skrip inline; perlu nonce dan uji di server asli.
- **Ikon sidebar** yang konsisten (komponen `x-icon`, SVG inline, tanpa dependensi baru).
- **`php artisan kdp:doctor`**: memeriksa koneksi database, 20 tabel, role, akun Owner aktif, checklist QC, storage bisa ditulis, batas `upload_max_filesize` dan `post_max_size` terhadap batas upload video, zona waktu UTC, `APP_KEY`, serta `APP_DEBUG` dan cookie sesi aman bila `APP_ENV=production`. Keluar dengan kode 1 bila ada yang GAGAL.

## Tes baru (42, ditambah 16 di PublishingPhaseTest yang diperbaiki)
| File | Isi |
|---|---|
| `AuthorizationMatrixTest` (9) | Tabel peran x halaman untuk 17 halaman, semua tab konten, tamu, akun nonaktif, multi-role, tabel semua Gate, endpoint upload, aksi Livewire (bukan hanya tombol yang disembunyikan) |
| `ValidationTest` (6) | Batas dan input salah untuk form konten, pengguna, kategori, login (rate limit 429), request upload |
| `DatabaseIntegrityTest` (9) | 20 tabel ada, unique constraint, foreign key menolak data yatim, hapus permanen konten menghapus semua anak tetapi log audit tetap, hapus user tidak menghapus catatannya, konten yang di-soft-delete tidak merusak halaman mana pun, kode konten unik berurutan, rollback transaksi, tanggal tersimpan UTC |
| `SecurityTest` (9) | Header, XSS pada 10 halaman, regresi label `&lt;short pause&gt;`, password ter-hash, mass assignment, semua POST di grup `web` (CSRF), file privat tidak bisa ditebak lewat URL |
| `DoctorCommandTest` (4) | Perilaku `kdp:doctor` dan parser ukuran php.ini |
| `CodeQualityTest` (5) | Statis: setiap `wire:click/submit/...` menunjuk method yang ada (tidak ada tombol "hiasan"), tabel bisa digulir di layar kecil, viewport dan menu mobile ada, tidak ada `{!! !!}` atau `<button>` tanpa type atau `target=_blank` tanpa noopener, warna brand ada |

Total yang seharusnya dilaporkan `php artisan test`: 66 sebelumnya + 42 baru = 108 tes.

## Pemeriksaan UI responsif manual (tes otomatis tidak bisa melihat layar)
Buka dengan DevTools (F12, ikon perangkat) pada lebar 360, 768, dan 1280 px:
1. 360 px: sidebar menjadi menu yang dibuka tombol ☰; tidak ada gulir horizontal di halaman (hanya di dalam tabel dan Production Board).
2. Production Board: kolom bisa digulir ke samping; seret kartu dan menu "Pindahkan ke" bisa dipakai.
3. Kalender publikasi: bisa digulir horizontal; tombol "+" di tiap hari bisa ditekan dengan jari.
4. Form modal (publikasi, analytics): tidak terpotong, bisa digulir.
5. Teks dan tombol terbaca, fokus keyboard terlihat saat menekan Tab.
Laporkan halaman yang bermasalah; saya perbaiki.

## Daftar periksa sebelum dipakai sungguhan (production)
- `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_TIMEZONE=UTC`, `SESSION_SECURE_COOKIE=true` (bila HTTPS), `SESSION_ENCRYPT=true` disarankan.
- `php.ini` (yang dipakai web server, bukan CLI): `upload_max_filesize` dan `post_max_size` minimal sebesar batas upload video (`KDP_UPLOAD_VIDEO_MB`, bawaan 1024 MB). Restart server setelah mengubah.
- `php artisan config:cache`, `route:cache`, `view:cache`, `migrate --force`.
- Folder `storage` dan `bootstrap/cache` bisa ditulis oleh web server. File produksi ada di disk privat; jangan jalankan `storage:link` untuk folder `content-assets` dan `brand-assets`.
- **Backup database dan folder `storage/app/private`** terjadwal. Fase ini tidak menyertakan backup otomatis. Jangan jalankan `php artisan test` di server produksi (pengaman `_test` akan menolak, tetapi tetap jangan).
- Ganti password Owner awal bila pernah dibagikan; buat akun Editor, Reviewer, Publisher lewat Settings > Pengguna.

## Batasan yang masih ada (jujur)
- **Kode belum pernah saya jalankan.** Yang saya periksa di sini: sintaks semua file PHP, pemeriksaan statis yang sama dengan `CodeQualityTest` (82 pemanggilan `wire:` semuanya menemukan method; tidak ada `{!!`, `<button>` tanpa type, atau tabel tanpa overflow), dan perilaku foreign key cascade di MySQL 8 untuk pola konten, aset, dan review. Tes Feature lainnya baru terbukti setelah Anda menjalankannya.
- Alur dari awal sampai akhir sudah diuji per fase di tes, tetapi satu uji serial dari ide sampai analytics belum ada.
- Argumen `wire:sort` saat kartu hanya diurutkan di kolom yang sama belum bisa saya pastikan; dropdown "Pindahkan ke" tetap tersedia.
- Tidak ada CSP, backup otomatis, notifikasi email, maupun upload otomatis ke platform (di luar lingkup V1 sesuai spesifikasi).
