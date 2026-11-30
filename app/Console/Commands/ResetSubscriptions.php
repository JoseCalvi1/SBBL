<?php

namespace App\Console\Commands;

use App\Models\Profile;
use App\Models\Subscription;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ResetSubscriptions extends Command
{
    protected $signature = 'sbbl:reset-subscriptions
                            {--clear-subtitles : Limpia también el campo subtitulo de los perfiles afectados}
                            {--dry-run : Simula el reset sin modificar registros}';

    protected $description = 'Expira de forma segura todas las suscripciones activas/pendientes previas al relanzamiento sin alterar el esquema de BD.';

    public function handle(SubscriptionService $subscriptionService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $clearSubtitles = (bool) $this->option('clear-subtitles');

        $query = Subscription::whereIn('status', ['active', 'pending']);
        $count = $query->count();

        if ($count === 0) {
            $this->info('No hay suscripciones activas ni pendientes para resetear.');
            return 0;
        }

        $this->warn("Se han encontrado {$count} suscripciones activas/pendientes.");

        if ($dryRun) {
            $this->info('[DRY-RUN] No se ha modificado ningún registro.');
            return 0;
        }

        $clearedSubtitles = 0;

        DB::transaction(function () use ($query, $clearSubtitles, &$clearedSubtitles) {
            $userIds = (clone $query)->pluck('user_id')->unique()->values()->all();

            $query->update([
                'status'     => 'expired',
                'ended_at'   => now(),
                'updated_at' => now(),
            ]);

            if ($clearSubtitles && !empty($userIds)) {
                $clearedSubtitles = Profile::whereIn('user_id', $userIds)
                    ->whereNotNull('subtitulo')
                    ->update(['subtitulo' => null]);
            }
        });

        $subscriptionService->forgetSupportersCache();

        $this->info("Reset completado: {$count} suscripciones marcadas como 'expired'.");
        if ($clearSubtitles) {
            $this->info("Subtítulos limpiados: {$clearedSubtitles}.");
        }
        $this->comment('Recuerda cancelar en PayPal Business cualquier acuerdo recurrente antiguo si existiera.');

        return 0;
    }
}
