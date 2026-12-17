<?php

namespace App\Services;

use App\Enums\ContentStatus;
use App\Models\Content;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ContentService
{
    public function __construct(
        private ContentCodeGenerator $codes,
        private ActivityLogger $logger,
    ) {}

    public function create(array $data): Content
    {
        return DB::transaction(function () use ($data) {
            $content = Content::create($data + [
                'content_code' => $this->codes->next(),
                'slug' => $this->uniqueSlug($data['title']),
                'status' => ContentStatus::Planning,
            ]);

            $this->logger->log('content.created', "Membuat konten {$content->content_code}", $content, $content);

            return $content;
        });
    }

    /** Status sengaja tidak bisa diubah dari sini. */
    public function update(Content $content, array $data): void
    {
        unset($data['status'], $data['content_code'], $data['slug']);

        DB::transaction(function () use ($content, $data) {
            $content->fill($data);
            $changed = array_keys($content->getDirty());

            if ($changed === []) {
                return;
            }

            $old = array_intersect_key($content->getRawOriginal(), array_flip($changed));
            $content->save();
            $this->logger->log('content.updated', "Mengubah konten {$content->content_code}", $content, $content,
                $old, array_intersect_key($content->getAttributes(), array_flip($changed)));
        });
    }

    public function delete(Content $content): void
    {
        DB::transaction(function () use ($content) {
            $content->delete();
            $this->logger->log('content.deleted', "Menghapus konten {$content->content_code}", $content, $content);
        });
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::limit(Str::slug($title), 180, '') ?: 'konten';
        $slug = $base;

        for ($i = 2; Content::withTrashed()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
