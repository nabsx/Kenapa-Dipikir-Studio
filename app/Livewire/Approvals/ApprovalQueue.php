<?php

namespace App\Livewire\Approvals;

use App\Enums\ContentStatus;
use App\Models\Approval;
use App\Models\Content;
use App\Models\QcReview;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Approval Center')]
class ApprovalQueue extends Component
{
    use WithPagination;

    public function render(): View
    {
        $queue = Content::where('status', ContentStatus::ReadyForApproval->value)
            ->with('category')->orderBy('board_position')->orderBy('id')->paginate(15);

        // Hasil QC terbaru per konten (yang masih berlaku), satu query.
        $reviews = QcReview::whereIn('content_id', $queue->pluck('id'))->whereNull('invalidated_at')
            ->with('reviewer')->orderBy('round')->get()->keyBy('content_id');

        $decisions = Approval::whereHas('content')->with(['content', 'decider'])
            ->orderByDesc('approved_at')->orderByDesc('id')->limit(10)->get();

        return view('livewire.approvals.approval-queue', ['queue' => $queue, 'reviews' => $reviews, 'decisions' => $decisions]);
    }
}
