<?php
namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class PromoteAdmin extends Command
{
    protected $signature = 'dvconnect:admin {email : Email of an existing account}';
    protected $description = 'Grant admin access to an existing DVConnect account (trusted console access only)';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) { $this->error('Account not found. Register the account first.'); return self::FAILURE; }
        $user->forceFill(['is_admin' => true])->save();
        $this->info('Administrator access granted to '.$user->email.'. Log in and open /admin.');
        return self::SUCCESS;
    }
}
