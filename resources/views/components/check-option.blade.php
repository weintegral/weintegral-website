{{--
    One boxed checkbox choice: a bordered row with the checkbox pinned to the
    title's first line, so long descriptions wrap without moving it. The box
    turns sage when checked. Use inside a <fieldset>.
--}}
@props(['name', 'value', 'checked' => false, 'title', 'description' => null, 'code' => false])

<label {{ $attributes->class('flex cursor-pointer items-start gap-3 rounded-xl border border-border bg-surface px-4 py-3 text-[14px] text-foreground transition-colors hover:bg-warm-hover has-[:checked]:border-sage has-[:checked]:bg-sage/5 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-sage/30') }}>
    <input type="checkbox" name="{{ $name }}" value="{{ $value }}" @checked($checked) class="mt-[3px] size-4 shrink-0 rounded border-border accent-sage">
    <span class="min-w-0">
        @if($code)
            <code class="block">{{ $title }}</code>
        @else
            <span class="block font-medium">{{ $title }}</span>
        @endif
        @if(filled($description))
            <span class="mt-0.5 block text-[13.5px] leading-snug text-muted-foreground">{{ $description }}</span>
        @endif
    </span>
</label>
