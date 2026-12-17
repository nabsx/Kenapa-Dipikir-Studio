<?php

namespace App\Services;

use App\Models\Content;
use App\Models\Storyboard;
use App\Support\Reorder;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StoryboardService
{
    public function __construct(private ActivityLogger $logger) {}

    public function add(Content $content, array $data): Storyboard
    {
        return DB::transaction(function () use ($content, $data) {
            $this->lock($content);
            $next = (int) Storyboard::where('content_id', $content->id)->max('scene_number') + 1;
            $scene = Storyboard::create($data + ['content_id' => $content->id, 'scene_number' => $next]);
            $this->logger->log('storyboard.created', "Menambah scene {$scene->scene_number}: {$scene->scene_title}", $scene, $content);

            return $scene;
        });
    }

    public function update(Storyboard $scene, array $data): void
    {
        DB::transaction(function () use ($scene, $data) {
            $scene->fill($data);

            if (! $scene->isDirty()) {
                return;
            }

            $scene->save();
            $this->logger->log('storyboard.updated', "Mengubah scene {$scene->scene_number}: {$scene->scene_title}", $scene, $scene->content);
        });
    }

    public function delete(Storyboard $scene): void
    {
        DB::transaction(function () use ($scene) {
            $content = $this->lock($scene->content);
            $scene->delete();
            $this->applyOrder($content, $this->orderedIds($content));
            $this->logger->log('storyboard.deleted', "Menghapus scene \"{$scene->scene_title}\"", $scene, $content);
        });
    }

    public function duplicate(Storyboard $scene): Storyboard
    {
        return DB::transaction(function () use ($scene) {
            $content = $this->lock($scene->content);
            $copy = $scene->replicate();
            $copy->scene_title = Str::limit($scene->scene_title.' (salinan)', 200, '');
            $copy->save();

            $ids = array_values(array_filter($this->orderedIds($content), fn (int $id) => $id !== $copy->id));
            $position = (int) array_search($scene->id, $ids, true) + 1;
            $this->applyOrder($content, Reorder::place($ids, $copy->id, $position));
            $this->logger->log('storyboard.duplicated', "Menduplikasi scene \"{$scene->scene_title}\"", $copy, $content);

            return $copy->refresh();
        });
    }

    /** Pindah ke posisi tertentu (mulai 0), dipakai drag and drop. */
    public function move(Content $content, int $sceneId, int $position): void
    {
        $this->reorder($content, $sceneId, fn (int $current) => $position);
    }

    /** Geser naik (-1) atau turun (+1). */
    public function moveBy(Content $content, int $sceneId, int $delta): void
    {
        $this->reorder($content, $sceneId, fn (int $current) => $current + $delta);
    }

    private function reorder(Content $content, int $sceneId, Closure $target): void
    {
        DB::transaction(function () use ($content, $sceneId, $target) {
            $this->lock($content);
            $ids = $this->orderedIds($content);
            $current = array_search($sceneId, $ids, true);

            if ($current === false) {
                return;
            }

            $new = Reorder::place($ids, $sceneId, $target($current));

            if ($new === $ids) {
                return;
            }

            $this->applyOrder($content, $new);
            $this->logger->log('storyboard.reordered', 'Mengubah urutan scene', null, $content);
        });
    }

    private function lock(Content $content): Content
    {
        return Content::whereKey($content->id)->lockForUpdate()->firstOrFail();
    }

    /** @return list<int> */
    private function orderedIds(Content $content): array
    {
        return array_map('intval', Storyboard::where('content_id', $content->id)
            ->orderBy('scene_number')->orderBy('id')->pluck('id')->all());
    }

    /** @param list<int> $ids */
    private function applyOrder(Content $content, array $ids): void
    {
        foreach ($ids as $index => $id) {
            Storyboard::whereKey($id)->where('content_id', $content->id)
                ->where('scene_number', '!=', $index + 1)->update(['scene_number' => $index + 1]);
        }
    }
}
