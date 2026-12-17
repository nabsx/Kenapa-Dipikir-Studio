<?php

namespace App\Livewire\Settings;

use App\Enums\ChecklistType;
use App\Models\QcChecklistTemplate;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Checklist QC')]
class QcChecklistManager extends Component
{
    #[Locked]
    public ?int $editingId = null;

    public string $type = 'technical';

    public string $item = '';

    public bool $is_active = true;

    public function editItem(int $id): void
    {
        Gate::authorize('manage-settings');
        $row = QcChecklistTemplate::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $row->id;
        $this->type = $row->type->value;
        $this->item = $row->item;
        $this->is_active = $row->is_active;
    }

    public function cancelEdit(): void
    {
        $this->reset(['editingId', 'item']);
        $this->type = 'technical';
        $this->is_active = true;
        $this->resetValidation();
    }

    public function saveItem(): void
    {
        Gate::authorize('manage-settings');
        $data = $this->validate([
            'type' => ['required', Rule::enum(ChecklistType::class)],
            'item' => ['required', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);
        $data['item'] = trim($data['item']);

        if ($this->editingId) {
            $row = QcChecklistTemplate::findOrFail($this->editingId);
            $row->fill($data);

            if ($row->isDirty('type')) {
                $row->sort_order = (int) QcChecklistTemplate::where('type', $data['type'])->max('sort_order') + 1;
            }

            $row->save();
        } else {
            QcChecklistTemplate::create($data + ['sort_order' => (int) QcChecklistTemplate::where('type', $data['type'])->max('sort_order') + 1]);
        }

        $this->cancelEdit();
        $this->dispatch('toast', message: 'Item checklist disimpan. Review yang sedang berjalan tidak berubah.');
    }

    public function toggleActive(int $id): void
    {
        Gate::authorize('manage-settings');
        $row = QcChecklistTemplate::findOrFail($id);
        $row->update(['is_active' => ! $row->is_active]);
    }

    /** @param -1|1 $direction -1 naik, 1 turun */
    public function shiftItem(int $id, int $direction): void
    {
        Gate::authorize('manage-settings');

        DB::transaction(function () use ($id, $direction) {
            $row = QcChecklistTemplate::findOrFail($id);
            $ids = QcChecklistTemplate::where('type', $row->type->value)->orderBy('sort_order')->orderBy('id')
                ->lockForUpdate()->pluck('id')->all();
            $index = array_search($row->id, $ids, true);
            $swap = $index + ($direction < 0 ? -1 : 1);

            if ($index === false || ! isset($ids[$swap])) {
                return;
            }

            [$ids[$index], $ids[$swap]] = [$ids[$swap], $ids[$index]];

            foreach ($ids as $position => $itemId) {
                QcChecklistTemplate::whereKey($itemId)->update(['sort_order' => $position + 1]);
            }
        });
    }

    public function deleteItem(int $id): void
    {
        Gate::authorize('manage-settings');
        QcChecklistTemplate::findOrFail($id)->delete();
        $this->cancelEdit();
        $this->dispatch('toast', message: 'Item dihapus. Riwayat QC lama tetap utuh.');
    }

    public function render(): View
    {
        return view('livewire.settings.qc-checklist-manager', [
            'groups' => QcChecklistTemplate::orderBy('sort_order')->orderBy('id')->get()->groupBy(fn ($r) => $r->type->value),
            'types' => ChecklistType::cases(),
        ]);
    }
}
