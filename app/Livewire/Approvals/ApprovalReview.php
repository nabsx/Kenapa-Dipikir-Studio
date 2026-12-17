<?php

namespace App\Livewire\Approvals;

use App\Enums\ApprovalStatus;
use App\Enums\ContentStatus;
use App\Enums\QcResult;
use App\Models\Approval;
use App\Models\Content;
use App\Models\QcReview;
use App\Services\ApprovalService;
use App\Services\QcService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Tab Approval pada detail konten (juga dibuka dari Approval Center). */
class ApprovalReview extends Component
{
    #[Locked]
    public int $contentId;

    public string $decisionNotes = '';

    public function mount(int $contentId): void
    {
        $this->contentId = $contentId;
    }

    public function approveContent(): void
    {
        $this->decide(fn (ApprovalService $s, Content $c) => $s->approve($c, auth()->user(), $this->decisionNotes), 'Konten disetujui.');
    }

    public function rejectContent(): void
    {
        $this->decide(fn (ApprovalService $s, Content $c) => $s->reject($c, auth()->user(), $this->decisionNotes), 'Konten ditolak dan kembali ke Revision.');
    }

    public function requestChanges(): void
    {
        $this->decide(fn (ApprovalService $s, Content $c) => $s->requestRevision($c, auth()->user(), $this->decisionNotes), 'Revisi diminta.');
    }

    public function render(): View
    {
        $content = Content::with(['finalAsset', 'thumbnailAsset', 'category'])->findOrFail($this->contentId);
        $qc = app(QcService::class);
        $review = $qc->latestValid($content);

        return view('livewire.approvals.approval-review', [
            'content' => $content,
            'review' => $review?->loadCount(['results', 'results as passed_count' => fn ($q) => $q->where('is_passed', true)])->load('reviewer'),
            'qcValid' => $review && $review->result === QcResult::Passed && $review->asset_id === $content->final_asset_id,
            'awaiting' => $content->status === ContentStatus::ReadyForApproval,
            'canDecide' => Gate::allows('approve-content'),
            // Catatan revisi sebelumnya: dari QC yang gagal dan dari approval yang ditolak.
            'qcNotes' => QcReview::where('content_id', $content->id)->whereIn('result', [QcResult::Failed->value, QcResult::NeedsRevision->value])
                ->whereNotNull('notes')->orderByDesc('round')->limit(3)->get(),
            'approvals' => Approval::where('content_id', $content->id)->with('decider')->orderByDesc('id')->limit(10)->get(),
        ]);
    }

    private function decide(callable $action, string $message): void
    {
        Gate::authorize('approve-content');
        $this->resetErrorBag('approval');

        try {
            $action(app(ApprovalService::class), Content::findOrFail($this->contentId));
            $this->decisionNotes = '';
            $this->dispatch('content-changed');
            $this->dispatch('toast', message: $message);
        } catch (DomainException $e) {
            $this->addError('approval', $e->getMessage());
        }
    }
}
