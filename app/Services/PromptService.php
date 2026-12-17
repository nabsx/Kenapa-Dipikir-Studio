<?php

namespace App\Services;

use App\Models\PromptTemplate;
use DomainException;
use Illuminate\Support\Facades\DB;

class PromptService
{
    public function __construct(private ActivityLogger $logger) {}

    public function create(array $data): PromptTemplate
    {
        return DB::transaction(function () use ($data) {
            $prompt = PromptTemplate::create($data + ['version' => 1, 'created_by' => auth()->id()]);
            $this->logger->log('prompt.created', "Membuat prompt \"{$prompt->name}\"", $prompt);

            return $prompt;
        });
    }

    /** Isi prompt berubah = versi baru. Perubahan lain disimpan di versi yang sama. */
    public function update(PromptTemplate $prompt, array $data): PromptTemplate
    {
        return DB::transaction(function () use ($prompt, $data) {
            $current = PromptTemplate::whereKey($prompt->id)->lockForUpdate()->firstOrFail();

            if (! $current->is_latest) {
                throw new DomainException('Prompt sudah punya versi yang lebih baru. Muat ulang halaman.');
            }

            if ($current->prompt_content === $data['prompt_content']) {
                $current->update($data);
                $result = $current;
            } else {
                $current->update(['is_latest' => false]);
                $result = PromptTemplate::create($data + [
                    'parent_id' => $current->rootId(),
                    'version' => $current->version + 1,
                    'is_favorite' => $current->is_favorite,
                    'created_by' => auth()->id(),
                ]);
            }

            $this->logger->log('prompt.updated', "Mengubah prompt \"{$result->name}\" (v{$result->version})", $result);

            return $result;
        });
    }

    public function versions(PromptTemplate $prompt)
    {
        $root = $prompt->rootId();

        return PromptTemplate::where(fn ($query) => $query->where('id', $root)->orWhere('parent_id', $root))
            ->orderByDesc('version')->get();
    }

    public function delete(PromptTemplate $prompt): void
    {
        DB::transaction(function () use ($prompt) {
            $this->versions($prompt)->each->delete();
            $this->logger->log('prompt.deleted', "Menghapus prompt \"{$prompt->name}\"", $prompt);
        });
    }
}
