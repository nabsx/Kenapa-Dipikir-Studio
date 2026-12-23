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
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('All Contents')]
class ContentIndex extends Component
{
    use ValidatesContent, WithPagination;

    #[Url(as: 'q', except: '')]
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

    /** Tautan "Buat Konten" di header membuka form langsung (?buat=1). */
    public function mount(): void
    {
        if (request()->boolean('buat') && Gate::allows('edit-content')) {
            $this->create();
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

    public function resetFilters(): void
    {
        $this->reset('search', 'filterCategory', 'filterStatus');
        $this->resetPage();
    }

    public function render(): View
    {
        // Pencarian + kategori berlaku untuk daftar dan hitungan chip status; status hanya untuk daftar.
        $scoped = fn () => Content::query()
            ->when($this->search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('title', 'like', "%{$this->search}%")
                ->orWhere('content_code', 'like', "%{$this->search}%")))
            ->when($this->filterCategory !== '', fn ($q) => $q->where('category_id', $this->filterCategory));

        $statusCounts = $scoped()->toBase()->whereNull('deleted_at')
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('livewire.contents.content-index', [
            'statusCounts' => $statusCounts,
            'allCount' => (int) $statusCounts->sum(),
            'contents' => $scoped()->with('category')
                ->when($this->filterStatus !== '', fn ($q) => $q->where('status', $this->filterStatus))
                ->latest()->orderByDesc('id')->paginate(12),
            'categories' => Category::orderBy('name')->get(),
            'statuses' => ContentStatus::cases(),
            'platforms' => Platform::cases(),
            'priorities' => Priority::cases(),
        ]);
    }
}
