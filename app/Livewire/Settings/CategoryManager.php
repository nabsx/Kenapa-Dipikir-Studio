<?php

namespace App\Livewire\Settings;

use App\Models\Category;
use App\Models\Content;
use App\Models\ContentIdea;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Kategori')]
class CategoryManager extends Component
{
    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public bool $is_active = true;

    public function edit(int $id): void
    {
        Gate::authorize('manage-settings');
        $category = Category::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->is_active = $category->is_active;
    }

    public function cancel(): void
    {
        $this->reset();
        $this->resetValidation();
    }

    public function save(): void
    {
        Gate::authorize('manage-settings');
        $data = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'is_active' => ['boolean'],
        ]);
        $slug = Str::slug($data['name']);

        $taken = Category::where('slug', $slug)
            ->when($this->editingId, fn ($query) => $query->whereKeyNot($this->editingId))
            ->exists();

        if ($slug === '' || $taken) {
            throw ValidationException::withMessages(['name' => 'Nama kategori tidak valid atau sudah dipakai.']);
        }

        Category::updateOrCreate(['id' => $this->editingId], $data + ['slug' => $slug]);
        $this->cancel();
        $this->dispatch('toast', message: 'Kategori disimpan.');
    }

    public function delete(int $id): void
    {
        Gate::authorize('manage-settings');
        $category = Category::findOrFail($id);
        $used = ContentIdea::withTrashed()->where('category_id', $category->id)->exists()
            || Content::withTrashed()->where('category_id', $category->id)->exists();

        if ($used) {
            $this->dispatch('toast', message: 'Kategori sudah dipakai. Nonaktifkan saja.');

            return;
        }

        $category->delete();
        $this->cancel();
        $this->dispatch('toast', message: 'Kategori dihapus.');
    }

    public function render(): View
    {
        return view('livewire.settings.category-manager', [
            'categories' => Category::orderBy('name')->get(),
        ]);
    }
}
