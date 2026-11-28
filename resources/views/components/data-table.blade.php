@props(['columns', 'rows', 'noun' => 'entries', 'searchLabel' => 'Search', 'pageSize' => 10])
<x-island name="DataTable" :props="['columns' => $columns, 'rows' => array_values($rows), 'noun' => $noun, 'searchLabel' => $searchLabel, 'pageSize' => $pageSize]">
    <div class="overflow-x-auto rounded-2xl border border-border bg-surface">
        <table class="w-full text-left text-[14px]">
            <thead class="border-b border-border bg-soft text-[13px] text-muted-foreground">
                <tr>
                    @foreach($columns as $col)
                        <th scope="col" class="px-5 py-3 font-medium">{{ $col['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach(array_slice(array_values($rows), 0, $pageSize) as $row)
                    <tr class="border-b border-border last:border-0">
                        @foreach($columns as $col)
                            @php($value = $row[$col['key']] ?? null)
                            <td class="px-5 py-4">
                                @switch($col['type'] ?? 'text')
                                    @case('link')
                                        @if($value)<a href="{{ $value }}" target="_blank" rel="noopener noreferrer" class="text-sage hover:underline">Visit</a>@endif
                                        @break
                                    @case('action')
                                        @if($value)<a href="{{ $value }}" class="font-medium text-sage hover:underline">{{ $col['text'] ?? 'Open' }}</a>@endif
                                        @break
                                    @case('email')
                                        <a href="mailto:{{ $value }}" class="text-sage hover:underline">{{ $value }}</a>
                                        @break
                                    @case('bool')
                                        {{ $value ? 'Approved' : 'Not approved' }}
                                        @break
                                    @default
                                        {{ $value }}
                                @endswitch
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-island>
