<?php

namespace App\Services;

use App\Enums\ContentStatus;
use App\Enums\Platform;
use App\Enums\PublicationStatus;
use App\Enums\RoleName;
use App\Models\Content;
use App\Models\ContentAnalytics;
use App\Models\Publication;
use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Data analytics hanya berasal dari input manual. Tidak ada data contoh.
 * Setiap baris adalah snapshot kumulatif; ringkasan memakai snapshot TERBARU per konten dan platform.
 */
class AnalyticsService
{
    public const METRICS = ['views', 'likes', 'comments', 'shares', 'subscribers_gained'];

    public function __construct(private ActivityLogger $logger) {}

    /** @param array{content_id: int, platform: string, views: int, likes: int, comments: int, shares: int, subscribers_gained: int, recorded_at: string} $data */
    public function record(array $data, User $user): ContentAnalytics
    {
        $this->assertCanManage($user);
        $this->assertValues($data);

        return DB::transaction(function () use ($data, $user) {
            $content = Content::whereKey($data['content_id'])->lockForUpdate()->first();

            if (! $content || $content->status !== ContentStatus::Published) {
                throw new DomainException('Analytics hanya bisa dicatat untuk konten yang sudah Published.');
            }

            $platform = Platform::tryFrom($data['platform']);

            if (! $platform || ! in_array($platform, Publication::PLATFORMS, true)
                || ! Publication::where('content_id', $content->id)->where('platform', $platform->value)
                    ->where('publication_status', PublicationStatus::Published->value)->exists()) {
                throw new DomainException('Konten ini belum Published di platform tersebut.');
            }

            $row = ContentAnalytics::create($this->only($data) + [
                'content_id' => $content->id, 'platform' => $platform, 'recorded_by' => $user->id,
            ]);
            $this->logger->log('analytics.recorded', "{$content->content_code}: analytics {$platform->label()} dicatat", $row, $content, null, $this->only($data));

            return $row;
        });
    }

    public function update(ContentAnalytics $row, array $data, User $user): ContentAnalytics
    {
        $this->assertCanManage($user);
        $this->assertValues($data);

        return DB::transaction(function () use ($row, $data) {
            $locked = ContentAnalytics::whereKey($row->id)->lockForUpdate()->firstOrFail();
            $old = $this->only($locked->only([...self::METRICS, 'recorded_at']));
            $old['recorded_at'] = $locked->recorded_at->toDateString();
            $locked->fill($this->only($data));

            if ($locked->isDirty()) {
                $locked->save();
                $content = Content::withTrashed()->find($locked->content_id);
                $this->logger->log('analytics.updated', "{$content?->content_code}: analytics {$locked->platform->label()} diperbarui", $locked, $content, $old, $this->only($data));
            }

            return $locked;
        });
    }

    public function delete(ContentAnalytics $row, User $user): void
    {
        $this->assertCanManage($user);

        DB::transaction(function () use ($row) {
            $locked = ContentAnalytics::whereKey($row->id)->lockForUpdate()->firstOrFail();
            $content = Content::withTrashed()->find($locked->content_id);
            $this->logger->log('analytics.deleted', "{$content?->content_code}: catatan analytics {$locked->platform->label()} dihapus", $locked, $content,
                $locked->only([...self::METRICS]) + ['recorded_at' => $locked->recorded_at->toDateString()]);
            $locked->delete();
        });
    }

    /**
     * @return array{videos: int, views: int, likes: int, comments: int, shares: int, engagement: int, subscribers: int,
     *               perVideo: Collection, byCategory: Collection, best: ?array, worst: ?array}
     */
    public function summary(?Platform $platform = null): array
    {
        $rows = ContentAnalytics::latestSnapshots()->whereHas('content')
            ->when($platform, fn ($q) => $q->where('platform', $platform->value))
            ->with('content.category')->get();

        $perVideo = $rows->groupBy('content_id')->map(function (Collection $group) {
            $content = $group->first()->content;
            $likes = $group->sum('likes');
            $comments = $group->sum('comments');
            $shares = $group->sum('shares');

            return [
                'content' => $content,
                'views' => (int) $group->sum('views'),
                'likes' => (int) $likes,
                'comments' => (int) $comments,
                'shares' => (int) $shares,
                'engagement' => (int) ($likes + $comments + $shares),
                'subscribers' => (int) $group->sum('subscribers_gained'),
                'platforms' => $group->map(fn ($r) => $r->platform->label())->unique()->values()->all(),
                'recorded_at' => $group->max('recorded_at'),
            ];
        })->sortByDesc('views')->values();

        $byCategory = $perVideo->groupBy(fn ($v) => $v['content']->category?->name ?? 'Tanpa kategori')->map(fn ($g, $name) => [
            'name' => $name,
            'videos' => $g->count(),
            'views' => $g->sum('views'),
            'engagement' => $g->sum('engagement'),
        ])->sortByDesc('views')->values();

        return [
            'videos' => $perVideo->count(),
            'views' => (int) $perVideo->sum('views'),
            'likes' => (int) $perVideo->sum('likes'),
            'comments' => (int) $perVideo->sum('comments'),
            'shares' => (int) $perVideo->sum('shares'),
            'engagement' => (int) $perVideo->sum('engagement'),
            'subscribers' => (int) $perVideo->sum('subscribers'),
            'perVideo' => $perVideo,
            'byCategory' => $byCategory,
            'best' => $perVideo->first(),
            // Terendah hanya bermakna bila ada pembanding.
            'worst' => $perVideo->count() >= 2 ? $perVideo->last() : null,
        ];
    }

    private function only(array $data): array
    {
        return [
            'views' => (int) $data['views'], 'likes' => (int) $data['likes'], 'comments' => (int) $data['comments'],
            'shares' => (int) $data['shares'], 'subscribers_gained' => (int) $data['subscribers_gained'],
            'recorded_at' => $data['recorded_at'],
        ];
    }

    private function assertValues(array $data): void
    {
        foreach (self::METRICS as $metric) {
            $value = $data[$metric] ?? null;

            if (! is_numeric($value) || (int) $value != $value || $value < 0 || $value > 4000000000) {
                throw new DomainException('Angka analytics harus bilangan bulat 0 sampai 4.000.000.000.');
            }
        }

        try {
            $date = Carbon::createFromFormat('!Y-m-d', (string) ($data['recorded_at'] ?? ''), 'Asia/Jakarta');
        } catch (\Throwable) {
            throw new DomainException('Tanggal pencatatan tidak valid.');
        }

        if ($date->greaterThan(now('Asia/Jakarta')->endOfDay())) {
            throw new DomainException('Tanggal pencatatan tidak boleh di masa depan.');
        }
    }

    private function assertCanManage(User $user): void
    {
        if (! $user->hasRole(RoleName::Owner, RoleName::Publisher)) {
            throw new DomainException('Hanya Owner atau Publisher yang boleh mencatat analytics.');
        }
    }
}
