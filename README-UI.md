# Pembaruan UI/UX + perbaikan seret Production Board

Salin semua file di zip ini ke proyek (timpa). Lalu:

    npm run build        (atau npm run dev)
    php artisan view:clear
    php artisan test     (hanya jika database kdp_studio_test sudah ada)

## File yang ditimpa
- resources/css/app.css
- resources/views/layouts/app.blade.php (navbar berkelompok, lencana antrean, drawer mobile)
- resources/views/components/{nav-link,modal,guest-layout}.blade.php
- resources/views/livewire/production/production-board.blade.php (seret baru, tanpa wire:sort)
- app/Livewire/Production/ProductionBoard.php (toast kesalahan berwarna merah)

## Cara kerja seret
Memakai drag-and-drop HTML5 lewat Alpine. Saat kartu diseret, kolom yang BOLEH dituju
menyala hijau; kolom lain redup. Aturan workflow tetap berlaku: banyak perpindahan memang
ditolak (mis. Planning hanya ke Script Approved, dan itu butuh Owner + naskah disetujui).
Penolakan tampil sebagai toast merah. Menu "Pindahkan ke" tetap ada sebagai cadangan.

## Yang sudah dan belum diuji
- Logika seret diuji di Chromium (Playwright) dengan Alpine asli dan $wire tiruan:
  drop ke kolom valid, drop ke kolom tidak valid (diabaikan), urut ulang di kolom sama.
- CSS berhasil dikompilasi Tailwind 4. php -l dan pemeriksaan wire:* lolos.
- BELUM dijalankan: Blade/Livewire asli dan feature test (sandbox tidak bisa memasang Laravel).
- Layar sentuh: seret HTML5 tidak andal di HP; gunakan menu "Pindahkan ke".

## Tambahan: bug field Hook + scrollbar
- app/Livewire/Scripts/ScriptEditor.php dan resources/views/livewire/scripts/script-editor.blade.php:
  properti publik `$hook` bentrok dengan method `hook` milik Livewire ($wire.hook), sehingga
  textarea menampilkan kode fungsi JavaScript. Diganti nama menjadi `$hookText`.
- Scrollbar sidebar dibuat tipis dan gelap (kelas kdp-scroll di app.css + layouts/app.blade.php).
- Naskah yang sudah tersimpan dengan isi Hook berupa kode JS perlu dibersihkan manual (lihat balasan).

## Tambahan: desain dashboard + navbar sesuai mockup
- resources/css/app.css: token warna baru (side, accent, ok, warn, line, soft, page...), font Space Grotesk + Geist.
- layouts/app.blade.php, components/nav-link.blade.php: sidebar gelap #13233A, kotak pencarian (Ctrl/Cmd+K),
  header dengan judul + subjudul + tombol "Buat Konten".
- livewire/dashboard/overview.blade.php + app/Livewire/Dashboard/Overview.php: KPI utama, strip antrean,
  Production Overview (pipeline + 10 tahap), Recent Activities dengan filter (Semua/Produksi/Naskah/Publikasi).
- app/Livewire/Contents/ContentIndex.php: pencarian dari sidebar (?q=) dan ?buat=1 membuka form konten baru.
Catatan: font dimuat dari Google Fonts (perlu internet; tanpa itu otomatis pakai font sistem).
Ikon memakai SVG bawaan (bukan Material Symbols), tombol notifikasi di mockup tidak dibuat karena belum ada fiturnya.
Belum dijalankan di Laravel; tampilan hanya diperiksa statis (CSS terkompilasi, php -l, pemeriksaan wire:*).

## Logo + deploy
- public/images/{logo,logo-login,favicon,apple-touch-icon}.png dan public/favicon.ico dibuat dari logo maskot.
- layouts/app.blade.php dan components/guest-layout.blade.php memakai logo + favicon.
- deploy.sh, .env.production.example, README-DEPLOY.md: taruh di root proyek, lalu chmod +x deploy.sh.

## Papan produksi: tinggi kolom dibatasi
Tiap kolom setinggi layar maksimal dan punya scroll vertikal sendiri, jadi scrollbar horizontal
selalu terlihat dan kolom Published tidak memanjang. (production-board.blade.php, app.css)

## All Contents (desain mockup)
- resources/views/livewire/contents/content-index.blade.php, app/Livewire/Contents/ContentIndex.php:
  chip status dengan jumlah, pencarian + kategori, tabel dengan badge status/prioritas, ringkasan
  "Menampilkan x-y dari n", tombol Reset Filter. Pilih-semua/bulk dan tombol opsi baris dari mockup
  tidak dibuat (belum ada aksinya).
