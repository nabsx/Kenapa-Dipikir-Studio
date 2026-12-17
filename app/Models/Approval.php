<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Approval extends Model
{
    protected $fillable = [
        'content_id', 'qc_review_id', 'asset_id', 'approved_by', 'approval_status', 'approval_notes', 'approved_at', 'invalidated_at',
    ];

    protected function casts(): array
    {
        return [
            'approval_status' => ApprovalStatus::class,
            'approved_at' => 'datetime',
            'invalidated_at' => 'datetime',
        ];
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    public function qcReview(): BelongsTo
    {
        return $this->belongsTo(QcReview::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
