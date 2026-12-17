<x-field label="Judul" name="form.title"><input class="input" wire:model="form.title"></x-field>
<x-field label="Kategori" name="form.category_id">
    <select class="input" wire:model="form.category_id">
        <option value="">Pilih kategori</option>
        @foreach ($categories as $category)
            @if ($category->is_active || (string) $category->id === $form['category_id'])
                <option value="{{ $category->id }}">{{ $category->name }}</option>
            @endif
        @endforeach
    </select>
</x-field>
<x-field label="Hook" name="form.hook"><textarea class="input" rows="2" wire:model="form.hook"></textarea></x-field>
<x-field label="Deskripsi" name="form.description"><textarea class="input" rows="3" wire:model="form.description"></textarea></x-field>
<div class="grid gap-3 sm:grid-cols-2">
    <x-field label="Platform" name="form.target_platform">
        <select class="input" wire:model="form.target_platform">
            @foreach ($platforms as $platform)<option value="{{ $platform->value }}">{{ $platform->label() }}</option>@endforeach
        </select>
    </x-field>
    <x-field label="Target durasi (detik)" name="form.target_duration"><input class="input" type="number" min="1" wire:model="form.target_duration"></x-field>
    <x-field label="Prioritas" name="form.priority">
        <select class="input" wire:model="form.priority">
            @foreach ($priorities as $priority)<option value="{{ $priority->value }}">{{ $priority->label() }}</option>@endforeach
        </select>
    </x-field>
    <x-field label="Deadline (WIB)" name="form.deadline_at"><input class="input" type="datetime-local" wire:model="form.deadline_at"></x-field>
</div>
<x-field label="Catatan" name="form.notes"><textarea class="input" rows="2" wire:model="form.notes"></textarea></x-field>
