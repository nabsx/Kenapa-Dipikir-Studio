@props(['route'])

<a href="{{ route($route) }}"
   @class([
       'block rounded-lg px-3 py-2',
       'bg-curiosity font-semibold text-navy' => request()->routeIs($route),
       'hover:bg-white/10' => ! request()->routeIs($route),
   ])>{{ $slot }}</a>
