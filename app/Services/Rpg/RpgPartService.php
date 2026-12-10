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
            $stats = $this->defaultStatsFor('blade', $type, $code);

            $row = RpgPartConfig::firstOrCreate(
                ['part_category' => 'blade', 'part_code' => $code],
                array_merge($stats, ['is_enabled' => true, 'part_type' => $type, 'rarity' => 'silver'])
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
            $stats = $this->defaultStatsFor('ratchet', $type, $code);

            $row = RpgPartConfig::firstOrCreate(
                ['part_category' => 'ratchet', 'part_code' => $code],
                array_merge($stats, ['is_enabled' => true, 'part_type' => $type, 'rarity' => 'silver'])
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
            $stats = $this->defaultStatsFor('bit', $type, $code);

            $row = RpgPartConfig::firstOrCreate(
                ['part_category' => 'bit', 'part_code' => $code],
                array_merge($stats, ['is_enabled' => true, 'part_type' => $type, 'rarity' => 'silver'])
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

    protected function defaultStatsFor(string $category, string $type, string $code): array
    {
        $h = abs(crc32($category . ':' . $code));
        $var = $h % 4; // Pequeña variación natural 0..3

        if ($category === 'blade') {
            return match ($type) {
                'attack'  => ['atk' => 14 + $var, 'def' => 8,         'sta' => 7,         'spd' => 13 + ($var % 2)],
                'defense' => ['atk' => 8,         'def' => 15 + $var, 'sta' => 11,        'spd' => 7],
                'stamina' => ['atk' => 7,         'def' => 11,        'sta' => 15 + $var, 'spd' => 8],
                default   => ['atk' => 11 + ($var % 2), 'def' => 11,  'sta' => 11,        'spd' => 11],
            };
        }
        if ($category === 'ratchet') {
            return match ($type) {
                'attack'  => ['atk' => 7 + ($var % 3), 'def' => 5, 'sta' => 5, 'spd' => 7],
                'defense' => ['atk' => 4, 'def' => 8 + ($var % 3), 'sta' => 6, 'spd' => 4],
                default   => ['atk' => 6, 'def' => 6 + ($var % 2), 'sta' => 6, 'spd' => 6],
            };
        }

        // bit
        return match ($type) {
            'attack'  => ['atk' => 9 + ($var % 3), 'def' => 5, 'sta' => 5, 'spd' => 11 + ($var % 3)],
            'defense' => ['atk' => 5, 'def' => 10 + ($var % 3), 'sta' => 7, 'spd' => 6],
            'stamina' => ['atk' => 4, 'def' => 7, 'sta' => 11 + ($var % 3), 'spd' => 6],
            default   => ['atk' => 7, 'def' => 7, 'sta' => 7, 'spd' => 8 + ($var % 2)],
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
