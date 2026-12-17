{{-- Компонент: многострочное поле с подписью и ошибкой. --}}
@props([
    'name',
    'label',
    'value' => null,
    'required' => false,
    'hint' => null,
    'rows' => 5,
])
@php
    $id = 'f-'.$name;
    $hasError = $errors->has($name);
    $describedBy = trim(($hint ? $id.'-hint ' : '').($hasError ? $id.'-error' : ''));
@endphp
<div class="field">
    <label for="{{ $id }}">{{ $label }}@if ($required) <span class="req" aria-hidden="true">*</span>@endif</label>
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}"
              @if ($required) required @endif
              @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
              @if ($hasError) aria-invalid="true" @endif
              {{ $attributes }}>{{ old($name, $value) }}</textarea>
    @if ($hint)
        <p class="hint" id="{{ $id }}-hint">{{ $hint }}</p>
    @endif
    @if ($hasError)
        <p class="error" id="{{ $id }}-error">{{ $errors->first($name) }}</p>
    @endif
</div>
