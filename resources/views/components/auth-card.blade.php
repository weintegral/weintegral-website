@props(['title', 'lede' => null])
<section class="border-b border-border">
    <div class="container-site py-16 sm:py-24">
        <div class="mx-auto w-full max-w-md rounded-2xl border border-border bg-surface p-6 sm:p-8">
            <h1 class="font-sans text-[22px] font-semibold tracking-[-0.01em] text-foreground">{{ $title }}</h1>
            @if($lede)
                <p class="mt-2 text-[14.5px] text-muted-foreground">{{ $lede }}</p>
            @endif

            @php
                // Fortify flashes slugs for profile and 2FA actions; show them as sentences.
                $statusMessages = [
                    'profile-information-updated' => 'Your profile was saved.',
                    'password-updated' => 'Your password was changed.',
                    'two-factor-authentication-enabled' => 'Scan the QR code below, then enter a code to finish turning on two-factor authentication.',
                    'two-factor-authentication-confirmed' => 'Two-factor authentication is now on.',
                    'two-factor-authentication-disabled' => 'Two-factor authentication is now off.',
                    'recovery-codes-generated' => 'New recovery codes were generated. The old ones no longer work.',
                ];
                $status = session('status');
                $status = $statusMessages[$status] ?? $status;
            @endphp
            @if($status && $status !== 'verification-link-sent')
                <p role="status" class="mt-5 rounded-lg border border-border bg-muted px-3 py-2 text-[14px] text-foreground">{{ $status }}</p>
            @endif

            <div class="mt-6">
                {{ $slot }}
            </div>
        </div>
    </div>
</section>
