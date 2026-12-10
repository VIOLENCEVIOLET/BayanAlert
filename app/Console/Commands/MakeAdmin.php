<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    protected $signature = 'bayanalert:make-admin
                            {email : Email of an existing account}
                            {--revoke : Return the account to the resident role}';

    protected $description = 'Grant or revoke barangay staff (admin) access for an account';

    public function handle(): int
    {
        $user = User::where('email', strtolower((string) $this->argument('email')))->first();

        if (! $user) {
            $this->error('No account found with that email address.');

            return self::FAILURE;
        }

        $role = $this->option('revoke') ? 'resident' : 'admin';
        $user->update(['role' => $role]);

        $this->info("{$user->email} is now {$role}.");

        return self::SUCCESS;
    }
}
