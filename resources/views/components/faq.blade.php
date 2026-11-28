@props(['items'])
<x-island name="Faq" :props="['items' => $items]">
    <div class="border-t border-border">
        @foreach($items as $item)
            <details class="border-b border-border py-5">
                <summary class="cursor-pointer font-display text-[1.25rem] text-foreground">{{ $item['q'] }}</summary>
                <p class="mt-3 max-w-[62ch] text-[15px] text-muted-foreground">{{ $item['a'] }}</p>
            </details>
        @endforeach
    </div>
</x-island>
