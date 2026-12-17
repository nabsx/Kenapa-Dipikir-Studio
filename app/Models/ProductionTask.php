<?php

namespace App\Models;

use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionTask extends Model
{
    protected $fillable = ['content_id', 'title', 'assigned_to', 'status', 'due_at', 'position', 'completed_at'];

    protected function casts(): array
    {
        return ['status' => TaskStatus::class, 'due_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public static function percent(int $done, int $total): int
    {
        return $total > 0 ? (int) round($done / $total * 100) : 0;
    }
}
