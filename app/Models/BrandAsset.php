<?php

namespace App\Models;

use App\Enums\BrandCategory;
use App\Support\FileKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Number;

class BrandAsset extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'category', 'description', 'disk', 'file_path', 'mime_type', 'extension',
        'size', 'checksum', 'uploaded_by',
    ];

    protected function casts(): array
    {
        return ['category' => BrandCategory::class, 'size' => 'integer'];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function kind(): string
    {
        return FileKind::fromExtension($this->extension);
    }

    public function humanSize(): string
    {
        return Number::fileSize($this->size, 1);
    }
}
