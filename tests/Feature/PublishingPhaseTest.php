<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Enums\Platform;
use App\Enums\Priority;
use App\Enums\PublicationStatus;
use App\Livewire\ActivityLog\ActivityLogIndex;
use App\Livewire\Analytics\AnalyticsDashboard;
use App\Livewire\Dashboard\Overview;
use App\Livewire\Publishing\PublishingCalendar;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Content;
use App\Models\ContentAnalytics;
use App\Models\Publication;
use App\Models\User;
use App\Services\AnalyticsService;
use App\Services\ContentService;
use App\Services\PublicationService;
use Database\Seeders\DatabaseSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class PublishingPhaseTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    private User $publisher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
        $this->owner = $this->userWithRole('owner');
        $this->editor = $this->userWithRole('editor');
        $this->publisher = $this->userWithRole('publisher');
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->syncRoles([$role]);

        return $user;
    }

    private function approved(string $title = 'Tes', ?Category $category = null): Content
    {
        $this->actingAs($this->owner);
        $content = app(ContentService::class)->create([
            'category_id' => ($category ?? Category::firstOrFail())->id, 'title' => $title,
            'target_platform' => Platform::Both, 'priority' => Priority::Medium,
        ]);
        $content->forceFill(['status' => ContentStatus::Approved])->save();

        return $content->fresh();
    }

    private function data(array $override = []): array
    {
        return $override + [
            'platform' => 'youtube_shorts', 'status' => PublicationStatus::Draft, 'scheduled_at' => null, 'published_at' => null,
            'platform_video_url' => null, 'caption' => null, 'hashtags' => null,
        ];
    }

    private function publishedData(string $platform = 'youtube_shorts'): array
    {
        return $this->data([
            'platform' => $platform, 'status' => PublicationStatus::Published, 'published_at' => now()->subHour(),
            'platform_video_url' => 'https://youtube.com/shorts/abc',
        ]);
    }

    private function rejected(callable $action, string $why): void
    {
        try {
            $action();
            $this->fail("Seharusnya ditolak: {$why}");
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_only_owner_or_publisher_can_create_and_only_for_approved_content(): void
    {
        $content = $this->approved();
        $service = app(PublicationService::class);

        $this->rejected(fn () => $service->create($content, $this->data(), $this->editor), 'editor');

        $planning = $this->approved('Belum');
        $planning->forceFill(['status' => ContentStatus::Planning])->save();
        $this->rejected(fn () => $service->create($planning->fresh(), $this->data(), $this->publisher), 'belum Approved');

        $p = $service->create($content, $this->data(), $this->publisher);
        $this->assertSame(PublicationStatus::Draft, $p->publication_status);
        $this->assertSame(ContentStatus::Approved, $content->fresh()->status, 'draft tidak mengubah status konten');
    }

    public function test_status_specific_validation(): void
    {
        $content = $this->approved();
        $service = app(PublicationService::class);

        $this->rejected(fn () => $service->create($content, $this->data(['status' => PublicationStatus::Scheduled]), $this->publisher), 'Scheduled tanpa jadwal');
        $this->rejected(fn () => $service->create($content, array_merge($this->publishedData(), ['platform_video_url' => null]), $this->publisher), 'Published tanpa URL');
        $this->rejected(fn () => $service->create($content, array_merge($this->publishedData(), ['platform_video_url' => 'javascript:alert(1)']), $this->publisher), 'URL berbahaya');
        $this->rejected(fn () => $service->create($content, array_merge($this->publishedData(), ['platform_video_url' => 'ftp://x.test/a']), $this->publisher), 'skema bukan http');
        $this->rejected(fn () => $service->create($content, array_merge($this->publishedData(), ['published_at' => now()->addDay()]), $this->publisher), 'waktu terbit masa depan');
        $this->rejected(fn () => $service->create($content, $this->data(['status' => PublicationStatus::Failed]), $this->publisher), 'status awal Failed');
        $this->rejected(fn () => $service->create($content, $this->data(['platform' => 'both']), $this->publisher), 'platform both');

        $this->assertSame(0, Publication::count());
    }

    public function test_one_active_publication_per_platform_but_multiple_platforms_allowed(): void
    {
        $content = $this->approved();
        $service = app(PublicationService::class);
        $first = $service->create($content, $this->data(), $this->publisher);

        $this->rejected(fn () => $service->create($content, $this->data(), $this->publisher), 'duplikat platform');
        $service->create($content, $this->data(['platform' => 'tiktok']), $this->publisher);

        $service->update($first, $this->data(['status' => PublicationStatus::Cancelled]), $this->publisher);
        $service->create($content, $this->data(), $this->publisher);
        $this->assertSame(3, Publication::count());
    }

    public function test_published_marks_content_published_and_is_final(): void
    {
        $content = $this->approved();
        $service = app(PublicationService::class);
        $p = $service->create($content, $this->data(['scheduled_at' => now()->addDay(), 'status' => PublicationStatus::Scheduled]), $this->publisher);
        $this->assertSame(ContentStatus::Approved, $content->fresh()->status);

        $service->update($p, $this->publishedData(), $this->publisher);
        $this->assertSame(ContentStatus::Published, $content->fresh()->status);

        // Platform kedua tetap bisa dijadwalkan setelah konten Published.
        $service->create($content->fresh(), $this->data(['platform' => 'tiktok']), $this->publisher);

        $this->rejected(fn () => $service->update($p->fresh(), array_merge($this->publishedData(), ['status' => PublicationStatus::Cancelled]), $this->publisher), 'Published bersifat final');

        $service->update($p->fresh(), array_merge($this->publishedData(), ['platform_video_url' => 'https://youtube.com/shorts/baru', 'published_at' => now()->subYear()]), $this->publisher);
        $fresh = $p->fresh();
        $this->assertSame('https://youtube.com/shorts/baru', $fresh->platform_video_url);
        $this->assertTrue($fresh->published_at->greaterThan(now()->subDay()), 'waktu terbit tidak ikut berubah');
    }

    public function test_invalid_status_transitions_are_rejected(): void
    {
        $content = $this->approved();
        $service = app(PublicationService::class);
        $p = $service->create($content, $this->data(), $this->publisher);
        $service->update($p, $this->data(['status' => PublicationStatus::Cancelled]), $this->publisher);

        $this->rejected(fn () => $service->update($p->fresh(), $this->data(['status' => PublicationStatus::Scheduled, 'scheduled_at' => now()->addDay()]), $this->publisher), 'Cancelled ke Scheduled');
        $this->rejected(fn () => $service->update($p->fresh(), $this->data(['status' => PublicationStatus::Failed]), $this->publisher), 'Cancelled ke Failed');
    }

    public function test_reschedule_and_status_changes_are_logged_with_old_and_new_values(): void
    {
        $content = $this->approved();
        $service = app(PublicationService::class);
        $this->actingAs($this->publisher);
        $p = $service->create($content, $this->data(['status' => PublicationStatus::Scheduled, 'scheduled_at' => Carbon::parse('2026-12-20 02:00:00', 'UTC')]), $this->publisher);

        $service->update($p, $this->data(['status' => PublicationStatus::Scheduled, 'scheduled_at' => Carbon::parse('2026-12-21 03:00:00', 'UTC')]), $this->publisher);

        $log = ActivityLog::where('action', 'publication.rescheduled')->firstOrFail();
        $this->assertSame($content->id, $log->content_id);
        $this->assertNotSame($log->old_value['scheduled_at'], $log->new_value['scheduled_at']);

        $service->update($p->fresh(), $this->data(['status' => PublicationStatus::Failed, 'scheduled_at' => Carbon::parse('2026-12-21 03:00:00', 'UTC')]), $this->publisher);
        $status = ActivityLog::where('action', 'publication.status_changed')->latest('id')->firstOrFail();
        $this->assertSame('scheduled', $status->old_value['publication_status']);
        $this->assertSame('failed', $status->new_value['publication_status']);
    }

    public function test_analytics_rules(): void
    {
        $content = $this->approved();
        $service = app(AnalyticsService::class);
        $row = ['content_id' => $content->id, 'platform' => 'youtube_shorts', 'views' => 100, 'likes' => 10, 'comments' => 2, 'shares' => 3, 'subscribers_gained' => 1, 'recorded_at' => now('Asia/Jakarta')->format('Y-m-d')];

        $this->rejected(fn () => $service->record($row, $this->publisher), 'konten belum Published');

        app(PublicationService::class)->create($content, $this->publishedData(), $this->publisher);

        $this->rejected(fn () => $service->record($row, $this->editor), 'editor');
        $this->rejected(fn () => $service->record(['platform' => 'tiktok'] + $row, $this->publisher), 'belum terbit di TikTok');
        $this->rejected(fn () => $service->record(['views' => -1] + $row, $this->publisher), 'angka negatif');
        $this->rejected(fn () => $service->record(['likes' => 1.5] + $row, $this->publisher), 'bukan bilangan bulat');
        $this->rejected(fn () => $service->record(['views' => 'abc'] + $row, $this->publisher), 'bukan angka');
        $this->rejected(fn () => $service->record(['recorded_at' => now('Asia/Jakarta')->addDays(2)->format('Y-m-d')] + $row, $this->publisher), 'tanggal masa depan');
        $this->rejected(fn () => $service->record(['recorded_at' => 'bukan-tanggal'] + $row, $this->publisher), 'tanggal rusak');
        $this->assertSame(0, ContentAnalytics::count());

        $this->actingAs($this->publisher);
        $saved = $service->record($row, $this->publisher);
        $this->assertSame(100, $saved->views);
        $this->assertDatabaseHas('activity_logs', ['action' => 'analytics.recorded', 'content_id' => $content->id]);

        $service->update($saved, ['views' => 150] + $row, $this->publisher);
        $this->assertDatabaseHas('activity_logs', ['action' => 'analytics.updated', 'content_id' => $content->id]);
        $service->delete($saved->fresh(), $this->publisher);
        $this->assertSame(0, ContentAnalytics::count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'analytics.deleted']);
    }

    public function test_summary_uses_latest_snapshot_not_the_sum_of_history(): void
    {
        $a = $this->approved('A');
        $this->actingAs($this->publisher);
        $pub = app(PublicationService::class);
        $pub->create($a, $this->publishedData(), $this->publisher);
        $pub->create($a->fresh(), $this->publishedData('tiktok') + ['platform_video_url' => 'https://tiktok.com/@x/video/1'], $this->publisher);
        $svc = app(AnalyticsService::class);
        $base = ['content_id' => $a->id, 'likes' => 0, 'comments' => 0, 'shares' => 0, 'subscribers_gained' => 0];
        $yesterday = now('Asia/Jakarta')->subDay()->format('Y-m-d');
        $today = now('Asia/Jakarta')->format('Y-m-d');

        $svc->record(array_merge($base, ['platform' => 'youtube_shorts', 'views' => 100, 'recorded_at' => $yesterday]), $this->publisher);
        $svc->record(array_merge($base, ['platform' => 'youtube_shorts', 'views' => 250, 'recorded_at' => $today, 'likes' => 20, 'comments' => 5, 'shares' => 5]), $this->publisher);
        $svc->record(array_merge($base, ['platform' => 'tiktok', 'views' => 40, 'recorded_at' => $today]), $this->publisher);

        $summary = $svc->summary();
        $this->assertSame(1, $summary['videos']);
        $this->assertSame(290, $summary['views'], 'YouTube 250 (terbaru) + TikTok 40, bukan 390');
        $this->assertSame(30, $summary['engagement']);
        $this->assertNull($summary['worst'], 'satu video: tidak ada pembanding');

        $this->assertSame(250, $svc->summary(Platform::YoutubeShorts)['views']);
    }

    public function test_best_worst_and_category_breakdown(): void
    {
        $cats = Category::orderBy('id')->take(2)->get();
        $this->actingAs($this->publisher);
        $svc = app(AnalyticsService::class);

        foreach ([['Hit', $cats[0], 900], ['Sepi', $cats[1], 10], ['Sedang', $cats[0], 100]] as [$title, $cat, $views]) {
            $c = $this->approved($title, $cat);
            app(PublicationService::class)->create($c, $this->publishedData(), $this->publisher);
            $svc->record(['content_id' => $c->id, 'platform' => 'youtube_shorts', 'views' => $views, 'likes' => 1, 'comments' => 1, 'shares' => 1,
                'subscribers_gained' => 0, 'recorded_at' => now('Asia/Jakarta')->format('Y-m-d')], $this->publisher);
        }

        $summary = $svc->summary();
        $this->assertSame('Hit', $summary['best']['content']->title);
        $this->assertSame('Sepi', $summary['worst']['content']->title);
        $this->assertSame(1010, $summary['views']);
        $this->assertSame(1000, $summary['byCategory']->firstWhere('name', $cats[0]->name)['views']);
    }

    public function test_calendar_page_and_form_flow(): void
    {
        $content = $this->approved('Video Kalender');
        $day = now('Asia/Jakarta')->addDay()->format('Y-m-d');

        Livewire::actingAs($this->editor)->test(PublishingCalendar::class)->assertOk()->call('openCreate')->assertForbidden();

        $component = Livewire::actingAs($this->publisher)->test(PublishingCalendar::class)
            ->assertSee(now('Asia/Jakarta')->locale('id')->translatedFormat('F Y'))
            ->call('openCreate', $day)
            ->assertSet('form.scheduled_at', $day.'T09:00')
            ->set('form.content_id', (string) $content->id)
            ->set('form.platform', 'tiktok')
            ->set('form.status', 'scheduled')
            ->call('savePublication')
            ->assertHasNoErrors();

        $p = Publication::firstOrFail();
        $this->assertSame('tiktok', $p->platform->value);
        $this->assertSame(PublicationStatus::Scheduled, $p->publication_status);
        $this->assertSame('09:00', $p->scheduled_at->timezone('Asia/Jakarta')->format('H:i'), 'jam WIB disimpan sebagai UTC lalu tampil kembali');

        // Dibuka di bulan yang berisi entri: tampil di kalender.
        $component->set('month', now('Asia/Jakarta')->addDay()->format('Y-m'))->assertSee($content->content_code);
        $component->set('mode', 'list')->assertSee($content->content_code);

        // Aturan bisnis tampil sebagai error, bukan exception.
        $component->call('openCreate')->set('form.content_id', (string) $content->id)->set('form.platform', 'tiktok')->set('form.status', 'draft')
            ->call('savePublication')->assertHasErrors('publication');
    }

    public function test_calendar_survives_bad_month_and_cross_month_navigation(): void
    {
        Livewire::actingAs($this->publisher)->test(PublishingCalendar::class, [])
            ->set('month', 'ngawur')->assertOk()
            ->set('month', '2026-12')->call('shiftMonth', 1)->assertSet('month', '2027-01')
            ->call('shiftMonth', -1)->call('shiftMonth', -1)->assertSet('month', '2026-11');
    }

    public function test_analytics_component_flow_and_empty_state(): void
    {
        $content = $this->approved('Video Data');
        app(PublicationService::class)->create($content, $this->publishedData(), $this->publisher);

        Livewire::actingAs($this->editor)->test(AnalyticsDashboard::class)->assertSee('Belum ada data analytics')->call('openCreate')->assertForbidden();

        Livewire::actingAs($this->publisher)->test(AnalyticsDashboard::class)
            ->call('openCreate')
            ->set('form.content_id', (string) $content->id)
            ->set('form.views', '-5')->call('saveEntry')->assertHasErrors('form.views')
            ->set('form.views', '321')->set('form.platform', 'tiktok')->call('saveEntry')->assertHasErrors('analytics')
            ->set('form.platform', 'youtube_shorts')->call('saveEntry')->assertHasNoErrors()
            ->assertSee('321')->assertDontSee('Belum ada data analytics');

        $this->assertSame(1, ContentAnalytics::count());
    }

    public function test_activity_log_is_owner_only_and_filterable(): void
    {
        $content = $this->approved('Log Konten');
        $this->actingAs($this->publisher);
        app(PublicationService::class)->create($content, $this->data(), $this->publisher);

        $this->actingAs($this->publisher)->get(route('activity-log.index'))->assertForbidden();
        $this->actingAs($this->editor)->get(route('activity-log.index'))->assertForbidden();
        $this->actingAs($this->owner)->get(route('activity-log.index'))->assertOk();

        Livewire::actingAs($this->owner)->test(ActivityLogIndex::class)
            ->assertSee('publication.created')
            ->set('group', 'publication')->assertSee('publication.created')
            ->set('group', 'content')->assertDontSee('publication.created')->assertSee('content.created')
            ->set('group', 'drop table')->assertOk()
            ->set('group', '')->set('search', $content->content_code)->assertSee('publication.created')
            ->set('search', 'tidak-ada-yang-cocok')->assertSee('Tidak ada aktivitas yang cocok')
            ->set('search', '')->set('userId', (string) $this->publisher->id)->assertSee('publication.created')
            ->set('userId', (string) $this->editor->id)->assertDontSee('publication.created')
            ->set('userId', '')->set('from', '2999-01-01')->assertSee('Tidak ada aktivitas yang cocok')
            ->set('from', 'bukan tanggal')->assertOk();
    }

    public function test_dashboard_shows_upcoming_and_performance_without_fake_data(): void
    {
        Livewire::actingAs($this->owner)->test(Overview::class)
            ->assertSee('Belum ada jadwal publikasi')->assertSee('Belum ada data analytics');

        $content = $this->approved('Segera Tayang');
        app(PublicationService::class)->create($content, $this->data(['status' => PublicationStatus::Scheduled, 'scheduled_at' => now()->addDays(2)]), $this->publisher);

        Livewire::actingAs($this->owner)->test(Overview::class)
            ->assertSee('Segera Tayang')->assertSee('Jadwal publikasi')->assertDontSee('Belum ada jadwal publikasi');
    }

    public function test_pages_render_for_each_role(): void
    {
        $content = $this->approved();
        $this->actingAs($this->owner)->get(route('contents.show', ['content' => $content, 'tab' => 'publishing']))->assertOk()->assertSee('Belum ada publikasi');

        foreach ([$this->owner, $this->editor, $this->publisher] as $user) {
            $this->actingAs($user)->get(route('publishing.index'))->assertOk();
            $this->actingAs($user)->get(route('analytics.index'))->assertOk();
        }

        auth()->logout();
        $this->get(route('publishing.index'))->assertRedirect('/login');
    }

    public function test_manual_move_to_published_is_blocked(): void
    {
        $content = $this->approved();
        $this->expectException(DomainException::class);
        app(\App\Services\ContentWorkflowService::class)->move($content, ContentStatus::Published, $this->owner);
    }
}
