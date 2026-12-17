<?php

namespace App\Livewire\Contents;

use App\Enums\ContentStatus;
use App\Enums\Platform;
use App\Enums\Priority;
use App\Models\Category;
use App\Models\Content;
use App\Services\ContentService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('All Contents')]
class ContentIndex extends Component
{
    use ValidatesContent, WithPagination;

    public string $search = '';

    public string $filterCategory = '';

    public string $filterStatus = '';

    public bool $showForm = false;

    public array $form = [];

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'filterCategory', 'filterStatus'], true)) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        Gate::authorize('edit-content');
        $this->resetValidation();
        $this->form = $this->contentForm();
        $this->showForm = true;
    }

    public function save(ContentService $service)
    {
        Gate::authorize('edit-content');

        return $this->redirectRoute('contents.show', $service->create($this->validatedContent()));
    }

    public function render(): View
    {
        return view('livewire.contents.content-index', [
            'contents' => Content::with('category')
                ->when($this->search !== '', fn ($q) => $q->where(fn ($w) => $w
                    ->where('title', 'like', "%{$this->search}%")
                    ->orWhere('content_code', 'like', "%{$this->search}%")))
                ->when($this->filterCategory !== '', fn ($q) => $q->where('category_id', $this->filterCategory))
                ->when($this->filterStatus !== '', fn ($q) => $q->where('status', $this->filterStatus))
                ->latest()->orderByDesc('id')->paginate(12),
            'categories' => Category::orderBy('name')->get(),
            'statuses' => ContentStatus::cases(),
            'platforms' => Platform::cases(),
            'priorities' => Priority::cases(),
        ]);
    }
}
