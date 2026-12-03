<?php

namespace App\Services\Fantasy;

use App\Models\FantasyManager;
use App\Models\FantasyRoster;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Discord\DiscordNotifier;
use App\Services\Subscription\SubscriptionService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FantasyRewardsService
{
    /**
     * Catálogo de logros (A.4) con recompensas fijas en servidor.
     */
    public const ACHIEVEMENTS = [
        'first_points' => [
            'title'       => 'Primera Jornada',
            'description' => 'Suma tus primeros puntos en el Fantasy.',
            'coins'       => 150,
            'gems'        => 20,
            'target'      => 1,
        ],
        'streak_7' => [
            'title'       => 'Constancia Semanal',
            'description' => 'Alcanza una racha de 7 días seguidos conectado.',
            'coins'       => 200,
            'gems'        => 30,
            'target'      => 7,
        ],
        'streak_30' => [
            'title'       => 'Fiebre Blader (30 días)',
            'description' => 'Alcanza una racha de 30 días de conexión.',
            'coins'       => 500,
            'gems'        => 150,
            'target'      => 30,
        ],
        'captain_20' => [
            'title'       => 'Capitán de Oro',
            'description' => 'Consigue 40+ puntos Fantasy en un solo torneo.',
            'coins'       => 300,
            'gems'        => 50,
            'target'      => 40,
        ],
        'collector_10' => [
            'title'       => 'Ojeador Activo',
            'description' => 'Reúne al menos 10 Bladers en tu plantilla.',
            'coins'       => 200,
            'gems'        => 25,
            'target'      => 10,
        ],
        'cyber_evolution' => [
            'title'       => 'Alquimista Cibernético',
            'description' => 'Evoluciona una carta al rango Súper Cibernético (x1.5).',
            'coins'       => 400,
            'gems'        => 75,
            'target'      => 1,
        ],
        'equipped_4' => [
            'title'       => 'Armadura Completa',
            'description' => 'Equipa los 4 slots de objetos en un mismo Blader.',
            'coins'       => 250,
            'gems'        => 30,
            'target'      => 4,
        ],
        'points_100' => [
            'title'       => 'Centurión Fantasy',
            'description' => 'Acumula 250 puntos totales en el Fantasy.',
            'coins'       => 500,
            'gems'        => 100,
            'target'      => 250,
        ],
    ];

    /**
     * 2.3: Misiones semanales (se reinician cada lunes).
     */
    public const WEEKLY_MISSIONS = [
        'lineup_upcoming' => [
            'title'       => 'Ojeador de Jornada',
            'description' => 'Alinea al menos 1 titular inscrito en un torneo próximo.',
            'coins'       => 150,
            'gems'        => 15,
            'target'      => 1,
        ],
        'open_supply' => [
            'title'       => 'Mantenimiento de Arena',
            'description' => 'Abre al menos 1 sobre de Suministros esta semana.',
            'coins'       => 100,
            'gems'        => 15,
            'target'      => 1,
        ],
        'score_10_week' => [
            'title'       => 'Cosecha Semanal',
            'description' => 'Suma al menos 25 puntos Fantasy esta semana.',
            'coins'       => 250,
            'gems'        => 30,
            'target'      => 25,
        ],
    ];

    /**
     * A.1: Reparte los premios del Top 3 de la semana anterior (idempotente).
     */
    public function distributeWeeklyRewards(?Carbon $referenceDate = null): array
    {
        $ref = ($referenceDate ?? now())->copy()->subWeek();
        $start = $ref->copy()->startOfWeek(Carbon::MONDAY);
        $end = $ref->copy()->endOfWeek(Carbon::SUNDAY);
        $periodKey = $start->format('o-\WW');

        $alreadyPaid = DB::table('fantasy_reward_payouts')
            ->where('period_type', 'weekly')
            ->where('period_key', $periodKey)
            ->exists();

        if ($alreadyPaid) {
            return ['status' => 'already_paid', 'period_key' => $periodKey, 'podium' => []];
        }

        $top3 = DB::table('points_log')
            ->join('users', 'points_log.user_id', '=', 'users.id')
            ->join('fantasy_managers', 'fantasy_managers.user_id', '=', 'users.id')
            ->where('points_log.modo', 'fantasy_reward')
            ->whereBetween('points_log.created_at', [$start, $end])
            ->groupBy('users.id', 'users.name', 'fantasy_managers.id')
            ->select(
                'users.id as user_id',
                'users.name',
                'fantasy_managers.id as manager_id',
                DB::raw('SUM(points_log.puntos) as week_points')
            )
            ->having('week_points', '>', 0)
            ->orderByDesc('week_points')
            ->limit(3)
            ->get();

        if ($top3->isEmpty()) {
            return ['status' => 'no_activity', 'period_key' => $periodKey, 'podium' => []];
        }

        $gemsByPos = [1 => 150, 2 => 100, 3 => 60];
        $podium = [];

        DB::transaction(function () use ($top3, $gemsByPos, $periodKey, &$podium) {
            foreach ($top3->values() as $idx => $row) {
                $position = $idx + 1;
                $gems = $gemsByPos[$position] ?? 50;

                $manager = FantasyManager::where('id', $row->manager_id)->lockForUpdate()->first();
                if (!$manager) {
                    continue;
                }

                $manager->increment('gems_balance', $gems);

                DB::table('fantasy_reward_payouts')->insert([
                    'period_type'        => 'weekly',
                    'period_key'         => $periodKey,
                    'position'           => $position,
                    'user_id'            => $row->user_id,
                    'fantasy_manager_id' => $manager->id,
                    'points'             => (int) $row->week_points,
                    'gems_awarded'       => $gems,
                    'aura_granted'       => false,
                    'created_at'         => now(),
                    'updated_at'         => now(),
                ]);

                $podium[] = [
                    'position' => $position,
                    'user_id'  => (int) $row->user_id,
                    'name'     => $row->name,
                    'points'   => (int) $row->week_points,
                    'gems'     => $gems,
                ];
            }
        });

        app(DiscordNotifier::class)->sendFantasyWeeklyPodium($periodKey, $podium);
        $duelsRes = $this->resolveWeeklyDuels($referenceDate);

        return ['status' => 'paid', 'period_key' => $periodKey, 'podium' => $podium, 'duels' => $duelsRes];
    }

    /**
     * A.2: Reparte el premio al Mánager del Mes anterior (Gemas + Insignia + 1 Mes Aura).
     */
    public function distributeMonthlyReward(?Carbon $referenceDate = null): array
    {
        $ref = ($referenceDate ?? now())->copy()->subMonthNoOverflow();
        $start = $ref->copy()->startOfMonth();
        $end = $ref->copy()->endOfMonth();
        $periodKey = $start->format('Y-m');

        $alreadyPaid = DB::table('fantasy_reward_payouts')
            ->where('period_type', 'monthly')
            ->where('period_key', $periodKey)
            ->exists();

        if ($alreadyPaid) {
            return ['status' => 'already_paid', 'period_key' => $periodKey];
        }

        $winner = DB::table('points_log')
            ->join('users', 'points_log.user_id', '=', 'users.id')
            ->join('fantasy_managers', 'fantasy_managers.user_id', '=', 'users.id')
            ->where('points_log.modo', 'fantasy_reward')
            ->whereBetween('points_log.created_at', [$start, $end])
            ->groupBy('users.id', 'users.name', 'fantasy_managers.id')
            ->select(
                'users.id as user_id',
                'users.name',
                'fantasy_managers.id as manager_id',
                DB::raw('SUM(points_log.puntos) as month_points')
            )
            ->having('month_points', '>', 0)
            ->orderByDesc('month_points')
            ->first();

        if (!$winner) {
            return ['status' => 'no_activity', 'period_key' => $periodKey];
        }

        $gems = 250;
        $auraGranted = false;

        DB::transaction(function () use ($winner, $periodKey, $gems, &$auraGranted) {
            $manager = FantasyManager::where('id', $winner->manager_id)->lockForUpdate()->first();
            if (!$manager) {
                return;
            }

            $manager->increment('gems_balance', $gems);
            $manager->increment('monthly_titles_count', 1);

            // Desbloquear insignia exclusiva de Mánager del Mes
            DB::table('fantasy_cosmetics')->updateOrInsert(
                [
                    'fantasy_manager_id' => $manager->id,
                    'cosmetic_type'      => 'badge',
                    'cosmetic_key'       => 'manager_del_mes',
                ],
                [
                    'source'     => 'monthly_reward',
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            if (empty($manager->sponsor_badge)) {
                $manager->sponsor_badge = '🏆 Mánager del Mes';
                $manager->save();
            }

            // Otorgar o extender 1 mes de Suscripción Aura (plan 'bronce' por defecto)
            $auraGranted = $this->grantOneMonthAura((int) $winner->user_id, $periodKey);

            DB::table('fantasy_reward_payouts')->insert([
                'period_type'        => 'monthly',
                'period_key'         => $periodKey,
                'position'           => 1,
                'user_id'            => $winner->user_id,
                'fantasy_manager_id' => $manager->id,
                'points'             => (int) $winner->month_points,
                'gems_awarded'       => $gems,
                'aura_granted'       => $auraGranted,
                'created_at'         => now(),
                'updated_at'         => now(),
            ]);
        });

        app(SubscriptionService::class)->forgetSupportersCache();
        app(DiscordNotifier::class)->sendFantasyMonthlyWinner(
            $periodKey,
            $winner->name,
            (int) $winner->month_points,
            $gems,
            $auraGranted
        );

        return [
            'status'       => 'paid',
            'period_key'   => $periodKey,
            'winner_name'  => $winner->name,
            'points'       => (int) $winner->month_points,
            'gems'         => $gems,
            'aura_granted' => $auraGranted,
        ];
    }

    private function grantOneMonthAura(int $userId, string $periodKey): bool
    {
        try {
            $active = Subscription::where('user_id', $userId)
                ->where('status', 'active')
                ->where(function ($q) {
                    $q->whereNull('ended_at')->orWhere('ended_at', '>', now());
                })
                ->latest('id')
                ->first();

            if ($active && $active->ended_at) {
                $active->ended_at = $active->ended_at->copy()->addMonth();
                $active->save();
                return true;
            }

            $plan = Plan::where('slug', 'bronce')->first() ?? Plan::orderBy('id')->first();
            if (!$plan) {
                return false;
            }

            Subscription::create([
                'user_id'                => $userId,
                'plan_id'                => $plan->id,
                'period'                 => 'monthly',
                'paypal_subscription_id' => 'FANTASY_MONTHLY_' . $periodKey . '_' . $userId,
                'status'                 => 'active',
                'started_at'             => now(),
                'ended_at'               => now()->addMonth(),
            ]);

            return true;
        } catch (\Throwable $e) {
            Log::warning('FantasyRewardsService: No se pudo otorgar Aura mensual: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * A.4: Evalúa progreso de todos los logros para un mánager.
     */
    public function getAchievementsStatus(FantasyManager $manager): array
    {
        $claimedRows = DB::table('fantasy_achievements')
            ->where('fantasy_manager_id', $manager->id)
            ->pluck('claimed_at', 'achievement_key')
            ->all();

        $rosterCount = FantasyRoster::where('fantasy_manager_id', $manager->id)->count();
        $hasCyber = FantasyRoster::where('fantasy_manager_id', $manager->id)
            ->where('level_multiplier', '>=', 1.5)
            ->exists();

        $maxEquippedOnOne = (int) (DB::table('fantasy_items')
            ->where('fantasy_manager_id', $manager->id)
            ->whereNotNull('fantasy_roster_id')
            ->selectRaw('COUNT(DISTINCT slot_type) as slots_count')
            ->groupBy('fantasy_roster_id')
            ->orderByDesc('slots_count')
            ->value('slots_count') ?? 0);

        $maxSingleTournament = (int) (DB::table('points_log')
            ->where('user_id', $manager->user_id)
            ->where('modo', 'fantasy_reward')
            ->selectRaw('SUM(puntos) as ev_pts')
            ->groupBy('event_id')
            ->orderByDesc('ev_pts')
            ->value('ev_pts') ?? 0);

        $progressByKey = [
            'first_points'    => (int) $manager->total_points,
            'streak_7'        => (int) ($manager->login_streak ?? 0),
            'streak_30'       => (int) ($manager->login_streak ?? 0),
            'captain_20'      => $maxSingleTournament,
            'collector_10'    => $rosterCount,
            'cyber_evolution' => $hasCyber ? 1 : 0,
            'equipped_4'      => $maxEquippedOnOne,
            'points_100'      => (int) $manager->total_points,
        ];

        $result = [];
        foreach (self::ACHIEVEMENTS as $key => $meta) {
            $progress = $progressByKey[$key] ?? 0;
            $target = $meta['target'];
            $completed = $progress >= $target;
            $claimed = !empty($claimedRows[$key]);

            $result[] = [
                'key'         => $key,
                'title'       => $meta['title'],
                'description' => $meta['description'],
                'coins'       => $meta['coins'],
                'gems'        => $meta['gems'],
                'progress'    => min($progress, $target),
                'target'      => $target,
                'completed'   => $completed,
                'claimed'     => $claimed,
                'can_claim'   => $completed && !$claimed,
            ];
        }

        return $result;
    }

    /**
     * A.4: Reclama la recompensa de un logro completado de forma atómica.
     */
    public function claimAchievement(int $userId, string $achievementKey): array
    {
        if (!isset(self::ACHIEVEMENTS[$achievementKey])) {
            throw new \InvalidArgumentException('Logro no reconocido.');
        }

        return DB::transaction(function () use ($userId, $achievementKey) {
            $manager = FantasyManager::where('user_id', $userId)->lockForUpdate()->first();
            if (!$manager) {
                throw new \RuntimeException('No se encontró tu perfil de mánager.');
            }

            $alreadyClaimed = DB::table('fantasy_achievements')
                ->where('fantasy_manager_id', $manager->id)
                ->where('achievement_key', $achievementKey)
                ->whereNotNull('claimed_at')
                ->lockForUpdate()
                ->exists();

            if ($alreadyClaimed) {
                throw new \RuntimeException('Este logro ya fue reclamado.');
            }

            $statuses = collect($this->getAchievementsStatus($manager))->keyBy('key');
            $item = $statuses->get($achievementKey);

            if (!$item || !$item['completed']) {
                throw new \RuntimeException('Todavía no cumples los requisitos de este logro.');
            }

            $meta = self::ACHIEVEMENTS[$achievementKey];
            if ($meta['coins'] > 0) {
                $manager->increment('coins_balance', $meta['coins']);
            }
            if ($meta['gems'] > 0) {
                $manager->increment('gems_balance', $meta['gems']);
            }

            DB::table('fantasy_achievements')->updateOrInsert(
                [
                    'fantasy_manager_id' => $manager->id,
                    'achievement_key'    => $achievementKey,
                ],
                [
                    'reward_coins' => $meta['coins'],
                    'reward_gems'  => $meta['gems'],
                    'claimed_at'   => now(),
                    'updated_at'   => now(),
                    'created_at'   => now(),
                ]
            );

            $manager->refresh();

            return [
                'message' => "🏅 ¡Logro '{$meta['title']}' reclamado! +{$meta['coins']} ⟠ y +{$meta['gems']} 💎",
                'wallet'  => ['coins' => $manager->coins_balance, 'gems' => $manager->gems_balance],
            ];
        });
    }

    /**
     * 2.3: Evalúa progreso de las 3 misiones semanales del mánager.
     */
    public function getWeeklyMissionsStatus(FantasyManager $manager): array
    {
        $now = now();
        $weekKey = $now->format('o-\WW');
        $weekStart = $now->copy()->startOfWeek(Carbon::MONDAY);

        $claimedRows = DB::table('fantasy_weekly_missions')
            ->where('fantasy_manager_id', $manager->id)
            ->where('week_key', $weekKey)
            ->pluck('claimed_at', 'mission_key')
            ->all();

        $todayStr = $now->toDateString();
        $next5Str = $now->copy()->addDays(5)->toDateString();

        $upcomingStarters = DB::table('fantasy_rosters as fr')
            ->join('fantasy_real_players as frp', 'fr.fantasy_real_player_id', '=', 'frp.id')
            ->join('assist_user_event as aue', 'frp.user_id', '=', 'aue.user_id')
            ->join('events as e', 'aue.event_id', '=', 'e.id')
            ->where('fr.fantasy_manager_id', $manager->id)
            ->where('fr.status', 'starter')
            ->whereIn('e.beys', ['ranking', 'rankingplus'])
            ->whereIn('e.status', ['OPEN', 'INSCRIPCION', 'LIVE'])
            ->whereBetween('e.date', [$todayStr, $next5Str])
            ->distinct()
            ->count('fr.id');

        $suppliesThisWeek = DB::table('fantasy_items')
            ->where('fantasy_manager_id', $manager->id)
            ->where('created_at', '>=', $weekStart)
            ->count();

        $pointsThisWeek = (int) DB::table('points_log')
            ->where('user_id', $manager->user_id)
            ->where('modo', 'fantasy_reward')
            ->where('created_at', '>=', $weekStart)
            ->sum('puntos');

        $progressByKey = [
            'lineup_upcoming' => $upcomingStarters,
            'open_supply'     => $suppliesThisWeek,
            'score_10_week'   => $pointsThisWeek,
        ];

        $missions = [];
        foreach (self::WEEKLY_MISSIONS as $key => $meta) {
            $progress = $progressByKey[$key] ?? 0;
            $target = $meta['target'];
            $completed = $progress >= $target;
            $claimed = !empty($claimedRows[$key]);

            $missions[] = [
                'key'         => $key,
                'title'       => $meta['title'],
                'description' => $meta['description'],
                'coins'       => $meta['coins'],
                'gems'        => $meta['gems'],
                'progress'    => min($progress, $target),
                'target'      => $target,
                'completed'   => $completed,
                'claimed'     => $claimed,
                'can_claim'   => $completed && !$claimed,
            ];
        }

        return [
            'week_key' => $weekKey,
            'missions' => $missions,
        ];
    }

    /**
     * 2.3: Reclama una misión semanal completada de forma atómica.
     */
    public function claimWeeklyMission(int $userId, string $missionKey): array
    {
        if (!isset(self::WEEKLY_MISSIONS[$missionKey])) {
            throw new \InvalidArgumentException('Misión semanal no reconocida.');
        }

        $weekKey = now()->format('o-\WW');

        return DB::transaction(function () use ($userId, $missionKey, $weekKey) {
            $manager = FantasyManager::where('user_id', $userId)->lockForUpdate()->first();
            if (!$manager) {
                throw new \RuntimeException('No se encontró tu perfil de mánager.');
            }

            $already = DB::table('fantasy_weekly_missions')
                ->where('fantasy_manager_id', $manager->id)
                ->where('week_key', $weekKey)
                ->where('mission_key', $missionKey)
                ->whereNotNull('claimed_at')
                ->lockForUpdate()
                ->exists();

            if ($already) {
                throw new \RuntimeException('Esta misión semanal ya fue cobrada.');
            }

            $status = $this->getWeeklyMissionsStatus($manager);
            $mission = collect($status['missions'])->firstWhere('key', $missionKey);

            if (!$mission || !$mission['completed']) {
                throw new \RuntimeException('Todavía no has completado esta misión semanal.');
            }

            $meta = self::WEEKLY_MISSIONS[$missionKey];
            if ($meta['coins'] > 0) {
                $manager->increment('coins_balance', $meta['coins']);
            }
            if ($meta['gems'] > 0) {
                $manager->increment('gems_balance', $meta['gems']);
            }

            DB::table('fantasy_weekly_missions')->updateOrInsert(
                [
                    'fantasy_manager_id' => $manager->id,
                    'week_key'           => $weekKey,
                    'mission_key'        => $missionKey,
                ],
                [
                    'reward_coins' => $meta['coins'],
                    'reward_gems'  => $meta['gems'],
                    'claimed_at'   => now(),
                    'updated_at'   => now(),
                    'created_at'   => now(),
                ]
            );

            $manager->refresh();

            return [
                'message' => "🎯 ¡Misión '{$meta['title']}' completada! +{$meta['coins']} ⟠ y +{$meta['gems']} 💎",
                'wallet'  => ['coins' => $manager->coins_balance, 'gems' => $manager->gems_balance],
            ];
        });
    }

    /**
     * 2.6: Obtiene (o empareja automáticamente) el Duelo 1v1 semanal del mánager.
     */
    public function getOrCreateCurrentDuel(FantasyManager $manager): ?array
    {
        $now = now();
        $weekKey = $now->format('o-\WW');
        $weekStart = $now->copy()->startOfWeek(Carbon::MONDAY);

        $duel = DB::table('fantasy_weekly_duels')
            ->where('week_key', $weekKey)
            ->where(function ($q) use ($manager) {
                $q->where('manager1_id', $manager->id)->orWhere('manager2_id', $manager->id);
            })
            ->first();

        if (!$duel) {
            // Buscar un rival activo sin duelo esta semana con puntuación similar
            $busyIds = DB::table('fantasy_weekly_duels')
                ->where('week_key', $weekKey)
                ->get(['manager1_id', 'manager2_id'])
                ->flatMap(fn($r) => [$r->manager1_id, $r->manager2_id])
                ->unique()
                ->all();
            $busyIds[] = $manager->id;

            $opponent = DB::table('fantasy_managers as fm')
                ->whereNotIn('fm.id', $busyIds)
                ->whereExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('fantasy_rosters as fr')
                        ->whereColumn('fr.fantasy_manager_id', 'fm.id')
                        ->where('fr.status', 'starter');
                })
                ->orderByRaw('ABS(fm.total_points - ?) ASC', [(int) $manager->total_points])
                ->first();

            if ($opponent) {
                $id = DB::table('fantasy_weekly_duels')->insertGetId([
                    'week_key'        => $weekKey,
                    'manager1_id'     => $manager->id,
                    'manager2_id'     => $opponent->id,
                    'manager1_points' => 0,
                    'manager2_points' => 0,
                    'status'          => 'active',
                    'reward_coins'    => 250,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
                $duel = DB::table('fantasy_weekly_duels')->where('id', $id)->first();
            }
        }

        if (!$duel) {
            return null;
        }

        $isM1 = ((int) $duel->manager1_id === (int) $manager->id);
        $opponentManagerId = $isM1 ? (int) $duel->manager2_id : (int) $duel->manager1_id;

        $opp = DB::table('fantasy_managers as fm')
            ->join('users as u', 'fm.user_id', '=', 'u.id')
            ->where('fm.id', $opponentManagerId)
            ->select('fm.id', 'fm.user_id', 'u.name', 'fm.sponsor_badge', 'fm.h2h_win_streak')
            ->first();

        if (!$opp) {
            return null;
        }

        $myPts = (int) DB::table('points_log')
            ->where('user_id', $manager->user_id)
            ->where('modo', 'fantasy_reward')
            ->where('created_at', '>=', $weekStart)
            ->sum('puntos');

        $oppPts = (int) DB::table('points_log')
            ->where('user_id', $opp->user_id)
            ->where('modo', 'fantasy_reward')
            ->where('created_at', '>=', $weekStart)
            ->sum('puntos');

        return [
            'week_key'        => $weekKey,
            'my_points'       => $myPts,
            'opponent_points' => $oppPts,
            'opponent_name'   => $opp->name,
            'opponent_badge'  => $opp->sponsor_badge,
            'my_streak'       => (int) ($manager->h2h_win_streak ?? 0),
            'my_wins'         => (int) ($manager->h2h_wins ?? 0),
            'reward_coins'    => (int) $duel->reward_coins,
            'status'          => $duel->status,
        ];
    }

    /**
     * 2.6: Cierra y reparte premios de los Duelos 1v1 de la semana anterior (invocado en el cron semanal).
     */
    public function resolveWeeklyDuels(?Carbon $referenceDate = null): array
    {
        $ref = ($referenceDate ?? now())->copy()->subWeek();
        $start = $ref->copy()->startOfWeek(Carbon::MONDAY);
        $end = $ref->copy()->endOfWeek(Carbon::SUNDAY);
        $weekKey = $start->format('o-\WW');

        $activeDuels = DB::table('fantasy_weekly_duels')
            ->where('week_key', $weekKey)
            ->where('status', 'active')
            ->get();

        $resolved = 0;

        foreach ($activeDuels as $duel) {
            DB::transaction(function () use ($duel, $start, $end, &$resolved) {
                $locked = DB::table('fantasy_weekly_duels')->where('id', $duel->id)->lockForUpdate()->first();
                if (!$locked || $locked->status !== 'active') {
                    return;
                }

                $m1 = FantasyManager::where('id', $locked->manager1_id)->lockForUpdate()->first();
                $m2 = FantasyManager::where('id', $locked->manager2_id)->lockForUpdate()->first();
                if (!$m1 || !$m2) {
                    return;
                }

                $p1 = (int) DB::table('points_log')
                    ->where('user_id', $m1->user_id)
                    ->where('modo', 'fantasy_reward')
                    ->whereBetween('created_at', [$start, $end])
                    ->sum('puntos');

                $p2 = (int) DB::table('points_log')
                    ->where('user_id', $m2->user_id)
                    ->where('modo', 'fantasy_reward')
                    ->whereBetween('created_at', [$start, $end])
                    ->sum('puntos');

                $winnerId = null;
                if ($p1 > $p2) {
                    $winnerId = $m1->id;
                    $m1->increment('coins_balance', (int) $locked->reward_coins);
                    $m1->increment('gems_balance', 20);
                    $m1->increment('h2h_wins', 1);
                    $m1->increment('h2h_win_streak', 1);
                    $m2->update(['h2h_win_streak' => 0]);
                } elseif ($p2 > $p1) {
                    $winnerId = $m2->id;
                    $m2->increment('coins_balance', (int) $locked->reward_coins);
                    $m2->increment('gems_balance', 20);
                    $m2->increment('h2h_wins', 1);
                    $m2->increment('h2h_win_streak', 1);
                    $m1->update(['h2h_win_streak' => 0]);
                } elseif ($p1 > 0) {
                    // Empate con puntuación: ambos reciben 100 créditos
                    $m1->increment('coins_balance', 100);
                    $m2->increment('coins_balance', 100);
                }

                DB::table('fantasy_weekly_duels')->where('id', $locked->id)->update([
                    'manager1_points'   => $p1,
                    'manager2_points'   => $p2,
                    'winner_manager_id' => $winnerId,
                    'status'            => 'completed',
                    'updated_at'        => now(),
                ]);

                $resolved++;
            });
        }

        return ['week_key' => $weekKey, 'resolved' => $resolved];
    }
}
