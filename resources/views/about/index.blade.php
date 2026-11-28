@extends('layout.main')

@section('title', 'About')
@section('description', 'WeIntegral is a software consulting firm that builds AI agents, workflows and applications for small and mid-sized businesses.')

@section('content')
    <x-page-header
        title="Where IT meets business."
        lede="WeIntegral is a software consulting firm for companies that need software built but don't have a software team. We turn the way your business already works into systems that do more of the work."
        :crumbs="['About' => null]"
    />

    <section class="py-20 sm:py-28">
        <div class="container-site">
            <x-section-head title="What we do">
                <p>
                    We design, build and run <strong>AI agents and automated workflows</strong>, along with the <strong>web and mobile applications</strong>,
                    testing, cloud infrastructure and support around them. When a client needs extra people rather than a project, we place experienced engineers with their team.
                </p>
                <p>
                    Most of the businesses we work with have no developers in-house. So we speak in terms of hours, errors and customers rather than frameworks,
                    and we stay accountable for what we build after it ships.
                </p>
            </x-section-head>
        </div>
    </section>

    <section class="border-y border-border bg-surface py-20 sm:py-28">
        <div class="container-site">
            <x-section-head title="How we work"/>
            <ul class="mt-12 grid gap-x-8 gap-y-10 md:grid-cols-3">
                <li class="border-t border-foreground/80 pt-5">
                    <x-icon name="layers" class="size-5 text-sage"/>
                    <h3 class="mt-4 font-display text-[1.375rem] leading-snug">Customer first</h3>
                    <p class="mt-2 text-[15px] text-muted-foreground">We start from your process and your customers, not from a technology we want to use. The right answer is sometimes a smaller project.</p>
                </li>
                <li class="border-t border-foreground/80 pt-5">
                    <x-icon name="workflow" class="size-5 text-sage"/>
                    <h3 class="mt-4 font-display text-[1.375rem] leading-snug">Agile, prototype-led</h3>
                    <p class="mt-2 text-[15px] text-muted-foreground">We build something small and real early, learn from it, and adapt quickly as the business changes.</p>
                </li>
                <li class="border-t border-foreground/80 pt-5">
                    <x-icon name="book-open" class="size-5 text-sage"/>
                    <h3 class="mt-4 font-display text-[1.375rem] leading-snug">Always learning</h3>
                    <p class="mt-2 text-[15px] text-muted-foreground">AI tooling changes monthly. Our team keeps up with it continuously, so you can benefit without tracking it yourself.</p>
                </li>
            </ul>
        </div>
    </section>

    <section class="py-20 sm:py-28">
        <div class="container-site">
            <x-section-head title="A team of different backgrounds">
                <p>
                    We're committed to a diverse and inclusive workplace where everyone's perspective counts. It makes us better at understanding
                    the very different businesses we build for.
                </p>
                <p><a href="/industries" class="font-medium text-sage underline decoration-sage/40 underline-offset-4 hover:decoration-sage">See the industries we focus on</a></p>
            </x-section-head>
        </div>
    </section>

    <x-cta-band/>
@endsection
