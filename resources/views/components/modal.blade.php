@props(['title'])

<div class="fixed inset-0 z-20 overflow-y-auto bg-navy/60 p-4" role="dialog" aria-modal="true" aria-label="{{ $title }}">
    <div class="card mx-auto max-w-2xl">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-lg font-semibold">{{ $title }}</h2>
            <button type="button" wire:click="$set('showForm', false)" aria-label="Tutup">&#10005;</button>
        </div>
        {{ $slot }}
    </div>
</div>
