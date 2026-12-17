<?php

namespace App\Livewire\Storyboards;

use App\Models\Content;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Storyboards')]
class StoryboardIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        return view('livewire.storyboards.storyboard-index', [
            'contents' => Content::withCount('storyboards')->withSum('storyboards', 'duration')
                ->when($this->search !== '', fn ($q) => $q->where(fn ($w) => $w
                    ->where('title', 'like', "%{$this->search}%")
                    ->orWhere('content_code', 'like', "%{$this->search}%")))
                ->latest('updated_at')->orderByDesc('id')->paginate(15),
        ]);
    }
}
