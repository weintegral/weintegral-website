@extends('layout.admin')

@section('title', $role->name)
@section('lede', $role->description)

@section('admin-content')
    <div class="max-w-xl rounded-2xl border border-border bg-surface p-6 sm:p-8">
        <h2 class="font-sans text-[18px] font-semibold text-foreground">Details</h2>
        <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="mt-6 space-y-5">
            @csrf
            @method('PUT')
            <x-auth-field name="name" label="Name" :value="$role->name"/>
            <x-auth-field name="description" label="Description" :value="$role->description"/>
            <label class="flex items-start gap-3 text-[14.5px] text-foreground">
                <input type="checkbox" name="requires_two_factor" value="1" @checked(old('requires_two_factor', $role->requires_two_factor)) class="mt-0.5 size-4 rounded border-border accent-sage">
                <span>Requires 2FA <span class="block text-[13.5px] text-muted-foreground">Users who hold this Role must turn on two-factor authentication.</span></span>
            </label>
            <x-button type="submit">Save Role</x-button>
        </form>
    </div>

    <div class="mt-8 max-w-xl rounded-2xl border border-border bg-surface p-6 sm:p-8">
        <h2 class="font-sans text-[18px] font-semibold text-foreground">Permissions</h2>
        @if($permissions->isEmpty())
            <p class="mt-3 text-[14px] text-muted-foreground">There are no Permissions yet. <a href="{{ route('admin.permissions.index') }}" class="font-medium text-sage hover:underline">Create one</a> to grant it here.</p>
        @else
            <p class="mt-2 text-[14px] text-muted-foreground">Users who hold this Role get every ticked Permission.</p>
            <form method="POST" action="{{ route('admin.roles.permissions', $role) }}" class="mt-6 space-y-5">
                @csrf
                @method('PUT')
                <fieldset class="space-y-3">
                    <legend class="sr-only">Permissions this Role grants</legend>
                    @foreach($permissions as $permission)
                        <label class="flex items-start gap-3 text-[14.5px] text-foreground">
                            <input type="checkbox" name="permissions[]" value="{{ $permission->id }}" @checked(in_array($permission->id, old('permissions', $held))) class="mt-0.5 size-4 rounded border-border accent-sage">
                            <span><code>{{ $permission->key }}</code> <span class="block text-[13.5px] text-muted-foreground">{{ $permission->description }}</span></span>
                        </label>
                    @endforeach
                </fieldset>
                <x-button type="submit">Save Permissions</x-button>
            </form>
        @endif
    </div>

    @php($count = $members->count())
    <div class="mt-8 max-w-xl rounded-2xl border border-border bg-surface p-6 sm:p-8">
        <h2 class="font-sans text-[18px] font-semibold text-foreground">Members</h2>
        @if($count === 0)
            <p class="mt-3 text-[14px] text-muted-foreground">No Users hold this Role.</p>
        @else
            <p class="mt-2 text-[14px] text-muted-foreground">{{ $count }} {{ $count === 1 ? 'User holds' : 'Users hold' }} this Role.</p>
            <ul class="mt-4 divide-y divide-border text-[14.5px]">
                @foreach($members as $member)
                    <li class="flex flex-wrap justify-between gap-x-4 py-2.5">
                        <span class="font-medium text-foreground">{{ $member->name }}</span>
                        <span class="text-muted-foreground">{{ $member->email }}</span>
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="mt-8 border-t border-border pt-6">
            {{-- Destructive: the real submit sits behind an in-page confirmation step. --}}
            <details class="group">
                <summary class="inline-flex h-9 cursor-pointer list-none items-center rounded-lg border border-border bg-surface px-4 text-[13.5px] font-medium text-foreground hover:bg-warm-hover">Delete…</summary>
                <div class="mt-3 rounded-lg border border-border bg-muted p-4">
                    <p class="text-[14px] text-foreground">
                        Delete {{ $role->name }}?
                        @if($count === 0)
                            No Users hold it.
                        @else
                            {{ $count }} {{ $count === 1 ? 'User' : 'Users' }} will lose it, and with it the Permissions it grants.
                        @endif
                    </p>
                    <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" class="mt-3">
                        @csrf
                        @method('DELETE')
                        <x-button type="submit" variant="outline">Yes, delete Role</x-button>
                    </form>
                </div>
            </details>
        </div>
    </div>

    <p class="mt-6"><a href="{{ route('admin.roles.index') }}" class="text-[14px] font-medium text-sage hover:underline">Back to Roles</a></p>
@endsection
