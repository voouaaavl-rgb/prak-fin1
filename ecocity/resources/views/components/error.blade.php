{{-- Компонент: текст ошибки валидации для одного поля. --}}
@props(['name', 'id' => null])
@error($name)
    <p class="error" id="{{ $id ?? 'f-'.$name.'-error' }}">{{ $message }}</p>
@enderror
