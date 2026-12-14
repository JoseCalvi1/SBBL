<?php

namespace App\Http\Controllers\Rpg;

use App\Http\Controllers\Controller;
use App\Models\Rpg\RpgFeaturedBlader;
use App\Models\Rpg\RpgInventory;
use App\Models\Rpg\RpgProfile;
use App\Models\Rpg\RpgProgress;
use App\Models\Rpg\RpgRecruit;
use App\Models\Rpg\RpgUserSetting;
use App\Services\Rpg\RpgBattleService;
use App\Services\Rpg\RpgCommunityPoolService;
use App\Services\Rpg\RpgConfigService;
use App\Services\Rpg\RpgNationalService;
use App\Services\Rpg\RpgRecruitService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RpgController extends Controller
{
    private RpgConfigService $configService;
    private RpgCommunityPoolService $communityPoolService;
    private RpgBattleService $battleService;
    private RpgRecruitService $recruitService;
    private RpgNationalService $nationalService;

    public function __construct(
        RpgConfigService $configService,
        RpgCommunityPoolService $communityPoolService,
        RpgBattleService $battleService,
        RpgRecruitService $recruitService,
        RpgNationalService $nationalService
    ) {
        $this->configService = $configService;
        $this->communityPoolService = $communityPoolService;
        $this->battleService = $battleService;
        $this->recruitService = $recruitService;
        $this->nationalService = $nationalService;
    }

    public function landing()
    {
        $clientConfig = $this->configService->getClientConfig();
        $mapCatalog = collect($this->configService->getMapCatalog())->keyBy('id');

        $actNames = [
            1 => 'ACTO 1: JEREZ',
            2 => 'ACTO 2: SEVILLA',
            3 => 'ACTO 3: MÁLAGA',
            4 => 'ACTO 4: CIRCUITO NACIONAL',
        ];
        $highestAct = 1;
        foreach ($clientConfig['acts'] as $actNum => $enabled) {
            if ($enabled) {
                $highestAct = (int) $actNum;
            }
        }
        $activeActLabel = $actNames[$highestAct] ?? 'ACTO 1: JEREZ';

        $isLoggedIn = Auth::check();
        $user = Auth::user();
        $isAdmin = $isLoggedIn && $user && $user->hasRole('admin');
        $rpgProfile = null;
        $userSettings = null;
        $profileSummary = null;
        $xpPerLevel = max(25, $this->configService->getInt('xp_per_level', 100));

        if ($isLoggedIn && $user) {
            $rpgProfile = RpgProfile::with('activeRecruits')->where('user_id', $user->id)->first();
            $userSettings = $this->ensureUserSettings($user);

            if ($rpgProfile) {
                $seals = min(4, max(0, (int) $rpgProfile->seals));
                $levelCap = $this->configService->getInt("level_cap_{$seals}_seals", min(50, 15 + ($seals * 10)));
                $rawLevel = max(1, (int) floor($rpgProfile->xp_total / $xpPerLevel) + 1);
                $profileSummary = [
                    'blader_name' => $rpgProfile->blader_name,
                    'level'       => min($levelCap, $rawLevel),
                    'level_cap'   => $levelCap,
                    'seals'       => (int) $rpgProfile->seals,
                    'coins'       => (int) $rpgProfile->coins,
                    'map_id'      => $rpgProfile->map_id,
                    'map_label'   => $mapCatalog[$rpgProfile->map_id]['label'] ?? $rpgProfile->map_id,
                    'avatar'      => $rpgProfile->avatar_config,
                ];
            }
        }

        $cosmeticsCatalog = \Illuminate\Support\Facades\Schema::hasTable('rpg_cosmetics')
            ? \App\Models\Rpg\RpgCosmetic::where('is_active', true)->orderBy('category')->orderBy('id')->get()
            : collect();
        $ownedCosmeticCodes = $cosmeticsCatalog->where('rarity', 'Gratis')->pluck('code')->values()->all();
        if ($user && \Illuminate\Support\Facades\Schema::hasTable('rpg_user_cosmetics')) {
            $userOwnedIds = \App\Models\Rpg\RpgUserCosmetic::where('user_id', $user->id)->pluck('rpg_cosmetic_id')->all();
            $ownedCosmeticCodes = array_values(array_unique(array_merge(
                $ownedCosmeticCodes,
                $cosmeticsCatalog->whereIn('id', $userOwnedIds)->pluck('code')->all()
            )));
        }

        $appDomain = env('APP_DOMAIN', 'sbbl.es');
        $scheme = request()->getScheme();
        $loginUrl = "{$scheme}://{$appDomain}/login";
        $adminUrl = route('admin.rpg.index');

        return view('rpg.index', compact(
            'clientConfig',
            'activeActLabel',
            'isLoggedIn',
            'isAdmin',
            'adminUrl',
            'user',
            'rpgProfile',
            'profileSummary',
            'userSettings',
            'loginUrl',
            'cosmeticsCatalog',
            'ownedCosmeticCodes'
        ));
    }

    public function play()
    {
        $clientConfig = $this->configService->getClientConfig();
        if (!$clientConfig['enabled'] && !optional(Auth::user())->hasRole('admin')) {
            return redirect()->route('rpg.index');
        }

        $user = Auth::user();
        session()->forget(['rpg_zone_roamers_v1', 'rpg_zone_roamers_v1_jerez', 'rpg_zone_roamers_v1_sevilla']);
        $profile = $this->ensureStarterTeam($this->ensureProfile($user));
        $profile->load(['recruits', 'inventories', 'progress']);
        $userSettings = $this->ensureUserSettings($user);

        // Normalizar mapa antiguo jerez_taller -> jerez_bodegon
        if ($profile->map_id === 'jerez_taller') {
            $profile->map_id = 'jerez_bodegon';
            $profile->save();
        }

        $flags = $this->formatProgressFlags($profile);
        $featuredBladers = RpgFeaturedBlader::active()->get()->map(function ($fb) {
            $fb->title_role = $this->configService->resolveStoryText((string) $fb->title_role);
            $fb->dialogue_intro = $this->configService->resolveStoryLines((array) ($fb->dialogue_intro ?? []));
            $fb->dialogue_win = $this->configService->resolveStoryText((string) $fb->dialogue_win);
            $fb->dialogue_lose = $this->configService->resolveStoryText((string) $fb->dialogue_lose);
            return $fb;
        });

        $bootState = [
            'profile'           => $profile,
            'flags'             => $flags,
            'user_settings'     => $userSettings,
            'global_settings'   => $clientConfig,
            'featured_bladers'  => $featuredBladers,
            'active_battle'     => $this->battleService->getActiveBattle($profile),
            'active_tournament' => $this->loadPersistedBracket($profile),
            'is_admin'          => (bool) ($user && $user->hasRole('admin')),
        ];

        return view('rpg.play', compact('profile', 'userSettings', 'clientConfig', 'bootState'));
    }

    public function getState()
    {
        $user = Auth::user();
        $profile = $this->ensureStarterTeam($this->ensureProfile($user))->load(['recruits', 'inventories', 'progress']);
        $userSettings = $this->ensureUserSettings($user);
        $globalSettings = $this->configService->getClientConfig();
        $featuredBladers = RpgFeaturedBlader::active()
            ->where('act_number', '<=', max(1, (int) $profile->current_act))
            ->get();

        return response()->json([
            'profile'          => $profile,
            'flags'            => $this->formatProgressFlags($profile),
            'user_settings'    => $userSettings,
            'global_settings'  => $globalSettings,
            'featured_bladers' => $featuredBladers,
        ]);
    }

    /**
     * Guardado ligero y blindado anti-trampas: SOLO permite actualizar coordenadas dentro del mapa actual
     * y flags narrativos inocuos en lista blanca (nunca monedas, sellos, chatarra, kits ni XP).
     */
    public function saveProgress(Request $request)
    {
        $validated = $request->validate([
            'pos_x' => 'sometimes|integer|min:0|max:30',
            'pos_y' => 'sometimes|integer|min:0|max:25',
            'flags' => 'sometimes|array',
        ]);

        $allowedClientFlags = [
            'prologue_seen',
            'intro_friend_seen',
            'cin_vega_seen',
            'cin_coronation_seen',
            'cin_vex_seen',
            'seen_intro_atillo',
            'seen_intro_estadio',
            'talked_hq_judge',
            'story_stance',
            'sq_blas_unlocked',
            'sq_marcos_unlocked',
            'sq_dani_unlocked',
            'sq_dani_done',
            'cin_sevilla_arrival_seen',
            'cin_sevilla_ambush_seen',
            'cin_pibe_seen',
            'talked_qanat_witness',
            'clue_qanat_bey',
            'clue_qanat_launcher',
            'clue_qanat_mark',
            'cin_cordoba_crossroads_seen',
            'cin_granada_eclipse_seen',
            'cin_dani_redemption_seen',
            'cin_malva_rescue_seen',
            'cin_levante_seal_seen',
            'cin_madrid_flight_seen',
            'cin_auditor_reveal_seen',
            'cin_madrid_collapse_seen',
            'cin_bcn_return_seen',
            'cin_bcn_justice_seen',
            'cin_ending_credits_seen',
            'cargo_term_1',
            'cargo_term_2',
            'cargo_term_3',
            'talked_levante',
            'talked_velazquez',
            'talked_montjuic',
        ];

        $user = Auth::user();
        $profile = $this->ensureProfile($user);

        DB::transaction(function () use ($profile, $validated, $allowedClientFlags) {
            $dirty = false;
            if (isset($validated['pos_x'])) {
                $profile->pos_x = (int) $validated['pos_x'];
                $dirty = true;
            }
            if (isset($validated['pos_y'])) {
                $profile->pos_y = (int) $validated['pos_y'];
                $dirty = true;
            }
            if ($dirty) {
                $profile->save();
            }

            if (!empty($validated['flags']) && is_array($validated['flags'])) {
                foreach ($validated['flags'] as $key => $value) {
                    if (in_array($key, $allowedClientFlags, true)) {
                        RpgProgress::setFlag($profile->id, $key, $value);
                    }
                }
            }
        });

        $fresh = $profile->fresh(['recruits', 'inventories', 'progress']);

        return response()->json([
            'success' => true,
            'profile' => $fresh,
            'flags'   => $this->formatProgressFlags($fresh),
        ]);
    }

    public function getFeaturedBladers(Request $request)
    {
        $query = RpgFeaturedBlader::active();

        if ($request->filled('map_id')) {
            $query->where('map_id', $request->query('map_id'));
        }

        if ($request->filled('act_number')) {
            $query->where('act_number', (int) $request->query('act_number'));
        }

        return response()->json($query->orderBy('act_number')->orderBy('id')->get());
    }

    public function generateEncounter(Request $request)
    {
        $profile = $this->ensureProfile(Auth::user());
        $mapId = (string) $request->input('map_id', $profile->map_id ?: 'jerez_plaza');
        $actNumber = (int) $request->input('act_number', $profile->current_act ?: 1);
        $stadium = (string) $request->input('stadium', $mapId === 'jerez_frontera' ? 'corrupt' : 'street');
        $allowFeatured = $request->boolean('allow_featured', true);

        $encounter = $this->communityPoolService->generateParkEncounter($profile, $mapId, $actNumber, $allowFeatured);
        $battleKind = !empty($encounter['is_featured']) ? 'boss' : 'park';
        $intel = $this->battleService->buildPreDuelIntel($profile, $encounter, $stadium, $battleKind, $mapId);
        $encounter['forced_modifier'] = $intel['modifier']['code'];
        $encounter['pre_duel_intel'] = $intel;

        session(['rpg_active_encounter' => $encounter]);

        return response()->json([
            'success'   => true,
            'encounter' => $encounter,
        ]);
    }

    public function generateTournamentBracket(Request $request)
    {
        $profile = $this->ensureProfile(Auth::user());
        $mapId = (string) $request->input('map_id', $profile->map_id ?: 'jerez_estadio');
        $actNumber = (int) $request->input('act_number', $profile->current_act ?: 1);
        $rounds = max(1, min(4, (int) $request->input('rounds', 3)));

        $bracket = $this->communityPoolService->generateTournamentBracket($profile, $mapId, $actNumber, $rounds);
        foreach ($bracket['opponents'] as $idx => $opp) {
            $intel = $this->battleService->buildPreDuelIntel($profile, $opp, 'xtreme', 'tournament', $mapId);
            $bracket['opponents'][$idx]['forced_modifier'] = $intel['modifier']['code'];
            $bracket['opponents'][$idx]['pre_duel_intel'] = $intel;
        }

        $bracket['current_round'] = 1;
        if (!empty($bracket['opponents'][0])) {
            session(['rpg_active_encounter' => $bracket['opponents'][0]]);
        }
        session(['rpg_active_bracket' => $bracket]);
        RpgProgress::setFlag($profile->id, 'active_tournament_bracket', $bracket);

        return response()->json([
            'success' => true,
            'bracket' => $bracket,
        ]);
    }

    /**
     * GET /api/rpg/battle/active
     */
    public function getActiveBattle()
    {
        $profile = $this->ensureStarterTeam($this->ensureProfile(Auth::user()));

        return response()->json([
            'success'       => true,
            'active_battle' => $this->battleService->getActiveBattle($profile),
        ]);
    }

    /**
     * POST /api/rpg/battle/start
     */
    public function startTurnBattle(Request $request)
    {
        $validated = $request->validate([
            'recruit_order'    => 'required|array|min:1|max:3',
            'recruit_order.*'  => 'integer',
            'battle_kind'      => 'sometimes|in:park,bounty,tournament,boss,pvp',
            'stadium'          => 'sometimes|in:street,xtreme,corrupt,corrupted',
            'launch_quality'   => 'required|in:miss,good,perfect',
            'launch_accuracy'  => 'sometimes|nullable|integer|min:0|max:100',
            'is_tournament'    => 'sometimes|boolean',
            'tournament_round' => 'sometimes|integer|min:1|max:4',
        ]);

        $profile = $this->ensureStarterTeam($this->ensureProfile(Auth::user()));
        $isTournament = (bool) ($validated['is_tournament'] ?? (($validated['battle_kind'] ?? '') === 'tournament'));
        $tournamentRound = (int) ($validated['tournament_round'] ?? 1);

        $enemyEncounter = null;
        if ($isTournament) {
            $bracket = session('rpg_active_bracket') ?: $this->loadPersistedBracket($profile);
            if (!$bracket) {
                return response()->json(['success' => false, 'message' => 'No tienes un torneo activo. Inscríbete primero en el Estadio Real.'], 422);
            }
            $expectedRound = max(1, (int) ($bracket['current_round'] ?? 1));
            if ($tournamentRound !== $expectedRound) {
                return response()->json(['success' => false, 'message' => "Debes disputar primero la Ronda {$expectedRound} del torneo."], 422);
            }
            $enemyEncounter = $bracket['opponents'][$expectedRound - 1] ?? null;
        }
        if (!$enemyEncounter) {
            $enemyEncounter = session('rpg_active_encounter');
        }
        if (!$enemyEncounter) {
            $enemyEncounter = $this->communityPoolService->generateParkEncounter(
                $profile,
                $profile->map_id ?: 'jerez_plaza',
                (int) ($profile->current_act ?: 1)
            );
            session(['rpg_active_encounter' => $enemyEncounter]);
        }

        $battleKind = $validated['battle_kind']
            ?? ($isTournament ? 'tournament' : (!empty($enemyEncounter['is_featured']) ? 'boss' : 'park'));
        $stadium = $validated['stadium'] ?? ($isTournament ? 'xtreme' : 'street');

        try {
            $battle = $this->battleService->startBattle(
                $profile,
                array_map('intval', $validated['recruit_order']),
                $enemyEncounter,
                $battleKind,
                $stadium,
                $validated['launch_quality'],
                $enemyEncounter['forced_modifier'] ?? null,
                $isTournament,
                $tournamentRound,
                isset($validated['launch_accuracy']) ? (int) $validated['launch_accuracy'] : null
            );

            return response()->json([
                'success' => true,
                'battle'  => $battle,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * POST /api/rpg/battle/{id}/round
     */
    public function playBattleRound(Request $request, int $id)
    {
        $validated = $request->validate([
            'move'            => 'required|in:xtreme_dash,center_guard,counter_rebound,signature_move',
            'launch_quality'  => 'sometimes|nullable|in:miss,good,perfect',
            'launch_accuracy' => 'sometimes|nullable|integer|min:0|max:100',
        ]);

        $profile = $this->ensureProfile(Auth::user());

        try {
            $battlePayload = $this->battleService->playRound(
                $profile,
                $id,
                $validated['move'],
                $validated['launch_quality'] ?? null,
                isset($validated['launch_accuracy']) ? (int) $validated['launch_accuracy'] : null
            );

            $response = [
                'success' => true,
                'battle'  => $battlePayload,
            ];

            if ($battlePayload['status'] !== 'active') {
                $fresh = $profile->fresh(['recruits', 'inventories', 'progress']);
                $response['profile'] = $fresh;
                $response['flags'] = $this->formatProgressFlags($fresh);
            }

            return response()->json($response);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * POST /api/rpg/battle/auto
     * Resuelve el combate completo del tirón desde Pre-Duelo y devuelve directamente el resultado final.
     */
    public function autoResolveBattle(Request $request)
    {
        $validated = $request->validate([
            'recruit_order'    => 'required|array|min:1|max:3',
            'recruit_order.*'  => 'integer',
            'battle_kind'      => 'sometimes|in:park,bounty,tournament,boss,pvp',
            'stadium'          => 'sometimes|in:street,xtreme,corrupt,corrupted',
            'is_tournament'    => 'sometimes|boolean',
            'tournament_round' => 'sometimes|integer|min:1|max:4',
        ]);

        $profile = $this->ensureStarterTeam($this->ensureProfile(Auth::user()));
        $isTournament = (bool) ($validated['is_tournament'] ?? (($validated['battle_kind'] ?? '') === 'tournament'));
        $tournamentRound = (int) ($validated['tournament_round'] ?? 1);

        $enemyEncounter = null;
        if ($isTournament) {
            $bracket = session('rpg_active_bracket') ?: $this->loadPersistedBracket($profile);
            if (!$bracket) {
                return response()->json(['success' => false, 'message' => 'No tienes un torneo activo. Inscríbete primero en el Estadio Real.'], 422);
            }
            $expectedRound = max(1, (int) ($bracket['current_round'] ?? 1));
            if ($tournamentRound !== $expectedRound) {
                return response()->json(['success' => false, 'message' => "Debes disputar primero la Ronda {$expectedRound} del torneo."], 422);
            }
            $enemyEncounter = $bracket['opponents'][$expectedRound - 1] ?? null;
        }
        if (!$enemyEncounter) {
            $enemyEncounter = session('rpg_active_encounter');
        }
        if (!$enemyEncounter) {
            $enemyEncounter = $this->communityPoolService->generateParkEncounter(
                $profile,
                $profile->map_id ?: 'jerez_plaza',
                (int) ($profile->current_act ?: 1)
            );
            session(['rpg_active_encounter' => $enemyEncounter]);
        }

        $battleKind = $validated['battle_kind']
            ?? ($isTournament ? 'tournament' : (!empty($enemyEncounter['is_featured']) ? 'boss' : 'park'));
        $stadium = $validated['stadium'] ?? ($isTournament ? 'xtreme' : 'street');

        try {
            $battlePayload = $this->battleService->autoResolveNewBattle(
                $profile,
                array_map('intval', $validated['recruit_order']),
                $enemyEncounter,
                $battleKind,
                $stadium,
                $enemyEncounter['forced_modifier'] ?? null,
                $isTournament,
                $tournamentRound
            );

            $fresh = $profile->fresh(['recruits', 'inventories', 'progress']);

            return response()->json([
                'success' => true,
                'battle'  => $battlePayload,
                'profile' => $fresh,
                'flags'   => $this->formatProgressFlags($fresh),
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * POST /api/rpg/battle/{id}/auto
     * Termina del tirón un combate que ya estaba iniciado en la Arena.
     */
    public function autoFinishBattle(int $id)
    {
        $profile = $this->ensureProfile(Auth::user());

        try {
            $battlePayload = $this->battleService->autoFinishActiveBattle($profile, $id);
            $fresh = $profile->fresh(['recruits', 'inventories', 'progress']);

            return response()->json([
                'success' => true,
                'battle'  => $battlePayload,
                'profile' => $fresh,
                'flags'   => $this->formatProgressFlags($fresh),
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function attemptRecruit(Request $request)
    {
        $validated = $request->validate([
            'contract_type' => 'required|in:basic,standard,pro,master',
        ]);

        $profile = $this->ensureProfile(Auth::user());
        $rival = session('rpg_last_defeated_rival') ?? session('rpg_active_encounter');

        if (!$rival) {
            return response()->json([
                'success' => false,
                'message' => 'No hay ningún rival activo o derrotado para reclutar.',
            ], 422);
        }

        $result = $this->recruitService->attemptRecruit($profile, $rival, $validated['contract_type']);

        if (!empty($result['recruited'])) {
            session()->forget('rpg_last_defeated_rival');
        }

        $freshProfile = $profile->fresh(['recruits', 'inventories', 'progress']);
        $result['profile'] = $freshProfile;

        return response()->json($result, ($result['success'] ?? false) ? 200 : 422);
    }

    public function getMapRoamers(Request $request)
    {
        $profile = $this->ensureProfile(Auth::user());
        $mapId = (string) $request->query('map_id', $profile->map_id ?: 'jerez_plaza');
        $actNumber = (int) $request->query('act_number', $profile->current_act ?: 1);

        $countByMap = [
            'jerez_plaza'        => 2,
            'jerez_parque'       => 4,
            'jerez_bodegon'      => 1,
            'jerez_juez'         => 1,
            'jerez_estadio'      => 3,
            'jerez_frontera'     => 1,
            'sevilla_alameda'    => 3,
            'sevilla_qanat'      => 4,
            'sevilla_bodegon'    => 2,
            'sevilla_sede'       => 2,
            'cordoba_puente'     => 2,
            'granada_mirador'    => 2,
            'malaga_muelle'      => 4,
            'madrid_nacional'    => 4,
            'barcelona_pabellon' => 3,
        ];
        $count = $countByMap[$mapId] ?? 3;

        $roamers = $this->communityPoolService->getMapRoamers($profile, $mapId, $actNumber, $count);
        $roamerMap = [];
        foreach ($roamers as $r) {
            $roamerMap[$r['roamer_key']] = $r;
        }
        session(['rpg_map_roamers' => $roamerMap]);

        $featured = RpgFeaturedBlader::active()
            ->where('map_id', $mapId)
            ->orderBy('id')
            ->get();

        return response()->json([
            'success'          => true,
            'map_id'           => $mapId,
            'roamers'          => $roamers,
            'featured_bladers' => $featured,
        ]);
    }

    public function challengeSpecific(Request $request)
    {
        $validated = $request->validate([
            'featured_id'   => 'nullable|integer|exists:rpg_featured_bladers,id',
            'roamer_key'    => 'nullable|string|max:80',
            'friendly_dani' => 'nullable|boolean',
        ]);

        $profile = $this->ensureProfile(Auth::user());
        $encounter = null;

        if (!empty($validated['friendly_dani'])) {
            $friendNpc = RpgFeaturedBlader::active()->where('story_role_key', 'friend_partner')->first();
            $friendName = $friendNpc ? $friendNpc->display_name : 'Dani';
            $friendRole = $friendNpc ? $friendNpc->title_role : 'Amigo y Rival · Duelo Amistoso';
            $lvl = $this->communityPoolService->resolveEncounterLevel($profile, 'jerez_plaza', 'featured', 0);
            $cap = $this->communityPoolService->getLevelCapForProfile($profile);
            $encounter = [
                'is_featured'    => true,
                'featured_id'    => $friendNpc ? $friendNpc->id : null,
                'npc_type'       => 'friend_dani',
                'story_role_key' => 'friend_partner',
                'avatar_config'  => $friendNpc ? $friendNpc->avatar_config : null,
                'real_user_id'   => null,
                'display_name'   => $friendName,
                'title_role'     => $friendRole,
                'region'         => 'Jerez de la Frontera',
                'points_x3'      => 60,
                'rarity'         => 'gold',
                'level'          => min($cap, $lvl),
                'on_fire'        => false,
                'on_fire_bonus'  => 0.0,
                'battle_cry'     => '¡3, 2, 1... Go Shoot! Demuéstrame cómo va tu equipo limpio.',
                'avatar_url'     => null,
                'avatar_seed'    => $friendNpc ? ($friendNpc->avatar_seed ?: 'friend_dani') : 'friend_dani',
                'passive_code'   => 'precision_launch',
                'base_stats'     => ['atk' => 14, 'def' => 13, 'sta' => 13, 'spd' => 15],
                'dialogue_intro' => ['¡3, 2, 1... Go Shoot! Demuéstrame cómo va tu nuevo equipo.'],
                'dialogue_win'   => '¡Buenísima! Con ese nivel vas a dar mucho que hablar en el Estadio Real.',
                'dialogue_lose'  => '¡Ja! Aún te doy guerra. ¡Forja tus piezas en El Bodegón y repetimos!',
                'reward_coins'   => 55 + ($lvl * 8),
                'deck'           => $this->communityPoolService->generateParkEncounter($profile, 'jerez_parque', 1, false)['deck'] ?? [],
            ];
            RpgProgress::setFlag($profile->id, 'sq_dani_done', 'true');
        } elseif (!empty($validated['featured_id'])) {
            $featured = RpgFeaturedBlader::active()->findOrFail((int) $validated['featured_id']);
            // Bloqueo autoritativo: no se puede retar al guardián del Portón Norte (Centinela Vex) hasta ganar el Torneo Real
            if ($featured->avatar_seed === 'aberracion_vex' || ($featured->map_id === 'jerez_frontera' && $featured->npc_type === 'tournament_ace')) {
                $wonTournament = ((int) $profile->seals >= 1)
                    || RpgProgress::where('rpg_profile_id', $profile->id)
                        ->where('flag_key', 'jerez_tournament_champion')
                        ->where('flag_value', 'true')
                        ->exists();
                if (!$wonTournament) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Debes derrotar a todos en el Torneo del Estadio Real de Jerez y obtener el Sello Real antes de retar al guardián de la muralla.',
                    ], 422);
                }
            }
            $encounter = $this->communityPoolService->buildFeaturedEncounter($featured, $profile);
        } elseif (!empty($validated['roamer_key'])) {
            $roamers = (array) session('rpg_map_roamers', []);
            $encounter = $roamers[$validated['roamer_key']] ?? null;
        }

        if (!$encounter) {
            $encounter = $this->communityPoolService->generateParkEncounter(
                $profile,
                $profile->map_id ?: 'jerez_plaza',
                (int) ($profile->current_act ?: 1),
                false
            );
        }

        $stadium = (string) $request->input('stadium', $profile->map_id === 'jerez_frontera' ? 'corrupt' : 'street');
        $battleKind = !empty($encounter['is_featured']) ? 'boss' : 'park';
        $intel = $this->battleService->buildPreDuelIntel($profile, $encounter, $stadium, $battleKind, $profile->map_id);
        $encounter['forced_modifier'] = $intel['modifier']['code'];
        $encounter['pre_duel_intel'] = $intel;

        session(['rpg_active_encounter' => $encounter]);

        return response()->json([
            'success'   => true,
            'encounter' => $encounter,
        ]);
    }

    public function transitionMap(Request $request)
    {
        $validated = $request->validate([
            'map_id' => 'required|string|max:64',
            'pos_x'  => 'required|integer|min:0|max:200',
            'pos_y'  => 'required|integer|min:0|max:200',
        ]);

        $catalog = collect($this->configService->getMapCatalog())->keyBy('id');
        $targetMap = $validated['map_id'];
        if (!$catalog->has($targetMap)) {
            return response()->json(['success' => false, 'message' => 'Mapa desconocido.'], 422);
        }

        $targetAct = (int) $catalog[$targetMap]['act'];
        $clientConfig = $this->configService->getClientConfig();
        $profile = $this->ensureProfile(Auth::user());

        if (empty($clientConfig['acts'][$targetAct])) {
            return response()->json([
                'success' => false,
                'blocked' => true,
                'message' => 'Las Murallas del Reino hacia el Acto ' . $targetAct . ' permanecen cerradas por decreto real.',
            ], 403);
        }

        if ($targetAct >= 2 && (int) $profile->seals < 1) {
            return response()->json([
                'success' => false,
                'blocked' => true,
                'message' => 'Necesitas el Sello Real de Jerez para cruzar la Frontera Norte hacia Sevilla.',
            ], 403);
        }
        if ($targetAct >= 3 && (int) $profile->seals < 2) {
            return response()->json([
                'success' => false,
                'blocked' => true,
                'message' => 'Necesitas el 2º Sello (Sello de Sevilla) tras derrotar a El Pibe Calavera para cruzar hacia Andalucía Oriental.',
            ], 403);
        }
        if ($targetAct >= 4 && (int) $profile->seals < 3) {
            return response()->json([
                'success' => false,
                'blocked' => true,
                'message' => 'Necesitas el 3er Sello (Andalucía Oriental) y el Transpondedor Aéreo para volar hacia Madrid.',
            ], 403);
        }

        DB::transaction(function () use ($profile, $targetMap, $targetAct, $validated) {
            $profile->map_id = $targetMap;
            $profile->current_act = max((int) $profile->current_act, $targetAct);
            $profile->pos_x = (int) $validated['pos_x'];
            $profile->pos_y = (int) $validated['pos_y'];
            $profile->save();

            RpgProgress::setFlag($profile->id, 'visited_' . $targetMap, 'true');
        });

        $fresh = $profile->fresh(['recruits', 'inventories', 'progress']);

        return response()->json([
            'success' => true,
            'profile' => $fresh,
            'flags'   => $this->formatProgressFlags($fresh),
        ]);
    }

    // =========================================================================
    // ENDGAME: MODO NACIONAL (LIBRE VS ESPAÑA + DRAFT POR PRESUPUESTO)
    // =========================================================================

    public function getNationalStatus()
    {
        $user = Auth::user();
        session()->forget(['rpg_zone_roamers_v1', 'rpg_zone_roamers_v1_jerez', 'rpg_zone_roamers_v1_sevilla']);
        $profile = $this->ensureStarterTeam($this->ensureProfile($user));
        $isAdmin = (bool) ($user && $user->hasRole('admin'));

        return response()->json([
            'success' => true,
            'status'  => $this->nationalService->getStatus($profile, $isAdmin),
        ]);
    }

    public function generateNationalFreeEncounter()
    {
        $user = Auth::user();
        session()->forget(['rpg_zone_roamers_v1', 'rpg_zone_roamers_v1_jerez', 'rpg_zone_roamers_v1_sevilla']);
        $profile = $this->ensureStarterTeam($this->ensureProfile($user));
        $status = $this->nationalService->getStatus($profile, (bool) ($user && $user->hasRole('admin')));

        if (!$status['unlocked'] || !$status['free_enabled']) {
            return response()->json([
                'success' => false,
                'message' => $status['reason'] ?: 'El Submodo Nacional Libre está desactivado.',
            ], 403);
        }

        $encounter = $this->nationalService->generateNationalFreeEncounter($profile);
        $intel = $this->battleService->buildPreDuelIntel($profile, $encounter, 'xtreme', 'pvp', 'madrid_nacional');
        $encounter['forced_modifier'] = $intel['modifier']['code'];
        $encounter['pre_duel_intel'] = $intel;

        session(['rpg_active_encounter' => $encounter]);

        return response()->json([
            'success'   => true,
            'encounter' => $encounter,
        ]);
    }

    public function startNationalDraftBattle(Request $request)
    {
        return $this->handleNationalDraftBattle($request, false);
    }

    public function autoNationalDraftBattle(Request $request)
    {
        return $this->handleNationalDraftBattle($request, true);
    }

    protected function handleNationalDraftBattle(Request $request, bool $autoResolve)
    {
        $validated = $request->validate([
            'draft'                 => 'required|array|size:3',
            'draft.*.blade'         => 'required|string|max:100',
            'draft.*.ratchet'       => 'required|string|max:100',
            'draft.*.bit'           => 'required|string|max:100',
            'draft.*.upgrade_level' => 'sometimes|integer|min:0|max:3',
            'launch_quality'        => 'sometimes|in:miss,good,perfect',
            'stadium'               => 'sometimes|in:street,xtreme,corrupt,corrupted',
        ]);

        $user = Auth::user();
        session()->forget(['rpg_zone_roamers_v1', 'rpg_zone_roamers_v1_jerez', 'rpg_zone_roamers_v1_sevilla']);
        $profile = $this->ensureStarterTeam($this->ensureProfile($user));
        $status = $this->nationalService->getStatus($profile, (bool) ($user && $user->hasRole('admin')));

        if (!$status['unlocked'] || !$status['draft_enabled']) {
            return response()->json([
                'success' => false,
                'message' => $status['reason'] ?: 'El Modo Draft por Puntos está desactivado.',
            ], 403);
        }

        try {
            $prepared = $this->nationalService->prepareDraftMatch($profile, $validated['draft'], (int) $status['current_budget']);
            $battlePayload = $this->battleService->startCustomDraftBattle(
                $profile,
                $prepared['player_slots'],
                $prepared['enemy_encounter'],
                $validated['launch_quality'] ?? 'good',
                $autoResolve,
                $validated['stadium'] ?? 'xtreme'
            );

            $response = [
                'success' => true,
                'battle'  => $battlePayload,
                'spent'   => $prepared['spent_points'],
                'budget'  => $prepared['budget'],
            ];

            if ($battlePayload['status'] !== 'active') {
                $fresh = $profile->fresh(['recruits', 'inventories', 'progress']);
                $response['profile'] = $fresh;
                $response['flags'] = $this->formatProgressFlags($fresh);
            }

            return response()->json($response);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function getDailyBounties()
    {
        if (!$this->configService->getBool('feature_wanted_posters', true)) {
            return response()->json(['success' => false, 'message' => 'El Tablón Se Busca está desactivado temporalmente.'], 403);
        }

        $profile = $this->ensureProfile(Auth::user());
        $data = $this->communityPoolService->getDailyBounties($profile, (int) ($profile->current_act ?: 1));

        return response()->json([
            'success'  => true,
            'date'     => $data['date'],
            'bounties' => $data['bounties'],
        ]);
    }

    public function challengeBounty(Request $request)
    {
        if (!$this->configService->getBool('feature_wanted_posters', true)) {
            return response()->json(['success' => false, 'message' => 'El Tablón Se Busca está cerrado.'], 403);
        }

        $validated = $request->validate([
            'bounty_index' => 'required|integer|min:0|max:2',
        ]);

        $profile = $this->ensureProfile(Auth::user());
        $data = $this->communityPoolService->getDailyBounties($profile, (int) ($profile->current_act ?: 1));
        $encounter = $data['bounties'][(int) $validated['bounty_index']] ?? null;

        if (!$encounter) {
            return response()->json(['success' => false, 'message' => 'Objetivo no encontrado.'], 404);
        }

        $intel = $this->battleService->buildPreDuelIntel($profile, $encounter, 'xtreme', 'bounty', $profile->map_id);
        $encounter['forced_modifier'] = $intel['modifier']['code'];
        $encounter['pre_duel_intel'] = $intel;

        session(['rpg_active_encounter' => $encounter]);

        return response()->json([
            'success'   => true,
            'encounter' => $encounter,
        ]);
    }

    public function getShopCatalog()
    {
        $scrapAmt = $this->configService->getInt('scrap_pack_amount', 10);
        $consumables = [
            ['code' => 'repair_kit',        'name' => 'Kit de Reparación',                  'desc' => 'Restaura al 100% la integridad de tu equipo.', 'cost' => $this->configService->getInt('repair_kit_cost', 40)],
            ['code' => 'contract_standard', 'name' => 'Contrato Estándar',                  'desc' => 'Recluta rivales derrotados (x' . $this->configService->getFloat('contract_mult_standard', 1.0) . ').', 'cost' => $this->configService->getInt('contract_standard_cost', 150)],
            ['code' => 'contract_pro',      'name' => 'Contrato Pro',                       'desc' => 'Mayor éxito de reclutamiento (x' . $this->configService->getFloat('contract_mult_pro', 1.5) . ').', 'cost' => $this->configService->getInt('contract_pro_cost', 350)],
            ['code' => 'contract_master',   'name' => 'Contrato Maestro',                   'desc' => 'Contrato élite de la SBBL (x' . $this->configService->getFloat('contract_mult_master', 2.25) . ').', 'cost' => $this->configService->getInt('contract_master_cost', 800)],
            ['code' => 'scrap_pack',        'name' => "Lote {$scrapAmt}x Chatarra Refinada", 'desc' => 'Material para forjar mejoras en el yunque.', 'cost' => $this->configService->getInt('scrap_pack_cost', 60)],
        ];

        $dailyParts = $this->communityPoolService->getDailyRotatingShopParts();

        return response()->json([
            'success'     => true,
            'date'        => now()->format('Y-m-d'),
            'consumables' => $consumables,
            'daily_parts' => $dailyParts,
        ]);
    }

    public function buyShopItem(Request $request)
    {
        $validated = $request->validate([
            'item_code' => 'required|string|max:120',
            'quantity'  => 'sometimes|integer|min:1|max:10',
        ]);

        $qty = (int) ($validated['quantity'] ?? 1);
        $code = $validated['item_code'];
        $scrapAmount = max(1, $this->configService->getInt('scrap_pack_amount', 10));

        $prices = [
            'repair_kit'        => $this->configService->getInt('repair_kit_cost', 40),
            'contract_standard' => $this->configService->getInt('contract_standard_cost', 150),
            'contract_pro'      => $this->configService->getInt('contract_pro_cost', 350),
            'contract_master'   => $this->configService->getInt('contract_master_cost', 800),
            'scrap_pack'        => $this->configService->getInt('scrap_pack_cost', 60),
        ];

        // Incluir las 6 piezas de la rotación diaria actual
        foreach ($this->communityPoolService->getDailyRotatingShopParts() as $dp) {
            $prices[$dp['code']] = (int) $dp['cost'];
        }

        if (!array_key_exists($code, $prices)) {
            return response()->json(['success' => false, 'message' => 'Artículo fuera del escaparate de hoy en El Bodegón del Giro.'], 422);
        }

        $totalCost = $prices[$code] * $qty;
        $profile = $this->ensureProfile(Auth::user());

        return DB::transaction(function () use ($profile, $code, $qty, $totalCost, $scrapAmount) {
            $locked = RpgProfile::where('id', $profile->id)->lockForUpdate()->firstOrFail();

            if ($locked->coins < $totalCost) {
                return response()->json([
                    'success' => false,
                    'message' => "Monedas insuficientes. Necesitas {$totalCost} monedas.",
                ], 422);
            }

            $locked->coins -= $totalCost;
            $contracts = (array) ($locked->contracts_json ?? ['standard' => 0, 'pro' => 0, 'master' => 0]);

            if ($code === 'repair_kit') {
                $locked->kits += $qty;
                $msg = "Compraste {$qty}x Kit de Reparación.";
            } elseif ($code === 'scrap_pack') {
                $locked->scrap += ($scrapAmount * $qty);
                $msg = 'Compraste ' . ($scrapAmount * $qty) . ' de Chatarra refinada.';
            } elseif (str_starts_with($code, 'contract_')) {
                $tier = substr($code, 9);
                $contracts[$tier] = (int) ($contracts[$tier] ?? 0) + $qty;
                $locked->contracts_json = $contracts;
                $msg = "Compraste {$qty}x Contrato " . strtoupper($tier) . '.';
            } else {
                [$cat, $partName] = explode('_', $code, 2);
                $inv = RpgInventory::firstOrNew([
                    'rpg_profile_id' => $locked->id,
                    'part_category'  => $cat,
                    'part_code'      => $partName,
                    'upgrade_level'  => 0,
                ]);
                $inv->quantity = ($inv->exists ? (int) $inv->quantity : 0) + $qty;
                $inv->save();
                $msg = "Adquiriste {$qty}x {$partName} para tu inventario.";
            }

            $locked->save();
            RpgProgress::setFlag($locked->id, 'shop_purchased_once', 'true');
            $fresh = $locked->fresh(['recruits', 'inventories', 'progress']);

            return response()->json([
                'success' => true,
                'message' => $msg,
                'profile' => $fresh,
                'flags'   => $this->formatProgressFlags($fresh),
            ]);
        });
    }

    public function upgradeInventoryPart(Request $request)
    {
        if (!$this->configService->getBool('feature_upgrade_workshop', true)) {
            return response()->json(['success' => false, 'message' => 'El Taller de Mejora está cerrado temporalmente.'], 403);
        }

        $validated = $request->validate([
            'inventory_id' => 'required|integer',
        ]);

        $profile = $this->ensureProfile(Auth::user());
        $baseScrap = $this->configService->getInt('upgrade_scrap_base_cost', 10);
        $baseCoins = $this->configService->getInt('upgrade_coins_base_cost', 75);

        return DB::transaction(function () use ($profile, $validated, $baseScrap, $baseCoins) {
            $locked = RpgProfile::where('id', $profile->id)->lockForUpdate()->firstOrFail();
            $maxUpgradeLvl = $this->getWorkshopMaxUpgradeForSeals((int) $locked->seals);
            $item = RpgInventory::where('rpg_profile_id', $locked->id)
                ->where('id', (int) $validated['inventory_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($item->upgrade_level >= $maxUpgradeLvl) {
                $hint = ((int) $locked->seals) < 3
                    ? ' Consigue el siguiente Sello Regional para desbloquear mejoras superiores.'
                    : '';
                return response()->json([
                    'success' => false,
                    'message' => "Tope de forja de tu Acto actual (+{$maxUpgradeLvl}) alcanzado.{$hint}",
                ], 422);
            }

            $nextLevel = $item->upgrade_level + 1;
            $scrapCost = $baseScrap * $nextLevel;
            $coinsCost = $baseCoins * $nextLevel;

            if ($locked->scrap < $scrapCost || $locked->coins < $coinsCost) {
                return response()->json([
                    'success' => false,
                    'message' => "Necesitas {$scrapCost} chatarra y {$coinsCost} monedas para mejorar a +{$nextLevel}.",
                ], 422);
            }

            $locked->scrap -= $scrapCost;
            $locked->coins -= $coinsCost;
            $locked->save();

            // Si tiene más de 1 unidad en este nivel, separamos 1 unidad al siguiente nivel
            $targetStack = RpgInventory::where('rpg_profile_id', $locked->id)
                ->where('part_category', $item->part_category)
                ->where('part_code', $item->part_code)
                ->where('upgrade_level', $nextLevel)
                ->lockForUpdate()
                ->first();

            if ($item->quantity > 1) {
                $item->quantity -= 1;
                $item->save();

                if ($targetStack) {
                    $targetStack->quantity += 1;
                    $targetStack->save();
                } else {
                    RpgInventory::create([
                        'rpg_profile_id' => $locked->id,
                        'part_category'  => $item->part_category,
                        'part_code'      => $item->part_code,
                        'quantity'       => 1,
                        'upgrade_level'  => $nextLevel,
                    ]);
                }
            } else {
                if ($targetStack) {
                    $targetStack->quantity += 1;
                    $targetStack->save();
                    $item->delete();
                } else {
                    $item->upgrade_level = $nextLevel;
                    $item->save();
                }
            }

            RpgProgress::setFlag($locked->id, 'workshop_upgraded_once', 'true');
            $fresh = $locked->fresh(['recruits', 'inventories', 'progress']);

            return response()->json([
                'success' => true,
                'message' => "¡{$item->part_code} mejorado a +{$nextLevel}!",
                'profile' => $fresh,
                'flags'   => $this->formatProgressFlags($fresh),
            ]);
        });
    }

    public function repairTeam()
    {
        $profile = $this->ensureProfile(Auth::user());

        return DB::transaction(function () use ($profile) {
            $locked = RpgProfile::where('id', $profile->id)->lockForUpdate()->firstOrFail();
            if ($locked->kits < 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'No te quedan Kits de Reparación. Compra uno en El Bodegón del Giro.',
                ], 422);
            }

            $damaged = RpgRecruit::where('rpg_profile_id', $locked->id)
                ->where('integrity', '<', 100)
                ->count();

            if ($damaged === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Todos tus Beys ya están al 100% de integridad.',
                ], 422);
            }

            $locked->kits -= 1;
            $locked->save();

            RpgRecruit::where('rpg_profile_id', $locked->id)->update(['integrity' => 100]);
            $fresh = $locked->fresh(['recruits', 'inventories', 'progress']);

            return response()->json([
                'success' => true,
                'message' => '¡Integridad restaurada al 100% en todo tu equipo (-1 Kit)!',
                'profile' => $fresh,
            ]);
        });
    }

    public function updateTeam(Request $request)
    {
        $validated = $request->validate([
            'active_ids'        => 'sometimes|array|min:1|max:3',
            'active_ids.*'      => 'integer',
            'equip_recruit_id'  => 'sometimes|integer',
            'blade_id'          => 'sometimes|string|max:100',
            'ratchet_id'        => 'sometimes|string|max:100',
            'bit_id'            => 'sometimes|string|max:100',
        ]);

        $profile = $this->ensureProfile(Auth::user());

        return DB::transaction(function () use ($profile, $validated) {
            $allRecruits = RpgRecruit::where('rpg_profile_id', $profile->id)->lockForUpdate()->get()->keyBy('id');
            $ownedParts = RpgInventory::where('rpg_profile_id', $profile->id)
                ->get()
                ->groupBy('part_category')
                ->map(fn ($rows) => $rows->pluck('part_code')->map(fn ($c) => strtolower(trim($c)))->unique()->all());

            if (isset($validated['equip_recruit_id'])) {
                $rec = $allRecruits->get((int) $validated['equip_recruit_id']);
                if (!$rec) {
                    return response()->json(['success' => false, 'message' => 'Recluta no encontrado.'], 404);
                }

                // Validar que la pieza esté en el inventario del jugador (o ya fuera la pieza nativa del recluta)
                foreach ([
                    ['field' => 'blade_id',   'cat' => 'blade'],
                    ['field' => 'ratchet_id', 'cat' => 'ratchet'],
                    ['field' => 'bit_id',     'cat' => 'bit'],
                ] as $chk) {
                    $f = $chk['field'];
                    if (!empty($validated[$f])) {
                        $wanted = trim($validated[$f]);
                        $alreadyOnRecruit = strtolower(trim((string) $rec->{$f})) === strtolower($wanted);
                        $inInv = in_array(strtolower($wanted), $ownedParts[$chk['cat']] ?? [], true);
                        if (!$alreadyOnRecruit && !$inInv) {
                            return response()->json([
                                'success' => false,
                                'message' => "No posees la pieza '{$wanted}' en tu inventario.",
                            ], 422);
                        }
                        $rec->{$f} = $wanted;
                    }
                }

                // Si el recluta es titular activo (y no se envía nuevo active_ids), comprobar colisión 3on3 con los otros titulares
                if ($rec->is_active && empty($validated['active_ids'])) {
                    foreach ($allRecruits->where('is_active', true) as $other) {
                        if ($other->id === $rec->id) continue;
                        if (
                            strtolower(trim((string) $other->blade_id)) === strtolower(trim((string) $rec->blade_id)) ||
                            strtolower(trim((string) $other->ratchet_id)) === strtolower(trim((string) $rec->ratchet_id)) ||
                            strtolower(trim((string) $other->bit_id)) === strtolower(trim((string) $rec->bit_id))
                        ) {
                            return response()->json([
                                'success' => false,
                                'message' => "Regla 3on3: {$other->custom_name} ya tiene equipada una de esas piezas en tu trío titular.",
                            ], 422);
                        }
                    }
                }

                $rec->save();
            }

            if (!empty($validated['active_ids'])) {
                $chosenIds = array_values(array_unique(array_map('intval', $validated['active_ids'])));
                $chosen = [];
                foreach ($chosenIds as $cid) {
                    if ($allRecruits->has($cid)) {
                        $chosen[] = $allRecruits->get($cid);
                    }
                }
                if (empty($chosen)) {
                    return response()->json(['success' => false, 'message' => 'Selecciona al menos un blader activo.'], 422);
                }

                // Verificar regla 3on3 sin piezas repetidas entre activos (indicando exactamente qué pieza choca)
                $bSet = [];
                $rSet = [];
                $biSet = [];
                foreach ($chosen as $c) {
                    $b = strtolower(trim((string) $c->blade_id));
                    $r = strtolower(trim((string) $c->ratchet_id));
                    $bi = strtolower(trim((string) $c->bit_id));
                    if (in_array($b, $bSet, true)) {
                        return response()->json([
                            'success' => false,
                            'message' => "Regla 3on3: El Blade \"{$c->blade_id}\" está repetido entre tus titulares. Cambia esa pieza en uno de ellos para poder mezclarlos.",
                        ], 422);
                    }
                    if (in_array($r, $rSet, true)) {
                        return response()->json([
                            'success' => false,
                            'message' => "Regla 3on3: El Ratchet \"{$c->ratchet_id}\" está repetido entre tus titulares. Cambia esa pieza en uno de ellos para poder mezclarlos.",
                        ], 422);
                    }
                    if (in_array($bi, $biSet, true)) {
                        return response()->json([
                            'success' => false,
                            'message' => "Regla 3on3: El Bit \"{$c->bit_id}\" está repetido entre tus titulares. Cambia esa pieza en uno de ellos para poder mezclarlos.",
                        ], 422);
                    }
                    $bSet[] = $b;
                    $rSet[] = $r;
                    $biSet[] = $bi;
                }

                RpgRecruit::where('rpg_profile_id', $profile->id)->update(['is_active' => false, 'slot_order' => null]);
                foreach ($chosen as $idx => $c) {
                    // Update directo en BD para evitar que Eloquent omita filas cuyo estado en memoria ya era is_active=true
                    RpgRecruit::where('id', $c->id)->update([
                        'is_active'  => true,
                        'slot_order' => $idx + 1,
                    ]);
                }
            }

            $fresh = $profile->fresh(['recruits', 'inventories', 'progress']);

            return response()->json([
                'success' => true,
                'message' => 'Equipo 3on3 actualizado y guardado en la nube.',
                'profile' => $fresh,
            ]);
        });
    }

    protected function ensureStarterTeam(RpgProfile $profile): RpgProfile
    {
        if ($profile->recruits()->count() > 0) {
            return $profile;
        }

        $starters = [
            ['name' => 'Rafa "X-Dash"', 'blade' => 'DranSword',    'ratchet' => '3-60', 'bit' => 'Flat',   'stats' => ['atk' => 15, 'def' => 10, 'sta' => 10, 'spd' => 15]],
            ['name' => 'Lucía Vortex',  'blade' => 'HellsScythe',  'ratchet' => '4-60', 'bit' => 'Ball',   'stats' => ['atk' => 11, 'def' => 12, 'sta' => 16, 'spd' => 11]],
            ['name' => 'Hugo IronWall', 'blade' => 'KnightShield', 'ratchet' => '5-80', 'bit' => 'Needle', 'stats' => ['atk' => 10, 'def' => 16, 'sta' => 13, 'spd' => 10]],
        ];

        DB::transaction(function () use ($profile, $starters) {
            foreach ($starters as $idx => $st) {
                RpgRecruit::create([
                    'rpg_profile_id' => $profile->id,
                    'custom_name'    => $st['name'],
                    'rarity'         => 'silver',
                    'seed'           => 'starter_' . ($idx + 1),
                    'passive_code'   => 'steady_launch',
                    'base_stats'     => $st['stats'],
                    'level'          => 1,
                    'xp'             => 0,
                    'affinity'       => 1,
                    'integrity'      => 100,
                    'blade_id'       => $st['blade'],
                    'ratchet_id'     => $st['ratchet'],
                    'bit_id'         => $st['bit'],
                    'is_active'      => true,
                    'slot_order'     => $idx + 1,
                ]);

                foreach ([['blade', $st['blade']], ['ratchet', $st['ratchet']], ['bit', $st['bit']]] as [$cat, $code]) {
                    RpgInventory::firstOrCreate(
                        [
                            'rpg_profile_id' => $profile->id,
                            'part_category'  => $cat,
                            'part_code'      => $code,
                            'upgrade_level'  => 0,
                        ],
                        ['quantity' => 1]
                    );
                }
            }

            if (empty($profile->contracts_json)) {
                $profile->contracts_json = ['standard' => 2, 'pro' => 0, 'master' => 0];
                $profile->save();
            }
        });

        return $profile;
    }

    protected function loadPersistedBracket(RpgProfile $profile): ?array
    {
        $row = RpgProgress::where('rpg_profile_id', $profile->id)
            ->where('flag_key', 'active_tournament_bracket')
            ->first();

        if ($row && is_array($row->decoded_value)) {
            session(['rpg_active_bracket' => $row->decoded_value]);
            return $row->decoded_value;
        }

        return null;
    }

    protected function formatProgressFlags(RpgProfile $profile): array
    {
        $flags = [];
        foreach ($profile->progress as $row) {
            $flags[$row->flag_key] = $row->decoded_value;
        }
        return $flags;
    }

    protected function ensureProfile($user): RpgProfile
    {
        return RpgProfile::firstOrCreate(
            ['user_id' => $user->id],
            [
                'blader_name' => mb_substr((string) $user->name, 0, 60),
                'avatar_config' => [
                    'skin'        => 'tone_2',
                    'hairStyle'   => 'spiky',
                    'hairColor'   => '#1f2937',
                    'outfitStyle' => 'street',
                    'outfitColor' => '#ef4444',
                    'accessory'   => 'none',
                ],
                'current_act'    => 1,
                'map_id'         => (string) $this->configService->get('starting_map_id', 'jerez_plaza'),
                'pos_x'          => 10,
                'pos_y'          => 10,
                'seals'          => 0,
                'coins'          => $this->configService->getInt('initial_coins', 300),
                'scrap'          => $this->configService->getInt('initial_scrap', 25),
                'kits'           => $this->configService->getInt('initial_kits', 2),
                'contracts_json' => [
                    'standard' => $this->configService->getInt('initial_standard_contracts', 2),
                    'pro'      => $this->configService->getInt('initial_pro_contracts', 0),
                    'master'   => 0,
                ],
                'xp_total'       => 0,
            ]
        );
    }

    public function getWorkshopMaxUpgradeForSeals(int $seals): int
    {
        if ($seals <= 0) {
            return 3;
        }
        if ($seals === 1) {
            return 6;
        }
        if ($seals === 2) {
            return 9;
        }
        return 15;
    }

    protected function ensureUserSettings($user): RpgUserSetting
    {
        return RpgUserSetting::firstOrCreate(
            ['user_id' => $user->id],
            [
                'sfx_enabled'         => true,
                'bgm_enabled'         => true,
                'text_speed'          => 'normal',
                'show_dpad'           => true,
                'default_battle_mode' => 'tactical',
                'battle_cry'          => null,
                'allow_as_npc'        => true,
            ]
        );
    }
}
