@props([
    'padded' => true,
])

<div {{ $attributes->merge(['class' => 'rl-card'.($padded ? ' p-6' : '')]) }}>
    {{ $slot }}
</div>
