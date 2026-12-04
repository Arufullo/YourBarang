@props(['name'])

@error($name)
    <p class="small text-danger mt-1 mb-0" id="{{ $name }}-error">{{ $message }}</p>
@enderror
