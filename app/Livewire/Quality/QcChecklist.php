<?php

namespace App\Livewire\Quality;

use App\Enums\ContentStatus;
use App\Enums\QcResult;
use App\Models\Content;
use App\Models\QcReview;
use App\Services\QcService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Checklist QC pada tab Quality Control di detail konten. */
class QcChecklist extends Component
{
    #[Locked]
    public int $contentId;

    /** Catatan per item, kunci = id baris hasil checklist. */
    public array $itemNotes = [];

    public string $decisionNotes = '';

    public function mount(int $contentId): void
    {
        $this->contentId = $contentId;

        if ($open = app(QcService::class)->openReview($this->content())) {
            $this->loadNotes($open);
        }
    }

    public function startQc(): void
    {
        Gate::authorize('perform-qc');
        $this->guard(function () {
            $review = app(QcService::class)->start($this->content(), auth()->user());
            $this->loadNotes($review);
            $this->decisionNotes = '';
        });
    }

    /** @param 'pass'|'fail'|'unset' $state */
    public function markItem(int $resultId, string $state): void
    {
        Gate::authorize('perform-qc');
        $passed = match ($state) {
            'pass' => true,
            'fail' => false,
            'unset' => null,
            default => throw new DomainException('Pilihan tidak dikenal.'),
        };

        $this->guard(function () use ($resultId, $passed) {
            $qc = app(QcService::class);
            $review = $this->openOrFail($qc);
            $qc->markItem($review, $resultId, $passed, auth()->user());
        });
    }

    public function saveItemNote(int $resultId): void
    {
        Gate::authorize('perform-qc');
        $this->guard(function () use ($resultId) {
            $qc = app(QcService::class);
            $review = $this->openOrFail($qc);
            $qc->noteItem($review, $resultId, $this->itemNotes[$resultId] ?? '', auth()->user());
        });
    }

    /** @param 'passed'|'failed'|'needs_revision' $decision */
    public function finishQc(string $decision): void
    {
        Gate::authorize('perform-qc');
        $result = QcResult::tryFrom($decision);

        $this->guard(function () use ($result) {
            if (! $result) {
                throw new DomainException('Keputusan tidak dikenal.');
            }

            $qc = app(QcService::class);
            $review = $this->openOrFail($qc);

            // Catatan item yang belum tersimpan ikut disimpan sebelum keputusan.
            foreach ($review->results()->pluck('id') as $id) {
                $qc->noteItem($review, (int) $id, $this->itemNotes[$id] ?? '', auth()->user());
            }

            $qc->complete($review, $result, $this->decisionNotes, auth()->user());
            $this->decisionNotes = '';
            $this->itemNotes = [];
            $this->dispatch('content-changed');
            $this->dispatch('toast', message: "QC selesai: {$result->label()}.");
        });
    }

    public function render(): View
    {
        $qc = app(QcService::class);
        $content = $this->content()->load('finalAsset');
        $open = $qc->openReview($content);
        $rows = $open?->results()->get();

        return view('livewire.quality.qc-checklist', [
            'content' => $content,
            'open' => $open,
            'groups' => $rows?->groupBy(fn ($row) => $row->type->value),
            'unchecked' => $rows?->whereNull('is_passed')->count() ?? 0,
            'failed' => $rows?->where('is_passed', false)->count() ?? 0,
            'total' => $rows?->count() ?? 0,
            'latest' => $open ? null : $qc->latestValid($content),
            'canReview' => Gate::allows('perform-qc'),
            'inQc' => $content->status === ContentStatus::ReadyForQc,
        ]);
    }

    private function content(): Content
    {
        return Content::findOrFail($this->contentId);
    }

    private function openOrFail(QcService $qc): QcReview
    {
        return $qc->openReview($this->content())
            ?? throw new DomainException('Tidak ada review QC yang sedang berjalan. Muat ulang halaman.');
    }

    private function loadNotes(QcReview $review): void
    {
        $this->itemNotes = $review->results()->pluck('notes', 'id')->map(fn ($n) => (string) $n)->all();
    }

    private function guard(callable $action): void
    {
        $this->resetErrorBag('qc');

        try {
            $action();
        } catch (DomainException $e) {
            $this->addError('qc', $e->getMessage());
        }
    }
}
