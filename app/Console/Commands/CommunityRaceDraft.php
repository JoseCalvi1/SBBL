<?php

namespace App\Console\Commands;

use App\Services\CommunityRace\CommunityRaceService;
use Illuminate\Console\Command;

class CommunityRaceDraft extends Command
{
    protected $signature = 'community-race:draft';
    protected $description = 'Ejecuta la oleada automática de formación de escuadrones de Community Race (enero a mayo).';

    public function handle(CommunityRaceService $service): int
    {
        $res = $service->runDailyDraft();
        $this->info('Community Race Draft: ' . json_encode($res, JSON_UNESCAPED_UNICODE));
        return 0;
    }
}
