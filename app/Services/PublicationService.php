<?php

namespace App\Services;

use App\Enums\ContentStatus;
use App\Enums\Platform;
use App\Enums\PublicationStatus;
use App\Enums\RoleName;
use App\Models\Content;
use App\Models\Publication;
use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Publikasi V1 dilakukan MANUAL oleh Publisher; sistem hanya mencatat jadwal, status, dan URL hasil.
 * Tidak ada upload otomatis ke platform.
 */
class PublicationService
{
    /** Perpindahan status yang diizinkan. Published bersifat final. */
    public const TRANSITIONS = [
        'draft' => ['scheduled', 'published', 'cancelled'],
        'scheduled' => ['draft', 'published', 'failed', 'cancelled'],
        'failed' => ['draft', 'scheduled', 'published', 'cancelled'],
        'cancelled' => ['draft'],
        'published' => [],
    ];

    public function __construct(private ActivityLogger $logger, private ContentWorkflowService $workflow) {}

    /**
     * @param  array{platform: string, status: PublicationStatus, scheduled_at: ?Carbon, published_at: ?Carbon, platform_video_url: ?string, caption: ?string, hashtags: ?string}  $data
     */
    public function create(Content $content, array $data, User $user): Publication
    {
        $this->assertCanManage($user);
        $platform = $this->platform($data['platform']);
        $status = $data['status'];

        if (! in_array($status, [PublicationStatus::Draft, PublicationStatus::Scheduled, PublicationStatus::Published], true)) {
            throw new DomainException('Publikasi baru hanya bisa berstatus Draft, Scheduled, atau Published.');
        }

        $this->assertFields($status, $data);

        return DB::transaction(function () use ($content, $data, $user, $platform, $status) {
            $locked = Content::whereKey($content->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [ContentStatus::Approved, ContentStatus::Published], true)) {
                throw new DomainException('Hanya konten yang sudah Approved yang bisa dijadwalkan.');
            }

            $this->assertSlotFree($locked, $platform, $status, null);

            $publication = Publication::create([
                'content_id' => $locked->id,
                'platform' => $platform,
                'publication_status' => $status,
                'scheduled_at' => $data['scheduled_at'] ?? null,
                'published_at' => $status === PublicationStatus::Published ? $data['published_at'] : null,
                'platform_video_url' => $this->blank($data['platform_video_url'] ?? null),
                'caption' => $this->blank($data['caption'] ?? null),
                'hashtags' => $this->blank($data['hashtags'] ?? null),
                'created_by' => $user->id,
            ]);

            $this->logger->log('publication.created', "{$locked->content_code}: publikasi {$platform->label()} dibuat ({$status->label()})",
                $publication, $locked, null, $this->snapshot($publication));
            $this->syncContent($locked, $publication);

            return $publication;
        });
    }

    /** Konten dan platform tidak bisa diubah; buat publikasi baru bila perlu. */
    public function update(Publication $publication, array $data, User $user): Publication
    {
        $this->assertCanManage($user);

        return DB::transaction(function () use ($publication, $data, $user) {
            $locked = Content::whereKey($publication->content_id)->lockForUpdate()->firstOrFail();
            $current = Publication::whereKey($publication->id)->lockForUpdate()->firstOrFail();
            $old = $this->snapshot($current);
            $from = $current->publication_status;
            $to = $data['status'];

            if ($from === PublicationStatus::Published) {
                // Yang sudah terbit tidak bisa dijadwal ulang atau diubah statusnya; hanya URL, caption, hashtags.
                if ($to !== $from) {
                    throw new DomainException('Publikasi yang sudah Published tidak bisa diubah statusnya.');
                }

                $this->assertFields($from, $data + ['scheduled_at' => $current->scheduled_at, 'published_at' => $current->published_at]);
                $current->fill([
                    'platform_video_url' => $this->blank($data['platform_video_url'] ?? null),
                    'caption' => $this->blank($data['caption'] ?? null),
                    'hashtags' => $this->blank($data['hashtags'] ?? null),
                ]);
            } else {
                if ($to !== $from && ! in_array($to->value, self::TRANSITIONS[$from->value], true)) {
                    throw new DomainException("Status tidak bisa diubah dari {$from->label()} ke {$to->label()}.");
                }

                $this->assertFields($to, $data);
                $this->assertSlotFree($locked, $current->platform, $to, $current->id);

                $current->fill([
                    'publication_status' => $to,
                    'scheduled_at' => $data['scheduled_at'] ?? null,
                    'published_at' => $to === PublicationStatus::Published ? $data['published_at'] : null,
                    'platform_video_url' => $this->blank($data['platform_video_url'] ?? null),
                    'caption' => $this->blank($data['caption'] ?? null),
                    'hashtags' => $this->blank($data['hashtags'] ?? null),
                ]);
            }

            if (! $current->isDirty()) {
                return $current;
            }

            $statusChanged = $current->isDirty('publication_status');
            $rescheduled = $current->isDirty('scheduled_at');
            $current->save();
            $new = $this->snapshot($current);
            $label = "{$locked->content_code}: publikasi {$current->platform->label()}";

            if ($statusChanged) {
                $this->logger->log('publication.status_changed', "{$label} {$from->label()} ke {$to->label()}", $current, $locked,
                    ['publication_status' => $old['publication_status']], ['publication_status' => $new['publication_status']]);
            }

            if ($rescheduled) {
                $this->logger->log('publication.rescheduled', "{$label} dijadwal ulang", $current, $locked,
                    ['scheduled_at' => $old['scheduled_at']], ['scheduled_at' => $new['scheduled_at']]);
            }

            if (! $statusChanged && ! $rescheduled) {
                $this->logger->log('publication.updated', "{$label} diperbarui", $current, $locked, $old, $new);
            }

            $this->syncContent($locked, $current);

            return $current;
        });
    }

    private function syncContent(Content $locked, Publication $publication): void
    {
        if ($publication->publication_status === PublicationStatus::Published && $locked->status === ContentStatus::Approved) {
            $this->workflow->moveBySystem($locked, ContentStatus::Published);
        }
    }

    private function assertSlotFree(Content $content, Platform $platform, PublicationStatus $status, ?int $ignoreId): void
    {
        if (! $status->isActive()) {
            return;
        }

        $taken = Publication::where('content_id', $content->id)->where('platform', $platform->value)
            ->whereIn('publication_status', [PublicationStatus::Draft->value, PublicationStatus::Scheduled->value, PublicationStatus::Published->value])
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists();

        if ($taken) {
            throw new DomainException("Konten ini sudah punya publikasi aktif untuk {$platform->label()}. Ubah yang ada atau batalkan dulu.");
        }
    }

    private function assertFields(PublicationStatus $status, array $data): void
    {
        $url = $this->blank($data['platform_video_url'] ?? null);

        if ($url !== null) {
            $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

            if (mb_strlen($url) > 500 || ! filter_var($url, FILTER_VALIDATE_URL) || ! in_array($scheme, ['http', 'https'], true)) {
                throw new DomainException('URL video tidak valid. Gunakan alamat http atau https.');
            }
        }

        foreach (['caption' => 5000, 'hashtags' => 500] as $field => $max) {
            if (mb_strlen((string) ($data[$field] ?? '')) > $max) {
                throw new DomainException(ucfirst($field)." maksimal {$max} karakter.");
            }
        }

        if ($status === PublicationStatus::Scheduled && empty($data['scheduled_at'])) {
            throw new DomainException('Status Scheduled wajib punya tanggal dan jam jadwal.');
        }

        if ($status === PublicationStatus::Published) {
            if (empty($data['published_at'])) {
                throw new DomainException('Status Published wajib punya waktu terbit.');
            }

            if ($data['published_at']->greaterThan(now()->addMinutes(5))) {
                throw new DomainException('Waktu terbit tidak boleh di masa depan.');
            }

            if ($url === null) {
                throw new DomainException('Isi URL hasil publikasi sebelum menandai Published.');
            }
        }
    }

    private function platform(string $value): Platform
    {
        $platform = Platform::tryFrom($value);

        if (! $platform || ! in_array($platform, Publication::PLATFORMS, true)) {
            throw new DomainException('Platform harus YouTube Shorts atau TikTok.');
        }

        return $platform;
    }

    private function assertCanManage(User $user): void
    {
        if (! $user->hasRole(RoleName::Owner, RoleName::Publisher)) {
            throw new DomainException('Hanya Owner atau Publisher yang boleh mengelola publikasi.');
        }
    }

    private function blank(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function snapshot(Publication $p): array
    {
        return [
            'publication_status' => $p->publication_status->value,
            'scheduled_at' => $p->scheduled_at?->toIso8601String(),
            'published_at' => $p->published_at?->toIso8601String(),
            'platform_video_url' => $p->platform_video_url,
        ];
    }
}
