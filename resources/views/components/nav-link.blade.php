@props(['route', 'match' => null, 'icon' => null])

<a href="{{ route($route) }}"
   @class([
       'flex items-center gap-3 rounded-lg px-3 py-2',
       'bg-curiosity font-semibold text-navy' => request()->routeIs($match ?? $route),
       'hover:bg-white/10' => ! request()->routeIs($match ?? $route),
   ])>
    @if ($icon)<x-icon :name="$icon" />@endif
    <span>{{ $slot }}</span>
</a>
