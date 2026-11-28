<x-island name="UseCases" :props="['items' => $site->useCases()]">
    <ul class="grid gap-x-10 gap-y-8 border-t border-border pt-8 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($site->useCases() as $case)
            <li>
                <h3 class="text-card-title">{{ $case['title'] }}</h3>
                <p class="mt-2 text-[15px] text-muted-foreground">{{ $case['summary'] }}</p>
            </li>
        @endforeach
    </ul>
</x-island>
