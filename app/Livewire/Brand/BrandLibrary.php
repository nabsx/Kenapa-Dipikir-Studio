<?php

namespace App\Livewire\Brand;

use App\Enums\BrandCategory;
use App\Models\BrandAsset;
use App\Services\ActivityLogger;
use App\Services\AssetStorageService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Brand Assets')]
class BrandLibrary extends Component
{
    use WithPagination;

    public string $filterCategory = '';

    #[Locked]
    public ?int $editingId = null;

    public string $editName = '';

    public string $editDescription = '';

    public function updatedFilterCategory(): void
    {
        $this->resetPage();
    }

    public function editBrand(int $id): void
    {
        Gate::authorize('manage-brand');
        $asset = BrandAsset::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $asset->id;
        $this->editName = $asset->name;
        $this->editDescription = $asset->description ?? '';
    }

    public function cancelBrand(): void
    {
        $this->reset('editingId', 'editName', 'editDescription');
        $this->resetValidation();
    }

    public function saveBrand(ActivityLogger $logger): void
    {
        Gate::authorize('manage-brand');
        $data = $this->validate([
            'editName' => ['required', 'string', 'max:150'],
            'editDescription' => ['nullable', 'string', 'max:2000'],
        ]);

        $asset = BrandAsset::findOrFail($this->editingId);
        $asset->update(['name' => $data['editName'], 'description' => $data['editDescription'] ?: null]);
        $logger->log('brand.updated', "Mengubah brand asset: {$asset->name}", $asset);
        $this->cancelBrand();
        $this->dispatch('toast', message: 'Brand asset disimpan.');
    }

    public function removeBrand(int $id, AssetStorageService $assets): void
    {
        Gate::authorize('manage-brand');
        $assets->deleteBrand(BrandAsset::findOrFail($id));
        $this->dispatch('toast', message: 'Brand asset dihapus.');
    }

    public function render(): View
    {
        return view('livewire.brand.brand-library', [
            'assets' => BrandAsset::when($this->filterCategory !== '', fn ($q) => $q->where('category', $this->filterCategory))
                ->latest()->orderByDesc('id')->paginate(12),
            'categories' => BrandCategory::cases(),
            'accept' => '.'.implode(',.', BrandCategory::extensions()),
            'maxMb' => (int) config('kdp.uploads.brand_mb'),
        ]);
    }
}
