<footer id="site-footer" class="border-t border-border bg-muted">
    <div class="container-site grid gap-12 py-16 md:grid-cols-12 md:gap-8">
        <div class="md:col-span-4">
            <x-logo/>
            <p class="mt-4 max-w-[34ch] text-[14.5px] text-muted-foreground">
                A software consulting firm building AI agents, workflows and applications for small and mid-sized businesses.
            </p>
            <a href="https://www.linkedin.com/company/weintegral" class="mt-5 inline-flex size-9 items-center justify-center rounded-lg border border-border bg-surface text-ink transition-colors hover:bg-warm-hover hover:text-sage" aria-label="WeIntegral on LinkedIn" rel="noopener">
                <x-icon name="linkedin" class="size-4"/>
            </a>
        </div>

        <nav aria-label="Services" class="md:col-span-3">
            <h2 class="font-sans text-[13px] font-semibold text-foreground">Services</h2>
            <ul class="mt-4 space-y-2.5 text-[14px]">
                @foreach($site->services() as $service)
                    <li><a class="text-muted-foreground transition-colors hover:text-sage" href="{{ $service['href'] }}">{{ $service['name'] }}</a></li>
                @endforeach
            </ul>
        </nav>

        <nav aria-label="Company" class="md:col-span-2">
            <h2 class="font-sans text-[13px] font-semibold text-foreground">Company</h2>
            <ul class="mt-4 space-y-2.5 text-[14px]">
                <li><a class="text-muted-foreground transition-colors hover:text-sage" href="/about">About</a></li>
                <li><a class="text-muted-foreground transition-colors hover:text-sage" href="/industries">Industries</a></li>
                <li><a class="text-muted-foreground transition-colors hover:text-sage" href="/contact">Contact</a></li>
                <li><a class="text-muted-foreground transition-colors hover:text-sage" href="/resources">Resources</a></li>
                <li><a class="text-muted-foreground transition-colors hover:text-sage" href="/mgmt-resources">Mgmt resources</a></li>
            </ul>
        </nav>

        <div class="md:col-span-3">
            <h2 class="font-sans text-[13px] font-semibold text-foreground">Get in touch</h2>
            <ul class="mt-4 space-y-3 text-[14px] text-muted-foreground">
                <li class="flex gap-2.5"><x-icon name="mail" class="mt-1 size-4 text-sage"/><a class="hover:text-sage" href="mailto:{{ $siteEmail }}">{{ $siteEmail }}</a></li>
                <li class="flex gap-2.5"><x-icon name="phone" class="mt-1 size-4 text-sage"/><a class="tabular hover:text-sage" href="tel:{{ preg_replace('/[^+\d]/', '', $sitePhone) }}">{{ $sitePhone }}</a></li>
                <li class="flex gap-2.5"><x-icon name="map-pin" class="mt-1 size-4 text-sage"/><span>{!! app(\App\Services\ContactInfo::class)->getCorporateAddress() !!}</span></li>
            </ul>
        </div>
    </div>

    <div class="border-t border-border">
        <div class="container-site flex flex-col gap-3 py-6 text-[13px] text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ date('Y') }} WestEastIntegral (WeIntegral). All rights reserved.</p>
            <ul class="flex gap-5">
                <li><a class="hover:text-sage" href="/terms-of-service">Terms of service</a></li>
                <li><a class="hover:text-sage" href="/privacy-policy">Privacy policy</a></li>
                <li><a class="hover:text-sage" href="/login">Login</a></li>
            </ul>
        </div>
    </div>
</footer>
