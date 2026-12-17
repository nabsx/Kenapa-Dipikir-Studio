<?php

namespace App\Livewire\Scripts;

use App\Models\Content;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Scripts')]
class ScriptIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        return view('livewire.scripts.script-index', [
            'contents' => Content::with('latestScript')
                ->when($this->search !== '', fn ($q) => $q->where('title', 'like', "%{$this->search}%"))
                ->latest('updated_at')->orderByDesc('id')->paginate(15),
        ]);
    }
}
