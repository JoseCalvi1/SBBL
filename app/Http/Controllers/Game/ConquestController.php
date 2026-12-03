<?php

namespace App\Http\Controllers\Game;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\TeamActiveBuff;
use App\Models\TeamChatMessage;
use App\Models\User;
use App\Models\WarNews;
use App\Models\Zone;
use App\Services\Conquest\ConquestService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ConquestController extends Controller
{
    private ConquestService $conquestService;

    public function __construct(ConquestService $conquestService)
    {
        $this->conquestService = $conquestService;
    }

    public function welcome()
    {
        $zonesCount = Zone::count();
        $bladersCount = User::count();

        $ctx = $this->conquestService->getTurnContext();
        $nextClose = $ctx['next_close']->format('d/m');
        $isConquestPhase = $ctx['is_conquest_phase'];
        $phaseName = $ctx['phase_name'];
        $turnModifier = $ctx['modifier'];

        return view('game.welcome', compact('zonesCount', 'bladersCount', 'nextClose', 'isConquestPhase', 'phaseName', 'turnModifier'));
    }

    public function map()
    {
        $user = Auth::user();
        $userTeam = $user->active_team;

        $ctx = $this->conquestService->getTurnContext();
        $startDate = $ctx['start_date'];
        $nextClose = $ctx['next_close'];
        $turnModifier = $ctx['modifier'];
        $modifierCode = $turnModifier['code'] ?? 'standard_war';

        $zones = Zone::with('team:id,name,color')->get();
        $teamsCache = Team::select('id', 'name', 'color', 'points_x3')->get()->keyBy('id');
        $activeBuffsByTeam = DB::table('team_active_buffs')
            ->where('expires_at', '>', now())
            ->get()
            ->groupBy('team_id');

        $teamAttackStats = $this->conquestService->buildZoneAttackStats(
            $startDate,
            $teamsCache,
            $activeBuffsByTeam,
            null,
            $zones,
            $modifierCode
        );

        $myPower = $this->conquestService->calculateUserPower($user, $startDate, $teamsCache, $activeBuffsByTeam, $modifierCode);

        $activeVote = DB::table('conquest_votes')
            ->join('zones', 'conquest_votes.zone_id', '=', 'zones.id')
            ->where('conquest_votes.user_id', $user->id)
            ->where('conquest_votes.created_at', '>=', $startDate)
            ->orderByDesc('conquest_votes.created_at')
            ->select('zones.slug', 'zones.name')
            ->first();

        $currentVoteSlug = $activeVote ? $activeVote->slug : null;
        $currentVoteName = $activeVote ? $activeVote->name : null;

        $myActiveBuffs = $userTeam
            ? TeamActiveBuff::where('team_id', $userTeam->id)->where('expires_at', '>', now())->get()
            : collect();

        $zoneEffects = DB::table('conquest_zone_effects')
            ->where('expires_at', '>', now())
            ->get();
        $fortifiedZoneIds = $zoneEffects->where('effect_type', 'fortify')->pluck('zone_id')->unique()->values()->all();
        $jammedZoneIds = $zoneEffects->where('effect_type', 'jammer')->pluck('zone_id')->unique()->values()->all();

        $controlledRegions = $this->conquestService->getTeamControlledRegions($zones);
        $globalLeaderboard = $this->conquestService->getGlobalLeaderboard($zones, $teamsCache);

        $teamActivity = collect();
        if ($userTeam) {
            $teamActivity = DB::table('conquest_votes')
                ->join('users', 'users.id', '=', 'conquest_votes.user_id')
                ->join('zones', 'zones.id', '=', 'conquest_votes.zone_id')
                ->where('conquest_votes.team_id', $userTeam->id)
                ->where('conquest_votes.created_at', '>=', $startDate)
                ->select('users.name as user_name', 'zones.name as zone_name', 'conquest_votes.created_at')
                ->orderByDesc('conquest_votes.created_at')
                ->limit(15)
                ->get();
        }

        $factionStats = User::whereNotNull('faction')
            ->select('faction', DB::raw('count(*) as total'))
            ->groupBy('faction')
            ->get();

        $totalFactions = $factionStats->sum('total') ?: 1;
        $cycleMissions = $this->conquestService->getCycleMissions($user, $startDate, $ctx['current_round']);
        $achievements = $this->conquestService->getUserAchievements($user);

        // Último turno resuelto para el modal de resumen post-turno
        $lastResolvedTurn = DB::table('conquest_turns')
            ->whereNotNull('resolved_at')
            ->orderByDesc('turn_number')
            ->first();

        if ($lastResolvedTurn) {
            $lastResolvedTurn->mvp_attack_name = $lastResolvedTurn->mvp_attack_user_id
                ? User::where('id', $lastResolvedTurn->mvp_attack_user_id)->value('name')
                : null;
            $lastResolvedTurn->mvp_defense_name = $lastResolvedTurn->mvp_defense_user_id
                ? User::where('id', $lastResolvedTurn->mvp_defense_user_id)->value('name')
                : null;
            $lastResolvedTurn->battle_zone_name = $lastResolvedTurn->battle_of_turn_zone_id
                ? ($zones->firstWhere('id', $lastResolvedTurn->battle_of_turn_zone_id)->name ?? null)
                : null;
        }

        $localProvincesMap = $this->conquestService->calculateUsersLocalProvinces([$user->id], $startDate);
        $myLocalProvinces = array_keys($localProvincesMap[$user->id] ?? []);

        $currentRound = $ctx['current_round'];
        $nextRound = $ctx['next_round'];
        $phaseName = $ctx['phase_name'];
        $phaseColor = $ctx['phase_color'];
        $votingEnabled = $ctx['voting_enabled'];
        $zonesCount = $zones->where('team_id', '!=', null)->count();
        $bladersCount = User::count();
        $isCaptain = $user->isCaptainOf($userTeam);

        return view('game.map', compact(
            'zones', 'teamAttackStats', 'myPower', 'globalLeaderboard',
            'nextClose', 'teamActivity', 'currentRound', 'nextRound',
            'phaseName', 'phaseColor', 'votingEnabled', 'zonesCount', 'bladersCount',
            'factionStats', 'totalFactions', 'currentVoteSlug', 'currentVoteName',
            'myActiveBuffs', 'cycleMissions', 'isCaptain', 'turnModifier',
            'controlledRegions', 'fortifiedZoneIds', 'jammedZoneIds',
            'lastResolvedTurn', 'achievements', 'myLocalProvinces'
        ));
    }

    public function history()
    {
        $history = DB::table('conquest_history')
            ->join('zones', 'conquest_history.zone_id', '=', 'zones.id')
            ->join('teams', 'conquest_history.winner_team_id', '=', 'teams.id')
            ->select(
                'conquest_history.id',
                'conquest_history.turn_number',
                'conquest_history.zone_id',
                'conquest_history.winner_team_id',
                'conquest_history.date_won',
                'conquest_history.points_spent',
                'conquest_history.defense_power',
                'conquest_history.created_at',
                'zones.name as zone_name',
                'zones.slug as zone_slug',
                'teams.name as team_name',
                'teams.color as team_color'
            )
            ->orderByDesc('conquest_history.date_won')
            ->orderByDesc('conquest_history.id')
            ->limit(150)
            ->get();

        $topConquerors = DB::table('conquest_history')
            ->join('teams', 'conquest_history.winner_team_id', '=', 'teams.id')
            ->select('teams.id', 'teams.name', 'teams.color', DB::raw('COUNT(*) as total_conquests'), DB::raw('SUM(conquest_history.points_spent) as total_power'))
            ->groupBy('teams.id', 'teams.name', 'teams.color')
            ->orderByDesc('total_conquests')
            ->limit(10)
            ->get();

        // Datos para Time-Lapse / Replay del mapa por turno
        $turns = DB::table('conquest_turns')
            ->whereNotNull('resolved_at')
            ->orderBy('turn_number')
            ->get();

        $zones = Zone::with('team:id,name,color')->get(['id', 'name', 'slug', 'team_id']);

        return view('game.history', compact('history', 'topConquerors', 'turns', 'zones'));
    }

    public function getChatMessages(Request $request)
    {
        $user = Auth::user();
        $team = $user->active_team;
        if (!$team) {
            return response()->json([]);
        }

        $afterId = (int) $request->query('after_id', 0);

        $query = TeamChatMessage::with('user:id,name')
            ->where('team_id', $team->id);

        if ($afterId > 0) {
            $messages = $query->where('id', '>', $afterId)
                ->orderBy('id', 'asc')
                ->take(50)
                ->get();
        } else {
            $messages = $query->latest('id')
                ->take(50)
                ->get()
                ->reverse()
                ->values();
        }

        if ($messages->isEmpty()) {
            return response()->json([]);
        }

        $tiersMap = app(\App\Services\Subscription\SubscriptionService::class)
            ->getActiveTiersByUserIds($messages->pluck('user_id')->all());

        $messages->each(function ($msg) use ($tiersMap) {
            if ($msg->user) {
                $msg->user->aura_tier = $tiersMap[$msg->user_id] ?? null;
            }
        });

        return response()->json($messages);
    }

    public function sendChatMessage(Request $request)
    {
        $request->validate(['message' => 'required|string|max:255']);
        $user = Auth::user();
        $team = $user->active_team;

        if (!$team) {
            return response()->json(['error' => 'Sin equipo'], 403);
        }

        $msg = TeamChatMessage::create([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'message' => trim($request->message),
        ]);

        return response()->json(['success' => true, 'id' => $msg->id]);
    }

    public function vote(Request $request)
    {
        $ctx = $this->conquestService->getTurnContext();

        if (!$ctx['voting_enabled']) {
            return response()->json([
                'success' => false,
                'error' => '⛔ FASE DE CONQUISTA EN CURSO. Las votaciones están cerradas hasta el lunes (o usa Despliegue Relámpago en el Mercado).',
            ], 422);
        }

        $request->validate([
            'zone_slug' => 'required|exists:zones,slug',
        ]);

        $user = Auth::user();
        $team = $user->active_team;

        if (!$team) {
            return response()->json([
                'success' => false,
                'error' => 'Necesitas unirte a un equipo para participar en la guerra.',
            ], 403);
        }

        $zone = Zone::where('slug', $request->zone_slug)->firstOrFail();

        if ($zone->team_id === $team->id) {
            return response()->json([
                'success' => false,
                'error' => '¡No puedes atacar tu propio territorio! Defiéndelo ganando puntos en la liga.',
            ], 422);
        }

        DB::transaction(function () use ($user, $zone, $team, $ctx) {
            DB::table('conquest_votes')
                ->where('user_id', $user->id)
                ->where('created_at', '>=', $ctx['start_date'])
                ->delete();

            DB::table('conquest_votes')->insert([
                'user_id' => $user->id,
                'zone_id' => $zone->id,
                'team_id' => $team->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $this->conquestService->unlockAchievement($user->id, 'first_deploy');

        $localMap = $this->conquestService->calculateUsersLocalProvinces([$user->id], $ctx['start_date']);
        $zoneKey = mb_strtolower(trim($zone->name));
        if (!empty($localMap[$user->id][$zoneKey])) {
            $this->conquestService->unlockAchievement($user->id, 'local_hero');
        }

        return response()->json([
            'success' => true,
            'message' => '¡Ataque coordinado en ' . $zone->name . '!',
            'zone_slug' => $zone->slug,
            'zone_name' => $zone->name,
            'user_name' => $user->name,
            'created_at_hi' => now()->format('H:i'),
            'team_color' => $team->color ?? '#fff',
        ]);
    }

    public function news()
    {
        $lastNewsItem = WarNews::latest()->first();

        if (!$lastNewsItem) {
            $news = collect();
        } else {
            $batchTime = $lastNewsItem->created_at->copy()->subMinutes(10);
            $news = WarNews::where('created_at', '>=', $batchTime)
                ->latest()
                ->get();
        }

        return view('game.news', compact('news'));
    }

    public function generateTestNews()
    {
        $user = Auth::user();
        if (!$user || (!$user->hasRole('admin') && $user->id !== 1)) {
            abort(403, 'Acceso denegado.');
        }

        WarNews::create([
            'title' => '⚠️ ALERTA DE INTELIGENCIA',
            'content' => 'Los satélites detectan movimientos masivos de tropas hacia MADRID. Se estima una fuerza de ataque de 5.000 unidades del Equipo Rojo.',
            'type' => 'attack',
        ]);

        WarNews::create([
            'title' => '🚩 CAMBIO DE RÉGIMEN EN BARCELONA',
            'content' => 'Tras una semana de asedio, las defensas han caído. El territorio pasa a estar bajo control del Equipo Azul.',
            'type' => 'conquest',
        ]);

        WarNews::create([
            'title' => '🛡️ MURALLA INQUEBRANTABLE',
            'content' => 'El Equipo Amarillo ha repelido con éxito la invasión en SEVILLA. Los atacantes se retiran con graves bajas.',
            'type' => 'defense',
        ]);

        return redirect()->route('conquest.news');
    }

    public function updatePinnedMessage(Request $request)
    {
        $user = Auth::user();
        $team = $user->active_team;

        if (!$team) {
            return response()->json(['error' => 'No perteneces a ningún equipo activo.'], 403);
        }

        if (!$user->isCaptainOf($team)) {
            return response()->json(['error' => 'Solo el Capitán puede fijar órdenes prioritarias.'], 403);
        }

        $request->validate(['message' => 'required|string|max:100']);

        $cleanMessage = trim($request->message);
        $team->pinned_message = $cleanMessage;
        $team->pinned_message_updated_at = now();
        $team->save();

        $team->messages()->create([
            'user_id' => $user->id,
            'message' => '🚨 NUEVA ORDEN PRIORITARIA: ' . $cleanMessage,
        ]);

        return response()->json(['success' => true, 'message' => $cleanMessage]);
    }

    public function forceResolve()
    {
        $user = Auth::user();
        if (!$user || (!$user->hasRole('admin') && $user->id !== 1)) {
            return back()->with('error', '⛔ ACCESO DENEGADO: No tienes rango de Comandante Supremo.');
        }

        try {
            Artisan::call('game:resolve', ['--force' => true]);
            $output = Artisan::output();

            return back()->with('success', "TURNO EJECUTADO MANUALMENTE. Log:\n" . $output);
        } catch (\Exception $e) {
            return back()->with('error', 'Error al ejecutar: ' . $e->getMessage());
        }
    }

    public function choose(Request $request)
    {
        $user = Auth::user();
        if ($user->faction) {
            return back()->with('error', 'Ya tienes facción asignada.');
        }

        $request->validate(['faction' => 'required|in:bakuten,metal,burst,x']);

        $user->faction = $request->faction;
        $user->save();

        return redirect()->route('conquest.map')->with('success', '¡Te has unido a la facción!');
    }

    public function stats()
    {
        $stats = User::whereNotNull('faction')
            ->select('faction', DB::raw('count(*) as total'))
            ->groupBy('faction')
            ->get();

        $totalFactions = $stats->sum('total') ?: 1;

        return view('game.faction_stats', compact('stats', 'totalFactions'));
    }
}
