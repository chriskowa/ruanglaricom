@props([
    'title',
    'subtitle' => null,
])

<header {{ $attributes->merge(['class' => 'flex flex-col md:flex-row md:items-end justify-between gap-4 border-b border-rl-border pb-6']) }}>
    <div class="max-w-2xl">
        <h1 class="rl-heading text-3xl sm:text-4xl text-rl-text">{{ $title }}</h1>
        @if($subtitle)
            <p class="text-sm sm:text-base text-rl-secondary mt-2 leading-relaxed">{{ $subtitle }}</p>
        @endif
    </div>
    @if(isset($actions))
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            {{ $actions }}
        </div>
    @endif
</header>
