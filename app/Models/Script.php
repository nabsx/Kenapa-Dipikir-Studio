<?php

namespace App\Models;

use App\Enums\ScriptStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Script extends Model
{
    protected $fillable = [
        'content_id', 'version', 'title', 'script_text', 'hook', 'estimated_duration',
        'voice_style', 'status', 'lock_version', 'created_by', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ScriptStatus::class,
            'approved_at' => 'datetime',
            'version' => 'integer',
            'lock_version' => 'integer',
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
}
