<?php

namespace App\Services\Rpg;

use App\Models\Rpg\RpgPartConfig;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class RpgPartService
{
    public const CACHE_KEY = 'rpg:parts:config:v2';
    public const CACHE_TTL_SECONDS = 86400;

    /**
     * Sincroniza en modo solo lectura las piezas oficiales de blades, ratchets y bits hacia rpg_parts_config
     * sin sobrescribir las configuraciones manuales ya editadas por el Admin.
     */
    public function syncFromOfficialCatalog(): int
    {
        $created = 0;

        $blades = DB::table('blades')
            ->whereNotNull('nombre_takara')
            ->where('nombre_takara', '!=', '')
            ->select('nombre_takara', 'tipo')
            ->get();

        foreach ($blades as $b) {
            $code = trim((string) $b->nombre_takara);
            if ($code === '') continue;
            $type = $this->normalizeType($b->tipo);
            $rarity = $this->inferRarity('blade', $code);
            $stats = $this->defaultStatsFor('blade', $type, $code, $rarity);
            $pointCost = $this->computePointCost('blade', $stats['atk'], $stats['def'], $stats['sta'], $stats['spd']);

            $row = RpgPartConfig::firstOrCreate(
                ['part_category' => 'blade', 'part_code' => $code],
                array_merge($stats, ['is_enabled' => true, 'part_type' => $type, 'rarity' => $rarity, 'point_cost' => $pointCost])
            );
            if ($row->wasRecentlyCreated) $created++;
        }

        $ratchets = DB::table('ratchets')
            ->whereNotNull('nombre')
            ->where('nombre', '!=', '')
            ->select('nombre', 'altura', 'num_salientes')
            ->get();

        foreach ($ratchets as $r) {
            $code = trim((string) $r->nombre);
            if ($code === '') continue;
            $type = ((int) ($r->altura ?? 60) <= 60) ? 'attack' : (((int) ($r->altura ?? 60) >= 80) ? 'defense' : 'balance');
            $rarity = $this->inferRarity('ratchet', $code);
            $stats = $this->defaultStatsFor('ratchet', $type, $code, $rarity);
            $pointCost = $this->computePointCost('ratchet', $stats['atk'], $stats['def'], $stats['sta'], $stats['spd']);

            $row = RpgPartConfig::firstOrCreate(
                ['part_category' => 'ratchet', 'part_code' => $code],
                array_merge($stats, ['is_enabled' => true, 'part_type' => $type, 'rarity' => $rarity, 'point_cost' => $pointCost])
            );
            if ($row->wasRecentlyCreated) $created++;
        }

        $bits = DB::table('bits')
            ->whereNotNull('nombre')
            ->where('nombre', '!=', '')
            ->select('nombre', 'tipo')
            ->get();

        foreach ($bits as $bi) {
            $code = trim((string) $bi->nombre);
            if ($code === '') continue;
            $type = $this->normalizeType($bi->tipo);
            $rarity = $this->inferRarity('bit', $code);
            $stats = $this->defaultStatsFor('bit', $type, $code, $rarity);
            $pointCost = $this->computePointCost('bit', $stats['atk'], $stats['def'], $stats['sta'], $stats['spd']);

            $row = RpgPartConfig::firstOrCreate(
                ['part_category' => 'bit', 'part_code' => $code],
                array_merge($stats, ['is_enabled' => true, 'part_type' => $type, 'rarity' => $rarity, 'point_cost' => $pointCost])
            );
            if ($row->wasRecentlyCreated) $created++;
        }

        $this->clearCache();

        return $created;
    }

    /**
     * Devuelve todas las piezas configuradas indexadas por "category:lowercase_code".
     */
    public function allIndexed(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function () {
            if (RpgPartConfig::count() === 0) {
                $this->syncFromOfficialCatalog();
            }

            $rows = RpgPartConfig::orderBy('part_category')->orderBy('part_code')->get();
            $map = [];
            foreach ($rows as $row) {
                $key = $row->part_category . ':' . strtolower(trim($row->part_code));
                $map[$key] = [
                    'id'            => $row->id,
                    'part_category' => $row->part_category,
                    'part_code'     => $row->part_code,
                    'is_enabled'    => (bool) $row->is_enabled,
                    'part_type'     => $row->part_type,
                    'atk'           => (int) $row->atk,
                    'def'           => (int) $row->def,
                    'sta'           => (int) $row->sta,
                    'spd'           => (int) $row->spd,
                    'rarity'        => $row->rarity,
                    'shop_price'    => $row->shop_price,
                    'point_cost'    => max(1, (int) ($row->point_cost ?: $this->computePointCost($row->part_category, (int) $row->atk, (int) $row->def, (int) $row->sta, (int) $row->spd))),
                ];
            }

            return $map;
        });
    }

    /**
     * Devuelve solo las piezas ACTIVADAS (`is_enabled = true`) agrupadas por categoría
     * para tienda rotativa y generación de encuentros.
     */
    public function getEnabledCatalog(): array
    {
        $indexed = $this->allIndexed();
        $out = ['blades' => [], 'ratchets' => [], 'bits' => []];

        foreach ($indexed as $item) {
            if (!$item['is_enabled']) {
                continue;
            }
            $entry = [
                'name'       => $item['part_code'],
                'type'       => $item['part_type'],
                'atk'        => $item['atk'],
                'def'        => $item['def'],
                'sta'        => $item['sta'],
                'spd'        => $item['spd'],
                'rarity'     => $item['rarity'],
                'shop_price' => $item['shop_price'] ?? null,
                'point_cost' => $item['point_cost'] ?? $this->computePointCost(
                    $item['part_category'] ?? 'blade',
                    (int) ($item['atk'] ?? 10),
                    (int) ($item['def'] ?? 10),
                    (int) ($item['sta'] ?? 10),
                    (int) ($item['spd'] ?? 10)
                ),
            ];

            if ($item['part_category'] === 'blade') $out['blades'][] = $entry;
            elseif ($item['part_category'] === 'ratchet') $out['ratchets'][] = $entry;
            elseif ($item['part_category'] === 'bit') $out['bits'][] = $entry;
        }

        return $out;
    }

    /**
     * Calcula los stats totales reales (ATK, DEF, STA, SPD) y el tipo dominante de un combo
     * a partir de las piezas configuradas en rpg_parts_config.
     */
    public function getComboStats(string $blade, string $ratchet, string $bit): array
    {
        $indexed = $this->allIndexed();
        $b = $indexed['blade:' . strtolower(trim($blade))] ?? null;
        $r = $indexed['ratchet:' . strtolower(trim($ratchet))] ?? null;
        $bi = $indexed['bit:' . strtolower(trim($bit))] ?? null;

        $atk = (int) (($b['atk'] ?? 10) + round(($r['atk'] ?? 4) * 0.5) + round(($bi['atk'] ?? 6) * 0.6));
        $def = (int) (($b['def'] ?? 10) + round(($r['def'] ?? 6) * 0.6) + round(($bi['def'] ?? 5) * 0.5));
        $sta = (int) (($b['sta'] ?? 10) + round(($r['sta'] ?? 5) * 0.5) + round(($bi['sta'] ?? 7) * 0.7));
        $spd = (int) (($b['spd'] ?? 10) + round(($r['spd'] ?? 4) * 0.4) + round(($bi['spd'] ?? 7) * 0.7));

        $type = $bi['part_type'] ?? $b['part_type'] ?? 'balance';

        return [
            'atk'  => max(5, $atk),
            'def'  => max(5, $def),
            'sta'  => max(5, $sta),
            'spd'  => max(5, $spd),
            'type' => $type,
        ];
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    protected function normalizeType(?string $raw): string
    {
        $s = strtolower(trim((string) $raw));
        if (str_contains($s, 'ataq') || str_contains($s, 'attack')) return 'attack';
        if (str_contains($s, 'def')) return 'defense';
        if (str_contains($s, 'resis') || str_contains($s, 'stam')) return 'stamina';

        return 'balance';
    }

    /**
     * Reasigna stats diferenciados, rareza por tier competitivo y point_cost a todas las piezas de rpg_parts_config.
     */
    public function rebalanceCatalog(): int
    {
        $this->syncFromOfficialCatalog();

        $officialBladeTypes = DB::table('blades')->pluck('tipo', 'nombre_takara')
            ->mapWithKeys(fn ($t, $n) => [strtolower(trim((string) $n)) => $this->normalizeType($t)])->all();
        $officialRatchetTypes = DB::table('ratchets')->pluck('altura', 'nombre')
            ->mapWithKeys(fn ($alt, $n) => [strtolower(trim((string) $n)) => ((int) ($alt ?? 60) <= 60 ? 'attack' : ((int) ($alt ?? 60) >= 80 ? 'defense' : 'balance'))])->all();
        $officialBitTypes = DB::table('bits')->pluck('tipo', 'nombre')
            ->mapWithKeys(fn ($t, $n) => [strtolower(trim((string) $n)) => $this->normalizeType($t)])->all();

        $updated = 0;

        foreach (RpgPartConfig::all() as $part) {
            $key = strtolower(trim($part->part_code));
            $baseType = match ($part->part_category) {
                'blade'   => $officialBladeTypes[$key] ?? ($part->part_type ?: 'balance'),
                'ratchet' => $officialRatchetTypes[$key] ?? ($part->part_type ?: 'balance'),
                default   => $officialBitTypes[$key] ?? ($part->part_type ?: 'balance'),
            };
            $baseType = $this->inferArchetypeHint($part->part_category, $part->part_code, $baseType);

            $rarity = $this->inferRarity($part->part_category, $part->part_code);
            $stats = $this->defaultStatsFor($part->part_category, $baseType, $part->part_code, $rarity);
            $partType = $this->inferPartTypeFromStats($stats['atk'], $stats['def'], $stats['sta'], $stats['spd']);
            $pointCost = $this->computePointCost($part->part_category, $stats['atk'], $stats['def'], $stats['sta'], $stats['spd']);

            $part->part_type = $partType;
            $part->atk = $stats['atk'];
            $part->def = $stats['def'];
            $part->sta = $stats['sta'];
            $part->spd = $stats['spd'];
            $part->rarity = $rarity;
            $part->point_cost = $pointCost;
            $part->save();
            $updated++;
        }

        $this->clearCache();

        return $updated;
    }

    protected function inferArchetypeHint(string $category, string $code, string $fallback): string
    {
        if ($fallback !== 'balance') {
            return $fallback;
        }
        $c = strtolower(trim($code));
        if (str_contains($c, 'rod') || str_contains($c, 'arrow') || str_contains($c, 'wolf') || str_contains($c, 'ball') || str_contains($c, 'orb') || str_contains($c, 'glide') || str_contains($c, 'disc') || str_contains($c, 'elevate') || str_contains($c, 'gale')) {
            return 'stamina';
        }
        if (str_contains($c, 'shield') || str_contains($c, 'mail') || str_contains($c, 'crest') || str_contains($c, 'shell') || str_contains($c, 'needle') || str_contains($c, 'hexa') || str_contains($c, 'dot') || str_contains($c, 'spike') || str_contains($c, 'bear')) {
            return 'defense';
        }
        if (str_contains($c, 'dran') || str_contains($c, 'phoenix') || str_contains($c, 'shark') || str_contains($c, 'tyranno') || str_contains($c, 'drake') || str_contains($c, 'dragoon') || str_contains($c, 'pegasus') || str_contains($c, 'whale') || str_contains($c, 'flat') || str_contains($c, 'rush') || str_contains($c, 'accel') || str_contains($c, 'cyclone') || str_contains($c, 'quake')) {
            return 'attack';
        }
        return $fallback;
    }

    public function inferPartTypeFromStats(int $atk, int $def, int $sta, int $spd): string
    {
        $core = ['attack' => $atk, 'defense' => $def, 'stamina' => $sta];
        arsort($core);
        $keys = array_keys($core);
        $vals = array_values($core);

        // Si un atributo principal supera claramente al segundo (>= 2 pts) o al tercero (>= 3 pts), manda ese tipo
        if (($vals[0] - $vals[1]) >= 2) {
            return $keys[0];
        }
        if (($vals[0] - $vals[1]) >= 1 && ($vals[0] - $vals[2]) >= 3) {
            return $keys[0];
        }

        return 'balance';
    }

    public function inferRarity(string $category, string $code): string
    {
        $c = strtolower(trim($code));

        $xtreme = [
            'blade'   => ['aero pegasus', 'wizard rod', 'phoenix wing', 'cobalt dragoon', 'impact drake', 'silver wolf', 'cobalt drake'],
            'ratchet' => ['9-60', '3-60', '1-60'],
            'bit'     => ['ball', 'rush', 'low rush', 'elevate', 'hexa', 'level'],
        ];
        $legendary = [
            'blade'   => ['dran buster', 'tyranno beat', 'whale wave', 'samurai saber', 'knight mail', 'phoenix rudder', 'unicorn sting', 'roar tyranno'],
            'ratchet' => ['5-60', '7-60', '5-70', '7-70', '9-70'],
            'bit'     => ['low flat', 'free ball', 'point', 'unite', 'orb', 'glide', 'trans point', 'accel'],
        ];
        $epic = [
            'blade'   => ['hells scythe', 'hells hammer', 'dran dagger', 'bite croc', 'leon crest', 'weiss tiger', 'crimson garuda', 'black shell', 'phoenix feather', 'viper tail', 'wyvern gale', 'lightning l-drago', 'lightning l-drago assault', 'lightning l-drago barrage'],
            'ratchet' => ['4-60', '3-70', '4-70', '9-80', '0-80'],
            'bit'     => ['flat', 'taper', 'high taper', 'cyclone', 'disc ball', 'dot', 'gear point', 'rubber accel'],
        ];
        $gold = [
            'blade'   => ['dran sword', 'knight lance', 'hells chain', 'leon claw', 'dranzer s', 'driger s', 'optimus primal', 'spider-man', 'darth vader', 'optimus prime', 'megatron', 'luke skywalker', 'iron man', 'thanos', 'the mandalorian', 'starscream', 'venom', 'moff gideon', 'sphinx cowl', 'sharke edge', 'shark edge'],
            'ratchet' => ['3-80', '5-80', '2-60', '1-80'],
            'bit'     => ['needle', 'high needle', 'gear flat', 'gear ball', 'metal needle', 'bound spike'],
        ];

        if (in_array($c, $xtreme[$category] ?? [], true)) return 'xtreme';
        if (in_array($c, $legendary[$category] ?? [], true)) return 'legendary';
        if (in_array($c, $epic[$category] ?? [], true)) return 'epic';
        if (in_array($c, $gold[$category] ?? [], true)) return 'gold';

        return 'silver';
    }

    protected function defaultStatsFor(string $category, string $type, string $code, string $rarity = 'silver'): array
    {
        $h = abs(crc32($category . ':' . strtolower(trim($code))));
        $v1 = $h % 4;           // 0..3
        $v2 = ($h >> 3) % 3;    // 0..2
        $v3 = ($h >> 6) % 3;    // 0..2
        $v4 = ($h >> 9) % 2;    // 0..1

        $rarityBonus = match ($rarity) {
            'xtreme'    => 4,
            'legendary' => 3,
            'epic'      => 2,
            'gold'      => 1,
            default     => 0,
        };

        if ($category === 'blade') {
            $base = match ($type) {
                'attack'  => ['atk' => 14 + $v1 + $rarityBonus, 'def' => 7 + $v2,                 'sta' => 6 + $v3,                 'spd' => 13 + $v4 + (int) ceil($rarityBonus / 2)],
                'defense' => ['atk' => 7 + $v2,                 'def' => 15 + $v1 + $rarityBonus, 'sta' => 10 + $v3,                'spd' => 6 + $v4],
                'stamina' => ['atk' => 6 + $v2,                 'def' => 10 + $v3,                'sta' => 15 + $v1 + $rarityBonus, 'spd' => 7 + $v4],
                default   => ['atk' => 11 + $v2 + (int) ceil($rarityBonus / 2), 'def' => 11 + $v3 + (int) floor($rarityBonus / 2), 'sta' => 11 + $v4 + (int) floor($rarityBonus / 2), 'spd' => 10 + $v1],
            };
            return $base;
        }

        if ($category === 'ratchet') {
            $heightBonusSpd = str_contains($code, '-60') ? 2 : (str_contains($code, '-70') ? 1 : 0);
            $heightBonusDef = (str_contains($code, '-80') || str_contains($code, '-85')) ? 2 : 0;
            $prongBonus = (str_starts_with($code, '9-') || str_starts_with($code, '7-')) ? 1 : 0;

            return match ($type) {
                'attack'  => ['atk' => 6 + $v1 + $rarityBonus, 'def' => 4 + $v2 + $prongBonus, 'sta' => 4 + $v3, 'spd' => 6 + $v4 + $heightBonusSpd],
                'defense' => ['atk' => 4 + $v2, 'def' => 7 + $v1 + $rarityBonus + $heightBonusDef + $prongBonus, 'sta' => 5 + $v3, 'spd' => 4 + $v4],
                default   => ['atk' => 5 + $v2 + (int) floor($rarityBonus / 2), 'def' => 5 + $v3 + $prongBonus + (int) ceil($rarityBonus / 2), 'sta' => 5 + $v4 + $heightBonusDef, 'spd' => 5 + $v1 + $heightBonusSpd],
            };
        }

        // bit
        return match ($type) {
            'attack'  => ['atk' => 9 + $v1 + $rarityBonus, 'def' => 4 + $v2, 'sta' => 4 + $v3, 'spd' => 11 + $v4 + (int) ceil($rarityBonus / 2)],
            'defense' => ['atk' => 4 + $v2, 'def' => 10 + $v1 + $rarityBonus, 'sta' => 6 + $v3, 'spd' => 5 + $v4],
            'stamina' => ['atk' => 4 + $v2, 'def' => 6 + $v3, 'sta' => 11 + $v1 + $rarityBonus, 'spd' => 5 + $v4],
            default   => ['atk' => 7 + $v2 + (int) floor($rarityBonus / 2), 'def' => 7 + $v3 + (int) floor($rarityBonus / 2), 'sta' => 7 + $v4 + (int) ceil($rarityBonus / 2), 'spd' => 8 + $v1],
        };
    }

    /**
     * Calcula el coste sugerido en puntos de Draft (Modo Nacional por Presupuesto) según categoría y suma de stats.
     */
    public function computePointCost(string $category, int $atk, int $def, int $sta, int $spd): int
    {
        $sum = $atk + $def + $sta + $spd;
        if ($category === 'blade') {
            return max(8, min(25, (int) round($sum / 3.2)));
        }
        if ($category === 'ratchet') {
            return max(4, min(15, (int) round($sum / 3.0)));
        }
        return max(5, min(16, (int) round($sum / 3.0)));
    }
}
