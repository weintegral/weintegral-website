@extends('layout.main')

@section('title', 'Profile')

@php($user = auth()->user())

@section('content')
    <x-auth-card title="Profile" lede="Signed in as {{ $user->email }}.">
        <section aria-labelledby="profile-information">
            <h2 id="profile-information" class="text-[16px] font-semibold text-foreground">Name and email</h2>
            <p class="mt-1 text-[13.5px] text-muted-foreground">Changing your email asks you to verify the new address.</p>
            <form method="POST" action="{{ route('user-profile-information.update') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')
                <x-auth-field name="name" label="Name" :value="$user->name" bag="updateProfileInformation" autocomplete="name" required/>
                <x-auth-field name="email" label="Email" type="email" :value="$user->email" bag="updateProfileInformation" autocomplete="email" required/>
                <x-button type="submit">Save</x-button>
            </form>
        </section>

        <section aria-labelledby="password-heading" class="mt-10 border-t border-border pt-8">
            <h2 id="password-heading" class="text-[16px] font-semibold text-foreground">Password</h2>
            <form method="POST" action="{{ route('user-password.update') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')
                <x-auth-field name="current_password" label="Current password" type="password" bag="updatePassword" autocomplete="current-password" required/>
                <x-auth-field name="password" label="New password" type="password" bag="updatePassword" autocomplete="new-password" required/>
                <x-auth-field name="password_confirmation" label="Confirm new password" type="password" bag="updatePassword" autocomplete="new-password" required/>
                <x-button type="submit">Change password</x-button>
            </form>
        </section>

        <section aria-labelledby="two-factor" class="mt-10 border-t border-border pt-8">
            <h2 id="two-factor" class="text-[16px] font-semibold text-foreground">Two-factor authentication</h2>

            @if($user->hasEnabledTwoFactorAuthentication())
                <p class="mt-1 text-[13.5px] text-muted-foreground">Two-factor authentication is on. Sign-in asks for a code from your authenticator app.</p>

                @if(in_array(session('status'), ['two-factor-authentication-confirmed', 'recovery-codes-generated'], true))
                    <div class="mt-4 rounded-lg border border-border bg-muted p-4">
                        <p class="text-[13.5px] text-foreground">Store these recovery codes somewhere safe. Each one signs you in once if you lose your authenticator app. They are shown only now.</p>
                        <ul class="mt-3 grid grid-cols-2 gap-1 font-mono text-[13px] text-foreground">
                            @foreach($user->recoveryCodes() as $code)
                                <li>{{ $code }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if($intended = session(\App\Http\Middleware\EnsureTwoFactorIsEnabled::INTENDED_URL))
                    <div class="mt-4">
                        <x-button :href="$intended">Continue to where you were going</x-button>
                    </div>
                @endif

                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}">
                        @csrf
                        <x-button type="submit" variant="outline">Regenerate recovery codes</x-button>
                    </form>
                    <form method="POST" action="{{ route('two-factor.disable') }}">
                        @csrf
                        @method('DELETE')
                        <x-button type="submit" variant="outline">Turn off two-factor authentication</x-button>
                    </form>
                </div>
            @elseif($user->two_factor_secret)
                <p class="mt-1 text-[13.5px] text-muted-foreground">Scan this QR code with your authenticator app, or enter the setup key by hand.</p>
                <div class="mt-4 inline-block rounded-lg bg-white p-3">{!! $user->twoFactorQrCodeSvg() !!}</div>
                <p class="mt-2 text-[13px] text-muted-foreground">Setup key: <span class="font-mono text-foreground">{{ decrypt($user->two_factor_secret) }}</span></p>
                <form method="POST" action="{{ route('two-factor.confirm') }}" class="mt-4 space-y-4">
                    @csrf
                    <x-auth-field name="code" label="Enter the code from your authenticator app" bag="confirmTwoFactorAuthentication" inputmode="numeric" autocomplete="one-time-code" required/>
                    <div class="flex flex-wrap items-center gap-3">
                        <x-button type="submit">Confirm</x-button>
                    </div>
                </form>
                <form method="POST" action="{{ route('two-factor.disable') }}" class="mt-3">
                    @csrf
                    @method('DELETE')
                    <x-button type="submit" variant="ghost">Cancel</x-button>
                </form>
            @else
                <p class="mt-1 text-[13.5px] text-muted-foreground">Add a second step to sign-in with an authenticator app, so a stolen password isn't enough to get in.</p>
                <form method="POST" action="{{ route('two-factor.enable') }}" class="mt-4">
                    @csrf
                    <x-button type="submit">Turn on two-factor authentication</x-button>
                </form>
            @endif
        </section>

        <div class="mt-10 flex items-center gap-3 border-t border-border pt-8">
            <x-button :href="route('dashboard')" variant="outline">Dashboard</x-button>
            <x-logout-button/>
        </div>
    </x-auth-card>
@endsection
