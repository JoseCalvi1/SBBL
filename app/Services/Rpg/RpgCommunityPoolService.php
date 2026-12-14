<?php

namespace App\Services\Rpg;

use App\Models\Rpg\RpgFeaturedBlader;
use App\Models\Rpg\RpgProfile;
use App\Models\Rpg\RpgUserSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class RpgCommunityPoolService
{
    private RpgConfigService $configService;
    private RpgPartService $partService;

    /** @var array<string, array<string, mixed>>|null */
    private ?array $partsCatalogCache = null;

    public function __construct(RpgConfigService $configService, RpgPartService $partService)
    {
        $this->configService = $configService;
        $this->partService = $partService;
    }

    /**
     * Tope de nivel vigente según los Sellos del jugador (Acto I / 0 Sellos = 15).
     */
    public function getLevelCapForProfile(RpgProfile $profile): int
    {
        $seals = min(4, max(0, (int) $profile->seals));
        $default = min(50, 15 + ($seals * 10));
        return max(1, $this->configService->getInt("level_cap_{$seals}_seals", $default));
    }

    /**
     * Calcula el nivel de encuentro justo según la media del trío titular del jugador,
     * la zona del mapa y el tope del Acto/Sellos (evitando rivales Nv.30 en el Acto I).
     */
    public function resolveEncounterLevel(RpgProfile $profile, ?string $mapId = null, string $context = 'park', int $offset = 0): int
    {
        $cap = $this->getLevelCapForProfile($profile);

        // Media de nivel de los reclutas activos (máx. 3 titulares)
        $activeLevels = $profile->relationLoaded('activeRecruits')
            ? $profile->activeRecruits->pluck('level')->all()
            : $profile->recruits()->where('is_active', true)->pluck('level')->all();

        if (!empty($activeLevels)) {
            $teamAvg = (int) round(array_sum($activeLevels) / count($activeLevels));
        } else {
            $xpPerLevel = max(25, $this->configService->getInt('xp_per_level', 100));
            $teamAvg = max(1, (int) floor($profile->xp_total / $xpPerLevel) + 1);
        }

        $base = max(1, min($cap, $teamAvg + $offset));

        // Acotar por zona en Actos I–IV para mantener progresión orgánica hasta NV.50
        $zoneBounds = [
            'jerez_plaza'        => [1, min($cap, 6)],
            'jerez_bodegon'      => [3, min($cap, 10)],
            'jerez_juez'         => [4, min($cap, 11)],
            'jerez_parque'       => [3, min($cap, 12)],
            'jerez_estadio'      => [7, $cap],
            'jerez_frontera'     => [9, $cap],
            'sevilla_alameda'    => [min($cap, 14), min($cap, 20)],
            'sevilla_bodegon'    => [min($cap, 15), min($cap, 22)],
            'sevilla_qanat'      => [min($cap, 16), min($cap, 23)],
            'sevilla_sede'       => [min($cap, 18), $cap],
            'cordoba_puente'     => [min($cap, 24), min($cap, 29)],
            'granada_mirador'    => [min($cap, 26), min($cap, 32)],
            'malaga_muelle'      => [min($cap, 29), min($cap, 35)],
            'madrid_nacional'    => [min($cap, 36), min($cap, 46)],
            'barcelona_pabellon' => [min($cap, 42), $cap],
        ];

        if ($context === 'park' || $context === 'roamer') {
            if ($mapId && isset($zoneBounds[$mapId])) {
                [$zMin, $zMax] = $zoneBounds[$mapId];
                return max($zMin, min($zMax, $base));
            }
            return $base;
        }

        if ($context === 'bounty') {
            return max(3, min($cap, $teamAvg + $offset));
        }

        if ($context === 'tournament') {
            $baseTourney = match (true) {
                str_starts_with((string) $mapId, 'madrid_')  => 38,
                str_starts_with((string) $mapId, 'malaga_')  => 31,
                str_starts_with((string) $mapId, 'sevilla_') => 18,
                default                                      => 7,
            };
            $minTourney = min($cap, $baseTourney + max(0, $offset));
            return max($minTourney, min($cap, $teamAvg + $offset));
        }

        if ($context === 'featured') {
            $minFeat = match ($mapId) {
                'jerez_frontera'     => min($cap, 12),
                'jerez_parque'       => min($cap, 8),
                'sevilla_sede'       => min($cap, 22),
                'sevilla_qanat'      => min($cap, 18),
                'sevilla_alameda'    => min($cap, 16),
                'cordoba_puente'     => min($cap, 26),
                'granada_mirador'    => min($cap, 29),
                'malaga_muelle'      => min($cap, 32),
                'madrid_nacional'    => min($cap, 46),
                'barcelona_pabellon' => min($cap, 48),
                default              => min($cap, 5),
            };
            return max($minFeat, min($cap, $teamAvg + $offset));
        }

        return max(1, min($cap, $base));
    }

    /**
     * Genera un encuentro rival para un parque/zona del mapa actual.
     * Prioriza bladers reales de la región del mapa y puede incluir un Featured Blader del Acto.
     */
    public function generateParkEncounter(RpgProfile $profile, string $mapId, int $actNumber, bool $allowFeatured = true): array
    {
        $cap = $this->getLevelCapForProfile($profile);
        $targetLevel = $this->resolveEncounterLevel($profile, $mapId, 'park');

        // 25% de probabilidad de encontrar un Featured Blader activo del mapa/acto (si aplica)
        if ($allowFeatured && random_int(1, 100) <= 25) {
            $featured = RpgFeaturedBlader::active()
                ->where('act_number', $actNumber)
                ->where('map_id', $mapId)
                ->whereIn('npc_type', ['park_boss', 'tournament_ace', 'dialogue_npc'])
                ->inRandomOrder()
                ->first();

            if ($featured) {
                return $this->formatFeaturedAsEncounter($featured, $targetLevel, $cap);
            }
        }

        $pool = $this->fetchRealBladerCandidates($profile->user_id, $mapId, $actNumber, 12);

        if (!empty($pool)) {
            $picked = $pool[array_rand($pool)];
            return $this->hydrateRealBladerEncounter($picked, $targetLevel, false, $cap);
        }

        return $this->buildFallbackEncounter($targetLevel, $mapId, $actNumber, $cap);
    }

    /**
     * Devuelve bladers reales de la comunidad rotando desde el Top 18 y asignados
     * de forma disjunta por zona (para no repetir los mismos en todos los mapas).
     */
    public function getMapRoamers(RpgProfile $profile, string $mapId, int $actNumber, int $count = 4): array
    {
        $cap = $this->getLevelCapForProfile($profile);
        $targetLevel = $this->resolveEncounterLevel($profile, $mapId, 'roamer');

        $cityKey = str_starts_with($mapId, 'sevilla_') ? 'sevilla' : (str_starts_with($mapId, 'jerez_') ? 'jerez' : null);
        $zoneQuotasByCity = [
            'jerez' => [
                'jerez_parque'   => 4,
                'jerez_estadio'  => 3,
                'jerez_plaza'    => 2,
                'jerez_bodegon'  => 1,
                'jerez_juez'     => 1,
                'jerez_frontera' => 1,
            ],
            'sevilla' => [
                'sevilla_qanat'   => 4,
                'sevilla_alameda' => 3,
                'sevilla_bodegon' => 2,
                'sevilla_sede'    => 2,
            ],
        ];

        $selectedRows = [];
        if ($cityKey !== null && isset($zoneQuotasByCity[$cityKey][$mapId])) {
            $zoneQuotas = $zoneQuotasByCity[$cityKey];
            $sessionKey = 'rpg_zone_roamers_v1_' . $cityKey;
            $cached = session($sessionKey);
            $isValid = is_array($cached)
                && (int) ($cached['expires_at'] ?? 0) > time()
                && !empty($cached['by_map']);

            if (!$isValid) {
                $pool = $this->fetchRealBladerCandidates($profile->user_id, $mapId, $actNumber, 18);
                shuffle($pool);
                $picked = array_slice($pool, 0, array_sum($zoneQuotas));

                $byMap = array_fill_keys(array_keys($zoneQuotas), []);
                $idx = 0;
                $totalPicked = count($picked);
                // Reparto round-robin hasta cubrir el cupo de cada zona sin repetir bladers entre mapas
                while ($idx < $totalPicked) {
                    $placed = false;
                    foreach ($zoneQuotas as $zMap => $quota) {
                        if ($idx >= $totalPicked) break;
                        if (count($byMap[$zMap]) < $quota) {
                            $byMap[$zMap][] = (array) $picked[$idx];
                            $idx++;
                            $placed = true;
                        }
                    }
                    if (!$placed) break;
                }

                $cached = [
                    'city'       => $cityKey,
                    'expires_at' => time() + 1200,
                    'by_map'     => $byMap,
                ];
                session([$sessionKey => $cached]);
            }

            foreach ((array) ($cached['by_map'][$mapId] ?? []) as $arr) {
                $selectedRows[] = (object) $arr;
            }
        } else {
            $candidates = $this->fetchRealBladerCandidates($profile->user_id, $mapId, $actNumber, max(12, $count * 2));
            shuffle($candidates);
            $selectedRows = array_slice($candidates, 0, $count);
        }

        $roamers = [];
        foreach (array_slice($selectedRows, 0, $count) as $idx => $row) {
            $enc = $this->hydrateRealBladerEncounter($row, $targetLevel, false, $cap);
            $enc['roamer_key'] = 'roamer_' . ($enc['real_user_id'] ?? $idx) . '_' . $idx;
            $roamers[] = $enc;
        }

        if (empty($roamers)) {
            $fb = $this->buildFallbackEncounter($targetLevel, $mapId, $actNumber, $cap);
            $fb['roamer_key'] = 'roamer_fallback_0';
            $roamers[] = $fb;
        }

        return $roamers;
    }

    /**
     * Construye un encuentro específico contra un Featured Blader por su ID.
     */
    public function buildFeaturedEncounter(RpgFeaturedBlader $featured, RpgProfile $profile): array
    {
        $cap = $this->getLevelCapForProfile($profile);
        $role = (string) ($featured->story_role_key ?? '');
        $isMajorBoss = in_array($role, ['frontier_spy', 'sevilla_judge', 'aberration_commander', 'high_auditor', 'bcn_vex_guard', 'bcn_dani'], true)
            || $featured->map_id === 'jerez_frontera';
        $offset = $isMajorBoss ? 3 : ($featured->npc_type === 'park_boss' ? 2 : 1);
        $targetLevel = $this->resolveEncounterLevel($profile, $featured->map_id, 'featured', $offset);

        if ($role === 'aberration_commander') $targetLevel = max($targetLevel, min($cap, 34));
        elseif ($role === 'high_auditor')     $targetLevel = max($targetLevel, min($cap, 46));
        elseif ($role === 'bcn_vex_guard')    $targetLevel = max($targetLevel, min($cap, 48));
        elseif ($role === 'bcn_dani')         $targetLevel = max($targetLevel, min($cap, 50));

        $enc = $this->formatFeaturedAsEncounter($featured, $targetLevel, $cap);

        $forcedByRole = [
            'sevilla_judge'        => 'no_repeat_move',
            'cordoba_scout'        => 'fortress_defense',
            'granada_dani'         => 'overdrive_burst',
            'aberration_commander' => 'corrupt_rail',
            'high_auditor'         => 'supreme_var',
            'bcn_vex_guard'        => 'corrupt_burst',
            'bcn_dani'             => 'none',
        ];
        if (isset($forcedByRole[$role])) {
            $enc['forced_modifier'] = $forcedByRole[$role];
        }
        return $enc;
    }

    /**
     * Genera los 3 Carteles "Se Busca" diarios deterministas por fecha contra bladers reales del Top Ranking SBBL.
     */
    public function getDailyBounties(RpgProfile $profile, int $actNumber = 1): array
    {
        $today = Carbon::now()->format('Y-m-d');
        $cap = $this->getLevelCapForProfile($profile);
        $bountyMult = max(1.0, $this->configService->getFloat('bounty_reward_mult', 1.75));

        $rows = DB::table('users as u')
            ->join('profiles as p', 'p.user_id', '=', 'u.id')
            ->leftJoin('regions as r', 'p.region_id', '=', 'r.id')
            ->leftJoin('provinces as pr', 'p.province_id', '=', 'pr.id')
            ->leftJoin('rpg_user_settings as rus', 'rus.user_id', '=', 'u.id')
            ->where('u.id', '!=', $profile->user_id)
            ->where(function ($q) {
                $q->whereNull('rus.allow_as_npc')->orWhere('rus.allow_as_npc', 1);
            })
            ->where(function ($q) {
                $q->where('p.points_x3', '>', 0)->orWhere('p.points_x2', '>', 0)->orWhereNotNull('p.imagen');
            })
            ->select('u.id as user_id', 'u.name', 'u.faction', 'p.region_id', 'p.province_id', 'p.imagen', 'p.points_x3', 'p.subtitulo', 'r.name as region_name', 'pr.name as province_name', 'rus.battle_cry')
            ->orderByDesc('p.points_x3')
            ->limit(24)
            ->get()
            ->values()
            ->all();

        // Orden determinista diario
        usort($rows, fn ($a, $b) => crc32($today . '_bounty_' . $a->user_id) <=> crc32($today . '_bounty_' . $b->user_id));

        $claimedFlags = $profile->progress()
            ->where('flag_key', 'LIKE', "bounty_{$today}_%")
            ->pluck('flag_value', 'flag_key')
            ->all();

        $bounties = [];
        foreach (array_slice($rows, 0, 3) as $idx => $row) {
            $bountyLvl = $this->resolveEncounterLevel($profile, 'jerez_plaza', 'bounty', $idx);
            $enc = $this->hydrateRealBladerEncounter($row, $bountyLvl, $idx === 2, $cap);
            $key = "bounty_{$today}_{$idx}";
            $enc['bounty_key'] = $key;
            $enc['reward_coins'] = (int) round($enc['reward_coins'] * $bountyMult);
            $enc['claimed'] = !empty($claimedFlags[$key]);
            $enc['difficulty_stars'] = $idx + 1;
            $bounties[] = $enc;
        }

        while (count($bounties) < 3) {
            $idx = count($bounties);
            $key = "bounty_{$today}_{$idx}";
            $bountyLvl = $this->resolveEncounterLevel($profile, 'jerez_plaza', 'bounty', $idx);
            $fb = $this->buildFallbackEncounter($bountyLvl, 'jerez_plaza', $actNumber, $cap);
            $fb['display_name'] = ['Cazador Siroco', 'Dama del Riel', 'Titán Gaditano'][$idx] ?? 'Forajido Xtreme';
            $fb['bounty_key'] = $key;
            $fb['reward_coins'] = (int) round($fb['reward_coins'] * $bountyMult);
            $fb['claimed'] = !empty($claimedFlags[$key]);
            $fb['difficulty_stars'] = $idx + 1;
            $bounties[] = $fb;
        }

        return [
            'date'     => $today,
            'bounties' => $bounties,
        ];
    }

    /**
     * Genera un escaparate diario rotativo de 6 piezas reales (2 Blades, 2 Ratchets, 2 Bits) de la SBBL.
     */
    public function getDailyRotatingShopParts(): array
    {
        $today = Carbon::now()->format('Y-m-d');
        $catalog = $this->getPartsCatalog();

        $pickDaily = function (array $list, string $salt, int $take) use ($today): array {
            $copy = $list;
            usort($copy, fn ($a, $b) => crc32($today . $salt . $a['name']) <=> crc32($today . $salt . $b['name']));
            return array_slice($copy, 0, $take);
        };

        $bladeCost = $this->configService->getInt('daily_blade_price', 260);
        $ratchetCost = $this->configService->getInt('daily_ratchet_price', 145);
        $bitCost = $this->configService->getInt('daily_bit_price', 155);

        $items = [];
        foreach ($pickDaily($catalog['blades'], '_bl_', 2) as $b) {
            $items[] = [
                'code'     => 'blade_' . $b['name'],
                'category' => 'blade',
                'part'     => $b['name'],
                'name'     => 'Blade del Día: ' . $b['name'],
                'desc'     => sprintf('Tipo %s · ATK %d · DEF %d · STA %d · SPD %d', strtoupper($b['type'] ?? 'balance'), $b['atk'] ?? 10, $b['def'] ?? 10, $b['sta'] ?? 10, $b['spd'] ?? 10),
                'cost'     => !empty($b['shop_price']) ? (int) $b['shop_price'] : $bladeCost,
            ];
        }
        foreach ($pickDaily($catalog['ratchets'], '_rt_', 2) as $r) {
            $items[] = [
                'code'     => 'ratchet_' . $r['name'],
                'category' => 'ratchet',
                'part'     => $r['name'],
                'name'     => 'Ratchet del Día: ' . $r['name'],
                'desc'     => sprintf('ATK %d · DEF %d · STA %d · SPD %d', $r['atk'] ?? 5, $r['def'] ?? 5, $r['sta'] ?? 5, $r['spd'] ?? 5),
                'cost'     => !empty($r['shop_price']) ? (int) $r['shop_price'] : $ratchetCost,
            ];
        }
        foreach ($pickDaily($catalog['bits'], '_bt_', 2) as $bi) {
            $items[] = [
                'code'     => 'bit_' . $bi['name'],
                'category' => 'bit',
                'part'     => $bi['name'],
                'name'     => 'Bit del Día: ' . $bi['name'],
                'desc'     => sprintf('Tipo %s · ATK %d · DEF %d · STA %d · SPD %d', strtoupper($bi['type'] ?? 'balance'), $bi['atk'] ?? 6, $bi['def'] ?? 6, $bi['sta'] ?? 6, $bi['spd'] ?? 6),
                'cost'     => !empty($bi['shop_price']) ? (int) $bi['shop_price'] : $bitCost,
            ];
        }

        return $items;
    }

    /**
     * Genera una llave de Torneo Regional/Especial mezclando bladers reales y Featured Bladers del Acto.
     */
    public function generateTournamentBracket(RpgProfile $profile, string $mapId, int $actNumber, int $rounds = 3): array
    {
        $cap = $this->getLevelCapForProfile($profile);
        $featuredPool = RpgFeaturedBlader::active()
            ->where('act_number', $actNumber)
            ->whereIn('npc_type', ['park_boss', 'tournament_ace', 'judge'])
            ->inRandomOrder()
            ->get();

        $realPool = $this->fetchRealBladerCandidates($profile->user_id, $mapId, $actNumber, 16);
        shuffle($realPool);

        $opponents = [];
        $usedUserIds = [];

        for ($r = 1; $r <= $rounds; $r++) {
            $isFinal = ($r === $rounds);
            $roundLevel = $this->resolveEncounterLevel($profile, $mapId, 'tournament', $r - 1);

            // En la final priorizamos un Featured Blader (park_boss o tournament_ace) si existe
            if ($isFinal && $featuredPool->isNotEmpty()) {
                $boss = $featuredPool->firstWhere('npc_type', 'park_boss')
                    ?? $featuredPool->firstWhere('npc_type', 'tournament_ace')
                    ?? $featuredPool->first();

                $encounter = $this->formatFeaturedAsEncounter($boss, min($cap, max(11, $roundLevel + 2)), $cap);
                $encounter['round_number'] = $r;
                $encounter['round_label'] = 'FINAL DEL TORNEO';
                $encounter['is_tournament_final'] = true;
                $opponents[] = $encounter;
                continue;
            }

            // En rondas previas mezclamos bladers reales (con 30% de chance de featured adicional)
            $pickedReal = null;
            foreach ($realPool as $cand) {
                if (!in_array($cand->user_id, $usedUserIds, true)) {
                    $pickedReal = $cand;
                    $usedUserIds[] = $cand->user_id;
                    break;
                }
            }

            if ($pickedReal) {
                $encounter = $this->hydrateRealBladerEncounter($pickedReal, $roundLevel, $isFinal, $cap);
            } else {
                $encounter = $this->buildFallbackEncounter($roundLevel, $mapId, $actNumber, $cap);
            }

            $encounter['round_number'] = $r;
            $encounter['round_label'] = $r === 1 ? 'CUARTOS DE FINAL' : ($r === 2 ? 'SEMIFINAL' : 'FINAL DEL TORNEO');
            $encounter['is_tournament_final'] = $isFinal;
            $opponents[] = $encounter;
        }

        // Poblar los 4 participantes adicionales de la llave de 8 con bladers reales de la SBBL
        $extraSeeds = [];
        foreach ($realPool as $cand) {
            if (count($extraSeeds) >= 4) break;
            if (in_array($cand->user_id, $usedUserIds, true)) continue;
            $usedUserIds[] = $cand->user_id;
            $extraSeeds[] = [
                'name'   => $cand->name,
                'region' => $cand->region_name ?: 'SBBL España',
                'points' => (int) ($cand->points_x3 ?? 0),
                'level'  => $this->resolveEncounterLevel($profile, $mapId, 'tournament', 0),
            ];
        }
        $fallbackNames = ['Blader Callejero Sur', 'Aspirante Gaditano', 'Chispa del Riel', 'Halcón de Jerez'];
        while (count($extraSeeds) < 4) {
            $extraSeeds[] = [
                'name'   => $fallbackNames[count($extraSeeds)] ?? 'Aspirante SBBL',
                'region' => 'Cádiz / SBBL',
                'points' => 25,
                'level'  => $this->resolveEncounterLevel($profile, $mapId, 'tournament', 0),
            ];
        }

        $q1Opp = $opponents[0] ?? null;
        $sfOpp = $opponents[1] ?? null;
        $fnOpp = $opponents[2] ?? ($opponents[count($opponents) - 1] ?? null);

        $bracketTree = [
            'player' => [
                'name'   => $profile->blader_name,
                'region' => 'Tu Equipo 3on3',
            ],
            'quarters' => [
                [
                    'a' => ['name' => $profile->blader_name, 'is_player' => true, 'region' => 'Tu Trío'],
                    'b' => ['name' => $q1Opp['display_name'] ?? 'Rival Cuartos', 'region' => $q1Opp['region'] ?? 'SBBL', 'level' => $q1Opp['level'] ?? 8, 'rarity' => $q1Opp['rarity'] ?? 'silver'],
                ],
                [
                    'a' => ['name' => $sfOpp['display_name'] ?? 'Rival Semifinal', 'region' => $sfOpp['region'] ?? 'SBBL', 'level' => $sfOpp['level'] ?? 9, 'rarity' => $sfOpp['rarity'] ?? 'gold'],
                    'b' => $extraSeeds[0],
                ],
                [
                    'a' => ['name' => $fnOpp['display_name'] ?? 'Finalista', 'region' => $fnOpp['region'] ?? 'SBBL', 'level' => $fnOpp['level'] ?? 12, 'rarity' => $fnOpp['rarity'] ?? 'xtreme', 'is_boss' => !empty($fnOpp['is_featured'])],
                    'b' => $extraSeeds[1],
                ],
                [
                    'a' => $extraSeeds[2],
                    'b' => $extraSeeds[3],
                ],
            ],
        ];

        return [
            'act_number'   => $actNumber,
            'map_id'       => $mapId,
            'rounds'       => $rounds,
            'opponents'    => $opponents,
            'bracket_tree' => $bracketTree,
        ];
    }

    /**
     * Consulta bladers reales en modo SOLO LECTURA desde users + profiles + regions + rpg_user_settings.
     * Respeta opt-out (allow_as_npc = true o sin fila todavía) y prioriza la región del mapa actual.
     */
    protected function fetchRealBladerCandidates(int $excludeUserId, string $mapId, int $actNumber, int $limit = 15): array
    {
        if (!$this->configService->getBool('allow_real_bladers_pool', true)) {
            return [];
        }

        $preferredRegionKeywords = $this->getRegionKeywordsForMap($mapId, $actNumber);
        $provinceKeywords = $this->getProvinceKeywordsForMap($mapId, $actNumber);

        $baseQuery = function (bool $strictProvince) use ($excludeUserId, $preferredRegionKeywords, $provinceKeywords) {
            $query = DB::table('users as u')
                ->join('profiles as p', 'p.user_id', '=', 'u.id')
                ->leftJoin('regions as r', 'p.region_id', '=', 'r.id')
                ->leftJoin('provinces as pr', 'p.province_id', '=', 'pr.id')
                ->leftJoin('rpg_user_settings as rus', 'rus.user_id', '=', 'u.id')
                ->where('u.id', '!=', $excludeUserId)
                ->where(function ($q) {
                    // Opt-in por defecto; solo se excluye si explícitamente puso allow_as_npc = 0
                    $q->whereNull('rus.allow_as_npc')
                      ->orWhere('rus.allow_as_npc', 1);
                })
                ->where(function ($q) {
                    $q->where('p.points_x3', '>', 0)
                      ->orWhere('p.points_x2', '>', 0)
                      ->orWhereNotNull('p.imagen');
                })
                ->select(
                    'u.id as user_id',
                    'u.name',
                    'u.faction',
                    'p.region_id',
                    'p.province_id',
                    'p.imagen',
                    'p.points_x3',
                    'p.subtitulo',
                    'r.name as region_name',
                    'pr.name as province_name',
                    'rus.battle_cry'
                );

            if ($strictProvince && !empty($provinceKeywords)) {
                $query->where(function ($q) use ($provinceKeywords) {
                    foreach ($provinceKeywords as $kw) {
                        $q->orWhere('pr.name', 'LIKE', '%' . $kw . '%');
                    }
                });
            } elseif (!empty($preferredRegionKeywords)) {
                $bindings = [];
                $cases = [];
                foreach ($preferredRegionKeywords as $kw) {
                    $cases[] = 'r.name LIKE ?';
                    $bindings[] = '%' . $kw . '%';
                }
                $caseSql = 'CASE WHEN (' . implode(' OR ', $cases) . ') THEN 0 ELSE 1 END';
                $query->orderByRaw($caseSql, $bindings);
            }

            return $query;
        };

        if (!empty($provinceKeywords)) {
            $strictResults = $baseQuery(true)
                ->orderByDesc('p.points_x3')
                ->limit($limit)
                ->get()
                ->all();
            if (!empty($strictResults)) {
                return $strictResults;
            }
        }

        return $baseQuery(false)
            ->orderByDesc('p.points_x3')
            ->limit($limit)
            ->get()
            ->all();
    }

    /**
     * Construye el objeto de rival completo a partir de un blader real de SBBL:
     * combos reales más usados, estado on_fire (+15% si hizo podio en últimos 7 días), rareza y grito de guerra.
     */
    protected function hydrateRealBladerEncounter(object $row, int $targetLevel, bool $isBoss, int $levelCap = 50): array
    {
        $userId = (int) $row->user_id;
        $points = (int) ($row->points_x3 ?? 0);
        $onFire = $this->isUserOnFire($userId);
        $rarity = $this->computeRarityFromPoints($points, $isBoss);
        $cappedLevel = max(1, min($levelCap, $targetLevel));
        $deck = $this->decorateEnemyDeckLevels($this->resolveRealUserDeck($userId, 3), $cappedLevel, $rarity, $isBoss, $levelCap);
        $baseStats = $this->generateBaseStats($userId, $points, $rarity, $onFire);

        $areaLabel = ($row->province_name ?? null) ?: (($row->region_name ?? null) ?: 'SBBL');
        $battleCry = trim((string) ($row->battle_cry ?? ''));
        if ($battleCry === '') {
            $battleCry = "¡Representando a {$areaLabel}! ¡3, 2, 1... Go Shoot!";
        }

        $avatarUrl = $this->resolveProfileAvatarUrl($row->imagen ?? null);

        return [
            'is_featured'   => false,
            'featured_id'   => null,
            'real_user_id'  => $userId,
            'display_name'  => $row->name,
            'title_role'    => $row->subtitulo ?: ('Blader de ' . $areaLabel),
            'region'        => $areaLabel,
            'points_x3'     => $points,
            'rarity'        => $rarity,
            'level'         => $cappedLevel,
            'on_fire'       => $onFire,
            'on_fire_bonus' => $onFire ? $this->configService->getFloat('on_fire_bonus', 0.15) : 0.0,
            'battle_cry'    => $battleCry,
            'avatar_url'    => $avatarUrl,
            'avatar_seed'   => 'user_' . $userId,
            'passive_code'  => $this->pickPassiveCode($userId),
            'base_stats'    => $baseStats,
            'dialogue_intro'=> [$battleCry],
            'dialogue_win'  => '¡Buen combate! Nos vemos en el próximo torneo oficial.',
            'dialogue_lose' => '¡Victoria! Sigue entrenando tu lanzamiento.',
            'reward_coins'  => 60 + ($targetLevel * 12) + ($onFire ? 35 : 0),
            'deck'          => $deck,
        ];
    }

    /**
     * Formatea un RpgFeaturedBlader de la BD como encuentro de combate con sus diálogos personalizados.
     */
    protected function formatFeaturedAsEncounter(RpgFeaturedBlader $featured, int $targetLevel, int $levelCap = 50): array
    {
        $realUserId = $featured->user_id ? (int) $featured->user_id : null;
        $onFire = $realUserId ? $this->isUserOnFire($realUserId) : ($featured->npc_type === 'park_boss');
        $rarity = $featured->npc_type === 'park_boss' ? 'legendary' : ($featured->npc_type === 'tournament_ace' ? 'epic' : 'gold');

        $deck = [];
        foreach ((array) ($featured->custom_deck ?? []) as $slot) {
            if (!empty($slot['blade'])) {
                $deck[] = $this->enrichDeckSlot(
                    trim((string) $slot['blade']),
                    trim((string) ($slot['ratchet'] ?? '3-60')),
                    trim((string) ($slot['bit'] ?? 'Flat'))
                );
            }
        }

        if (count($deck) < 3) {
            $extra = $realUserId
                ? $this->resolveRealUserDeck($realUserId, 3)
                : $this->generateCoherentRandomDeck(3, $deck);

            foreach ($extra as $slot) {
                if (count($deck) >= 3) {
                    break;
                }
                if (!$this->deckHasConflict($deck, $slot)) {
                    $deck[] = $slot;
                }
            }
        }

        $lvl = max(1, min($levelCap, $targetLevel + ($featured->npc_type === 'park_boss' ? 1 : 0)));
        $deck = $this->decorateEnemyDeckLevels($deck, $lvl, $rarity, $featured->npc_type === 'park_boss', $levelCap);

        $intro = $this->configService->resolveStoryLines(
            array_values(array_filter((array) ($featured->dialogue_intro ?? [])))
        );
        $battleCry = $intro[0] ?? '¡Prepárate para un duelo oficial!';

        return [
            'is_featured'    => true,
            'featured_id'    => $featured->id,
            'npc_type'       => $featured->npc_type,
            'story_role_key' => $featured->story_role_key,
            'avatar_config'  => $featured->avatar_config,
            'real_user_id'  => $realUserId,
            'display_name'  => $featured->display_name,
            'title_role'    => $this->configService->resolveStoryText((string) $featured->title_role),
            'region'        => 'Acto ' . $featured->act_number,
            'points_x3'     => 100,
            'rarity'        => $rarity,
            'level'         => $lvl,
            'on_fire'       => $onFire,
            'on_fire_bonus' => $onFire ? $this->configService->getFloat('on_fire_bonus', 0.15) : 0.0,
            'battle_cry'    => $battleCry,
            'avatar_url'    => null,
            'avatar_seed'   => $featured->avatar_seed ?: ('featured_' . $featured->id),
            'passive_code'  => $featured->npc_type === 'park_boss' ? 'boss_aura' : 'precision_launch',
            'base_stats'    => $this->generateBaseStats($featured->id + 5000, 90, $rarity, $onFire),
            'dialogue_intro'=> $intro,
            'dialogue_win'  => $this->configService->resolveStoryText($featured->dialogue_win ?: '¡Has ganado con honor!'),
            'dialogue_lose' => $this->configService->resolveStoryText($featured->dialogue_lose ?: 'Vuelve cuando estés más preparado.'),
            'reward_coins'  => (int) ($featured->reward_coins ?: 120),
            'deck'          => $deck,
        ];
    }

    /**
     * Comprueba si el blader real ha hecho podio (1º, 2º o 3º) en algún Event de los últimos 7 días.
     */
    public function isUserOnFire(int $userId): bool
    {
        $sevenDaysAgo = Carbon::now()->subDays(7)->toDateString();

        return DB::table('assist_user_event as aue')
            ->join('events as e', 'aue.event_id', '=', 'e.id')
            ->where('aue.user_id', $userId)
            ->where('e.date', '>=', $sevenDaysAgo)
            ->whereIn(DB::raw('LOWER(TRIM(aue.puesto))'), ['primero', 'segundo', 'tercero', '1', '2', '3', '1º', '2º', '3º'])
            ->exists();
    }

    /**
     * Lee los combos reales más usados por el blader en tournament_results (sin piezas repetidas).
     * Si no tiene suficientes, completa con combos coherentes del catálogo oficial blades/ratchets/bits.
     */
    public function resolveRealUserDeck(int $userId, int $size = 3): array
    {
        $seasonOnly = $this->configService->getBool('real_bladers_season_only', true);
        $seasonStart = config('sbbl.season_start', '2026-09-01');

        $query = DB::table('tournament_results as tr')
            ->leftJoin('events as e', 'tr.event_id', '=', 'e.id')
            ->where('tr.user_id', $userId)
            ->whereNotNull('tr.blade')
            ->whereNotIn('tr.blade', ['', '-', 'N/A', 'DESCONOCIDO'])
            ->whereNotNull('tr.ratchet')
            ->whereNotIn('tr.ratchet', ['', '-', 'N/A', 'DESCONOCIDO'])
            ->whereNotNull('tr.bit')
            ->whereNotIn('tr.bit', ['', '-', 'N/A', 'DESCONOCIDO']);

        if ($seasonOnly) {
            $query->where(function ($q) use ($seasonStart) {
                $q->where('e.date', '>=', $seasonStart)->orWhereNull('tr.event_id');
            });
        }

        $rows = $query
            ->select('tr.blade', 'tr.ratchet', 'tr.bit', DB::raw('COUNT(*) as uses'))
            ->groupBy('tr.blade', 'tr.ratchet', 'tr.bit')
            ->orderByDesc('uses')
            ->limit(15)
            ->get();

        // Filtrar combos históricos contra las piezas actualmente habilitadas en rpg_parts_config
        $catalog = $this->getPartsCatalog();
        $enabledBlades = array_flip(array_map(fn ($x) => strtolower(trim((string) $x['name'])), $catalog['blades']));
        $enabledRatchets = array_flip(array_map(fn ($x) => strtolower(trim((string) $x['name'])), $catalog['ratchets']));
        $enabledBits = array_flip(array_map(fn ($x) => strtolower(trim((string) $x['name'])), $catalog['bits']));

        $deck = [];
        foreach ($rows as $r) {
            $bName = trim((string) $r->blade);
            $rName = trim((string) $r->ratchet);
            $biName = trim((string) $r->bit);
            if (!isset($enabledBlades[strtolower($bName)]) || !isset($enabledRatchets[strtolower($rName)]) || !isset($enabledBits[strtolower($biName)])) {
                continue;
            }
            $slot = $this->enrichDeckSlot($bName, $rName, $biName);
            if (!$this->deckHasConflict($deck, $slot)) {
                $deck[] = $slot;
            }
            if (count($deck) >= $size) {
                break;
            }
        }

        if (count($deck) < $size) {
            $deck = $this->generateCoherentRandomDeck($size, $deck);
        }

        return $deck;
    }

    /**
     * Completa un deck con piezas coherentes desde blades, ratchets y bits (sin leer longtext).
     */
    protected function generateCoherentRandomDeck(int $size, array $existingDeck = []): array
    {
        $catalog = $this->getPartsCatalog();
        $blades = $catalog['blades'];
        $ratchets = $catalog['ratchets'];
        $bits = $catalog['bits'];

        $deck = $existingDeck;
        $attempts = 0;

        while (count($deck) < $size && $attempts < 50) {
            $attempts++;
            $bladeRow = $blades[array_rand($blades)];
            $ratchetRow = $ratchets[array_rand($ratchets)];
            $bitRow = $bits[array_rand($bits)];

            $slot = $this->enrichDeckSlot(
                $bladeRow['name'],
                $ratchetRow['name'],
                $bitRow['name'],
                $bladeRow['type'] ?? null
            );

            if (!$this->deckHasConflict($deck, $slot)) {
                $deck[] = $slot;
            }
        }

        return $deck;
    }

    protected function getPartsCatalog(): array
    {
        if ($this->partsCatalogCache !== null) {
            return $this->partsCatalogCache;
        }

        // Lee SOLO las piezas activadas en rpg_parts_config (gestionadas desde /admin/rpg)
        $enabled = $this->partService->getEnabledCatalog();
        $blades = $enabled['blades'] ?? [];
        $ratchets = $enabled['ratchets'] ?? [];
        $bits = $enabled['bits'] ?? [];

        if (empty($blades)) {
            $blades = [
                ['name' => 'DranSword', 'type' => 'attack', 'atk' => 15, 'def' => 8, 'sta' => 7, 'spd' => 14],
                ['name' => 'HellsScythe', 'type' => 'balance', 'atk' => 11, 'def' => 11, 'sta' => 12, 'spd' => 11],
                ['name' => 'WizardArrow', 'type' => 'stamina', 'atk' => 7, 'def' => 11, 'sta' => 16, 'spd' => 8],
                ['name' => 'KnightShield', 'type' => 'defense', 'atk' => 8, 'def' => 16, 'sta' => 11, 'spd' => 7],
            ];
        }
        if (empty($ratchets)) {
            $ratchets = [['name' => '3-60'], ['name' => '4-60'], ['name' => '5-60'], ['name' => '9-60']];
        }
        if (empty($bits)) {
            $bits = [
                ['name' => 'Flat', 'type' => 'attack', 'atk' => 10, 'def' => 5, 'sta' => 5, 'spd' => 12],
                ['name' => 'Ball', 'type' => 'stamina', 'atk' => 4, 'def' => 7, 'sta' => 12, 'spd' => 6],
                ['name' => 'Needle', 'type' => 'defense', 'atk' => 5, 'def' => 11, 'sta' => 7, 'spd' => 6],
                ['name' => 'Taper', 'type' => 'balance', 'atk' => 8, 'def' => 7, 'sta' => 7, 'spd' => 9],
            ];
        }

        return $this->partsCatalogCache = [
            'blades'   => $blades,
            'ratchets' => $ratchets,
            'bits'     => $bits,
        ];
    }

    protected function enrichDeckSlot(string $blade, string $ratchet, string $bit, ?string $knownType = null): array
    {
        $comboStats = $this->partService->getComboStats($blade, $ratchet, $bit);
        $type = $knownType ?: ($comboStats['type'] ?: $this->inferComboType($blade, $bit));

        return [
            'blade'       => $blade,
            'ratchet'     => $ratchet,
            'bit'         => $bit,
            'type'        => $type,
            'label'       => trim("{$blade} {$ratchet} {$bit}"),
            'part_stats'  => [
                'atk' => $comboStats['atk'],
                'def' => $comboStats['def'],
                'sta' => $comboStats['sta'],
                'spd' => $comboStats['spd'],
            ],
            'bey_level'   => 1,
            'part_levels' => ['blade' => 0, 'ratchet' => 0, 'bit' => 0],
        ];
    }

    /**
     * Asigna nivel del Bey y niveles de forja (+0..+5) coherentes a cada pieza del equipo rival.
     */
    protected function decorateEnemyDeckLevels(array $deck, int $rivalLevel, string $rarity, bool $isBoss, int $levelCap = 50): array
    {
        $maxCap = max(1, min(10, $this->configService->getInt('workshop_max_upgrade_level', 5)));
        $baseForge = match ($rarity) {
            'xtreme'    => 3,
            'legendary' => 2,
            'epic'      => 1,
            'gold'      => ($rivalLevel >= 4 ? 1 : 0),
            default     => ($rivalLevel >= 6 ? 1 : 0),
        };
        if ($isBoss) {
            $baseForge = max(1, $baseForge);
        }

        foreach ($deck as $idx => &$slot) {
            $slot['bey_level'] = max(1, min($levelCap, $rivalLevel + ($idx === 0 && $isBoss ? 1 : 0)));
            $h = abs(crc32(($slot['blade'] ?? '') . ($slot['bit'] ?? '') . $rivalLevel . $idx));
            $slot['part_levels'] = [
                'blade'   => min($maxCap, $baseForge + ($h % 2)),
                'ratchet' => min($maxCap, max(0, $baseForge + (($h >> 2) % 2) - 1)),
                'bit'     => min($maxCap, $baseForge + (($h >> 4) % 2)),
            ];
        }
        unset($slot);

        return $deck;
    }

    protected function inferComboType(string $blade, string $bit): string
    {
        $haystack = strtolower($blade . ' ' . $bit);
        if (preg_match('/(flat|rush|point|dran|shark|phoenix|buster|cyclone|accel)/', $haystack)) {
            return 'attack';
        }
        if (preg_match('/(ball|orb|glide|wizard|rod|arrow|silver|free)/', $haystack)) {
            return 'stamina';
        }
        if (preg_match('/(needle|spike|hexa|knight|helm|golem|shield|crest)/', $haystack)) {
            return 'defense';
        }

        return 'balance';
    }

    protected function normalizeType(?string $raw): string
    {
        $s = strtolower(trim((string) $raw));
        if (str_contains($s, 'ataq') || str_contains($s, 'attack')) return 'attack';
        if (str_contains($s, 'def')) return 'defense';
        if (str_contains($s, 'resis') || str_contains($s, 'stam')) return 'stamina';

        return 'balance';
    }

    protected function deckHasConflict(array $deck, array $candidate): bool
    {
        $b = strtolower($candidate['blade']);
        $r = strtolower($candidate['ratchet']);
        $bi = strtolower($candidate['bit']);

        foreach ($deck as $slot) {
            if (strtolower($slot['blade']) === $b || strtolower($slot['ratchet']) === $r || strtolower($slot['bit']) === $bi) {
                return true;
            }
        }

        return false;
    }

    protected function getProvinceKeywordsForMap(string $mapId, int $actNumber): array
    {
        if (str_starts_with($mapId, 'sevilla_')) {
            return ['Sevilla'];
        }
        if (str_starts_with($mapId, 'cordoba_')) {
            return ['Córdoba', 'Cordoba'];
        }
        if (str_starts_with($mapId, 'granada_')) {
            return ['Granada'];
        }
        if (str_starts_with($mapId, 'malaga_')) {
            return ['Málaga', 'Malaga'];
        }
        if (str_starts_with($mapId, 'madrid_')) {
            return ['Madrid'];
        }
        if (str_starts_with($mapId, 'barcelona_')) {
            return ['Barcelona'];
        }
        if (str_starts_with($mapId, 'jerez_')) {
            return ['Cádiz', 'Cadiz'];
        }
        if ($actNumber === 2) return ['Sevilla'];
        if ($actNumber === 3) return ['Málaga', 'Malaga'];
        if ($actNumber === 4) return ['Madrid', 'Barcelona'];
        if ($actNumber === 1) return ['Cádiz', 'Cadiz'];

        return [];
    }

    protected function getRegionKeywordsForMap(string $mapId, int $actNumber): array
    {
        if (str_starts_with($mapId, 'jerez_') || str_starts_with($mapId, 'sevilla_') || str_starts_with($mapId, 'malaga_') || $actNumber <= 3) {
            return ['Andaluc', 'Cádiz', 'Cadiz'];
        }

        return [];
    }

    protected function computeRarityFromPoints(int $points, bool $isBoss): string
    {
        if ($isBoss || $points >= 250) return 'xtreme';
        if ($points >= 150) return 'legendary';
        if ($points >= 80) return 'epic';
        if ($points >= 30) return 'gold';

        return 'silver';
    }

    protected function generateBaseStats(int $seed, int $points, string $rarity, bool $onFire): array
    {
        $tierBonus = [
            'silver'    => 0,
            'gold'      => 2,
            'epic'      => 4,
            'legendary' => 6,
            'xtreme'    => 8,
        ][$rarity] ?? 0;

        $h = abs(crc32('stats_' . $seed . '_' . $points));
        $stats = [
            'atk' => 11 + $tierBonus + ($h % 6),
            'def' => 11 + $tierBonus + (($h >> 3) % 6),
            'sta' => 11 + $tierBonus + (($h >> 6) % 6),
            'spd' => 11 + $tierBonus + (($h >> 9) % 6),
        ];

        if ($onFire) {
            $mult = 1.0 + $this->configService->getFloat('on_fire_bonus', 0.15);
            foreach ($stats as $k => $v) {
                $stats[$k] = (int) round($v * $mult);
            }
        }

        return $stats;
    }

    protected function pickPassiveCode(int $seed): string
    {
        $codes = ['xtreme_surge', 'iron_guard', 'endurance_core', 'precision_launch', 'clutch_finish'];
        return $codes[abs($seed) % count($codes)];
    }

    protected function resolveProfileAvatarUrl(?string $imagen): string
    {
        if ($imagen) {
            if (strpos($imagen, 'upload-profiles/') === 0) {
                return asset('storage/' . $imagen);
            }
            return asset('storage/upload-profiles/' . $imagen);
        }

        return asset('storage/upload-profiles/Base/DranDagger.webp');
    }

    protected function buildFallbackEncounter(int $level, string $mapId, int $actNumber, int $levelCap = 50): array
    {
        $cappedLvl = max(1, min($levelCap, $level));
        return [
            'is_featured'   => false,
            'featured_id'   => null,
            'real_user_id'  => null,
            'display_name'  => 'Blader Callejero',
            'title_role'    => 'Retador de ' . $mapId,
            'region'        => 'Acto ' . $actNumber,
            'points_x3'     => 15,
            'rarity'        => 'silver',
            'level'         => $cappedLvl,
            'on_fire'       => false,
            'on_fire_bonus' => 0.0,
            'battle_cry'    => '¡Nadie pasa por esta plaza sin un buen combate!',
            'avatar_url'    => asset('storage/upload-profiles/Base/DranDagger.webp'),
            'avatar_seed'   => 'street_' . $mapId,
            'passive_code'  => 'steady_launch',
            'base_stats'    => ['atk' => 12, 'def' => 12, 'sta' => 12, 'spd' => 12],
            'dialogue_intro'=> ['¡Nadie pasa por esta plaza sin un buen combate!'],
            'dialogue_win'  => '¡Vaya lanzamiento! Me has superado.',
            'dialogue_lose' => '¡Sigue practicando en el parque!',
            'reward_coins'  => 65 + ($cappedLvl * 10),
            'deck'          => $this->decorateEnemyDeckLevels($this->generateCoherentRandomDeck(3), $cappedLvl, 'silver', false, $levelCap),
        ];
    }
}
