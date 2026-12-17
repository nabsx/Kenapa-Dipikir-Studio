<?php

namespace App\Livewire\Prompts;

use App\Enums\PromptCategory;
use App\Models\PromptTemplate;
use App\Services\PromptService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Prompt Library')]
class PromptLibrary extends Component
{
    use WithPagination;

    public string $search = '';

    public string $filterCategory = '';

    public bool $favoritesOnly = false;

    public bool $showForm = false;

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public ?int $historyId = null;

    public array $form = [];

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'filterCategory', 'favoritesOnly'], true)) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        Gate::authorize('edit-content');
        $this->resetValidation();
        $this->editingId = null;
        $this->form = ['name' => '', 'category' => 'script_writing', 'description' => '', 'prompt_content' => '', 'status' => 'active'];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('edit-content');
        $prompt = PromptTemplate::where('is_latest', true)->findOrFail($id);
        $this->resetValidation();
        $this->editingId = $prompt->id;
        $this->form = [
            'name' => $prompt->name,
            'category' => $prompt->category->value,
            'description' => $prompt->description ?? '',
            'prompt_content' => $prompt->prompt_content,
            'status' => $prompt->status,
        ];
        $this->showForm = true;
    }

    public function save(PromptService $service): void
    {
        Gate::authorize('edit-content');
        $data = $this->validate([
            'form.name' => ['required', 'string', 'max:150'],
            'form.category' => ['required', Rule::enum(PromptCategory::class)],
            'form.description' => ['nullable', 'string', 'max:2000'],
            'form.prompt_content' => ['required', 'string', 'max:100000'],
            'form.status' => ['required', Rule::in(['active', 'archived'])],
        ])['form'];

        try {
            $this->editingId
                ? $service->update(PromptTemplate::findOrFail($this->editingId), $data)
                : $service->create($data);
        } catch (DomainException $e) {
            $this->addError('form.name', $e->getMessage());

            return;
        }

        $this->showForm = false;
        $this->dispatch('toast', message: 'Prompt disimpan.');
    }

    public function toggleFavorite(int $id): void
    {
        Gate::authorize('edit-content');
        $prompt = PromptTemplate::findOrFail($id);
        $prompt->update(['is_favorite' => ! $prompt->is_favorite]);
    }

    public function toggleHistory(int $id): void
    {
        Gate::authorize('edit-content');
        $this->historyId = $this->historyId === $id ? null : $id;
    }

    public function delete(int $id, PromptService $service): void
    {
        Gate::authorize('edit-content');
        $service->delete(PromptTemplate::findOrFail($id));
        $this->historyId = null;
        $this->dispatch('toast', message: 'Prompt dihapus.');
    }

    public function render(): View
    {
        $service = app(PromptService::class);
        $selected = $this->historyId ? PromptTemplate::find($this->historyId) : null;

        return view('livewire.prompts.prompt-library', [
            'prompts' => PromptTemplate::where('is_latest', true)
                ->when($this->search !== '', fn ($q) => $q->where(fn ($w) => $w
                    ->where('name', 'like', "%{$this->search}%")
                    ->orWhere('prompt_content', 'like', "%{$this->search}%")))
                ->when($this->filterCategory !== '', fn ($q) => $q->where('category', $this->filterCategory))
                ->when($this->favoritesOnly, fn ($q) => $q->where('is_favorite', true))
                ->orderByDesc('is_favorite')->latest()->orderByDesc('id')->paginate(10),
            'categories' => PromptCategory::cases(),
            'history' => $selected ? $service->versions($selected) : null,
        ]);
    }
}
