@props(['title'])

<div class="fixed inset-0 z-50 overflow-y-auto bg-navy/60 p-4 backdrop-blur-sm sm:py-10" role="dialog" aria-modal="true" aria-label="{{ $title }}"
     x-data x-on:keydown.escape.window="$wire.set('showForm', false)">
    <div class="card mx-auto max-w-2xl shadow-xl">
        <div class="mb-4 flex items-center justify-between gap-3">
            <h2 class="text-lg font-semibold">{{ $title }}</h2>
            <button type="button" class="rounded-lg p-1.5 text-navy/60 hover:bg-navy/5 hover:text-navy" wire:click="$set('showForm', false)" aria-label="Tutup">&#10005;</button>
        </div>
        {{ $slot }}
    </div>
</div>
