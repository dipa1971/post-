<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\AccountPurger;
use Illuminate\Console\Command;

class PurgeDeletedAccounts extends Command
{
    protected $signature = 'accounts:purge';

    protected $description = 'মোছার অনুরোধের ৭ দিন পার হওয়া অ্যাকাউন্ট স্থায়ীভাবে মুছে ফেলে';

    public function handle(): int
    {
        $users = User::whereNotNull('deletion_requested_at')
            ->where('deletion_requested_at', '<=', now()->subDays(AccountPurger::GRACE_DAYS))
            ->where('role', '!=', 'admin')
            ->get();

        foreach ($users as $user) {
            AccountPurger::purge($user);
        }

        $this->info('Purged accounts: ' . $users->count());

        return self::SUCCESS;
    }
}
