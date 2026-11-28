@props([
    'title' => 'Bring us one process that eats your week.',
    'text' => 'A 30-minute call is usually enough to tell whether it is a good fit for automation, and what it would take to build.',
])
<section class="py-20 sm:py-24">
    <div class="container-site">
        <div class="relative overflow-hidden rounded-2xl bg-sage px-6 py-12 text-on-sage sm:px-12 sm:py-16">
            <svg class="pointer-events-none absolute -right-10 -bottom-24 h-[26rem] w-[26rem] text-white/[0.07]" viewBox="0 0 200 200" aria-hidden="true">
                <path d="M128 22c-14-5-29 2-33 17L77 161c-4 15-19 22-33 17" fill="none" stroke="currentColor" stroke-width="16" stroke-linecap="round"/>
            </svg>
            <div class="relative grid gap-8 lg:grid-cols-12 lg:items-end">
                <div class="lg:col-span-8">
                    <h2 class="text-section max-w-[22ch] text-white">{{ $title }}</h2>
                    <p class="mt-4 max-w-[54ch] text-[16px] text-on-sage/90">{{ $text }}</p>
                </div>
                <div class="flex flex-col items-start gap-3 lg:col-span-4 lg:items-end">
                    <x-button href="/contact" variant="inverse" size="lg" icon="arrow-right">Book a discovery call</x-button>
                    <a href="mailto:{{ $siteEmail }}" class="text-[14px] text-on-sage/90 underline decoration-white/30 underline-offset-4 hover:decoration-white">or email {{ $siteEmail }}</a>
                </div>
            </div>
        </div>
    </div>
</section>
