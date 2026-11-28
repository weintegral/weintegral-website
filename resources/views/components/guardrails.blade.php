<ul class="grid gap-x-8 gap-y-10 sm:grid-cols-2 lg:grid-cols-4">
    @foreach($site->guardrails() as $item)
        <li class="border-t border-foreground/80 pt-5">
            <x-icon :name="$item['icon']" class="size-5 text-sage"/>
            <h3 class="mt-4 font-display text-[1.25rem] leading-snug tracking-[-0.01em]">{{ $item['title'] }}</h3>
            <p class="mt-2 text-[15px] text-muted-foreground">{{ $item['text'] }}</p>
        </li>
    @endforeach
</ul>
