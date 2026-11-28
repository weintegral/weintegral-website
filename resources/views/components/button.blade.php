@props(['href' => null, 'variant' => 'primary', 'size' => 'md', 'icon' => null])
@php
    $variants = [
        'primary' => 'bg-sage text-white hover:bg-sage-hover',
        'outline' => 'border border-border bg-surface text-foreground hover:bg-warm-hover',
        'ghost' => 'text-foreground hover:bg-warm-hover',
        'inverse' => 'bg-white text-sage-deep hover:bg-lime',
        'inverse-ghost' => 'text-on-sage ring-1 ring-white/30 hover:bg-white/10',
    ];
    $sizes = [
        'sm' => 'h-8 px-3 text-[13px]',
        'md' => 'h-9 px-4 text-[13.5px]',
        'lg' => 'h-11 px-5 text-[15px]',
    ];
    $classes = 'group/btn inline-flex shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-lg font-medium tracking-[-0.01em] transition-[color,background-color,box-shadow,transform] duration-150 ease-[var(--ease-standard)] active:translate-y-px focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sage '.$variants[$variant].' '.$sizes[$size];
@endphp
@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
        @if($icon)<x-icon :name="$icon" class="size-4 transition-transform duration-200 ease-[var(--ease-out-expo)] group-hover/btn:translate-x-0.5"/>@endif
    </a>
@else
    <button {{ $attributes->merge(['class' => $classes, 'type' => 'button']) }}>
        {{ $slot }}
        @if($icon)<x-icon :name="$icon" class="size-4"/>@endif
    </button>
@endif
