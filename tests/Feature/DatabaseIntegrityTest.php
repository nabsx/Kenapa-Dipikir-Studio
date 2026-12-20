<?php

namespace Tests\Feature;

use App\Console\Commands\DoctorCommand;
use App\Enums\ContentStatus;
use App\Enums\Platform;
use App\Enums\PublicationStatus;
use App\Enums\QcResult;
use App\Livewire\ActivityLog\ActivityLogIndex;
use App\Livewire\Analytics\AnalyticsDashboard;
use App\Livewire\Approvals\ApprovalQueue;
use App\Livewire\Dashboard\Overview;
use App\Livewire\Production\ProductionBoard;
use App\Livewire\Publishing\PublishingCalendar;
use App\Livewire\Quality\QcQueue;
use App\Models\Approval;
use App\Models\Content;
use App\Models\ContentAnalytics;
use App\Models\Publication;
use App\Models\QcChecklistResult;
use App\Models\QcReview;
use App\Services\StoryboardService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\BuildsStudioData;
use Tests\TestCase;

class DatabaseIntegrityTest extends TestCase
{
    use BuildsStudioData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    /** Konten dengan satu baris di setiap tabel anak. */
    private function contentWithChildren(string $title = 'Lengkap'): Content
    {
        $owner = $this->userWithRole('owner');
        $content = $this->makeContent($title, ContentStatus::Published, $owner);
        $final = $this->makeAsset($content);
        $content->forceFill(['final_asset_id' => $final->id])->save();

        DB::table('scripts')->insert(['content_id' => $content->id, 'version' => 1, 'title' => 'S', 'script_text' => 'isi', 'created_at' => now(), 'updated_at' => now()]);
        app(StoryboardService::class)->add($content, ['scene_title' => 'Scene', 'status' => 'draft']);
        DB::table('production_tasks')->insert(['content_id' => $content->id, 'title' => 'Tugas', 'created_at' => now(), 'updated_at' => now()]);

        $review = QcReview::create(['content_id' => $content->id, 'asset_id' => $final->id, 'round' => 1, 'result' => QcResult::Passed, 'reviewer_id' => $owner->id]);
        QcChecklistResult::create(['qc_review_id' => $review->id, 'type' => 'technical', 'checklist_item' => 'Item', 'is_passed' => true]);
        Approval::create(['content_id' => $content->id, 'qc_review_id' => $review->id, 'asset_id' => $final->id, 'approved_by' => $owner->id, 'approval_status' => 'approved', 'approved_at' => now()]);
        Publication::create(['content_id' => $content->id, 'platform' => Platform::YoutubeShorts, 'publication_status' => PublicationStatus::Published,
            'published_at' => now()->subHour(), 'platform_video_url' => 'https://youtube.com/shorts/x', 'created_by' => $owner->id]);
        ContentAnalytics::create(['content_id' => $content->id, 'platform' => Platform::YoutubeShorts, 'views' => 10, 'recorded_at' => now()->toDateString(), 'recorded_by' => $owner->id]);

        return $content->fresh();
    }

    public function test_all_required_tables_exist(): void
    {
        foreach (DoctorCommand::TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel {$table} tidak ada");
        }
    }

    public function test_unique_constraints_hold(): void
    {
        $content = $this->makeContent();
        $owner = $this->userWithRole('owner');

        // Salinan persis (kode dan slug sama) harus ditolak oleh unique constraint.
        $this->assertThrows(fn () => $content->replicate()->save(), QueryException::class);

        DB::table('scripts')->insert(['content_id' => $content->id, 'version' => 1, 'title' => 'S', 'script_text' => 'x', 'created_at' => now(), 'updated_at' => now()]);
        $this->assertThrows(fn () => DB::table('scripts')->insert(['content_id' => $content->id, 'version' => 1, 'title' => 'S2', 'script_text' => 'y', 'created_at' => now(), 'updated_at' => now()]), QueryException::class);

        QcReview::create(['content_id' => $content->id, 'round' => 1, 'result' => QcResult::Pending, 'reviewer_id' => $owner->id]);
        $this->assertThrows(fn () => QcReview::create(['content_id' => $content->id, 'round' => 1, 'result' => QcResult::Pending]), QueryException::class);

        $this->assertThrows(fn () => \App\Models\User::factory()->create(['email' => $owner->email]), QueryException::class);
    }

    public function test_foreign_keys_reject_orphans(): void
    {
        $this->assertThrows(fn () => DB::table('publications')->insert(['content_id' => 999999, 'platform' => 'tiktok', 'publication_status' => 'draft', 'created_at' => now(), 'updated_at' => now()]), QueryException::class);
        $this->assertThrows(fn () => DB::table('content_analytics')->insert(['content_id' => 999999, 'platform' => 'tiktok', 'recorded_at' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now()]), QueryException::class);
        $this->assertThrows(fn () => DB::table('qc_reviews')->insert(['content_id' => 999999, 'round' => 1, 'result' => 'pending', 'created_at' => now(), 'updated_at' => now()]), QueryException::class);
    }

    public function test_hard_deleting_content_removes_children_and_keeps_audit_trail(): void
    {
        $content = $this->contentWithChildren();
        $id = $content->id;
        $this->assertGreaterThan(0, DB::table('activity_logs')->where('content_id', $id)->count());

        $content->forceDelete();

        foreach (['scripts', 'storyboards', 'content_assets', 'production_tasks', 'qc_reviews', 'approvals', 'publications', 'content_analytics'] as $table) {
            $this->assertSame(0, DB::table($table)->where('content_id', $id)->count(), "{$table} masih menyisakan baris");
        }

        $this->assertSame(0, DB::table('qc_checklist_results')->count(), 'hasil checklist ikut terhapus dengan review');
        $this->assertSame(0, DB::table('activity_logs')->where('content_id', $id)->count());
        $this->assertGreaterThan(0, DB::table('activity_logs')->whereNull('content_id')->where('action', 'content.created')->count(), 'log tetap ada, content_id menjadi NULL');
    }

    public function test_deleting_a_user_keeps_their_records(): void
    {
        $content = $this->contentWithChildren();
        $author = $this->userWithRole('publisher');
        $analytics = ContentAnalytics::firstOrFail();
        $analytics->update(['recorded_by' => $author->id]);

        $author->delete();

        $this->assertNull($analytics->fresh()->recorded_by);
        $this->assertNotNull(Content::find($content->id));
    }

    public function test_soft_deleted_content_does_not_break_any_page(): void
    {
        $content = $this->contentWithChildren('Akan Dihapus');
        $content->delete();
        $this->assertSoftDeleted('contents', ['id' => $content->id]);

        $owner = $this->userWithRole('owner');

        foreach ([Overview::class, QcQueue::class, ApprovalQueue::class, PublishingCalendar::class, AnalyticsDashboard::class, ActivityLogIndex::class, ProductionBoard::class] as $component) {
            Livewire::actingAs($owner)->test($component)->assertOk();
        }

        Livewire::actingAs($owner)->test(PublishingCalendar::class)->set('mode', 'list')->assertOk()->assertDontSee('Akan Dihapus');
        Livewire::actingAs($owner)->test(AnalyticsDashboard::class)->assertSee('Belum ada data analytics')->assertDontSee('Akan Dihapus');
    }

    public function test_content_codes_are_unique_and_sequential(): void
    {
        $owner = $this->userWithRole('owner');
        $codes = [];

        foreach (range(1, 6) as $i) {
            $codes[] = $this->makeContent("Konten {$i}", as: $owner)->content_code;
        }

        $this->assertCount(6, array_unique($codes));
        $numbers = array_map(fn ($c) => (int) substr($c, -4), $codes);
        $this->assertSame(range($numbers[0], $numbers[0] + 5), $numbers);
    }

    public function test_failed_multi_table_operation_rolls_back(): void
    {
        $content = $this->makeContent('Atomic', ContentStatus::Approved);
        $before = DB::table('activity_logs')->count();

        try {
            DB::transaction(function () use ($content) {
                $content->forceFill(['status' => ContentStatus::Published])->save();
                Publication::create(['content_id' => 999999, 'platform' => Platform::Tiktok]); // melanggar FK
            });
            $this->fail('Seharusnya melempar exception.');
        } catch (QueryException) {
            $this->assertSame(ContentStatus::Approved, $content->fresh()->status);
            $this->assertSame($before, DB::table('activity_logs')->count());
        }
    }

    public function test_timestamps_are_stored_in_utc(): void
    {
        $this->assertSame('UTC', config('app.timezone'));

        $content = $this->makeContent();
        $content->forceFill(['deadline_at' => \Illuminate\Support\Carbon::parse('2026-12-25 10:00', 'Asia/Jakarta')->utc()])->save();

        $this->assertSame('2026-12-25 03:00:00', DB::table('contents')->where('id', $content->id)->value('deadline_at'));
        $this->assertSame('10:00', $content->fresh()->deadline_at->timezone('Asia/Jakarta')->format('H:i'));
    }
}
