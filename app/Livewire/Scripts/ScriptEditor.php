<?php

namespace App\Livewire\Scripts;

use App\Enums\ScriptStatus;
use App\Models\Content;
use App\Models\Script;
use App\Services\ScriptVersionService;
use App\Support\ScriptMetrics;
use App\Support\TextDiff;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ScriptEditor extends Component
{
    public Content $content;

    #[Locked]
    public ?int $baseId = null;

    #[Locked]
    public ?int $baseLock = null;

    public string $title = '';

    public string $hookText = '';

    public string $voiceStyle = '';

    public string $scriptText = '';

    public string $compareFrom = '';

    public string $compareTo = '';

    public string $notice = '';

    public function mount(Content $content): void
    {
        $this->content = $content;
        $latest = $content->scripts()->orderByDesc('version')->first();
        $this->title = $latest?->title ?? $content->title;
        $this->hookText = $latest?->hook ?? $content->hook ?? '';
        $this->voiceStyle = $latest?->voice_style ?? '';
        $this->scriptText = $latest?->script_text ?? '';
        $this->rememberBase($latest);
    }

    private function rememberBase(?Script $script): void
    {
        $this->baseId = $script?->id;
        $this->baseLock = $script?->lock_version;
    }

    public function updatedScriptText(ScriptVersionService $service): void
    {
        if (Gate::allows('edit-content') && trim($this->title) !== '' && trim($this->scriptText) !== '') {
            $this->persistDraft($service, true);
        }
    }

    public function save(ScriptVersionService $service): void
    {
        Gate::authorize('edit-content');

        if ($this->persistDraft($service, false)) {
            $this->dispatch('toast', message: 'Naskah disimpan.');
        }
    }

    private function persistDraft(ScriptVersionService $service, bool $autosave): bool
    {
        $this->validate([
            'title' => ['required', 'string', 'max:200'],
            'hookText' => ['nullable', 'string', 'max:5000'],
            'voiceStyle' => ['nullable', 'string', 'max:150'],
            'scriptText' => ['required', 'string', 'max:30000'],
        ]);

        try {
            $script = $service->saveDraft($this->content, [
                'title' => $this->title,
                'script_text' => $this->scriptText,
                'hook' => $this->hookText,
                'voice_style' => $this->voiceStyle,
            ], $this->baseId, $this->baseLock, $autosave);
        } catch (DomainException $e) {
            $this->notice = $e->getMessage();

            return false;
        }

        $this->rememberBase($script);
        $this->notice = ($autosave ? 'Tersimpan otomatis ' : 'Tersimpan ').now('Asia/Jakarta')->format('H:i:s');

        return true;
    }

    public function submitForReview(ScriptVersionService $service): void
    {
        Gate::authorize('edit-content');

        if ($this->persistDraft($service, false)) {
            $this->applyTransition(fn (Script $script) => $service->submit($script));
        }
    }

    public function approveScript(ScriptVersionService $service): void
    {
        Gate::authorize('approve-script');

        // Jangan menyetujui teks yang belum disimpan.
        $current = Script::findOrFail($this->baseId);

        if ($current->script_text !== $this->scriptText) {
            $this->notice = 'Ada perubahan yang belum disimpan.';

            return;
        }

        $this->applyTransition(fn (Script $script) => $service->approve($script));
    }

    public function returnToDraft(ScriptVersionService $service): void
    {
        Gate::authorize('approve-script');
        $this->applyTransition(fn (Script $script) => $service->returnToDraft($script));
    }

    private function applyTransition(callable $action): void
    {
        $script = $this->content->scripts()->findOrFail($this->baseId);

        if ($script->lock_version !== $this->baseLock) {
            $this->notice = 'Naskah sudah berubah. Muat ulang halaman.';

            return;
        }

        try {
            $action($script);
        } catch (DomainException $e) {
            $this->notice = $e->getMessage();

            return;
        }

        $this->rememberBase($script->fresh());
        $this->notice = 'Status diperbarui.';
        $this->dispatch('content-changed');
    }

    /** Memuat teks versi lama ke editor; belum disimpan sampai pengguna klik Simpan. */
    public function loadVersion(int $id): void
    {
        Gate::authorize('edit-content');
        $script = $this->content->scripts()->findOrFail($id);
        $this->title = $script->title;
        $this->hookText = $script->hook ?? '';
        $this->voiceStyle = $script->voice_style ?? '';
        $this->scriptText = $script->script_text;
        $this->notice = "Teks v{$script->version} dimuat. Klik Simpan untuk memakainya.";
    }

    public function render(): View
    {
        $versions = $this->content->scripts()->with('creator')->orderByDesc('version')->get();
        $from = $versions->firstWhere('id', (int) $this->compareFrom);
        $to = $versions->firstWhere('id', (int) $this->compareTo);
        $wpm = config('kdp.words_per_minute');

        return view('livewire.scripts.script-editor', [
            'versions' => $versions,
            'current' => $versions->first(),
            'status' => $versions->first()?->status,
            'words' => ScriptMetrics::wordCount($this->scriptText),
            'seconds' => ScriptMetrics::estimateSeconds($this->scriptText, $wpm),
            'diff' => $from && $to ? TextDiff::compare($from->script_text, $to->script_text) : null,
            'ScriptStatus' => ScriptStatus::class,
            'scriptLabel' => 'Naskah (tag TTS seperti <short pause> tetap disimpan)',
        ]);
    }
}
