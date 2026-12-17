@props(['url', 'kind', 'name'])

<div wire:ignore>
    @if ($kind === 'image')
        <img src="{{ $url }}" alt="{{ $name }}" loading="lazy" class="h-32 w-full rounded-lg object-cover">
    @elseif ($kind === 'audio')
        <audio controls preload="none" class="w-full" src="{{ $url }}"></audio>
    @elseif ($kind === 'video')
        <video controls preload="none" class="max-h-48 w-full rounded-lg bg-navy" src="{{ $url }}"></video>
    @else
        <a class="text-sm underline" href="{{ $url }}" target="_blank" rel="noopener">Buka file</a>
    @endif
</div>
