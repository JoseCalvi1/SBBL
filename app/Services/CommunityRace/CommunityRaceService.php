<?php

namespace App\Services\CommunityRace;

use App\Models\CommunityRaceCycle;
use App\Models\CommunityRacePointLog;
use App\Models\CommunityRaceSquad;
use App\Models\CommunityRaceSquadMember;
use App\Models\CommunityRaceSquadMessage;
use App\Models\CommunityRaceStanding;
use App\Models\Event;
use App\Models\Profile;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CommunityRaceService
{
    public const RANKING_EVENT_TYPES = ['ranking', 'rankingplus'];

    public const PUESTO_MAP = [
        'primero'        => 0,
        'segundo'        => 1,
        'tercero'        => 2,
        'cuarto'         => 3,
        'quinto'         => 4,
        'sexto'          => 4,
        'septimo'        => 5,
        'octavo'         => 5,
        'noveno'         => 6,
        'decimo'         => 6,
        'undecimo'       => 6,
        'duodecimo'      => 6,
        'treceavo'       => 7,
        'decimotercero'  => 7,
        'decimocuarto'   => 7,
        'decimoquinto'   => 7,
        'decimosexto'    => 7,
        'diecisieteavo'  => 8,
        'decimoseptimo'  => 8,
    ];

    private const MONTH_NAMES_ES = [
        1 => 'Enero',
        2 => 'Febrero',
        3 => 'Marzo',
        4 => 'Abril',
        5 => 'Mayo',
        6 => 'Junio',
        7 => 'Julio',
        8 => 'Agosto',
        9 => 'Septiembre',
        10 => 'Octubre',
        11 => 'Noviembre',
        12 => 'Diciembre',
    ];

    private SquadNameGenerator $nameGenerator;

    public function __construct(?SquadNameGenerator $nameGenerator = null)
    {
        $this->nameGenerator = $nameGenerator ?? new SquadNameGenerator();
    }

    public function getStartMonth(): int
    {
        return (int) config('sbbl.community_race.start_month', 1);
    }

    public function getEndMonth(): int
    {
        return (int) config('sbbl.community_race.end_month', 5);
    }

    public function getDefaultSquadSize(): int
    {
        return max(2, (int) config('sbbl.community_race.squad_size', 5));
    }

    public function getMinTournamentsRequired(): int
    {
        return max(1, (int) config('sbbl.community_race.min_tournaments', 1));
    }

    public function isActiveWindow(?Carbon $date = null): bool
    {
        if (config('sbbl.community_race.force_active', false)) {
            return true;
        }

        $date = $date ?? Carbon::now();
        return $date->month >= $this->getStartMonth() && $date->month <= $this->getEndMonth();
    }

    /**
     * Devuelve el estado de lanzamiento / ventana activa para mostrar contador regresivo
     * antes de enero o activar automáticamente el modo entre enero y mayo.
     */
    public function getLaunchState(?Carbon $now = null): array
    {
        $now = $now ? $now->copy() : Carbon::now();
        $startMonth = $this->getStartMonth();
        $endMonth = $this->getEndMonth();
        $isActive = $this->isActiveWindow($now);

        if ($isActive) {
            $seasonYear = (int) $now->year;
            $nextStart = null;
        } else {
            $nextYear = ($now->month > $endMonth) ? ($now->year + 1) : $now->year;
            $seasonYear = $nextYear;
            $nextStart = Carbon::create($nextYear, $startMonth, 1, 0, 0, 0, $now->timezone);
        }

        return [
            'is_active' => $isActive,
            'season_year' => $seasonYear,
            'current_month' => (int) $now->month,
            'current_month_name' => self::MONTH_NAMES_ES[(int) $now->month] ?? '',
            'start_month' => $startMonth,
            'end_month' => $endMonth,
            'squad_size' => $this->getDefaultSquadSize(),
            'min_tournaments' => $this->getMinTournamentsRequired(),
            'next_start_iso' => $nextStart ? $nextStart->toIso8601String() : null,
            'next_start_timestamp' => $nextStart ? $nextStart->timestamp * 1000 : null,
            'next_start_label' => $nextStart
                ? ('1 de ' . (self::MONTH_NAMES_ES[$startMonth] ?? 'Enero') . ' de ' . $nextStart->year)
                : null,
        ];
    }

    /**
     * Tabla oficial de tramos de puntos SBBL (espejo exacto de EventController::getPointsTable).
     */
    public function getPointsTable(int $count): array
    {
        if ($count >= 57) return [10, 9, 8, 7, 6, 5, 4, 3, 2, 1];
        if ($count >= 49) return [9, 8, 7, 6, 5, 4, 3, 2, 1, 1];
        if ($count >= 41) return [8, 7, 6, 5, 4, 3, 2, 1, 1, 1];
        if ($count >= 33) return [7, 6, 5, 4, 3, 2, 1, 1, 1, 1];
        if ($count >= 25) return [6, 5, 4, 3, 2, 1, 1, 1, 1, 1];
        if ($count >= 17) return [5, 4, 3, 2, 1, 1, 1, 1, 1, 1];
        if ($count >= 9)  return [4, 3, 2, 1, 1, 1, 1, 1, 1, 1];
        if ($count >= 6)  return [3, 2, 1, 1, 1, 1, 1, 1, 1, 1];
        return [2, 1, 1, 1, 1, 1, 1, 1, 1, 1];
    }

    /**
     * Calcula los puntos oficiales de un evento a partir de assist_user_event
     * (permite puntuar en Community Race nada más cerrar el evento en el Hub).
     *
     * @return array<int, int> Mapa [user_id => puntos]
     */
    public function calculateOfficialPointsForEvent(Event $event): array
    {
        if (!in_array($event->beys, self::RANKING_EVENT_TYPES, true)) {
            return [];
        }

        $participantes = DB::table('assist_user_event')
            ->where('event_id', $event->id)
            ->whereNotNull('puesto')
            ->where('puesto', '!=', '')
            ->whereNotIn('puesto', ['nopresentado', 'dropped', 'active', 'participante'])
            ->get(['user_id', 'puesto']);

        if ($participantes->isEmpty()) {
            return [];
        }

        $pointsTable = $this->getPointsTable($participantes->count());
        $result = [];

        foreach ($participantes as $p) {
            $puesto = strtolower(trim((string) $p->puesto));
            $index = self::PUESTO_MAP[$puesto] ?? null;
            $result[(int) $p->user_id] = ($index !== null) ? (int) $pointsTable[$index] : 1;
        }

        return $result;
    }

    /**
     * Obtiene o crea el ciclo correspondiente a una fecha dentro de enero–mayo.
     */
    public function ensureCycleForDate(?Carbon $date = null): ?CommunityRaceCycle
    {
        $date = $date ? $date->copy() : Carbon::now();
        if (!$this->isActiveWindow($date)) {
            return null;
        }

        $year = (int) $date->year;
        $month = (int) $date->month;
        $code = sprintf('%04d-%02d', $year, $month);

        return CommunityRaceCycle::firstOrCreate(
            ['season_year' => $year, 'month' => $month],
            [
                'code' => $code,
                'squad_size' => $this->getDefaultSquadSize(),
                'status' => 'active',
                'starts_at' => $date->copy()->startOfMonth()->toDateString(),
                'ends_at' => $date->copy()->endOfMonth()->toDateString(),
            ]
        );
    }

    /**
     * Sincroniza los puntos de un evento de ranking en Community Race.
     * Idempotente: puede llamarse al cerrar en el Hub (PENDING) y de nuevo al validar (CLOSED).
     *
     * @param  array<int, int>|null  $explicitPointsByUser
     */
    public function syncEventPoints(Event $event, string $source = 'hub_close', ?array $explicitPointsByUser = null): array
    {
        if (!in_array($event->beys, self::RANKING_EVENT_TYPES, true)) {
            return ['processed' => 0, 'reason' => 'non_ranking_event'];
        }

        $eventDate = $event->date ? Carbon::parse($event->date) : Carbon::now();
        if (!$this->isActiveWindow($eventDate)) {
            return ['processed' => 0, 'reason' => 'outside_race_window'];
        }

        $cycle = $this->ensureCycleForDate($eventDate);
        if (!$cycle || $cycle->status !== 'active') {
            return ['processed' => 0, 'reason' => 'cycle_closed'];
        }

        $pointsMap = $explicitPointsByUser ?? $this->calculateOfficialPointsForEvent($event);

        return DB::transaction(function () use ($cycle, $event, $source, $pointsMap) {
            $affectedSquadIds = [];
            $processed = 0;

            // 1. Eliminar logs previos de usuarios que ya no puntúan (ej. marcados nopresentado en revisión)
            $existingLogs = CommunityRacePointLog::where('event_id', $event->id)->get()->keyBy('user_id');
            foreach ($existingLogs as $existingUserId => $log) {
                if (!array_key_exists((int) $existingUserId, $pointsMap)) {
                    $affectedSquadIds[(int) $log->squad_id] = true;
                    $log->delete();
                }
            }

            // 2. Registrar o actualizar logs de los participantes válidos
            foreach ($pointsMap as $userId => $points) {
                $userId = (int) $userId;
                $points = max(0, (int) $points);

                $member = $this->ensurePlayerAssignedToCycle($cycle, $userId);
                if (!$member) {
                    continue;
                }

                $existing = $existingLogs->get($userId);
                $isNew = ($existing === null);

                if ($isNew) {
                    CommunityRacePointLog::create([
                        'cycle_id' => $cycle->id,
                        'squad_id' => $member->squad_id,
                        'user_id' => $userId,
                        'event_id' => $event->id,
                        'points' => $points,
                        'source' => $source,
                    ]);
                } else {
                    $existing->points = $points;
                    $existing->source = $source;
                    $existing->squad_id = $member->squad_id;
                    $existing->save();
                }

                $affectedSquadIds[(int) $member->squad_id] = true;
                $processed++;

                if ($isNew && $points > 0) {
                    $this->postScoreSystemMessage($member, $event, $points);
                }
            }

            // 3. Recalcular miembros y escuadrones afectados
            foreach (array_keys($affectedSquadIds) as $squadId) {
                $this->recalculateSquadTotals((int) $squadId);
            }

            return ['processed' => $processed, 'cycle' => $cycle->code];
        });
    }

    /**
     * Garantiza que un jugador tenga escuadrón asignado en el ciclo activo.
     * Usado cuando puntúa en un torneo o al inscribirse si ya hay huecos abiertos.
     */
    public function ensurePlayerAssignedToCycle(CommunityRaceCycle $cycle, int $userId): ?CommunityRaceSquadMember
    {
        $existing = CommunityRaceSquadMember::where('cycle_id', $cycle->id)
            ->where('user_id', $userId)
            ->first();

        if ($existing) {
            return $existing;
        }

        $profile = Profile::with(['region', 'province'])->where('user_id', $userId)->first();
        $playerData = [
            'user_id' => $userId,
            'region_id' => $profile ? $profile->region_id : null,
            'province_id' => $profile ? $profile->province_id : null,
            'seed_points' => $profile ? (int) ($profile->points_x3 ?? 0) : 0,
        ];

        $history = $this->loadTeammateHistory($cycle->season_year, $cycle->month);

        // Buscar escuadrón abierto con huecos (< squad_size)
        $openSquads = CommunityRaceSquad::with('members')
            ->where('cycle_id', $cycle->id)
            ->where('members_count', '<', $cycle->squad_size)
            ->get();

        if ($openSquads->isNotEmpty()) {
            $bestSquad = $this->pickBestSquadForPlayer($playerData, $openSquads, $history, $cycle->squad_size);
            return $this->attachPlayerToSquad($cycle, $bestSquad, $playerData);
        }

        // Si no hay huecos abiertos, creamos un nuevo escuadrón que se irá rellenando
        $newSquad = $this->createSquad($cycle);
        return $this->attachPlayerToSquad($cycle, $newSquad, $playerData);
    }

    /**
     * Ejecuta la oleada automática de drafting para el mes activo (enero–mayo).
     * Agrupa jugadores inscritos en torneos oficiales del mes que aún no tienen escuadrón.
     */
    public function runDailyDraft(?Carbon $now = null): array
    {
        $now = $now ? $now->copy() : Carbon::now();
        if (!$this->isActiveWindow($now)) {
            return ['status' => 'inactive_window', 'assigned' => 0];
        }

        $cycle = $this->ensureCycleForDate($now);
        if (!$cycle || $cycle->status !== 'active') {
            return ['status' => 'cycle_closed', 'assigned' => 0];
        }

        return DB::transaction(function () use ($cycle, $now) {
            // Jugadores inscritos en torneos de ranking del mes actual sin escuadrón todavía
            $alreadyAssigned = CommunityRaceSquadMember::where('cycle_id', $cycle->id)
                ->pluck('user_id')
                ->all();

            $candidateIds = DB::table('assist_user_event')
                ->join('events', 'assist_user_event.event_id', '=', 'events.id')
                ->whereIn('events.beys', self::RANKING_EVENT_TYPES)
                ->whereBetween('events.date', [$cycle->starts_at->toDateString(), $cycle->ends_at->toDateString()])
                ->where(function ($q) {
                    $q->whereNull('assist_user_event.puesto')
                      ->orWhereNotIn('assist_user_event.puesto', ['nopresentado', 'dropped']);
                })
                ->when(!empty($alreadyAssigned), fn ($q) => $q->whereNotIn('assist_user_event.user_id', $alreadyAssigned))
                ->distinct()
                ->pluck('assist_user_event.user_id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();

            if (empty($candidateIds)) {
                return ['status' => 'ok', 'cycle' => $cycle->code, 'assigned' => 0, 'squads_created' => 0];
            }

            $profiles = Profile::whereIn('user_id', $candidateIds)->get()->keyBy('user_id');

            $pool = collect($candidateIds)->map(function (int $uid) use ($profiles) {
                $p = $profiles->get($uid);
                return [
                    'user_id' => $uid,
                    'region_id' => $p ? $p->region_id : null,
                    'province_id' => $p ? $p->province_id : null,
                    'seed_points' => $p ? (int) ($p->points_x3 ?? 0) : 0,
                ];
            })->sortByDesc('seed_points')->values();

            $history = $this->loadTeammateHistory($cycle->season_year, $cycle->month);
            $assignedCount = 0;
            $squadsCreated = 0;
            $squadSize = (int) $cycle->squad_size;

            // 1. Rellenar escuadrones abiertos existentes (< squad_size)
            $openSquads = CommunityRaceSquad::with('members')
                ->where('cycle_id', $cycle->id)
                ->where('members_count', '<', $squadSize)
                ->get();

            $remainingPool = collect();
            foreach ($pool as $player) {
                $availableSquads = $openSquads->filter(fn ($s) => $s->members_count < $squadSize);
                if ($availableSquads->isNotEmpty()) {
                    $bestSquad = $this->pickBestSquadForPlayer($player, $availableSquads, $history, $squadSize);
                    $this->attachPlayerToSquad($cycle, $bestSquad, $player);
                    $bestSquad->load('members');
                    $assignedCount++;
                } else {
                    $remainingPool->push($player);
                }
            }

            // 2. Formar nuevos escuadrones completos con Snake Draft estratificado por nivel
            $fullSquadsToCreate = intdiv($remainingPool->count(), $squadSize);
            if ($fullSquadsToCreate > 0) {
                $newSquads = collect();
                for ($i = 0; $i < $fullSquadsToCreate; $i++) {
                    $sq = $this->createSquad($cycle);
                    $sq->setRelation('members', collect());
                    $newSquads->push($sq);
                    $squadsCreated++;
                }

                $draftBatch = $remainingPool->take($fullSquadsToCreate * $squadSize)->values();
                $remainingPool = $remainingPool->slice($fullSquadsToCreate * $squadSize)->values();

                // Dividimos en bombos de tamaño = $fullSquadsToCreate (Snake Draft)
                $tiers = $draftBatch->chunk($fullSquadsToCreate);
                foreach ($tiers as $tierIndex => $tierPlayers) {
                    $orderedPlayers = ($tierIndex % 2 === 1) ? $tierPlayers->reverse()->values() : $tierPlayers->values();

                    foreach ($orderedPlayers as $player) {
                        // Solo escuadrones que aún no han recibido jugador en este bombo
                        $eligibleSquads = $newSquads->filter(fn ($s) => $s->members->count() === $tierIndex);
                        if ($eligibleSquads->isEmpty()) {
                            $eligibleSquads = $newSquads->filter(fn ($s) => $s->members->count() < $squadSize);
                        }

                        $bestSquad = $this->pickBestSquadForPlayer($player, $eligibleSquads, $history, $squadSize);
                        $member = $this->attachPlayerToSquad($cycle, $bestSquad, $player);
                        $bestSquad->members->push($member);
                        $assignedCount++;
                    }
                }

                // Mensaje de bienvenida automático en los escuadrones recién formados
                foreach ($newSquads as $sq) {
                    $this->postWelcomeSystemMessage($sq);
                }
            }

            // 3. Gestión de remanente (< squadSize):
            // En los últimos 7 días del mes o si hay >= 3 jugadores, cerramos el remanente para no dejar a nadie fuera
            $isEndOfMonthWindow = $now->day >= max(1, $cycle->ends_at->day - 7);
            if ($remainingPool->isNotEmpty() && ($isEndOfMonthWindow || $remainingPool->count() >= 3)) {
                if ($remainingPool->count() >= 3 || CommunityRaceSquad::where('cycle_id', $cycle->id)->count() === 0) {
                    $sq = $this->createSquad($cycle);
                    $sq->setRelation('members', collect());
                    $squadsCreated++;

                    foreach ($remainingPool as $player) {
                        $member = $this->attachPlayerToSquad($cycle, $sq, $player);
                        $sq->members->push($member);
                        $assignedCount++;
                    }
                    $this->postWelcomeSystemMessage($sq);
                } else {
                    // 1-2 jugadores al final del mes: se integran en escuadrones existentes con menos miembros
                    $allSquads = CommunityRaceSquad::with('members')
                        ->where('cycle_id', $cycle->id)
                        ->orderBy('members_count', 'asc')
                        ->get();

                    foreach ($remainingPool as $player) {
                        $minSize = $allSquads->min('members_count');
                        $candidates = $allSquads->where('members_count', $minSize);
                        $bestSquad = $this->pickBestSquadForPlayer($player, $candidates, $history, $squadSize + 1);
                        $this->attachPlayerToSquad($cycle, $bestSquad, $player);
                        $bestSquad->load('members');
                        $assignedCount++;
                    }
                }
            }

            return [
                'status' => 'ok',
                'cycle' => $cycle->code,
                'assigned' => $assignedCount,
                'squads_created' => $squadsCreated,
            ];
        });
    }

    /**
     * Cierra un ciclo mensual, aplica el candado anti-carreo, acredita puntos al Ranking General
     * y abre automáticamente el ciclo del nuevo mes si sigue dentro de enero–mayo.
     */
    public function closeMonth(?int $year = null, ?int $month = null): array
    {
        $now = Carbon::now();
        if ($year === null || $month === null) {
            $prev = $now->copy()->subMonthNoOverflow();
            $year = (int) $prev->year;
            $month = (int) $prev->month;
        }

        $cycle = CommunityRaceCycle::where('season_year', $year)
            ->where('month', $month)
            ->first();

        $nextCycle = $this->isActiveWindow($now) ? $this->ensureCycleForDate($now) : null;

        if (!$cycle) {
            return [
                'status' => 'no_cycle_found',
                'target' => sprintf('%04d-%02d', $year, $month),
                'next_cycle' => $nextCycle ? $nextCycle->code : null,
            ];
        }

        if ($cycle->status === 'closed') {
            return [
                'status' => 'already_closed',
                'cycle' => $cycle->code,
                'next_cycle' => $nextCycle ? $nextCycle->code : null,
            ];
        }

        $minTournaments = $this->getMinTournamentsRequired();

        return DB::transaction(function () use ($cycle, $minTournaments, $nextCycle) {
            $squads = CommunityRaceSquad::with('members')
                ->where('cycle_id', $cycle->id)
                ->get();

            $awardedUsers = 0;
            $ineligibleUsers = 0;

            foreach ($squads as $squad) {
                $this->recalculateSquadTotals($squad->id);
                $squad->refresh();

                $effectivePoints = (int) $squad->effective_points;

                foreach ($squad->members as $member) {
                    $eligible = ((int) $member->tournaments_played >= $minTournaments);
                    $awarded = $eligible ? $effectivePoints : 0;

                    $member->is_eligible = $eligible;
                    $member->awarded_points = $awarded;
                    $member->save();

                    if ($eligible) {
                        $awardedUsers++;
                        $standing = CommunityRaceStanding::firstOrNew([
                            'season_year' => $cycle->season_year,
                            'user_id' => $member->user_id,
                        ]);
                        $standing->total_points = (int) ($standing->total_points ?? 0) + $awarded;
                        $standing->cycles_played = (int) ($standing->cycles_played ?? 0) + 1;
                        $standing->best_squad_points = max((int) ($standing->best_squad_points ?? 0), $awarded);
                        $standing->save();
                    } else {
                        $ineligibleUsers++;
                    }
                }
            }

            $cycle->status = 'closed';
            $cycle->closed_at = Carbon::now();
            $cycle->save();

            return [
                'status' => 'closed',
                'cycle' => $cycle->code,
                'squads_closed' => $squads->count(),
                'awarded_users' => $awardedUsers,
                'ineligible_users' => $ineligibleUsers,
                'next_cycle' => $nextCycle ? $nextCycle->code : null,
            ];
        });
    }

    /**
     * Payload completo para el Hub PWA, la página dedicada /community-race y el widget de Inicio.
     */
    public function getDashboardPayload(?int $userId = null, ?string $cycleCode = null): array
    {
        $launch = $this->getLaunchState();

        // Si estamos en ventana activa y no piden ciclo concreto, priorizamos el ciclo activo más reciente
        $activeCycle = null;
        if ($launch['is_active']) {
            $activeCycle = CommunityRaceCycle::where('status', 'active')
                ->orderByDesc('season_year')
                ->orderByDesc('month')
                ->first() ?? $this->ensureCycleForDate();
        }

        if ($cycleCode) {
            $selectedCycle = CommunityRaceCycle::where('code', $cycleCode)->first();
        } else {
            $selectedCycle = $activeCycle
                ?? CommunityRaceCycle::orderBy('season_year', 'desc')->orderBy('month', 'desc')->first();
        }

        $seasonYear = $selectedCycle ? (int) $selectedCycle->season_year : (int) $launch['season_year'];

        $availableCycles = CommunityRaceCycle::where('season_year', $seasonYear)
            ->orderBy('month', 'desc')
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'code' => $c->code,
                'month' => $c->month,
                'month_name' => self::MONTH_NAMES_ES[$c->month] ?? (string) $c->month,
                'status' => $c->status,
            ])
            ->values()
            ->all();

        $squadsList = [];
        $mySquad = null;
        $myMembership = null;
        $isPendingDraft = false;

        if ($selectedCycle) {
            $squads = CommunityRaceSquad::with([
                'members.user.profile',
                'members.region',
                'members.province',
            ])
                ->where('cycle_id', $selectedCycle->id)
                ->orderByDesc('effective_points')
                ->orderByDesc('total_points')
                ->orderBy('id', 'asc')
                ->get();

            foreach ($squads as $index => $squad) {
                $formatted = $this->formatSquad($squad, $index + 1);
                $squadsList[] = $formatted;

                if ($userId) {
                    $found = $squad->members->firstWhere('user_id', $userId);
                    if ($found) {
                        $mySquad = $formatted;
                        $myMembership = [
                            'squad_id' => $squad->id,
                            'contributed_points' => (int) $found->contributed_points,
                            'tournaments_played' => (int) $found->tournaments_played,
                            'is_eligible' => (bool) $found->is_eligible,
                            'awarded_points' => (int) $found->awarded_points,
                            'min_tournaments' => $this->getMinTournamentsRequired(),
                        ];
                    }
                }
            }

            // Comprobar si el usuario ya está inscrito en un torneo este mes esperando la oleada de draft
            if ($userId && !$mySquad && $selectedCycle->status === 'active') {
                $isPendingDraft = DB::table('assist_user_event')
                    ->join('events', 'assist_user_event.event_id', '=', 'events.id')
                    ->where('assist_user_event.user_id', $userId)
                    ->whereIn('events.beys', self::RANKING_EVENT_TYPES)
                    ->whereBetween('events.date', [$selectedCycle->starts_at->toDateString(), $selectedCycle->ends_at->toDateString()])
                    ->exists();
            }
        }

        // Ranking general acumulativo (enero–mayo)
        $standings = CommunityRaceStanding::with(['user.profile.region', 'user.profile.province'])
            ->where('season_year', $seasonYear)
            ->orderByDesc('total_points')
            ->orderByDesc('cycles_played')
            ->limit(100)
            ->get()
            ->values()
            ->map(function ($row, $idx) {
                $profile = $row->user ? $row->user->profile : null;
                return [
                    'rank' => $idx + 1,
                    'user_id' => $row->user_id,
                    'name' => $row->user ? $row->user->name : 'Blader',
                    'avatar_url' => $profile ? $profile->avatar_url : asset('storage/upload-profiles/Base/DranDagger.webp'),
                    'region' => ($profile && $profile->region) ? $profile->region->name : 'España',
                    'province' => ($profile && $profile->province) ? $profile->province->name : null,
                    'total_points' => (int) $row->total_points,
                    'cycles_played' => (int) $row->cycles_played,
                    'best_squad_points' => (int) $row->best_squad_points,
                ];
            })
            ->all();

        // Historial personal de meses anteriores del usuario
        $myHistory = [];
        if ($userId) {
            $myHistory = CommunityRaceSquadMember::with(['cycle', 'squad'])
                ->where('user_id', $userId)
                ->orderByDesc('id')
                ->limit(10)
                ->get()
                ->map(fn ($m) => [
                    'cycle_code' => $m->cycle ? $m->cycle->code : '',
                    'month_name' => $m->cycle ? (self::MONTH_NAMES_ES[$m->cycle->month] ?? '') : '',
                    'season_year' => $m->cycle ? $m->cycle->season_year : null,
                    'cycle_status' => $m->cycle ? $m->cycle->status : 'closed',
                    'squad_id' => $m->squad_id,
                    'squad_name' => $m->squad ? $m->squad->name : 'Escuadrón',
                    'squad_icon' => $m->squad ? $m->squad->icon : 'fas fa-shield-alt',
                    'squad_color' => $m->squad ? $m->squad->color_token : 'cyan',
                    'squad_points' => $m->squad ? (int) $m->squad->effective_points : 0,
                    'contributed_points' => (int) $m->contributed_points,
                    'tournaments_played' => (int) $m->tournaments_played,
                    'is_eligible' => (bool) $m->is_eligible,
                    'awarded_points' => (int) $m->awarded_points,
                ])
                ->all();
        }

        return [
            'launch' => $launch,
            'cycle' => $selectedCycle ? [
                'id' => $selectedCycle->id,
                'code' => $selectedCycle->code,
                'season_year' => $selectedCycle->season_year,
                'month' => $selectedCycle->month,
                'month_name' => self::MONTH_NAMES_ES[$selectedCycle->month] ?? '',
                'status' => $selectedCycle->status,
                'squad_size' => $selectedCycle->squad_size,
                'starts_at' => $selectedCycle->starts_at->toDateString(),
                'ends_at' => $selectedCycle->ends_at->toDateString(),
            ] : null,
            'available_cycles' => $availableCycles,
            'my_squad' => $mySquad,
            'my_membership' => $myMembership,
            'is_pending_draft' => $isPendingDraft,
            'top_squads' => array_slice($squadsList, 0, 3),
            'squads' => $squadsList,
            'standings' => $standings,
            'my_history' => $myHistory,
        ];
    }

    private function formatSquad(CommunityRaceSquad $squad, int $rank): array
    {
        $provinces = [];
        $members = $squad->members->sortByDesc('contributed_points')->values()->map(function ($m) use (&$provinces) {
            $profile = $m->user ? $m->user->profile : null;
            $loc = $m->province ? $m->province->name : ($m->region ? $m->region->name : 'España');
            if ($loc && !in_array($loc, $provinces, true)) {
                $provinces[] = $loc;
            }

            return [
                'user_id' => $m->user_id,
                'name' => $m->user ? $m->user->name : 'Blader',
                'avatar_url' => $profile ? $profile->avatar_url : asset('storage/upload-profiles/Base/DranDagger.webp'),
                'region' => $m->region ? $m->region->name : null,
                'province' => $m->province ? $m->province->name : null,
                'location_label' => $loc,
                'seed_points' => (int) $m->seed_points,
                'contributed_points' => (int) $m->contributed_points,
                'tournaments_played' => (int) $m->tournaments_played,
                'is_eligible' => (bool) $m->is_eligible,
                'awarded_points' => (int) $m->awarded_points,
            ];
        })->all();

        return [
            'id' => $squad->id,
            'rank' => $rank,
            'name' => $squad->name,
            'icon' => $squad->icon,
            'color_token' => $squad->color_token,
            'total_points' => (int) $squad->total_points,
            'effective_points' => (int) $squad->effective_points,
            'members_count' => (int) $squad->members_count,
            'avg_seed_points' => (float) $squad->avg_seed_points,
            'provinces' => $provinces,
            'members' => $members,
        ];
    }

    /**
     * Carga historial de compañeros de ciclos anteriores del mismo año para penalizar repeticiones.
     *
     * @return array<int, array<int, int>> [user_id => [teammate_id => penalty]]
     */
    private function loadTeammateHistory(int $seasonYear, int $currentMonth): array
    {
        $prevCycles = CommunityRaceCycle::where('season_year', $seasonYear)
            ->where('month', '<', $currentMonth)
            ->get(['id', 'month']);

        if ($prevCycles->isEmpty()) {
            return [];
        }

        $cycleMonths = $prevCycles->pluck('month', 'id')->all();
        $rows = CommunityRaceSquadMember::whereIn('cycle_id', array_keys($cycleMonths))
            ->get(['cycle_id', 'squad_id', 'user_id']);

        $bySquad = $rows->groupBy('squad_id');
        $history = [];

        foreach ($bySquad as $squadMembers) {
            $cycleId = (int) $squadMembers->first()->cycle_id;
            $monthDiff = $currentMonth - (int) ($cycleMonths[$cycleId] ?? 0);
            $penalty = ($monthDiff === 1) ? 500 : 150;

            $userIds = $squadMembers->pluck('user_id')->map(fn ($id) => (int) $id)->all();
            foreach ($userIds as $u1) {
                foreach ($userIds as $u2) {
                    if ($u1 === $u2) {
                        continue;
                    }
                    $history[$u1][$u2] = max($history[$u1][$u2] ?? 0, $penalty);
                }
            }
        }

        return $history;
    }

    /**
     * Selecciona el escuadrón con menor penalización geográfica, histórica y de desbalance de nivel.
     */
    private function pickBestSquadForPlayer(array $player, Collection $squads, array $history, int $targetSize): CommunityRaceSquad
    {
        $bestSquad = $squads->first();
        $bestScore = PHP_FLOAT_MAX;

        $playerHistory = $history[$player['user_id']] ?? [];

        foreach ($squads as $squad) {
            $members = $squad->relationLoaded('members') ? $squad->members : $squad->members()->get();
            $score = 0.0;

            foreach ($members as $m) {
                if ($player['province_id'] && (int) $m->province_id === (int) $player['province_id']) {
                    $score += 1000;
                } elseif ($player['region_id'] && (int) $m->region_id === (int) $player['region_id']) {
                    $score += 300;
                }

                if (isset($playerHistory[(int) $m->user_id])) {
                    $score += $playerHistory[(int) $m->user_id];
                }
            }

            // Equidad de nivel: favorecemos el escuadrón con menos puntos acumulados de seed
            $sumSeed = (float) $members->sum('seed_points');
            $score += ($sumSeed * 0.5);

            // Ligera preferencia por llenar escuadrones con menos miembros primero
            $score += ($members->count() * 25);

            if ($score < $bestScore) {
                $bestScore = $score;
                $bestSquad = $squad;
            }
        }

        return $bestSquad;
    }

    private function createSquad(CommunityRaceCycle $cycle): CommunityRaceSquad
    {
        $usedNames = CommunityRaceSquad::where('cycle_id', $cycle->id)->pluck('name')->all();
        $meta = $this->nameGenerator->generate($usedNames, count($usedNames));

        return CommunityRaceSquad::create([
            'cycle_id' => $cycle->id,
            'name' => $meta['name'],
            'icon' => $meta['icon'],
            'color_token' => $meta['color_token'],
            'total_points' => 0,
            'effective_points' => 0,
            'members_count' => 0,
            'avg_seed_points' => 0,
        ]);
    }

    private function attachPlayerToSquad(CommunityRaceCycle $cycle, CommunityRaceSquad $squad, array $player): CommunityRaceSquadMember
    {
        $member = CommunityRaceSquadMember::create([
            'cycle_id' => $cycle->id,
            'squad_id' => $squad->id,
            'user_id' => $player['user_id'],
            'region_id' => $player['region_id'],
            'province_id' => $player['province_id'],
            'seed_points' => $player['seed_points'],
            'contributed_points' => 0,
            'tournaments_played' => 0,
            'is_eligible' => false,
            'awarded_points' => 0,
            'joined_at' => Carbon::now(),
        ]);

        $this->recalculateSquadTotals($squad->id);

        return $member;
    }

    public function recalculateSquadTotals(int $squadId): void
    {
        $squad = CommunityRaceSquad::with('cycle')->find($squadId);
        if (!$squad) {
            return;
        }

        $members = CommunityRaceSquadMember::where('squad_id', $squadId)->get();
        $minTournaments = $this->getMinTournamentsRequired();

        $logsByUser = CommunityRacePointLog::where('squad_id', $squadId)
            ->selectRaw('user_id, SUM(points) as sum_pts, COUNT(*) as cnt_events')
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $totalSquadPoints = 0;
        $totalSeed = 0;

        foreach ($members as $member) {
            $agg = $logsByUser->get($member->user_id);
            $contributed = $agg ? (int) $agg->sum_pts : 0;
            $played = $agg ? (int) $agg->cnt_events : 0;
            $eligible = ($played >= $minTournaments);

            $member->contributed_points = $contributed;
            $member->tournaments_played = $played;
            $member->is_eligible = $eligible;
            $member->save();

            $totalSquadPoints += $contributed;
            $totalSeed += (int) $member->seed_points;
        }

        $count = $members->count();
        $targetSize = $squad->cycle ? (int) $squad->cycle->squad_size : $this->getDefaultSquadSize();

        // Normalización proporcional únicamente si el escuadrón tiene entre 3 y targetSize - 1 miembros
        if ($count > 0 && $count < $targetSize && $count >= 3) {
            $effectivePoints = (int) round($totalSquadPoints * ($targetSize / $count));
        } else {
            $effectivePoints = $totalSquadPoints;
        }

        $squad->members_count = $count;
        $squad->avg_seed_points = $count > 0 ? round($totalSeed / $count, 2) : 0;
        $squad->total_points = $totalSquadPoints;
        $squad->effective_points = $effectivePoints;
        $squad->save();
    }

    private function postWelcomeSystemMessage(CommunityRaceSquad $squad): void
    {
        $alreadyHasWelcome = CommunityRaceSquadMessage::where('squad_id', $squad->id)
            ->where('is_system', true)
            ->exists();

        if ($alreadyHasWelcome) {
            return;
        }

        $squad->loadMissing(['members.province', 'members.region']);
        $zones = $squad->members
            ->map(fn ($m) => $m->province ? $m->province->name : ($m->region ? $m->region->name : null))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $zonesText = !empty($zones) ? implode(', ', $zones) : 'toda España';

        CommunityRaceSquadMessage::create([
            'squad_id' => $squad->id,
            'user_id' => null,
            'is_system' => true,
            'message' => "⚡ ¡Nace {$squad->name}! Alianza formada con bladers de {$zonesText}. ¡Presentaos y seguid los torneos de vuestros compañeros este mes!",
        ]);
    }

    private function postScoreSystemMessage(CommunityRaceSquadMember $member, Event $event, int $points): void
    {
        $member->loadMissing(['user', 'province', 'region']);
        $name = $member->user ? $member->user->name : 'Un compañero';
        $zone = $member->province ? $member->province->name : ($member->region ? $member->region->name : 'SBBL');

        CommunityRaceSquadMessage::create([
            'squad_id' => $member->squad_id,
            'user_id' => null,
            'is_system' => true,
            'message' => "🔥 {$name} ({$zone}) ha sumado +{$points} pts para la alianza en {$event->name}.",
        ]);
    }
}
