@props(['route', 'match' => null])

<a href="{{ route($route) }}"
   @class([
       'block rounded-lg px-3 py-2',
       'bg-curiosity font-semibold text-navy' => request()->routeIs($match ?? $route),
       'hover:bg-white/10' => ! request()->routeIs($match ?? $route),
   ])>{{ $slot }}</a>
