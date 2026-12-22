@props(['route', 'match' => null, 'icon' => null, 'badge' => null])

@php $active = request()->routeIs($match ?? $route); @endphp

<a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
   @class([
       'group relative flex items-center gap-3 rounded px-3 py-2 text-sm transition-colors',
       'bg-side-hi font-semibold text-white' => $active,
       'text-side-text hover:bg-side-hi/60 hover:text-white' => ! $active,
   ])>
    @if ($active)<span class="absolute inset-y-1.5 left-0 w-1 rounded-r bg-accent" aria-hidden="true"></span>@endif
    @if ($icon)<x-icon :name="$icon" @class(['h-[18px] w-[18px]', 'text-accent' => $active, 'text-side-text group-hover:text-white' => ! $active]) />@endif
    <span class="flex-1 truncate">{{ $slot }}</span>
    @if ($badge)<span class="rounded-full bg-warn-bg px-2 font-mono text-xs leading-5 text-warn-text" aria-label="{{ $badge }} menunggu">{{ $badge }}</span>@endif
</a>
