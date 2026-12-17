<?php

namespace App\Livewire\Production;

use App\Enums\ContentStatus;
use App\Models\Category;
use App\Models\Content;
use App\Services\ContentWorkflowService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Production Board')]
class ProductionBoard extends Component
{
    private const CARDS_PER_COLUMN = 25;

    public string $search = '';

    public string $filterCategory = '';

    /**
     * Handler wire:sort dengan grup: ($item, $position, $group).
     * Livewire tidak selalu mengirim $group (mis. saat kartu hanya diurutkan ulang di kolom yang sama);
     * jika kosong, dipakai kolom kartu saat ini.
     */
    public function sortCard($item, $position, $group = null): void
    {
        Gate::authorize('edit-content');
        $id = (int) $item;
        $status = ($group !== null && $group !== '')
            ? (string) $group
            : Content::findOrFail($id)->status->value;

        $this->applyPlacement($id, $status, (int) $position);
    }

    public function moveTo(int $id, string $status): void
    {
        Gate::authorize('edit-content');
        $this->applyPlacement($id, $status, PHP_INT_MAX);
    }

    private function applyPlacement(int $id, string $status, int $position): void
    {
        $target = ContentStatus::tryFrom($status);

        if (! $target) {
            return;
        }

        try {
            app(ContentWorkflowService::class)->place(Content::findOrFail($id), $target, $position, auth()->user());
        } catch (DomainException $e) {
            $this->dispatch('toast', message: $e->getMessage());
        }
    }

    public function render(): View
    {
        $workflow = app(ContentWorkflowService::class);
        $user = auth()->user();
        $canEdit = Gate::allows('edit-content');
        $filtered = $this->search !== '' || $this->filterCategory !== '';

        $base = fn () => Content::query()
            ->when($this->search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('title', 'like', "%{$this->search}%")
                ->orWhere('content_code', 'like', "%{$this->search}%")))
            ->when($this->filterCategory !== '', fn ($q) => $q->where('category_id', $this->filterCategory));

        $totals = $base()->toBase()->whereNull('deleted_at')->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $columns = [];

        foreach (ContentStatus::cases() as $status) {
            $columns[] = [
                'status' => $status,
                'total' => (int) $totals->get($status->value, 0),
                'targets' => $canEdit ? $workflow->allowedTargets($status, $user) : [],
                'cards' => $base()->with('category:id,name')
                    ->withCount(['tasks', 'tasks as done_tasks_count' => fn ($q) => $q->where('status', 'done')])
                    ->where('status', $status->value)
                    ->orderBy('board_position')->orderBy('id')->limit(self::CARDS_PER_COLUMN)->get(),
            ];
        }

        return view('livewire.production.production-board', [
            'columns' => $columns,
            'categories' => Category::orderBy('name')->get(),
            'canEdit' => $canEdit,
            'canDrag' => $canEdit && ! $filtered,
            'limit' => self::CARDS_PER_COLUMN,
        ]);
    }
}
