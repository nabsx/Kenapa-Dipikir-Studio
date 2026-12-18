<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Enums\Platform;
use App\Enums\Priority;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Content extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'content_code', 'content_idea_id', 'category_id', 'title', 'slug', 'hook', 'description',
        'target_platform', 'target_duration', 'status', 'priority', 'deadline_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'priority' => Priority::class,
            'target_platform' => Platform::class,
            'target_duration' => 'integer',
            'deadline_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function idea(): BelongsTo
    {
        return $this->belongsTo(ContentIdea::class, 'content_idea_id')->withTrashed();
    }

    public function scripts(): HasMany
    {
        return $this->hasMany(Script::class);
    }

    public function latestScript(): HasOne
    {
        return $this->hasOne(Script::class)->ofMany('version', 'max');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function storyboards(): HasMany
    {
        return $this->hasMany(Storyboard::class)->orderBy('scene_number')->orderBy('id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(ContentAsset::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ProductionTask::class);
    }

    public function publications(): HasMany
    {
        return $this->hasMany(Publication::class)->orderByRaw('scheduled_at is null')->orderBy('scheduled_at')->orderBy('id');
    }

    public function analytics(): HasMany
    {
        return $this->hasMany(ContentAnalytics::class)->orderByDesc('recorded_at')->orderByDesc('id');
    }

    public function qcReviews(): HasMany
    {
        return $this->hasMany(QcReview::class)->orderByDesc('round');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(Approval::class)->orderByDesc('id');
    }

    public function finalAsset(): BelongsTo
    {
        return $this->belongsTo(ContentAsset::class, 'final_asset_id');
    }

    public function thumbnailAsset(): BelongsTo
    {
        return $this->belongsTo(ContentAsset::class, 'thumbnail_asset_id');
    }
}
