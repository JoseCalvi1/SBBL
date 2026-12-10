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
        int $tournamentRound = 1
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

            $maxRpm = (int) min(100, round((76 + min(18, $stats['sta'])) * (0.80 + 0.20 * $integrityRatio) + ($biUp * 1.5)));
            $maxStab = (int) min(100, round((76 + min(18, $stats['def'])) * (0.80 + 0.20 * $integrityRatio) + ($rUp * 1.5)));

            $slot = [
                'recruit_id'     => $rec->id,
                'name'           => $rec->custom_name,
                'level'          => (int) $rec->level,
                'affinity'       => (int) $rec->affinity,
                'integrity'      => (int) $rec->integrity,
                'passive_code'   => $rec->passive_code ?: 'steady_launch',
                'type'           => $type,
                'orbit_style'    => $this->orbitStyleForType($type),
                'part_levels'    => ['blade' => $bUp, 'ratchet' => $rUp, 'bit' => $biUp],
                'upgrade_total'  => $totalUpgrades,
                'stats'          => $stats,
                'combo'          => [
                    'blade'   => $rec->blade_id,
                    'ratchet' => $rec->ratchet_id,
                    'bit'     => $rec->bit_id,
                    'label'   => trim("{$rec->blade_id} {$rec->ratchet_id} {$rec->bit_id}"),
                ],
                'max_rpm'        => $maxRpm,
                'max_stability'  => $maxStab,
                'rpm'            => $maxRpm,
                'stability'      => $maxStab,
                'hype'           => 0,
                'bout_exchanges' => 0,
                'needs_launch'   => ($idx > 0), // El #1 aplica su lanzamiento ahora mismo; #2 y #3 al entrar
                'launch_quality' => ($idx === 0) ? $launchQuality : null,
                'launch_buff'    => 0.0,
            ];

            if ($idx === 0) {
                $slot = $this->applyLaunchToSlot($slot, $launchQuality);
            }

            $playerTeamJson[] = $slot;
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

            $eMaxRpm = min(100, 80 + min(16, (int) $ePartStats['sta']) + (int) round(($ePartLevels['bit'] ?? 0) * 1.5));
            $eMaxStab = min(100, 80 + min(16, (int) $ePartStats['def']) + (int) round(($ePartLevels['ratchet'] ?? 0) * 1.5));
            $enemySlots[] = [
                'slot_idx'       => $eIdx,
                'name'           => ($enemyEncounter['display_name'] ?? 'Rival') . ' #' . ($eIdx + 1),
                'level'          => $eBeyLevel,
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
                'max_rpm'        => $eMaxRpm,
                'max_stability'  => $eMaxStab,
                'rpm'            => $eMaxRpm,
                'stability'      => $eMaxStab,
                'hype'           => min(100, (!empty($enemyEncounter['on_fire']) ? 20 : 10) + $iconicHype),
            ];
        }

        $chosenModifier = ($modifierCode && in_array($modifierCode, ['none', 'hot_rail', 'levante_wind', 'no_repeat_move', 'corrupt_burst'], true))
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
        bool $autoResolve = false
    ): array {
        if (!in_array($launchQuality, self::VALID_LAUNCH, true)) {
            $launchQuality = 'good';
        }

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

        $activeBattle = DB::transaction(function () use ($profile, $playerTeamJson, $enemyTeamJson, $launchQuality) {
            RpgActiveBattle::where('user_id', $profile->user_id)->where('status', 'active')->update(['status' => 'lost']);
            return RpgActiveBattle::create([
                'user_id'           => $profile->user_id,
                'battle_kind'       => 'pvp',
                'stadium_type'      => 'xtreme',
                'modifier_code'     => 'none',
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
        ?string $launchQuality = null
    ): array {
        if (!in_array($playerMove, self::VALID_MOVES, true)) {
            throw new InvalidArgumentException('Maniobra táctica inválida.');
        }

        return DB::transaction(function () use ($profile, $battleId, $playerMove, $launchQuality) {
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

            // Si este Bey acaba de entrar tras un punto previo, aplicar su resultado de lanzamiento Go Shoot!
            $appliedLaunch = null;
            if (!empty($pBey['needs_launch'])) {
                $q = ($launchQuality && in_array($launchQuality, self::VALID_LAUNCH, true)) ? $launchQuality : 'good';
                $pBey = $this->applyLaunchToSlot($pBey, $q);
                $pBey['needs_launch'] = false;
                $appliedLaunch = $q;
            }

            // Validación anti-trampas 1: Modificador no_repeat_move
            if (
                $battle->modifier_code === 'no_repeat_move' &&
                $battle->last_player_move !== null &&
                $battle->last_player_move === $playerMove
            ) {
                throw new InvalidArgumentException('🚫 Cláusula del Juez activa: No puedes repetir la misma maniobra dos rondas seguidas.');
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
            $pBefore = ['rpm' => $pBey['rpm'], 'stability' => $pBey['stability'], 'hype' => $pBey['hype']];
            $eBefore = ['rpm' => $eBey['rpm'], 'stability' => $eBey['stability'], 'hype' => $eBey['hype']];

            // Consumir Hype si se usa signature_move
            if ($playerMove === 'signature_move') {
                $pBey['hype'] = 0;
            }
            if ($enemyMove === 'signature_move') {
                $eBey['hype'] = 0;
            }

            // Triángulo táctico: counter_rebound > xtreme_dash > center_guard > counter_rebound
            $triangle = $this->evaluateMoveTriangle($playerMove, $enemyMove);

            // Cálculo de potencia de choque + Pasivas reales de recluta
            $pPassive = (string) ($pBey['passive_code'] ?? 'steady_launch');
            $ePassive = (string) ($eMeta['passive_code'] ?? 'steady_launch');
            $pStats = $pBey['stats'];
            $eStats = $eMeta['base_stats'];
            $pUpgradeMult = 1.0 + (min(15, (int) ($pBey['upgrade_total'] ?? 0)) * $upgradePerLvl);
            $pAffinityMult = 1.0 + (min(10, (int) ($pBey['affinity'] ?? 0)) * 0.02);
            $pLaunchMult = 1.0 + (float) ($pBey['launch_buff'] ?? 0.0);
            $pBey['launch_buff'] = 0.0;

            $pPower = (array_sum($pStats) + ($pBey['level'] * 3.6)) * $pUpgradeMult * $pAffinityMult * $pLaunchMult;
            $eUpgradeMult = 1.0 + (min(15, (int) ($eBey['upgrade_total'] ?? 0)) * $upgradePerLvl);
            $eSlotStats = (array) ($eBey['stats'] ?? $eStats);
            $eBeyLvl = (int) ($eBey['level'] ?? $eMeta['level'] ?? 1);
            // Rivales icónicos (Jueces, Comandantes, Centinelas y Finales de Torneo) reciben un plus de dificultad
            $iconicRole = (string) ($eMeta['npc_type'] ?? '');
            $isIconicFinal = !empty($eMeta['is_tournament_final']);
            $iconicMult = 1.0;
            if ($isIconicFinal || $iconicRole === 'tournament_ace') $iconicMult = 1.18;
            elseif ($iconicRole === 'park_boss') $iconicMult = 1.15;
            elseif ($iconicRole === 'judge') $iconicMult = 1.10;
            $ePower = (array_sum($eSlotStats) + ($eBeyLvl * 3.5)) * $eUpgradeMult * (1.0 + $onFireBonus) * $iconicMult;

            if (in_array($pPassive, ['boss_aura', 'clutch_finish'], true)) $pPower *= (1.0 + ($passivePct * 0.7));
            if (in_array($ePassive, ['boss_aura', 'clutch_finish'], true)) $ePower *= (1.0 + ($passivePct * 0.7));

            // Ventaja de tipo de pieza
            $typeAdv = $this->compareTypes($pBey['type'], $eBey['type']);
            if ($typeAdv === 1) $pPower *= (1.0 + $typeAdvBonus);
            elseif ($typeAdv === -1) $ePower *= (1.0 + $typeAdvBonus);

            // Multiplicadores de maniobra del jugador + Pasiva específica
            if ($playerMove === 'xtreme_dash') {
                $pPower *= $xtremeMoveMult * ($battle->modifier_code === 'hot_rail' ? 1.20 : 1.0)
                    * ($pPassive === 'xtreme_surge' ? (1.0 + $passivePct) : 1.0);
            } elseif ($playerMove === 'counter_rebound') {
                $pPower *= ($triangle === 1 ? $counterBonus : 1.05) * ($battle->modifier_code === 'levante_wind' ? 1.15 : 1.0)
                    * ($pPassive === 'precision_launch' ? (1.0 + $passivePct) : 1.0);
            } elseif ($playerMove === 'signature_move') {
                $pPower *= $signatureMult;
            }

            // Multiplicadores de maniobra de la IA rival
            if ($enemyMove === 'xtreme_dash') {
                $ePower *= $xtremeMoveMult * ($battle->modifier_code === 'hot_rail' ? 1.20 : 1.0)
                    * ($ePassive === 'xtreme_surge' ? (1.0 + $passivePct) : 1.0);
            } elseif ($enemyMove === 'counter_rebound') {
                $ePower *= ($triangle === -1 ? $counterBonus : 1.05) * ($battle->modifier_code === 'levante_wind' ? 1.15 : 1.0);
            } elseif ($enemyMove === 'signature_move') {
                $ePower *= $signatureMult;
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
            $criticalHit = ($playerMove === 'signature_move' || $enemyMove === 'signature_move' || abs($triangle) === 1);

            // Daño a RPM y Estabilidad
            $baseStabDmg = 18 * $stadiumMult * ($battle->modifier_code === 'corrupt_burst' ? 1.30 : 1.0);
            $baseRpmDrain = 14;

            $dmgToEnemyStab = $baseStabDmg * ($pRollPower / max(1.0, $eRollPower));
            $dmgToPlayerStab = $baseStabDmg * ($eRollPower / max(1.0, $pRollPower));

            if ($enemyMove === 'center_guard' && $playerMove !== 'xtreme_dash' && $playerMove !== 'signature_move') {
                $dmgToEnemyStab *= (1.0 - $guardReduction);
            }
            if ($playerMove === 'center_guard' && $enemyMove !== 'xtreme_dash' && $enemyMove !== 'signature_move') {
                $effGuard = min(0.90, $guardReduction + ($pPassive === 'iron_guard' ? $passivePct : 0.0));
                $dmgToPlayerStab *= (1.0 - $effGuard);
            }

            if ($playerWonClash) {
                $dmgToPlayerStab *= 0.55;
                $dmgToEnemyStab *= ($criticalHit ? 1.35 : 1.15);
            } else {
                $dmgToEnemyStab *= 0.55;
                $dmgToPlayerStab *= ($criticalHit ? 1.35 : 1.15);
            }

            $pRpmLoss = $baseRpmDrain
                + ($playerMove === 'xtreme_dash' ? ($battle->modifier_code === 'hot_rail' ? 12 : 8) : 0)
                + ($battle->modifier_code === 'levante_wind' && $playerMove === 'center_guard' ? 6 : 0)
                + ($playerWonClash ? 0 : 6);

            $eRpmLoss = $baseRpmDrain
                + ($enemyMove === 'xtreme_dash' ? ($battle->modifier_code === 'hot_rail' ? 12 : 8) : 0)
                + ($battle->modifier_code === 'levante_wind' && $enemyMove === 'center_guard' ? 6 : 0)
                + ($playerWonClash ? 6 : 0);

            // Guardia Central desgasta el giro de Contraataque
            if ($playerMove === 'center_guard' && $enemyMove === 'counter_rebound') {
                $eRpmLoss += 12;
            } elseif ($enemyMove === 'center_guard' && $playerMove === 'counter_rebound') {
                $pRpmLoss += 12;
            }

            if ($pPassive === 'endurance_core') {
                $pRpmLoss *= 0.82;
            }

            $pBey['rpm'] = max(0, (int) round($pBey['rpm'] - $pRpmLoss));
            $eBey['rpm'] = max(0, (int) round($eBey['rpm'] - $eRpmLoss));
            $pBey['stability'] = max(0, (int) round($pBey['stability'] - $dmgToPlayerStab));
            $eBey['stability'] = max(0, (int) round($eBey['stability'] - $dmgToEnemyStab));
            $pBey['bout_exchanges'] = ((int) ($pBey['bout_exchanges'] ?? 0)) + 1;

            // Ganancia de Hype configurable
            if ($playerMove !== 'signature_move') {
                $pHypeGain = $hypeGainBase + ($triangle === 1 ? 14 : 0) + ($battle->modifier_code === 'hot_rail' && $playerMove === 'xtreme_dash' ? 15 : 0);
                $pBey['hype'] = min(100, (int) $pBey['hype'] + $pHypeGain);
            }
            if ($enemyMove !== 'signature_move') {
                $eHypeGain = max(10, $hypeGainBase - 2) + ($triangle === -1 ? 14 : 0);
                $eBey['hype'] = min(100, (int) $eBey['hype'] + $eHypeGain);
            }

            // Determinar si ocurre un Final Oficial en este choque
            $finishEval = $this->evaluateBoutFinish(
                $pBey,
                $eBey,
                $playerMove,
                $enemyMove,
                $playerWonClash,
                $stadiumKey,
                $battle->modifier_code
            );

            $pointScored = $finishEval['point_scored'];
            $roundWinner = $finishEval['winner']; // 'player' | 'enemy' | null
            $finishType = $finishEval['finish_type']; // 'spin' | 'over' | 'burst' | 'xtreme' | null
            $pointsAwarded = $pointScored ? ($pointsMap[$finishType] ?? 1) : 0;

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
                    'player' => ['rpm' => $pBey['rpm'], 'stability' => $pBey['stability'], 'hype' => $pBey['hype']],
                    'enemy'  => ['rpm' => $eBey['rpm'], 'stability' => $eBey['stability'], 'hype' => $eBey['hype']],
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

                // Restaurar RPM/Estabilidad fresca del siguiente titular para el nuevo asalto (conservando su Hype acumulado)
                $pTeam[$nextPIdx]['rpm'] = $pTeam[$nextPIdx]['max_rpm'];
                $pTeam[$nextPIdx]['stability'] = $pTeam[$nextPIdx]['max_stability'];
                $pTeam[$nextPIdx]['bout_exchanges'] = 0;
                $pTeam[$nextPIdx]['needs_launch'] = true;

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
            if ($modifierCode !== 'no_repeat_move' || $lastEnemyMove !== 'signature_move') {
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

        if ($modifierCode === 'no_repeat_move' && $lastEnemyMove) {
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
        string $modifierCode
    ): array {
        // 1. Burst Finish directo por colapso de estabilidad (<= 0)
        if ($pBey['stability'] <= 0 || $eBey['stability'] <= 0) {
            if ($pBey['stability'] <= 0 && $eBey['stability'] <= 0) {
                $winner = $playerWonClash ? 'player' : 'enemy';
            } else {
                $winner = ($eBey['stability'] <= 0) ? 'player' : 'enemy';
            }
            return ['point_scored' => true, 'winner' => $winner, 'finish_type' => 'burst'];
        }

        // 2. Spin Finish directo por agotamiento de RPM (<= 0)
        if ($pBey['rpm'] <= 0 || $eBey['rpm'] <= 0) {
            if ($pBey['rpm'] <= 0 && $eBey['rpm'] <= 0) {
                $winner = ($pBey['stability'] >= $eBey['stability']) ? 'player' : 'enemy';
            } else {
                $winner = ($eBey['rpm'] <= 0) ? 'player' : 'enemy';
            }
            return ['point_scored' => true, 'winner' => $winner, 'finish_type' => 'spin'];
        }

        // 3. Impacto KO (Xtreme / Over / Burst crítico) cuando el perdedor del choque tiene estabilidad debilitada o hay maniobra ofensiva
        $winner = $playerWonClash ? 'player' : 'enemy';
        $winMove = $playerWonClash ? $pMove : $eMove;
        $loserStab = $playerWonClash ? $eBey['stability'] : $pBey['stability'];

        $koChance = 0.0;
        if ($winMove === 'signature_move') {
            $koChance = 0.78;
        } elseif ($winMove === 'xtreme_dash') {
            $koChance = ($loserStab <= 55) ? 0.58 : 0.30;
        } elseif ($winMove === 'counter_rebound') {
            $koChance = ($loserStab <= 50) ? 0.50 : 0.24;
        } elseif ($loserStab <= 30) {
            $koChance = 0.35;
        }

        if ($stadiumKey === 'xtreme') $koChance += 0.10;
        if ($stadiumKey === 'corrupted') $koChance += 0.12;

        if ($koChance > 0 && (random_int(1, 1000) / 1000) <= min(0.90, $koChance)) {
            $wOver = max(1, $this->configService->getFloat('prob_over', 25));
            $wBurst = max(1, $this->configService->getFloat('prob_burst', 18)) * ($modifierCode === 'corrupt_burst' ? 1.5 : 1.0);
            $wXtreme = max(1, $this->configService->getFloat('prob_xtreme', 12)) * (in_array($winMove, ['xtreme_dash', 'signature_move'], true) ? 1.85 : 0.8);

            $sum = $wOver + $wBurst + $wXtreme;
            $r = (random_int(1, 1000) / 1000) * $sum;
            $finish = ($r <= $wXtreme) ? 'xtreme' : (($r <= $wXtreme + $wBurst) ? 'burst' : 'over');

            return ['point_scored' => true, 'winner' => $winner, 'finish_type' => $finish];
        }

        // 4. Límite configurable de intercambios por asalto: se decide por resistencia remanente (Spin Finish)
        $maxExchanges = max(1, $this->configService->getInt('max_exchanges_per_bout', 3));
        if (((int) ($pBey['bout_exchanges'] ?? 0)) >= $maxExchanges) {
            $pEndurance = $pBey['rpm'] + ($pBey['stability'] * 0.45);
            $eEndurance = $eBey['rpm'] + ($eBey['stability'] * 0.45);
            $spinWinner = ($pEndurance >= $eEndurance) ? 'player' : 'enemy';

            return ['point_scored' => true, 'winner' => $spinWinner, 'finish_type' => 'spin'];
        }

        return ['point_scored' => false, 'winner' => null, 'finish_type' => null];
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
        $lockedProfile->coins += $coinsGained;
        $lockedProfile->scrap += $scrapGained;
        $lockedProfile->xp_total += $xpGained;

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
                $milestone = '¡Hiciste retroceder a Centinela Vex, Blader Descarriado de la Frontera Norte! El Portón hacia Sevilla queda despejado.';
            }
            if ($isTournament) {
                $bracket = session('rpg_active_bracket');
                if (!$bracket) {
                    $savedBracketRow = RpgProgress::where('rpg_profile_id', $lockedProfile->id)->where('flag_key', 'active_tournament_bracket')->first();
                    $bracket = $savedBracketRow ? $savedBracketRow->decoded_value : null;
                }
                $totalRounds = (int) ($bracket['rounds'] ?? 3);
                $currRound = (int) ($eMeta['tournament_round'] ?? 1);
                if ($currRound >= $totalRounds) {
                    if ($lockedProfile->seals < 1) {
                        $lockedProfile->seals = 1;
                        $lockedProfile->coins += $sealBonusCoins;
                        $coinsGained += $sealBonusCoins;
                        $milestone = "🏆 ¡CAMPEÓN DEL ESTADIO REAL! Has obtenido el Sello Real de Jerez (+{$sealBonusCoins} monedas).";
                    } else {
                        $halfBonus = (int) round($sealBonusCoins * 0.5);
                        $lockedProfile->coins += $halfBonus;
                        $coinsGained += $halfBonus;
                        $milestone = "🏆 ¡Has defendido tu título en el Estadio Real de Jerez! (+{$halfBonus} monedas).";
                    }
                    RpgProgress::setFlag($lockedProfile->id, 'jerez_tournament_champion', 'true');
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
            $rec->xp += $xpGained;
            while ($rec->level < $levelCap && $rec->xp >= ($rec->level * 100)) {
                $rec->xp -= ($rec->level * 100);
                $rec->level += 1;
            }
            if ($rec->level >= $levelCap) {
                $rec->xp = min($rec->xp, ($levelCap * 100) - 1);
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

        return [
            'rewards' => [
                'victory'        => $victory,
                'xp'             => $xpGained,
                'coins'          => $coinsGained,
                'scrap'          => $scrapGained,
                'integrity_wear' => $integrityWear,
                'dialogue'       => $victory ? ($eMeta['dialogue_win'] ?? '¡Gran victoria!') : ($eMeta['dialogue_lose'] ?? '¡Has sido derrotado!'),
            ],
            'milestone' => $milestone,
        ];
    }

    protected function applyLaunchToSlot(array $slot, string $quality): array
    {
        $perfectBonus = $this->configService->getFloat('perfect_launch_bonus', 0.18);
        $extraHype = (($slot['passive_code'] ?? '') === 'precision_launch') ? 10 : 0;

        // Maestría por nivel de forja de piezas (+0..+15) y nivel del Bey: aumenta el Hype inicial al lanzar
        $upgradeTotal = (int) ($slot['upgrade_total'] ?? 0);
        $beyLevel = max(1, (int) ($slot['level'] ?? 1));
        $masteryHypeBonus = min(45, ($upgradeTotal * 3) + min(15, ($beyLevel - 1) * 2));

        if ($quality === 'perfect') {
            $slot['rpm'] = min(100, (int) round($slot['max_rpm'] * 1.08));
            $slot['stability'] = min(100, (int) round($slot['max_stability'] * 1.08));
            $slot['hype'] = min(100, ((int) $slot['hype']) + 28 + $extraHype + $masteryHypeBonus);
            $slot['launch_buff'] = $perfectBonus;
        } elseif ($quality === 'good') {
            $slot['rpm'] = $slot['max_rpm'];
            $slot['stability'] = $slot['max_stability'];
            $slot['hype'] = min(100, ((int) $slot['hype']) + 12 + $extraHype + (int) round($masteryHypeBonus * 0.7));
            $slot['launch_buff'] = 0.04;
        } else {
            // miss
            $slot['rpm'] = max(45, (int) round($slot['max_rpm'] * 0.80));
            $slot['stability'] = max(45, (int) round($slot['max_stability'] * 0.82));
            $slot['hype'] = min(100, ((int) $slot['hype']) + (int) round($masteryHypeBonus * 0.35));
            $slot['launch_buff'] = -0.06;
        }

        $slot['launch_quality'] = $quality;
        return $slot;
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
        if ($battle->modifier_code === 'no_repeat_move' && !empty($battle->last_player_move)) {
            $blocked[$battle->last_player_move] = 'Bloqueado por Cláusula del Juez';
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
