<?php

namespace App\Console\Commands;

use App\Services\CommunityRace\CommunityRaceService;
use Illuminate\Console\Command;

class CommunityRaceCloseMonth extends Command
{
    protected $signature = 'community-race:close-month {--year=} {--month=}';
    protected $description = 'Cierra el ciclo mensual de Community Race, aplica el candado anti-carreo y abre el siguiente mes (enero a mayo).';

    public function handle(CommunityRaceService $service): int
    {
        $year = $this->option('year') !== null ? (int) $this->option('year') : null;
        $month = $this->option('month') !== null ? (int) $this->option('month') : null;

        $res = $service->closeMonth($year, $month);
        $this->info('Community Race Close Month: ' . json_encode($res, JSON_UNESCAPED_UNICODE));
        return 0;
    }
}
