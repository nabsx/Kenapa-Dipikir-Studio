<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Content;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ActivityLogger
{
    public function log(
        string $action,
        string $description,
        ?Model $subject = null,
        ?Content $content = null,
        ?array $old = null,
        ?array $new = null,
    ): void {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'content_id' => $content?->id,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'action' => $action,
            'description' => Str::limit($description, 490),
            'old_value' => $old,
            'new_value' => $new,
        ]);
    }
}
