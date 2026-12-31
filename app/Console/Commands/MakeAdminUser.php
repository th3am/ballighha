<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeAdminUser extends Command
{
    protected $signature = 'users:make-admin {email}';

    protected $description = 'Promote an existing user account to admin role.';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $user = User::query()->where('email', $email)->first();

        if (!$user) {
            $this->error("User [{$email}] was not found.");

            return self::FAILURE;
        }

        $user->forceFill([
            'role' => User::ROLE_ADMIN,
            'is_admin' => true,
        ])->save();

        $this->info("User [{$email}] is now an admin.");

        return self::SUCCESS;
    }
}
