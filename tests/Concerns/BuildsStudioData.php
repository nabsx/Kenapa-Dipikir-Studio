<?php

namespace Tests\Concerns;

use App\Enums\AssetCategory;
use App\Enums\ContentStatus;
use App\Enums\Platform;
use App\Enums\Priority;
use App\Models\Category;
use App\Models\Content;
use App\Models\ContentAsset;
use App\Models\User;
use App\Services\ContentService;

/** Pembantu tes Phase 6. Wajib dipanggil setelah seeder dijalankan. */
trait BuildsStudioData
{
    protected function userWithRole(string|array $roles, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->syncRoles((array) $roles);

        return $user;
    }

    protected function makeContent(string $title = 'Tes', ContentStatus $status = ContentStatus::Planning, ?User $as = null): Content
    {
        $this->actingAs($as ?? $this->userWithRole('owner'));
        $content = app(ContentService::class)->create([
            'category_id' => Category::firstOrFail()->id, 'title' => $title,
            'target_platform' => Platform::Both, 'priority' => Priority::Medium,
        ]);

        if ($status !== ContentStatus::Planning) {
            $content->forceFill(['status' => $status])->save();
        }

        return $content->fresh();
    }

    protected function makeAsset(Content $content, AssetCategory $category = AssetCategory::FinalVideo, string $ext = 'mp4'): ContentAsset
    {
        return ContentAsset::create([
            'content_id' => $content->id, 'category' => $category, 'name' => $category->value.'-'.uniqid(),
            'original_name' => 'file.'.$ext, 'disk' => 'local', 'file_path' => 'content-assets/x-'.uniqid().'.'.$ext,
            'mime_type' => $ext === 'mp4' ? 'video/mp4' : 'image/png', 'extension' => $ext, 'size' => 10,
            'checksum' => str_repeat('a', 64),
        ]);
    }
}
