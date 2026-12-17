@props(['label', 'name'])

<div>
    <label class="block text-sm">{{ $label }}
        {{ $slot }}
    </label>
    @error($name) <p class="text-sm text-red-700">{{ $message }}</p> @enderror
</div>
