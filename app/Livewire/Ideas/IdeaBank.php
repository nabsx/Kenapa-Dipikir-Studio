<?php

namespace App\Livewire\Ideas;

use App\Enums\IdeaStatus;
use App\Enums\Priority;
use App\Models\Category;
use App\Models\ContentIdea;
use App\Services\ActivityLogger;
use App\Services\IdeaConversionService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Idea Bank')]
class IdeaBank extends Component
{
    use WithPagination;

    public string $search = '';

    public string $filterCategory = '';

    public string $filterStatus = '';

    public string $sort = 'newest';

    public bool $showForm = false;

    #[Locked]
    public ?int $editingId = null;

    public array $form = [];

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'filterCategory', 'filterStatus', 'sort'], true)) {
            $this->resetPage();
        }
    }

    private function blank(): array
    {
        return [
            'title' => '', 'description' => '', 'category_id' => '', 'hook' => '', 'character_name' => '',
            'conflict' => '', 'key_fact' => '', 'punchline' => '', 'estimated_duration' => '',
            'priority' => '2', 'status' => 'new', 'notes' => '',
        ];
    }

    public function create(): void
    {
        Gate::authorize('edit-content');
        $this->resetValidation();
        $this->editingId = null;
        $this->form = $this->blank();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('edit-content');
        $idea = ContentIdea::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $idea->id;
        $this->form = collect($this->blank())
            ->map(fn ($default, $key) => (string) ($idea->getRawOriginal($key) ?? ''))
            ->all();
        $this->showForm = true;
    }

    public function save(ActivityLogger $logger): void
    {
        Gate::authorize('edit-content');
        $idea = $this->editingId ? ContentIdea::findOrFail($this->editingId) : new ContentIdea;
        $converted = $idea->status === IdeaStatus::Converted;

        $rules = [
            'form.title' => ['required', 'string', 'max:200'],
            'form.category_id' => ['required', 'exists:categories,id'],
            'form.character_name' => ['nullable', 'string', 'max:100'],
            'form.estimated_duration' => ['nullable', 'integer', 'min:1', 'max:600'],
            'form.priority' => ['required', Rule::enum(Priority::class)],
            'form.status' => $converted
                ? ['required']
                : ['required', Rule::in(['new', 'selected', 'rejected'])],
        ];

        foreach (['description', 'hook', 'conflict', 'key_fact', 'punchline', 'notes'] as $field) {
            $rules["form.{$field}"] = ['nullable', 'string', 'max:5000'];
        }

        $data = $this->validate($rules)['form'];
        $data = array_map(fn ($value) => $value === '' ? null : $value, $data);

        if ($converted) {
            unset($data['status']);
        }

        DB::transaction(function () use ($idea, $data, $logger) {
            $isNew = ! $idea->exists;
            $idea->fill($data);

            if ($isNew) {
                $idea->created_by = auth()->id();
            }

            $idea->save();
            $logger->log($isNew ? 'idea.created' : 'idea.updated',
                ($isNew ? 'Membuat' : 'Mengubah')." ide \"{$idea->title}\"", $idea);
        });

        $this->showForm = false;
        $this->dispatch('toast', message: 'Ide disimpan.');
    }

    public function delete(int $id, ActivityLogger $logger): void
    {
        Gate::authorize('edit-content');
        $idea = ContentIdea::findOrFail($id);

        if ($idea->status === IdeaStatus::Converted) {
            $this->dispatch('toast', message: 'Ide yang sudah jadi konten tidak bisa dihapus.');

            return;
        }

        DB::transaction(function () use ($idea, $logger) {
            $idea->delete();
            $logger->log('idea.deleted', "Menghapus ide \"{$idea->title}\"", $idea);
        });
        $this->dispatch('toast', message: 'Ide dihapus.');
    }

    public function convert(int $id, IdeaConversionService $service)
    {
        Gate::authorize('edit-content');

        try {
            $content = $service->convert(ContentIdea::findOrFail($id));
        } catch (DomainException $e) {
            $this->dispatch('toast', message: $e->getMessage());

            return null;
        }

        return $this->redirectRoute('contents.show', $content);
    }

    public function render(): View
    {
        $query = ContentIdea::with(['category', 'content'])
            ->when($this->search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('title', 'like', "%{$this->search}%")
                ->orWhere('hook', 'like', "%{$this->search}%")))
            ->when($this->filterCategory !== '', fn ($q) => $q->where('category_id', $this->filterCategory))
            ->when($this->filterStatus !== '', fn ($q) => $q->where('status', $this->filterStatus));

        match ($this->sort) {
            'oldest' => $query->oldest()->orderBy('id'),
            'priority' => $query->orderByDesc('priority')->latest()->orderByDesc('id'),
            default => $query->latest()->orderByDesc('id'),
        };

        return view('livewire.ideas.idea-bank', [
            'ideas' => $query->paginate(12),
            'categories' => Category::orderBy('name')->get(),
            'statuses' => IdeaStatus::cases(),
            'priorities' => Priority::cases(),
        ]);
    }
}
