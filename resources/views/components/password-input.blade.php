@props([
    'name',
    'id' => null,
    'placeholder' => '••••••••',
    'required' => true,
    'autocomplete' => 'off',
])
@php
    $inputId = $id ?? $name;
@endphp
<div class="relative" data-password-wrapper>
    <input
        id="{{ $inputId }}"
        name="{{ $name }}"
        type="password"
        @if($required) required @endif
        autocomplete="{{ $autocomplete }}"
        placeholder="{{ $placeholder }}"
        {{ $attributes->merge(['class' => 'input pr-10']) }}
    >
    <button
        type="button"
        data-password-toggle
        aria-controls="{{ $inputId }}"
        aria-pressed="false"
        aria-label="Tampilkan kata sandi"
        title="Tampilkan kata sandi"
        class="absolute inset-y-0 right-0 flex cursor-pointer items-center px-3 text-muted transition-colors hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
    >
        <x-icon name="eye" class="size-4" data-password-icon="show" />
        <x-icon name="eye-off" class="hidden size-4" data-password-icon="hide" />
    </button>
</div>
