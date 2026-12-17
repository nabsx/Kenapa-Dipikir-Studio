<?php

namespace App\Models;

use App\Enums\SceneStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Storyboard extends Model
{
    protected $fillable = [
        'content_id', 'scene_number', 'scene_title', 'narration', 'visual_description',
        'image_prompt', 'animation_prompt', 'camera_direction', 'duration', 'status',
    ];

    protected function casts(): array
    {
        return ['status' => SceneStatus::class, 'duration' => 'integer', 'scene_number' => 'integer'];
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }
}
