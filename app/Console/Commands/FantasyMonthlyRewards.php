<?php

namespace App\Console\Commands;

use App\Services\Fantasy\FantasyRewardsService;
use Illuminate\Console\Command;

class FantasyMonthlyRewards extends Command
{
    protected $signature = 'fantasy:monthly-rewards';
    protected $description = 'Reparte premio al Mánager del Mes del Fantasy SBBL (Gemas + Insignia + 1 mes Aura).';

    public function handle(FantasyRewardsService $service): int
    {
        $res = $service->distributeMonthlyReward();
        $this->info('Fantasy Monthly Rewards: ' . json_encode($res, JSON_UNESCAPED_UNICODE));
        return 0;
    }
}
