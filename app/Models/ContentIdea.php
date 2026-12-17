<?php

namespace App\Models;

use App\Enums\IdeaStatus;
use App\Enums\Priority;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContentIdea extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id', 'title', 'description', 'hook', 'character_name', 'conflict', 'key_fact',
        'punchline', 'estimated_duration', 'priority', 'status', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return ['status' => IdeaStatus::class, 'priority' => Priority::class, 'estimated_duration' => 'integer'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function content(): HasOne
    {
        return $this->hasOne(Content::class);
    }
}
