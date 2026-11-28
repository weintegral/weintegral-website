@props(['title', 'lede' => null, 'crumbs' => []])
<section class="border-b border-border">
    <div class="container-site pt-12 pb-14 sm:pt-16 sm:pb-20">
        @if(count($crumbs))
            <nav aria-label="Breadcrumb">
                <ol class="flex flex-wrap items-center gap-1.5 text-[13px] text-muted-foreground">
                    <li><a href="/" class="hover:text-sage">Home</a></li>
                    @foreach($crumbs as $label => $href)
                        <li aria-hidden="true" class="text-warm-border">/</li>
                        <li>
                            @if($loop->last)
                                <span aria-current="page" class="text-foreground">{{ $label }}</span>
                            @else
                                <a href="{{ $href }}" class="hover:text-sage">{{ $label }}</a>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif
        <div class="mt-6 grid gap-6 lg:grid-cols-12 lg:items-end">
            <h1 class="text-title max-w-[22ch] lg:col-span-7">{{ $title }}</h1>
            @if($lede)
                <p class="text-lede max-w-[52ch] lg:col-span-5">{{ $lede }}</p>
            @endif
        </div>
        {{ $slot }}
    </div>
</section>
