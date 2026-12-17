<?php

namespace App\Livewire\Production;

use App\Enums\TaskStatus;
use App\Models\Content;
use App\Models\ProductionTask;
use App\Models\User;
use App\Services\ProductionTaskService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class TaskList extends Component
{
    #[Locked]
    public int $contentId;

    #[Locked]
    public ?int $editingId = null;

    public array $form = ['title' => '', 'assigned_to' => '', 'due_at' => ''];

    public function mount(int $contentId): void
    {
        $this->contentId = $contentId;
    }

    public function editTask(int $id): void
    {
        Gate::authorize('edit-content');
        $task = ProductionTask::where('content_id', $this->contentId)->findOrFail($id);
        $this->resetValidation();
        $this->editingId = $task->id;
        $this->form = [
            'title' => $task->title,
            'assigned_to' => (string) ($task->assigned_to ?? ''),
            'due_at' => $task->due_at?->timezone('Asia/Jakarta')->format('Y-m-d') ?? '',
        ];
    }

    public function cancelEdit(): void
    {
        $this->editingId = null;
        $this->form = ['title' => '', 'assigned_to' => '', 'due_at' => ''];
        $this->resetValidation();
    }

    public function saveTask(ProductionTaskService $service): void
    {
        Gate::authorize('edit-content');
        $data = $this->validate([
            'form.title' => ['required', 'string', 'max:200'],
            'form.assigned_to' => ['nullable', Rule::exists('users', 'id')->where('is_active', true)],
            'form.due_at' => ['nullable', 'date'],
        ])['form'];

        $data = array_map(fn ($value) => $value === '' ? null : $value, $data);

        if ($data['due_at']) {
            $data['due_at'] = Carbon::parse($data['due_at'], 'Asia/Jakarta')->endOfDay()->utc();
        }

        if ($this->editingId) {
            $service->update(ProductionTask::where('content_id', $this->contentId)->findOrFail($this->editingId), $data);
        } else {
            $service->create(Content::findOrFail($this->contentId), $data);
        }

        $this->cancelEdit();
        $this->dispatch('toast', message: 'Tugas disimpan.');
    }

    public function setTaskStatus(int $id, string $status, ProductionTaskService $service): void
    {
        Gate::authorize('edit-content');
        $target = TaskStatus::tryFrom($status);

        if ($target) {
            $service->setStatus(ProductionTask::where('content_id', $this->contentId)->findOrFail($id), $target);
        }
    }

    public function removeTask(int $id, ProductionTaskService $service): void
    {
        Gate::authorize('edit-content');
        $service->delete(ProductionTask::where('content_id', $this->contentId)->findOrFail($id));
        $this->dispatch('toast', message: 'Tugas dihapus.');
    }

    public function render(): View
    {
        $tasks = ProductionTask::with('assignee:id,name')->where('content_id', $this->contentId)
            ->orderBy('position')->orderBy('id')->get();

        return view('livewire.production.task-list', [
            'tasks' => $tasks,
            'percent' => ProductionTask::percent($tasks->where('status', TaskStatus::Done)->count(), $tasks->count()),
            'statuses' => TaskStatus::cases(),
            'assignees' => User::where('is_active', true)
                ->whereHas('roles', fn ($q) => $q->whereIn('slug', ['owner', 'editor']))->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
