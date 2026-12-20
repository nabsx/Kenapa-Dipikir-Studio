<?php

namespace Tests\Feature;

use App\Console\Commands\DoctorCommand;
use App\Models\QcChecklistTemplate;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsStudioData;
use Tests\TestCase;

class DoctorCommandTest extends TestCase
{
    use BuildsStudioData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    private function run_doctor(): array
    {
        $code = Artisan::call('kdp:doctor');

        return [$code, Artisan::output()];
    }

    public function test_fails_without_an_active_owner_and_passes_with_one(): void
    {
        [$code, $output] = $this->run_doctor();
        $this->assertSame(1, $code);
        $this->assertStringContainsString('[GAGAL] Akun Owner', $output);

        $this->userWithRole('owner');
        [$code, $output] = $this->run_doctor();
        $this->assertSame(0, $code, $output);
        $this->assertStringContainsString('[OK] Akun Owner', $output);
        $this->assertStringContainsString('[OK] Tabel database', $output);
        $this->assertStringContainsString('[OK] Storage', $output);
    }

    public function test_inactive_owner_does_not_count(): void
    {
        $this->userWithRole('owner', ['is_active' => false]);

        [$code, $output] = $this->run_doctor();
        $this->assertSame(1, $code);
        $this->assertStringContainsString('[GAGAL] Akun Owner', $output);
    }

    public function test_missing_checklist_items_is_only_a_warning(): void
    {
        $this->userWithRole('owner');
        QcChecklistTemplate::query()->update(['is_active' => false]);

        [$code, $output] = $this->run_doctor();
        $this->assertSame(0, $code);
        $this->assertStringContainsString('[PERINGATAN] Checklist QC', $output);
    }

    public function test_ini_size_parser(): void
    {
        $this->assertSame(2 * 1024 * 1024, DoctorCommand::iniBytes('2M'));
        $this->assertSame(1024 ** 3, DoctorCommand::iniBytes('1G'));
        $this->assertSame(8 * 1024, DoctorCommand::iniBytes('8k'));
        $this->assertSame(512, DoctorCommand::iniBytes('512'));
        $this->assertSame(0, DoctorCommand::iniBytes('-1'), '-1 berarti tanpa batas');
        $this->assertSame(0, DoctorCommand::iniBytes(''));
        $this->assertSame(0, DoctorCommand::iniBytes('ngawur'));
    }
}
