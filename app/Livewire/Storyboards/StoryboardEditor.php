<?php

namespace App\Livewire\Storyboards;

use App\Enums\SceneStatus;
use App\Models\Content;
use App\Models\Storyboard;
use App\Services\StoryboardService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class StoryboardEditor extends Component
{
    #[Locked]
    public int $contentId;

    #[Locked]
    public ?int $editingId = null;

    public bool $showForm = false;

    public bool $previewMode = false;

    public array $form = [];

    public function mount(int $contentId): void
    {
        $this->contentId = $contentId;
    }

    private function sceneContent(): Content
    {
        return Content::findOrFail($this->contentId);
    }

    private function blankScene(): array
    {
        return [
            'scene_title' => '', 'narration' => '', 'visual_description' => '', 'image_prompt' => '',
            'animation_prompt' => '', 'camera_direction' => '', 'duration' => '', 'status' => 'draft',
        ];
    }

    public function addScene(): void
    {
        Gate::authorize('edit-content');
        $this->resetValidation();
        $this->editingId = null;
        $this->form = $this->blankScene();
        $this->showForm = true;
    }

    public function editScene(int $id): void
    {
        Gate::authorize('edit-content');
        $scene = Storyboard::where('content_id', $this->contentId)->findOrFail($id);
        $this->resetValidation();
        $this->editingId = $scene->id;
        $this->form = collect($this->blankScene())
            ->map(fn ($default, $key) => (string) ($scene->getRawOriginal($key) ?? ''))
            ->all();
        $this->showForm = true;
    }

    public function saveScene(StoryboardService $service): void
    {
        Gate::authorize('edit-content');
        $rules = [
            'form.scene_title' => ['required', 'string', 'max:200'],
            'form.duration' => ['nullable', 'integer', 'min:1', 'max:600'],
            'form.status' => ['required', Rule::enum(SceneStatus::class)],
        ];

        foreach (['narration', 'visual_description', 'image_prompt', 'animation_prompt', 'camera_direction'] as $field) {
            $rules["form.{$field}"] = ['nullable', 'string', 'max:10000'];
        }

        $data = array_map(fn ($value) => $value === '' ? null : $value, $this->validate($rules)['form']);

        if ($this->editingId) {
            $service->update(Storyboard::where('content_id', $this->contentId)->findOrFail($this->editingId), $data);
        } else {
            $service->add($this->sceneContent(), $data);
        }

        $this->showForm = false;
        $this->dispatch('toast', message: 'Scene disimpan.');
    }

    public function deleteScene(int $id, StoryboardService $service): void
    {
        Gate::authorize('edit-content');
        $service->delete(Storyboard::where('content_id', $this->contentId)->findOrFail($id));
        $this->dispatch('toast', message: 'Scene dihapus.');
    }

    public function duplicateScene(int $id, StoryboardService $service): void
    {
        Gate::authorize('edit-content');
        $service->duplicate(Storyboard::where('content_id', $this->contentId)->findOrFail($id));
        $this->dispatch('toast', message: 'Scene diduplikasi.');
    }

    /** Handler wire:sort: ($item, $position). */
    public function sortScenes($item, $position, StoryboardService $service): void
    {
        Gate::authorize('edit-content');
        $service->move($this->sceneContent(), (int) $item, (int) $position);
    }

    public function moveScene(int $id, int $delta, StoryboardService $service): void
    {
        Gate::authorize('edit-content');
        $service->moveBy($this->sceneContent(), $id, $delta);
    }

    public function togglePreview(): void
    {
        $this->previewMode = ! $this->previewMode;
    }

    public function render(): View
    {
        $content = $this->sceneContent();
        $scenes = $content->storyboards()->get();

        return view('livewire.storyboards.storyboard-editor', [
            'content' => $content,
            'scenes' => $scenes,
            'totalDuration' => (int) $scenes->sum('duration'),
            'statuses' => SceneStatus::cases(),
        ]);
    }
}
