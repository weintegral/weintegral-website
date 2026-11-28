<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AccessControl;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Makes an account a Platform Admin. Run once on a fresh deploy to create the first one.
 */
class MakePlatformAdmin extends Command
{
    protected $signature = 'platform-admin:make
                            {email : Email of the account to make a Platform Admin}
                            {--create : Create the account if no account has this email}';

    protected $description = 'Make an account an Approved, verified Platform Admin';

    public function handle(AccessControl $access): int
    {
        $email = Str::lower(trim($this->argument('email')));
        $user = User::where('email', $email)->first();

        if (! $user && ! $this->option('create')) {
            $this->error("No account exists for {$email}. Check the address, or pass --create to create it.");

            return self::FAILURE;
        }

        if (! $user) {
            $user = $this->createAccount($email);

            if (! $user) {
                return self::FAILURE;
            }
        }

        $access->bootstrapPlatformAdmin($user);

        $this->info("{$email} is now a Platform Admin.");

        return self::SUCCESS;
    }

    private function createAccount(string $email): ?User
    {
        $input = [
            'email' => $email,
            'name' => $this->ask('Name'),
            'password' => $this->secret('Password'),
        ];

        $validator = Validator::make($input, [
            'email' => ['required', 'email', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', Password::default()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return null;
        }

        return User::create([
            'name' => $input['name'],
            'email' => $email,
            'password' => Hash::make($input['password']),
        ]);
    }
}
