<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('mail:test {to : Address to send the test email to}', function (string $to) {
    $mailer = config('mail.default');
    $this->info("Sending a test email to {$to} via the [{$mailer}] mailer…");

    try {
        \Illuminate\Support\Facades\Mail::to($to)->send(new \App\Mail\VisitorRequestAcceptanceEmail(
            'WeIntegral test',
            'Test email',
            'If you can read this, outgoing email is working.',
        ));
    } catch (\Throwable $e) {
        $this->error('Sending failed: '.$e->getMessage());

        return 1;
    }

    $this->info('Sent. Check the inbox (and spam folder).');

    return 0;
})->purpose('Send a test email using the configured mailer');
