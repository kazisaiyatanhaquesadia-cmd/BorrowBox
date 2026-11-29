<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class PromoteAdmin extends Command
{
    protected $signature = 'admin:promote {email}';

    protected $description = 'Grant admin access to an existing user account';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No user found with that email address.');

            return Command::FAILURE;
        }

        $user->forceFill([
            'role' => 'admin',
            'is_verified' => true,
            'status' => 'active',
        ])->save();

        $this->info("{$user->email} is now an admin. You can log in with the existing password.");

        return Command::SUCCESS;
    }
}
