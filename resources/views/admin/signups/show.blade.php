@extends('layout.admin')

@section('title', $signup->name)
@section('lede', 'Review this Signup.')

@section('admin-content')
    <div class="max-w-xl rounded-2xl border border-border bg-surface p-6 sm:p-8">
        <dl class="grid grid-cols-[8rem_1fr] gap-y-3 text-[14.5px]">
            <dt class="text-muted-foreground">Name</dt>
            <dd class="text-foreground">{{ $signup->name }}</dd>
            <dt class="text-muted-foreground">Email</dt>
            <dd class="text-foreground">{{ $signup->email }}</dd>
            <dt class="text-muted-foreground">Signed up</dt>
            <dd class="text-foreground">{{ $signup->created_at->toDateString() }}</dd>
            <dt class="text-muted-foreground">State</dt>
            <dd class="text-foreground">{{ $signup->status ? ucfirst($signup->status->value) : 'Unverified' }}</dd>
        </dl>

        <div class="mt-8 flex flex-wrap items-start gap-3">
            @if($signup->status === \App\Enums\AccountStatus::Pending)
                <form method="POST" action="{{ route('admin.signups.approve', $signup) }}">
                    @csrf
                    @if($roles->isNotEmpty())
                        <fieldset class="mb-4 flex flex-col gap-2">
                            <legend class="mb-1 text-[13px] font-medium text-foreground">Roles to assign (optional)</legend>
                            @foreach($roles as $role)
                                <label class="flex items-start gap-2.5 text-[14px] text-foreground">
                                    <input type="checkbox" name="roles[]" value="{{ $role->id }}" @checked(in_array($role->id, old('roles', []))) class="mt-0.5 size-4 rounded border-border accent-sage">
                                    <span><span class="font-medium">{{ $role->name }}</span> <span class="text-muted-foreground">{{ $role->description }}</span></span>
                                </label>
                            @endforeach
                        </fieldset>
                    @endif
                    <x-button type="submit">Approve</x-button>
                </form>

                {{-- Destructive: the real submit sits behind an in-page confirmation step. --}}
                <details class="group">
                    <summary class="inline-flex h-9 cursor-pointer list-none items-center rounded-lg border border-border bg-surface px-4 text-[13.5px] font-medium text-foreground hover:bg-warm-hover">Reject…</summary>
                    <div class="mt-3 rounded-lg border border-border bg-muted p-4">
                        <p class="text-[14px] text-foreground">Reject {{ $signup->name }}? They'll be emailed that their Signup was not approved.</p>
                        <form method="POST" action="{{ route('admin.signups.reject', $signup) }}" class="mt-3">
                            @csrf
                            <x-button type="submit" variant="outline">Yes, reject Signup</x-button>
                        </form>
                    </div>
                </details>
            @elseif($signup->status === \App\Enums\AccountStatus::Rejected)
                <form method="POST" action="{{ route('admin.signups.return', $signup) }}">
                    @csrf
                    <x-button type="submit">Move back to Pending</x-button>
                </form>
            @else
                <p class="text-[14px] text-muted-foreground">Only Pending and Rejected Signups are reviewed here.</p>
            @endif
        </div>
    </div>

    <p class="mt-6"><a href="{{ route('admin.signups.index') }}" class="text-[14px] font-medium text-sage hover:underline">Back to Pending Signups</a></p>
@endsection
