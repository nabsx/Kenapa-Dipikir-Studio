<?php

namespace App\Models;

use App\Enums\ChecklistType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QcChecklistResult extends Model
{
    protected $fillable = [
        'qc_review_id', 'template_id', 'type', 'checklist_item', 'sort_order', 'is_passed', 'notes', 'reviewer_id', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => ChecklistType::class,
            'is_passed' => 'boolean',
            'sort_order' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function review(): BelongsTo
    {
        return $this->belongsTo(QcReview::class, 'qc_review_id');
    }
}
