<?php

namespace App\Console\Commands;

use App\Exceptions\AccessChangeRefused;
use App\Models\User;
use App\Services\AccessControl;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Makes a User a Platform Admin. Run once on a fresh deploy to create the first one.
 */
class MakePlatformAdmin extends Command
{
    protected $signature = 'platform-admin:make
                            {email : Email of the User to make a Platform Admin}
                            {--create : Create the User if no User has this email}
                            {--force : Also approve a Rejected or Deactivated User}';

    protected $description = 'Make a User an Approved, verified Platform Admin';

    /** The actor name written to the activity log for this command. */
    public const ACTOR = 'artisan';

    public function handle(AccessControl $access): int
    {
        $email = Str::lower(trim($this->argument('email')));
        $user = User::where('email', $email)->first();

        if (! $user && ! $this->option('create')) {
            $this->error("No User exists for {$email}. Check the address, or pass --create to create them.");

            return self::FAILURE;
        }

        if (! $user) {
            $user = $this->createUser($email);

            if (! $user) {
                return self::FAILURE;
            }
        }

        try {
            $access->bootstrapPlatformAdmin($user, self::ACTOR, (bool) $this->option('force'));
        } catch (AccessChangeRefused $refused) {
            $this->error($refused->getMessage());

            return self::FAILURE;
        }

        $this->info("{$email} is now a Platform Admin.");

        return self::SUCCESS;
    }

    private function createUser(string $email): ?User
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
