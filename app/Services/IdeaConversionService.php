<?php

namespace App\Services;

use App\Enums\IdeaStatus;
use App\Enums\Platform;
use App\Models\Content;
use App\Models\ContentIdea;
use DomainException;
use Illuminate\Support\Facades\DB;

class IdeaConversionService
{
    public function __construct(
        private ContentService $contents,
        private ActivityLogger $logger,
    ) {}

    public function convert(ContentIdea $idea): Content
    {
        return DB::transaction(function () use ($idea) {
            $locked = ContentIdea::whereKey($idea->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== IdeaStatus::Selected) {
                throw new DomainException('Hanya ide berstatus Selected yang bisa dikonversi.');
            }

            $content = $this->contents->create([
                'content_idea_id' => $locked->id,
                'category_id' => $locked->category_id,
                'title' => $locked->title,
                'hook' => $locked->hook,
                'description' => $locked->description,
                'target_platform' => Platform::Both,
                'target_duration' => $locked->estimated_duration,
                'priority' => $locked->priority,
            ]);

            $locked->update(['status' => IdeaStatus::Converted]);
            $this->logger->log('idea.converted', "Mengonversi ide \"{$locked->title}\"", $locked, $content);

            return $content;
        });
    }
}
