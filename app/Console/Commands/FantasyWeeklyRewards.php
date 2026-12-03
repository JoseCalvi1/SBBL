<?php

namespace App\Console\Commands;

use App\Services\Fantasy\FantasyRewardsService;
use Illuminate\Console\Command;

class FantasyWeeklyRewards extends Command
{
    protected $signature = 'fantasy:weekly-rewards';
    protected $description = 'Reparte premios semanales (Top 3) del Fantasy SBBL y anuncia en Discord.';

    public function handle(FantasyRewardsService $service): int
    {
        $res = $service->distributeWeeklyRewards();
        $this->info('Fantasy Weekly Rewards: ' . json_encode($res, JSON_UNESCAPED_UNICODE));
        return 0;
    }
}
