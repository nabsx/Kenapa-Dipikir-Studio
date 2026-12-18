<?php

namespace App\Models;

use App\Enums\Platform;
use App\Enums\PublicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Publication extends Model
{
    /** Platform yang bisa dipublikasikan (Platform::Both hanya target konten). */
    public const PLATFORMS = [Platform::YoutubeShorts, Platform::Tiktok];

    protected $fillable = [
        'content_id', 'platform', 'scheduled_at', 'published_at', 'publication_status',
        'platform_video_url', 'caption', 'hashtags', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'platform' => Platform::class,
            'publication_status' => PublicationStatus::class,
            'scheduled_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Waktu yang dipakai untuk menempatkan entri di kalender. */
    public function effectiveAt(): ?Carbon
    {
        return $this->publication_status === PublicationStatus::Published && $this->published_at
            ? $this->published_at
            : ($this->scheduled_at ?? $this->published_at);
    }
}
