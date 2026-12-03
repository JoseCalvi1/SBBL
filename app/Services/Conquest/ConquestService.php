<?php

namespace App\Services\Conquest;

use App\Models\Team;
use App\Models\User;
use App\Models\WordleWinner;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ConquestService
{
    private const CYCLE_EPOCH = '2026-01-05';

    /**
     * Mapa de adyacencia terrestre/marítima entre provincias para Líneas de Suministro.
     */
    private const ADJACENCY_MAP = [
        'alava' => ['vizcaya', 'guipuzcoa', 'navarra', 'rioja', 'burgos'],
        'albacete' => ['cuenca', 'valencia', 'alicante', 'murcia', 'granada', 'jaen', 'ciudad-real'],
        'alicante' => ['valencia', 'albacete', 'murcia'],
        'almeria' => ['murcia', 'granada'],
        'asturias' => ['lugo', 'leon', 'cantabria'],
        'avila' => ['valladolid', 'segovia', 'madrid', 'toledo', 'caceres', 'salamanca'],
        'badajoz' => ['caceres', 'toledo', 'ciudad-real', 'cordoba', 'sevilla', 'huelva'],
        'barcelona' => ['girona', 'lleida', 'tarragona', 'baleares'],
        'burgos' => ['cantabria', 'vizcaya', 'alava', 'rioja', 'soria', 'segovia', 'valladolid', 'palencia'],
        'caceres' => ['salamanca', 'avila', 'toledo', 'badajoz'],
        'cadiz' => ['huelva', 'sevilla', 'malaga', 'ceuta'],
        'cantabria' => ['asturias', 'leon', 'palencia', 'burgos', 'vizcaya'],
        'castellon' => ['tarragona', 'teruel', 'valencia'],
        'ceuta' => ['cadiz', 'malaga'],
        'ciudad-real' => ['toledo', 'cuenca', 'albacete', 'jaen', 'cordoba', 'badajoz'],
        'cordoba' => ['badajoz', 'ciudad-real', 'jaen', 'granada', 'malaga', 'sevilla'],
        'coruna' => ['lugo', 'pontevedra'],
        'cuenca' => ['guadalajara', 'teruel', 'valencia', 'albacete', 'ciudad-real', 'toledo', 'madrid'],
        'girona' => ['barcelona', 'lleida'],
        'granada' => ['cordoba', 'jaen', 'albacete', 'murcia', 'almeria', 'malaga', 'melilla'],
        'guadalajara' => ['segovia', 'soria', 'zaragoza', 'teruel', 'cuenca', 'madrid'],
        'guipuzcoa' => ['vizcaya', 'alava', 'navarra'],
        'huelva' => ['badajoz', 'sevilla', 'cadiz', 'las-palmas', 'tenerife'],
        'huesca' => ['navarra', 'zaragoza', 'lleida'],
        'baleares' => ['barcelona', 'tarragona', 'valencia'],
        'jaen' => ['ciudad-real', 'albacete', 'granada', 'cordoba'],
        'rioja' => ['alava', 'navarra', 'zaragoza', 'soria', 'burgos'],
        'las-palmas' => ['tenerife', 'huelva', 'cadiz'],
        'leon' => ['asturias', 'cantabria', 'palencia', 'valladolid', 'zamora', 'ourense', 'lugo'],
        'lleida' => ['huesca', 'zaragoza', 'tarragona', 'barcelona', 'girona'],
        'lugo' => ['coruna', 'pontevedra', 'ourense', 'leon', 'asturias'],
        'madrid' => ['segovia', 'guadalajara', 'cuenca', 'toledo', 'avila'],
        'malaga' => ['cadiz', 'sevilla', 'cordoba', 'granada', 'ceuta', 'melilla'],
        'melilla' => ['malaga', 'granada', 'almeria'],
        'murcia' => ['albacete', 'alicante', 'almeria', 'granada'],
        'navarra' => ['guipuzcoa', 'alava', 'rioja', 'zaragoza', 'huesca'],
        'ourense' => ['pontevedra', 'lugo', 'leon', 'zamora'],
        'palencia' => ['cantabria', 'burgos', 'valladolid', 'leon'],
        'pontevedra' => ['coruna', 'lugo', 'ourense'],
        'salamanca' => ['zamora', 'valladolid', 'avila', 'caceres'],
        'tenerife' => ['las-palmas', 'huelva', 'cadiz'],
        'segovia' => ['valladolid', 'burgos', 'soria', 'guadalajara', 'madrid', 'avila'],
        'sevilla' => ['badajoz', 'cordoba', 'malaga', 'cadiz', 'huelva'],
        'soria' => ['burgos', 'rioja', 'zaragoza', 'guadalajara', 'segovia'],
        'tarragona' => ['lleida', 'barcelona', 'castellon', 'teruel', 'zaragoza', 'baleares'],
        'teruel' => ['zaragoza', 'tarragona', 'castellon', 'valencia', 'cuenca', 'guadalajara'],
        'toledo' => ['madrid', 'cuenca', 'ciudad-real', 'badajoz', 'caceres', 'avila'],
        'valencia' => ['castellon', 'teruel', 'cuenca', 'albacete', 'alicante', 'baleares'],
        'valladolid' => ['leon', 'palencia', 'burgos', 'segovia', 'avila', 'salamanca', 'zamora'],
        'vizcaya' => ['cantabria', 'burgos', 'alava', 'guipuzcoa'],
        'zamora' => ['ourense', 'leon', 'valladolid', 'salamanca'],
        'zaragoza' => ['navarra', 'huesca', 'lleida', 'tarragona', 'teruel', 'guadalajara', 'soria', 'rioja'],
    ];

    private const MODIFIERS = [
        [
            'code' => 'supply_fever',
            'name' => 'Fiebre de Suministros',
            'desc' => 'La Ruleta Diaria y el Wordle otorgan x2 Lagartos durante este ciclo.',
        ],
        [
            'code' => 'total_siege',
            'name' => 'Asedio Total',
            'desc' => 'Los puntos ganados en torneos presenciales valen x1.5 en Conquista.',
        ],
        [
            'code' => 'fortified_wilds',
            'name' => 'Resistencia Neutral',
            'desc' => 'Las zonas neutrales defienden con 30 pts base de guarnición.',
        ],
        [
            'code' => 'xtreme_blitz',
            'name' => 'Frontera Caliente',
            'desc' => 'El bonus por atacar desde una provincia fronteriza sube al +30%.',
        ],
        [
            'code' => 'standard_war',
            'name' => 'Guerra Abierta',
            'desc' => 'Combate táctico estándar sin anomalías climáticas.',
        ],
    ];

    /**
     * Contexto temporal determinista del turno quincenal.
     */
    public function getTurnContext(?Carbon $now = null): array
    {
        $now = ($now ? $now->copy() : Carbon::now());
        $epoch = Carbon::parse(self::CYCLE_EPOCH)->startOfWeek();
        $currentWeekStart = $now->copy()->startOfWeek();

        $weeksSinceEpoch = $epoch->diffInWeeks($currentWeekStart, false);
        $weekInCycle = (($weeksSinceEpoch % 2) + 2) % 2;
        $isResolutionWeek = ($weekInCycle === 1);

        if ($isResolutionWeek) {
            $startDate = $currentWeekStart->copy()->subWeek();
            $nextClose = $now->copy()->endOfWeek()->setTime(23, 59, 59);
        } else {
            $startDate = $currentWeekStart->copy();
            $nextClose = $now->copy()->addWeek()->endOfWeek()->setTime(23, 59, 59);
        }

        if ($isResolutionWeek && $now->dayOfWeek === Carbon::SUNDAY && $now->hour >= 23) {
            $nextClose = $now->copy()->setTime(23, 59, 59);
        }

        $isWeekend = $now->isWeekend();
        $isConquestPhase = ($isResolutionWeek && $isWeekend);
        $votingEnabled = !$isConquestPhase;

        if ($isConquestPhase) {
            $phaseName = 'FASE DE CONQUISTA (RESOLUCIÓN)';
            $phaseColor = 'text-red-500';
        } elseif (!$isResolutionWeek) {
            $phaseName = 'FASE DE DESGASTE (SEMANA 1/2)';
            $phaseColor = 'text-yellow-500';
        } else {
            $phaseName = 'FASE FINAL (SEMANA 2/2)';
            $phaseColor = 'text-green-500';
        }

        $turnNumber = max(1, intdiv(max(0, $weeksSinceEpoch), 2) + 1);
        $modifier = $this->getOrCreateTurnModifier($turnNumber);

        return [
            'now' => $now,
            'start_date' => $startDate,
            'next_close' => $nextClose,
            'is_resolution_week' => $isResolutionWeek,
            'is_weekend' => $isWeekend,
            'is_conquest_phase' => $isConquestPhase,
            'voting_enabled' => $votingEnabled,
            'phase_name' => $phaseName,
            'phase_color' => $phaseColor,
            'current_round' => $turnNumber,
            'next_round' => $turnNumber + 1,
            'modifier' => $modifier,
        ];
    }

    /**
     * Obtiene o inicializa el modificador global ("Clima de Guerra") del turno.
     */
    public function getOrCreateTurnModifier(int $turnNumber): array
    {
        $row = DB::table('conquest_turns')->where('turn_number', $turnNumber)->first();
        if ($row) {
            return [
                'code' => $row->modifier_code,
                'name' => $row->modifier_name,
                'desc' => $row->modifier_desc,
            ];
        }

        $picked = self::MODIFIERS[$turnNumber % count(self::MODIFIERS)];
        DB::table('conquest_turns')->insertOrIgnore([
            'turn_number' => $turnNumber,
            'modifier_code' => $picked['code'],
            'modifier_name' => $picked['name'],
            'modifier_desc' => $picked['desc'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $picked;
    }

    public function getPointsTable(int $count): array
    {
        if ($count >= 33) return [7, 6, 5, 4, 3, 2, 1];
        if ($count >= 25) return [6, 5, 4, 3, 2, 1, 1];
        if ($count >= 17) return [5, 4, 3, 2, 1, 1, 1];
        if ($count >= 9)  return [4, 3, 2, 1, 1, 1, 1];
        if ($count >= 6)  return [3, 2, 1, 1, 1, 1, 1];
        return [2, 1, 1, 1, 1, 1, 1];
    }

    /**
     * Calcula en lote los puntos de torneo de múltiples usuarios.
     */
    public function calculateUsersTournamentPoints(array $userIds, Carbon $startDate, ?Carbon $endDate = null, string $modifierCode = 'standard_war'): array
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (empty($userIds)) {
            return [];
        }

        $endDate = $endDate ? $endDate->copy() : Carbon::now()->endOfWeek();

        $participations = DB::table('assist_user_event')
            ->join('events', 'assist_user_event.event_id', '=', 'events.id')
            ->whereIn('assist_user_event.user_id', $userIds)
            ->whereBetween('events.date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->whereNotNull('assist_user_event.puesto')
            ->select('assist_user_event.user_id', 'assist_user_event.puesto', 'events.id as event_id')
            ->get();

        if ($participations->isEmpty()) {
            return array_fill_keys($userIds, 0);
        }

        $eventIds = $participations->pluck('event_id')->unique()->values()->all();

        $participantsByEvent = DB::table('assist_user_event')
            ->whereIn('event_id', $eventIds)
            ->select('event_id', DB::raw('COUNT(*) as total'))
            ->groupBy('event_id')
            ->pluck('total', 'event_id');

        $pointsByUser = array_fill_keys($userIds, 0);

        foreach ($participations as $part) {
            $eventCount = (int) ($participantsByEvent[$part->event_id] ?? 0);
            $table = $this->getPointsTable($eventCount);
            $index = ((int) $part->puesto) - 1;
            $pointsByUser[(int) $part->user_id] += $table[$index] ?? 1;
        }

        if ($modifierCode === 'total_siege') {
            foreach ($pointsByUser as $uid => $pts) {
                $pointsByUser[$uid] = (int) round($pts * 1.5);
            }
        }

        return $pointsByUser;
    }

    /**
     * Devuelve en lote las provincias (en minúsculas) donde cada usuario jugó torneo en el ciclo (Impulso Local +25%).
     */
    public function calculateUsersLocalProvinces(array $userIds, Carbon $startDate, ?Carbon $endDate = null): array
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (empty($userIds)) {
            return [];
        }

        $endDate = $endDate ? $endDate->copy() : Carbon::now()->endOfWeek();

        $rows = DB::table('assist_user_event')
            ->join('events', 'assist_user_event.event_id', '=', 'events.id')
            ->leftJoin('provinces', 'events.province_id', '=', 'provinces.id')
            ->whereIn('assist_user_event.user_id', $userIds)
            ->whereBetween('events.date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->select('assist_user_event.user_id', 'provinces.name as province_name')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            if (!$row->province_name) {
                continue;
            }
            $map[(int) $row->user_id][mb_strtolower(trim($row->province_name))] = true;
        }

        return $map;
    }

    public function computeBasePower(int $userTournamentPoints, float $teamPoints, ?string $faction = null): float
    {
        $rankMultiplier = 1 + ($teamPoints / 100);
        $power = (10 + $userTournamentPoints) * $rankMultiplier;

        if ($faction === 'bakuten') {
            $power += 2;
        }

        return $power;
    }

    /**
     * Comprueba si un equipo controla alguna provincia adyacente a $targetSlug.
     */
    public function hasAdjacentTerritory(int $teamId, string $targetSlug, Collection $zonesBySlug): bool
    {
        $neighbors = self::ADJACENCY_MAP[$targetSlug] ?? [];
        foreach ($neighbors as $neighborSlug) {
            $neighborZone = $zonesBySlug->get($neighborSlug);
            if ($neighborZone && (int) $neighborZone->team_id === $teamId) {
                return true;
            }
        }
        return false;
    }

    /**
     * Devuelve las Comunidades Autónomas controladas al 100% por cada equipo (+10% Defensa Global).
     */
    public function getTeamControlledRegions(Collection $zones): array
    {
        $byRegion = [];
        foreach ($zones as $zone) {
            if (!$zone->region) {
                continue;
            }
            $byRegion[$zone->region][] = (int) ($zone->team_id ?? 0);
        }

        $controlled = [];
        foreach ($byRegion as $regionName => $owners) {
            $uniqueOwners = array_unique($owners);
            if (count($uniqueOwners) === 1 && $uniqueOwners[0] > 0) {
                $controlled[$uniqueOwners[0]][] = $regionName;
            }
        }

        return $controlled;
    }

    /**
     * Ranking global ponderando Capitales x2 y provincias normales x1.
     */
    public function getGlobalLeaderboard(Collection $zones, Collection $teamsCache): Collection
    {
        $scores = [];
        foreach ($zones as $zone) {
            if (!$zone->team_id || !isset($teamsCache[$zone->team_id])) {
                continue;
            }
            $tid = (int) $zone->team_id;
            if (!isset($scores[$tid])) {
                $scores[$tid] = [
                    'team' => $teamsCache[$tid],
                    'zones' => 0,
                    'capitals' => 0,
                    'total' => 0,
                ];
            }
            $scores[$tid]['zones']++;
            if ($zone->is_capital) {
                $scores[$tid]['capitals']++;
                $scores[$tid]['total'] += 2;
            } else {
                $scores[$tid]['total'] += 1;
            }
        }

        return collect($scores)
            ->sortByDesc('total')
            ->values();
    }

    public function getTeamBuffMultipliers(int $teamId, Collection $activeBuffsByTeam): array
    {
        $attackMult = 1.0;
        $defenseMult = 1.0;

        if ($activeBuffsByTeam->has($teamId)) {
            foreach ($activeBuffsByTeam->get($teamId) as $buff) {
                if (str_starts_with($buff->item_code, 'buff_attack')) {
                    $attackMult *= (float) $buff->multiplier;
                }
                if (str_starts_with($buff->item_code, 'buff_defense')) {
                    $defenseMult *= (float) $buff->multiplier;
                }
            }
        }

        return ['attack' => $attackMult, 'defense' => $defenseMult];
    }

    public function calculateUserPower(User $user, Carbon $startDate, ?Collection $teamsCache = null, ?Collection $activeBuffsByTeam = null, string $modifierCode = 'standard_war'): int
    {
        $team = $user->active_team;
        if (!$team) {
            return 0;
        }

        $pointsMap = $this->calculateUsersTournamentPoints([$user->id], $startDate, null, $modifierCode);
        $myPoints = $pointsMap[$user->id] ?? 0;

        $teamData = $teamsCache ? ($teamsCache[$team->id] ?? $team) : $team;
        $teamPointsVal = (float) ($teamData->points_x3 ?? 0);

        $basePower = $this->computeBasePower($myPoints, $teamPointsVal, $user->faction);

        if ($activeBuffsByTeam) {
            $mults = $this->getTeamBuffMultipliers((int) $team->id, $activeBuffsByTeam);
            $basePower *= $mults['attack'];
        }

        return (int) round($basePower);
    }

    /**
     * Estadísticas de ataque por zona para el mapa y radar (incluyendo Frontera + Impulso Local).
     */
    public function buildZoneAttackStats(
        Carbon $startDate,
        ?Collection $teamsCache = null,
        ?Collection $activeBuffsByTeam = null,
        ?int $onlyZoneId = null,
        ?Collection $zones = null,
        string $modifierCode = 'standard_war'
    ): array {
        $teamsCache = $teamsCache ?? Team::select('id', 'name', 'color', 'points_x3')->get()->keyBy('id');
        $activeBuffsByTeam = $activeBuffsByTeam ?? DB::table('team_active_buffs')
            ->where('expires_at', '>', now())
            ->get()
            ->groupBy('team_id');

        $zones = $zones ?? \App\Models\Zone::all();
        $zonesById = $zones->keyBy('id');
        $zonesBySlug = $zones->keyBy('slug');

        $votesQuery = DB::table('conquest_votes')->where('created_at', '>=', $startDate);
        if ($onlyZoneId !== null) {
            $votesQuery->where('zone_id', $onlyZoneId);
        }

        $votes = $votesQuery->get();
        if ($votes->isEmpty()) {
            return [];
        }

        $userIds = $votes->pluck('user_id')->unique()->values()->all();
        $userPointsMap = $this->calculateUsersTournamentPoints($userIds, $startDate, null, $modifierCode);
        $localProvincesMap = $this->calculateUsersLocalProvinces($userIds, $startDate);
        $userFactions = User::whereIn('id', $userIds)->pluck('faction', 'id');

        $borderBonus = ($modifierCode === 'xtreme_blitz') ? 1.30 : 1.15;
        $teamAttackStats = [];

        foreach ($votes as $vote) {
            $zid = (int) $vote->zone_id;
            $tid = (int) $vote->team_id;
            $uid = (int) $vote->user_id;

            if (!isset($teamsCache[$tid]) || !isset($zonesById[$zid])) {
                continue;
            }

            $team = $teamsCache[$tid];
            $zone = $zonesById[$zid];
            $userTurnPoints = $userPointsMap[$uid] ?? 0;
            $faction = $userFactions[$uid] ?? null;

            $basePower = $this->computeBasePower($userTurnPoints, (float) ($team->points_x3 ?? 0), $faction);
            $mults = $this->getTeamBuffMultipliers($tid, $activeBuffsByTeam);
            $power = $basePower * $mults['attack'];

            // Bonus de frontera adyacente
            if ($this->hasAdjacentTerritory($tid, $zone->slug, $zonesBySlug)) {
                $power *= $borderBonus;
            }

            // Bonus Impulso Local (+25% si jugó torneo en esa provincia)
            $zoneNameKey = mb_strtolower(trim($zone->name));
            if (!empty($localProvincesMap[$uid][$zoneNameKey])) {
                $power *= 1.25;
            }

            $damage = (int) round($power);

            if (!isset($teamAttackStats[$zid])) {
                $teamAttackStats[$zid] = ['total_power' => 0, 'teams' => []];
            }

            if (!isset($teamAttackStats[$zid]['teams'][$tid])) {
                $teamAttackStats[$zid]['teams'][$tid] = [
                    'id' => $tid,
                    'name' => $team->name,
                    'color' => $team->color ?? '#ffffff',
                    'votes' => 0,
                ];
            }

            $teamAttackStats[$zid]['teams'][$tid]['votes'] += $damage;
            $teamAttackStats[$zid]['total_power'] += $damage;
        }

        foreach ($teamAttackStats as &$zoneStat) {
            usort($zoneStat['teams'], fn ($a, $b) => $b['votes'] <=> $a['votes']);
            $zoneStat['teams'] = array_values($zoneStat['teams']);
            $zoneStat['total_votes'] = $zoneStat['total_power'];
        }
        unset($zoneStat);

        return $teamAttackStats;
    }

    /**
     * Misiones tácticas del ciclo (reclamables con recompensa en Lagartos).
     */
    public function getCycleMissions(User $user, Carbon $startDate, ?int $turnNumber = null): array
    {
        if ($turnNumber === null) {
            $turnNumber = $this->getTurnContext()['current_round'];
        }

        $team = $user->active_team;

        $myVote = DB::table('conquest_votes')
            ->where('user_id', $user->id)
            ->where('created_at', '>=', $startDate)
            ->orderByDesc('created_at')
            ->first();

        $tournamentsPlayed = DB::table('assist_user_event')
            ->join('events', 'assist_user_event.event_id', '=', 'events.id')
            ->where('assist_user_event.user_id', $user->id)
            ->where('events.date', '>=', $startDate->format('Y-m-d'))
            ->count();

        $wordleWins = WordleWinner::where('user_id', $user->id)
            ->where('won_at', '>=', $startDate->format('Y-m-d'))
            ->count();

        $coordinatedAllies = 0;
        if ($team && $myVote) {
            $coordinatedAllies = DB::table('conquest_votes')
                ->where('team_id', $team->id)
                ->where('zone_id', $myVote->zone_id)
                ->where('created_at', '>=', $startDate)
                ->distinct('user_id')
                ->count('user_id');
        }

        $claimedCodes = DB::table('conquest_mission_claims')
            ->where('user_id', $user->id)
            ->where('turn_number', $turnNumber)
            ->pluck('mission_code')
            ->flip();

        return [
            [
                'code' => 'deploy_vote',
                'icon' => '🎯',
                'title' => 'Despliegue Táctico',
                'desc' => 'Fija tu objetivo militar en el mapa durante este ciclo.',
                'current' => $myVote ? 1 : 0,
                'target' => 1,
                'reward' => 50,
                'completed' => (bool) $myVote,
                'claimed' => $claimedCodes->has('deploy_vote'),
            ],
            [
                'code' => 'play_tournament',
                'icon' => '🏆',
                'title' => 'Combate en Arena',
                'desc' => 'Participa en al menos 1 torneo oficial este ciclo para potenciar tu ataque.',
                'current' => min($tournamentsPlayed, 1),
                'target' => 1,
                'reward' => 150,
                'completed' => $tournamentsPlayed >= 1,
                'claimed' => $claimedCodes->has('play_tournament'),
            ],
            [
                'code' => 'wordle_streak',
                'icon' => '🔐',
                'title' => 'Descifrador de Red',
                'desc' => 'Completa el Wordle táctico 3 días en este ciclo.',
                'current' => min($wordleWins, 3),
                'target' => 3,
                'reward' => 200,
                'completed' => $wordleWins >= 3,
                'claimed' => $claimedCodes->has('wordle_streak'),
            ],
            [
                'code' => 'team_coord',
                'icon' => '⚔️',
                'title' => 'Frente Unido',
                'desc' => 'Coordina un ataque con 3+ miembros de tu equipo en la misma provincia.',
                'current' => min($coordinatedAllies, 3),
                'target' => 3,
                'reward' => 150,
                'completed' => $coordinatedAllies >= 3,
                'claimed' => $claimedCodes->has('team_coord'),
            ],
        ];
    }

    /**
     * Logros permanentes de Conquista del jugador.
     */
    public function getUserAchievements(User $user): array
    {
        $unlocked = DB::table('conquest_achievements')
            ->where('user_id', $user->id)
            ->pluck('unlocked_at', 'achievement_code');

        $catalog = [
            ['code' => 'first_deploy', 'icon' => '🚩', 'title' => 'Primer Despliegue', 'desc' => 'Envía tu primer voto militar en el mapa.'],
            ['code' => 'conqueror', 'icon' => '👑', 'title' => 'Conquistador', 'desc' => 'Participa en la conquista exitosa de un territorio.'],
            ['code' => 'fortress_keeper', 'icon' => '🛡️', 'title' => 'Muralla de Acero', 'desc' => 'Sal elegido MVP Defensivo o defiende un territorio bajo ataque.'],
            ['code' => 'local_hero', 'icon' => '📍', 'title' => 'Héroe Local', 'desc' => 'Ataca una provincia donde competiste en torneo presencial.'],
            ['code' => 'team_patron', 'icon' => '🦎', 'title' => 'Mecenas de Guerra', 'desc' => 'Dona Lagartos a la tesorería común de tu equipo.'],
            ['code' => 'wordle_cipher', 'icon' => '🔐', 'title' => 'Criptógrafo', 'desc' => 'Descifra al menos un código diario en el Mercado Negro.'],
        ];

        return array_map(function ($ach) use ($unlocked) {
            $ach['unlocked'] = $unlocked->has($ach['code']);
            $ach['unlocked_at'] = $unlocked->get($ach['code']);
            return $ach;
        }, $catalog);
    }

    public function unlockAchievement(int $userId, string $code): void
    {
        DB::table('conquest_achievements')->insertOrIgnore([
            'user_id' => $userId,
            'achievement_code' => $code,
            'unlocked_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
