@props(['variant' => 'default'])

@php
$map = [
    'default' => 'tag',
    'neutral' => 'tag tag-neutral',
    'green' => 'tag tag-green',
    'warning' => 'tag tag-warning',
    'info' => 'tag tag-info',
    'primary' => 'tag tag-primary',
];
@endphp

<span {{ $attributes->merge(['class' => $map[$variant] ?? 'tag']) }}>{{ $slot }}</span>
