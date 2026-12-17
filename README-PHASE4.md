# Phase 4: Quality Control dan Approval Center

Paket ini juga berisi **perbaikan bug dari Phase 3**.

## Perbaikan bug
1. `ProductionBoard::sortCard()` memanggil `$group` sebagai argumen wajib, padahal Livewire tidak selalu mengirimnya. Sekarang opsional; bila kosong dipakai kolom kartu saat ini.
2. Label editor naskah menampilkan `&lt;short pause&gt;` (ter-escape dua kali). Sekarang memakai `:label`.
3. Hook berisi kode JavaScript **bukan bug aplikasi**: teks itu tersimpan di kolom Hook konten Anda. Buka konten, tab Overview, hapus isi Hook, lalu Simpan. Versi naskah lama yang membawa teks itu bisa Anda timpa dengan versi baru.

## Instalasi
1. Ekstrak zip ke root proyek, timpa file yang sama.
2. `php artisan migrate`
3. `php artisan db:seed --class=QcChecklistSeeder` (20 item: 9 teknis, 11 kreatif; aman diulang, tidak menimpa jika sudah ada).
4. `php artisan view:clear` lalu `php artisan test` (opsional).

## File yang menimpa file lama
`app/Livewire/Production/ProductionBoard.php`, `app/Livewire/Scripts/ScriptEditor.php`, `resources/views/livewire/scripts/script-editor.blade.php`, `app/Services/ContentWorkflowService.php`, `app/Services/AssetStorageService.php`, `app/Models/Content.php`, `app/Providers/AppServiceProvider.php`, `routes/web.php`, `resources/views/layouts/app.blade.php`, `resources/views/livewire/contents/content-show.blade.php`, `database/seeders/DatabaseSeeder.php`, `tests/Feature/ProductionPhaseTest.php`.

## Database baru
`qc_checklist_templates`, `qc_reviews` (UNIQUE content_id+round, kolom `invalidated_at`), `qc_checklist_results` (`is_passed` NULL = belum diperiksa), `approvals`.

## Aturan alur
- Ready for QC: Owner/Reviewer menekan **Mulai QC**; checklist dibuat dari item aktif (teks disalin, jadi riwayat tidak berubah bila item diedit).
- **Passed** hanya bila semua item sudah diperiksa dan lulus. Item belum diperiksa tidak pernah dihitung lulus. Hasil: Ready for Approval.
- **Failed / Needs Revision** wajib catatan. Hasil: Revision. QC berikutnya menjadi putaran baru.
- Ready for Approval: hanya **Owner** yang bisa Approve, Reject, atau Request Revision (Reject dan Request Revision wajib catatan, keduanya ke Revision). Approved **tidak** otomatis publish.
- Perpindahan ke Ready for Approval, Approved, dan balik dari keduanya hanya lewat QC/Approval (tidak bisa lewat dropdown atau drag di Production Board).
- Mengganti **video final** saat Ready for QC, Ready for Approval, atau Approved membatalkan QC yang berjalan/lulus dan approval lama, lalu konten kembali ke Ready for QC. Mengganti **thumbnail** saat Approved membatalkan approval dan kembali ke Ready for Approval. Setelah Published tetap terkunci.
- Menarik konten dari Ready for QC ke Rendering (Owner) membatalkan QC yang berjalan.

## Halaman
Quality Control (`/quality`), Approval Center (`/approvals`), tab **Quality Control** dan **Approval** di detail konten, Settings > Checklist QC (`/settings/qc-checklist`, Owner).

## Tes manual
1. Buat konten, pilih Final Video, pindahkan sampai Ready for QC.
2. Login sebagai Reviewer: tab Quality Control, Mulai QC. Coba Passed dengan item belum diperiksa: harus ditolak.
3. Tandai semua Lulus, Passed: status jadi Ready for Approval.
4. Reviewer buka tab Approval: tombol tidak ada. Owner: Approve; status Approved.
5. Ulangi dengan Needs Revision tanpa catatan (ditolak), lalu dengan catatan (status Revision).
6. Saat Approved, unggah dan pilih Final Video baru: status kembali Ready for QC, putaran QC bertambah.
7. Settings > Checklist QC: tambah, urutkan, nonaktifkan item.
8. Production Board: seret kartu di kolom yang sama (tidak boleh error lagi).

## Batasan
- **Kode belum dijalankan.** Hanya `php -l` untuk semua file PHP dan pemeriksaan keseimbangan tag Blade. `tests/Feature/QualityPhaseTest.php` (23 tes) belum pernah dieksekusi karena Laravel tidak bisa dipasang di lingkungan saya.
- Saya belum bisa memastikan argumen yang dikirim `wire:sort` saat kartu hanya diurutkan di kolom yang sama. Handler kini menerima 2 atau 3 argumen, dan dropdown "Pindahkan ke" tetap tersedia.
