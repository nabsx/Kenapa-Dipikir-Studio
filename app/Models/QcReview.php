<?php

namespace App\Models;

use App\Enums\QcResult;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QcReview extends Model
{
    protected $fillable = [
        'content_id', 'asset_id', 'round', 'reviewer_id', 'result', 'notes', 'reviewed_at', 'invalidated_at',
    ];

    protected function casts(): array
    {
        return [
            'result' => QcResult::class,
            'round' => 'integer',
            'reviewed_at' => 'datetime',
            'invalidated_at' => 'datetime',
        ];
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(ContentAsset::class, 'asset_id')->withTrashed();
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(QcChecklistResult::class)->orderBy('type')->orderBy('sort_order')->orderBy('id');
    }

    public function isOpen(): bool
    {
        return $this->result === QcResult::Pending && $this->invalidated_at === null;
    }
}
