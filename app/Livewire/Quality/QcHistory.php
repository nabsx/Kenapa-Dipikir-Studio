<?php

namespace App\Livewire\Quality;

use App\Models\QcReview;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class QcHistory extends Component
{
    #[Locked]
    public int $contentId;

    public ?int $openId = null;

    public function mount(int $contentId): void
    {
        $this->contentId = $contentId;
    }

    public function toggleReview(int $id): void
    {
        $this->openId = $this->openId === $id ? null : $id;
    }

    public function render(): View
    {
        $reviews = QcReview::where('content_id', $this->contentId)->with('reviewer')
            ->withCount(['results', 'results as passed_count' => fn ($q) => $q->where('is_passed', true)])
            ->orderByDesc('round')->get();

        return view('livewire.quality.qc-history', [
            'reviews' => $reviews,
            'details' => $this->openId
                ? QcReview::where('content_id', $this->contentId)->find($this->openId)?->results()->get()
                : null,
        ]);
    }
}
