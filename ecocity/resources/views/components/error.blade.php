@props(['name', 'id' => null])
@error($name)
    <p class="error" id="{{ $id ?? 'f-'.$name.'-error' }}">{{ $message }}</p>
@enderror
