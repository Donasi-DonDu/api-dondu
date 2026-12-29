<?php

namespace App\Console\Commands;

use App\Repositories\Contracts\MoneyDonationInterface;
use Illuminate\Console\Command;

class ExpirePendingMoneyDonations extends Command
{
    protected $signature = 'donations:expire-pending';

    protected $description = 'Mark pending money donations past their expiration time as expired';

    public function handle(MoneyDonationInterface $moneyDonations): int
    {
        $count = $moneyDonations->expirePending();

        $this->info("Expired {$count} pending money donation(s).");

        return self::SUCCESS;
    }
}
