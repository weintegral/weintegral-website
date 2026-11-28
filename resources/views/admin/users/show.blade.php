@extends('layout.admin')

@section('title', $managed->name)
@section('lede', 'Manage this User.')

@php
    use App\Enums\AccountStatus;
    $isSelf = auth()->user()->is($managed);
@endphp

@section('admin-content')
    <div class="max-w-xl rounded-2xl border border-border bg-surface p-6 sm:p-8">
        <dl class="grid grid-cols-[8rem_1fr] gap-y-3 text-[14.5px]">
            <dt class="text-muted-foreground">Name</dt>
            <dd class="text-foreground">{{ $managed->name }}</dd>
            <dt class="text-muted-foreground">Email</dt>
            <dd class="text-foreground">{{ $managed->email }}</dd>
            <dt class="text-muted-foreground">Signed up</dt>
            <dd class="text-foreground">{{ $managed->created_at->toDateString() }}</dd>
            <dt class="text-muted-foreground">State</dt>
            <dd class="text-foreground">{{ $managed->status ? ucfirst($managed->status->value) : 'Unverified' }}</dd>
            <dt class="text-muted-foreground">Platform Admin</dt>
            <dd class="text-foreground">{{ $managed->is_platform_admin ? 'Yes' : 'No' }}</dd>
        </dl>

        <h2 class="mt-8 font-sans text-[15px] font-semibold text-foreground">Roles</h2>
        @if($roles->isEmpty())
            <p class="mt-3 text-[14px] text-muted-foreground">There are no Roles yet. Create one in <a href="{{ route('admin.roles.index') }}" class="font-medium text-sage hover:underline">Roles</a>.</p>
        @else
            <form method="POST" action="{{ route('admin.users.roles', $managed) }}" class="mt-3">
                @csrf
                @method('PUT')
                <fieldset class="flex flex-col gap-2">
                    <legend class="sr-only">Roles {{ $managed->name }} holds</legend>
                    @foreach($roles as $role)
                        <label class="flex items-start gap-2.5 text-[14px] text-foreground">
                            <input type="checkbox" name="roles[]" value="{{ $role->id }}" @checked(in_array($role->id, $heldRoleIds)) class="mt-0.5 size-4 rounded border-border accent-sage">
                            <span><span class="font-medium">{{ $role->name }}</span> <span class="text-muted-foreground">{{ $role->description }}</span></span>
                        </label>
                    @endforeach
                </fieldset>
                <div class="mt-4"><x-button type="submit" variant="outline">Save Roles</x-button></div>
            </form>
        @endif

        <h2 class="mt-8 font-sans text-[15px] font-semibold text-foreground">Effective Permissions</h2>
        @if($managed->is_platform_admin)
            <p class="mt-3 text-[14px] text-muted-foreground">Every Permission, as a Platform Admin.</p>
        @elseif($effectivePermissions->isEmpty())
            <p class="mt-3 text-[14px] text-muted-foreground">No Permissions yet. They come from the Roles above.</p>
        @else
            <ul class="mt-3 flex flex-col gap-2 text-[14px]">
                @foreach($effectivePermissions as $effective)
                    <li>
                        <code class="font-mono text-[13px] text-foreground">{{ $effective['permission']->key }}</code>
                        <span class="text-muted-foreground">{{ $effective['permission']->description }}</span>
                        <span class="block text-[13px] text-muted-foreground">From {{ implode(', ', $effective['roles']) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
        @unless($managed->isApproved())
            <p class="mt-3 text-[13px] text-muted-foreground">{{ $managed->name }} isn't Approved, so every check is denied for now.</p>
        @endunless

        <h2 class="mt-8 font-sans text-[15px] font-semibold text-foreground">Account</h2>
        <div class="mt-3 flex flex-wrap items-start gap-3">
            @if($managed->status === AccountStatus::Approved && ! $isSelf)
                {{-- Destructive: the real submit sits behind an in-page confirmation step. --}}
                <details class="group">
                    <summary class="inline-flex h-9 cursor-pointer list-none items-center rounded-lg border border-border bg-surface px-4 text-[13.5px] font-medium text-foreground hover:bg-warm-hover">Deactivate…</summary>
                    <div class="mt-3 rounded-lg border border-border bg-muted p-4">
                        <p class="text-[14px] text-foreground">Deactivate {{ $managed->name }}? They'll be signed out everywhere and can't reach the dashboard until reactivated.</p>
                        <form method="POST" action="{{ route('admin.users.deactivate', $managed) }}" class="mt-3">
                            @csrf
                            <x-button type="submit" variant="outline">Yes, deactivate</x-button>
                        </form>
                    </div>
                </details>
            @elseif($managed->status === AccountStatus::Deactivated)
                <form method="POST" action="{{ route('admin.users.reactivate', $managed) }}">
                    @csrf
                    <x-button type="submit">Reactivate</x-button>
                </form>
            @elseif($isSelf)
                <p class="text-[14px] text-muted-foreground">You can't deactivate yourself.</p>
            @else
                <p class="text-[14px] text-muted-foreground">Pending and Rejected Signups are handled in <a href="{{ route('admin.signups.index') }}" class="font-medium text-sage hover:underline">Pending Signups</a>.</p>
            @endif
        </div>

        <h2 class="mt-8 font-sans text-[15px] font-semibold text-foreground">Platform Admin</h2>
        <div class="mt-3 flex flex-wrap items-start gap-3">
            @if($managed->is_platform_admin)
                <details class="group">
                    <summary class="inline-flex h-9 cursor-pointer list-none items-center rounded-lg border border-border bg-surface px-4 text-[13.5px] font-medium text-foreground hover:bg-warm-hover">Remove Platform Admin…</summary>
                    <div class="mt-3 rounded-lg border border-border bg-muted p-4">
                        <p class="text-[14px] text-foreground">Remove Platform Admin from {{ $isSelf ? 'yourself' : $managed->name }}? {{ $isSelf ? "You'll lose" : 'They lose' }} access to the admin dashboard.</p>
                        <form method="POST" action="{{ route('admin.users.platform-admin.remove', $managed) }}" class="mt-3">
                            @csrf
                            @method('DELETE')
                            <x-button type="submit" variant="outline">Yes, remove Platform Admin</x-button>
                        </form>
                    </div>
                </details>
            @elseif($managed->status === AccountStatus::Approved)
                <form method="POST" action="{{ route('admin.users.platform-admin.grant', $managed) }}">
                    @csrf
                    <x-button type="submit">Grant Platform Admin</x-button>
                </form>
            @else
                <p class="text-[14px] text-muted-foreground">Only Approved Users can be made Platform Admin.</p>
            @endif
        </div>
    </div>

    <p class="mt-6"><a href="{{ route('admin.users.index') }}" class="text-[14px] font-medium text-sage hover:underline">Back to Users</a></p>
@endsection
