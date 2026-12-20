<?php

namespace App\Console\Commands;

use App\Enums\RoleName;
use App\Models\QcChecklistTemplate;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class DoctorCommand extends Command
{
    protected $signature = 'kdp:doctor';

    protected $description = 'Memeriksa kesiapan instalasi (database, akun Owner, storage, batas upload, konfigurasi)';

    /** Tabel minimal dari spesifikasi ditambah tabel pendukung. */
    public const TABLES = [
        'users', 'roles', 'role_user', 'categories', 'content_ideas', 'contents', 'content_sequences', 'scripts', 'storyboards',
        'prompt_templates', 'brand_assets', 'content_assets', 'production_tasks', 'qc_reviews', 'qc_checklist_templates',
        'qc_checklist_results', 'approvals', 'publications', 'content_analytics', 'activity_logs',
    ];

    public function handle(): int
    {
        $failed = 0;

        foreach ($this->checks() as [$level, $label, $detail]) {
            $tag = ['ok' => 'OK', 'warn' => 'PERINGATAN', 'fail' => 'GAGAL'][$level];
            $this->line("[{$tag}] {$label}".($detail ? ": {$detail}" : ''));
            $failed += $level === 'fail' ? 1 : 0;
        }

        $this->newLine();
        $failed ? $this->error("{$failed} pemeriksaan GAGAL. Perbaiki sebelum dipakai.") : $this->info('Tidak ada pemeriksaan yang gagal.');

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /** @return list<array{0: 'ok'|'warn'|'fail', 1: string, 2: string}> */
    public function checks(): array
    {
        $results = [];

        try {
            DB::select('select 1');
            $results[] = ['ok', 'Koneksi database', DB::connection()->getDatabaseName()];
        } catch (Throwable $e) {
            return [['fail', 'Koneksi database', 'tidak bisa terhubung: '.$e->getMessage()]];
        }

        $missing = array_values(array_filter(self::TABLES, fn ($t) => ! Schema::hasTable($t)));
        $results[] = $missing
            ? ['fail', 'Tabel database', 'belum ada: '.implode(', ', $missing).'. Jalankan php artisan migrate']
            : ['ok', 'Tabel database', count(self::TABLES).' tabel lengkap'];

        if ($missing) {
            return $results;
        }

        $roles = Role::whereIn('slug', array_map(fn ($r) => $r->value, RoleName::cases()))->count();
        $results[] = $roles === count(RoleName::cases())
            ? ['ok', 'Role', 'Owner, Editor, Reviewer, Publisher tersedia']
            : ['fail', 'Role', 'belum lengkap. Jalankan php artisan db:seed'];

        $owners = User::where('is_active', true)->whereHas('roles', fn ($q) => $q->where('slug', RoleName::Owner->value))->count();
        $results[] = $owners > 0
            ? ['ok', 'Akun Owner', "{$owners} akun aktif"]
            : ['fail', 'Akun Owner', 'tidak ada Owner aktif. Jalankan php artisan kdp:create-owner'];

        $items = QcChecklistTemplate::where('is_active', true)->count();
        $results[] = $items > 0
            ? ['ok', 'Checklist QC', "{$items} item aktif"]
            : ['warn', 'Checklist QC', 'tidak ada item aktif; QC tidak bisa dimulai. Jalankan php artisan db:seed'];

        $results[] = $this->storageCheck();
        array_push($results, ...$this->uploadLimitChecks());

        // Tanggal disimpan UTC; zona lain menggeser jadwal dan deadline.
        $results[] = config('app.timezone') === 'UTC'
            ? ['ok', 'Zona waktu aplikasi', 'UTC (tampilan memakai WIB)']
            : ['fail', 'Zona waktu aplikasi', 'bernilai "'.config('app.timezone').'". Set APP_TIMEZONE=UTC di .env agar jadwal dan deadline tidak bergeser'];

        $results[] = config('app.key') ? ['ok', 'APP_KEY', 'terisi'] : ['fail', 'APP_KEY', 'kosong. Jalankan php artisan key:generate'];

        if (app()->environment('production')) {
            $results[] = config('app.debug') ? ['fail', 'APP_DEBUG', 'harus false di production'] : ['ok', 'APP_DEBUG', 'false'];
            $results[] = config('session.secure') ? ['ok', 'Cookie sesi aman', 'SESSION_SECURE_COOKIE aktif'] : ['warn', 'Cookie sesi aman', 'set SESSION_SECURE_COOKIE=true bila memakai HTTPS'];
        } else {
            $results[] = ['ok', 'Lingkungan', app()->environment().' (cek APP_DEBUG=false dan SESSION_SECURE_COOKIE=true saat production)'];
        }

        return $results;
    }

    private function storageCheck(): array
    {
        $disk = (string) config('kdp.storage_disk');
        $probe = '.doctor-'.bin2hex(random_bytes(4));

        try {
            Storage::disk($disk)->put($probe, 'ok');
            $readable = Storage::disk($disk)->get($probe) === 'ok';
            Storage::disk($disk)->delete($probe);

            return $readable ? ['ok', 'Storage', "disk '{$disk}' bisa ditulis dan dibaca"] : ['fail', 'Storage', "disk '{$disk}' tidak bisa dibaca"];
        } catch (Throwable $e) {
            return ['fail', 'Storage', "disk '{$disk}' tidak bisa ditulis: ".$e->getMessage()];
        }
    }

    /** @return list<array{0: string, 1: string, 2: string}> */
    private function uploadLimitChecks(): array
    {
        $needMb = max((int) config('kdp.uploads.video_mb'), (int) config('kdp.uploads.audio_mb'));
        $out = [];

        foreach (['upload_max_filesize', 'post_max_size'] as $key) {
            $bytes = self::iniBytes((string) ini_get($key));
            $ok = $bytes === 0 || $bytes >= $needMb * 1024 * 1024; // 0 = tanpa batas
            $out[] = [$ok ? 'ok' : 'warn', "php.ini {$key}", ini_get($key).($ok ? '' : " lebih kecil dari batas upload video {$needMb} MB; upload besar akan gagal (lihat README). CLI dan web bisa memakai php.ini berbeda")];
        }

        return $out;
    }

    public static function iniBytes(string $value): int
    {
        $value = trim($value);

        if ($value === '' || ! preg_match('/^(-?\d+)\s*([kmg]?)b?$/i', $value, $m)) {
            return 0;
        }

        if ((int) $m[1] < 0) {
            return 0;
        }

        return (int) $m[1] * match (strtolower($m[2])) {
            'k' => 1024, 'm' => 1024 ** 2, 'g' => 1024 ** 3, default => 1,
        };
    }
}
