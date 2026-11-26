<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Promote an existing account to admin — the way the first admin is made
 * on a fresh production database (register normally on the site, then run
 * this on the server). No account is created here, so no password ever
 * passes through a shell history. See docs/DEPLOYMENT.md.
 */
class MakeAdmin extends Command
{
    protected $signature = 'user:make-admin
        {email : E-mail address of an existing account}
        {--super : Make them super_admin instead of admin}
        {--revoke : Turn an admin back into a regular user}';

    protected $description = 'Promote an existing user to admin (or super_admin), or revoke it';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No account with that e-mail. Register on the site first, then run this again.');

            return self::FAILURE;
        }

        $role = $this->option('revoke')
            ? User::ROLE_USER
            : ($this->option('super') ? User::ROLE_SUPER_ADMIN : User::ROLE_ADMIN);

        $user->forceFill(['role' => $role, 'status' => User::STATUS_ACTIVE])->save();

        $this->info("{$user->email} is now {$role}.");

        return self::SUCCESS;
    }
}
