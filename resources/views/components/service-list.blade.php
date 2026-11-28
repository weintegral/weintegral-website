@props(['except' => null])
<ul class="border-t border-border">
    @foreach($site->services() as $slug => $service)
        @continue($slug === $except)
        <li class="border-b border-border">
            <a href="{{ $service['href'] }}" class="group grid grid-cols-[auto_1fr_auto] items-start gap-x-4 gap-y-1 py-6 transition-colors sm:grid-cols-[auto_minmax(0,18rem)_1fr_auto] sm:items-center sm:gap-x-8">
                <span class="grid size-10 place-items-center rounded-lg bg-sage-tint text-sage transition-colors duration-200 group-hover:bg-sage group-hover:text-white">
                    <x-icon :name="$service['icon']" class="size-5"/>
                </span>
                <span class="font-display text-[1.375rem] leading-tight tracking-[-0.01em] text-foreground transition-colors group-hover:text-sage">{{ $service['name'] }}</span>
                <span class="col-start-2 text-[15px] text-muted-foreground sm:col-start-auto">{{ $service['short'] }}</span>
                <x-icon name="arrow-up-right" class="col-start-3 row-start-1 size-5 text-warm-border transition-[color,transform] duration-200 ease-[var(--ease-out-expo)] group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-sage sm:col-start-auto sm:row-start-auto"/>
            </a>
        </li>
    @endforeach
</ul>
