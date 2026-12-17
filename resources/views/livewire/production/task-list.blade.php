<div class="space-y-4">
    <div class="card space-y-2">
        <p class="text-sm">{{ $tasks->where('status', \App\Enums\TaskStatus::Done)->count() }} dari {{ $tasks->count() }} tugas selesai ({{ $percent }}%)</p>
        <div class="h-3 rounded bg-cream"><div class="h-3 rounded bg-teal" style="width: {{ $percent }}%"></div></div>
    </div>

    @can('edit-content')
        <form wire:submit="saveTask" class="card grid gap-3 md:grid-cols-4">
            <div class="md:col-span-2">
                <x-field label="Tugas" name="form.title"><input class="input" wire:model="form.title"></x-field>
            </div>
            <x-field label="Penanggung jawab" name="form.assigned_to">
                <select class="input" wire:model="form.assigned_to">
                    <option value="">Belum ditentukan</option>
                    @foreach ($assignees as $user)<option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach
                </select>
            </x-field>
            <x-field label="Tenggat" name="form.due_at"><input class="input" type="date" wire:model="form.due_at"></x-field>
            <div class="flex items-center gap-3 md:col-span-4">
                <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="saveTask">{{ $editingId ? 'Simpan tugas' : 'Tambah tugas' }}</button>
                @if ($editingId)<button type="button" class="underline" wire:click="cancelEdit">Batal</button>@endif
            </div>
        </form>
    @endcan

    <div class="card">
        <ul class="divide-y divide-navy/10 text-sm">
            @forelse ($tasks as $task)
                <li class="flex flex-wrap items-center justify-between gap-3 py-2" wire:key="task-{{ $task->id }}">
                    <div>
                        <p @class(['font-medium', 'line-through' => $task->status === \App\Enums\TaskStatus::Done])>{{ $task->title }}</p>
                        <p class="text-xs">{{ $task->assignee?->name ?? 'Belum ditentukan' }}{{ $task->due_at ? ' · tenggat '.$task->due_at->timezone('Asia/Jakarta')->format('d M Y') : '' }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        @can('edit-content')
                            <select class="input w-auto" aria-label="Status tugas" wire:change="setTaskStatus({{ $task->id }}, $event.target.value)">
                                @foreach ($statuses as $status)<option value="{{ $status->value }}" @selected($task->status === $status)>{{ $status->label() }}</option>@endforeach
                            </select>
                            <button type="button" class="underline" wire:click="editTask({{ $task->id }})">Ubah</button>
                            <button type="button" class="text-red-700 underline" wire:click="removeTask({{ $task->id }})" wire:confirm="Hapus tugas ini?">Hapus</button>
                        @else
                            <span>{{ $task->status->label() }}</span>
                        @endcan
                    </div>
                </li>
            @empty
                <li class="py-4 text-center">Belum ada tugas produksi.</li>
            @endforelse
        </ul>
    </div>
</div>
