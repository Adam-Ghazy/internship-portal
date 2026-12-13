@props(['variant' => 'default', 'size' => 'md', 'href' => null, 'full' => false])

@php
$classes = 'btn'
    . match ($variant) {
        'primary' => ' btn-primary',
        'danger' => ' btn-danger',
        'ghost' => ' btn-ghost',
        default => '',
    }
    . match ($size) {
        'sm' => ' btn-sm',
        'lg' => ' btn-lg',
        default => '',
    }
    . ($full ? ' btn-full' : '');
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['class' => $classes, 'type' => 'button']) }}>{{ $slot }}</button>
@endif
