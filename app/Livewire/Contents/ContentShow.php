<?php

namespace App\Livewire\Contents;

use App\Enums\Platform;
use App\Enums\Priority;
use App\Models\Category;
use App\Models\Content;
use App\Services\ContentService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Detail Konten')]
class ContentShow extends Component
{
    use ValidatesContent, WithPagination;

    public Content $content;

    #[Url]
    public string $tab = 'overview';

    public array $form = [];

    public function mount(Content $content): void
    {
        $this->content = $content;
        $this->form = $this->contentForm($content);
    }

    #[On('content-changed')]
    public function refreshContent(): void
    {
        $this->content->refresh();
    }

    public function save(ContentService $service): void
    {
        Gate::authorize('edit-content');
        $service->update($this->content, $this->validatedContent());
        $this->dispatch('toast', message: 'Konten disimpan.');
    }

    public function delete(ContentService $service)
    {
        Gate::authorize('delete-content');
        $service->delete($this->content);

        return $this->redirectRoute('contents.index');
    }

    public function render(): View
    {
        return view('livewire.contents.content-show', [
            'categories' => Category::orderBy('name')->get(),
            'platforms' => Platform::cases(),
            'priorities' => Priority::cases(),
            'activities' => $this->tab === 'activity'
                ? $this->content->activities()->with('user')->latest('created_at')->orderByDesc('id')->paginate(15)
                : null,
        ]);
    }
}
