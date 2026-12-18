<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enums\Platform;

class ContentAnalytics extends Model
{
    protected $table = 'content_analytics';

    protected $fillable = [
        'content_id', 'platform', 'views', 'likes', 'comments', 'shares', 'subscribers_gained', 'recorded_at', 'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'platform' => Platform::class,
            'views' => 'integer', 'likes' => 'integer', 'comments' => 'integer', 'shares' => 'integer',
            'subscribers_gained' => 'integer',
            'recorded_at' => 'date',
        ];
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function engagement(): int
    {
        return $this->likes + $this->comments + $this->shares;
    }

    /** Hanya snapshot terbaru untuk tiap pasangan konten + platform (angka bersifat kumulatif). */
    public function scopeLatestSnapshots(Builder $query): Builder
    {
        return $query->whereNotExists(function ($sub) {
            $sub->from('content_analytics as newer')->selectRaw('1')
                ->whereColumn('newer.content_id', 'content_analytics.content_id')
                ->whereColumn('newer.platform', 'content_analytics.platform')
                ->where(function ($w) {
                    $w->whereColumn('newer.recorded_at', '>', 'content_analytics.recorded_at')
                        ->orWhere(fn ($x) => $x->whereColumn('newer.recorded_at', 'content_analytics.recorded_at')
                            ->whereColumn('newer.id', '>', 'content_analytics.id'));
                });
        });
    }
}
