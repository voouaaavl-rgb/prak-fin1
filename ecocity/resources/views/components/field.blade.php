{{-- Компонент: поле ввода с подписью, подсказкой и ошибкой; сохраняет введённое значение через old(). --}}
@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'required' => false,
    'hint' => null,
    'id' => null,
])
@php
    $id = $id ?? 'f-'.str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $errorKey = str_replace(['[', ']'], ['.', ''], $name);
    $hasError = $errors->has($errorKey);
    $describedBy = trim(($hint ? $id.'-hint ' : '').($hasError ? $id.'-error' : ''));
    $current = $type === 'password' ? null : old($errorKey, $value);
@endphp
<div class="field">
    <label for="{{ $id }}">{{ $label }}@if ($required) <span class="req" aria-hidden="true">*</span>@endif</label>
    <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}"
           @if ($current !== null && $type !== 'file') value="{{ $current }}" @endif
           @if ($required) required @endif
           @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
           @if ($hasError) aria-invalid="true" @endif
           {{ $attributes }}>
    @if ($hint)
        <p class="hint" id="{{ $id }}-hint">{{ $hint }}</p>
    @endif
    @if ($hasError)
        <p class="error" id="{{ $id }}-error">{{ $errors->first($errorKey) }}</p>
    @endif
</div>
