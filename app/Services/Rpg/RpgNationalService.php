<?php

namespace App\Services\Rpg;

use App\Models\Rpg\RpgProfile;
use App\Models\Rpg\RpgProgress;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RpgNationalService
{
    protected RpgConfigService $configService;
    protected RpgPartService $partService;
    protected RpgCommunityPoolService $poolService;

    public function __construct(
        RpgConfigService $configService,
        RpgPartService $partService,
        RpgCommunityPoolService $poolService
    ) {
        $this->configService = $configService;
        $this->partService = $partService;
        $this->poolService = $poolService;
    }

    /**
     * Devuelve el estado de desbloqueo, rachas y catálogo de Draft del Modo Nacional Endgame.
     */
    public function getStatus(RpgProfile $profile, bool $isAdmin = false): array
    {
        $enabled = $this->configService->getBool('feature_national_mode', true);
        $freeEnabled = $this->configService->getBool('feature_national_free_mode', true);
        $draftEnabled = $this->configService->getBool('feature_national_draft_mode', true);
        $requireClear = $this->configService->getBool('national_unlock_require_act_clear', true);
        $baseBudget = max(30, $this->configService->getInt('national_draft_budget', 100));
        $roundBonus = max(0, $this->configService->getInt('national_draft_round_bonus', 15));
        $rewardMult = max(1.0, $this->configService->getFloat('national_reward_mult', 1.4));

        $flags = RpgProgress::where('rpg_profile_id', $profile->id)
            ->whereIn('flag_key', [
                'aberracion_vex_defeated',
                'jerez_tournament_champion',
                'national_free_wins',
                'national_draft_streak',
                'national_draft_best_streak',
            ])
            ->pluck('flag_value', 'flag_key')
            ->all();

        $act1Cleared = !empty($flags['aberracion_vex_defeated']) || ((int) $profile->seals >= 1);
        $unlocked = $enabled && ($isAdmin || !$requireClear || $act1Cleared);

        $reason = null;
        if (!$enabled) {
            $reason = 'El Modo Nacional Endgame está desactivado temporalmente por el Staff.';
        } elseif (!$unlocked) {
            $reason = 'Completa el Acto I (gana el Sello Real o vence al infiltrado de la Frontera Norte) para desbloquear el Modo Nacional.';
        }

        $draftStreak = max(0, (int) ($flags['national_draft_streak'] ?? 0));
        $currentBudget = min(250, $baseBudget + ($draftStreak * $roundBonus));

        return [
            'enabled'           => $enabled,
            'unlocked'          => $unlocked,
            'reason'            => $reason,
            'free_enabled'      => $freeEnabled,
            'draft_enabled'     => $draftEnabled,
            'free_wins'         => max(0, (int) ($flags['national_free_wins'] ?? 0)),
            'draft_streak'      => $draftStreak,
            'draft_best_streak' => max(0, (int) ($flags['national_draft_best_streak'] ?? 0)),
            'base_budget'       => $baseBudget,
            'round_bonus'       => $roundBonus,
            'current_budget'    => $currentBudget,
            'reward_mult'       => $rewardMult,
            'catalog'           => $this->partService->getEnabledCatalog(),
        ];
    }

    /**
     * Submodo 1: Encuentro Nacional Libre (Tu Deck RPG vs bladers reales de TODA España).
     */
    public function generateNationalFreeEncounter(RpgProfile $profile): array
    {
        $cap = $this->poolService->getLevelCapForProfile($profile);
        $targetLvl = $this->poolService->resolveEncounterLevel($profile, 'madrid_nacional', 'tournament', 1);
        $rewardMult = max(1.0, $this->configService->getFloat('national_reward_mult', 1.4));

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
            ->select(
                'u.id as user_id',
                'u.name',
                'p.points_x3',
                'p.subtitulo',
                'p.imagen',
                'r.name as region_name',
                'pr.name as province_name',
                'rus.battle_cry'
            )
            ->inRandomOrder()
            ->limit(10)
            ->get()
            ->all();

        if (!empty($rows)) {
            $picked = $rows[array_rand($rows)];
            $area = $picked->province_name ?: ($picked->region_name ?: 'SBBL España');
            $deck = $this->poolService->resolveRealUserDeck((int) $picked->user_id, 3);
            $onFire = $this->poolService->isUserOnFire((int) $picked->user_id);

            foreach ($deck as &$slot) {
                $slot['bey_level'] = min($cap, $targetLvl);
                $slot['part_levels'] = ['blade' => 2, 'ratchet' => 1, 'bit' => 1];
            }
            unset($slot);

            return [
                'is_featured'   => false,
                'featured_id'   => null,
                'npc_type'      => 'national_rival',
                'national_mode' => 'free',
                'real_user_id'  => (int) $picked->user_id,
                'display_name'  => $picked->name,
                'title_role'    => '🇪🇸 Nacional · ' . $area,
                'region'        => $area,
                'points_x3'     => (int) ($picked->points_x3 ?? 0),
                'rarity'        => ((int) ($picked->points_x3 ?? 0) >= 120) ? 'legendary' : 'epic',
                'level'         => min($cap, $targetLvl),
                'on_fire'       => $onFire,
                'on_fire_bonus' => $onFire ? $this->configService->getFloat('on_fire_bonus', 0.15) : 0.0,
                'battle_cry'    => trim((string) ($picked->battle_cry ?? '')) ?: "¡Representando a {$area} en el Circuito Nacional!",
                'avatar_seed'   => 'nat_' . $picked->user_id,
                'passive_code'  => 'precision_launch',
                'base_stats'    => ['atk' => 14, 'def' => 14, 'sta' => 14, 'spd' => 14],
                'dialogue_win'  => '¡Menudo nivel nacional! Te has ganado la victoria.',
                'dialogue_lose' => 'El Circuito Nacional de España no perdona errores. ¡A entrenar!',
                'reward_coins'  => (int) round((95 + $targetLvl * 14) * $rewardMult),
                'deck'          => $deck,
            ];
        }

        // Fallback si no hay otros usuarios en BD
        $enc = $this->poolService->generateParkEncounter($profile, 'madrid_nacional', 4, false);
        $enc['national_mode'] = 'free';
        $enc['title_role'] = '🇪🇸 Retador Nacional SBBL';
        $enc['reward_coins'] = (int) round(($enc['reward_coins'] ?? 120) * $rewardMult);
        return $enc;
    }

    /**
     * Submodo 2: Valida el deck de Draft del jugador contra el presupuesto (ej. 100 pts)
     * y construye un rival IA con el mismo presupuesto exacto.
     */
    public function prepareDraftMatch(RpgProfile $profile, array $draftDeck, int $budget): array
    {
        if (count($draftDeck) !== 3) {
            throw new InvalidArgumentException('El Modo Draft requiere exactamente 3 Beys.');
        }

        $indexed = $this->partService->allIndexed();
        $usedBlades = [];
        $usedRatchets = [];
        $usedBits = [];
        $spent = 0;
        $playerSlots = [];
        $draftLevel = 10;

        foreach (array_values($draftDeck) as $idx => $slot) {
            $bCode = trim((string) ($slot['blade'] ?? ''));
            $rCode = trim((string) ($slot['ratchet'] ?? ''));
            $biCode = trim((string) ($slot['bit'] ?? ''));
            $upgradeLvl = max(0, min(3, (int) ($slot['upgrade_level'] ?? 0)));

            $bItem = $indexed['blade:' . strtolower($bCode)] ?? null;
            $rItem = $indexed['ratchet:' . strtolower($rCode)] ?? null;
            $biItem = $indexed['bit:' . strtolower($biCode)] ?? null;

            if (!$bItem || !$bItem['is_enabled'] || !$rItem || !$rItem['is_enabled'] || !$biItem || !$biItem['is_enabled']) {
                throw new InvalidArgumentException('Alguna de las piezas elegidas no existe o está desactivada en el pool.');
            }

            $bk = strtolower($bItem['part_code']);
            $rk = strtolower($rItem['part_code']);
            $bik = strtolower($biItem['part_code']);
            if (in_array($bk, $usedBlades, true) || in_array($rk, $usedRatchets, true) || in_array($bik, $usedBits, true)) {
                throw new InvalidArgumentException('Regla 3on3 Draft: No puedes repetir Blade, Ratchet ni Bit entre tus 3 Beys.');
            }
            $usedBlades[] = $bk;
            $usedRatchets[] = $rk;
            $usedBits[] = $bik;

            $slotCost = $bItem['point_cost'] + $rItem['point_cost'] + $biItem['point_cost'] + ($upgradeLvl * 4);
            $spent += $slotCost;

            $comboStats = $this->partService->getComboStats($bItem['part_code'], $rItem['part_code'], $biItem['part_code']);
            $stats = [
                'atk' => (int) round($comboStats['atk'] + 8),
                'def' => (int) round($comboStats['def'] + 8),
                'sta' => (int) round($comboStats['sta'] + 8),
                'spd' => (int) round($comboStats['spd'] + 8),
            ];
            $partLevels = ['blade' => $upgradeLvl, 'ratchet' => $upgradeLvl, 'bit' => $upgradeLvl];
            $maxRpm = min(100, (int) round(78 + min(16, $stats['sta']) + ($upgradeLvl * 1.5)));
            $maxStab = min(100, (int) round(78 + min(16, $stats['def']) + ($upgradeLvl * 1.5)));

            $playerSlots[] = [
                'recruit_id'     => null,
                'name'           => 'Draft #' . ($idx + 1) . ' · ' . $bItem['part_code'],
                'level'          => $draftLevel,
                'affinity'       => 1,
                'integrity'      => 100,
                'passive_code'   => 'precision_launch',
                'type'           => $comboStats['type'],
                'orbit_style'    => $comboStats['type'] === 'attack' ? 'rail_blitz' : ($comboStats['type'] === 'stamina' ? 'center_lock' : 'hybrid_sweep'),
                'part_levels'    => $partLevels,
                'upgrade_total'  => $upgradeLvl * 3,
                'stats'          => $stats,
                'combo'          => [
                    'blade'   => $bItem['part_code'],
                    'ratchet' => $rItem['part_code'],
                    'bit'     => $biItem['part_code'],
                    'label'   => trim("{$bItem['part_code']} {$rItem['part_code']} {$biItem['part_code']}"),
                ],
                'max_rpm'        => $maxRpm,
                'max_stability'  => $maxStab,
                'rpm'            => $maxRpm,
                'stability'      => $maxStab,
                'hype'           => 0,
                'bout_exchanges' => 0,
                'needs_launch'   => ($idx > 0),
                'launch_quality' => null,
                'launch_buff'    => 0.0,
            ];
        }

        if ($spent > $budget) {
            throw new InvalidArgumentException("Presupuesto superado: has gastado {$spent} pts y tu límite actual es {$budget} pts.");
        }

        // Generar Rival IA respetando el mismo presupuesto exacto ($budget)
        $aiDeckData = $this->generateAiBudgetDeck($budget, $draftLevel);
        $rewardMult = max(1.0, $this->configService->getFloat('national_reward_mult', 1.4));

        $enemyEncounter = [
            'is_featured'   => false,
            'featured_id'   => null,
            'npc_type'      => 'national_draft_ai',
            'national_mode' => 'draft',
            'real_user_id'  => null,
            'display_name'  => 'Simulador Nacional (' . $aiDeckData['spent'] . '/' . $budget . ' pts)',
            'title_role'    => '🧮 IA Modo Draft · Presupuesto ' . $budget . ' pts',
            'region'        => 'Circuito Nacional',
            'points_x3'     => 100,
            'rarity'        => 'epic',
            'level'         => $draftLevel,
            'on_fire'       => false,
            'on_fire_bonus' => 0.0,
            'battle_cry'    => "¡Mismo presupuesto de {$budget} puntos! Que gane el mejor constructor.",
            'avatar_seed'   => 'draft_ai_' . random_int(1, 999),
            'passive_code'  => 'steady_launch',
            'base_stats'    => ['atk' => 13, 'def' => 13, 'sta' => 13, 'spd' => 13],
            'dialogue_win'  => '¡Excelente gestión del presupuesto! Ganas +1 racha de Draft.',
            'dialogue_lose' => 'La combinación rival aprovechó mejor sus puntos. ¡Ajusta tu Draft!',
            'reward_coins'  => (int) round(110 * $rewardMult),
            'deck'          => $aiDeckData['deck'],
        ];

        return [
            'player_slots'    => $playerSlots,
            'enemy_encounter' => $enemyEncounter,
            'spent_points'    => $spent,
            'ai_spent_points' => $aiDeckData['spent'],
            'budget'          => $budget,
        ];
    }

    protected function generateAiBudgetDeck(int $budget, int $level): array
    {
        $catalog = $this->partService->getEnabledCatalog();
        $blades = $catalog['blades'];
        $ratchets = $catalog['ratchets'];
        $bits = $catalog['bits'];

        usort($blades, fn ($a, $b) => $a['point_cost'] <=> $b['point_cost']);
        usort($ratchets, fn ($a, $b) => $a['point_cost'] <=> $b['point_cost']);
        usort($bits, fn ($a, $b) => $a['point_cost'] <=> $b['point_cost']);

        $bestDeck = null;
        $bestSpent = 0;

        for ($attempt = 0; $attempt < 25; $attempt++) {
            $bPool = $blades;
            $rPool = $ratchets;
            $biPool = $bits;
            shuffle($bPool);
            shuffle($rPool);
            shuffle($biPool);

            $picked = [];
            $spent = 0;
            for ($i = 0; $i < 3; $i++) {
                $b = $bPool[$i] ?? $blades[$i % max(1, count($blades))];
                $r = $rPool[$i] ?? $ratchets[$i % max(1, count($ratchets))];
                $bi = $biPool[$i] ?? $bits[$i % max(1, count($bits))];
                $spent += ($b['point_cost'] + $r['point_cost'] + $bi['point_cost']);
                $picked[] = [
                    'blade'       => $b['name'],
                    'ratchet'     => $r['name'],
                    'bit'         => $bi['name'],
                    'type'        => $bi['type'] ?? $b['type'] ?? 'balance',
                    'label'       => "{$b['name']} {$r['name']} {$bi['name']}",
                    'bey_level'   => $level,
                    'part_levels' => ['blade' => 0, 'ratchet' => 0, 'bit' => 0],
                ];
            }

            if ($spent <= $budget && $spent >= $bestSpent) {
                $bestDeck = $picked;
                $bestSpent = $spent;
            }
        }

        // Respaldo con las 3 opciones más económicas si el presupuesto es muy ajustado
        if (!$bestDeck) {
            $bestDeck = [];
            $bestSpent = 0;
            for ($i = 0; $i < 3; $i++) {
                $b = $blades[$i % max(1, count($blades))];
                $r = $ratchets[$i % max(1, count($ratchets))];
                $bi = $bits[$i % max(1, count($bits))];
                $bestSpent += ($b['point_cost'] + $r['point_cost'] + $bi['point_cost']);
                $bestDeck[] = [
                    'blade'       => $b['name'],
                    'ratchet'     => $r['name'],
                    'bit'         => $bi['name'],
                    'type'        => $bi['type'] ?? $b['type'] ?? 'balance',
                    'label'       => "{$b['name']} {$r['name']} {$bi['name']}",
                    'bey_level'   => $level,
                    'part_levels' => ['blade' => 0, 'ratchet' => 0, 'bit' => 0],
                ];
            }
        }

        // Invertir presupuesto sobrante en mejoras (+1..+3 a 4 pts cada mejora)
        $remaining = max(0, $budget - $bestSpent);
        $idx = 0;
        while ($remaining >= 4 && $idx < 9) {
            $slotIdx = $idx % 3;
            if (($bestDeck[$slotIdx]['part_levels']['blade'] ?? 0) < 3) {
                $bestDeck[$slotIdx]['part_levels']['blade']++;
                $bestDeck[$slotIdx]['part_levels']['ratchet']++;
                $bestDeck[$slotIdx]['part_levels']['bit']++;
                $bestSpent += 4;
                $remaining -= 4;
            }
            $idx++;
        }

        return ['deck' => $bestDeck, 'spent' => $bestSpent];
    }
}
