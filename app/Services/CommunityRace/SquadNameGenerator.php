<?php

namespace App\Services\CommunityRace;

class SquadNameGenerator
{
    private const PREFIXES = [
        'Valkyrie', 'Dran', 'Xtreme', 'Cobalt', 'Aero', 'Crimson', 'Apex', 'Nova',
        'Phoenix', 'Shark', 'Wizard', 'Knight', 'Hells', 'Leon', 'Viper', 'Rhino',
        'Unicorn', 'Wyvern', 'Sphinx', 'Tyranno', 'Weiss', 'Silver', 'Obsidian', 'Solar',
        'Hyper', 'Cyber', 'Storm', 'Shadow', 'Titan', 'Aether', 'Volt', 'Pulse',
    ];

    private const SUFFIXES = [
        'Vanguard', 'Alliance', 'Syndicate', 'Legion', 'Force', 'Order', 'Division', 'Pack',
        'Squad', 'Unit', 'Crew', 'Strike', 'Pulse', 'Bladers', 'Union', 'Front',
        'Guard', 'Fury', 'Core', 'Raiders', 'Pact', 'Guild', 'Spark', 'Edge',
    ];

    private const ICONS = [
        'fas fa-dragon',
        'fas fa-bolt',
        'fas fa-shield-alt',
        'fas fa-fire-alt',
        'fas fa-meteor',
        'fas fa-khanda',
        'fas fa-crown',
        'fas fa-compass',
        'fas fa-feather-alt',
        'fas fa-star',
        'fas fa-chess-knight',
        'fas fa-atom',
    ];

    private const COLORS = [
        'cyan',
        'amber',
        'emerald',
        'purple',
        'rose',
        'indigo',
        'orange',
        'teal',
    ];

    /**
     * Genera un nombre, icono y color únicos para un escuadrón dentro de un ciclo.
     *
     * @param  string[]  $usedNames
     * @return array{name: string, icon: string, color_token: string}
     */
    public function generate(array $usedNames = [], int $seedIndex = 0): array
    {
        $usedLookup = array_flip(array_map('strtolower', $usedNames));

        for ($attempt = 0; $attempt < 100; $attempt++) {
            $prefix = self::PREFIXES[array_rand(self::PREFIXES)];
            $suffix = self::SUFFIXES[array_rand(self::SUFFIXES)];
            $candidate = "{$prefix} {$suffix}";

            if (!isset($usedLookup[strtolower($candidate)])) {
                return [
                    'name' => $candidate,
                    'icon' => self::ICONS[($seedIndex + $attempt) % count(self::ICONS)],
                    'color_token' => self::COLORS[($seedIndex + $attempt) % count(self::COLORS)],
                ];
            }
        }

        $fallbackNum = count($usedNames) + 1;
        return [
            'name' => "Alianza X-{$fallbackNum}",
            'icon' => self::ICONS[$fallbackNum % count(self::ICONS)],
            'color_token' => self::COLORS[$fallbackNum % count(self::COLORS)],
        ];
    }
}
