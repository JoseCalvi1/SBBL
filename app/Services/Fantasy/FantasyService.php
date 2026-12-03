<?php

namespace App\Services\Fantasy;

use App\Models\FantasyManager;
use App\Models\FantasyRealPlayer;
use App\Models\FantasyRoster;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FantasyService
{
    public const MARKET_METRICS_CACHE_KEY = 'fantasy:market_metrics:v2';

    /**
     * Toma la foto de todas las alineaciones titulares activas al iniciar un torneo.
     * Guarda users.id en fantasy_real_player_id (respetando la FK a users)
     * y fantasy_rosters.id en fantasy_roster_id (para resolver objetos equipados).
     */
    public function snapshotLineups(int $eventId): void
    {
        $isRanking = DB::table('events')
            ->where('id', $eventId)
            ->whereIn('beys', ['ranking', 'rankingplus'])
            ->exists();

        if (!$isRanking) {
            return;
        }

        DB::table('fantasy_event_lineups')->where('event_id', $eventId)->delete();

        $lineupsActuales = FantasyRoster::where('status', 'starter')
            ->with('player:id,user_id')
            ->get();

        Log::info("Tomando foto Fantasy (evento {$eventId}): {$lineupsActuales->count()} titulares encontrados.");

        $now = now();
        $dataToInsert = [];

        foreach ($lineupsActuales as $roster) {
            $realUserId = $roster->player ? $roster->player->user_id : null;
            if (!$realUserId) {
                continue;
            }

            $dataToInsert[] = [
                'event_id'               => $eventId,
                'fantasy_manager_id'     => $roster->fantasy_manager_id,
                'fantasy_real_player_id' => $realUserId,
                'fantasy_roster_id'      => $roster->id,
                'is_captain'             => (bool) $roster->is_captain,
                'level_multiplier'       => $roster->level_multiplier ?? 1.0,
                'created_at'             => $now,
                'updated_at'             => $now,
            ];
        }

        if (!empty($dataToInsert)) {
            foreach (array_chunk($dataToInsert, 500) as $chunk) {
                DB::table('fantasy_event_lineups')->insert($chunk);
            }
            Log::info("Foto Fantasy guardada con éxito para evento {$eventId}: " . count($dataToInsert) . ' registros.');
        } else {
            Log::info("Foto Fantasy vacía para evento {$eventId}: ningún titular válido encontrado.");
        }
    }

    /**
     * Calcula los puntos Fantasy híbridos de un competidor en un torneo:
     * - Si el torneo tiene partidas en el motor Hub (tournament_matches):
     *   - 0 victorias reales => 0 pts Fantasy (nadie puntúa por hacer 0-2).
     *   - Base del puesto oficial + (Victorias × 2) + (Xtreme × 1) + ((Burst + Over) × 0.5).
     * - Si el torneo se cerró a mano sin partidas en Hub: fallback al puesto oficial.
     */
    public function calculateHybridPoints(int $eventId, int $realUserId, int $officialRankPoints): int
    {
        $hasEngineMatches = DB::table('tournament_matches')
            ->where('event_id', $eventId)
            ->where('status', 'completed')
            ->whereNotNull('player1_id')
            ->whereNotNull('player2_id')
            ->exists();

        if (!$hasEngineMatches) {
            return max(0, $officialRankPoints);
        }

        $wins = DB::table('tournament_matches')
            ->where('event_id', $eventId)
            ->where('status', 'completed')
            ->whereNotNull('player1_id')
            ->whereNotNull('player2_id')
            ->where('winner_id', $realUserId)
            ->count();

        if ($wins <= 0) {
            return 0;
        }

        $finishes = DB::table('match_battles as mb')
            ->join('tournament_matches as tm', 'mb.tournament_match_id', '=', 'tm.id')
            ->where('tm.event_id', $eventId)
            ->where('tm.status', 'completed')
            ->whereNotNull('tm.player1_id')
            ->whereNotNull('tm.player2_id')
            ->where('mb.winner_id', $realUserId)
            ->whereIn('mb.finish_type', ['xtreme', 'burst', 'over'])
            ->selectRaw("
                SUM(CASE WHEN mb.finish_type = 'xtreme' THEN 1 ELSE 0 END) as xtremes,
                SUM(CASE WHEN mb.finish_type IN ('burst', 'over') THEN 1 ELSE 0 END) as bursts_overs
            ")
            ->first();

        $xtremeBonus = (float) ($finishes->xtremes ?? 0) * 1.0;
        $burstOverBonus = (float) ($finishes->bursts_overs ?? 0) * 0.5;

        return (int) round($officialRankPoints + ($wins * 2) + $xtremeBonus + $burstOverBonus);
    }

    /**
     * Reparte fluctuación de precio y puntos/monedas Fantasy a los mánagers
     * que tenían alineado al competidor $realUserId en el evento $eventId.
     */
    public function processParticipantReward(int $eventId, int $realUserId, int $puntos): void
    {
        $puntosFantasy = $this->calculateHybridPoints($eventId, $realUserId, $puntos);
        $fluctuacion = ($puntosFantasy > 0) ? min(200, $puntosFantasy * 10) : -30;

        DB::table('fantasy_real_players')
            ->where('user_id', $realUserId)
            ->update([
                'current_price' => DB::raw('GREATEST(50, current_price + ' . (int) $fluctuacion . ')'),
                'updated_at'    => now(),
            ]);

        if ($puntosFantasy <= 0) {
            return;
        }

        $managersQueLoTenian = DB::table('fantasy_event_lineups')
            ->where('event_id', $eventId)
            ->where('fantasy_real_player_id', $realUserId)
            ->get();

        foreach ($managersQueLoTenian as $lineup) {
            $manager = FantasyManager::where('id', $lineup->fantasy_manager_id)
                ->lockForUpdate()
                ->first();

            if (!$manager) {
                continue;
            }

            $puntosBase = $lineup->is_captain ? ($puntosFantasy * 2) : $puntosFantasy;
            $multiplicadorNivel = (float) ($lineup->level_multiplier ?? 1.0);

            $multiplicadorObjetos = 1.0;
            if (!empty($lineup->fantasy_roster_id)) {
                $objetosEquipados = DB::table('fantasy_items')
                    ->where('fantasy_manager_id', $manager->id)
                    ->where('fantasy_roster_id', $lineup->fantasy_roster_id)
                    ->get();

                foreach ($objetosEquipados as $obj) {
                    $multiplicadorObjetos += ((float) $obj->stat_multiplier - 1.0);
                }
            }

            $multiplicadorTotal = $multiplicadorNivel + ($multiplicadorObjetos - 1.0);
            $puntosFinales = (int) round($puntosBase * $multiplicadorTotal);

            if ($puntosFinales <= 0) {
                continue;
            }

            DB::table('points_log')->insert([
                'user_id'    => $manager->user_id,
                'event_id'   => $eventId,
                'modo'       => 'fantasy_reward',
                'puntos'     => $puntosFinales,
                'puesto'     => 'manager',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $recompensaMonedas = $puntosFinales * 10;
            $manager->increment('coins_balance', $recompensaMonedas);
            $manager->increment('total_points', $puntosFinales);
        }
    }

    /**
     * Invalida la caché de métricas del mercado Fantasy (llamar al cerrar torneos).
     */
    public function forgetMarketMetricsCache(): void
    {
        Cache::forget(self::MARKET_METRICS_CACHE_KEY);
    }

    /**
     * Calcula en lote (sin N+1) las métricas, rareza, precio dinámico y estado
     * de actividad/próximo torneo para todos los jugadores reales del Fantasy.
     *
     * @return array<int, array<string, mixed>> Indexado por fantasy_real_players.id
     */
    public function getAllPlayerMetrics(): array
    {
        return Cache::remember(self::MARKET_METRICS_CACHE_KEY, 300, function () {
            $seasonStart = config('sbbl.season_start', '2026-09-01');
            $recentCutoff = now()->subDays(60);

            $realPlayers = FantasyRealPlayer::select('id', 'user_id', 'base_price', 'is_active')->get();

            // 1. Últimas puntuaciones reales de torneos RANKING de temporada (excluyendo fantasy_reward) en 1 sola query
            $logs = DB::table('points_log')
                ->join('events', 'points_log.event_id', '=', 'events.id')
                ->where('points_log.modo', '!=', 'fantasy_reward')
                ->whereIn('events.beys', ['ranking', 'rankingplus'])
                ->where('events.date', '>=', $seasonStart)
                ->orderByDesc('events.date')
                ->orderByDesc('points_log.created_at')
                ->select('points_log.user_id', 'points_log.puntos', 'points_log.created_at')
                ->get();

            $scoresByUser = [];
            $recentActiveUsers = [];

            foreach ($logs as $log) {
                $uid = (int) $log->user_id;
                if ($log->created_at >= $recentCutoff) {
                    $recentActiveUsers[$uid] = true;
                }
                if (!isset($scoresByUser[$uid])) {
                    $scoresByUser[$uid] = [];
                }
                if (count($scoresByUser[$uid]) < 5) {
                    $scoresByUser[$uid][] = (int) $log->puntos;
                }
            }

            // 2. Jugadores inscritos en torneos RANKING de los próximos 5 días (incluyendo hoy)
            $todayStr = now()->toDateString();
            $next5Str = now()->addDays(5)->toDateString();

            $upcomingUserIds = DB::table('assist_user_event')
                ->join('events', 'assist_user_event.event_id', '=', 'events.id')
                ->whereIn('events.beys', ['ranking', 'rankingplus'])
                ->whereIn('events.status', ['OPEN', 'INSCRIPCION', 'LIVE'])
                ->whereBetween('events.date', [$todayStr, $next5Str])
                ->where(function ($q) {
                    $q->whereNull('assist_user_event.puesto')
                      ->orWhereNotIn('assist_user_event.puesto', ['dropped', 'nopresentado']);
                })
                ->distinct()
                ->pluck('assist_user_event.user_id')
                ->flip()
                ->all();

            // 3. Perfiles: avatar y región en 1 sola query (Cromo Real 2.1)
            $userIds = $realPlayers->pluck('user_id')->unique()->filter()->values()->all();
            $profilesMap = [];
            if (!empty($userIds)) {
                $profileRows = DB::table('profiles')
                    ->leftJoin('regions', 'profiles.region_id', '=', 'regions.id')
                    ->whereIn('profiles.user_id', $userIds)
                    ->select('profiles.user_id', 'profiles.imagen', 'regions.name as region_name')
                    ->get();

                foreach ($profileRows as $pr) {
                    $avatarUrl = null;
                    if (!empty($pr->imagen)) {
                        $avatarUrl = (strpos($pr->imagen, 'upload-profiles/') === 0)
                            ? asset('storage/' . $pr->imagen)
                            : asset('storage/upload-profiles/' . $pr->imagen);
                    }
                    $profilesMap[(int) $pr->user_id] = [
                        'avatar_url'  => $avatarUrl,
                        'region_name' => $pr->region_name ?: null,
                    ];
                }
            }

            // 4. Combo firma de la temporada por jugador en 1 sola query (tournament_results)
            $signatureComboMap = [];
            if (!empty($userIds)) {
                $comboRows = DB::table('tournament_results as tr')
                    ->join('events as e', 'tr.event_id', '=', 'e.id')
                    ->whereIn('tr.user_id', $userIds)
                    ->where('e.date', '>=', $seasonStart)
                    ->whereNotNull('tr.blade')
                    ->where('tr.blade', '!=', '')
                    ->where('tr.blade', 'NOT LIKE', '%Selecciona%')
                    ->select('tr.user_id', 'tr.blade', 'tr.ratchet', 'tr.bit', DB::raw('COUNT(*) as uses'))
                    ->groupBy('tr.user_id', 'tr.blade', 'tr.ratchet', 'tr.bit')
                    ->orderByDesc('uses')
                    ->get();

                foreach ($comboRows as $cr) {
                    $uid = (int) $cr->user_id;
                    if (!isset($signatureComboMap[$uid])) {
                        $signatureComboMap[$uid] = trim("{$cr->blade} {$cr->ratchet} {$cr->bit}");
                    }
                }
            }

            // 5. Especialidad de finalización (BeyLab: Xtreme / Burst / Over / Spin) en 1 sola query
            $specialtyMap = [];
            if (!empty($userIds)) {
                $finishLabels = [
                    'xtreme' => '⚡ Xtreme',
                    'burst'  => '💥 Burst',
                    'over'   => '🚀 Over',
                    'spin'   => '🌀 Spin',
                ];
                $finishRows = DB::table('match_battles as mb')
                    ->join('tournament_matches as tm', 'mb.tournament_match_id', '=', 'tm.id')
                    ->join('events as e', 'tm.event_id', '=', 'e.id')
                    ->whereIn('mb.winner_id', $userIds)
                    ->where('e.date', '>=', $seasonStart)
                    ->whereIn('mb.finish_type', ['xtreme', 'burst', 'over', 'spin'])
                    ->select('mb.winner_id', 'mb.finish_type', DB::raw('COUNT(*) as cnt'))
                    ->groupBy('mb.winner_id', 'mb.finish_type')
                    ->orderByDesc('cnt')
                    ->get();

                foreach ($finishRows as $fr) {
                    $uid = (int) $fr->winner_id;
                    if (!isset($specialtyMap[$uid])) {
                        $specialtyMap[$uid] = $finishLabels[$fr->finish_type] ?? null;
                    }
                }
            }

            $metricsMap = [];
            foreach ($realPlayers as $player) {
                $uid = (int) $player->user_id;
                $ultimas = $scoresByUser[$uid] ?? [];
                $ultimas = array_reverse($ultimas);
                $ultimas = array_pad($ultimas, -5, 0);

                $sumaTotal = array_sum($ultimas);

                $rareza = 'COMÚN';
                $color = '#c5c6c7';
                $multiplicador = 1.0;

                if ($sumaTotal >= 6 && $sumaTotal <= 13) {
                    $rareza = 'RARO';
                    $color = '#66fcf1';
                    $multiplicador = 1.5;
                } elseif ($sumaTotal >= 14 && $sumaTotal <= 19) {
                    $rareza = 'ÉPICO';
                    $color = '#e0129a';
                    $multiplicador = 2.5;
                } elseif ($sumaTotal >= 20) {
                    $rareza = 'LEGENDARIO';
                    $color = '#f2a900';
                    $multiplicador = 4.0;
                }

                $precioBase = $player->base_price ?? 100;
                $precioDinamico = (int) round($precioBase * $multiplicador);
                $hasUpcoming = isset($upcomingUserIds[$uid]);
                $isActive = $hasUpcoming || isset($recentActiveUsers[$uid]) || $sumaTotal > 0;
                $profileMeta = $profilesMap[$uid] ?? ['avatar_url' => null, 'region_name' => null];

                $metricsMap[(int) $player->id] = [
                    'scores'             => $ultimas,
                    'total_last_5'       => $sumaTotal,
                    'rarity'             => $rareza,
                    'rarity_color'       => $color,
                    'dynamic_price'      => $precioDinamico,
                    'has_upcoming_event' => $hasUpcoming,
                    'is_active_player'   => $isActive,
                    'avatar_url'         => $profileMeta['avatar_url'],
                    'region_name'        => $profileMeta['region_name'],
                    'signature_combo'    => $signatureComboMap[$uid] ?? null,
                    'specialty'          => $specialtyMap[$uid] ?? null,
                ];
            }

            return $metricsMap;
        });
    }

    /**
     * Métricas para un único jugador (usa el mapa cacheado cuando existe).
     */
    public function getMetricsForPlayer(FantasyRealPlayer $player): array
    {
        $all = $this->getAllPlayerMetrics();
        if (isset($all[(int) $player->id])) {
            return $all[(int) $player->id];
        }

        return [
            'scores'             => [0, 0, 0, 0, 0],
            'total_last_5'       => 0,
            'rarity'             => 'COMÚN',
            'rarity_color'       => '#c5c6c7',
            'dynamic_price'      => (int) ($player->base_price ?? 100),
            'has_upcoming_event' => false,
            'is_active_player'   => false,
            'avatar_url'         => null,
            'region_name'        => null,
            'signature_combo'    => null,
            'specialty'          => null,
        ];
    }

    /**
     * 2.5: Resumen de la última jornada puntuada del mánager para mostrar en Home.
     */
    public function getLastRoundSummary(FantasyManager $manager): ?array
    {
        $lastLog = DB::table('points_log')
            ->where('user_id', $manager->user_id)
            ->where('modo', 'fantasy_reward')
            ->whereNotNull('event_id')
            ->orderByDesc('created_at')
            ->first();

        if (!$lastLog) {
            return null;
        }

        $event = DB::table('events')->where('id', $lastLog->event_id)->select('id', 'name', 'city', 'date')->first();
        $totalPoints = (int) DB::table('points_log')
            ->where('user_id', $manager->user_id)
            ->where('modo', 'fantasy_reward')
            ->where('event_id', $lastLog->event_id)
            ->sum('puntos');

        // MVP real del torneo usando la fórmula híbrida de Fantasy
        $eventPlayers = DB::table('points_log as pl')
            ->join('users as u', 'pl.user_id', '=', 'u.id')
            ->where('pl.event_id', $lastLog->event_id)
            ->where('pl.modo', '!=', 'fantasy_reward')
            ->select('u.id as user_id', 'u.name', DB::raw('SUM(pl.puntos) as official_pts'))
            ->groupBy('u.id', 'u.name')
            ->get();

        $mvpName = null;
        $mvpPoints = 0;
        $hybridByUser = [];

        foreach ($eventPlayers as $ep) {
            $hPts = $this->calculateHybridPoints((int) $lastLog->event_id, (int) $ep->user_id, (int) $ep->official_pts);
            $hybridByUser[(int) $ep->user_id] = ['name' => $ep->name, 'pts' => $hPts];
            if ($hPts > $mvpPoints) {
                $mvpPoints = $hPts;
                $mvpName = $ep->name;
            }
        }

        // Mejor titular del mánager en ese torneo (solo si sumó > 0 en híbrido)
        $myStarters = DB::table('fantasy_event_lineups')
            ->where('event_id', $lastLog->event_id)
            ->where('fantasy_manager_id', $manager->id)
            ->get(['fantasy_real_player_id', 'is_captain']);

        $bestStarterName = null;
        $bestStarterCaptain = false;
        $bestStarterScore = 0;

        foreach ($myStarters as $st) {
            $uid = (int) $st->fantasy_real_player_id;
            $raw = $hybridByUser[$uid]['pts'] ?? 0;
            $effective = $st->is_captain ? ($raw * 2) : $raw;
            if ($effective > $bestStarterScore) {
                $bestStarterScore = $effective;
                $bestStarterName = $hybridByUser[$uid]['name'] ?? null;
                $bestStarterCaptain = (bool) $st->is_captain;
            }
        }

        return [
            'event_id'                => (int) $lastLog->event_id,
            'event_name'              => $event ? $event->name : ('Torneo #' . $lastLog->event_id),
            'event_city'              => $event ? $event->city : null,
            'date'                    => \Carbon\Carbon::parse($lastLog->created_at)->format('d/m/Y'),
            'total_points'            => $totalPoints,
            'mvp_name'                => $mvpName,
            'mvp_points'              => $mvpPoints,
            'my_best_starter'         => $bestStarterName,
            'my_best_starter_captain' => $bestStarterCaptain,
        ];
    }
}
