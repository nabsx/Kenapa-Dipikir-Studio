<?php

namespace App\Livewire\Assets;

use App\Enums\AssetCategory;
use App\Models\Content;
use App\Models\ContentAsset;
use App\Models\Storyboard;
use App\Services\AssetStorageService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/** Dipakai sebagai halaman Asset Manager (semua konten) dan sebagai tab Assets (satu konten). */
#[Layout('layouts.app')]
#[Title('Asset Manager')]
class AssetList extends Component
{
    use WithPagination;

    #[Locked]
    public ?int $contentId = null;

    public string $search = '';

    public string $filterCategory = '';

    public string $filterContent = '';

    public function mount(?int $contentId = null): void
    {
        $this->contentId = $contentId;
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'filterCategory', 'filterContent'], true)) {
            $this->resetPage();
        }
    }

    private function findAsset(int $id): ContentAsset
    {
        return ContentAsset::when($this->contentId, fn ($q) => $q->where('content_id', $this->contentId))->findOrFail($id);
    }

    public function removeAsset(int $id, AssetStorageService $assets): void
    {
        Gate::authorize('edit-content');

        try {
            $assets->deleteAsset($this->findAsset($id));
        } catch (DomainException $e) {
            $this->dispatch('toast', message: $e->getMessage());

            return;
        }

        $this->dispatch('toast', message: 'Aset dihapus.');
    }

    public function markFinal(int $id, AssetStorageService $assets): void
    {
        $this->selectAsset($id, 'final', $assets);
    }

    public function markThumbnail(int $id, AssetStorageService $assets): void
    {
        $this->selectAsset($id, 'thumbnail', $assets);
    }

    private function selectAsset(int $id, string $slot, AssetStorageService $assets): void
    {
        Gate::authorize('edit-content');
        $asset = $this->findAsset($id);

        try {
            $assets->select(Content::findOrFail($asset->content_id), $asset, $slot);
        } catch (DomainException $e) {
            $this->dispatch('toast', message: $e->getMessage());

            return;
        }

        $this->dispatch('toast', message: 'Pilihan disimpan.');
    }

    public function render(): View
    {
        $content = $this->contentId ? Content::find($this->contentId) : null;

        $assets = ContentAsset::with(['content:id,content_code,title,final_asset_id,thumbnail_asset_id', 'scene:id,scene_number,scene_title', 'uploader:id,name'])
            ->when($this->contentId, fn ($q) => $q->where('content_id', $this->contentId))
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->when($this->filterCategory !== '', fn ($q) => $q->where('category', $this->filterCategory))
            ->when(! $this->contentId && $this->filterContent !== '', fn ($q) => $q->whereHas('content',
                fn ($c) => $c->where('content_code', 'like', "%{$this->filterContent}%")))
            ->latest()->orderByDesc('id')->paginate(12);

        return view('livewire.assets.asset-list', [
            'content' => $content,
            'assets' => $assets,
            'categories' => AssetCategory::cases(),
            'scenes' => $content ? Storyboard::where('content_id', $content->id)->orderBy('scene_number')->get(['id', 'scene_number', 'scene_title']) : collect(),
            'accept' => collect(AssetCategory::cases())->mapWithKeys(fn ($c) => [$c->value => '.'.implode(',.', $c->extensions())])->all(),
            'limits' => collect(AssetCategory::cases())->mapWithKeys(fn ($c) => [$c->value => $c->maxMb()])->all(),
        ]);
    }
}
