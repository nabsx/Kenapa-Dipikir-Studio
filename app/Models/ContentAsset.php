<?php

namespace App\Models;

use App\Enums\AssetCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Number;

class ContentAsset extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'content_id', 'storyboard_id', 'category', 'name', 'original_name', 'disk', 'file_path',
        'mime_type', 'extension', 'size', 'checksum', 'uploaded_by',
    ];

    protected function casts(): array
    {
        return ['category' => AssetCategory::class, 'size' => 'integer'];
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    public function scene(): BelongsTo
    {
        return $this->belongsTo(Storyboard::class, 'storyboard_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function humanSize(): string
    {
        return Number::fileSize($this->size, 1);
    }
}
