<div class="grid gap-4 lg:grid-cols-3">
    <form wire:submit="save" class="card space-y-3 lg:col-span-2">
        <p class="text-sm">
            {{ $current ? 'v'.$current->version.' · '.$status->label() : 'Naskah baru' }}
            · {{ $words }} kata · sekitar {{ $seconds }} detik
        </p>
        <fieldset class="space-y-3" @cannot('edit-content') disabled @endcannot>
            <x-field label="Judul" name="title"><input class="input" wire:model="title"></x-field>
            <x-field label="Hook" name="hookText"><textarea class="input" rows="2" wire:model="hookText"></textarea></x-field>
            <x-field label="Gaya suara" name="voiceStyle"><input class="input" wire:model="voiceStyle"></x-field>
            <x-field :label="$scriptLabel" name="scriptText">
                <textarea class="input font-mono" rows="14" wire:model.live.debounce.2000ms="scriptText"></textarea>
            </x-field>
        </fieldset>
        <p class="text-sm" role="status">{{ $notice }}</p>
        <div class="flex flex-wrap items-center gap-3">
            @can('edit-content')
                <button type="submit" class="btn" wire:loading.attr="disabled">Simpan</button>
                @if (! $current || $status === $ScriptStatus::Draft)
                    <button type="button" class="underline" wire:click="submitForReview">Kirim untuk review</button>
                @endif
            @endcan
            @can('approve-script')
                @if ($status === $ScriptStatus::Review)
                    <button type="button" class="btn" wire:click="approveScript">Approve</button>
                    <button type="button" class="underline" wire:click="returnToDraft">Kembalikan ke draft</button>
                @endif
            @endcan
            <button type="button" class="underline" x-data="{ copied: false }"
                x-on:click="navigator.clipboard.writeText($wire.scriptText).then(() => { copied = true; setTimeout(() => copied = false, 2000) })"
                x-text="copied ? 'Tersalin' : 'Salin naskah'">Salin naskah</button>
        </div>
    </form>

    <div class="card space-y-3 text-sm">
        <h3 class="font-semibold">Riwayat versi</h3>
        @forelse ($versions as $version)
            <div wire:key="version-{{ $version->id }}" class="border-t border-navy/10 pt-2">
                v{{ $version->version }} · {{ $version->status->label() }}<br>
                {{ $version->creator?->name ?? '-' }} · {{ $version->updated_at->timezone('Asia/Jakarta')->format('d M H:i') }}
                @can('edit-content')
                    <button type="button" class="ml-2 underline" wire:click="loadVersion({{ $version->id }})">Muat</button>
                @endcan
            </div>
        @empty
            <p>Belum ada versi.</p>
        @endforelse

        @if ($versions->count() > 1)
            <h3 class="pt-3 font-semibold">Bandingkan</h3>
            @foreach (['compareFrom' => 'Dari', 'compareTo' => 'Ke'] as $model => $label)
                <label class="block">{{ $label }}
                    <select class="input" wire:model.live="{{ $model }}">
                        <option value="">Pilih versi</option>
                        @foreach ($versions as $version)<option value="{{ $version->id }}">v{{ $version->version }}</option>@endforeach
                    </select>
                </label>
            @endforeach
        @endif
    </div>

    @if ($diff !== null)
        <div class="card space-y-1 text-sm lg:col-span-3">
            @foreach ($diff as $line)
                <p @class(['bg-teal/30' => $line['type'] === 'added', 'bg-red-100 line-through' => $line['type'] === 'removed'])>{{ $line['text'] }}</p>
            @endforeach
        </div>
    @endif
</div>
