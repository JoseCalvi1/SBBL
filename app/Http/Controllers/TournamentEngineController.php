<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\TournamentMatch;
use App\Services\Discord\DiscordNotifier;
use App\Services\Tournament\StandingsService;
use App\Services\Tournament\SwissEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TournamentEngineController extends Controller
{
    private StandingsService $standingsService;
    private DiscordNotifier $discordNotifier;

    public function __construct(?StandingsService $standingsService = null, ?DiscordNotifier $discordNotifier = null)
    {
        $this->standingsService = $standingsService ?? app(StandingsService::class);
        $this->discordNotifier = $discordNotifier ?? app(DiscordNotifier::class);
    }

    /**
     * VERIFICADOR CENTRALIZADO DE PERMISOS DE ARENA
     */
    private function canManageEvent(Event $event): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }

        return $user->can('manageArena', $event);
    }

    public function getArenaDashboard(Request $request, $eventId)
    {
        $event = Event::findOrFail($eventId);

        if (in_array($event->beys, ['equipos', 'crew_battle'])) {
            $this->syncTeamMonthlyLimits($eventId);
        }

        // AUTO-SANACIÓN DE BYES EN SUIZO
        TournamentMatch::where('event_id', $eventId)
            ->whereIn('bracket_type', ['swiss', 'round_robin'])
            ->where('status', '!=', 'completed')
            ->whereNull('team1_id')
            ->whereNull('team2_id')
            ->where(function ($q) {
                $q->whereNull('player2_id')
                  ->orWhere('player1_score', 99)
                  ->orWhere('player2_score', 99);
            })
            ->update([
                'status'    => 'completed',
                'winner_id' => \Illuminate\Support\Facades\DB::raw('COALESCE(winner_id, player1_id)')
            ]);

        $allMatches = TournamentMatch::where('event_id', $eventId)
            ->select('id', 'round_number', 'bracket_type', 'status', 'player1_id', 'player2_id', 'team1_id', 'player1_score', 'player2_score')
            ->get();

        $maxRound = $allMatches->max('round_number') ?? 0;
        $isBracket = $allMatches->whereNotIn('bracket_type', ['swiss', 'round_robin'])->isNotEmpty();

        $roundsStatus = [];
        $firstPendingRound = $maxRound;

        for ($i = 1; $i <= $maxRound; $i++) {
            $matchesInRound = $allMatches->where('round_number', $i)->filter(function ($m) {
                if (in_array($m->bracket_type, ['swiss', 'round_robin'])) {
                    if (!is_null($m->team1_id)) return true;
                    return !is_null($m->player1_id) && !is_null($m->player2_id) && $m->player1_score != 99 && $m->player2_score != 99;
                }
                return true;
            });

            $pendingCount = $matchesInRound->whereNotIn('status', ['completed', 'cancelled'])->count();

            if ($pendingCount > 0) {
                $roundsStatus[$i] = 'pending';
                if ($firstPendingRound === $maxRound || $i < $firstPendingRound) {
                    $firstPendingRound = $i;
                }
            } else {
                $roundsStatus[$i] = 'completed';
            }
        }

        $requestedRound = $request->query('round');
        if (!$requestedRound || $requestedRound == 'null') {
            $requestedRound = $firstPendingRound ?: 1;
        }

        // Eliminamos 'lockedByUser' del with() para evitar Error 500 por relación no encontrada
        $matches = TournamentMatch::with([
                'player1:id,name',
                'player2:id,name',
                'team1:id,name',
                'team2:id,name'
            ])
            ->where('event_id', $eventId)
            ->where('round_number', $requestedRound)
            ->where('player1_score', '!=', 99)
            ->where('player2_score', '!=', 99)
            ->where(function ($query) {
                $query->where(function ($q) {
                    $q->whereNotNull('player1_id')->whereNotNull('player2_id');
                })
                ->orWhere(function ($q) {
                    $q->whereNotIn('bracket_type', ['swiss', 'round_robin'])
                      ->where('status', 'pending');
                })
                ->orWhereNotNull('team1_id');
            })
            ->orderByRaw('COALESCE(swiss_group, 0) asc')
            ->orderBy('bracket_type', 'desc')
            ->orderBy('id', 'asc')
            ->get();

        // Buscamos los nombres de los jueces bloqueadores manualmente para no romper la app
        $lockedByIds = $matches->pluck('locked_by')->filter()->unique();
        $lockedUsers = \App\Models\User::whereIn('id', $lockedByIds)->pluck('name', 'id');

        foreach ($matches as $m) {
            if ($m->locked_by && isset($lockedUsers[$m->locked_by])) {
                $m->setAttribute('locked_by_user', ['id' => $m->locked_by, 'name' => $lockedUsers[$m->locked_by]]);
            }
        }

        $byeMatches = TournamentMatch::with('player1:id,name')
            ->where('event_id', $eventId)
            ->where('round_number', $requestedRound)
            ->whereIn('bracket_type', ['swiss', 'round_robin'])
            ->whereNull('team1_id')
            ->whereNull('team2_id')
            ->where(function ($q) {
                $q->whereNull('player2_id')->orWhere('player1_score', 99)->orWhere('player2_score', 99);
            })
            ->orderByRaw('COALESCE(swiss_group, 0) asc')
            ->get();

        $byeMatch = $byeMatches->first();
        $byePlayers = $byeMatches->filter(fn($bm) => $bm->player1)->map(fn($bm) => [
            'name'        => $bm->player1->name,
            'swiss_group' => $bm->swiss_group ? (int) $bm->swiss_group : null,
        ])->values();

        $swissGroupCounts = DB::table('assist_user_event')
            ->where('event_id', $eventId)
            ->whereNotNull('swiss_group')
            ->where(function ($q) {
                $q->whereNull('puesto')->orWhere('puesto', '!=', 'dropped');
            })
            ->select('swiss_group', DB::raw('count(*) as total'))
            ->groupBy('swiss_group')
            ->pluck('total', 'swiss_group');

        $swissGroupsCount = $swissGroupCounts->count();
        $swissGroupMinPlayers = $swissGroupsCount > 0 ? (int) $swissGroupCounts->min() : 0;

        $matchIds = $allMatches->pluck('id');
        $hasBattles = $matchIds->isNotEmpty() && DB::table('match_battles')
            ->whereIn('tournament_match_id', $matchIds)
            ->exists();
        $hasStartedReal = $matchIds->isNotEmpty() && TournamentMatch::where('event_id', $eventId)
            ->where('player1_score', '!=', 99)
            ->where('player2_score', '!=', 99)
            ->whereNotNull('player2_id')
            ->where(function ($q) {
                $q->where('status', '!=', 'pending')
                  ->orWhere('player1_score', '>', 0)
                  ->orWhere('player2_score', '>', 0)
                  ->orWhereNotNull('winner_id');
            })
            ->exists();

        $canRerandomizeBracket = false;
        if ($isBracket && $allMatches->whereIn('bracket_type', ['swiss', 'round_robin'])->isEmpty()) {
            $canRerandomizeBracket = !$hasBattles && !$hasStartedReal;
        }

        $isTeamEvent = in_array($event->beys, ['equipos', 'crew_battle']);
        $canRerandomizeSwiss = !$isBracket && !$isTeamEvent && $maxRound === 1 && !$hasBattles && !$hasStartedReal;
        $activePlayersCount = !$isTeamEvent ? (new SwissEngine())->countActivePlayers($event) : 0;

        $swissGroupPlayers = [];
        if ($canRerandomizeSwiss && $swissGroupsCount > 1) {
            $swissGroupPlayers = DB::table('assist_user_event')
                ->join('users', 'assist_user_event.user_id', '=', 'users.id')
                ->where('assist_user_event.event_id', $eventId)
                ->whereNotNull('assist_user_event.swiss_group')
                ->where(function ($q) {
                    $q->whereNull('assist_user_event.puesto')->orWhere('assist_user_event.puesto', '!=', 'dropped');
                })
                ->orderBy('assist_user_event.swiss_group', 'asc')
                ->orderBy('users.name', 'asc')
                ->select('users.id', 'users.name', 'assist_user_event.swiss_group')
                ->get();
        }

        if ($isBracket) {
            $engine = new \App\Services\Tournament\DoubleEliminationEngine();
            $topology = $engine->buildBracketTopology($eventId);

            $matches = $matches->filter(function ($m) use ($topology) {
                return empty($topology['hidden'][$m->id]);
            })->values();

            foreach ($matches as $m) {
                $m->match_number = $topology['numbers'][$m->id] ?? $m->id;
                $m->p1_placeholder = $topology['sources'][$m->id][1] ?? 'ESPERANDO RIVAL';
                $m->p2_placeholder = $topology['sources'][$m->id][2] ?? 'ESPERANDO RIVAL';
            }
        }

        $matchUserIds = [];
        foreach ($matches as $m) {
            if (!empty($m->player1_id)) $matchUserIds[] = (int) $m->player1_id;
            if (!empty($m->player2_id)) $matchUserIds[] = (int) $m->player2_id;
        }
        $auraTiers = app(\App\Services\Subscription\SubscriptionService::class)->getActiveTiersByUserIds($matchUserIds);

        return response()->json([
            'success'                 => true,
            'event_name'              => $event->name,
            'configuration'           => $event->configuration ?? 'DoubleElimination',
            'current_round'           => (int) $requestedRound,
            'max_round'               => (int) $maxRound,
            'rounds_status'           => $roundsStatus,
            'is_bracket'              => $isBracket,
            'is_team_event'           => in_array($event->beys, ['equipos', 'crew_battle']),
            'swiss_groups_count'       => $swissGroupsCount,
            'swiss_group_min_players'  => $swissGroupMinPlayers,
            'active_players_count'     => $activePlayersCount,
            'can_rerandomize_bracket'  => $canRerandomizeBracket,
            'can_rerandomize_swiss'    => $canRerandomizeSwiss,
            'swiss_group_players'      => $swissGroupPlayers,
            'locked_top_cut'           => $this->getLockedSwissTopCut($event),
            'bye_player'              => $byeMatch && $byeMatch->player1 ? $byeMatch->player1->name : null,
            'bye_players'             => $byePlayers,
            'matches'                 => $matches,
            'aura_tiers'              => $auraTiers,
        ]);
    }

    public function generateRound(Request $request, $eventId, \App\Services\Tournament\SwissEngine $engine)
    {
        $event = Event::findOrFail($eventId);

        if (!$this->canManageEvent($event)) {
            return response()->json(['success' => false, 'message' => '⛔ Acceso denegado.'], 403);
        }

        TournamentMatch::where('event_id', $eventId)
            ->whereIn('bracket_type', ['swiss', 'round_robin'])
            ->where('status', '!=', 'completed')
            ->whereNull('team1_id')
            ->whereNull('team2_id')
            ->where(function ($q) {
                $q->whereNull('player2_id')
                  ->orWhere('player1_score', 99)
                  ->orWhere('player2_score', 99);
            })
            ->update([
                'status'    => 'completed',
                'winner_id' => \Illuminate\Support\Facades\DB::raw('COALESCE(winner_id, player1_id)')
            ]);

        $hadMatchesBefore = TournamentMatch::where('event_id', $eventId)->exists();

        if (in_array($event->beys, ['equipos', 'crew_battle'])) {
            $validTeams = \Illuminate\Support\Facades\DB::table('assist_user_event')
                ->join('team_user', 'assist_user_event.user_id', '=', 'team_user.user_id')
                ->where('assist_user_event.event_id', $event->id)
                ->where(function($q) {
                    $q->whereNull('assist_user_event.puesto')
                      ->orWhere('assist_user_event.puesto', '!=', 'dropped');
                })
                ->pluck('team_user.team_id')
                ->unique()
                ->filter()
                ->values()
                ->toArray();

            if (count($validTeams) < 2) {
                return response()->json(['success' => false, 'message' => '⛔ No hay suficientes equipos activos inscritos para generar cruces.'], 400);
            }

            return $this->generateTeamRoundRobin($event, $validTeams);
        }

        $groupsCount = max(1, (int) $request->input('groups_count', 1));
        $result = $engine->generateNextRound($event, $groupsCount);

        if (!empty($result['success']) && !$hadMatchesBefore && ($event->configuration === 'Swiss' || empty($event->configuration))) {
            if ($request->boolean('no_top_cut')) {
                $this->saveLockedSwissTopCut($event, null, null, true);
            } else {
                $reqTopSize = $request->filled('top_size') ? (int) $request->input('top_size') : null;
                $reqTopPerGroup = $request->filled('top_per_group') ? (int) $request->input('top_per_group') : null;
                if ($reqTopSize || $reqTopPerGroup) {
                    $this->saveLockedSwissTopCut($event, $reqTopSize, $reqTopPerGroup, false);
                }
            }
        }

        TournamentMatch::where('event_id', $eventId)
            ->whereIn('bracket_type', ['swiss', 'round_robin'])
            ->where('status', '!=', 'completed')
            ->whereNull('team1_id')
            ->whereNull('team2_id')
            ->where(function ($q) {
                $q->whereNull('player2_id')
                  ->orWhere('player1_score', 99)
                  ->orWhere('player2_score', 99);
            })
            ->update([
                'status'    => 'completed',
                'winner_id' => \Illuminate\Support\Facades\DB::raw('COALESCE(winner_id, player1_id)')
            ]);

        if (!empty($result['success']) && !$hadMatchesBefore) {
            if (empty($event->challonge)) {
                $event->challonge = route('torneo.bracket', $event->id);
                $event->save();
            }
            try {
                $this->discordNotifier->sendBracketNotification($event, true);
            } catch (\Exception $e) {}
        }

        return response()->json($result);
    }

    private function generateTeamRoundRobin($event, $validTeams)
    {
        $startOfMonth = \Carbon\Carbon::now()->startOfMonth();
        $endOfMonth = \Carbon\Carbon::now()->endOfMonth();

        $teamMatchCounts = [];
        $playedMatchups = [];
        $matchesCreated = 0;

        shuffle($validTeams);

        foreach ($validTeams as $teamId) {
            $teamMatchCounts[$teamId] = \Illuminate\Support\Facades\DB::table('teams_versus')
                ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                ->where(function ($q) use ($teamId) {
                    $q->where('team_id_1', $teamId)->orWhere('team_id_2', $teamId);
                })->count();
        }

        $allVersusThisMonth = \Illuminate\Support\Facades\DB::table('teams_versus')
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->where('matchup', 'crew_battle')
            ->get();

        foreach ($allVersusThisMonth as $v) {
            $playedMatchups[$v->team_id_1 . '_' . $v->team_id_2] = true;
            $playedMatchups[$v->team_id_2 . '_' . $v->team_id_1] = true;
        }

        $teamsPool = array_values($validTeams);
        if (count($teamsPool) % 2 !== 0) {
            $teamsPool[] = null;
        }

        $totalTeams = count($teamsPool);
        $numRounds = $totalTeams - 1;
        $half = $totalTeams / 2;
        $rawPairings = [];

        for ($r = 0; $r < $numRounds; $r++) {
            for ($i = 0; $i < $half; $i++) {
                $t1 = $teamsPool[$i];
                $t2 = $teamsPool[$totalTeams - 1 - $i];

                if (!is_null($t1) && !is_null($t2)) {
                    $rawPairings[] = ($r % 2 === 0) ? [$t1, $t2] : [$t2, $t1];
                }
            }
            $last = array_pop($teamsPool);
            array_splice($teamsPool, 1, 0, [$last]);
        }

        $orderedPairings = [];
        $lastMatchTeams = [];

        while (!empty($rawPairings)) {
            $pickedIndex = null;

            foreach ($rawPairings as $idx => $pair) {
                if (!in_array($pair[0], $lastMatchTeams) && !in_array($pair[1], $lastMatchTeams)) {
                    $pickedIndex = $idx;
                    break;
                }
            }

            if (is_null($pickedIndex)) {
                foreach ($rawPairings as $idx => $pair) {
                    if (!in_array($pair[0], $lastMatchTeams) || !in_array($pair[1], $lastMatchTeams)) {
                        $pickedIndex = $idx;
                        break;
                    }
                }
            }

            if (is_null($pickedIndex)) {
                $pickedIndex = array_key_first($rawPairings);
            }

            $chosenPair = $rawPairings[$pickedIndex];
            $orderedPairings[] = $chosenPair;
            $lastMatchTeams = [$chosenPair[0], $chosenPair[1]];
            unset($rawPairings[$pickedIndex]);
        }

        foreach ($orderedPairings as $pair) {
            $t1 = $pair[0];
            $t2 = $pair[1];

            $alreadyPlayed = isset($playedMatchups[$t1 . '_' . $t2]);
            $t1AlreadyMaxed = ($teamMatchCounts[$t1] ?? 0) >= 5;
            $t2AlreadyMaxed = ($teamMatchCounts[$t2] ?? 0) >= 5;

            $status = ($alreadyPlayed || $t1AlreadyMaxed || $t2AlreadyMaxed) ? 'cancelled' : 'pending';

            \App\Models\TournamentMatch::create([
                'event_id'      => $event->id,
                'round_number'  => 1,
                'bracket_type'  => 'round_robin',
                'team1_id'      => $t1,
                'team2_id'      => $t2,
                'player1_id'    => null,
                'player2_id'    => null,
                'status'        => $status,
                'player1_score' => 0,
                'player2_score' => 0,
            ]);

            if ($status === 'pending') {
                $matchesCreated++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => "¡Liguilla intercalada! $matchesCreated duelos disponibles. Se bloquearán al completar 5 duelos por clan."
        ]);
    }

    private function syncTeamMonthlyLimits(int $eventId)
    {
        $eventMatches = \App\Models\TournamentMatch::where('event_id', $eventId)
            ->whereNotNull('team1_id')
            ->whereNotNull('team2_id')
            ->get();

        if ($eventMatches->isEmpty()) return;

        $startOfMonth = \Carbon\Carbon::now()->startOfMonth();
        $endOfMonth = \Carbon\Carbon::now()->endOfMonth();

        $teamIds = $eventMatches->pluck('team1_id')
            ->merge($eventMatches->pluck('team2_id'))
            ->unique()
            ->filter()
            ->values();

        $monthlyCounts = [];
        foreach ($teamIds as $tid) {
            $monthlyCounts[$tid] = \Illuminate\Support\Facades\DB::table('teams_versus')
                ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                ->where(function ($q) use ($tid) {
                    $q->where('team_id_1', $tid)->orWhere('team_id_2', $tid);
                })->count();
        }

        $playedMatchups = [];
        $allVersusThisMonth = \Illuminate\Support\Facades\DB::table('teams_versus')
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->where('matchup', 'crew_battle')
            ->get();

        foreach ($allVersusThisMonth as $v) {
            $playedMatchups[$v->team_id_1 . '_' . $v->team_id_2] = true;
            $playedMatchups[$v->team_id_2 . '_' . $v->team_id_1] = true;
        }

        foreach ($eventMatches->where('status', 'completed') as $compMatch) {
            $monthlyCounts[$compMatch->team1_id] = ($monthlyCounts[$compMatch->team1_id] ?? 0) + 1;
            $monthlyCounts[$compMatch->team2_id] = ($monthlyCounts[$compMatch->team2_id] ?? 0) + 1;
        }

        foreach ($eventMatches as $m) {
            if ($m->status === 'completed' || $m->status === 'playing') {
                continue;
            }

            $t1 = $m->team1_id;
            $t2 = $m->team2_id;

            $alreadyPlayed = isset($playedMatchups[$t1 . '_' . $t2]);
            $limitReached = (($monthlyCounts[$t1] ?? 0) >= 5) || (($monthlyCounts[$t2] ?? 0) >= 5);

            $shouldCancel = $alreadyPlayed || $limitReached;

            if ($shouldCancel && $m->status !== 'cancelled') {
                $m->status = 'cancelled';
                $m->save();
            } elseif (!$shouldCancel && $m->status === 'cancelled') {
                $m->status = 'pending';
                $m->save();
            }
        }
    }

    public function getMatchDetails($matchId)
    {
        $match = \App\Models\TournamentMatch::with([
            'player1:id,name',
            'player2:id,name',
            'team1:id,name',
            'team2:id,name'
        ])->findOrFail($matchId);

        $battles = \Illuminate\Support\Facades\DB::table('match_battles')
            ->where('tournament_match_id', $matchId)
            ->orderBy('id', 'asc')
            ->get();

        $isTeamMatch = !is_null($match->team1_id) && !is_null($match->team2_id);

        if ($isTeamMatch) {
            $buildTeamDeck = function ($teamId) use ($match) {
                $memberIds = $this->getActiveTeamMembers($match->event_id, $teamId);
                $members = \App\Models\User::whereIn('id', $memberIds)->get(['id', 'name']);

                $existingCombos = \App\Models\TournamentResult::where('event_id', $match->event_id)
                    ->whereIn('user_id', $memberIds)
                    ->whereNotNull('blade')
                    ->get()
                    ->keyBy('user_id');

                $deckList = [];

                foreach ($members as $member) {
                    $combo = $existingCombos->get($member->id);

                    if (!$combo) {
                        $combo = \App\Models\TournamentResult::create([
                            'event_id'        => $match->event_id,
                            'user_id'         => $member->id,
                            'blade'           => 'DESCONOCIDO',
                            'ratchet'         => '-',
                            'bit'             => '-',
                            'victorias'       => 0,
                            'derrotas'        => 0,
                            'puntos_ganados'  => 0,
                            'puntos_perdidos' => 0,
                        ]);
                    }

                    $deckList[] = [
                        'id'           => $combo->id,
                        'user_id'      => $member->id,
                        'user_name'    => $member->name,
                        'blade'        => $combo->blade ?? 'DESCONOCIDO',
                        'over_blade'   => $combo->over_blade,
                        'assist_blade' => $combo->assist_blade,
                        'ratchet'      => $combo->ratchet ?? '-',
                        'bit'          => $combo->bit ?? '-',
                    ];
                }
                return $deckList;
            };

            $p1Deck = $buildTeamDeck($match->team1_id);
            $p2Deck = $buildTeamDeck($match->team2_id);

            $team1Size = count($p1Deck);
            $team2Size = count($p2Deck);
            $matchesToPlay = max($team1Size, $team2Size);
            $matchesPlayed = $battles->whereNotIn('finish_type', ['warning_p1', 'warning_p2', 'penalty'])->count();

            return response()->json([
                'match'           => $match,
                'p1_deck'         => $p1Deck,
                'p2_deck'         => $p2Deck,
                'battles'         => $battles,
                'is_team_match'   => true,
                'team1_size'      => $team1Size,
                'team2_size'      => $team2Size,
                'matches_played'  => $matchesPlayed,
                'matches_to_play' => $matchesToPlay,
            ]);
        }

        $p1Deck = \App\Models\TournamentResult::where('event_id', $match->event_id)
            ->where('user_id', $match->player1_id)
            ->whereNotNull('blade')
            ->orderBy('id', 'asc')
            ->get();

        $p2Deck = \App\Models\TournamentResult::where('event_id', $match->event_id)
            ->where('user_id', $match->player2_id)
            ->whereNotNull('blade')
            ->orderBy('id', 'asc')
            ->get();

        $event = Event::find($match->event_id);
        $isCopa3to1 = $event && $event->beys === 'copaespecial2';
        $is3to1SingleBey = false;

        if ($isCopa3to1) {
            $isSemiOrFinal = false;
            if (in_array($match->bracket_type, ['grand_final', 'grand_final_reset'], true)) {
                $isSemiOrFinal = true;
            } elseif ($match->bracket_type === 'winners') {
                $maxWinnersRound = (int) TournamentMatch::where('event_id', $match->event_id)
                    ->where('bracket_type', 'winners')
                    ->max('round_number');
                $matchesInRound = TournamentMatch::where('event_id', $match->event_id)
                    ->where('bracket_type', 'winners')
                    ->where('round_number', $match->round_number)
                    ->count();
                if ($match->round_number >= $maxWinnersRound || $matchesInRound <= 2) {
                    $isSemiOrFinal = true;
                }
            } elseif ($match->bracket_type === 'losers') {
                $maxLosersRound = (int) TournamentMatch::where('event_id', $match->event_id)
                    ->where('bracket_type', 'losers')
                    ->max('round_number');
                if ($maxLosersRound > 0 && $match->round_number >= ($maxLosersRound - 1)) {
                    $isSemiOrFinal = true;
                }
            }
            $is3to1SingleBey = !$isSemiOrFinal;
        }

        return response()->json([
            'match'             => $match,
            'p1_deck'           => $p1Deck,
            'p2_deck'           => $p2Deck,
            'battles'           => $battles,
            'is_team_match'     => false,
            'is_copa_3to1'      => $isCopa3to1,
            'is_3to1_single_bey'=> $is3to1SingleBey,
        ]);
    }

    public function storeBattle(Request $request, $matchId)
    {
        $finishType = $request->finish_type;
        if (!in_array($finishType, ['spin', 'over', 'burst', 'xtreme'], true)) {
            return response()->json(['success' => false, 'message' => '⚠️ Tipo de finalización no válido.'], 422);
        }

        return DB::transaction(function () use ($request, $matchId, $finishType) {
            $match = TournamentMatch::where('id', $matchId)->lockForUpdate()->firstOrFail();
            $event = Event::findOrFail($match->event_id);

            if (!$this->canManageEvent($event)) {
                return response()->json(['success' => false, 'message' => '⛔ Acceso denegado.'], 403);
            }

            if ($match->status === 'completed') {
                return response()->json([
                    'success' => false,
                    'message' => '⚠️ Esta partida ya figura como finalizada. Deshaz la última acción si necesitas editarla.',
                    'match_completed' => true,
                    'p1_score' => $match->player1_score,
                    'p2_score' => $match->player2_score
                ], 409);
            }

            $isTeamMatch = !is_null($match->team1_id) && !is_null($match->team2_id);
            $winnerId = $request->winner_id;
            $winnerTeam = null;

            if ($isTeamMatch) {
                $winnerTeam = DB::table('team_user')->where('user_id', $winnerId)->value('team_id');
                if (!$winnerId || !in_array((int) $winnerTeam, [(int) $match->team1_id, (int) $match->team2_id], true)) {
                    return response()->json(['success' => false, 'message' => '⚠️ El ganador seleccionado no pertenece a los equipos enfrentados.'], 422);
                }
            } else {
                if (!$winnerId || !in_array((int) $winnerId, [(int) $match->player1_id, (int) $match->player2_id], true)) {
                    return response()->json(['success' => false, 'message' => '⚠️ El ganador seleccionado no corresponde a ninguno de los jugadores del combate.'], 422);
                }
            }

            $points = 0;
            if ($finishType === 'spin') $points = 1;
            if ($finishType === 'over' || $finishType === 'burst') $points = 2;
            if ($finishType === 'xtreme') $points = 3;

            \App\Models\MatchBattle::create([
                'tournament_match_id' => $match->id,
                'player1_combo_id' => $request->player1_combo_id,
                'player2_combo_id' => $request->player2_combo_id,
                'winner_id' => $winnerId,
                'finish_type' => $finishType,
                'points_awarded' => $points,
            ]);

            $isTiebreakerActive = false;

            if ($isTeamMatch) {
                if ($winnerTeam == $match->team1_id) $match->player1_score += $points;
                if ($winnerTeam == $match->team2_id) $match->player2_score += $points;
            } else {
                if ($winnerId == $match->player1_id) {
                    $match->player1_score = min(4, $match->player1_score + $points);
                } elseif ($winnerId == $match->player2_id) {
                    $match->player2_score = min(4, $match->player2_score + $points);
                }
            }

            $matchCompleted = false;

            if ($isTeamMatch) {
                $allBattles = DB::table('match_battles')->where('tournament_match_id', $matchId)->get();
                $matchesPlayed = $allBattles->whereNotIn('finish_type', ['warning_p1', 'warning_p2', 'penalty'])->count();

                $team1UsersCount = $this->getActiveTeamMembers($match->event_id, $match->team1_id)->count();
                $team2UsersCount = $this->getActiveTeamMembers($match->event_id, $match->team2_id)->count();
                $limit = max($team1UsersCount, $team2UsersCount);

                if ($matchesPlayed >= $limit) {
                    if ($match->player1_score !== $match->player2_score) {
                        $match->winner_team_id = $match->player1_score > $match->player2_score ? $match->team1_id : $match->team2_id;
                        $match->winner_id = null;
                        $match->status = 'completed';
                        $matchCompleted = true;
                    } else {
                        $match->status = 'playing';
                        $matchCompleted = false;
                        $isTiebreakerActive = true;
                    }
                } else {
                    $match->status = 'playing';
                }
            } else {
                $limit = 4;
                if ($match->player1_score >= $limit || $match->player2_score >= $limit) {
                    $match->winner_id = $match->player1_score >= $limit ? $match->player1_id : $match->player2_id;
                    $match->winner_team_id = null;
                    $match->status = 'completed';
                    $matchCompleted = true;
                } else {
                    $match->status = 'playing';
                }
            }

            $match->save();

            if ($isTeamMatch && $matchCompleted) {
                $this->syncTeamMonthlyLimits($match->event_id);
            }

            if ($matchCompleted && !in_array($match->bracket_type, ['swiss', 'round_robin'])) {
                $this->safeProgressMatch($match);
            }

            return response()->json([
                'success' => true,
                'message' => $isTiebreakerActive ? '⚡ ¡EMPATE! Todos los jugadores habilitados para el duelo de desempate.' : 'Resultado registrado',
                'match_completed' => $matchCompleted,
                'is_tiebreaker' => $isTiebreakerActive,
                'p1_score' => $match->player1_score,
                'p2_score' => $match->player2_score
            ]);
        });
    }

    public function deshacerUltimoRegistro($matchId)
    {
        return DB::transaction(function () use ($matchId) {
            $match = TournamentMatch::where('id', $matchId)->lockForUpdate()->firstOrFail();
            $event = Event::findOrFail($match->event_id);

            if (!$this->canManageEvent($event)) {
                return response()->json(['success' => false, 'message' => '⛔ Acceso denegado.'], 403);
            }

            $isTeamMatch = !is_null($match->team1_id) && !is_null($match->team2_id);

            if ($match->status === 'completed' && !in_array($match->bracket_type, ['swiss', 'round_robin'])) {
                $this->revertMatchProgression($match);
            }

            $lastBattle = \App\Models\MatchBattle::where('tournament_match_id', $matchId)
                ->lockForUpdate()
                ->orderBy('id', 'desc')
                ->first();

            if (!$lastBattle) {
                if ($match->player1_score > 0 || $match->player2_score > 0 || $match->status === 'completed') {
                    $match->player1_score = 0;
                    $match->player2_score = 0;
                    $match->winner_id = null;
                    $match->winner_team_id = null;
                    $match->status = 'playing';
                    $match->save();

                    if ($isTeamMatch) {
                        $this->syncTeamMonthlyLimits($match->event_id);
                    }

                    return response()->json(['success' => true, 'message' => '↩️ Resultado manual/rápido anulado y avance revertido.']);
                }
                return response()->json(['success' => false, 'message' => 'No hay acciones para deshacer en esta partida.']);
            }

            $lastBattle->delete();

            $remainingBattles = DB::table('match_battles')->where('tournament_match_id', $matchId)->get();

            if ($isTeamMatch) {
                $p1_score = 0;
                $p2_score = 0;
                foreach ($remainingBattles as $b) {
                    $wTeam = DB::table('team_user')->where('user_id', $b->winner_id)->value('team_id');
                    if ($wTeam == $match->team1_id) $p1_score += $b->points_awarded;
                    if ($wTeam == $match->team2_id) $p2_score += $b->points_awarded;
                }
                $match->player1_score = $p1_score;
                $match->player2_score = $p2_score;
                $match->winner_id = null;
                $match->winner_team_id = null;
                $match->status = $remainingBattles->count() > 0 ? 'playing' : 'pending';
            } else {
                $p1_score = $remainingBattles->where('winner_id', $match->player1_id)->sum('points_awarded') ?? 0;
                $p2_score = $remainingBattles->where('winner_id', $match->player2_id)->sum('points_awarded') ?? 0;

                $match->player1_score = min(4, $p1_score);
                $match->player2_score = min(4, $p2_score);

                if ($match->player1_score >= 4 || $match->player2_score >= 4) {
                    $match->winner_id = $match->player1_score >= 4 ? $match->player1_id : $match->player2_id;
                    $match->winner_team_id = null;
                    $match->status = 'completed';
                } else {
                    $match->winner_id = null;
                    $match->winner_team_id = null;
                    $match->status = $remainingBattles->count() > 0 ? 'playing' : 'pending';
                }
            }

            $match->save();

            if ($isTeamMatch) {
                $this->syncTeamMonthlyLimits($match->event_id);
            }

            if ($match->status === 'completed' && !in_array($match->bracket_type, ['swiss', 'round_robin'])) {
                $this->safeProgressMatch($match);
            }

            return response()->json([
                'success' => true,
                'message' => '↩️ Última acción deshecha correctamente.',
                'p1_score' => $match->player1_score,
                'p2_score' => $match->player2_score
            ]);
        });
    }

    public function fastWinMatch(Request $request, $matchId)
    {
        $winnerSide = $request->winner_side;
        if (!in_array($winnerSide, ['p1', 'p2'], true)) {
            return response()->json(['success' => false, 'message' => '⚠️ Lado ganador no válido.'], 422);
        }

        return DB::transaction(function () use ($matchId, $winnerSide) {
            $match = TournamentMatch::where('id', $matchId)->lockForUpdate()->firstOrFail();
            $event = Event::findOrFail($match->event_id);

            if (!$this->canManageEvent($event)) {
                return response()->json(['success' => false, 'message' => '⛔ Acceso denegado.'], 403);
            }

            if ($match->status === 'completed') {
                return response()->json([
                    'success' => false,
                    'message' => '⚠️ Esta partida ya figura como finalizada. Deshaz el resultado actual si necesitas modificarlo.',
                    'match_completed' => true
                ], 409);
            }

            $isTeamMatch = !is_null($match->team1_id) && !is_null($match->team2_id);
            $resolvedWinnerId = ($winnerSide === 'p1')
                ? ($isTeamMatch ? $match->team1_id : $match->player1_id)
                : ($isTeamMatch ? $match->team2_id : $match->player2_id);

            if (empty($resolvedWinnerId)) {
                return response()->json(['success' => false, 'message' => '⚠️ El participante ganador no está asignado en esta partida.'], 422);
            }

            DB::table('match_battles')->where('tournament_match_id', $match->id)->delete();

            if ($winnerSide === 'p1') {
                $match->player1_score = 4;
                $match->player2_score = 0;
            } else {
                $match->player1_score = 0;
                $match->player2_score = 4;
            }

            if ($isTeamMatch) {
                $match->winner_team_id = $resolvedWinnerId;
                $match->winner_id = null;
            } else {
                $match->winner_id = $resolvedWinnerId;
                $match->winner_team_id = null;
            }
            $match->status = 'completed';
            $match->locked_by = null;
            $match->save();

            if ($isTeamMatch) {
                $this->syncTeamMonthlyLimits($match->event_id);
            }

            if (!in_array($match->bracket_type, ['swiss', 'round_robin'])) {
                $this->safeProgressMatch($match);
            }

            return response()->json([
                'success' => true,
                'message' => '✅ Incomparecencia registrada. El rival avanza automáticamente.',
                'match_completed' => true
            ]);
        });
    }

    public function setManualScore(Request $request, $matchId)
    {
        $s1 = max(0, min(4, (int) $request->p1_score));
        $s2 = max(0, min(4, (int) $request->p2_score));

        if ($s1 < 4 && $s2 < 4) {
            return response()->json(['success' => false, 'message' => '⚠️ Para finalizar manualmente, uno de los jugadores debe llegar a 4 puntos.'], 422);
        }
        if ($s1 === 4 && $s2 === 4) {
            return response()->json(['success' => false, 'message' => '⚠️ No puede haber un empate 4 a 4.'], 422);
        }

        return DB::transaction(function () use ($matchId, $s1, $s2) {
            $match = TournamentMatch::where('id', $matchId)->lockForUpdate()->firstOrFail();
            $event = Event::findOrFail($match->event_id);

            if (!$this->canManageEvent($event)) {
                return response()->json(['success' => false, 'message' => '⛔ Acceso denegado.'], 403);
            }

            if ($match->status === 'completed') {
                return response()->json([
                    'success' => false,
                    'message' => '⚠️ Esta partida ya figura como finalizada. Deshaz el resultado actual si necesitas modificarlo.',
                    'match_completed' => true
                ], 409);
            }

            $isTeamMatch = !is_null($match->team1_id) && !is_null($match->team2_id);
            $resolvedWinnerId = ($s1 > $s2)
                ? ($isTeamMatch ? $match->team1_id : $match->player1_id)
                : ($isTeamMatch ? $match->team2_id : $match->player2_id);

            if (empty($resolvedWinnerId)) {
                return response()->json(['success' => false, 'message' => '⚠️ El participante ganador no está asignado en esta partida.'], 422);
            }

            DB::table('match_battles')->where('tournament_match_id', $match->id)->delete();

            $match->player1_score = $s1;
            $match->player2_score = $s2;
            if ($isTeamMatch) {
                $match->winner_team_id = $resolvedWinnerId;
                $match->winner_id = null;
            } else {
                $match->winner_id = $resolvedWinnerId;
                $match->winner_team_id = null;
            }
            $match->status = 'completed';
            $match->locked_by = null;
            $match->save();

            if ($isTeamMatch) {
                $this->syncTeamMonthlyLimits($match->event_id);
            }

            if (!in_array($match->bracket_type, ['swiss', 'round_robin'])) {
                $this->safeProgressMatch($match);
            }

            return response()->json([
                'success' => true,
                'message' => "✅ Marcador manual ($s1 - $s2) guardado y cuadro actualizado.",
                'match_completed' => true
            ]);
        });
    }

    private function safeProgressMatch(TournamentMatch $match)
    {
        if (!$match->winner_id && !$match->winner_team_id) return;
        $engine = new \App\Services\Tournament\DoubleEliminationEngine();
        $engine->progressMatch($match);
    }

    private function revertMatchProgression(TournamentMatch $match)
    {
        if (in_array($match->bracket_type, ['swiss', 'round_robin'])) return;

        if ($match->bracket_type === 'grand_final') {
            TournamentMatch::where('event_id', $match->event_id)
                ->where('bracket_type', 'grand_final_reset')
                ->delete();
            return;
        }

        $engine = new \App\Services\Tournament\DoubleEliminationEngine();
        $topology = $engine->buildBracketTopology($match->event_id);
        $route = $topology['targets'][$match->id] ?? null;

        if (!$route) return;

        foreach (['win', 'lose'] as $branch) {
            if (!empty($route[$branch])) {
                $targetId = $route[$branch]['match_id'];
                $slot = $route[$branch]['slot'];
                $targetMatch = TournamentMatch::find($targetId);

                if ($targetMatch) {
                    if ($targetMatch->status === 'completed') {
                        $this->revertMatchProgression($targetMatch);
                    }
                    if ($slot === 1) {
                        $targetMatch->player1_id = null;
                        $targetMatch->team1_id = null;
                        $targetMatch->player1_score = 0;
                    } else {
                        $targetMatch->player2_id = null;
                        $targetMatch->team2_id = null;
                        $targetMatch->player2_score = 0;
                    }
                    $targetMatch->winner_id = null;
                    $targetMatch->winner_team_id = null;
                    $targetMatch->status = 'pending';
                    $targetMatch->save();
                }
            }
        }
    }

    /**
     * CLASIFICACIÓN UNIFICADA (SUIZO + DOBLE ELIMINACIÓN) CON POSICIONES COMPARTIDAS EXACTAS
     */
    public function getStandings($eventId)
    {
        $data = $this->standingsService->getStandings($eventId);
        if (!empty($data['clasificacion']) && empty($data['is_team_event'])) {
            $ids = collect($data['clasificacion'])->pluck('user_id')->filter()->values()->all();
            if (empty($ids)) {
                $ids = collect($data['clasificacion'])->pluck('id')->filter()->values()->all();
            }
            $tiersMap = app(\App\Services\Subscription\SubscriptionService::class)->getActiveTiersByUserIds($ids);
            $data['aura_tiers'] = $tiersMap;
            foreach ($data['clasificacion'] as &$pl) {
                $uid = is_array($pl) ? ($pl['user_id'] ?? $pl['id'] ?? null) : ($pl->user_id ?? $pl->id ?? null);
                if (is_array($pl)) {
                    $pl['aura_tier'] = $uid ? ($tiersMap[(int) $uid] ?? null) : null;
                } elseif (is_object($pl)) {
                    $pl->aura_tier = $uid ? ($tiersMap[(int) $uid] ?? null) : null;
                }
            }
            unset($pl);
        }
        return response()->json($data);
    }

    public function generateTop(Request $request, $eventId, \App\Services\Tournament\DoubleEliminationEngine $engine)
    {
        $event = \App\Models\Event::findOrFail($eventId);

        if (!$this->canManageEvent($event)) {
            return response()->json(['success' => false, 'message' => '⛔ Acceso denegado.'], 403);
        }

        $locked = $this->getLockedSwissTopCut($event);
        if ($locked) {
            if (!empty($locked['no_top_cut'])) {
                return response()->json(['success' => false, 'message' => '⛔ Este torneo fue configurado sin Top Cut al iniciar la Ronda 1.'], 422);
            }
            $topPerGroup = !empty($locked['top_per_group']) ? (int) $locked['top_per_group'] : null;
            $topSize = !empty($locked['top_size']) ? (int) $locked['top_size'] : (int) $request->top_size;
        } else {
            $topPerGroup = $request->filled('top_per_group') ? (int) $request->input('top_per_group') : null;
            $topSize = (int) $request->top_size;
        }

        $result = $engine->generateTopCut($event, $topSize, $topPerGroup);

        if ($result['success']) {
            try {
                $this->discordNotifier->sendBracketNotification($event, false);
            } catch (\Exception $e) {}
        }

        return response()->json($result);
    }

    public function rerandomizeBracket($eventId, \App\Services\Tournament\DoubleEliminationEngine $engine)
    {
        $event = Event::findOrFail($eventId);

        if (!$this->canManageEvent($event)) {
            return response()->json(['success' => false, 'message' => '⛔ Acceso denegado.'], 403);
        }

        return response()->json($engine->rerandomizeInitialBracket($event));
    }

    public function rerandomizeSwiss(Request $request, $eventId, SwissEngine $engine)
    {
        $event = Event::findOrFail($eventId);

        if (!$this->canManageEvent($event)) {
            return response()->json(['success' => false, 'message' => '⛔ Acceso denegado.'], 403);
        }

        $groupsCount = max(1, (int) $request->input('groups_count', 1));
        return response()->json($engine->rerandomizeFirstRound($event, $groupsCount));
    }

    public function swapSwissPlayers(Request $request, $eventId, SwissEngine $engine)
    {
        $event = Event::findOrFail($eventId);

        if (!$this->canManageEvent($event)) {
            return response()->json(['success' => false, 'message' => '⛔ Acceso denegado.'], 403);
        }

        $p1 = (int) $request->input('player1_id');
        $p2 = (int) $request->input('player2_id');

        return response()->json($engine->swapPlayersBetweenGroups($event, $p1, $p2));
    }

    public function getMiDeck(Request $request, $eventId)
    {
        $userId = auth()->id();
        $event = Event::find($eventId);

        if ($request->filled('user_id') && auth()->check() && $event && $this->canManageEvent($event)) {
            $userId = $request->query('user_id');
        }

        $deck = \App\Models\TournamentResult::where('event_id', $eventId)
            ->where('user_id', $userId)
            ->whereNotNull('blade')
            ->orderBy('id', 'asc')
            ->get();

        return response()->json($deck);
    }

    public function asignarWarning($matchId, \Illuminate\Http\Request $request)
    {
        $match = \App\Models\TournamentMatch::findOrFail($matchId);
        $event = Event::findOrFail($match->event_id);

        if (!$this->canManageEvent($event)) {
            return response()->json(['success' => false, 'message' => '⛔ Acceso denegado.'], 403);
        }

        $playerKey = $request->player;
        $isTeamMatch = !is_null($match->team1_id) && !is_null($match->team2_id);

        if ($isTeamMatch) {
            $beneficiaryId = ($playerKey === 'p1') ?
                $this->getActiveTeamMembers($match->event_id, $match->team2_id)->first() :
                $this->getActiveTeamMembers($match->event_id, $match->team1_id)->first();
        } else {
            $beneficiaryId = ($playerKey === 'p1') ? $match->player2_id : $match->player1_id;
        }

        $warningType = 'warning_' . $playerKey;

        $existingWarning = \Illuminate\Support\Facades\DB::table('match_battles')
            ->where('tournament_match_id', $matchId)
            ->where('finish_type', $warningType)
            ->first();

        if ($existingWarning) {
            \Illuminate\Support\Facades\DB::table('match_battles')->where('id', $existingWarning->id)->delete();

            \Illuminate\Support\Facades\DB::table('match_battles')->insert([
                'tournament_match_id' => $matchId,
                'winner_id' => $beneficiaryId,
                'player1_combo_id' => null,
                'player2_combo_id' => null,
                'finish_type' => 'penalty',
                'points_awarded' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            $msg = "2º Warning: ¡1 Punto para el rival!";
            $isActive = false;
        } else {
            \Illuminate\Support\Facades\DB::table('match_battles')->insert([
                'tournament_match_id' => $matchId,
                'winner_id' => $beneficiaryId,
                'player1_combo_id' => null,
                'player2_combo_id' => null,
                'finish_type' => $warningType,
                'points_awarded' => 0,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            $msg = "1º Warning anotado.";
            $isActive = true;
        }

        if ($isTeamMatch) {
            $team1Users = $this->getActiveTeamMembers($match->event_id, $match->team1_id);
            $team2Users = $this->getActiveTeamMembers($match->event_id, $match->team2_id);

            $p1_score = \Illuminate\Support\Facades\DB::table('match_battles')->where('tournament_match_id', $matchId)->whereIn('winner_id', $team1Users)->sum('points_awarded') ?? 0;
            $p2_score = \Illuminate\Support\Facades\DB::table('match_battles')->where('tournament_match_id', $matchId)->whereIn('winner_id', $team2Users)->sum('points_awarded') ?? 0;
        } else {
            $p1_score = \Illuminate\Support\Facades\DB::table('match_battles')->where('tournament_match_id', $matchId)->where('winner_id', $match->player1_id)->sum('points_awarded') ?? 0;
            $p2_score = \Illuminate\Support\Facades\DB::table('match_battles')->where('tournament_match_id', $matchId)->where('winner_id', $match->player2_id)->sum('points_awarded') ?? 0;
        }

        $match->player1_score = $p1_score;
        $match->player2_score = $p2_score;

        $matchCompleted = false;

        if ($isTeamMatch) {
            $limit = max(count($team1Users), count($team2Users));
            $allBattles = \Illuminate\Support\Facades\DB::table('match_battles')->where('tournament_match_id', $matchId)->get();
            $matchesPlayed = $allBattles->where('finish_type', '!=', 'warning_p1')->where('finish_type', '!=', 'warning_p2')->where('finish_type', '!=', 'penalty')->count();

            if ($matchesPlayed >= $limit && $p1_score !== $p2_score) {
                $match->status = 'completed';
                $match->winner_team_id = $p1_score > $p2_score ? $match->team1_id : $match->team2_id;
                $match->winner_id = null;
                $matchCompleted = true;
                $msg .= " ¡Duelo Finalizado!";
            }
        } else {
            if ($p1_score >= 4 || $p2_score >= 4) {
                $match->status = 'completed';
                $match->winner_id = $p1_score >= 4 ? $match->player1_id : $match->player2_id;
                $match->winner_team_id = null;
                $matchCompleted = true;
                $msg .= " ¡Partida finalizada!";
            }
        }

        $match->save();

        if ($isTeamMatch && $matchCompleted) {
            $this->syncTeamMonthlyLimits($match->event_id);
        }

        if ($matchCompleted && $match->bracket_type !== 'swiss' && $match->bracket_type !== 'round_robin') {
            $engine = new \App\Services\Tournament\DoubleEliminationEngine();
            $engine->progressMatch($match);
        }

        return response()->json([
            'success' => true,
            'message' => $msg,
            'p1_score' => $p1_score,
            'p2_score' => $p2_score,
            'warning_active' => $isActive,
            'match_completed' => $matchCompleted
        ]);
    }

    public function getJugadoresTorneo($eventId)
    {
        $event = \App\Models\Event::findOrFail($eventId);

        $limite = 9999;
        if ($event->has_stadium_limit || !empty($event->max_players)) {
            if ($event->stadiums == 1) $limite = 20;
            elseif ($event->stadiums == 2) $limite = 35;
            elseif ($event->stadiums == 3) $limite = 45;
            elseif ($event->stadiums == 4) $limite = 55;
            elseif ($event->stadiums >= 5) $limite = 64;
            if (!empty($event->max_players)) $limite = $event->max_players;
        }

        $jugadoresRaw = \Illuminate\Support\Facades\DB::table('assist_user_event')
            ->join('users', 'assist_user_event.user_id', '=', 'users.id')
            ->leftJoin('team_user', 'users.id', '=', 'team_user.user_id')
            ->leftJoin('teams', 'team_user.team_id', '=', 'teams.id')
            ->where('assist_user_event.event_id', $eventId)
            ->select(
                'users.id',
                'users.name',
                'assist_user_event.puesto',
                'teams.id as team_id',
                'teams.name as team_name'
            )
            ->orderBy('assist_user_event.created_at', 'asc')
            ->get();

        $decksCount = \App\Models\TournamentResult::where('event_id', $eventId)
            ->whereNotNull('blade')
            ->select('user_id', \Illuminate\Support\Facades\DB::raw('count(*) as total'))
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        $isStaff = $this->canManageEvent($event);
        $isTeamEvent = in_array($event->beys, ['equipos', 'crew_battle']) || str_starts_with($event->name, 'Duelo Express:');
        $requiredBeys = $isTeamEvent ? 1 : 3;

        $jugadores = [];
        $nombresTxt = "";
        $inscribedIds = [];
        $activeCount = 0;

        foreach ($jugadoresRaw as $user) {
            $isDropped = ($user->puesto === 'dropped');
            $piezasRegistradas = $decksCount[$user->id] ?? 0;

            $bracketStatus = 'dropped';
            $activePosition = null;

            if (!$isDropped) {
                $activeCount++;
                $activePosition = $activeCount;
                if ($activeCount <= $limite) {
                    $bracketStatus = 'entra';
                    $nombresTxt .= $user->name . "\n";
                } else {
                    $bracketStatus = 'reserva';
                }
            }

            $jugadores[] = [
                'id' => $user->id,
                'name' => $user->name,
                'puesto' => $isDropped ? 'dropped' : 'active',
                'bracket_status' => $bracketStatus,
                'active_pos' => $activePosition,
                'reserva_num' => ($bracketStatus === 'reserva') ? ($activeCount - $limite) : null,
                'has_deck' => $piezasRegistradas >= $requiredBeys,
                'team_id' => $user->team_id,
                'team_name' => $user->team_name ?? 'SIN EQUIPO / AGENTE LIBRE'
            ];

            $inscribedIds[] = $user->id;
        }

        $user = auth()->user();
        $canManageHelpers = $user ? $user->can('manageStaff', $event) : false;

        $availableUsers = [];
        if ($isStaff) {
            $availableUsers = \App\Models\User::whereNotIn('id', $inscribedIds)
                ->select('id', 'name')
                ->orderBy('name', 'asc')
                ->get();
        }

        $staffAsignado = $event->judges()->with('roles')->get()->map(function ($st) {
            $roles = $st->roles->pluck('name');
            $isMainJudge = $roles->contains('admin') || $roles->contains('juez');
            $isOnlyRevisor = !$isMainJudge && $roles->contains('revisor');
            return [
                'id'         => $st->id,
                'name'       => $st->name,
                'is_judge'   => $isMainJudge,
                'is_revisor' => $isOnlyRevisor,
                'is_helper'  => !$isMainJudge && !$isOnlyRevisor,
            ];
        })->values();

        $staffIds = $staffAsignado->pluck('id')->toArray();
        $availableStaffUsers = [];
        if ($canManageHelpers) {
            $availableStaffUsers = \App\Models\User::whereNotIn('id', $staffIds)
                ->select('id', 'name')
                ->orderBy('name', 'asc')
                ->get();
        }

        return response()->json([
            'success'               => true,
            'jugadores'             => $jugadores,
            'nombres'               => $nombresTxt,
            'is_staff'              => $isStaff,
            'can_manage_helpers'    => $canManageHelpers,
            'staff_asignado'        => $staffAsignado,
            'available_staff_users' => $availableStaffUsers,
            'is_team_event'         => $isTeamEvent,
            'event_type'            => $event->beys,
            'event_status'          => $event->status,
            'aforo_maximo'          => $limite,
            'available_users'       => $availableUsers
        ]);
    }

    public function addJugador(Request $request, $eventId)
    {
        $event = Event::findOrFail($eventId);

        if (!$this->canManageEvent($event)) {
            return response()->json(['success' => false, 'message' => '⛔ Acceso denegado'], 403);
        }

        $userId = $request->input('user_id');
        if (!$userId) {
            return response()->json(['success' => false, 'message' => 'Selecciona un jugador']);
        }

        $exists = \Illuminate\Support\Facades\DB::table('assist_user_event')
            ->where('event_id', $eventId)
            ->where('user_id', $userId)
            ->exists();

        if (!$exists) {
            \Illuminate\Support\Facades\DB::table('assist_user_event')->insert([
                'event_id' => $eventId,
                'user_id' => $userId,
                'puesto' => null,
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }

        return response()->json(['success' => true, 'message' => '✅ Jugador añadido a la arena']);
    }

    public function dropJugador($eventId, $userId)
    {
        $event = \App\Models\Event::findOrFail($eventId);

        if (!$this->canManageEvent($event)) {
            return response()->json(['success' => false, 'message' => '⛔ Acceso denegado'], 403);
        }

        \Illuminate\Support\Facades\DB::table('assist_user_event')
            ->where('event_id', $eventId)
            ->where('user_id', $userId)
            ->update(['puesto' => 'dropped']);

        return response()->json([
            'success' => true,
            'message' => 'Jugador retirado del torneo exitosamente.'
        ]);
    }

    public function lockMatch($matchId)
    {
        $match = TournamentMatch::with('lockedByUser:id,name')->findOrFail($matchId);
        $event = Event::findOrFail($match->event_id);

        if (!$this->canManageEvent($event)) {
            $msg = $event->isLocked()
                ? '⛔ Este torneo está finalizado/cerrado. Solo un administrador puede editarlo.'
                : 'No tienes permisos de arbitraje.';
            return response()->json(['success' => false, 'message' => $msg], 403);
        }

        $previousJudge = null;
        if ($match->locked_by !== null && $match->locked_by !== auth()->id()) {
            $previousJudge = $match->lockedByUser ? $match->lockedByUser->name : 'Otro árbitro';
        }

        $match->locked_by = auth()->id();
        $match->save();

        return response()->json([
            'success'        => true,
            'taken_over'     => !is_null($previousJudge),
            'previous_judge' => $previousJudge
        ]);
    }

    public function unlockMatch($matchId)
    {
        $match = TournamentMatch::findOrFail($matchId);
        $event = Event::findOrFail($match->event_id);

        if (auth()->check() && auth()->user()->can('unlockMatch', [$event, $match->locked_by])) {
            $match->locked_by = null;
            $match->save();
            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false, 'message' => '⛔ No tienes permisos para desbloquear esta mesa.'], 403);
    }

    public function finalizeTournament($eventId)
    {
        $event = Event::findOrFail($eventId);

        if (!$this->canManageEvent($event)) {
            return response()->json(['success' => false, 'message' => '⛔ Acceso denegado.'], 403);
        }

        $teamMatches = TournamentMatch::where('event_id', $eventId)
            ->whereNotNull('team1_id')
            ->whereNotNull('team2_id')
            ->where('status', 'completed')
            ->get();

        $volcados = 0;

        if ($teamMatches->isNotEmpty() || in_array($event->beys, ['equipos', 'crew_battle'])) {
            $primer_dia_mes_actual = \Carbon\Carbon::now()->startOfMonth();
            $ultimo_dia_mes_actual = \Carbon\Carbon::now()->endOfMonth();

            foreach ($teamMatches as $tm) {
                $ya_existe_este_mes = \Illuminate\Support\Facades\DB::table('teams_versus')
                    ->where(function($query) use ($tm) {
                        $query->where(function($q) use ($tm) {
                            $q->where('team_id_1', $tm->team1_id)
                              ->where('team_id_2', $tm->team2_id);
                        })
                        ->orWhere(function($q) use ($tm) {
                            $q->where('team_id_1', $tm->team2_id)
                              ->where('team_id_2', $tm->team1_id);
                        });
                    })
                    ->whereBetween('created_at', [$primer_dia_mes_actual, $ultimo_dia_mes_actual])
                    ->exists();

                if (!$ya_existe_este_mes) {
                    \Illuminate\Support\Facades\DB::table('teams_versus')->insert([
                        'team_id_1'  => $tm->team1_id,
                        'team_id_2'  => $tm->team2_id,
                        'result_1'   => $tm->player1_score,
                        'result_2'   => $tm->player2_score,
                        'matchup'    => $event->mode ?? 'beybladex',
                        'url'        => url("/events/{$eventId}"),
                        'status'     => 'OPEN',
                        'created_at' => \Carbon\Carbon::now(),
                        'updated_at' => \Carbon\Carbon::now(),
                    ]);
                    $volcados++;
                }
            }
        }

        $hasEngineMatches = TournamentMatch::where('event_id', $eventId)->exists();
        if ($hasEngineMatches && empty($event->challonge)) {
            $event->challonge = route('torneo.bracket', $event->id);
        }

        $event->status = in_array($event->beys, ['ranking', 'rankingplus']) ? 'PENDING' : 'COMPLETED';
        $event->save();

        if ($teamMatches->isEmpty() && !in_array($event->beys, ['equipos', 'crew_battle'])) {
            try {
                $standingsData = $this->standingsService->getStandings($event->id);
                $clasificacion = $standingsData['clasificacion'] ?? [];

                foreach ($clasificacion as $player) {
                    $nombrePuesto = $player['puesto_oficial'] ?? 'decimoseptimo';

                    \Illuminate\Support\Facades\DB::table('assist_user_event')
                        ->where('event_id', $event->id)
                        ->where('user_id', $player['id'])
                        ->where(function ($q) {
                            $q->whereNull('puesto')
                              ->orWhere('puesto', '')
                              ->orWhere('puesto', 'active')
                              ->orWhere('puesto', 'participante')
                              ->orWhere('puesto', '!=', 'dropped');
                        })
                        ->update(['puesto' => $nombrePuesto]);
                }

                // Community Race: puntuar al instante al cerrar en el Hub (sin afectar la liga oficial)
                if (in_array($event->beys, ['ranking', 'rankingplus'])) {
                    try {
                        app(\App\Services\CommunityRace\CommunityRaceService::class)
                            ->syncEventPoints($event, 'hub_close');
                    } catch (\Throwable $crEx) {
                        \Illuminate\Support\Facades\Log::warning("Error Community Race al cerrar torneo en Hub: " . $crEx->getMessage());
                    }
                }

                $this->discordNotifier->sendTournamentReport($event, $clasificacion);
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning("Error post-cierre torneo: " . $e->getMessage());
            }
        }

        $msg = $teamMatches->isNotEmpty()
            ? "🏆 Torneo finalizado. ¡{$volcados} duelo(s) de equipos generados en estado OPEN para validación!"
            : "🏆 Acta cerrada, posiciones compartidas guardadas y enlace del cuadro vinculado.";

        return response()->json(['success' => true, 'message' => $msg]);
    }

    public function createFastDuel(Request $request)
    {
        if (!auth()->user()->hasAnyRole(['admin', 'juez', 'arbitro', 'revisor'])) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado'], 403);
        }

        $request->validate([
            'team1_id' => 'required',
            'team2_id' => 'required|different:team1_id'
        ]);

        $t1 = \App\Models\Team::select('id', 'name')->findOrFail($request->team1_id);
        $t2 = \App\Models\Team::select('id', 'name')->findOrFail($request->team2_id);

        $event = \App\Models\Event::create([
            'name' => "Duelo Express: {$t1->name} vs {$t2->name}",
            'mode' => 'beybladex',
            'city' => 'Arena Local',
            'location' => 'Arena Express',
            'region_id' => 1,
            'date' => now()->toDateString(),
            'time' => now()->toTimeString(),
            'imagen' => 'upload-events/crew_battle.png',
            'beys' => 'crew_battle',
            'deck' => '1on1',
            'configuration' => 'RoundRobin',
            'stadiums' => 1,
            'status' => 'LIVE',
            'created_by' => auth()->id()
        ]);

        $usersT1 = \Illuminate\Support\Facades\DB::table('team_user')->where('team_id', $t1->id)->pluck('user_id');
        $usersT2 = \Illuminate\Support\Facades\DB::table('team_user')->where('team_id', $t2->id)->pluck('user_id');
        $allUsers = $usersT1->merge($usersT2);

        foreach ($allUsers as $uid) {
            \Illuminate\Support\Facades\DB::table('assist_user_event')->insert([
                'event_id' => $event->id,
                'user_id' => $uid,
                'puesto' => 'active',
                'created_at' => now(),
                'updated_at' => now()
            ]);

            \App\Models\TournamentResult::create([
                'user_id' => $uid,
                'event_id' => $event->id,
                'blade' => 'DESCONOCIDO',
                'ratchet' => '-',
                'bit' => '-',
                'victorias' => 0, 'derrotas' => 0, 'puntos_ganados' => 0, 'puntos_perdidos' => 0
            ]);
        }

        \App\Models\TournamentMatch::create([
            'event_id' => $event->id,
            'round_number' => 1,
            'bracket_type' => 'round_robin',
            'team1_id' => $t1->id,
            'team2_id' => $t2->id,
            'player1_id' => null,
            'player2_id' => null,
            'status' => 'pending',
            'player1_score' => 0,
            'player2_score' => 0,
        ]);

        return response()->json(['success' => true, 'event_id' => $event->id]);
    }

    private function getActiveTeamMembers($eventId, $teamId) {
        return \Illuminate\Support\Facades\DB::table('assist_user_event')
            ->join('team_user', 'assist_user_event.user_id', '=', 'team_user.user_id')
            ->where('assist_user_event.event_id', $eventId)
            ->where('team_user.team_id', $teamId)
            ->where(function($q) {
                $q->whereNull('assist_user_event.puesto')
                  ->orWhere('assist_user_event.puesto', '!=', 'dropped');
            })
            ->pluck('assist_user_event.user_id');
    }

    public function avanzarPartidaBracket($matchId)
    {
        $match = TournamentMatch::findOrFail($matchId);
        $event = Event::findOrFail($match->event_id);

        if (!$this->canManageEvent($event)) {
            return response()->json(['success' => false, 'message' => '⛔ Acceso denegado.'], 403);
        }

        if ($match->status !== 'completed' || in_array($match->bracket_type, ['swiss', 'round_robin'])) {
            return response()->json(['success' => false, 'message' => 'Esta partida aún no se puede avanzar.'], 400);
        }

        $isTeamMatch = !is_null($match->team1_id) && !is_null($match->team2_id);
        $effectiveWinnerId = $isTeamMatch ? ($match->winner_team_id ?? $match->winner_id) : $match->winner_id;

        $alreadyAdvanced = TournamentMatch::where('event_id', $match->event_id)
            ->where('round_number', '>', $match->round_number)
            ->whereIn('bracket_type', ['winners', 'losers', 'grand_final', 'grand_final_reset'])
            ->where(function($q) use ($isTeamMatch, $effectiveWinnerId) {
                if ($isTeamMatch) {
                    $q->where('team1_id', $effectiveWinnerId)
                      ->orWhere('team2_id', $effectiveWinnerId);
                } else {
                    $q->where('player1_id', $effectiveWinnerId)
                      ->orWhere('player2_id', $effectiveWinnerId);
                }
            })
            ->exists();

        if ($alreadyAdvanced) {
            return response()->json([
                'success' => false,
                'already_advanced' => true,
                'message' => '⚠️ Este jugador ya había sido avanzado anteriormente en el cuadro.'
            ]);
        }

        $engine = new \App\Services\Tournament\DoubleEliminationEngine();
        $engine->progressMatch($match);

        return response()->json(['success' => true, 'message' => '¡Jugador avanzado en el cuadro!']);
    }

    private function buildFullBracketTree($eventId)
    {
        $allBracketMatches = \App\Models\TournamentMatch::with(['player1:id,name', 'player2:id,name', 'team1:id,name', 'team2:id,name'])
            ->where('event_id', $eventId)
            ->whereNotIn('bracket_type', ['swiss', 'round_robin'])
            ->orderBy('round_number', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        if ($allBracketMatches->isEmpty()) {
            return [collect(), collect(), collect()];
        }

        $engine = new \App\Services\Tournament\DoubleEliminationEngine();
        $topology = $engine->buildBracketTopology($eventId);

        $winnersAll = $allBracketMatches->where('bracket_type', 'winners')->groupBy('round_number');
        if ($winnersAll->isEmpty()) {
            return [collect(), collect(), collect()];
        }

        $firstRound = $winnersAll->keys()->min();

        $visibleMatches = $allBracketMatches->filter(function ($m) use ($topology) {
            return empty($topology['hidden'][$m->id]);
        });

        foreach ($visibleMatches as $m) {
            $m->match_number = $topology['numbers'][$m->id] ?? $m->id;
            $m->p1_placeholder = $topology['sources'][$m->id][1] ?? 'ESPERANDO...';
            $m->p2_placeholder = $topology['sources'][$m->id][2] ?? 'ESPERANDO...';
            $m->next_win_match_id = $topology['targets'][$m->id]['win']['match_id'] ?? null;
            $m->next_lose_match_id = $topology['targets'][$m->id]['lose']['match_id'] ?? null;
        }

        $winnersRaw = $visibleMatches->where('bracket_type', 'winners')->groupBy('round_number');
        $losersRaw = $visibleMatches->where('bracket_type', 'losers')->groupBy('round_number');
        $finals = $visibleMatches->whereIn('bracket_type', ['grand_final', 'grand_final_reset'])->values();

        $winnersBracket = collect();
        foreach ($winnersRaw as $absRound => $matches) {
            $relRound = $absRound - $firstRound + 1;
            $winnersBracket->put($relRound, $matches->values());
        }

        $losersBracket = collect();
        foreach ($losersRaw as $absRound => $matches) {
            $relRound = $absRound - $firstRound + 1;
            $losersBracket->put($relRound, $matches->values());
        }

        return [$winnersBracket, $losersBracket, $finals];
    }

    public function showBracket($eventId)
    {
        $event = \App\Models\Event::findOrFail($eventId);
        [$winnersBracket, $losersBracket, $finals] = $this->buildFullBracketTree($eventId);

        $swissRounds = \App\Models\TournamentMatch::with(['player1:id,name', 'player2:id,name', 'team1:id,name', 'team2:id,name'])
            ->where('event_id', $eventId)
            ->whereIn('bracket_type', ['swiss', 'round_robin'])
            ->orderBy('round_number', 'asc')
            ->orderByRaw('COALESCE(swiss_group, 0) asc')
            ->orderBy('id', 'asc')
            ->get()
            ->groupBy('round_number');

        $standingsData = $this->standingsService->getStandings($eventId);
        $bracketUserIds = \App\Models\TournamentMatch::where('event_id', $eventId)
            ->get(['player1_id', 'player2_id'])
            ->flatMap(fn($m) => [$m->player1_id, $m->player2_id])
            ->filter()
            ->unique()
            ->values()
            ->all();
        $auraTiers = app(\App\Services\Subscription\SubscriptionService::class)->getActiveTiersByUserIds($bracketUserIds);

        $canSeeLiveTelemetry = auth()->check() && (
            auth()->user()->hasRole('admin') || auth()->user()->hasSubscriptionAtLeast('bronce')
        );

        $liveEventTelemetry = null;
        if ($canSeeLiveTelemetry) {
            $finRow = DB::selectOne("
                SELECT
                    COUNT(*) as total,
                    SUM(CASE WHEN mb.finish_type = 'xtreme' THEN 1 ELSE 0 END) as xtreme_cnt,
                    SUM(CASE WHEN mb.finish_type = 'burst' THEN 1 ELSE 0 END) as burst_cnt,
                    SUM(CASE WHEN mb.finish_type = 'over' THEN 1 ELSE 0 END) as over_cnt,
                    SUM(CASE WHEN mb.finish_type = 'spin' THEN 1 ELSE 0 END) as spin_cnt
                FROM match_battles mb
                JOIN tournament_matches tm ON mb.tournament_match_id = tm.id
                WHERE tm.event_id = ?
                  AND mb.winner_id IS NOT NULL
                  AND mb.finish_type IN ('spin', 'over', 'burst', 'xtreme')
            ", [$eventId]);

            $topBlade = DB::selectOne("
                SELECT c.blade, COUNT(*) as wins
                FROM match_battles mb
                JOIN tournament_matches tm ON mb.tournament_match_id = tm.id
                JOIN tournament_results c ON c.id = CASE WHEN mb.winner_id = tm.player1_id THEN mb.player1_combo_id ELSE mb.player2_combo_id END
                WHERE tm.event_id = ?
                  AND mb.winner_id IS NOT NULL
                  AND mb.finish_type IN ('spin', 'over', 'burst', 'xtreme')
                  AND c.blade IS NOT NULL AND c.blade NOT LIKE '%Selecciona%'
                GROUP BY c.blade
                ORDER BY wins DESC
                LIMIT 1
            ", [$eventId]);

            $tot = (int) ($finRow->total ?? 0);
            $liveEventTelemetry = [
                'total'     => $tot,
                'xtreme'    => (int) ($finRow->xtreme_cnt ?? 0),
                'burst'     => (int) ($finRow->burst_cnt ?? 0),
                'over'      => (int) ($finRow->over_cnt ?? 0),
                'spin'      => (int) ($finRow->spin_cnt ?? 0),
                'top_blade' => $topBlade ? ($topBlade->blade . ' (' . $topBlade->wins . 'W)') : null,
            ];
        }

        return view('hub.bracket', compact(
            'event', 'winnersBracket', 'losersBracket', 'finals', 'swissRounds',
            'standingsData', 'auraTiers', 'canSeeLiveTelemetry', 'liveEventTelemetry'
        ));
    }

    public function renderBracketHtml($eventId)
    {
        [$winnersBracket, $losersBracket, $finals] = $this->buildFullBracketTree($eventId);
        $bracketUserIds = \App\Models\TournamentMatch::where('event_id', $eventId)
            ->get(['player1_id', 'player2_id'])
            ->flatMap(fn($m) => [$m->player1_id, $m->player2_id])
            ->filter()
            ->unique()
            ->values()
            ->all();
        $auraTiers = app(\App\Services\Subscription\SubscriptionService::class)->getActiveTiersByUserIds($bracketUserIds);

        return view('hub.partials.bracket_content', compact('winnersBracket', 'losersBracket', 'finals', 'auraTiers'));
    }

    public function showStadiumTv($eventId)
    {
        $event = \App\Models\Event::with('region')->findOrFail($eventId);
        return view('hub.tv', compact('event'));
    }

    public function showCameraMode(Request $request, $eventId)
    {
        $event = \App\Models\Event::with('region')->findOrFail($eventId);
        $isTeamEvent = in_array($event->beys, ['equipos', 'crew_battle']) || str_starts_with((string) $event->name, 'Duelo Express:');
        $camChannel = max(1, min(6, (int) $request->query('cam', 1)));
        return view('hub.camera', compact('event', 'isTeamEvent', 'camChannel'));
    }

    public function setCameraFocusMatch(Request $request, $eventId)
    {
        $event = Event::findOrFail($eventId);
        if (!auth()->check() || !auth()->user()->can('manageArena', $event)) {
            return response()->json(['success' => false, 'message' => 'Sin permisos para enfocar cámara en este torneo.'], 403);
        }

        $camChannel = max(1, min(6, (int) $request->input('cam', 1)));
        $matchId = $request->input('match_id');
        $cacheKey = "sbbl_camera_focus_{$eventId}_cam_{$camChannel}";

        if (empty($matchId)) {
            \Illuminate\Support\Facades\Cache::forget($cacheKey);
            return response()->json(['success' => true, 'cam' => $camChannel, 'focused_match_id' => null, 'message' => "Cámara {$camChannel} en modo espera."]);
        }

        $match = TournamentMatch::where('event_id', $eventId)->findOrFail($matchId);
        \Illuminate\Support\Facades\Cache::put($cacheKey, (int) $match->id, now()->addHours(12));

        return response()->json([
            'success' => true,
            'cam' => $camChannel,
            'focused_match_id' => (int) $match->id,
            'message' => "Mesa enfocada en Cámara {$camChannel}."
        ]);
    }

    public function getCameraState(Request $request, $eventId)
    {
        $event = Event::findOrFail($eventId);
        $isTeamEvent = in_array($event->beys, ['equipos', 'crew_battle']) || str_starts_with((string) $event->name, 'Duelo Express:');
        $currentRound = (int) (TournamentMatch::where('event_id', $eventId)->max('round') ?? 0);
        $camChannel = max(1, min(6, (int) $request->query('cam', 1)));

        $cacheKey = "sbbl_camera_focus_{$eventId}_cam_{$camChannel}";
        $focusedMatchId = \Illuminate\Support\Facades\Cache::get($cacheKey);

        $match = null;
        if ($focusedMatchId) {
            $match = TournamentMatch::with(['player1:id,name', 'player2:id,name', 'team1:id,name', 'team2:id,name'])
                ->where('event_id', $eventId)
                ->find($focusedMatchId);
        }

        // Fallback inteligente solo en Cámara 1: si no hay foco manual y hay una partida activa/bloqueada, enfocarla
        if (!$match && $camChannel === 1) {
            $activeQuery = TournamentMatch::with(['player1:id,name', 'player2:id,name', 'team1:id,name', 'team2:id,name'])
                ->where('event_id', $eventId)
                ->where('status', '!=', 'completed');

            $lockedActive = (clone $activeQuery)->whereNotNull('locked_by')->orderByDesc('updated_at')->first();
            if ($lockedActive) {
                $match = $lockedActive;
            } elseif ((clone $activeQuery)->count() === 1) {
                $match = $activeQuery->first();
            }
        }

        $focusedData = null;
        if ($match) {
            $isTeamMatch = $match->team1_id !== null || $match->team2_id !== null || $isTeamEvent;
            $lastBattle = \App\Models\MatchBattle::where('tournament_match_id', $match->id)
                ->orderByDesc('id')
                ->first(['id', 'finish_type', 'winner_id', 'created_at']);

            $focusedData = [
                'id' => (int) $match->id,
                'match_number' => $match->match_number ?: $match->id,
                'round' => (int) ($match->round ?: $currentRound),
                'is_team_match' => $isTeamMatch,
                'p1_name' => $isTeamMatch ? ($match->team1->name ?? 'Equipo 1') : ($match->player1->name ?? 'Jugador 1'),
                'p2_name' => $isTeamMatch ? ($match->team2->name ?? 'Equipo 2') : ($match->player2->name ?? 'Jugador 2'),
                'p1_score' => (int) ($match->player1_score ?? 0),
                'p2_score' => (int) ($match->player2_score ?? 0),
                'status' => $match->status,
                'last_battle' => $lastBattle ? [
                    'id' => (int) $lastBattle->id,
                    'finish_type' => $lastBattle->finish_type,
                ] : null,
            ];
        }

        return response()->json([
            'event_id' => (int) $event->id,
            'event_name' => $event->name,
            'is_team_event' => $isTeamEvent,
            'current_round' => $currentRound,
            'focused_match_id' => $focusedData ? $focusedData['id'] : null,
            'focused_match' => $focusedData,
        ]);
    }

    private function getLockedSwissTopCut(Event $event): ?array
    {
        $note = (string) ($event->note ?? '');
        if (preg_match('/<!--\s*SBBL_TOPCUT:(.*?)\s*-->/s', $note, $m)) {
            $decoded = json_decode($m[1], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return null;
    }

    private function saveLockedSwissTopCut(Event $event, ?int $topSize, ?int $topPerGroup, bool $noTopCut = false): void
    {
        $cleanNote = preg_replace('/<!--\s*SBBL_TOPCUT:.*?\s*-->/s', '', (string) ($event->note ?? ''));
        $payload = json_encode([
            'top_size'      => $topSize,
            'top_per_group' => $topPerGroup,
            'no_top_cut'    => $noTopCut,
        ]);
        $event->note = trim($cleanNote) . "\n<!-- SBBL_TOPCUT:{$payload} -->";
        $event->save();
    }
}
