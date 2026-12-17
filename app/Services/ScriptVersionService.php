<?php

namespace App\Services;

use App\Enums\ScriptStatus;
use App\Models\Content;
use App\Models\Script;
use App\Support\ScriptMetrics;
use DomainException;
use Illuminate\Support\Facades\DB;

class ScriptVersionService
{
    public function __construct(
        private ActivityLogger $logger,
        private ContentWorkflowService $workflow,
    ) {}

    /**
     * Draft terbaru diperbarui di tempat. Jika versi terbaru sudah review/approved, dibuat versi baru.
     * $baseId dan $baseLock adalah versi yang sedang dibuka pengguna (mencegah saling timpa).
     */
    public function saveDraft(Content $content, array $data, ?int $baseId, ?int $baseLock, bool $autosave = false): Script
    {
        return DB::transaction(function () use ($content, $data, $baseId, $baseLock, $autosave) {
            Content::whereKey($content->id)->lockForUpdate()->firstOrFail();
            $latest = $content->scripts()->orderByDesc('version')->first();

            if ($latest?->id !== $baseId || $latest?->lock_version !== $baseLock) {
                throw new DomainException('Naskah sudah diubah di tempat lain. Salin teks Anda, lalu muat ulang halaman.');
            }

            $attributes = [
                'title' => $data['title'],
                'script_text' => $data['script_text'],
                'hook' => $data['hook'] ?: null,
                'voice_style' => $data['voice_style'] ?: null,
                'estimated_duration' => ScriptMetrics::estimateSeconds($data['script_text'], config('kdp.words_per_minute')),
            ];

            if ($latest) {
                $latest->fill($attributes);

                if (! $latest->isDirty()) {
                    return $latest;
                }
            }

            if ($latest && $latest->status === ScriptStatus::Draft) {
                $latest->lock_version++;
                $latest->save();
                $script = $latest;
            } else {
                if ($latest && $autosave) {
                    throw new DomainException('Versi ini terkunci. Klik Simpan untuk membuat versi baru.');
                }

                $script = $content->scripts()->create($attributes + [
                    'version' => ($latest?->version ?? 0) + 1,
                    'status' => ScriptStatus::Draft,
                    'created_by' => auth()->id(),
                ])->refresh();
            }

            if (! $autosave) {
                $this->logger->log('script.saved', "Menyimpan naskah v{$script->version}", $script, $content);
            }

            return $script;
        });
    }

    public function submit(Script $script): void
    {
        $this->transition($script, ScriptStatus::Draft, ScriptStatus::Review, 'Mengirim naskah untuk review');
    }

    public function returnToDraft(Script $script): void
    {
        $this->transition($script, ScriptStatus::Review, ScriptStatus::Draft, 'Mengembalikan naskah ke draft');
    }

    public function approve(Script $script): void
    {
        $this->transition($script, ScriptStatus::Review, ScriptStatus::Approved, 'Menyetujui naskah');
    }

    private function transition(Script $script, ScriptStatus $from, ScriptStatus $to, string $description): void
    {
        DB::transaction(function () use ($script, $from, $to, $description) {
            $content = Content::whereKey($script->content_id)->lockForUpdate()->firstOrFail();
            $latest = $content->scripts()->orderByDesc('version')->firstOrFail();

            if ($latest->id !== $script->id || $latest->status !== $from) {
                throw new DomainException('Status naskah sudah berubah. Muat ulang halaman.');
            }

            $latest->update([
                'status' => $to,
                'approved_at' => $to === ScriptStatus::Approved ? now() : null,
                'lock_version' => $latest->lock_version + 1,
            ]);
            $this->logger->log("script.{$to->value}", "{$description} v{$latest->version}", $latest, $content,
                ['status' => $from->value], ['status' => $to->value]);

            if ($to === ScriptStatus::Approved) {
                $this->workflow->scriptApproved($content);
            }
        });
    }
}
