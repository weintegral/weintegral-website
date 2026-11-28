@extends('layout.admin')

@section('title', 'Activity log')
@section('lede', 'Every access change, newest first. Names are as they were at the time, so entries stay readable after a User, Role or Permission is deleted.')

@section('admin-content')
    <form method="GET" action="{{ route('admin.activity.index') }}" class="mb-6 flex flex-wrap items-end gap-3">
        <label class="grid gap-1.5 text-[13.5px] font-medium text-foreground">
            User
            <select name="user" class="rounded-lg border border-border bg-surface px-3 py-2 text-[14px] font-normal">
                <option value="">Everyone</option>
                @foreach($users as $user)
                    <option value="{{ $user->id }}" @selected($selectedUser === $user->id)>{{ $user->name }} ({{ $user->email }})</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="rounded-lg bg-sage px-4 py-2 text-[13.5px] font-medium text-white">Filter</button>
        @if($selectedUser)
            <a href="{{ route('admin.activity.index') }}" class="py-2 text-[13.5px] text-sage hover:underline">Clear filter</a>
        @endif
    </form>

    @if($entries->isEmpty())
        <p class="rounded-2xl border border-border bg-surface px-5 py-8 text-center text-[14.5px] text-muted-foreground">No activity recorded{{ $selectedUser ? ' for this User' : '' }}.</p>
    @else
        <div class="overflow-x-auto rounded-2xl border border-border bg-surface">
            <table class="w-full text-left text-[14px]">
                <thead class="border-b border-border bg-soft text-[13px] text-muted-foreground">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-medium">When</th>
                        <th scope="col" class="px-5 py-3 font-medium">By</th>
                        <th scope="col" class="px-5 py-3 font-medium">Action</th>
                        <th scope="col" class="px-5 py-3 font-medium">Subject</th>
                        <th scope="col" class="px-5 py-3 font-medium">Details</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($entries as $entry)
                        <tr class="border-b border-border align-top last:border-0">
                            <td class="whitespace-nowrap px-5 py-4 text-muted-foreground">
                                <time datetime="{{ $entry['when']->toIso8601String() }}">{{ $entry['when']->format('Y-m-d H:i') }}</time>
                            </td>
                            <td class="px-5 py-4">
                                {{ $entry['actor'] }}
                                @if($entry['by_system'])
                                    <span class="text-muted-foreground">(system)</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 font-medium text-foreground">{{ $entry['action'] }}</td>
                            <td class="px-5 py-4">
                                <span class="text-muted-foreground">{{ $entry['subject_type'] }}</span>
                                {{ $entry['subject'] }}
                            </td>
                            <td class="px-5 py-4 text-muted-foreground">
                                @foreach($entry['details'] as $line)
                                    <div>{{ $line }}</div>
                                @endforeach
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($entries->hasPages())
            <nav aria-label="Activity log pages" class="mt-6 flex items-center justify-between text-[13.5px]">
                @if($entries->previousPageUrl())
                    <a href="{{ $entries->previousPageUrl() }}" class="text-sage hover:underline">Newer</a>
                @else
                    <span></span>
                @endif
                <span class="text-muted-foreground">Page {{ $entries->currentPage() }} of {{ $entries->lastPage() }}</span>
                @if($entries->nextPageUrl())
                    <a href="{{ $entries->nextPageUrl() }}" class="text-sage hover:underline">Older</a>
                @else
                    <span></span>
                @endif
            </nav>
        @endif
    @endif
@endsection
