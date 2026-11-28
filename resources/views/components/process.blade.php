<ol class="grid gap-px overflow-hidden rounded-2xl border border-border bg-border sm:grid-cols-2 lg:grid-cols-4">
    @foreach($site->process() as $step)
        <li class="relative bg-surface p-6 sm:p-7">
            <div class="flex items-center gap-3">
                <span class="grid size-8 place-items-center rounded-full border border-sage/30 bg-sage-tint font-display text-[15px] text-sage tabular">{{ $loop->iteration }}</span>
                @unless($loop->last)
                    <span aria-hidden="true" class="h-px flex-1 bg-[repeating-linear-gradient(90deg,var(--da-warm-border)_0_4px,transparent_4px_8px)]"></span>
                @endunless
            </div>
            <h3 class="mt-5 text-card-title">{{ $step['title'] }}</h3>
            <p class="mt-2 text-[15px] text-muted-foreground">{{ $step['text'] }}</p>
        </li>
    @endforeach
</ol>
