@props(['title', 'lede' => null])
<section class="border-b border-border">
    <div class="container-site py-16 sm:py-24">
        <div class="mx-auto w-full max-w-md rounded-2xl border border-border bg-surface p-6 sm:p-8">
            <h1 class="font-sans text-[22px] font-semibold tracking-[-0.01em] text-foreground">{{ $title }}</h1>
            @if($lede)
                <p class="mt-2 text-[14.5px] text-muted-foreground">{{ $lede }}</p>
            @endif

            @if(session('status') && session('status') !== 'verification-link-sent')
                <p role="status" class="mt-5 rounded-lg border border-border bg-muted px-3 py-2 text-[14px] text-foreground">{{ session('status') }}</p>
            @endif

            <div class="mt-6">
                {{ $slot }}
            </div>
        </div>
    </div>
</section>
