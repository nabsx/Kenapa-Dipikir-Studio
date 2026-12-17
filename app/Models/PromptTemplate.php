<?php

namespace App\Models;

use App\Enums\PromptCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PromptTemplate extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'parent_id', 'name', 'category', 'description', 'prompt_content', 'version',
        'is_latest', 'is_favorite', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'category' => PromptCategory::class,
            'is_latest' => 'boolean',
            'is_favorite' => 'boolean',
            'version' => 'integer',
        ];
    }

    public function rootId(): int
    {
        return (int) ($this->parent_id ?? $this->id);
    }
}
