@extends('layout.admin')

@section('title', $permission->key)
@section('lede', 'The key is locked. You can change the description.')

@section('admin-content')
    <div class="max-w-xl rounded-2xl border border-border bg-surface p-6 sm:p-8">
        <dl class="grid grid-cols-[8rem_1fr] gap-y-3 text-[14.5px]">
            <dt class="text-muted-foreground">Key</dt>
            <dd class="text-foreground"><code>{{ $permission->key }}</code></dd>
            <dt class="text-muted-foreground">In use by code</dt>
            <dd class="text-foreground">{{ $permission->isInUse() ? 'In use' : 'Not in use' }}</dd>
        </dl>

        <form method="POST" action="{{ route('admin.permissions.update', $permission) }}" class="mt-8 space-y-5">
            @csrf
            @method('PUT')
            <x-auth-field name="description" label="Description" :value="$permission->description"/>
            <x-button type="submit">Save description</x-button>
        </form>

        <div class="mt-8 border-t border-border pt-6">
            @if($permission->isInUse())
                <p class="text-[14px] text-muted-foreground">Code checks this key, so it can't be deleted.</p>
            @else
                {{-- Destructive: the real submit sits behind an in-page confirmation step. --}}
                <details class="group">
                    <summary class="inline-flex h-9 cursor-pointer list-none items-center rounded-lg border border-border bg-surface px-4 text-[13.5px] font-medium text-foreground hover:bg-warm-hover">Delete…</summary>
                    <div class="mt-3 rounded-lg border border-border bg-muted p-4">
                        <p class="text-[14px] text-foreground">Delete {{ $permission->key }}? Roles that grant it will lose it.</p>
                        <form method="POST" action="{{ route('admin.permissions.destroy', $permission) }}" class="mt-3">
                            @csrf
                            @method('DELETE')
                            <x-button type="submit" variant="outline">Yes, delete Permission</x-button>
                        </form>
                    </div>
                </details>
            @endif
        </div>
    </div>

    <p class="mt-6"><a href="{{ route('admin.permissions.index') }}" class="text-[14px] font-medium text-sage hover:underline">Back to Permissions</a></p>
@endsection
