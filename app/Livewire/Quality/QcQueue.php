<?php

namespace App\Livewire\Quality;

use App\Enums\ContentStatus;
use App\Enums\QcResult;
use App\Models\Content;
use App\Models\QcReview;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Quality Control')]
class QcQueue extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $term = trim($this->search);

        $queue = Content::where('status', ContentStatus::ReadyForQc->value)
            ->with('category')
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('title', 'like', '%'.addcslashes($term, '%_\\').'%')
                ->orWhere('content_code', 'like', '%'.addcslashes($term, '%_\\').'%')))
            ->orderBy('board_position')->orderBy('id')
            ->paginate(15);

        // Progres review yang sedang berjalan, diambil sekali untuk semua baris.
        $open = QcReview::whereIn('content_id', $queue->pluck('id'))
            ->where('result', QcResult::Pending->value)->whereNull('invalidated_at')
            ->withCount(['results', 'results as checked_count' => fn ($q) => $q->whereNotNull('is_passed')])
            ->get()->keyBy('content_id');

        $history = QcReview::whereHas('content')->with(['content', 'reviewer'])
            ->where('result', '!=', QcResult::Pending->value)
            ->orderByDesc('reviewed_at')->orderByDesc('id')->limit(10)->get();

        return view('livewire.quality.qc-queue', ['queue' => $queue, 'open' => $open, 'history' => $history]);
    }
}
