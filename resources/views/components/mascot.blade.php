@props([
    'src',
    'label' => 'Maskot burung hantu PIPAS',
])

<img
    {{ $attributes->merge(['class' => 'object-contain']) }}
    src="{{ asset('images/mascots/' . $src) }}"
    alt="{{ $label }}"
>
