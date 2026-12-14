<?php

namespace App\Services\Rpg;

use App\Models\Rpg\RpgActiveBattle;
use App\Models\Rpg\RpgInventory;
use App\Models\Rpg\RpgProfile;
use App\Models\Rpg\RpgProgress;
use App\Models\Rpg\RpgRecruit;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RpgBattleService
{
    public const VALID_MOVES = ['xtreme_dash', 'center_guard', 'counter_rebound', 'signature_move'];
    public const VALID_LAUNCH = ['miss', 'good', 'perfect'];

    /**
     * Catálogo de Combos Secretos descubribles (sets icónicos de Beyblade X).
     */
    public const SECRET_COMBOS = [
        [
            'code'     => 'dran_stock',
            'name'     => 'Colmillo del Dragón',
            'desc'     => '+14% Ataque · +10% Crítico · +8 Hype inicial',
            'blades'   => ['dransword', 'sworddran'],
            'ratchets' => ['3-60'],
            'bits'     => ['flat', 'f'],
            'bonuses'  => ['power_pct' => 0.14, 'crit_pct' => 10, 'hype' => 8],
        ],
        [
            'code'     => 'wizard_rod_meta',
            'name'     => 'Núcleo Infinito',
            'desc'     => '+18% Stamina HP · +12% Defensa contra críticos',
            'blades'   => ['wizardrod', 'wandwizard'],
            'ratchets' => ['9-60', '5-70'],
            'bits'     => ['ball', 'b'],
            'bonuses'  => ['stamina_pct' => 0.18, 'def_pct' => 12],
        ],
        [
            'code'     => 'phoenix_rush',
            'name'     => 'Alas de Fénix',
            'desc'     => '+16% Poder en Xtreme Dash · +12% Crítico',
            'blades'   => ['phoenixwing', 'soarphoenix'],
            'ratchets' => ['3-60', '5-60', '9-60'],
            'bits'     => ['rush', 'r', 'gearflat', 'gf'],
            'bonuses'  => ['xtreme_pct' => 0.16, 'crit_pct' => 12],
        ],
        [
            'code'     => 'hells_scythe_stock',
            'name'     => 'Guadaña Equilibrada',
            'desc'     => '+10% Poder total · +10% Defensa · +6% Stamina HP',
            'blades'   => ['hellsscythe', 'scytheincendio'],
            'ratchets' => ['4-60', '3-60'],
            'bits'     => ['taper', 't', 'ball', 'b'],
            'bonuses'  => ['power_pct' => 0.10, 'def_pct' => 10, 'stamina_pct' => 0.06],
        ],
        [
            'code'     => 'knight_shield_wall',
            'name'     => 'Muralla de Hierro',
            'desc'     => '+20% Defensa contra críticos · +12% Stamina HP',
            'blades'   => ['knightshield', 'helmknight', 'knightlance'],
            'ratchets' => ['3-80', '4-80', '5-80'],
            'bits'     => ['needle', 'n', 'highneedle', 'hn', 'hexa', 'h'],
            'bonuses'  => ['def_pct' => 20, 'stamina_pct' => 0.12],
        ],
        [
            'code'     => 'shark_edge_snipe',
            'name'     => 'Mordida Abisal',
            'desc'     => '+14% Poder · +16% Crítico al atacar',
            'blades'   => ['sharkedge', 'keelshark'],
            'ratchets' => ['3-60', '4-60'],
            'bits'     => ['lowflat', 'lf', 'flat', 'f'],
            'bonuses'  => ['power_pct' => 0.14, 'crit_pct' => 16],
        ],
        [
            'code'     => 'cobalt_drake_legacy',
            'name'     => 'Furia Cobalto',
            'desc'     => '+15% Poder total · +12 Hype inicial',
            'blades'   => ['cobaltdrake', 'cobaltdragoon'],
            'ratchets' => ['4-60', '5-60', '2-60'],
            'bits'     => ['flat', 'f', 'cyclone', 'c', 'elevate', 'e'],
            'bonuses'  => ['power_pct' => 0.15, 'hype' => 12],
        ],
        [
            'code'     => 'aero_pegasus_pro',
            'name'     => 'Impacto Celeste',
            'desc'     => '+16% Poder total · +14% Crítico',
            'blades'   => ['aeropegasus'],
            'ratchets' => ['3-70', '9-60', '3-60'],
            'bits'     => ['rush', 'r', 'lowflat', 'lf', 'accel', 'a'],
            'bonuses'  => ['power_pct' => 0.16, 'crit_pct' => 14],
        ],
        [
            'code'     => 'silver_wolf_orbit',
            'name'     => 'Aullido Eterno',
            'desc'     => '+20% Stamina HP · +10% Defensa',
            'blades'   => ['silverwolf'],
            'ratchets' => ['3-80', '9-60', '9-80'],
            'bits'     => ['freeball', 'fb', 'ball', 'b', 'orb', 'o'],
            'bonuses'  => ['stamina_pct' => 0.20, 'def_pct' => 10],
        ],
        [
            'code'     => 'dran_buster_oneshot',
            'name'     => 'Espada Rompe-Estadios',
            'desc'     => '+22% Poder en Xtreme Dash · +15% Crítico',
            'blades'   => ['dranbuster', 'busterdran'],
            'ratchets' => ['1-60', '3-60'],
            'bits'     => ['accel', 'a', 'flat', 'f', 'lowflat', 'lf'],
            'bonuses'  => ['xtreme_pct' => 0.22, 'crit_pct' => 15],
        ],
    ];

    private RpgConfigService $configService;
    private RpgPartService $partService;

    public function __construct(RpgConfigService $configService, RpgPartService $partService)
    {
        $this->configService = $configService;
        $this->partService = $partService;
    }

    /**
     * Catálogo de Modificadores de Escenario con insignia visual y explicación táctica.
     */
    public function getModifierMeta(string $code): array
    {
        $catalog = [
            'none' => [
                'code'  => 'none',
                'name'  => 'Reglamento Oficial SBBL',
                'icon'  => '⚖️',
                'color' => 'cyan',
                'desc'  => 'Condiciones estándar de torneo sin alteraciones externas.',
            ],
            'hot_rail' => [
                'code'  => 'hot_rail',
                'name'  => 'Riel Incandescente',
                'icon'  => '⚡',
                'color' => 'amber',
                'desc'  => 'Xtreme Dash gana +20% de impacto y +15 Hype extra, pero consume más RPM.',
            ],
            'levante_wind' => [
                'code'  => 'levante_wind',
                'name'  => 'Viento de Levante',
                'icon'  => '🌪️',
                'color' => 'emerald',
                'desc'  => 'Las rachas gaditanas drenan -6 RPM extra en Guardia Central y potencian Contraataque (+15%).',
            ],
            'no_repeat_move' => [
                'code'  => 'no_repeat_move',
                'name'  => 'Cláusula del Juez: Sin Repetición',
                'icon'  => '🚫',
                'color' => 'rose',
                'desc'  => 'Prohibido repetir la misma maniobra dos turnos consecutivos.',
            ],
            'corrupt_burst' => [
                'code'  => 'corrupt_burst',
                'name'  => 'Resonancia Corrupta (Aberración)',
                'icon'  => '🟣',
                'color' => 'purple',
                'desc'  => 'Las vibraciones del estadio drenan un +30% extra de Estabilidad, aumentando los Burst Finish.',
            ],
            'fortress_defense' => [
                'code'  => 'fortress_defense',
                'name'  => 'El Muro del Califa',
                'icon'  => '🏰',
                'color' => 'amber',
                'desc'  => 'Los Spin Finish otorgan 2 puntos y el daño de ataque inicial del asalto se reduce un 20%.',
            ],
            'overdrive_burst' => [
                'code'  => 'overdrive_burst',
                'name'  => 'Núcleo Corrupto (Overdrive)',
                'icon'  => '💥',
                'color' => 'purple',
                'desc'  => '+35% prob. de Burst Finish para ambos. El rival gana +20% Ataque pero pierde Estabilidad extra cada ronda.',
            ],
            'corrupt_rail' => [
                'code'  => 'corrupt_rail',
                'name'  => 'Riel Corrupto (Carguero)',
                'icon'  => '⚡',
                'color' => 'rose',
                'desc'  => 'Xtreme Dash inflige +25% de daño extra, pero consume el doble de RPM al lanzarse.',
            ],
            'supreme_var' => [
                'code'  => 'supreme_var',
                'name'  => 'Juicio Supremo (VAR Maestro)',
                'icon'  => '👁️',
                'color' => 'purple',
                'desc'  => 'Combina Cláusula Sin Repetición + Estadio Corrupto Maestro (+30% daño a Estabilidad).',
            ],
        ];

        return $catalog[$code] ?? $catalog['none'];
    }

    /**
     * Selecciona un modificador coherente según el estadio, tipo de combate y mapa.
     */
    public function pickModifierForContext(string $stadiumType, string $battleKind, ?string $mapId = null): string
    {
        if ($stadiumType === 'corrupt' || $stadiumType === 'corrupted' || $mapId === 'jerez_frontera') {
            return 'corrupt_burst';
        }
        if ($mapId === 'jerez_juez') {
            return 'no_repeat_move';
        }
        if ($battleKind === 'tournament' || $stadiumType === 'xtreme') {
            $pool = ['hot_rail', 'no_repeat_move', 'none'];
            return $pool[array_rand($pool)];
        }
        if ($mapId === 'jerez_parque' || $mapId === 'jerez_plaza') {
            $pool = ['levante_wind', 'hot_rail', 'none', 'none'];
            return $pool[array_rand($pool)];
        }

        return 'none';
    }

    /**
     * Construye el dosier Pre-Duelo: Modificador del estadio, Apuesta/Recompensa y Pista Táctica real de Bey-Lab.
     */
    public function buildPreDuelIntel(
        RpgProfile $profile,
        array $enemyEncounter,
        string $stadium = 'street',
        string $battleKind = 'park',
        ?string $mapId = null
    ): array {
        $normStadium = ($stadium === 'corrupted') ? 'corrupt' : $stadium;
        if (!in_array($normStadium, ['street', 'xtreme', 'corrupt'], true)) {
            $normStadium = 'street';
        }

        $modifierCode = $enemyEncounter['forced_modifier']
            ?? $this->pickModifierForContext($normStadium, $battleKind, $mapId ?: $profile->map_id);

        $enemyLevel = max(1, (int) ($enemyEncounter['level'] ?? 1));
        $isTournament = ($battleKind === 'tournament');
        $baseCoins = (int) ($enemyEncounter['reward_coins'] ?? (60 + $enemyLevel * 12));
        $xpPreview = 45 + ($enemyLevel * 15) + ($isTournament ? 30 : 0);
        $scrapPreview = 5 + ($normStadium === 'corrupt' ? 8 : 3);
        $wearPreview = $isTournament ? $this->configService->getInt('tournament_integrity_wear', 12) : 0;

        return [
            'battle_kind'   => $battleKind,
            'stadium_type'  => $normStadium,
            'modifier'      => $this->getModifierMeta($modifierCode),
            'stakes'        => [
                'reward_coins'   => $baseCoins,
                'reward_xp'      => $xpPreview,
                'reward_scrap'   => $scrapPreview,
                'integrity_wear' => $wearPreview,
                'pts_to_win'     => max(1, $this->configService->getInt('match_target_points', 4)),
            ],
            'beylab_hint'   => $this->getBeyLabTacticalHint((array) ($enemyEncounter['deck'] ?? [])),
        ];
    }

    /**
     * Consulta en modo SOLO LECTURA el historial real de match_battles + tournament_results
     * para la pieza líder del rival y genera una pista táctica auténtica del Bey-Lab.
     */
    public function getBeyLabTacticalHint(array $enemyDeck): string
    {
        $lead = $enemyDeck[0] ?? null;
        $blade = trim((string) ($lead['blade'] ?? ''));
        $bit = trim((string) ($lead['bit'] ?? ''));

        if ($blade !== '') {
            try {
                $stats = DB::selectOne("
                    SELECT
                        COUNT(*) as total,
                        SUM(CASE WHEN mb.finish_type IN ('xtreme', 'over') THEN 1 ELSE 0 END) as ko_finishes,
                        SUM(CASE WHEN mb.finish_type = 'burst' THEN 1 ELSE 0 END) as burst_finishes,
                        SUM(CASE WHEN mb.finish_type = 'spin' THEN 1 ELSE 0 END) as spin_finishes
                    FROM match_battles mb
                    JOIN tournament_results tr ON (tr.id = mb.player1_combo_id OR tr.id = mb.player2_combo_id)
                    WHERE tr.blade = ?
                      AND mb.finish_type IN ('spin', 'over', 'burst', 'xtreme')
                    LIMIT 500
                ", [$blade]);

                $total = (int) ($stats->total ?? 0);
                if ($total >= 3) {
                    $koPct = (int) round((((int) $stats->ko_finishes) / $total) * 100);
                    $spinPct = (int) round((((int) $stats->spin_finishes) / $total) * 100);
                    $burstPct = (int) round((((int) $stats->burst_finishes) / $total) * 100);

                    if ($koPct >= 45) {
                        return "📊 BEY-LAB SBBL ({$total} combates reales): {$blade} resuelve el {$koPct}% por Over/Xtreme. Usa Contraataque para castigar su entrada al riel.";
                    }
                    if ($spinPct >= 48) {
                        return "📊 BEY-LAB SBBL ({$total} combates reales): {$blade} domina por desgaste ({$spinPct}% Spin Finish). Rompe su centro con Xtreme Dash.";
                    }
                    return "📊 BEY-LAB SBBL ({$total} combates reales): {$blade} registra {$burstPct}% Burst y {$koPct}% KO. Mantén Estabilidad alta antes de lanzar Técnica Firma.";
                }
            } catch (\Throwable $e) {
                // Fallback limpio por arquetipo si no hay histórico suficiente
            }
        }

        $type = $this->inferType($blade, $bit);
        if ($type === 'attack') {
            return "📊 BEY-LAB: El combo líder rival ({$blade} {$bit}) es de ATAQUE perimetral. Intercepta su Xtreme Dash con Contraataque.";
        }
        if ($type === 'stamina' || $type === 'defense') {
            return "📊 BEY-LAB: El rival abre con un combo central ({$blade} {$bit}). Evita el duelo largo de giro y rómpelo con Xtreme Dash.";
        }

        return "📊 BEY-LAB: Combo rival equilibrado ({$blade} {$bit}). Acumula 100% de HYPE asegurando buenos lanzamientos para rematar con Técnica Firma.";
    }

    /**
     * Recupera el combate activo en curso del jugador (reconexión móvil / recarga de página).
     */
    public function getActiveBattle(RpgProfile $profile): ?array
    {
        $battle = RpgActiveBattle::where('user_id', $profile->user_id)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();

        if (!$battle) {
            return null;
        }

        return $this->formatBattlePayload($battle);
    }

    /**
     * POST /api/rpg/battle/start
     * Inicializa el estado autoritativo de un combate 3v3 ronda a ronda en rpg_active_battles.
     */
    public function startBattle(
        RpgProfile $profile,
        array $playerRecruitOrder,
        array $enemyEncounter,
        string $battleKind = 'park',
        string $stadium = 'street',
        string $launchQuality = 'good',
        ?string $modifierCode = null,
        bool $isTournament = false,
        int $tournamentRound = 1,
        ?int $launchAccuracy = null
    ): array {
        $normStadium = ($stadium === 'corrupted') ? 'corrupt' : $stadium;
        if (!in_array($normStadium, ['street', 'xtreme', 'corrupt'], true)) {
            $normStadium = 'street';
        }
        if (!in_array($battleKind, ['park', 'bounty', 'tournament', 'boss', 'pvp'], true)) {
            $battleKind = $isTournament ? 'tournament' : (!empty($enemyEncounter['is_featured']) ? 'boss' : 'park');
        }
        if (!in_array($launchQuality, self::VALID_LAUNCH, true)) {
            $launchQuality = 'good';
        }

        $playerRecruitOrder = array_values(array_unique(array_map('intval', $playerRecruitOrder)));

        $recruitsById = RpgRecruit::where('rpg_profile_id', $profile->id)
            ->whereIn('id', $playerRecruitOrder)
            ->get()
            ->keyBy('id');

        $orderedRecruits = [];
        foreach ($playerRecruitOrder as $rid) {
            if ($recruitsById->has($rid)) {
                $orderedRecruits[] = $recruitsById->get($rid);
            }
        }
        if (empty($orderedRecruits)) {
            $orderedRecruits = $profile->activeRecruits()->get()->all();
        }
        if (empty($orderedRecruits)) {
            throw new InvalidArgumentException('No tienes bladers titulares disponibles para iniciar el duelo.');
        }

        // Validación anti-trampas: regla 3on3 sin piezas repetidas entre los Beys enviados al combate
        $bSet = [];
        $rSet = [];
        $biSet = [];
        foreach ($orderedRecruits as $chk) {
            $b = strtolower(trim((string) $chk->blade_id));
            $r = strtolower(trim((string) $chk->ratchet_id));
            $bi = strtolower(trim((string) $chk->bit_id));
            if (in_array($b, $bSet, true) || in_array($r, $rSet, true) || in_array($bi, $biSet, true)) {
                throw new InvalidArgumentException('Regla 3on3 oficial: Tus Beys en combate no pueden repetir Blade, Ratchet ni Bit.');
            }
            $bSet[] = $b;
            $rSet[] = $r;
            $biSet[] = $bi;
        }

        $enemyDeck = array_values((array) ($enemyEncounter['deck'] ?? []));
        if (empty($enemyDeck)) {
            throw new InvalidArgumentException('El rival no tiene un deck válido.');
        }

        // Mapa de niveles de mejora (+0 a +5) de las piezas del jugador
        $upgradeMap = RpgInventory::where('rpg_profile_id', $profile->id)
            ->select('part_category', 'part_code', DB::raw('MAX(upgrade_level) as max_lvl'))
            ->groupBy('part_category', 'part_code')
            ->get()
            ->mapWithKeys(fn ($row) => [strtolower($row->part_category . ':' . trim($row->part_code)) => (int) $row->max_lvl])
            ->all();

        $playerBladerLevel = $this->computeBladerLevel($profile);
        $discoveredSecrets = [];

        $playerTeamJson = [];
        foreach ($orderedRecruits as $idx => $rec) {
            $bUp = $upgradeMap[strtolower('blade:' . trim((string) $rec->blade_id))] ?? 0;
            $rUp = $upgradeMap[strtolower('ratchet:' . trim((string) $rec->ratchet_id))] ?? 0;
            $biUp = $upgradeMap[strtolower('bit:' . trim((string) $rec->bit_id))] ?? 0;
            $totalUpgrades = $bUp + $rUp + $biUp;

            $comboStats = $this->partService->getComboStats((string) $rec->blade_id, (string) $rec->ratchet_id, (string) $rec->bit_id);
            $type = $comboStats['type'] ?: $this->inferType((string) $rec->blade_id, (string) $rec->bit_id);
            $recStats = (array) ($rec->base_stats ?: ['atk' => 12, 'def' => 12, 'sta' => 12, 'spd' => 12]);
            // Fórmula simétrica con el rival: stats reales de las piezas + 60% de los stats base del blader
            $stats = [
                'atk' => (int) round($comboStats['atk'] + (($recStats['atk'] ?? 12) * 0.6)),
                'def' => (int) round($comboStats['def'] + (($recStats['def'] ?? 12) * 0.6)),
                'sta' => (int) round($comboStats['sta'] + (($recStats['sta'] ?? 12) * 0.6)),
                'spd' => (int) round($comboStats['spd'] + (($recStats['spd'] ?? 12) * 0.6)),
            ];
            $integrityRatio = max(0.25, min(1.0, ((int) $rec->integrity) / 100));

            // Regla de obediencia/maestría (anti-pay-to-win en futuro mercado): un Bey no supera Blader NV + 10
            $rawBeyLevel = max(1, (int) $rec->level);
            $effectiveBeyLevel = min($rawBeyLevel, $playerBladerLevel + 10);
            $obedienceCapped = $rawBeyLevel > ($playerBladerLevel + 10);

            $secretCombo = $this->detectSecretCombo((string) $rec->blade_id, (string) $rec->ratchet_id, (string) $rec->bit_id);
            if ($secretCombo) {
                $discoveredSecrets[] = $secretCombo['code'];
            }
            $secretStaminaMult = 1.0 + (float) ($secretCombo['bonuses']['stamina_pct'] ?? 0.0);
            $secretStartHype = (int) ($secretCombo['bonuses']['hype'] ?? 0);

            // Stamina como HP real del Bey: escala con nivel del Bey, stat STA y forja del Bit (un Bey NV.1 tiene HP bajo)
            $maxStamina = (int) max(45, round(
                (45 + ($effectiveBeyLevel * 6.0) + ($stats['sta'] * 1.4) + ($biUp * 5))
                * (0.75 + 0.25 * $integrityRatio)
                * $secretStaminaMult
            ));
            $maxRpm = 100;
            $maxStab = (int) min(100, round((76 + min(18, $stats['def'])) * (0.80 + 0.20 * $integrityRatio) + ($rUp * 1.5)));

            $slot = [
                'recruit_id'       => $rec->id,
                'name'             => $rec->custom_name,
                'level'            => $rawBeyLevel,
                'effective_level'  => $effectiveBeyLevel,
                'obedience_capped' => $obedienceCapped,
                'blader_level'     => $playerBladerLevel,
                'affinity'         => (int) $rec->affinity,
                'integrity'        => (int) $rec->integrity,
                'passive_code'     => $rec->passive_code ?: 'steady_launch',
                'secret_combo'     => $secretCombo,
                'type'             => $type,
                'orbit_style'      => $this->orbitStyleForType($type),
                'part_levels'      => ['blade' => $bUp, 'ratchet' => $rUp, 'bit' => $biUp],
                'upgrade_total'    => $totalUpgrades,
                'stats'            => $stats,
                'combo'            => [
                    'blade'   => $rec->blade_id,
                    'ratchet' => $rec->ratchet_id,
                    'bit'     => $rec->bit_id,
                    'label'   => trim("{$rec->blade_id} {$rec->ratchet_id} {$rec->bit_id}"),
                ],
                'max_stamina'      => $maxStamina,
                'stamina'          => $maxStamina,
                'max_rpm'          => $maxRpm,
                'max_stability'    => $maxStab,
                'rpm'              => $maxRpm,
                'stability'        => $maxStab,
                'hype'             => min(100, $secretStartHype),
                'bout_exchanges'   => 0,
                'needs_launch'     => ($idx > 0), // El #1 aplica su lanzamiento ahora mismo; #2 y #3 al entrar
                'launch_quality'   => ($idx === 0) ? $launchQuality : null,
                'launch_pct'       => 100,
                'launch_buff'      => 0.0,
            ];

            if ($idx === 0) {
                $slot = $this->applyLaunchToSlot($slot, $launchQuality, $launchAccuracy, $playerBladerLevel);
            }

            $playerTeamJson[] = $slot;
        }

        if (!empty($discoveredSecrets)) {
            $this->recordDiscoveredSecretCombos($profile->id, $discoveredSecrets);
        }

        $enemyLevel = max(1, (int) ($enemyEncounter['level'] ?? 1));
        $enemyBaseStats = (array) ($enemyEncounter['base_stats'] ?? ['atk' => 12, 'def' => 12, 'sta' => 12, 'spd' => 12]);
        $enemySlots = [];
        foreach ($enemyDeck as $eIdx => $d) {
            $eBlade = (string) ($d['blade'] ?? 'DranSword');
            $eRatchet = (string) ($d['ratchet'] ?? '3-60');
            $eBit = (string) ($d['bit'] ?? 'Flat');
            $ePartStats = $this->partService->getComboStats($eBlade, $eRatchet, $eBit);
            $eCombinedStats = [
                'atk' => (int) round($ePartStats['atk'] + (($enemyBaseStats['atk'] ?? 12) * 0.6)),
                'def' => (int) round($ePartStats['def'] + (($enemyBaseStats['def'] ?? 12) * 0.6)),
                'sta' => (int) round($ePartStats['sta'] + (($enemyBaseStats['sta'] ?? 12) * 0.6)),
                'spd' => (int) round($ePartStats['spd'] + (($enemyBaseStats['spd'] ?? 12) * 0.6)),
            ];
            $eType = (string) ($d['type'] ?? $ePartStats['type'] ?? $this->inferType($eBlade, $eBit));
            $ePartLevels = (array) ($d['part_levels'] ?? ['blade' => 0, 'ratchet' => 0, 'bit' => 0]);
            $eUpgradeTotal = (int) (($ePartLevels['blade'] ?? 0) + ($ePartLevels['ratchet'] ?? 0) + ($ePartLevels['bit'] ?? 0));
            $eBeyLevel = max(1, (int) ($d['bey_level'] ?? $enemyLevel));

            $isIconicFinal = !empty($enemyEncounter['is_tournament_final']);
            $npcRole = (string) ($enemyEncounter['npc_type'] ?? '');
            $iconicHype = 0;
            if ($isIconicFinal || $npcRole === 'tournament_ace') $iconicHype = 22;
            elseif ($npcRole === 'park_boss') $iconicHype = 18;
            elseif ($npcRole === 'judge') $iconicHype = 12;

            $eSecretCombo = $this->detectSecretCombo($eBlade, $eRatchet, $eBit);
            $eSecretStaMult = 1.0 + (float) ($eSecretCombo['bonuses']['stamina_pct'] ?? 0.0);
            $eMaxStamina = (int) max(45, round(
                (45 + ($eBeyLevel * 6.0) + ($eCombinedStats['sta'] * 1.4) + ((int) ($ePartLevels['bit'] ?? 0) * 5))
                * $eSecretStaMult
            ));
            $eMaxRpm = 100;
            $eMaxStab = min(100, 80 + min(16, (int) $ePartStats['def']) + (int) round(($ePartLevels['ratchet'] ?? 0) * 1.5));
            $enemySlots[] = [
                'slot_idx'       => $eIdx,
                'name'           => ($enemyEncounter['display_name'] ?? 'Rival') . ' #' . ($eIdx + 1),
                'level'          => $eBeyLevel,
                'blader_level'   => $enemyLevel,
                'secret_combo'   => $eSecretCombo,
                'type'           => $eType,
                'orbit_style'    => $this->orbitStyleForType($eType),
                'part_levels'    => $ePartLevels,
                'upgrade_total'  => $eUpgradeTotal,
                'stats'          => $eCombinedStats,
                'combo'          => [
                    'blade'   => $eBlade,
                    'ratchet' => $eRatchet,
                    'bit'     => $eBit,
                    'label'   => $d['label'] ?? trim("{$eBlade} {$eRatchet} {$eBit}"),
                ],
                'max_stamina'    => $eMaxStamina,
                'stamina'        => $eMaxStamina,
                'max_rpm'        => $eMaxRpm,
                'max_stability'  => $eMaxStab,
                'rpm'            => $eMaxRpm,
                'stability'      => $eMaxStab,
                'hype'           => min(100, (!empty($enemyEncounter['on_fire']) ? 20 : 10) + $iconicHype + (int) ($eSecretCombo['bonuses']['hype'] ?? 0)),
            ];
        }

        $validModifiers = ['none', 'hot_rail', 'levante_wind', 'no_repeat_move', 'corrupt_burst', 'fortress_defense', 'overdrive_burst', 'corrupt_rail', 'supreme_var'];
        $chosenModifier = ($modifierCode && in_array($modifierCode, $validModifiers, true))
            ? $modifierCode
            : $this->pickModifierForContext($normStadium, $battleKind, $profile->map_id);

        $enemyTeamJson = [
            'meta' => [
                'is_featured'      => !empty($enemyEncounter['is_featured']),
                'featured_id'      => $enemyEncounter['featured_id'] ?? null,
                'npc_type'         => $enemyEncounter['npc_type'] ?? null,
                'real_user_id'     => $enemyEncounter['real_user_id'] ?? null,
                'display_name'     => $enemyEncounter['display_name'] ?? 'Blader Rival',
                'title_role'       => $enemyEncounter['title_role'] ?? 'Blader SBBL',
                'region'           => $enemyEncounter['region'] ?? 'SBBL',
                'rarity'           => $enemyEncounter['rarity'] ?? 'silver',
                'level'            => $enemyLevel,
                'on_fire'          => !empty($enemyEncounter['on_fire']),
                'battle_cry'       => $enemyEncounter['battle_cry'] ?? '¡3, 2, 1... Go Shoot!',
                'avatar_seed'      => $enemyEncounter['avatar_seed'] ?? 'rival_seed',
                'avatar_config'    => $enemyEncounter['avatar_config'] ?? null,
                'passive_code'     => $enemyEncounter['passive_code'] ?? 'steady_launch',
                'base_stats'       => $enemyBaseStats,
                'reward_coins'     => (int) ($enemyEncounter['reward_coins'] ?? (60 + $enemyLevel * 12)),
                'dialogue_win'     => $enemyEncounter['dialogue_win'] ?? '¡Buen duelo! Me has superado.',
                'dialogue_lose'    => $enemyEncounter['dialogue_lose'] ?? '¡Sigue entrenando tu lanzamiento!',
                'is_tournament'       => $isTournament || $battleKind === 'tournament',
                'is_tournament_final' => !empty($enemyEncounter['is_tournament_final']),
                'tournament_round'    => $tournamentRound,
                'national_mode'       => $enemyEncounter['national_mode'] ?? null,
                'bounty_key'          => $enemyEncounter['bounty_key'] ?? null,
                'last_enemy_move'  => null,
            ],
            'raw_encounter' => $enemyEncounter,
            'slots'         => $enemySlots,
        ];

        $launchLabel = $launchQuality === 'perfect' ? '¡LANZAMIENTO PERFECTO!' : ($launchQuality === 'good' ? 'Buen lanzamiento.' : 'Lanzamiento desequilibrado...');
        $initialLog = [[
            'round'     => 0,
            'type'      => 'launch',
            'quality'   => $launchQuality,
            'narrative' => "3, 2, 1... ¡GO SHOOT! {$playerTeamJson[0]['combo']['label']} entra a la arena ({$launchLabel})",
        ]];

        $activeBattle = DB::transaction(function () use (
            $profile,
            $battleKind,
            $normStadium,
            $chosenModifier,
            $playerTeamJson,
            $enemyTeamJson,
            $initialLog
        ) {
            // Cerrar combates huérfanos previos para que solo haya 1 activo por usuario
            RpgActiveBattle::where('user_id', $profile->user_id)
                ->where('status', 'active')
                ->delete();

            return RpgActiveBattle::create([
                'user_id'           => $profile->user_id,
                'battle_kind'       => $battleKind,
                'stadium_type'      => $normStadium,
                'modifier_code'     => $chosenModifier,
                'player_score'      => 0,
                'enemy_score'       => 0,
                'round_number'      => 1,
                'player_team_json'  => $playerTeamJson,
                'enemy_team_json'   => $enemyTeamJson,
                'active_player_idx' => 0,
                'active_enemy_idx'  => 0,
                'last_player_move'  => null,
                'battle_log_json'   => $initialLog,
                'status'            => 'active',
            ]);
        });

        return $this->formatBattlePayload($activeBattle);
    }

    /**
     * Inicia un combate autoritativo en Modo Draft por Presupuesto (slots custom del jugador sin afectar reclutas historia).
     */
    public function startCustomDraftBattle(
        RpgProfile $profile,
        array $customPlayerSlots,
        array $enemyEncounter,
        string $launchQuality = 'good',
        bool $autoResolve = false,
        string $stadium = 'xtreme'
    ): array {
        if (!in_array($launchQuality, self::VALID_LAUNCH, true)) {
            $launchQuality = 'good';
        }
        $normStadium = $stadium === 'corrupted' ? 'corrupt' : (in_array($stadium, ['street', 'xtreme', 'corrupt'], true) ? $stadium : 'xtreme');
        $chosenModifier = $this->pickModifierForContext($normStadium, 'pvp', null);

        $playerTeamJson = array_values($customPlayerSlots);
        $playerTeamJson[0] = $this->applyLaunchToSlot($playerTeamJson[0], $launchQuality);

        $enemyLevel = max(1, (int) ($enemyEncounter['level'] ?? 10));
        $enemyBaseStats = (array) ($enemyEncounter['base_stats'] ?? ['atk' => 13, 'def' => 13, 'sta' => 13, 'spd' => 13]);
        $enemySlots = [];
        foreach (array_values((array) ($enemyEncounter['deck'] ?? [])) as $eIdx => $d) {
            $eBlade = (string) ($d['blade'] ?? 'DranSword');
            $eRatchet = (string) ($d['ratchet'] ?? '3-60');
            $eBit = (string) ($d['bit'] ?? 'Flat');
            $ePartStats = $this->partService->getComboStats($eBlade, $eRatchet, $eBit);
            $eCombined = [
                'atk' => (int) round($ePartStats['atk'] + (($enemyBaseStats['atk'] ?? 13) * 0.6)),
                'def' => (int) round($ePartStats['def'] + (($enemyBaseStats['def'] ?? 13) * 0.6)),
                'sta' => (int) round($ePartStats['sta'] + (($enemyBaseStats['sta'] ?? 13) * 0.6)),
                'spd' => (int) round($ePartStats['spd'] + (($enemyBaseStats['spd'] ?? 13) * 0.6)),
            ];
            $ePartLevels = (array) ($d['part_levels'] ?? ['blade' => 0, 'ratchet' => 0, 'bit' => 0]);
            $eUpgradeTotal = (int) (($ePartLevels['blade'] ?? 0) + ($ePartLevels['ratchet'] ?? 0) + ($ePartLevels['bit'] ?? 0));
            $eType = (string) ($d['type'] ?? $ePartStats['type'] ?? 'balance');
            $eMaxRpm = min(100, 80 + min(16, (int) $ePartStats['sta']) + (int) round(($ePartLevels['bit'] ?? 0) * 1.5));
            $eMaxStab = min(100, 80 + min(16, (int) $ePartStats['def']) + (int) round(($ePartLevels['ratchet'] ?? 0) * 1.5));
            $enemySlots[] = [
                'slot_idx'      => $eIdx,
                'name'          => 'IA Draft #' . ($eIdx + 1) . ' · ' . $eBlade,
                'level'         => $enemyLevel,
                'type'          => $eType,
                'orbit_style'   => $this->orbitStyleForType($eType),
                'part_levels'   => $ePartLevels,
                'upgrade_total' => $eUpgradeTotal,
                'stats'         => $eCombined,
                'combo'         => ['blade' => $eBlade, 'ratchet' => $eRatchet, 'bit' => $eBit, 'label' => trim("{$eBlade} {$eRatchet} {$eBit}")],
                'max_rpm'       => $eMaxRpm,
                'max_stability' => $eMaxStab,
                'rpm'           => $eMaxRpm,
                'stability'     => $eMaxStab,
                'hype'          => 15,
            ];
        }

        $enemyTeamJson = [
            'meta' => [
                'is_featured'      => false,
                'npc_type'         => 'national_draft_ai',
                'national_mode'    => 'draft',
                'display_name'     => $enemyEncounter['display_name'] ?? 'Simulador Nacional',
                'title_role'       => $enemyEncounter['title_role'] ?? 'Modo Draft Nacional',
                'region'           => 'Circuito Nacional',
                'rarity'           => 'epic',
                'level'            => $enemyLevel,
                'on_fire'          => false,
                'battle_cry'       => $enemyEncounter['battle_cry'] ?? '¡Que gane el mejor constructor!',
                'avatar_seed'      => $enemyEncounter['avatar_seed'] ?? 'draft_ai',
                'passive_code'     => 'steady_launch',
                'base_stats'       => $enemyBaseStats,
                'reward_coins'     => (int) ($enemyEncounter['reward_coins'] ?? 140),
                'dialogue_win'     => $enemyEncounter['dialogue_win'] ?? '¡Gran gestión de presupuesto!',
                'dialogue_lose'    => $enemyEncounter['dialogue_lose'] ?? '¡Ajusta tu Draft e inténtalo de nuevo!',
                'is_tournament'    => false,
                'last_enemy_move'  => null,
            ],
            'raw_encounter' => $enemyEncounter,
            'slots'         => $enemySlots,
        ];

        $activeBattle = DB::transaction(function () use ($profile, $playerTeamJson, $enemyTeamJson, $launchQuality, $normStadium, $chosenModifier) {
            RpgActiveBattle::where('user_id', $profile->user_id)->where('status', 'active')->update(['status' => 'lost']);
            return RpgActiveBattle::create([
                'user_id'           => $profile->user_id,
                'battle_kind'       => 'pvp',
                'stadium_type'      => $normStadium,
                'modifier_code'     => $chosenModifier,
                'player_score'      => 0,
                'enemy_score'       => 0,
                'round_number'      => 1,
                'player_team_json'  => $playerTeamJson,
                'enemy_team_json'   => $enemyTeamJson,
                'active_player_idx' => 0,
                'active_enemy_idx'  => 0,
                'last_player_move'  => null,
                'battle_log_json'   => [[
                    'round'     => 0,
                    'type'      => 'launch',
                    'quality'   => $launchQuality,
                    'narrative' => "🧮 MODO DRAFT NACIONAL: {$playerTeamJson[0]['combo']['label']} entra al estadio Xtreme.",
                ]],
                'status'            => 'active',
            ]);
        });

        if ($autoResolve) {
            return $this->autoFinishActiveBattle($profile, (int) $activeBattle->id);
        }

        return $this->formatBattlePayload($activeBattle);
    }

    /**
     * POST /api/rpg/battle/{id}/round
     * Resuelve de forma autoritativa un turno/intercambio de maniobras en el estadio.
     */
    public function playRound(
        RpgProfile $profile,
        int $battleId,
        string $playerMove,
        ?string $launchQuality = null,
        ?int $launchAccuracy = null
    ): array {
        if (!in_array($playerMove, self::VALID_MOVES, true)) {
            throw new InvalidArgumentException('Maniobra táctica inválida.');
        }

        return DB::transaction(function () use ($profile, $battleId, $playerMove, $launchQuality, $launchAccuracy) {
            /** @var RpgActiveBattle $battle */
            $battle = RpgActiveBattle::where('id', $battleId)
                ->where('user_id', $profile->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($battle->status !== 'active') {
                return $this->formatBattlePayload($battle);
            }

            $pTeam = $battle->player_team_json;
            $eData = $battle->enemy_team_json;
            $eSlots = $eData['slots'];
            $eMeta = $eData['meta'];

            $pIdx = (int) $battle->active_player_idx;
            $eIdx = (int) $battle->active_enemy_idx;

            $pBey = $pTeam[$pIdx];
            $eBey = $eSlots[$eIdx];

            $pBladerLevel = (int) ($pBey['blader_level'] ?? $this->computeBladerLevel($profile));
            $eBladerLevel = (int) ($eBey['blader_level'] ?? $eMeta['level'] ?? 1);

            // Retrocompatibilidad para combates creados antes del parche de Stamina-HP
            if (!isset($pBey['max_stamina'])) {
                $pBey['max_stamina'] = max(60, (int) round(45 + ((int) ($pBey['level'] ?? 1) * 6.0) + ((int) ($pBey['stats']['sta'] ?? 12) * 1.4)));
                $pBey['stamina'] = (int) round($pBey['max_stamina'] * (max(0, (int) $pBey['rpm']) / 100));
            }
            if (!isset($eBey['max_stamina'])) {
                $eBey['max_stamina'] = max(60, (int) round(45 + ((int) ($eBey['level'] ?? 1) * 6.0) + ((int) ($eBey['stats']['sta'] ?? 12) * 1.4)));
                $eBey['stamina'] = (int) round($eBey['max_stamina'] * (max(0, (int) $eBey['rpm']) / 100));
            }

            // Si este Bey acaba de entrar tras un punto previo, aplicar su resultado de lanzamiento Go Shoot!
            $appliedLaunch = null;
            if (!empty($pBey['needs_launch'])) {
                $q = ($launchQuality && in_array($launchQuality, self::VALID_LAUNCH, true)) ? $launchQuality : 'good';
                $pBey = $this->applyLaunchToSlot($pBey, $q, $launchAccuracy, $pBladerLevel);
                $pBey['needs_launch'] = false;
                $appliedLaunch = $q;
            }

            // Validación anti-trampas 1: Modificador no_repeat_move / supreme_var
            if (
                in_array($battle->modifier_code, ['no_repeat_move', 'supreme_var'], true) &&
                $battle->last_player_move !== null &&
                $battle->last_player_move === $playerMove
            ) {
                throw new InvalidArgumentException('🚫 Cláusula activa: No puedes repetir la misma maniobra dos rondas seguidas.');
            }

            // Validación anti-trampas 2: Técnica Firma requiere 100% Hype
            if ($playerMove === 'signature_move' && ((int) $pBey['hype']) < 100) {
                throw new InvalidArgumentException('Necesitas 100% de HYPE para desatar tu Técnica Firma.');
            }

            // IA Rival inteligente según arquetipo, hype, marcador y modificador
            $enemyMove = $this->chooseEnemyMove(
                $eBey,
                $battle->player_score,
                $battle->enemy_score,
                $battle->modifier_code,
                $eMeta['last_enemy_move'] ?? null
            );

            // Parámetros de balance en vivo desde RpgConfigService
            $ptsToWin = max(1, $this->configService->getInt('match_target_points', 4));
            $pointsMap = [
                'spin'   => $this->configService->getInt('points_spin', 1),
                'over'   => $this->configService->getInt('points_over', 2),
                'burst'  => $this->configService->getInt('points_burst', 2),
                'xtreme' => $this->configService->getInt('points_xtreme', 3),
            ];
            $stadiumKey = $battle->stadium_type === 'corrupt' ? 'corrupted' : $battle->stadium_type;
            $stadiumMult = $this->configService->getFloat('stadium_mult_' . $stadiumKey, 1.0);
            $typeAdvBonus = $this->configService->getFloat('type_advantage_bonus', 0.15);
            $onFireBonus = !empty($eMeta['on_fire']) ? $this->configService->getFloat('on_fire_bonus', 0.20) : 0.0;

            $xtremeMoveMult = $this->configService->getFloat('move_xtreme_mult', 1.30);
            $guardReduction = max(0.05, min(0.85, $this->configService->getFloat('move_guard_reduction', 0.35)));
            $counterBonus = $this->configService->getFloat('move_counter_bonus', 1.35);
            $signatureMult = $this->configService->getFloat('signature_move_mult', 1.65);
            $triangleMult = $this->configService->getFloat('triangle_advantage_mult', 1.26);
            $hypeGainBase = $this->configService->getInt('hype_gain_base', 26);
            $upgradePerLvl = $this->configService->getFloat('upgrade_power_per_level', 0.025);
            $passivePct = $this->configService->getFloat('passive_bonus_pct', 0.12);

            // Estado previo para telemetría de animación
            $pBefore = [
                'rpm'         => $pBey['rpm'],
                'stability'   => $pBey['stability'],
                'hype'        => $pBey['hype'],
                'stamina'     => $pBey['stamina'],
                'max_stamina' => $pBey['max_stamina'],
            ];
            $eBefore = [
                'rpm'         => $eBey['rpm'],
                'stability'   => $eBey['stability'],
                'hype'        => $eBey['hype'],
                'stamina'     => $eBey['stamina'],
                'max_stamina' => $eBey['max_stamina'],
            ];

            // Consumir Hype si se usa signature_move
            if ($playerMove === 'signature_move') {
                $pBey['hype'] = 0;
            }
            if ($enemyMove === 'signature_move') {
                $eBey['hype'] = 0;
            }

            // Triángulo táctico: counter_rebound > xtreme_dash > center_guard > counter_rebound
            $triangle = $this->evaluateMoveTriangle($playerMove, $enemyMove);

            // Cálculo de potencia de choque + Nivel de Blader + Combos Secretos + Pasivas
            $pPassive = (string) ($pBey['passive_code'] ?? 'steady_launch');
            $ePassive = (string) ($eMeta['passive_code'] ?? 'steady_launch');
            $pSecret = is_array($pBey['secret_combo'] ?? null) ? $pBey['secret_combo'] : null;
            $eSecret = is_array($eBey['secret_combo'] ?? null) ? $eBey['secret_combo'] : null;
            $pStats = $pBey['stats'];
            $eStats = $eMeta['base_stats'];
            $pUpgradeMult = 1.0 + (min(45, (int) ($pBey['upgrade_total'] ?? 0)) * $upgradePerLvl);
            $pAffinityMult = 1.0 + (min(10, (int) ($pBey['affinity'] ?? 0)) * 0.02);
            $pLaunchMult = 1.0 + (float) ($pBey['launch_buff'] ?? 0.0);
            $pBey['launch_buff'] = 0.0;
            $pBladerMult = $this->computeBladerPowerMultiplier($pBladerLevel);
            $pEffBeyLvl = (int) ($pBey['effective_level'] ?? $pBey['level'] ?? 1);

            $pPower = (array_sum($pStats) + ($pEffBeyLvl * 3.8)) * $pBladerMult * $pUpgradeMult * $pAffinityMult * $pLaunchMult;
            if (!empty($pSecret['bonuses']['power_pct'])) {
                $pPower *= (1.0 + (float) $pSecret['bonuses']['power_pct']);
            }

            $eUpgradeMult = 1.0 + (min(45, (int) ($eBey['upgrade_total'] ?? 0)) * $upgradePerLvl);
            $eSlotStats = (array) ($eBey['stats'] ?? $eStats);
            $eBeyLvl = (int) ($eBey['level'] ?? $eMeta['level'] ?? 1);
            $eBladerMult = $this->computeBladerPowerMultiplier($eBladerLevel);
            // Rivales icónicos (Jueces, Comandantes, Centinelas y Finales de Torneo) reciben un plus de dificultad
            $iconicRole = (string) ($eMeta['npc_type'] ?? '');
            $isIconicFinal = !empty($eMeta['is_tournament_final']);
            $iconicMult = 1.0;
            if ($isIconicFinal || $iconicRole === 'tournament_ace') $iconicMult = 1.18;
            elseif ($iconicRole === 'park_boss') $iconicMult = 1.15;
            elseif ($iconicRole === 'judge') $iconicMult = 1.10;
            $ePower = (array_sum($eSlotStats) + ($eBeyLvl * 3.6)) * $eBladerMult * $eUpgradeMult * (1.0 + $onFireBonus) * $iconicMult;
            if (!empty($eSecret['bonuses']['power_pct'])) {
                $ePower *= (1.0 + (float) $eSecret['bonuses']['power_pct']);
            }

            if (in_array($pPassive, ['boss_aura', 'clutch_finish'], true)) $pPower *= (1.0 + ($passivePct * 0.7));
            if (in_array($ePassive, ['boss_aura', 'clutch_finish'], true)) $ePower *= (1.0 + ($passivePct * 0.7));

            // Ventaja de tipo de pieza
            $typeAdv = $this->compareTypes($pBey['type'], $eBey['type']);
            if ($typeAdv === 1) $pPower *= (1.0 + $typeAdvBonus);
            elseif ($typeAdv === -1) $ePower *= (1.0 + $typeAdvBonus);

            $corruptRailBonus = $this->configService->getFloat('clause_corrupt_rail_dmg_bonus', 0.25);
            $overdriveEnemyAtk = $this->configService->getFloat('clause_overdrive_enemy_atk_bonus', 0.20);
            $fortressReduction = $this->configService->getFloat('clause_fortress_atk_reduction', 0.20);

            // Multiplicadores de maniobra del jugador + Pasiva + Combo Secreto + Cláusulas
            if ($playerMove === 'xtreme_dash') {
                $railMult = $battle->modifier_code === 'hot_rail'
                    ? 1.20
                    : ($battle->modifier_code === 'corrupt_rail' ? (1.0 + $corruptRailBonus) : 1.0);
                $secretXtreme = 1.0 + (float) ($pSecret['bonuses']['xtreme_pct'] ?? 0.0);
                $pPower *= $xtremeMoveMult * $railMult * $secretXtreme
                    * ($pPassive === 'xtreme_surge' ? (1.0 + $passivePct) : 1.0);
            } elseif ($playerMove === 'counter_rebound') {
                $pPower *= ($triangle === 1 ? $counterBonus : 1.05) * ($battle->modifier_code === 'levante_wind' ? 1.15 : 1.0)
                    * ($pPassive === 'precision_launch' ? (1.0 + $passivePct) : 1.0);
            } elseif ($playerMove === 'signature_move') {
                $pPower *= $signatureMult;
            }

            // Multiplicadores de maniobra de la IA rival
            if ($enemyMove === 'xtreme_dash') {
                $railMult = $battle->modifier_code === 'hot_rail'
                    ? 1.20
                    : ($battle->modifier_code === 'corrupt_rail' ? (1.0 + $corruptRailBonus) : 1.0);
                $eSecretXtreme = 1.0 + (float) ($eSecret['bonuses']['xtreme_pct'] ?? 0.0);
                $ePower *= $xtremeMoveMult * $railMult * $eSecretXtreme
                    * ($ePassive === 'xtreme_surge' ? (1.0 + $passivePct) : 1.0);
            } elseif ($enemyMove === 'counter_rebound') {
                $ePower *= ($triangle === -1 ? $counterBonus : 1.05) * ($battle->modifier_code === 'levante_wind' ? 1.15 : 1.0);
            } elseif ($enemyMove === 'signature_move') {
                $ePower *= $signatureMult;
            }

            if ($battle->modifier_code === 'overdrive_burst') {
                $ePower *= (1.0 + $overdriveEnemyAtk);
            }

            // Bono por ganar el triángulo táctico
            if ($triangle === 1) {
                $pPower *= $triangleMult;
            } elseif ($triangle === -1) {
                $ePower *= $triangleMult;
            }

            // Variación controlada (+/- 10%) para emoción competitiva
            $pRollPower = $pPower * (random_int(90, 110) / 100);
            $eRollPower = $ePower * (random_int(90, 110) / 100);
            $playerWonClash = ($pRollPower >= $eRollPower);

            // 1) Razón legible del ganador del choque
            $moveNames = [
                'xtreme_dash'     => 'Xtreme Dash',
                'center_guard'    => 'Guardia Central',
                'counter_rebound' => 'Contraataque',
                'signature_move'  => 'Técnica Firma',
            ];
            if ($playerMove === 'signature_move' && $enemyMove !== 'signature_move') {
                $clashReason = 'Desatas tu Técnica Firma imparable';
            } elseif ($enemyMove === 'signature_move' && $playerMove !== 'signature_move') {
                $clashReason = 'El rival desata su Técnica Firma';
            } elseif ($triangle === 1) {
                $clashReason = "Ventaja táctica: {$moveNames[$playerMove]} vence a {$moveNames[$enemyMove]}";
            } elseif ($triangle === -1) {
                $clashReason = "Desventaja táctica: {$moveNames[$enemyMove]} vence a {$moveNames[$playerMove]}";
            } else {
                $clashReason = $playerWonClash
                    ? 'Superas al rival en potencia de choque y nivel'
                    : 'El rival impone mayor potencia en el choque';
            }

            // 2) Chequeo explícito de CRÍTICO -> Chequeo de DEFENSA rival
            $winnerMove = $playerWonClash ? $playerMove : $enemyMove;
            $loserMove = $playerWonClash ? $enemyMove : $playerMove;
            $winnerStats = $playerWonClash ? $pStats : $eSlotStats;
            $loserStats = $playerWonClash ? $eSlotStats : $pStats;
            $winnerSecret = $playerWonClash ? $pSecret : $eSecret;
            $loserSecret = $playerWonClash ? $eSecret : $pSecret;
            $loserPassive = $playerWonClash ? $ePassive : $pPassive;
            $powerRatio = $playerWonClash
                ? ($pRollPower / max(1.0, $eRollPower))
                : ($eRollPower / max(1.0, $pRollPower));

            $critChance = 18
                + (abs($triangle) === 1 ? 14 : 0)
                + ($winnerMove === 'xtreme_dash' ? 22 : 0)
                + ($winnerMove === 'counter_rebound' ? 14 : 0)
                + ($winnerMove === 'signature_move' ? 42 : 0)
                + (int) round(max(0, ($winnerStats['atk'] ?? 12) - ($loserStats['def'] ?? 12)) * 0.6)
                + (int) ($winnerSecret['bonuses']['crit_pct'] ?? 0)
                + ($powerRatio >= 1.45 ? 16 : 0);
            $critChance = max(10, min(88, $critChance));
            $critTriggered = (random_int(1, 100) <= $critChance);

            $defChance = 20
                + ($loserMove === 'center_guard' ? 26 : 0)
                + (int) round(($loserStats['def'] ?? 12) * 0.5)
                + (int) ($loserSecret['bonuses']['def_pct'] ?? 0)
                + ($loserPassive === 'iron_guard' ? 12 : 0)
                - ($winnerMove === 'signature_move' ? 18 : 0)
                - ($powerRatio >= 1.6 ? 15 : 0);
            $defChance = max(10, min(78, $defChance));

            $defChecked = $critTriggered;
            $defenseHeld = $defChecked ? (random_int(1, 100) <= $defChance) : false;
            $critLandedClean = $critTriggered && !$defenseHeld;
            $criticalHit = $critLandedClean;

            // 3) Daño a Stamina (HP real) y Estabilidad
            $isCorruptStab = in_array($battle->modifier_code, ['corrupt_burst', 'supreme_var'], true);
            $baseStabDmg = 18 * $stadiumMult * ($isCorruptStab ? 1.30 : 1.0);
            if ($battle->modifier_code === 'fortress_defense' && ((int) ($pBey['bout_exchanges'] ?? 0)) === 0) {
                $baseStabDmg *= max(0.4, 1.0 - $fortressReduction);
            }

            $dmgToEnemyStab = $baseStabDmg * ($pRollPower / max(1.0, $eRollPower));
            $dmgToPlayerStab = $baseStabDmg * ($eRollPower / max(1.0, $pRollPower));
            if ($battle->modifier_code === 'overdrive_burst') {
                $dmgToEnemyStab += 10;
            }

            if ($enemyMove === 'center_guard' && $playerMove !== 'xtreme_dash' && $playerMove !== 'signature_move') {
                $dmgToEnemyStab *= (1.0 - $guardReduction);
            }
            if ($playerMove === 'center_guard' && $enemyMove !== 'xtreme_dash' && $enemyMove !== 'signature_move') {
                $effGuard = min(0.90, $guardReduction + ($pPassive === 'iron_guard' ? $passivePct : 0.0));
                $dmgToPlayerStab *= (1.0 - $effGuard);
            }

            // Daño en HP de Stamina proporcional a potencia y nivel (un golpe de NV.100 barre a un Bey NV.1)
            $pBaseHpHit = (24 + ($pEffBeyLvl * 2.1)) * $pBladerMult * ($pRollPower / max(1.0, $eRollPower));
            $eBaseHpHit = (24 + ($eBeyLvl * 2.1)) * $eBladerMult * ($eRollPower / max(1.0, $pRollPower));
            if ($battle->modifier_code === 'fortress_defense' && ((int) ($pBey['bout_exchanges'] ?? 0)) === 0) {
                $pBaseHpHit *= max(0.4, 1.0 - $fortressReduction);
                $eBaseHpHit *= max(0.4, 1.0 - $fortressReduction);
            }

            if ($playerWonClash) {
                $dmgToPlayerStab *= 0.55;
                $dmgToEnemyStab *= ($critLandedClean ? 1.40 : ($defenseHeld ? 0.85 : 1.15));
                $dmgToEnemyHp = (int) max(8, round($pBaseHpHit * ($critLandedClean ? 1.38 : ($defenseHeld ? 0.80 : 1.12))));
                $dmgToPlayerHp = (int) max(4, round($eBaseHpHit * 0.42));
            } else {
                $dmgToEnemyStab *= 0.55;
                $dmgToPlayerStab *= ($critLandedClean ? 1.40 : ($defenseHeld ? 0.85 : 1.15));
                $dmgToPlayerHp = (int) max(8, round($eBaseHpHit * ($critLandedClean ? 1.38 : ($defenseHeld ? 0.80 : 1.12))));
                $dmgToEnemyHp = (int) max(4, round($pBaseHpHit * 0.42));
            }

            $xtremeCostPct = $battle->modifier_code === 'corrupt_rail'
                ? 0.14
                : ($battle->modifier_code === 'hot_rail' ? 0.10 : 0.06);
            if ($playerMove === 'xtreme_dash') {
                $dmgToPlayerHp += (int) round($pBey['max_stamina'] * $xtremeCostPct);
            }
            if ($enemyMove === 'xtreme_dash') {
                $dmgToEnemyHp += (int) round($eBey['max_stamina'] * $xtremeCostPct);
            }
            if ($battle->modifier_code === 'levante_wind' && $playerMove === 'center_guard') {
                $dmgToPlayerHp += (int) round($pBey['max_stamina'] * 0.06);
            }
            if ($battle->modifier_code === 'levante_wind' && $enemyMove === 'center_guard') {
                $dmgToEnemyHp += (int) round($eBey['max_stamina'] * 0.06);
            }
            if ($playerMove === 'center_guard' && $enemyMove === 'counter_rebound') {
                $dmgToEnemyHp += (int) round($eBey['max_stamina'] * 0.12);
            } elseif ($enemyMove === 'center_guard' && $playerMove === 'counter_rebound') {
                $dmgToPlayerHp += (int) round($pBey['max_stamina'] * 0.12);
            }
            if ($pPassive === 'endurance_core') {
                $dmgToPlayerHp = (int) round($dmgToPlayerHp * 0.82);
            }

            $pBey['stamina'] = max(0, (int) $pBey['stamina'] - $dmgToPlayerHp);
            $eBey['stamina'] = max(0, (int) $eBey['stamina'] - $dmgToEnemyHp);
            $pBey['rpm'] = min(100, (int) round(($pBey['stamina'] / max(1, (int) $pBey['max_stamina'])) * 100));
            $eBey['rpm'] = min(100, (int) round(($eBey['stamina'] / max(1, (int) $eBey['max_stamina'])) * 100));
            $pBey['stability'] = max(0, (int) round($pBey['stability'] - $dmgToPlayerStab));
            $eBey['stability'] = max(0, (int) round($eBey['stability'] - $dmgToEnemyStab));
            $pBey['bout_exchanges'] = ((int) ($pBey['bout_exchanges'] ?? 0)) + 1;

            // Ganancia de Hype configurable + Bono de Nivel de Blader
            $pBladerHypeStep = min(18, (int) floor(($pBladerLevel - 1) * 0.30));
            if ($playerMove !== 'signature_move') {
                $pHypeGain = $hypeGainBase + $pBladerHypeStep + ($triangle === 1 ? 14 : 0) + ($battle->modifier_code === 'hot_rail' && $playerMove === 'xtreme_dash' ? 15 : 0);
                $pBey['hype'] = min(100, (int) $pBey['hype'] + $pHypeGain);
            }
            if ($enemyMove !== 'signature_move') {
                $eHypeGain = max(10, $hypeGainBase - 2) + ($triangle === -1 ? 14 : 0);
                $eBey['hype'] = min(100, (int) $eBey['hype'] + $eHypeGain);
            }

            // 4) Determinar si ocurre un Final Oficial (Cadena: Colapso -> Crítico no defendido -> Fin de intercambios)
            $finishEval = $this->evaluateBoutFinish(
                $pBey,
                $eBey,
                $playerMove,
                $enemyMove,
                $playerWonClash,
                $stadiumKey,
                $battle->modifier_code,
                $critLandedClean,
                $defenseHeld
            );

            $pointScored = $finishEval['point_scored'];
            $roundWinner = $finishEval['winner']; // 'player' | 'enemy' | null
            $finishType = $finishEval['finish_type']; // 'spin' | 'over' | 'burst' | 'xtreme' | null
            $finishReason = $finishEval['reason'] ?? null;
            $pointsAwarded = $pointScored ? ($pointsMap[$finishType] ?? 1) : 0;
            if ($pointScored && $battle->modifier_code === 'fortress_defense' && $finishType === 'spin') {
                $pointsAwarded = 2;
            }

            if ($pointScored) {
                if ($roundWinner === 'player') {
                    $battle->player_score += $pointsAwarded;
                } else {
                    $battle->enemy_score += $pointsAwarded;
                }
            }

            // Guardar cambios en los slots actuales antes de posible rotación
            $pTeam[$pIdx] = $pBey;
            $eSlots[$eIdx] = $eBey;
            $eMeta['last_enemy_move'] = $enemyMove;

            $rivalReaction = $this->buildRivalReaction(
                $eMeta,
                $pointScored,
                $roundWinner,
                $finishType,
                $triangle,
                $battle->player_score,
                $battle->enemy_score
            );

            $narrative = $this->buildClashNarrative(
                $pBey['combo']['label'],
                $eBey['combo']['label'],
                $playerMove,
                $enemyMove,
                $triangle,
                $pointScored,
                $roundWinner,
                $finishType,
                $pointsAwarded
            );

            $roundEvent = [
                'round'            => (int) $battle->round_number,
                'applied_launch'   => $appliedLaunch,
                'player_bey'       => $pBey['combo']['label'],
                'enemy_bey'        => $eBey['combo']['label'],
                'player_orbit'     => $pBey['orbit_style'],
                'enemy_orbit'      => $eBey['orbit_style'],
                'player_move'      => $playerMove,
                'enemy_move'       => $enemyMove,
                'triangle'         => $triangle, // 1 = ventaja jugador, -1 = ventaja rival, 0 = neutro
                'type_advantage'   => $typeAdv,
                'critical_hit'     => $criticalHit,
                'clash_winner'     => $playerWonClash ? 'player' : 'enemy',
                'telemetry_before' => ['player' => $pBefore, 'enemy' => $eBefore],
                'telemetry_after'  => [
                    'player' => [
                        'rpm'         => $pBey['rpm'],
                        'stability'   => $pBey['stability'],
                        'hype'        => $pBey['hype'],
                        'stamina'     => $pBey['stamina'],
                        'max_stamina' => $pBey['max_stamina'],
                    ],
                    'enemy'  => [
                        'rpm'         => $eBey['rpm'],
                        'stability'   => $eBey['stability'],
                        'hype'        => $eBey['hype'],
                        'stamina'     => $eBey['stamina'],
                        'max_stamina' => $eBey['max_stamina'],
                    ],
                ],
                'breakdown'        => [
                    'clash_winner'        => $playerWonClash ? 'player' : 'enemy',
                    'clash_reason'        => $clashReason,
                    'player_move'         => $playerMove,
                    'enemy_move'          => $enemyMove,
                    'dmg_to_enemy_hp'     => $dmgToEnemyHp,
                    'dmg_to_player_hp'    => $dmgToPlayerHp,
                    'player_stamina'      => $pBey['stamina'],
                    'player_max_stamina'  => $pBey['max_stamina'],
                    'enemy_stamina'       => $eBey['stamina'],
                    'enemy_max_stamina'   => $eBey['max_stamina'],
                    'crit_chance'         => $critChance,
                    'crit_triggered'      => $critTriggered,
                    'defense_checked'     => $defChecked,
                    'defense_chance'      => $defChance,
                    'defense_held'        => $defenseHeld,
                    'finish_reason'       => $finishReason,
                    'player_secret_combo' => $pSecret ? ['code' => $pSecret['code'], 'name' => $pSecret['name']] : null,
                    'enemy_secret_combo'  => $eSecret ? ['code' => $eSecret['code'], 'name' => $eSecret['name']] : null,
                    'player_blader_level' => $pBladerLevel,
                    'enemy_blader_level'  => $eBladerLevel,
                ],
                'point_scored'     => $pointScored,
                'round_winner'     => $roundWinner,
                'finish_type'      => $finishType,
                'points_awarded'   => $pointsAwarded,
                'player_score'     => (int) $battle->player_score,
                'enemy_score'      => (int) $battle->enemy_score,
                'rival_reaction'   => $rivalReaction,
                'narrative'        => $narrative,
            ];

            // ¿Terminó la partida a 4 puntos?
            $rewardsPayload = null;
            $milestoneUnlocked = null;

            if ($battle->player_score >= $ptsToWin || $battle->enemy_score >= $ptsToWin) {
                $victory = $battle->player_score >= $battle->enemy_score;
                $battle->status = $victory ? 'won' : 'lost';

                $settlement = $this->settleFinishedBattle($profile, $battle, $pTeam, $eData, $victory);
                $rewardsPayload = $settlement['rewards'];
                $milestoneUnlocked = $settlement['milestone'];
            } elseif ($pointScored) {
                // Rotación 3on3 al siguiente Bey de cada equipo y solicitar nuevo lanzamiento Go Shoot!
                $nextPIdx = ($pIdx + 1) % count($pTeam);
                $nextEIdx = ($eIdx + 1) % count($eSlots);

                // Restaurar Stamina/RPM/Estabilidad fresca del siguiente titular para el nuevo asalto (conservando su Hype acumulado)
                $pTeam[$nextPIdx]['stamina'] = $pTeam[$nextPIdx]['max_stamina'] ?? 100;
                $pTeam[$nextPIdx]['rpm'] = $pTeam[$nextPIdx]['max_rpm'];
                $pTeam[$nextPIdx]['stability'] = $pTeam[$nextPIdx]['max_stability'];
                $pTeam[$nextPIdx]['bout_exchanges'] = 0;
                $pTeam[$nextPIdx]['needs_launch'] = true;

                $eSlots[$nextEIdx]['stamina'] = $eSlots[$nextEIdx]['max_stamina'] ?? 100;
                $eSlots[$nextEIdx]['rpm'] = $eSlots[$nextEIdx]['max_rpm'];
                $eSlots[$nextEIdx]['stability'] = $eSlots[$nextEIdx]['max_stability'];

                $battle->active_player_idx = $nextPIdx;
                $battle->active_enemy_idx = $nextEIdx;
                $battle->last_player_move = null; // Nuevo asalto reinicia restricción de repetición
                $eMeta['last_enemy_move'] = null;
            } else {
                $battle->last_player_move = $playerMove;
            }

            $eData['slots'] = $eSlots;
            $eData['meta'] = $eMeta;
            if ($rewardsPayload) {
                $eData['meta']['settlement'] = $rewardsPayload;
                $eData['meta']['milestone'] = $milestoneUnlocked;
            }

            $log = (array) ($battle->battle_log_json ?? []);
            $log[] = $roundEvent;

            $battle->round_number = ((int) $battle->round_number) + 1;
            $battle->player_team_json = $pTeam;
            $battle->enemy_team_json = $eData;
            $battle->battle_log_json = array_slice($log, -25);
            $battle->save();

            $payload = $this->formatBattlePayload($battle);
            $payload['last_round'] = $roundEvent;
            $payload['rewards'] = $rewardsPayload;
            $payload['milestone'] = $milestoneUnlocked;

            return $payload;
        });
    }

    /**
     * POST /api/rpg/battle/auto
     * Simula y resuelve el combate completo DEL TIRÓN en el servidor en una sola llamada,
     * aplicando exactamente los mismos modificadores, triángulo táctico, mejoras y recompensas.
     */
    public function autoResolveNewBattle(
        RpgProfile $profile,
        array $playerRecruitOrder,
        array $enemyEncounter,
        string $battleKind = 'park',
        string $stadium = 'street',
        ?string $modifierCode = null,
        bool $isTournament = false,
        int $tournamentRound = 1
    ): array {
        $initialLaunch = random_int(1, 100) <= 35 ? 'perfect' : 'good';

        $state = $this->startBattle(
            $profile,
            $playerRecruitOrder,
            $enemyEncounter,
            $battleKind,
            $stadium,
            $initialLaunch,
            $modifierCode,
            $isTournament,
            $tournamentRound
        );

        return $this->autoFinishActiveBattle($profile, (int) $state['id']);
    }

    /**
     * POST /api/rpg/battle/{id}/auto
     * Termina instantáneamente ("del tirón") un combate activo en curso hasta que un bando llega a 4 puntos.
     */
    public function autoFinishActiveBattle(RpgProfile $profile, int $battleId): array
    {
        $battlePayload = $this->formatBattlePayload(
            RpgActiveBattle::where('id', $battleId)
                ->where('user_id', $profile->user_id)
                ->firstOrFail()
        );

        $guard = 0;
        while ($battlePayload['status'] === 'active' && $guard < 30) {
            $guard++;
            $move = $this->chooseAutoPlayerMove($battlePayload);
            $launch = !empty($battlePayload['needs_launch'])
                ? (random_int(1, 100) <= 35 ? 'perfect' : 'good')
                : null;

            $battlePayload = $this->playRound($profile, $battleId, $move, $launch);
        }

        return $battlePayload;
    }

    /**
     * IA táctica del jugador cuando elige resolver el combate en modo Automático ("del tirón").
     */
    protected function chooseAutoPlayerMove(array $battlePayload): string
    {
        $blocked = (array) ($battlePayload['blocked_moves'] ?? []);
        $activePlayer = (array) ($battlePayload['active_player'] ?? []);
        $activeEnemy = (array) ($battlePayload['active_enemy'] ?? []);

        if (empty($blocked['signature_move']) && ((int) ($activePlayer['hype'] ?? 0)) >= 100) {
            return 'signature_move';
        }

        $enemyType = $activeEnemy['type'] ?? 'balance';
        $preferred = match ($enemyType) {
            'attack'  => ['counter_rebound', 'center_guard', 'xtreme_dash'],
            'stamina', 'defense' => ['xtreme_dash', 'counter_rebound', 'center_guard'],
            default   => ['xtreme_dash', 'counter_rebound', 'center_guard'],
        };

        foreach ($preferred as $move) {
            if (empty($blocked[$move])) {
                return $move;
            }
        }

        return 'center_guard';
    }

    /**
     * IA Rival Inteligente: evalúa su arquetipo, hype disponible, marcador (remontada agresiva si pierde 0-2 / 0-3)
     * y respeta no_repeat_move.
     */
    protected function chooseEnemyMove(
        array $eBey,
        int $playerScore,
        int $enemyScore,
        string $modifierCode,
        ?string $lastEnemyMove
    ): string {
        if (((int) ($eBey['hype'] ?? 0)) >= 100 && random_int(1, 100) <= 82) {
            if (!in_array($modifierCode, ['no_repeat_move', 'supreme_var'], true) || $lastEnemyMove !== 'signature_move') {
                return 'signature_move';
            }
        }

        $weights = match ($eBey['type'] ?? 'balance') {
            'attack'  => ['xtreme_dash' => 52, 'counter_rebound' => 28, 'center_guard' => 20],
            'defense' => ['center_guard' => 42, 'counter_rebound' => 42, 'xtreme_dash' => 16],
            'stamina' => ['center_guard' => 54, 'counter_rebound' => 30, 'xtreme_dash' => 16],
            default   => ['xtreme_dash' => 34, 'center_guard' => 33, 'counter_rebound' => 33],
        };

        // Si va perdiendo (especialmente 0-2 o 0-3), juega mucho más agresivo buscando Xtreme/Over Finish
        $deficit = $playerScore - $enemyScore;
        if ($deficit >= 2) {
            $weights['xtreme_dash'] += 35;
            $weights['counter_rebound'] += 15;
            $weights['center_guard'] = max(5, $weights['center_guard'] - 20);
        } elseif ((int) ($eBey['stability'] ?? 100) <= 32) {
            // Si está al borde del Burst, intenta protegerse o contraatacar
            $weights['center_guard'] += 20;
            $weights['counter_rebound'] += 15;
        }

        if (in_array($modifierCode, ['no_repeat_move', 'supreme_var'], true) && $lastEnemyMove) {
            unset($weights[$lastEnemyMove]);
        }

        $total = array_sum($weights);
        $roll = random_int(1, max(1, $total));
        $acc = 0;
        foreach ($weights as $move => $w) {
            $acc += $w;
            if ($roll <= $acc) {
                return $move;
            }
        }

        return 'xtreme_dash';
    }

    /**
     * Triángulo de maniobras:
     * counter_rebound vence a xtreme_dash | xtreme_dash rompe center_guard | center_guard desgasta counter_rebound.
     */
    protected function evaluateMoveTriangle(string $pMove, string $eMove): int
    {
        if ($pMove === $eMove) return 0;
        if ($pMove === 'signature_move' && $eMove !== 'signature_move') return 1;
        if ($eMove === 'signature_move' && $pMove !== 'signature_move') return -1;

        $beats = [
            'counter_rebound' => 'xtreme_dash',
            'xtreme_dash'     => 'center_guard',
            'center_guard'    => 'counter_rebound',
        ];

        if (($beats[$pMove] ?? null) === $eMove) return 1;
        if (($beats[$eMove] ?? null) === $pMove) return -1;

        return 0;
    }

    /**
     * Determina si este intercambio produce un Final Oficial (spin, over, burst, xtreme) o si ambos Beys siguen girando.
     */
    protected function evaluateBoutFinish(
        array $pBey,
        array $eBey,
        string $pMove,
        string $eMove,
        bool $playerWonClash,
        string $stadiumKey,
        string $modifierCode,
        bool $critLandedClean = false,
        bool $defenseHeld = false
    ): array {
        // 1. Burst Finish directo por colapso de estabilidad (<= 0)
        if ($pBey['stability'] <= 0 || $eBey['stability'] <= 0) {
            if ($pBey['stability'] <= 0 && $eBey['stability'] <= 0) {
                $winner = $playerWonClash ? 'player' : 'enemy';
            } else {
                $winner = ($eBey['stability'] <= 0) ? 'player' : 'enemy';
            }
            return [
                'point_scored' => true,
                'winner'       => $winner,
                'finish_type'  => 'burst',
                'reason'       => 'Estabilidad rota a 0% → ¡Burst Finish directo!',
            ];
        }

        // 2. Spin Finish directo por agotamiento de Stamina HP (<= 0)
        $pSta = (int) ($pBey['stamina'] ?? $pBey['rpm']);
        $eSta = (int) ($eBey['stamina'] ?? $eBey['rpm']);
        if ($pSta <= 0 || $eSta <= 0) {
            if ($pSta <= 0 && $eSta <= 0) {
                $winner = ($pBey['stability'] >= $eBey['stability']) ? 'player' : 'enemy';
            } else {
                $winner = ($eSta <= 0) ? 'player' : 'enemy';
            }
            return [
                'point_scored' => true,
                'winner'       => $winner,
                'finish_type'  => 'spin',
                'reason'       => 'Stamina HP agotada a 0 → ¡Spin Finish!',
            ];
        }

        // 3. Cadena Crítico -> Defensa rota -> Tirada de Final (Over / Burst / Xtreme)
        $winner = $playerWonClash ? 'player' : 'enemy';
        $winMove = $playerWonClash ? $pMove : $eMove;
        $loserStab = $playerWonClash ? $eBey['stability'] : $pBey['stability'];

        $shouldRollKo = $critLandedClean;
        if (!$shouldRollKo && !$defenseHeld && $loserStab <= 35 && in_array($winMove, ['xtreme_dash', 'signature_move'], true)) {
            $shouldRollKo = (random_int(1, 100) <= 45);
        }

        if ($shouldRollKo) {
            $wOver = max(1, $this->configService->getFloat('prob_over', 25));
            $burstModMult = $modifierCode === 'overdrive_burst'
                ? (1.0 + $this->configService->getFloat('clause_overdrive_burst_bonus', 0.35))
                : (in_array($modifierCode, ['corrupt_burst', 'supreme_var'], true) ? 1.5 : 1.0);
            $wBurst = max(1, $this->configService->getFloat('prob_burst', 18)) * $burstModMult;
            $wXtreme = max(1, $this->configService->getFloat('prob_xtreme', 12)) * (in_array($winMove, ['xtreme_dash', 'signature_move'], true) ? 1.85 : 0.8);
            if ($stadiumKey === 'xtreme') $wXtreme *= 1.25;
            if ($stadiumKey === 'corrupted') $wBurst *= 1.20;

            $sum = $wOver + $wBurst + $wXtreme;
            $r = (random_int(1, 1000) / 1000) * $sum;
            $finish = ($r <= $wXtreme) ? 'xtreme' : (($r <= $wXtreme + $wBurst) ? 'burst' : 'over');
            $finishLabel = strtoupper($finish) . ' FINISH';

            return [
                'point_scored' => true,
                'winner'       => $winner,
                'finish_type'  => $finish,
                'reason'       => "Golpe Crítico rompió la defensa → ¡{$finishLabel}!",
            ];
        }

        // 4. Límite configurable de intercambios por asalto: se decide por Stamina HP restante (Spin Finish)
        $maxExchanges = max(1, $this->configService->getInt('max_exchanges_per_bout', 3));
        if (((int) ($pBey['bout_exchanges'] ?? 0)) >= $maxExchanges) {
            $pEndurance = $pSta + ($pBey['stability'] * 0.45);
            $eEndurance = $eSta + ($eBey['stability'] * 0.45);
            $spinWinner = ($pEndurance >= $eEndurance) ? 'player' : 'enemy';

            return [
                'point_scored' => true,
                'winner'       => $spinWinner,
                'finish_type'  => 'spin',
                'reason'       => 'Fin de asalto: victoria por mayor Stamina HP restante.',
            ];
        }

        return [
            'point_scored' => false,
            'winner'       => null,
            'finish_type'  => null,
            'reason'       => $defenseHeld
                ? '¡Crítico bloqueado por la defensa! Ambos Beys siguen girando.'
                : 'Ambos Beys aguantan el choque y siguen girando.',
        ];
    }

    /**
     * Cierra el combate cuando alguien alcanza pts_to_win (4 pts), otorgando XP, monedas, chatarra,
     * desgaste de torneo e hitos/Sellos Reales en transacción.
     */
    protected function settleFinishedBattle(
        RpgProfile $profile,
        RpgActiveBattle $battle,
        array $pTeam,
        array $eData,
        bool $victory
    ): array {
        $eMeta = $eData['meta'];
        $enemyLevel = max(1, (int) ($eMeta['level'] ?? 1));
        $isTournament = !empty($eMeta['is_tournament']) || $battle->battle_kind === 'tournament';
        $stadiumKey = $battle->stadium_type === 'corrupt' ? 'corrupted' : $battle->stadium_type;

        $winCoinsBase = $this->configService->getInt('battle_win_coins_base', 60);
        $winXpBase = $this->configService->getInt('battle_win_xp_base', 45);
        $winScrapBase = $this->configService->getInt('battle_win_scrap_base', 8);
        $sealBonusCoins = $this->configService->getInt('tournament_seal_bonus_coins', 300);

        $baseCoins = (int) ($eMeta['reward_coins'] ?? ($winCoinsBase + $enemyLevel * 12));
        $coinsGained = $victory ? $baseCoins : (int) floor($baseCoins * 0.25);
        $xpGained = $victory ? ($winXpBase + ($enemyLevel * 15) + ($isTournament ? 30 : 0)) : (15 + ($enemyLevel * 4));
        $scrapGained = $victory ? ($winScrapBase + ($stadiumKey === 'corrupted' ? 6 : 0)) : 2;
        $integrityWear = $isTournament ? $this->configService->getInt('tournament_integrity_wear', 12) : 0;

        /** @var RpgProfile $lockedProfile */
        $lockedProfile = RpgProfile::where('id', $profile->id)->lockForUpdate()->firstOrFail();
        $levelCapBefore = $this->getLevelCapForSeals((int) $lockedProfile->seals);
        $xpPerLevel = max(25, $this->configService->getInt('xp_per_level', 100));
        $maxXpForCap = max(0, ($levelCapBefore - 1) * $xpPerLevel);
        $xpApplied = ($lockedProfile->xp_total >= $maxXpForCap)
            ? 0
            : min($xpGained, max(0, $maxXpForCap - (int) $lockedProfile->xp_total));

        $lockedProfile->coins += $coinsGained;
        $lockedProfile->scrap += $scrapGained;
        $lockedProfile->xp_total += $xpApplied;

        $milestone = null;
        if ($victory) {
            if (!empty($eMeta['bounty_key'])) {
                $bKey = (string) $eMeta['bounty_key'];
                $alreadyClaimed = RpgProgress::where('rpg_profile_id', $lockedProfile->id)->where('flag_key', $bKey)->exists();
                if (!$alreadyClaimed) {
                    RpgProgress::setFlag($lockedProfile->id, $bKey, 'true');
                    $contracts = (array) ($lockedProfile->contracts_json ?? []);
                    $contracts['standard'] = (int) ($contracts['standard'] ?? 0) + 1;
                    $lockedProfile->contracts_json = $contracts;
                    $milestone = '🎯 ¡CONTRATO SE BUSCA COMPLETADO! Has recibido +1 Contrato Estándar adicional.';
                }
            }
            if (!empty($eMeta['featured_id'])) {
                RpgProgress::setFlag($lockedProfile->id, 'defeated_featured_' . $eMeta['featured_id'], 'true');
            }
            if (($eMeta['npc_type'] ?? null) === 'park_boss' && str_starts_with((string) $lockedProfile->map_id, 'jerez_')) {
                RpgProgress::setFlag($lockedProfile->id, 'boss_jerez_parque_defeated', 'true');
                $milestone = '¡Has derrotado al Jefe del Jardín Escénico El Atillo! El Estadio Real de Jerez te espera.';
            }
            if (($eMeta['avatar_seed'] ?? '') === 'aberracion_vex') {
                RpgProgress::setFlag($lockedProfile->id, 'aberracion_vex_defeated', 'true');
                $milestone = '¡Hiciste retroceder al desconocido de la Frontera Norte! El Portón hacia Sevilla queda despejado.';
            }
            if (($eMeta['avatar_seed'] ?? '') === 'sevilla_dani_rival') {
                RpgProgress::setFlag($lockedProfile->id, 'sevilla_dani_duel_done', 'true');
                $milestone = '⚔️ Has superado el duelo contra Dani en Sevilla. Sigue investigando el Espacio Qanat.';
            }
            if (($eMeta['avatar_seed'] ?? '') === 'sevilla_pibe_calavera' || (($eMeta['npc_type'] ?? null) === 'park_boss' && str_starts_with((string) $lockedProfile->map_id, 'sevilla_'))) {
                RpgProgress::setFlag($lockedProfile->id, 'sevilla_pibe_defeated', 'true');
                if ($lockedProfile->seals < 2) {
                    $lockedProfile->seals = 2;
                    $lockedProfile->coins += $sealBonusCoins;
                    $coinsGained += $sealBonusCoins;
                    $milestone = "💀🏆 ¡HAS DERROTADO A EL PIBE CALAVERA! Obtienes el 2º Sello (Sello de Sevilla, tope NV.35) y +{$sealBonusCoins} monedas.";
                } else {
                    $milestone = '💀 ¡Has vuelto a demostrar tu nivel frente a El Pibe Calavera!';
                }
            }
            if (($eMeta['avatar_seed'] ?? '') === 'cordoba_califa') {
                RpgProgress::setFlag($lockedProfile->id, 'cordoba_califa_defeated', 'true');
                $milestone = '🏰 ¡Has superado El Muro del Califa! El paso de montaña hacia Granada queda abierto.';
            }
            if (($eMeta['avatar_seed'] ?? '') === 'granada_dani_corrupt') {
                RpgProgress::setFlag($lockedProfile->id, 'granada_dani_rescued', 'true');
                $milestone = '💥 ¡El Núcleo Corrupto se ha hecho añicos! Dani vuelve en sí y revela el carguero en Málaga.';
            }
            if (str_starts_with((string) $lockedProfile->map_id, 'malaga_') && RpgProgress::where('rpg_profile_id', $lockedProfile->id)->where('flag_key', 'granada_dani_rescued')->exists()) {
                $prevMalWins = (int) (RpgProgress::where('rpg_profile_id', $lockedProfile->id)->where('flag_key', 'malaga_wins_after_dani')->value('flag_value') ?? 0);
                RpgProgress::setFlag($lockedProfile->id, 'malaga_wins_after_dani', (string) ($prevMalWins + 1));
            }
            if (($eMeta['avatar_seed'] ?? '') === 'malaga_malva_cmd') {
                RpgProgress::setFlag($lockedProfile->id, 'malaga_malva_defeated', 'true');
                if ($lockedProfile->seals < 3) {
                    $lockedProfile->seals = 3;
                    $lockedProfile->coins += ($sealBonusCoins + 150);
                    $coinsGained += ($sealBonusCoins + 150);
                    $milestone = '⚓🏆 ¡COMANDANTE MALVA DERROTADA! Liberas a los bladers de Sevilla y obtienes el 3er Sello (Tope NV.50) + Autorización Aérea a Madrid.';
                } else {
                    $milestone = '⚓ ¡Has vuelto a derrotar a la Comandante Malva en la Dársena Oeste!';
                }
            }
            if (($eMeta['avatar_seed'] ?? '') === 'madrid_high_auditor') {
                RpgProgress::setFlag($lockedProfile->id, 'madrid_auditor_defeated', 'true');
                $milestone = '👁️ ¡HAS DERROTADO AL ALTO AUDITOR! Huye hacia Barcelona (Pabellón Cero) para intentar borrar los servidores.';
            }
            if (($eMeta['avatar_seed'] ?? '') === 'bcn_vex_final') {
                RpgProgress::setFlag($lockedProfile->id, 'bcn_pabellon_cleared', 'true');
                $milestone = '🛡️ ¡Pabellón Cero liberado! La Jueza Montjuïc proyectará la grabación original del VAR de Barcelona.';
            }
            if (($eMeta['avatar_seed'] ?? '') === 'bcn_dani_redeemed') {
                RpgProgress::setFlag($lockedProfile->id, 'bcn_epilogue_completed', 'true');
                $lockedProfile->title_badge = 'Maestro de las Murallas';
                if ($lockedProfile->seals < 4) {
                    $lockedProfile->seals = 4;
                    $lockedProfile->coins += ($sealBonusCoins * 2);
                    $coinsGained += ($sealBonusCoins * 2);
                }
                $milestone = '👑 ¡GRAN CAMPEÓN DEL REINO SBBL! Has recibido el título permanente "Maestro de las Murallas".';
            }
            if ($isTournament) {
                $bracket = session('rpg_active_bracket');
                if (!$bracket) {
                    $savedBracketRow = RpgProgress::where('rpg_profile_id', $lockedProfile->id)->where('flag_key', 'active_tournament_bracket')->first();
                    $bracket = $savedBracketRow ? $savedBracketRow->decoded_value : null;
                }
                $totalRounds = (int) ($bracket['rounds'] ?? 3);
                $currRound = (int) ($eMeta['tournament_round'] ?? 1);
                $mapStr = (string) $lockedProfile->map_id;
                $isSevillaTourney = str_starts_with($mapStr, 'sevilla_');
                $isMalagaTourney = str_starts_with($mapStr, 'malaga_');
                $isMadridTourney = str_starts_with($mapStr, 'madrid_');
                if ($currRound >= $totalRounds) {
                    if ($isMadridTourney) {
                        $madBonus = (int) round($sealBonusCoins * 1.2);
                        $lockedProfile->coins += $madBonus;
                        $coinsGained += $madBonus;
                        RpgProgress::setFlag($lockedProfile->id, 'madrid_tournament_champion', 'true');
                        $milestone = "🏟️🏆 ¡FINALISTA DEL GRAN NACIONAL DE MADRID! (+{$madBonus} monedas). La Silueta Oscura desciende a la arena...";
                    } elseif ($isMalagaTourney) {
                        $malBonus = (int) round($sealBonusCoins * 0.9);
                        $lockedProfile->coins += $malBonus;
                        $coinsGained += $malBonus;
                        RpgProgress::setFlag($lockedProfile->id, 'malaga_tournament_champion', 'true');
                        $milestone = "🌊🏆 ¡CAMPEÓN DE LA COSTA DEL SOL! (+{$malBonus} monedas). Capitán Levante da luz verde al asalto en la Dársena Oeste.";
                    } elseif ($isSevillaTourney) {
                        $sevBonus = (int) round($sealBonusCoins * 0.8);
                        $lockedProfile->coins += $sevBonus;
                        $coinsGained += $sevBonus;
                        RpgProgress::setFlag($lockedProfile->id, 'sevilla_tournament_champion', 'true');
                        $milestone = "🏆 ¡CAMPEÓN DEL REGIONAL DE SEVILLA (ESPACIO QANAT)! (+{$sevBonus} monedas). Ya puedes retar a El Pibe Calavera en su Sede.";
                    } elseif ($lockedProfile->seals < 1) {
                        $lockedProfile->seals = 1;
                        $lockedProfile->coins += $sealBonusCoins;
                        $coinsGained += $sealBonusCoins;
                        $milestone = "🏆 ¡CAMPEÓN DEL ESTADIO REAL! Has obtenido el Sello Real de Jerez (+{$sealBonusCoins} monedas).";
                        RpgProgress::setFlag($lockedProfile->id, 'jerez_tournament_champion', 'true');
                    } else {
                        $halfBonus = (int) round($sealBonusCoins * 0.5);
                        $lockedProfile->coins += $halfBonus;
                        $coinsGained += $halfBonus;
                        $milestone = "🏆 ¡Has defendido tu título en el Estadio Real de Jerez! (+{$halfBonus} monedas).";
                        RpgProgress::setFlag($lockedProfile->id, 'jerez_tournament_champion', 'true');
                    }
                    RpgProgress::where('rpg_profile_id', $lockedProfile->id)->where('flag_key', 'active_tournament_bracket')->delete();
                    session()->forget('rpg_active_bracket');
                } elseif (is_array($bracket)) {
                    // Persistir avance de ronda para que recargar la página restaure el cuadro del torneo
                    $bracket['current_round'] = $currRound + 1;
                    RpgProgress::setFlag($lockedProfile->id, 'active_tournament_bracket', $bracket);
                    session(['rpg_active_bracket' => $bracket]);
                }
            }
        } elseif ($isTournament) {
            RpgProgress::where('rpg_profile_id', $lockedProfile->id)->where('flag_key', 'active_tournament_bracket')->delete();
            session()->forget('rpg_active_bracket');
        }

        $nationalMode = $eMeta['national_mode'] ?? null;
        if ($nationalMode === 'free' && $victory) {
            $prevNat = (int) (RpgProgress::where('rpg_profile_id', $lockedProfile->id)->where('flag_key', 'national_free_wins')->value('flag_value') ?? 0);
            RpgProgress::setFlag($lockedProfile->id, 'national_free_wins', (string) ($prevNat + 1));
            $milestone = '🇪🇸 ¡VICTORIA EN EL CIRCUITO NACIONAL! Victorias acumuladas: ' . ($prevNat + 1);
        } elseif ($nationalMode === 'draft') {
            if ($victory) {
                $prevStreak = (int) (RpgProgress::where('rpg_profile_id', $lockedProfile->id)->where('flag_key', 'national_draft_streak')->value('flag_value') ?? 0);
                $newStreak = $prevStreak + 1;
                $bestStreak = (int) (RpgProgress::where('rpg_profile_id', $lockedProfile->id)->where('flag_key', 'national_draft_best_streak')->value('flag_value') ?? 0);
                RpgProgress::setFlag($lockedProfile->id, 'national_draft_streak', (string) $newStreak);
                if ($newStreak > $bestStreak) {
                    RpgProgress::setFlag($lockedProfile->id, 'national_draft_best_streak', (string) $newStreak);
                }
                $bonus = $this->configService->getInt('national_draft_round_bonus', 15);
                $milestone = "🧮 ¡RACHA DE DRAFT x{$newStreak}! Tu presupuesto sube +{$bonus} pts para el próximo combate.";
            } else {
                RpgProgress::setFlag($lockedProfile->id, 'national_draft_streak', '0');
            }
        }

        $lockedProfile->save();

        // Actualizar nivel, XP y desgaste de integridad de los reclutas participantes (solo si no es Draft)
        $levelCap = $this->getLevelCapForSeals((int) $lockedProfile->seals);
        $recruitIds = array_values(array_filter(array_column($pTeam, 'recruit_id')));

        $recruits = !empty($recruitIds)
            ? RpgRecruit::where('rpg_profile_id', $lockedProfile->id)->whereIn('id', $recruitIds)->lockForUpdate()->get()
            : collect();

        foreach ($recruits as $rec) {
            if ($integrityWear > 0) {
                $rec->integrity = max(0, (int) $rec->integrity - $integrityWear);
            }
            if ($rec->level >= $levelCapBefore) {
                // En el tope de nivel del acto actual no acumula XP sobrante
                $rec->xp = 0;
            } else {
                $rec->xp += $xpGained;
                while ($rec->level < $levelCapBefore && $rec->xp >= ($rec->level * 100)) {
                    $rec->xp -= ($rec->level * 100);
                    $rec->level += 1;
                }
                if ($rec->level >= $levelCapBefore) {
                    $rec->xp = 0;
                }
            }
            $rec->save();
        }

        $statKey = $victory ? 'battles_won' : 'battles_lost';
        $prevCount = (int) (RpgProgress::where('rpg_profile_id', $lockedProfile->id)->where('flag_key', $statKey)->value('flag_value') ?? 0);
        RpgProgress::setFlag($lockedProfile->id, $statKey, (string) ($prevCount + 1));

        RpgProgress::setFlag($lockedProfile->id, 'last_battle_summary', [
            'victory'       => $victory,
            'player_score'  => $battle->player_score,
            'enemy_score'   => $battle->enemy_score,
            'stadium'       => $stadiumKey,
            'modifier'      => $battle->modifier_code,
            'is_tournament' => $isTournament,
            'opponent'      => $eMeta['display_name'] ?? 'Rival',
            'at'            => now()->toIso8601String(),
        ]);

        // Guardar rival derrotado en sesión para permitir reclutamiento inmediato con contratos
        session(['rpg_last_defeated_rival' => $victory ? ($eData['raw_encounter'] ?? null) : null]);

        if ($milestone) {
            $milestone = $this->configService->resolveStoryText($milestone);
        }

        return [
            'rewards' => [
                'victory'        => $victory,
                'xp'             => $xpApplied,
                'xp_capped'      => ($xpApplied === 0 && $xpGained > 0),
                'coins'          => $coinsGained,
                'scrap'          => $scrapGained,
                'integrity_wear' => $integrityWear,
                'dialogue'       => $victory ? ($eMeta['dialogue_win'] ?? '¡Gran victoria!') : ($eMeta['dialogue_lose'] ?? '¡Has sido derrotado!'),
            ],
            'milestone' => $milestone,
        ];
    }

    protected function applyLaunchToSlot(array $slot, string $quality, ?int $launchAccuracy = null, int $bladerLevel = 1): array
    {
        $perfectBonus = $this->configService->getFloat('perfect_launch_bonus', 0.18);
        $extraHype = (($slot['passive_code'] ?? '') === 'precision_launch') ? 10 : 0;

        // Maestría por nivel de forja de piezas (+0..+45), nivel del Bey y Nivel de Blader
        $upgradeTotal = (int) ($slot['upgrade_total'] ?? 0);
        $beyLevel = max(1, (int) ($slot['level'] ?? 1));
        $masteryHypeBonus = min(45, ($upgradeTotal * 2) + min(15, ($beyLevel - 1) * 2));
        $bladerHypeBonus = min(25, (int) floor(max(0, $bladerLevel - 1) * 0.35));

        $acc = $launchAccuracy !== null
            ? max(0, min(100, $launchAccuracy))
            : ($quality === 'perfect' ? 100 : ($quality === 'good' ? 86 : 65));

        $maxStamina = (int) ($slot['max_stamina'] ?? 100);

        if ($quality === 'perfect' || $acc >= 90) {
            $overdrivePct = min(18, (int) floor(max(0, $bladerLevel - 1) * 0.25));
            $startRatio = 1.0 + ($overdrivePct / 100);
            $slot['stamina'] = (int) round($maxStamina * $startRatio);
            $slot['rpm'] = 100;
            $slot['stability'] = min(100, (int) round($slot['max_stability'] * 1.08));
            $slot['hype'] = min(100, ((int) $slot['hype']) + 28 + $extraHype + $masteryHypeBonus + $bladerHypeBonus);
            $slot['launch_buff'] = $perfectBonus;
            $slot['launch_pct'] = 100 + $overdrivePct;
            $quality = 'perfect';
        } elseif ($quality === 'good' || $acc >= 68) {
            $pct = (int) round(76 + (($acc - 68) / 22) * 23);
            $pct = max(76, min(99, $pct));
            $slot['stamina'] = max(20, (int) round($maxStamina * ($pct / 100)));
            $slot['rpm'] = min(100, (int) round(($slot['stamina'] / max(1, $maxStamina)) * 100));
            $slot['stability'] = $slot['max_stability'];
            $slot['hype'] = min(100, ((int) $slot['hype']) + 12 + $extraHype + (int) round(($masteryHypeBonus + $bladerHypeBonus) * 0.65));
            $slot['launch_buff'] = 0.04;
            $slot['launch_pct'] = $pct;
            $quality = 'good';
        } else {
            $pct = (int) round(55 + ($acc / 68) * 20);
            $pct = max(55, min(75, $pct));
            $slot['stamina'] = max(15, (int) round($maxStamina * ($pct / 100)));
            $slot['rpm'] = min(100, (int) round(($slot['stamina'] / max(1, $maxStamina)) * 100));
            $slot['stability'] = max(45, (int) round($slot['max_stability'] * 0.82));
            $slot['hype'] = min(100, ((int) $slot['hype']) + (int) round(($masteryHypeBonus + $bladerHypeBonus) * 0.35));
            $slot['launch_buff'] = -0.06;
            $slot['launch_pct'] = $pct;
            $quality = 'miss';
        }

        $slot['launch_quality'] = $quality;
        $slot['launch_accuracy'] = $acc;
        return $slot;
    }

    /**
     * Nivel de Blader real derivado de xp_total (progresión personal independiente del nivel de los Beys).
     */
    public function computeBladerLevel(RpgProfile $profile): int
    {
        $xpPerLevel = max(25, $this->configService->getInt('xp_per_level', 100));
        return max(1, (int) floor(((int) $profile->xp_total) / $xpPerLevel) + 1);
    }

    /**
     * Multiplicador de poder del Blader: hace que un Blader NV.100 sea muy superior a uno NV.1
     * incluso usando el mismo Bey (proyección real del jugador).
     */
    public function computeBladerPowerMultiplier(int $bladerLevel): float
    {
        $lvl = max(1, $bladerLevel);
        return 1.0 + (min(50, $lvl - 1) * 0.022) + (max(0, $lvl - 50) * 0.015);
    }

    /**
     * Detecta si la combinación Blade + Ratchet + Bit activa un Combo Secreto oficial.
     */
    public function detectSecretCombo(string $blade, string $ratchet, string $bit): ?array
    {
        $normBlade = preg_replace('/[^a-z0-9]/', '', strtolower($blade));
        $normRatchet = trim(strtolower($ratchet));
        $normBit = preg_replace('/[^a-z0-9]/', '', strtolower($bit));

        foreach (self::SECRET_COMBOS as $combo) {
            if (
                in_array($normBlade, $combo['blades'], true)
                && in_array($normRatchet, $combo['ratchets'], true)
                && in_array($normBit, $combo['bits'], true)
            ) {
                return [
                    'code'    => $combo['code'],
                    'name'    => $combo['name'],
                    'desc'    => $combo['desc'],
                    'bonuses' => $combo['bonuses'],
                ];
            }
        }

        return null;
    }

    protected function recordDiscoveredSecretCombos(int $profileId, array $codes): void
    {
        $existingRaw = RpgProgress::where('rpg_profile_id', $profileId)
            ->where('flag_key', 'discovered_secret_combos')
            ->value('flag_value');
        $decoded = json_decode((string) ($existingRaw ?? '[]'), true);
        $list = is_array($decoded) ? $decoded : [];
        $merged = array_values(array_unique(array_merge($list, $codes)));
        if (count($merged) !== count($list)) {
            RpgProgress::setFlag($profileId, 'discovered_secret_combos', $merged);
        }
    }

    protected function buildRivalReaction(
        array $eMeta,
        bool $pointScored,
        ?string $roundWinner,
        ?string $finishType,
        int $triangle,
        int $playerScore,
        int $enemyScore
    ): ?string {
        $name = $eMeta['display_name'] ?? 'Rival';
        if ($pointScored && $roundWinner === 'player') {
            if ($finishType === 'xtreme' || $finishType === 'burst') {
                return "¡¿Qué?! ¡Ese impacto ha hecho temblar todo el estadio!";
            }
            if ($playerScore >= 3 && $enemyScore < $playerScore) {
                return "¡No pienso caer aún! ¡Voy con todo al riel Xtreme!";
            }
            return "¡Tsk, buen punto! Pero esto aún no ha terminado.";
        }
        if ($pointScored && $roundWinner === 'enemy') {
            return $eMeta['battle_cry'] ?? "¡Así se compite en la SBBL!";
        }
        if ($triangle === 1) {
            return "¡Ha leído mi trayectoria de lleno!";
        }
        if ($triangle === -1) {
            return "¡Caíste directo en mi trampa táctica, {$name} domina el centro!";
        }

        return null;
    }

    protected function buildClashNarrative(
        string $pCombo,
        string $eCombo,
        string $pMove,
        string $eMove,
        int $triangle,
        bool $pointScored,
        ?string $winner,
        ?string $finishType,
        int $points
    ): string {
        $labels = [
            'xtreme_dash'     => 'Xtreme Dash',
            'center_guard'    => 'Guardia Central',
            'counter_rebound' => 'Contraataque',
            'signature_move'  => 'Técnica Firma',
        ];
        $pm = $labels[$pMove] ?? $pMove;
        $em = $labels[$eMove] ?? $eMove;

        $triTxt = $triangle === 1
            ? ' (¡Ventaja Táctica!)'
            : ($triangle === -1 ? ' (¡Interceptado por el rival!)' : '');

        if (!$pointScored) {
            return "{$pCombo} [{$pm}] choca contra {$eCombo} [{$em}]{$triTxt}. ¡Ambos Beys resisten en la arena!";
        }

        $finLabels = [
            'spin'   => 'SPIN FINISH',
            'over'   => 'OVER FINISH',
            'burst'  => 'BURST FINISH',
            'xtreme' => 'XTREME FINISH',
        ];
        $fl = $finLabels[$finishType] ?? strtoupper((string) $finishType);
        $who = $winner === 'player' ? $pCombo : $eCombo;

        return "💥 ¡{$fl} (+{$points} PTS)! {$who} sentencia el asalto tras [{$pm} vs {$em}]{$triTxt}.";
    }

    protected function formatBattlePayload(RpgActiveBattle $battle): array
    {
        $pTeam = $battle->player_team_json;
        $eData = $battle->enemy_team_json;
        $pIdx = (int) $battle->active_player_idx;
        $eIdx = (int) $battle->active_enemy_idx;

        $activePlayer = $pTeam[$pIdx] ?? $pTeam[0];
        $activeEnemy = $eData['slots'][$eIdx] ?? $eData['slots'][0];

        return [
            'id'                => $battle->id,
            'status'            => $battle->status,
            'battle_kind'       => $battle->battle_kind,
            'stadium_type'      => $battle->stadium_type,
            'modifier'          => $this->getModifierMeta($battle->modifier_code),
            'pts_to_win'        => max(1, $this->configService->getInt('match_target_points', 4)),
            'player_score'      => (int) $battle->player_score,
            'enemy_score'       => (int) $battle->enemy_score,
            'round_number'      => (int) $battle->round_number,
            'active_player_idx' => $pIdx,
            'active_enemy_idx'  => $eIdx,
            'active_player'     => $activePlayer,
            'active_enemy'      => $activeEnemy,
            'player_team'       => $pTeam,
            'enemy_meta'        => $eData['meta'],
            'enemy_slots'       => $eData['slots'],
            'needs_launch'      => !empty($activePlayer['needs_launch']) && $battle->status === 'active',
            'last_player_move'  => $battle->last_player_move,
            'blocked_moves'     => $this->computeBlockedMoves($battle, $activePlayer),
            'log'               => $battle->battle_log_json ?? [],
            'rewards'           => $eData['meta']['settlement'] ?? null,
            'milestone'         => $eData['meta']['milestone'] ?? null,
        ];
    }

    protected function computeBlockedMoves(RpgActiveBattle $battle, array $activePlayer): array
    {
        $blocked = [];
        if (in_array($battle->modifier_code, ['no_repeat_move', 'supreme_var'], true) && !empty($battle->last_player_move)) {
            $blocked[$battle->last_player_move] = $battle->modifier_code === 'supreme_var'
                ? 'Bloqueado por Juicio Supremo (VAR)'
                : 'Bloqueado por Cláusula del Juez';
        }
        if (((int) ($activePlayer['hype'] ?? 0)) < 100) {
            $blocked['signature_move'] = 'Requiere 100% HYPE';
        }
        return $blocked;
    }

    protected function orbitStyleForType(string $type): string
    {
        return match ($type) {
            'attack'  => 'rail_blitz',
            'stamina' => 'center_lock',
            'defense' => 'inner_guard',
            default   => 'hybrid_sweep',
        };
    }

    protected function compareTypes(string $a, string $b): int
    {
        if ($a === $b || $a === 'balance' || $b === 'balance') {
            return 0;
        }
        $beats = [
            'attack'  => 'stamina',
            'stamina' => 'defense',
            'defense' => 'attack',
        ];

        if (($beats[$a] ?? null) === $b) return 1;
        if (($beats[$b] ?? null) === $a) return -1;

        return 0;
    }

    protected function inferType(string $blade, string $bit): string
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

    protected function getLevelCapForSeals(int $seals): int
    {
        $s = min(4, max(0, $seals));
        $key = 'level_cap_' . $s . '_seals';
        $default = min(50, 15 + ($s * 10));
        return $this->configService->getInt($key, $default);
    }
}
