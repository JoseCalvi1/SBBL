<?php

namespace App\Services\Rpg;

use App\Models\Rpg\RpgSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class RpgConfigService
{
    public const CACHE_KEY = 'rpg:settings:map:v1';
    public const STORY_NAMES_CACHE_KEY = 'rpg:story:names:v1';
    public const CACHE_TTL_SECONDS = 86400; // 24 horas

    /**
     * Devuelve el mapa completo key => value cacheado.
     */
    public function all(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function () {
            return RpgSetting::orderBy('group')
                ->orderBy('id')
                ->pluck('value', 'key')
                ->toArray();
        });
    }

    public function get(string $key, $default = null)
    {
        $map = $this->all();

        return array_key_exists($key, $map) && $map[$key] !== null
            ? $map[$key]
            : $default;
    }

    public function getBool(string $key, bool $default = false): bool
    {
        $val = $this->get($key);
        if ($val === null) {
            return $default;
        }

        return in_array(strtolower((string) $val), ['1', 'true', 'yes', 'on'], true);
    }

    public function getInt(string $key, int $default = 0): int
    {
        $val = $this->get($key);

        return is_numeric($val) ? (int) $val : $default;
    }

    public function getFloat(string $key, float $default = 0.0): float
    {
        $val = $this->get($key);

        return is_numeric($val) ? (float) $val : $default;
    }

    /**
     * Actualiza en bloque los valores de rpg_settings y limpia la caché inmediatamente.
     *
     * @param  array<string, mixed>  $keyValues
     * @return array<string, mixed>
     */
    public function bulkUpdate(array $keyValues): array
    {
        DB::transaction(function () use ($keyValues) {
            foreach ($keyValues as $key => $value) {
                if (is_bool($value)) {
                    $normalized = $value ? '1' : '0';
                } elseif ($value === null) {
                    $normalized = '';
                } else {
                    $normalized = (string) $value;
                }

                RpgSetting::where('key', $key)->update(['value' => $normalized]);
            }
        });

        $this->clearCache();

        return $this->all();
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
        Cache::forget(self::STORY_NAMES_CACHE_KEY);
    }

    /**
     * Mapa role_key => display_name actual desde rpg_featured_bladers (cacheado 10 min).
     */
    public function getStoryNameMap(): array
    {
        return Cache::remember(self::STORY_NAMES_CACHE_KEY, 600, function () {
            $defaults = [
                'friend_partner'       => 'Dani',
                'hq_judge'             => 'Juez Curro',
                'park_judge'           => 'Comandante Vega',
                'frontier_spy'         => 'Espía Vex',
                'sevilla_judge'        => 'El Pibe Calavera',
                'cordoba_scout'        => 'Maestro Califa',
                'granada_captain'      => 'Capitana Alba',
                'malaga_judge'         => 'Capitán Levante',
                'aberration_commander' => 'Comandante Malva',
                'madrid_director'      => 'Comisario Velázquez',
                'high_auditor'         => 'El Alto Auditor',
                'bcn_archivist'        => 'Jueza Montjuïc',
            ];

            if (!\Illuminate\Support\Facades\Schema::hasTable('rpg_featured_bladers')) {
                return $defaults;
            }

            $rows = \App\Models\Rpg\RpgFeaturedBlader::whereNotNull('story_role_key')
                ->where('is_active', true)
                ->pluck('display_name', 'story_role_key')
                ->all();

            foreach ($rows as $role => $name) {
                $clean = trim((string) $name);
                if ($clean !== '') {
                    $defaults[$role] = $clean;
                }
            }

            return $defaults;
        });
    }

    public function getStoryName(string $roleKey, string $fallback = ''): string
    {
        $map = $this->getStoryNameMap();
        return $map[$roleKey] ?? $fallback;
    }

    /**
     * Reemplaza dinámicamente placeholders ({friend_partner}) y nombres base históricos
     * por los nombres actuales configurados en rpg_featured_bladers.
     */
    public function resolveStoryText(?string $text): string
    {
        $str = (string) ($text ?? '');
        if ($str === '') {
            return '';
        }

        $names = $this->getStoryNameMap();
        $aliases = [
            'friend_partner'       => ['{friend_partner}', 'Dani'],
            'hq_judge'             => ['{hq_judge}', 'Juez Curro'],
            'park_judge'           => ['{park_judge}', 'Comandante Vega'],
            'frontier_spy'         => ['{frontier_spy}', 'Espía Vex', 'Centinela Vex'],
            'sevilla_judge'        => ['{sevilla_judge}', 'El Pibe Calavera'],
            'cordoba_scout'        => ['{cordoba_scout}', 'Maestro Califa'],
            'granada_captain'      => ['{granada_captain}', 'Capitana Alba'],
            'malaga_judge'         => ['{malaga_judge}', 'Capitán Levante'],
            'aberration_commander' => ['{aberration_commander}', 'Comandante Malva'],
            'madrid_director'      => ['{madrid_director}', 'Comisario Velázquez'],
            'high_auditor'         => ['{high_auditor}', 'El Alto Auditor', 'Alto Auditor'],
            'bcn_archivist'        => ['{bcn_archivist}', 'Jueza Montjuïc'],
        ];

        $placeholders = [];
        $counter = 0;

        foreach ($aliases as $role => $tokens) {
            $actual = $names[$role] ?? null;
            if (!$actual) continue;

            foreach ($tokens as $tok) {
                if ($tok === $actual) continue;
                $marker = "__SBBL_ROLE_{$counter}__";
                $counter++;

                if (str_starts_with($tok, '{')) {
                    if (str_contains($str, $tok)) {
                        $str = str_replace($tok, $marker, $str);
                        $placeholders[$marker] = $actual;
                    }
                } else {
                    $pattern = '/\b' . preg_quote($tok, '/') . '\b/u';
                    if (preg_match($pattern, $str)) {
                        $str = preg_replace($pattern, $marker, $str);
                        $placeholders[$marker] = $actual;
                    }
                }
            }
        }

        return empty($placeholders) ? $str : strtr($str, $placeholders);
    }

    public function resolveStoryLines(array $lines): array
    {
        return array_values(array_map(fn ($line) => $this->resolveStoryText((string) $line), $lines));
    }

    /**
     * Catálogo de mapas disponibles por Acto para el juego y el Admin.
     */
    public function getMapCatalog(): array
    {
        return [
            ['id' => 'jerez_plaza',      'label' => 'Acto 1 · Jerez — Plaza del Arenal',            'act' => 1],
            ['id' => 'jerez_parque',     'label' => 'Acto 1 · Jerez — Jardín Escénico El Atillo',   'act' => 1],
            ['id' => 'jerez_bodegon',    'label' => 'Acto 1 · Jerez — El Bodegón del Giro',         'act' => 1],
            ['id' => 'jerez_juez',       'label' => 'Acto 1 · Jerez — Sede del Juez Curro',        'act' => 1],
            ['id' => 'jerez_estadio',    'label' => 'Acto 1 · Jerez — Estadio Real de Jerez',      'act' => 1],
            ['id' => 'jerez_frontera',   'label' => 'Acto 1 · Jerez — Frontera Norte a Sevilla',   'act' => 1],
            ['id' => 'sevilla_alameda',  'label' => 'Acto 2 · Sevilla — Alameda y Terminal Norte', 'act' => 2],
            ['id' => 'sevilla_qanat',    'label' => 'Acto 2 · Sevilla — Estadio Olímpico (Qanat)', 'act' => 2],
            ['id' => 'sevilla_bodegon',  'label' => 'Acto 2 · Sevilla — Mercado del Guadalquivir', 'act' => 2],
            ['id' => 'sevilla_sede',       'label' => 'Acto 2 · Sevilla — Sede de El Pibe Calavera',   'act' => 2],
            ['id' => 'cordoba_puente',     'label' => 'Acto 3 · Córdoba — Puente Romano',              'act' => 3],
            ['id' => 'granada_mirador',    'label' => 'Acto 3 · Granada — Mirador de San Nicolás',     'act' => 3],
            ['id' => 'malaga_muelle',      'label' => 'Acto 3 · Málaga — Muelle Uno y Costa del Sol',  'act' => 3],
            ['id' => 'madrid_nacional',    'label' => 'Acto 4 · Madrid — Gran Estadio Nacional SBBL',  'act' => 4],
            ['id' => 'barcelona_pabellon', 'label' => 'Acto 4 · Barcelona — Pabellón Cero y Arena X',  'act' => 4],
        ];
    }

    /**
     * Devuelve el payload estructurado de configuración para el cliente del RPG.
     */
    public function getClientConfig(): array
    {
        return [
            'enabled'             => $this->getBool('rpg_enabled', true),
            'maintenance_message' => (string) $this->get('maintenance_message', 'Las Murallas del Reino están en mantenimiento temporal.'),
            'starting_map_id'     => (string) $this->get('starting_map_id', 'jerez_plaza'),
            'xp_per_level'        => max(25, $this->getInt('xp_per_level', 100)),
            'acts' => [
                1 => $this->getBool('act_1_enabled', true),
                2 => $this->getBool('act_2_enabled', false),
                3 => $this->getBool('act_3_enabled', false),
                4 => $this->getBool('act_4_enabled', false),
            ],
            'features' => [
                'regional_tournaments' => $this->getBool('feature_regional_tournaments', true),
                'upgrade_workshop'     => $this->getBool('feature_upgrade_workshop', true),
                'wanted_posters'       => $this->getBool('feature_wanted_posters', true),
                'special_events'       => $this->getBool('feature_special_events', false),
                'fast_travel'          => $this->getBool('feature_fast_travel', true),
                'national_mode'        => $this->getBool('feature_national_mode', true),
                'national_free_mode'   => $this->getBool('feature_national_free_mode', true),
                'national_draft_mode'  => $this->getBool('feature_national_draft_mode', true),
            ],
            'national' => [
                'enabled'           => $this->getBool('feature_national_mode', true),
                'free_enabled'      => $this->getBool('feature_national_free_mode', true),
                'draft_enabled'     => $this->getBool('feature_national_draft_mode', true),
                'require_act_clear' => $this->getBool('national_unlock_require_act_clear', true),
                'draft_budget'      => max(30, $this->getInt('national_draft_budget', 100)),
                'draft_round_bonus' => max(0, $this->getInt('national_draft_round_bonus', 15)),
                'reward_mult'       => max(1.0, $this->getFloat('national_reward_mult', 1.4)),
            ],
            'combat' => [
                'points' => [
                    'spin'   => $this->getInt('points_spin', 1),
                    'over'   => $this->getInt('points_over', 2),
                    'burst'  => $this->getInt('points_burst', 2),
                    'xtreme' => $this->getInt('points_xtreme', 3),
                ],
                'target_points'          => $this->getInt('match_target_points', 4),
                'max_exchanges_per_bout' => $this->getInt('max_exchanges_per_bout', 3),
                'finish_probabilities' => [
                    'spin'   => $this->getFloat('prob_spin', 45),
                    'over'   => $this->getFloat('prob_over', 25),
                    'burst'  => $this->getFloat('prob_burst', 18),
                    'xtreme' => $this->getFloat('prob_xtreme', 12),
                ],
                'stadium_multipliers' => [
                    'street'    => $this->getFloat('stadium_mult_street', 1.00),
                    'xtreme'    => $this->getFloat('stadium_mult_xtreme', 1.25),
                    'corrupted' => $this->getFloat('stadium_mult_corrupted', 1.40),
                ],
                'type_advantage_bonus'      => $this->getFloat('type_advantage_bonus', 0.15),
                'on_fire_bonus'             => $this->getFloat('on_fire_bonus', 0.20),
                'upgrade_power_per_level'   => $this->getFloat('upgrade_power_per_level', 0.025),
                'passive_bonus_pct'         => $this->getFloat('passive_bonus_pct', 0.12),
                'bounty_reward_mult'        => $this->getFloat('bounty_reward_mult', 1.75),
                'tournament_integrity_wear' => $this->getInt('tournament_integrity_wear', 12),
                'tactical_moves' => [
                    'move_xtreme_mult'        => $this->getFloat('move_xtreme_mult', 1.30),
                    'move_guard_reduction'    => $this->getFloat('move_guard_reduction', 0.35),
                    'move_counter_bonus'      => $this->getFloat('move_counter_bonus', 1.35),
                    'signature_move_mult'     => $this->getFloat('signature_move_mult', 1.65),
                    'perfect_launch_bonus'    => $this->getFloat('perfect_launch_bonus', 0.18),
                    'triangle_advantage_mult' => $this->getFloat('triangle_advantage_mult', 1.26),
                    'hype_gain_base'          => $this->getInt('hype_gain_base', 26),
                ],
            ],
            'economy' => [
                'initial' => [
                    'coins'              => $this->getInt('initial_coins', 300),
                    'scrap'              => $this->getInt('initial_scrap', 25),
                    'kits'               => $this->getInt('initial_kits', 2),
                    'standard_contracts' => $this->getInt('initial_standard_contracts', 2),
                    'pro_contracts'      => $this->getInt('initial_pro_contracts', 0),
                ],
                'recruit_max_chance_cap'     => $this->getFloat('recruit_max_chance_cap', 95),
                'workshop_max_upgrade_level' => max(1, min(10, $this->getInt('workshop_max_upgrade_level', 5))),
                'recruit_rates' => [
                    'silver'    => $this->getFloat('recruit_rate_silver', 55),
                    'gold'      => $this->getFloat('recruit_rate_gold', 35),
                    'epic'      => $this->getFloat('recruit_rate_epic', 20),
                    'legendary' => $this->getFloat('recruit_rate_legendary', 10),
                    'xtreme'    => $this->getFloat('recruit_rate_xtreme', 5),
                ],
                'contract_multipliers' => [
                    'standard' => $this->getFloat('contract_mult_standard', 1.00),
                    'pro'      => $this->getFloat('contract_mult_pro', 1.50),
                    'master'   => $this->getFloat('contract_mult_master', 2.25),
                ],
                'level_caps' => [
                    0 => $this->getInt('level_cap_0_seals', 15),
                    1 => $this->getInt('level_cap_1_seals', 25),
                    2 => $this->getInt('level_cap_2_seals', 35),
                    3 => $this->getInt('level_cap_3_seals', 50),
                    4 => $this->getInt('level_cap_4_seals', 50),
                ],
                'prices' => [
                    'repair_kit'         => $this->getInt('repair_kit_cost', 40),
                    'scrap_pack'         => $this->getInt('scrap_pack_cost', 60),
                    'scrap_pack_amount'  => $this->getInt('scrap_pack_amount', 10),
                    'upgrade_scrap_base' => $this->getInt('upgrade_scrap_base_cost', 10),
                    'upgrade_coins_base' => $this->getInt('upgrade_coins_base_cost', 75),
                    'contract_standard'  => $this->getInt('contract_standard_cost', 150),
                    'contract_pro'       => $this->getInt('contract_pro_cost', 350),
                    'contract_master'    => $this->getInt('contract_master_cost', 800),
                    'daily_blade'        => $this->getInt('daily_blade_price', 260),
                    'daily_ratchet'      => $this->getInt('daily_ratchet_price', 145),
                    'daily_bit'          => $this->getInt('daily_bit_price', 155),
                ],
            ],
            'community' => [
                'allow_real_bladers_pool'  => $this->getBool('allow_real_bladers_pool', true),
                'real_bladers_season_only' => $this->getBool('real_bladers_season_only', true),
                'allow_boss_recruitment'   => $this->getBool('allow_boss_recruitment', false),
            ],
        ];
    }
}
