@props(['title', 'level' => 'h2'])
<div {{ $attributes->merge(['class' => 'grid gap-5 lg:grid-cols-12 lg:gap-8']) }}>
    <{{ $level }} class="text-section max-w-[20ch] lg:col-span-5">{{ $title }}</{{ $level }}>
    @if(trim($slot))
        <div class="max-w-[60ch] space-y-4 text-[16px] text-muted-foreground lg:col-span-7 lg:pt-2 [&_strong]:font-semibold [&_strong]:text-foreground">
            {{ $slot }}
        </div>
    @endif
</div>
