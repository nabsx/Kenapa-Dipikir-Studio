<?php

namespace App\Models;

use App\Enums\ChecklistType;
use Illuminate\Database\Eloquent\Model;

class QcChecklistTemplate extends Model
{
    protected $fillable = ['type', 'item', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['type' => ChecklistType::class, 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }
}
