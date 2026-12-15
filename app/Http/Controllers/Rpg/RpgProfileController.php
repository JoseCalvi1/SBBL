<?php

namespace App\Http\Controllers\Rpg;

use App\Http\Controllers\Controller;
use App\Models\Rpg\RpgInventory;
use App\Models\Rpg\RpgProfile;
use App\Models\Rpg\RpgProgress;
use App\Models\Rpg\RpgRecruit;
use App\Models\Rpg\RpgUserSetting;
use App\Services\Rpg\RpgConfigService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RpgProfileController extends Controller
{
    private RpgConfigService $configService;

    public function __construct(RpgConfigService $configService)
    {
        $this->configService = $configService;
    }

    public function getSettings()
    {
        return response()->json($this->ensureUserSettings(Auth::id()));
    }

    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'sfx_enabled'         => 'sometimes|boolean',
            'bgm_enabled'         => 'sometimes|boolean',
            'text_speed'          => 'sometimes|in:slow,normal,fast',
            'show_dpad'           => 'sometimes|boolean',
            'default_battle_mode' => 'sometimes|in:tactical,auto',
            'battle_cry'          => 'sometimes|nullable|string|max:120',
            'allow_as_npc'        => 'sometimes|boolean',
        ]);

        if (array_key_exists('battle_cry', $validated) && $validated['battle_cry'] !== null) {
            $validated['battle_cry'] = trim($validated['battle_cry']) ?: null;
        }

        $settings = $this->ensureUserSettings(Auth::id());
        $settings->fill($validated);
        $settings->save();

        return response()->json([
            'success'  => true,
            'message'  => 'Configuración guardada correctamente.',
            'settings' => $settings,
        ]);
    }

    public function updateAvatar(Request $request)
    {
        $validated = $request->validate([
            'blader_name'               => 'sometimes|string|min:2|max:60',
            'avatar_config'               => 'required|array',
            'avatar_config.gender'        => 'sometimes|in:male,female',
            'avatar_config.skin'          => 'required|in:tone_1,tone_2,tone_3,tone_4,tone_5,tone_6',
            'avatar_config.eye_color'     => ['sometimes', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'avatar_config.hairStyle'     => 'required|in:spiky,bob,ponytail,cap,short,long_wave,twintails,undercut',
            'avatar_config.hairColor'     => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'avatar_config.outfitStyle'   => 'required|in:street,jacket,hoodie,pro,aberration',
            'avatar_config.outfitColor'   => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'avatar_config.accessory'     => 'required|in:none,visor,scarf,headband',
            'avatar_config.launcher_skin' => 'sometimes|string|max:40',
            'avatar_config.trail_skin'    => 'sometimes|string|max:40',
        ]);

        $profile = RpgProfile::where('user_id', Auth::id())->first();
        if (!$profile) {
            return response()->json([
                'success' => false,
                'message' => 'Aún no tienes una partida creada. Inicia una Nueva Partida primero.',
            ], 404);
        }

        if (isset($validated['blader_name'])) {
            $profile->blader_name = trim($validated['blader_name']);
        }
        $profile->avatar_config = $validated['avatar_config'];
        $profile->save();

        return response()->json([
            'success' => true,
            'message' => 'Apariencia Pixel Art actualizada.',
            'profile' => $profile,
        ]);
    }

    /**
     * Genera un pool de candidatos reales de la SBBL (solo lectura) para el Draft inicial de 3 bladers
     * sin piezas repetidas.
     */
    public function getDraftCandidates()
    {
        $seasonOnly = $this->configService->getBool('real_bladers_season_only', true);
        $seasonStart = config('sbbl.season_start', '2026-09-01');

        // Usuarios que hicieron opt-out de aparecer como NPC/rival
        $optOutIds = RpgUserSetting::where('allow_as_npc', false)->pluck('user_id')->all();

        $query = DB::table('tournament_results as tr')
            ->join('users as u', 'tr.user_id', '=', 'u.id')
            ->leftJoin('profiles as p', 'p.user_id', '=', 'u.id')
            ->leftJoin('regions as r', 'p.region_id', '=', 'r.id')
            ->leftJoin('events as e', 'tr.event_id', '=', 'e.id')
            ->whereNotNull('tr.blade')
            ->whereNotIn('tr.blade', ['', '-', 'N/A', 'DESCONOCIDO'])
            ->whereNotNull('tr.ratchet')
            ->whereNotIn('tr.ratchet', ['', '-', 'N/A', 'DESCONOCIDO'])
            ->whereNotNull('tr.bit')
            ->whereNotIn('tr.bit', ['', '-', 'N/A', 'DESCONOCIDO'])
            ->where('u.id', '!=', Auth::id());

        if (!empty($optOutIds)) {
            $query->whereNotIn('u.id', $optOutIds);
        }

        if ($seasonOnly) {
            $query->where(function ($q) use ($seasonStart) {
                $q->where('e.date', '>=', $seasonStart)->orWhereNull('tr.event_id');
            });
        }

        $rows = $query
            ->select(
                'u.id as user_id',
                'u.name',
                'r.name as region_name',
                'p.points_x3',
                'tr.blade',
                'tr.ratchet',
                'tr.bit',
                DB::raw('COUNT(*) as uses')
            )
            ->groupBy('u.id', 'u.name', 'r.name', 'p.points_x3', 'tr.blade', 'tr.ratchet', 'tr.bit')
            ->orderByDesc('uses')
            ->orderByDesc('p.points_x3')
            ->limit(120)
            ->get();

        // Mezclar los 120 candidatos reales y el respaldo para que no salgan siempre los mismos 6
        $rows = $rows->shuffle();

        // Elegimos hasta 6 bladers distintos con piezas lo más variadas posible (al menos 3 con 0 piezas repetidas)
        $candidates = [];
        $usedUsers = [];
        $usedBlades = [];
        $usedRatchets = [];
        $usedBits = [];

        foreach ($rows as $row) {
            if (isset($usedUsers[$row->user_id])) {
                continue;
            }
            $bladeKey = strtolower(trim($row->blade));
            $ratchetKey = strtolower(trim($row->ratchet));
            $bitKey = strtolower(trim($row->bit));

            // Priorizamos los primeros 6 sin solapamiento de piezas
            if (isset($usedBlades[$bladeKey]) || isset($usedRatchets[$ratchetKey]) || isset($usedBits[$bitKey])) {
                continue;
            }

            $usedUsers[$row->user_id] = true;
            $usedBlades[$bladeKey] = true;
            $usedRatchets[$ratchetKey] = true;
            $usedBits[$bitKey] = true;

            $candidates[] = $this->formatDraftCandidate(
                (int) $row->user_id,
                $row->name,
                $row->region_name ?: 'SBBL España',
                (int) ($row->points_x3 ?? 0),
                trim($row->blade),
                trim($row->ratchet),
                trim($row->bit)
            );

            if (count($candidates) >= 6) {
                break;
            }
        }

        // Respaldo garantizado si en el entorno local hay menos de 6 candidatos disjuntos en BD
        $fallbacks = [
            ['name' => 'Rafa "X-Dash"',  'region' => 'Andalucía', 'points' => 45, 'blade' => 'DranSword',     'ratchet' => '3-60', 'bit' => 'Flat'],
            ['name' => 'Lucía Vortex',   'region' => 'Madrid',    'points' => 62, 'blade' => 'HellsScythe',   'ratchet' => '4-60', 'bit' => 'Ball'],
            ['name' => 'Dani IronWall',  'region' => 'Cataluña',  'points' => 38, 'blade' => 'KnightShield',  'ratchet' => '5-80', 'bit' => 'Needle'],
            ['name' => 'Sofía Crimson',  'region' => 'Valencia',  'points' => 70, 'blade' => 'PhoenixWing',   'ratchet' => '9-60', 'bit' => 'Rush'],
            ['name' => 'Mateo Fang',     'region' => 'Galicia',   'points' => 29, 'blade' => 'SharkEdge',     'ratchet' => '3-80', 'bit' => 'LowFlat'],
            ['name' => 'Elena Arcana',   'region' => 'Andalucía', 'points' => 54, 'blade' => 'WizardArrow',   'ratchet' => '4-80', 'bit' => 'Orb'],
        ];
        shuffle($fallbacks);

        foreach ($fallbacks as $fb) {
            if (count($candidates) >= 6) {
                break;
            }
            $b = strtolower($fb['blade']);
            $r = strtolower($fb['ratchet']);
            $bi = strtolower($fb['bit']);
            if (isset($usedBlades[$b]) || isset($usedRatchets[$r]) || isset($usedBits[$bi])) {
                continue;
            }
            $usedBlades[$b] = $usedRatchets[$r] = $usedBits[$bi] = true;
            $candidates[] = $this->formatDraftCandidate(
                null,
                $fb['name'],
                $fb['region'],
                $fb['points'],
                $fb['blade'],
                $fb['ratchet'],
                $fb['bit']
            );
        }

        return response()->json([
            'candidates' => $candidates,
        ]);
    }

    /**
     * Inicia una nueva partida: guarda avatar modular y los 3 bladers del Draft sin piezas repetidas.
     */
    public function startNewGame(Request $request)
    {
        $validated = $request->validate([
            'blader_name'               => 'required|string|min:2|max:60',
            'avatar_config'               => 'required|array',
            'avatar_config.gender'        => 'sometimes|in:male,female',
            'avatar_config.skin'          => 'required|in:tone_1,tone_2,tone_3,tone_4,tone_5,tone_6',
            'avatar_config.eye_color'     => ['sometimes', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'avatar_config.hairStyle'     => 'required|in:spiky,bob,ponytail,cap,short,long_wave,twintails,undercut',
            'avatar_config.hairColor'     => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'avatar_config.outfitStyle'   => 'required|in:street,jacket,hoodie,pro,aberration',
            'avatar_config.outfitColor'   => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'avatar_config.accessory'     => 'required|in:none,visor,scarf,headband',
            'avatar_config.launcher_skin' => 'sometimes|string|max:40',
            'avatar_config.trail_skin'    => 'sometimes|string|max:40',
            'draft'                     => 'required|array|size:3',
            'draft.*.real_user_id'      => 'nullable|integer|exists:users,id',
            'draft.*.custom_name'       => 'required|string|max:80',
            'draft.*.rarity'            => 'required|string|max:24',
            'draft.*.seed'              => 'nullable|string|max:64',
            'draft.*.passive_code'      => 'nullable|string|max:64',
            'draft.*.base_stats'        => 'nullable|array',
            'draft.*.blade_id'          => 'required|string|max:100',
            'draft.*.ratchet_id'        => 'required|string|max:100',
            'draft.*.bit_id'            => 'required|string|max:100',
        ]);

        // Regla oficial: sin piezas repetidas entre los 3 reclutas del Draft inicial
        $blades = [];
        $ratchets = [];
        $bits = [];
        foreach ($validated['draft'] as $pick) {
            $b = strtolower(trim($pick['blade_id']));
            $r = strtolower(trim($pick['ratchet_id']));
            $bi = strtolower(trim($pick['bit_id']));

            if (in_array($b, $blades, true) || in_array($r, $ratchets, true) || in_array($bi, $bits, true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Regla 3on3: No puedes repetir ningún Blade, Ratchet ni Bit en tu equipo inicial.',
                ], 422);
            }
            $blades[] = $b;
            $ratchets[] = $r;
            $bits[] = $bi;
        }

        $startingMap = (string) $this->configService->get('starting_map_id', 'jerez_plaza');
        $initCoins = $this->configService->getInt('initial_coins', 300);
        $initScrap = $this->configService->getInt('initial_scrap', 25);
        $initKits = $this->configService->getInt('initial_kits', 2);
        $initStdContracts = $this->configService->getInt('initial_standard_contracts', 2);
        $initProContracts = $this->configService->getInt('initial_pro_contracts', 0);
        $userId = Auth::id();

        $profile = DB::transaction(function () use ($userId, $validated, $startingMap, $initCoins, $initScrap, $initKits, $initStdContracts, $initProContracts) {
            $profile = RpgProfile::updateOrCreate(
                ['user_id' => $userId],
                [
                    'blader_name'    => trim($validated['blader_name']),
                    'avatar_config'  => $validated['avatar_config'],
                    'current_act'    => 1,
                    'map_id'         => $startingMap,
                    'pos_x'          => 10,
                    'pos_y'          => 10,
                    'seals'          => 0,
                    'coins'          => $initCoins,
                    'scrap'          => $initScrap,
                    'kits'           => $initKits,
                    'contracts_json' => ['standard' => $initStdContracts, 'pro' => $initProContracts, 'master' => 0],
                    'xp_total'       => 0,
                ]
            );

            // Reiniciamos datos previos si el jugador inició Nueva Partida
            RpgRecruit::where('rpg_profile_id', $profile->id)->delete();
            RpgInventory::where('rpg_profile_id', $profile->id)->delete();
            RpgProgress::where('rpg_profile_id', $profile->id)->delete();

            foreach ($validated['draft'] as $idx => $pick) {
                RpgRecruit::create([
                    'rpg_profile_id' => $profile->id,
                    'real_user_id'   => $pick['real_user_id'] ?? null,
                    'custom_name'    => $pick['custom_name'],
                    'rarity'         => $pick['rarity'] ?? 'silver',
                    'seed'           => $pick['seed'] ?? ('draft_' . ($idx + 1)),
                    'passive_code'   => $pick['passive_code'] ?? 'steady_launch',
                    'base_stats'     => $pick['base_stats'] ?? ['atk' => 12, 'def' => 12, 'sta' => 12, 'spd' => 12],
                    'level'          => 1,
                    'xp'             => 0,
                    'affinity'       => 10,
                    'integrity'      => 100,
                    'blade_id'       => trim($pick['blade_id']),
                    'ratchet_id'     => trim($pick['ratchet_id']),
                    'bit_id'         => trim($pick['bit_id']),
                    'is_active'      => true,
                    'slot_order'     => $idx + 1,
                ]);

                // Registrar piezas del deck inicial en inventario
                foreach ([
                    ['blade', trim($pick['blade_id'])],
                    ['ratchet', trim($pick['ratchet_id'])],
                    ['bit', trim($pick['bit_id'])],
                ] as [$category, $code]) {
                    RpgInventory::updateOrCreate(
                        [
                            'rpg_profile_id' => $profile->id,
                            'part_category'  => $category,
                            'part_code'      => $code,
                            'upgrade_level'  => 0,
                        ],
                        ['quantity' => 1]
                    );
                }
            }

            RpgProgress::setFlag($profile->id, 'intro_completed', 'true');
            RpgProgress::setFlag($profile->id, 'act_1_started', 'true');

            return $profile;
        });

        $this->ensureUserSettings($userId);

        return response()->json([
            'success'      => true,
            'message'      => '¡Aventura creada! Prepárate para conquistar las Murallas del Reino.',
            'redirect_url' => route('rpg.play'),
            'profile'      => $profile->load('activeRecruits'),
        ]);
    }

    public function getExplorersRanking()
    {
        $mapNames = collect($this->configService->getMapCatalog())->pluck('label', 'id');
        $xpPerLevel = max(25, $this->configService->getInt('xp_per_level', 100));

        $explorers = RpgProfile::with('user:id,name')
            ->orderByDesc('seals')
            ->orderByDesc('xp_total')
            ->orderByDesc('coins')
            ->limit(50)
            ->get()
            ->values()
            ->map(function (RpgProfile $p, int $idx) use ($mapNames, $xpPerLevel) {
                $seals = min(4, max(0, (int) $p->seals));
                $cap = $this->configService->getInt("level_cap_{$seals}_seals", min(50, 15 + ($seals * 10)));
                $rawLvl = max(1, (int) floor($p->xp_total / $xpPerLevel) + 1);
                return [
                    'rank'          => $idx + 1,
                    'blader_name'   => $p->blader_name,
                    'user_name'     => optional($p->user)->name,
                    'level'         => min($cap, $rawLvl),
                    'seals'         => (int) $p->seals,
                    'xp_total'      => (int) $p->xp_total,
                    'current_act'   => (int) $p->current_act,
                    'map_id'        => $p->map_id,
                    'map_label'     => $mapNames[$p->map_id] ?? $p->map_id,
                    'avatar_config' => $p->avatar_config,
                ];
            });

        $draftBestRows = RpgProgress::where('flag_key', 'national_draft_best_streak')
            ->whereRaw('CAST(flag_value AS UNSIGNED) > 0')
            ->orderByRaw('CAST(flag_value AS UNSIGNED) DESC')
            ->limit(50)
            ->get();

        $draftCurrentMap = RpgProgress::where('flag_key', 'national_draft_streak')
            ->whereIn('rpg_profile_id', $draftBestRows->pluck('rpg_profile_id')->all())
            ->pluck('flag_value', 'rpg_profile_id');

        $nationalWinRows = RpgProgress::where('flag_key', 'national_free_wins')
            ->whereRaw('CAST(flag_value AS UNSIGNED) > 0')
            ->orderByRaw('CAST(flag_value AS UNSIGNED) DESC')
            ->limit(50)
            ->get();

        $profileIds = $draftBestRows->pluck('rpg_profile_id')
            ->merge($nationalWinRows->pluck('rpg_profile_id'))
            ->unique()
            ->values()
            ->all();

        $profilesMap = !empty($profileIds)
            ? RpgProfile::whereIn('id', $profileIds)->get()->keyBy('id')
            : collect();

        $calcLvl = function (RpgProfile $p) use ($xpPerLevel): int {
            $seals = min(4, max(0, (int) $p->seals));
            $cap = $this->configService->getInt("level_cap_{$seals}_seals", min(50, 15 + ($seals * 10)));
            return min($cap, max(1, (int) floor($p->xp_total / $xpPerLevel) + 1));
        };

        $draftRanking = $draftBestRows->values()->map(function ($row, int $idx) use ($profilesMap, $draftCurrentMap, $calcLvl) {
            $p = $profilesMap->get($row->rpg_profile_id);
            if (!$p) return null;
            return [
                'rank'           => $idx + 1,
                'blader_name'    => $p->blader_name,
                'level'          => $calcLvl($p),
                'seals'          => (int) $p->seals,
                'best_streak'    => (int) $row->flag_value,
                'current_streak' => (int) ($draftCurrentMap[$p->id] ?? 0),
                'map_label'      => 'Draft 100 pts',
            ];
        })->filter()->values();

        $nationalRanking = $nationalWinRows->values()->map(function ($row, int $idx) use ($profilesMap, $calcLvl) {
            $p = $profilesMap->get($row->rpg_profile_id);
            if (!$p) return null;
            return [
                'rank'        => $idx + 1,
                'blader_name' => $p->blader_name,
                'level'       => $calcLvl($p),
                'seals'       => (int) $p->seals,
                'free_wins'   => (int) $row->flag_value,
                'map_label'   => 'Circuito España',
            ];
        })->filter()->values();

        return response()->json([
            'explorers'        => $explorers,
            'draft_ranking'    => $draftRanking,
            'national_ranking' => $nationalRanking,
        ]);
    }

    protected function formatDraftCandidate(
        ?int $userId,
        string $name,
        string $region,
        int $points,
        string $blade,
        string $ratchet,
        string $bit
    ): array {
        $rarity = $points >= 80 ? 'epic' : ($points >= 40 ? 'gold' : 'silver');
        $hash = crc32($name . $blade . $ratchet . $bit);
        $passives = ['xtreme_surge', 'iron_guard', 'endurance_core', 'precision_launch'];

        return [
            'real_user_id' => $userId,
            'custom_name'  => $name,
            'region'       => $region,
            'points_x3'    => $points,
            'rarity'       => $rarity,
            'seed'         => 'blader_' . ($userId ?: abs($hash)),
            'passive_code' => $passives[abs($hash) % count($passives)],
            'base_stats'   => [
                'atk' => 10 + (abs($hash) % 8),
                'def' => 10 + (abs($hash >> 3) % 8),
                'sta' => 10 + (abs($hash >> 6) % 8),
                'spd' => 10 + (abs($hash >> 9) % 8),
            ],
            'blade_id'     => $blade,
            'ratchet_id'   => $ratchet,
            'bit_id'       => $bit,
        ];
    }

    protected function ensureUserSettings(int $userId): RpgUserSetting
    {
        return RpgUserSetting::firstOrCreate(
            ['user_id' => $userId],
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
