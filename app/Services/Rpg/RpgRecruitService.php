<?php

namespace App\Services\Rpg;

use App\Models\Rpg\RpgInventory;
use App\Models\Rpg\RpgProfile;
use App\Models\Rpg\RpgRecruit;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RpgRecruitService
{
    private RpgConfigService $configService;

    public function __construct(RpgConfigService $configService)
    {
        $this->configService = $configService;
    }

    /**
     * Calcula en servidor la probabilidad de reclutamiento según la rareza del rival,
     * el contrato gastado (basic/standard, pro, master) y los parámetros de rpg_settings.
     * Si tiene éxito y el jugador ya posee a ese blader (real_user_id), incrementa su affinity (+1★)
     * en lugar de duplicarlo.
     */
    public function attemptRecruit(RpgProfile $profile, array $rivalData, string $contractType = 'basic'): array
    {
        $normalizedContract = strtolower(trim($contractType));
        if ($normalizedContract === 'basic') {
            $normalizedContract = 'standard';
        }
        if (!in_array($normalizedContract, ['standard', 'pro', 'master'], true)) {
            throw new InvalidArgumentException('Tipo de contrato inválido. Usa basic, pro o master.');
        }

        $allowBossRecruit = $this->configService->getBool('allow_boss_recruitment', false);
        if (
            !$allowBossRecruit &&
            !empty($rivalData['is_featured']) &&
            in_array(($rivalData['npc_type'] ?? ''), ['judge', 'park_boss', 'tournament_ace'], true)
        ) {
            return [
                'success'   => false,
                'recruited' => false,
                'error'     => 'boss_locked',
                'message'   => 'Los Jueces Oficiales y Jefes del Reino no aceptan contratos de reclutamiento estándar.',
            ];
        }

        $rarity = $this->normalizeRarity((string) ($rivalData['rarity'] ?? 'silver'));
        $baseRate = $this->configService->getFloat('recruit_rate_' . $rarity, 35.0);
        $contractMult = $this->configService->getFloat('contract_mult_' . $normalizedContract, 1.0);
        $maxCap = max(5.0, min(100.0, $this->configService->getFloat('recruit_max_chance_cap', 95.0)));
        $finalChance = max(1.0, min($maxCap, round($baseRate * $contractMult, 2)));
        $dupXp = max(0, $this->configService->getInt('duplicate_affinity_xp', 60));

        return DB::transaction(function () use ($profile, $rivalData, $normalizedContract, $rarity, $finalChance, $dupXp) {
            /** @var RpgProfile $lockedProfile */
            $lockedProfile = RpgProfile::where('id', $profile->id)->lockForUpdate()->firstOrFail();

            $contracts = (array) ($lockedProfile->contracts_json ?? []);
            // Compatibilidad por si el perfil guarda 'basic' o 'standard'
            $storageKey = array_key_exists($normalizedContract, $contracts)
                ? $normalizedContract
                : ($normalizedContract === 'standard' && array_key_exists('basic', $contracts) ? 'basic' : $normalizedContract);

            $available = (int) ($contracts[$storageKey] ?? 0);
            if ($available < 1) {
                return [
                    'success'         => false,
                    'recruited'       => false,
                    'error'           => 'no_contracts',
                    'message'         => 'No tienes contratos de tipo ' . strtoupper($normalizedContract) . ' disponibles.',
                    'contracts_left'  => $contracts,
                ];
            }

            // Consumir 1 contrato atómicamente
            $contracts[$storageKey] = $available - 1;
            $lockedProfile->contracts_json = $contracts;
            $lockedProfile->save();

            // Tirada autoritativa en servidor
            $roll = random_int(1, 10000) / 100; // 0.01 .. 100.00
            $captured = ($roll <= $finalChance);

            if (!$captured) {
                return [
                    'success'        => true,
                    'recruited'      => false,
                    'affinity_up'    => false,
                    'rarity'         => $rarity,
                    'chance_percent' => $finalChance,
                    'roll'           => $roll,
                    'message'        => 'El blader rechazó el contrato por ahora. ¡Prueba con un contrato superior!',
                    'contracts_left' => $contracts,
                ];
            }

            $realUserId = isset($rivalData['real_user_id']) && $rivalData['real_user_id']
                ? (int) $rivalData['real_user_id']
                : null;
            $rivalName = mb_substr(trim((string) ($rivalData['custom_name'] ?? $rivalData['display_name'] ?? 'Blader')), 0, 80);
            $rivalSeed = $rivalData['seed'] ?? $rivalData['avatar_seed'] ?? null;

            // Comprobar si ya posee a ese blader (por real_user_id o por seed/nombre en NPCs) -> +1★ Afinidad sin duplicar
            $existingQuery = RpgRecruit::where('rpg_profile_id', $lockedProfile->id);
            if ($realUserId !== null) {
                $existingQuery->where('real_user_id', $realUserId);
            } elseif ($rivalSeed) {
                $existingQuery->where(function ($q) use ($rivalSeed, $rivalName) {
                    $q->where('seed', $rivalSeed)->orWhere('custom_name', $rivalName);
                });
            } else {
                $existingQuery->where('custom_name', $rivalName);
            }

            $existing = $existingQuery->lockForUpdate()->first();
            if ($existing) {
                $existing->affinity = (int) $existing->affinity + 1;
                $existing->xp = (int) $existing->xp + $dupXp;
                $existing->save();

                return [
                    'success'        => true,
                    'recruited'      => true,
                    'affinity_up'    => true,
                    'rarity'         => $rarity,
                    'chance_percent' => $finalChance,
                    'roll'           => $roll,
                    'message'        => "¡{$existing->custom_name} ya estaba en tu equipo! Su Afinidad sube a +{$existing->affinity}★ (+{$dupXp} XP).",
                    'recruit'        => $existing,
                    'contracts_left' => $contracts,
                ];
            }

            // Extraer combo principal del rival
            $firstDeck = $rivalData['deck'][0] ?? [];
            $blade = trim((string) ($rivalData['blade_id'] ?? $firstDeck['blade'] ?? 'DranSword'));
            $ratchet = trim((string) ($rivalData['ratchet_id'] ?? $firstDeck['ratchet'] ?? '3-60'));
            $bit = trim((string) ($rivalData['bit_id'] ?? $firstDeck['bit'] ?? 'Flat'));

            $activeCount = RpgRecruit::where('rpg_profile_id', $lockedProfile->id)
                ->where('is_active', true)
                ->count();

            $newRecruit = RpgRecruit::create([
                'rpg_profile_id' => $lockedProfile->id,
                'real_user_id'   => $realUserId,
                'custom_name'    => mb_substr(trim((string) ($rivalData['custom_name'] ?? $rivalData['display_name'] ?? 'Blader')), 0, 80),
                'rarity'         => $rarity,
                'seed'           => $rivalData['seed'] ?? $rivalData['avatar_seed'] ?? ('rec_' . random_int(1000, 999999)),
                'passive_code'   => $rivalData['passive_code'] ?? 'steady_launch',
                'base_stats'     => $rivalData['base_stats'] ?? ['atk' => 12, 'def' => 12, 'sta' => 12, 'spd' => 12],
                'level'          => max(1, (int) ($rivalData['level'] ?? 1)),
                'xp'             => 0,
                'affinity'       => 1,
                'integrity'      => 100,
                'blade_id'       => $blade,
                'ratchet_id'     => $ratchet,
                'bit_id'         => $bit,
                'is_active'      => $activeCount < 3,
                'slot_order'     => $activeCount < 3 ? ($activeCount + 1) : null,
            ]);

            // Añadir sus piezas al inventario del jugador
            foreach ([
                ['blade', $blade],
                ['ratchet', $ratchet],
                ['bit', $bit],
            ] as [$cat, $code]) {
                if ($code === '') continue;
                $inv = RpgInventory::firstOrNew([
                    'rpg_profile_id' => $lockedProfile->id,
                    'part_category'  => $cat,
                    'part_code'      => $code,
                    'upgrade_level'  => 0,
                ]);
                $inv->quantity = ($inv->exists ? (int) $inv->quantity : 0) + 1;
                $inv->save();
            }

            return [
                'success'        => true,
                'recruited'      => true,
                'affinity_up'    => false,
                'rarity'         => $rarity,
                'chance_percent' => $finalChance,
                'roll'           => $roll,
                'message'        => "¡{$newRecruit->custom_name} se ha unido a tu equipo!",
                'recruit'        => $newRecruit,
                'contracts_left' => $contracts,
            ];
        });
    }

    protected function normalizeRarity(string $rarity): string
    {
        $r = strtolower(trim($rarity));
        if ($r === 'common' || $r === 'plata') return 'silver';
        if ($r === 'oro') return 'gold';
        if ($r === 'epico' || $r === 'épico') return 'epic';
        if ($r === 'legendario') return 'legendary';

        return in_array($r, ['silver', 'gold', 'epic', 'legendary', 'xtreme'], true)
            ? $r
            : 'silver';
    }
}
