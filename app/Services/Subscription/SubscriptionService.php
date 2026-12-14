<?php

namespace App\Services\Subscription;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    public const TIER_RANKS = [
        'bronce' => 1,
        'plata'  => 2,
        'oro'    => 3,
    ];

    public const SHOP_DISCOUNTS = [
        'bronce' => 0,
        'plata'  => 5,
        'oro'    => 10,
    ];

    /**
     * Skins CSS 100% por código para el Perfil Público (guardadas en profiles.fondo como 'theme:<slug>').
     */
    public const PROFILE_THEMES = [
        'shonen'     => ['label' => 'Shonen Clásico', 'min_rank' => 0, 'accent' => '#ffd700', 'bg' => '#111827'],
        'cyber'      => ['label' => 'Cyber X-Dash',   'min_rank' => 2, 'accent' => '#00ffcc', 'bg' => '#051622'],
        'crimson'    => ['label' => 'Crimson Attack', 'min_rank' => 2, 'accent' => '#ff2a4b', 'bg' => '#1a060b'],
        'emerald'    => ['label' => 'Emerald Stamina','min_rank' => 2, 'accent' => '#22c55e', 'bg' => '#051a11'],
        'royal-gold' => ['label' => 'Royal Gold',     'min_rank' => 3, 'accent' => '#ffd700', 'bg' => '#1c1403'],
    ];

    /**
     * Catálogo curado de subtítulos (100% por código, sin cambios en BD).
     * Los primeros 15 están disponibles en Bronce; el catálogo completo en Plata; texto libre en Oro.
     */
    public const SUBTITLES_CATALOG = [
        // Pack Bronce (1..15)
        'Maestro del Beyblade',
        'Wizard Rod Destroyer',
        'Xtreme Dash Specialist',
        'Otro día más en la oficina',
        'Blader Solitario',
        'Custom Fanboy',
        'Spin Stealer',
        'Burst Hunter',
        'It is what it is',
        'Tocho',
        'Colormaxxing',
        'Blader Senil',
        'SBBL Veteran',
        'Trabajando…',
        'Lloriquín',
        // Pack Plata Extendido (16..32)
        'Rey del Estadio X',
        'Asesino del Xtreme Pocket',
        'Táctico del Bey-Lab',
        'Over Finish Connoisseur',
        'Campeón del Split',
        'Burst Timidín',
        'SBBL Fraud',
        'Liga de Coña de Beyblade',
        'SlipGrip Fangirl',
        'WizardLloros',
        'Beynito Villamarín',
        'Ratchet Pizjuán',
        'Dinosaurios Chad',
        'Brainrot',
        'Supersonic Battle Beys',
        'Meta Breaker',
        'Leyenda en Proceso',
    ];

    public const BRONCE_SUBTITLES_LIMIT = 15;

    /**
     * Obtiene la suscripción activa vigente del usuario (usa relación precargada si existe).
     */
    public function getActiveSubscription(?User $user): ?Subscription
    {
        if (!$user) {
            return null;
        }

        if ($user->relationLoaded('activeSubscription')) {
            $sub = $user->getRelation('activeSubscription');
            if ($sub && $sub->status === 'active' && (!$sub->ended_at || $sub->ended_at->gte(now()))) {
                return $sub;
            }
            return null;
        }

        return $user->activeSubscription()->with('plan')->first();
    }

    /**
     * Devuelve el slug del tier activo ('bronce' | 'plata' | 'oro') o null.
     */
    public function getActiveTier(?User $user): ?string
    {
        $sub = $this->getActiveSubscription($user);
        if (!$sub || !$sub->plan) {
            return null;
        }

        $slug = strtolower(trim((string) $sub->plan->slug));
        return array_key_exists($slug, self::TIER_RANKS) ? $slug : null;
    }

    public function getTierRank(?User $user): int
    {
        $tier = $this->getActiveTier($user);
        return $tier ? (self::TIER_RANKS[$tier] ?? 0) : 0;
    }

    public function hasAtLeast(?User $user, string $minTier): bool
    {
        $required = self::TIER_RANKS[strtolower($minTier)] ?? 99;
        return $this->getTierRank($user) >= $required;
    }

    public function getShopDiscountPercent(?User $user): int
    {
        $tier = $this->getActiveTier($user);
        return $tier ? (self::SHOP_DISCOUNTS[$tier] ?? 0) : 0;
    }

    public function getSubtitlesForTier(?string $tier): array
    {
        $tier = $tier ? strtolower($tier) : null;
        if ($tier === 'bronce') {
            return array_slice(self::SUBTITLES_CATALOG, 0, self::BRONCE_SUBTITLES_LIMIT);
        }
        if ($tier === 'plata' || $tier === 'oro') {
            return self::SUBTITLES_CATALOG;
        }
        return [];
    }

    /**
     * Metadatos visuales 100% procedimentales (CSS + SVG inline) por tier.
     */
    public function getAuraMeta(?string $tier): array
    {
        $tier = $tier ? strtolower($tier) : null;

        if ($tier === 'oro') {
            return [
                'tier'             => 'oro',
                'rank'             => 3,
                'label'            => 'Aura Oro',
                'short_label'      => 'ORO',
                'legacy_class'     => 'suscripcion-nivel-3',
                'name_class'       => 'aura-name-oro',
                'avatar_class'     => 'aura-avatar-oro',
                'card_class'       => 'aura-card-oro',
                'hero_class'       => 'aura-hero-oro',
                'color'            => '#ffd700',
                'discount_percent' => 10,
                'badge_svg'        => '<svg class="aura-badge-svg aura-badge-oro" viewBox="0 0 24 24" width="16" height="16" aria-label="Supporter Aura Oro"><title>Supporter Aura Oro</title><path fill="#ffd700" stroke="#000" stroke-width="1.4" d="M3 18h18l-1.5-10-4.5 4-3-6-3 6-4.5-4L3 18zm1 2h16v2H4v-2z"/></svg>',
            ];
        }

        if ($tier === 'plata') {
            return [
                'tier'             => 'plata',
                'rank'             => 2,
                'label'            => 'Aura Plata',
                'short_label'      => 'PLATA',
                'legacy_class'     => 'suscripcion-nivel-2',
                'name_class'       => 'aura-name-plata',
                'avatar_class'     => 'aura-avatar-plata',
                'card_class'       => 'aura-card-plata',
                'hero_class'       => 'aura-hero-plata',
                'color'            => '#c0e5fb',
                'discount_percent' => 5,
                'badge_svg'        => '<svg class="aura-badge-svg aura-badge-plata" viewBox="0 0 24 24" width="15" height="15" aria-label="Supporter Aura Plata"><title>Supporter Aura Plata</title><polygon fill="#c0e5fb" stroke="#000" stroke-width="1.5" points="12,2 20,7 20,17 12,22 4,17 4,7"/><polygon fill="#38bdf8" points="12,6 16,12 12,18 8,12"/></svg>',
            ];
        }

        if ($tier === 'bronce') {
            return [
                'tier'             => 'bronce',
                'rank'             => 1,
                'label'            => 'Aura Bronce',
                'short_label'      => 'BRONCE',
                'legacy_class'     => 'suscripcion-nivel-1',
                'name_class'       => 'aura-name-bronce',
                'avatar_class'     => 'aura-avatar-bronce',
                'card_class'       => 'aura-card-bronce',
                'hero_class'       => 'aura-hero-bronce',
                'color'            => '#cd7f32',
                'discount_percent' => 0,
                'badge_svg'        => '<svg class="aura-badge-svg aura-badge-bronce" viewBox="0 0 24 24" width="15" height="15" aria-label="Supporter Aura Bronce"><title>Supporter Aura Bronce</title><polygon fill="#cd7f32" stroke="#000" stroke-width="1.5" points="12,2 21,12 12,22 3,12"/><circle cx="12" cy="12" r="3" fill="#ffcf99"/></svg>',
            ];
        }

        return [
            'tier'             => null,
            'rank'             => 0,
            'label'            => 'Sin Aura',
            'short_label'      => '',
            'legacy_class'     => '',
            'name_class'       => '',
            'avatar_class'     => '',
            'card_class'       => '',
            'hero_class'       => '',
            'color'            => '#ffffff',
            'discount_percent' => 0,
            'badge_svg'        => '',
        ];
    }

    /**
     * Insignia automática de antigüedad / racha de Mecenas basada en started_at.
     */
    public function getTenureBadge(?Subscription $sub): ?array
    {
        if (!$sub || !$sub->started_at) {
            return null;
        }

        $months = max(0, $sub->started_at->diffInMonths(now()));
        if ($months >= 12) {
            $years = intdiv($months, 12);
            return ['code' => "{$years}A", 'label' => "Mecenas {$years} " . ($years === 1 ? 'Año' : 'Años'), 'months' => $months];
        }
        if ($months >= 6) {
            return ['code' => '6M+', 'label' => "Mecenas {$months} Meses", 'months' => $months];
        }
        if ($months >= 3) {
            return ['code' => '3M+', 'label' => "Mecenas {$months} Meses", 'months' => $months];
        }
        if ($months >= 1) {
            return ['code' => "{$months}M", 'label' => "Mecenas {$months} " . ($months === 1 ? 'Mes' : 'Meses'), 'months' => $months];
        }

        return ['code' => 'S3', 'label' => 'Mecenas S3', 'months' => 0];
    }

    /**
     * Listado oficial de ventajas por nivel (100% automáticas y por código).
     */
    public function getPlanFeatures(string $slug): array
    {
        switch (strtolower($slug)) {
            case 'bronce':
                return [
                    'Identidad Aura Bronce: Nombre con estilo Bronce, insignia SVG y medalla de antigüedad (1M, 3M+, 6M+, 1A) en toda la web (Portada, Rankings, Hub, Brackets, Stadium TV, Resumen Semanal, Fantasy y Conquista)',
                    'Perfil personalizado: Anillo metálico CSS en tu avatar, cabecera táctica y subtítulo personal (15 opciones curadas)',
                    'Vitrina Deck Firma S3: Muestra automáticamente tu último deck 3on3 con su Winrate real en tu Perfil Público',
                    'Telemetría de Combate S3: Desglose personal de victorias por Finish (Spin, Over, Burst, Xtreme) y estadísticas ampliadas en tarjetas',
                    'Torneos en Directo: Barra de telemetría en vivo en el Cuadro Público (finishes del evento y Blade líder)',
                    'Reconocimiento: Presencia en el Muro de Mecenas SBBL',
                ];
            case 'plata':
                return [
                    'Todo lo del Nivel Bronce incluido',
                    'Acabado Plata Foil: Nombre Plata Azulado con shimmer, anillo de energía giratorio y tarjetas con efecto Foil en Directorio y Modales',
                    'Skins CSS de Perfil Público: Temas exclusivos 100% por código (Cyber X-Dash, Crimson Attack y Emerald Stamina)',
                    'Catálogo de Subtítulos Completo: Acceso a las 32 frases exclusivas de comunidad y temporada',
                    'Tarjetas PNG Descargables: Pasaporte Blader Card PNG y Tarjeta Post-Torneo en formato Story (9:16) lista para redes',
                    'Bey-Lab PRO: Comparador Cara a Cara (H2H) entre jugadores y Evolución / Tendencias históricas de combos',
                    'Mi Arsenal Avanzado: Gestor de colección con alertas de peso, Combos Meta, Constructor 3on3 con Presets guardados y Panel de Rivalidades (Némesis, Víctima y Racha)',
                    'Tienda SBBL: 5% de descuento automático en Merch oficial',
                ];
            case 'oro':
                return [
                    'Todo lo del Nivel Plata incluido',
                    'Acabado Oro Holográfico 3D: Nombre Oro animado con Corona SVG, doble anillo orbital, tarjeta Holo 3D interactiva y destello destacado en Stadium TV',
                    'Perfil Royal Gold: Skin exclusiva Royal Gold + lluvia de partículas doradas animadas en tu Perfil Público',
                    'Identidad 100% Libre: Escribe tu propio lema personalizado (visible también en el Muro de Mecenas) y sube tu propio avatar personalizado',
                    'Scout Personal Automático: Informe táctico que analiza tus combates S3 y detecta tu punto vulnerable, tu firma de ataque, tu combo más fiable y tu matchup a entrenar',
                    'SBBL Wrapped S3 y Datos: Resumen visual de temporada descargable en PNG bajo demanda + exportación CSV completa de tu historial',
                    'Tienda SBBL: 10% de descuento automático en Merch oficial',
                ];
            default:
                return [];
        }
    }

    /**
     * Consulta en bloque los tiers activos para una lista de user_ids (1 sola query, cero N+1).
     *
     * @param  array<int>  $userIds
     * @return array<int, string>
     */
    public function getActiveTiersByUserIds(array $userIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (empty($ids)) {
            return [];
        }

        $rows = DB::table('subscriptions as s')
            ->join('plans as p', 's.plan_id', '=', 'p.id')
            ->whereIn('s.user_id', $ids)
            ->where('s.status', 'active')
            ->where(function ($q) {
                $q->whereNull('s.ended_at')->orWhere('s.ended_at', '>=', now());
            })
            ->select('s.user_id', 'p.slug')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $uid = (int) $row->user_id;
            $slug = strtolower((string) $row->slug);
            if (!isset(self::TIER_RANKS[$slug])) {
                continue;
            }
            if (!isset($map[$uid]) || self::TIER_RANKS[$slug] > self::TIER_RANKS[$map[$uid]]) {
                $map[$uid] = $slug;
            }
        }

        return $map;
    }

    /**
     * Muro de Mecenas agrupado por Oro / Plata / Bronce (cacheado 5 min).
     */
    public function getSupportersHall(): array
    {
        return Cache::remember('sbbl:supporters_hall:v1', 300, function () {
            $subs = Subscription::with(['user.profile.region', 'plan'])
                ->where('status', 'active')
                ->where(function ($q) {
                    $q->whereNull('ended_at')->orWhere('ended_at', '>=', now());
                })
                ->orderByDesc('plan_id')
                ->orderBy('started_at', 'asc')
                ->get();

            $grouped = [
                'oro'    => [],
                'plata'  => [],
                'bronce' => [],
            ];
            $seen = [];

            foreach ($subs as $sub) {
                if (!$sub->user || !$sub->plan) {
                    continue;
                }
                $slug = strtolower((string) $sub->plan->slug);
                if (!isset($grouped[$slug])) {
                    continue;
                }
                $uid = (int) $sub->user->id;
                if (isset($seen[$uid]) && self::TIER_RANKS[$seen[$uid]] >= self::TIER_RANKS[$slug]) {
                    continue;
                }
                $seen[$uid] = $slug;
                $tenure = $this->getTenureBadge($sub);
                $grouped[$slug][$uid] = [
                    'id'         => $uid,
                    'name'       => $sub->user->name,
                    'avatar_url' => $sub->user->profile ? $sub->user->profile->avatar_url : asset('storage/upload-profiles/Base/DranDagger.webp'),
                    'region'     => $sub->user->profile && $sub->user->profile->region ? $sub->user->profile->region->name : 'SBBL',
                    'subtitulo'  => $sub->user->profile ? $sub->user->profile->subtitulo : null,
                    'public_url' => $sub->user->publicProfileUrl(),
                    'tier'       => $slug,
                    'tenure'     => $tenure ? $tenure['code'] : null,
                ];
            }

            return [
                'oro'    => array_values($grouped['oro']),
                'plata'  => array_values($grouped['plata']),
                'bronce' => array_values($grouped['bronce']),
                'total'  => count($seen),
            ];
        });
    }

    public function forgetSupportersCache(): void
    {
        Cache::forget('sbbl:supporters_hall:v1');
    }

    /**
     * Telemetría personal S3 del Blader (Finishes + Rivalidades + Racha), 100% desde match_battles / tournament_matches.
     */
    public function getPlayerTelemetry(int $userId): array
    {
        $seasonStart = (string) config('sbbl.season_start', '2026-09-01');
        $cacheKey = "sbbl:player_telemetry:v2:{$seasonStart}:{$userId}";

        return Cache::remember($cacheKey, 300, function () use ($userId, $seasonStart) {
            // 1. Desglose de tipos de victoria/derrota y NAP en match_battles
            $battleStats = DB::selectOne("
                SELECT
                    COUNT(*) as total_battles,
                    SUM(CASE WHEN mb.winner_id = ? THEN 1 ELSE 0 END) as wins,
                    SUM(CASE WHEN mb.winner_id != ? AND mb.winner_id IS NOT NULL THEN 1 ELSE 0 END) as losses,
                    SUM(CASE WHEN mb.winner_id = ? AND mb.finish_type = 'spin' THEN 1 ELSE 0 END) as spin_wins,
                    SUM(CASE WHEN mb.winner_id = ? AND mb.finish_type = 'over' THEN 1 ELSE 0 END) as over_wins,
                    SUM(CASE WHEN mb.winner_id = ? AND mb.finish_type = 'burst' THEN 1 ELSE 0 END) as burst_wins,
                    SUM(CASE WHEN mb.winner_id = ? AND mb.finish_type = 'xtreme' THEN 1 ELSE 0 END) as xtreme_wins,
                    SUM(CASE WHEN mb.winner_id != ? AND mb.finish_type = 'spin' THEN 1 ELSE 0 END) as spin_losses,
                    SUM(CASE WHEN mb.winner_id != ? AND mb.finish_type = 'over' THEN 1 ELSE 0 END) as over_losses,
                    SUM(CASE WHEN mb.winner_id != ? AND mb.finish_type = 'burst' THEN 1 ELSE 0 END) as burst_losses,
                    SUM(CASE WHEN mb.winner_id != ? AND mb.finish_type = 'xtreme' THEN 1 ELSE 0 END) as xtreme_losses,
                    SUM(CASE WHEN mb.winner_id = ? THEN LEAST(3, GREATEST(1, mb.points_awarded)) ELSE 0 END) as combat_points_won,
                    SUM(CASE WHEN mb.winner_id != ? AND mb.winner_id IS NOT NULL THEN LEAST(3, GREATEST(1, mb.points_awarded)) ELSE 0 END) as combat_points_lost
                FROM match_battles mb
                JOIN tournament_matches tm ON mb.tournament_match_id = tm.id
                JOIN events e ON tm.event_id = e.id
                WHERE e.date >= ?
                  AND mb.winner_id IS NOT NULL
                  AND mb.finish_type IN ('spin', 'over', 'burst', 'xtreme')
                  AND (tm.player1_id = ? OR tm.player2_id = ?)
            ", [$userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId, $seasonStart, $userId, $userId]);

            $wins = (int) ($battleStats->wins ?? 0);
            $losses = (int) ($battleStats->losses ?? 0);
            $totalBattles = (int) ($battleStats->total_battles ?? 0);
            $spin = (int) ($battleStats->spin_wins ?? 0);
            $over = (int) ($battleStats->over_wins ?? 0);
            $burst = (int) ($battleStats->burst_wins ?? 0);
            $xtreme = (int) ($battleStats->xtreme_wins ?? 0);
            $spinL = (int) ($battleStats->spin_losses ?? 0);
            $overL = (int) ($battleStats->over_losses ?? 0);
            $burstL = (int) ($battleStats->burst_losses ?? 0);
            $xtremeL = (int) ($battleStats->xtreme_losses ?? 0);
            $ptsWon = (int) ($battleStats->combat_points_won ?? 0);
            $ptsLost = (int) ($battleStats->combat_points_lost ?? 0);
            $napOff = $totalBattles > 0 ? round($ptsWon / $totalBattles, 2) : 0.0;
            $napDef = $totalBattles > 0 ? round($ptsLost / $totalBattles, 2) : 0.0;
            $napNet = $totalBattles > 0 ? round(($ptsWon - $ptsLost) / $totalBattles, 2) : 0.0;

            $pct = fn(int $val) => $wins > 0 ? round(($val / $wins) * 100, 1) : 0.0;
            $pctTot = fn(int $val) => $totalBattles > 0 ? round(($val / $totalBattles) * 100, 1) : 0.0;

            // 2. Rivalidades y mejor racha de partidas en tournament_matches
            $matches = DB::table('tournament_matches as tm')
                ->join('events as e', 'tm.event_id', '=', 'e.id')
                ->where('e.date', '>=', $seasonStart)
                ->where('tm.status', 'completed')
                ->whereNotNull('tm.player1_id')
                ->whereNotNull('tm.player2_id')
                ->whereNotNull('tm.winner_id')
                ->where(function ($q) use ($userId) {
                    $q->where('tm.player1_id', $userId)->orWhere('tm.player2_id', $userId);
                })
                ->select('tm.player1_id', 'tm.player2_id', 'tm.winner_id', 'e.date', 'tm.id')
                ->orderBy('e.date', 'asc')
                ->orderBy('tm.id', 'asc')
                ->get();

            $rivals = [];
            $currentStreak = 0;
            $bestStreak = 0;
            $matchWins = 0;
            $matchLosses = 0;

            foreach ($matches as $m) {
                $rivalId = ((int) $m->player1_id === $userId) ? (int) $m->player2_id : (int) $m->player1_id;
                $isWin = ((int) $m->winner_id === $userId);

                if ($isWin) {
                    $matchWins++;
                    $currentStreak++;
                    if ($currentStreak > $bestStreak) {
                        $bestStreak = $currentStreak;
                    }
                } else {
                    $matchLosses++;
                    $currentStreak = 0;
                }

                if (!isset($rivals[$rivalId])) {
                    $rivals[$rivalId] = ['wins' => 0, 'losses' => 0, 'total' => 0];
                }
                $rivals[$rivalId]['total']++;
                if ($isWin) {
                    $rivals[$rivalId]['wins']++;
                } else {
                    $rivals[$rivalId]['losses']++;
                }
            }

            $nemesis = null;
            $favoriteVictim = null;

            $qualified = array_filter($rivals, fn($r) => $r['total'] >= 2);
            if (!empty($qualified)) {
                $rivalNames = User::whereIn('id', array_keys($qualified))->pluck('name', 'id');

                $nemesisList = $qualified;
                uasort($nemesisList, function ($a, $b) {
                    $wrA = $a['wins'] / $a['total'];
                    $wrB = $b['wins'] / $b['total'];
                    return ($wrA <=> $wrB) ?: ($b['losses'] <=> $a['losses']);
                });
                $nemId = array_key_first($nemesisList);
                if ($nemId && $nemesisList[$nemId]['losses'] > 0) {
                    $nemesis = [
                        'user_id' => $nemId,
                        'name'    => $rivalNames[$nemId] ?? 'Blader #' . $nemId,
                        'wins'    => $nemesisList[$nemId]['wins'],
                        'losses'  => $nemesisList[$nemId]['losses'],
                        'total'   => $nemesisList[$nemId]['total'],
                    ];
                }

                $victimList = $qualified;
                uasort($victimList, function ($a, $b) {
                    $wrA = $a['wins'] / $a['total'];
                    $wrB = $b['wins'] / $b['total'];
                    return ($wrB <=> $wrA) ?: ($b['wins'] <=> $a['wins']);
                });
                $vicId = array_key_first($victimList);
                if ($vicId && $victimList[$vicId]['wins'] > 0) {
                    $favoriteVictim = [
                        'user_id' => $vicId,
                        'name'    => $rivalNames[$vicId] ?? 'Blader #' . $vicId,
                        'wins'    => $victimList[$vicId]['wins'],
                        'losses'  => $victimList[$vicId]['losses'],
                        'total'   => $victimList[$vicId]['total'],
                    ];
                }
            }

            // 3. Combo favorito S3 desde match_battles
            $topCombo = DB::selectOne("
                SELECT c.blade, c.ratchet, c.bit, COUNT(*) as wins
                FROM match_battles mb
                JOIN tournament_matches tm ON mb.tournament_match_id = tm.id
                JOIN events e ON tm.event_id = e.id
                JOIN tournament_results c ON c.id = CASE
                    WHEN mb.winner_id = tm.player1_id THEN mb.player1_combo_id
                    ELSE mb.player2_combo_id
                END
                WHERE mb.winner_id = ?
                  AND e.date >= ?
                  AND mb.finish_type IN ('spin', 'over', 'burst', 'xtreme')
                  AND c.blade IS NOT NULL
                  AND c.blade NOT LIKE '%Selecciona%'
                  AND c.blade != 'DESCONOCIDO'
                GROUP BY c.blade, c.ratchet, c.bit
                ORDER BY wins DESC
                LIMIT 1
            ", [$userId, $seasonStart]);

            return [
                'finishes' => [
                    'total_battles'      => $totalBattles,
                    'wins'               => $wins,
                    'losses'             => $losses,
                    'winrate'            => $totalBattles > 0 ? round(($wins / $totalBattles) * 100, 1) : 0.0,
                    'combat_points_won'  => $ptsWon,
                    'combat_points_lost' => $ptsLost,
                    'nap_ofensivo'       => $napOff,
                    'nap_defensivo'      => $napDef,
                    'nap_neto'           => $napNet,
                    'spin'               => $spin,
                    'over'               => $over,
                    'burst'              => $burst,
                    'xtreme'             => $xtreme,
                    'spin_losses'        => $spinL,
                    'over_losses'        => $overL,
                    'burst_losses'       => $burstL,
                    'xtreme_losses'      => $xtremeL,
                    'spin_pct'           => $pct($spin),
                    'over_pct'           => $pct($over),
                    'burst_pct'          => $pct($burst),
                    'xtreme_pct'         => $pct($xtreme),
                    'spin_w_pct'         => $pctTot($spin),
                    'spin_l_pct'         => $pctTot($spinL),
                    'over_w_pct'         => $pctTot($over),
                    'over_l_pct'         => $pctTot($overL),
                    'burst_w_pct'        => $pctTot($burst),
                    'burst_l_pct'        => $pctTot($burstL),
                    'xtreme_w_pct'       => $pctTot($xtreme),
                    'xtreme_l_pct'       => $pctTot($xtremeL),
                ],
                'rivalries' => [
                    'match_wins'      => $matchWins,
                    'match_losses'    => $matchLosses,
                    'best_streak'     => $bestStreak,
                    'current_streak'  => $currentStreak,
                    'nemesis'         => $nemesis,
                    'favorite_victim' => $favoriteVictim,
                ],
                'top_combo_s3' => $topCombo ? trim("{$topCombo->blade} {$topCombo->ratchet} {$topCombo->bit}") : null,
            ];
        });
    }

    /**
     * Informe "Scout Personal" automático (Exclusivo Aura Oro): insights en texto desde match_battles S3.
     */
    public function getPersonalScoutReport(int $userId): array
    {
        $seasonStart = (string) config('sbbl.season_start', '2026-09-01');
        $cacheKey = "sbbl:scout_report:v2:{$seasonStart}:{$userId}";

        return Cache::remember($cacheKey, 300, function () use ($userId, $seasonStart) {
            $insights = [];

            // 1. Análisis de derrotas por finish_type
            $lossStats = DB::selectOne("
                SELECT
                    COUNT(*) as total_losses,
                    SUM(CASE WHEN mb.finish_type = 'spin' THEN 1 ELSE 0 END) as spin_l,
                    SUM(CASE WHEN mb.finish_type = 'over' THEN 1 ELSE 0 END) as over_l,
                    SUM(CASE WHEN mb.finish_type = 'burst' THEN 1 ELSE 0 END) as burst_l,
                    SUM(CASE WHEN mb.finish_type = 'xtreme' THEN 1 ELSE 0 END) as xtreme_l
                FROM match_battles mb
                JOIN tournament_matches tm ON mb.tournament_match_id = tm.id
                JOIN events e ON tm.event_id = e.id
                WHERE e.date >= ?
                  AND mb.winner_id IS NOT NULL
                  AND mb.winner_id != ?
                  AND (tm.player1_id = ? OR tm.player2_id = ?)
                  AND mb.finish_type IN ('spin', 'over', 'burst', 'xtreme')
            ", [$seasonStart, $userId, $userId, $userId]);

            $totL = (int) ($lossStats->total_losses ?? 0);
            if ($totL >= 4) {
                $lossTypes = [
                    'Spin Finish'   => (int) $lossStats->spin_l,
                    'Over Finish'   => (int) $lossStats->over_l,
                    'Burst Finish'  => (int) $lossStats->burst_l,
                    'Xtreme Finish' => (int) $lossStats->xtreme_l,
                ];
                arsort($lossTypes);
                $topLossType = array_key_first($lossTypes);
                $topLossPct = round(($lossTypes[$topLossType] / $totL) * 100);
                $insights[] = [
                    'type'  => 'warning',
                    'icon'  => 'fa-shield-alt',
                    'title' => 'Punto vulnerable detectado',
                    'text'  => "Sufres un {$topLossPct}% de tus derrotas por {$topLossType} ({$lossTypes[$topLossType]} de {$totL} lances perdidos).",
                ];
            }

            // 2. Arma principal en victorias + Balance NAP (Ofensivo vs Defensivo)
            $telemetry = $this->getPlayerTelemetry($userId);
            $fin = $telemetry['finishes'];
            if (($fin['total_battles'] ?? 0) >= 6) {
                $napOff = $fin['nap_ofensivo'] ?? 0.0;
                $napDef = $fin['nap_defensivo'] ?? 0.0;
                $napNet = $fin['nap_neto'] ?? 0.0;
                $sign = $napNet >= 0 ? '+' : '';
                $perfilMsg = $napNet < 0
                    ? 'Estás concediendo más puntos por lance de los que anotas; prioriza controlar el riesgo defensivo.'
                    : ($napOff >= 0.85 && $napDef >= 0.60
                        ? 'Perfil Cañón de Cristal: anotas mucho por lance pero también concedes fuerte.'
                        : ($napDef <= 0.45
                            ? 'Perfil Muro: proteges muy bien tus puntos y fuerzas al rival a desgastarse.'
                            : 'Balance sólido en carrera a 4 puntos.'));

                $insights[] = [
                    'type'  => $napNet >= 0 ? 'info' : 'warning',
                    'icon'  => 'fa-balance-scale',
                    'title' => "Balance NAP S3: {$sign}" . number_format($napNet, 2),
                    'text'  => "Anotas {$napOff} pts/batalla (NAP Of.) y concedes {$napDef} pts/batalla (NAP Def.). {$perfilMsg}",
                ];
            }
            if ($fin['wins'] >= 4) {
                $winTypes = [
                    'Xtreme Finish' => $fin['xtreme'],
                    'Burst Finish'  => $fin['burst'],
                    'Over Finish'   => $fin['over'],
                    'Spin Finish'   => $fin['spin'],
                ];
                arsort($winTypes);
                $bestWinType = array_key_first($winTypes);
                $bestWinPct = round(($winTypes[$bestWinType] / $fin['wins']) * 100);
                $insights[] = [
                    'type'  => 'success',
                    'icon'  => 'fa-bolt',
                    'title' => 'Firma de ataque dominante',
                    'text'  => "Tu arma principal es {$bestWinType}: representa el {$bestWinPct}% de tus victorias ({$winTypes[$bestWinType]} veces).",
                ];
            }

            // 3. Combo propio más fiable (mín. 3 combates)
            $bestMyCombo = DB::selectOne("
                SELECT
                    c.blade, c.ratchet, c.bit,
                    COUNT(*) as total,
                    SUM(CASE WHEN mb.winner_id = ? THEN 1 ELSE 0 END) as wins
                FROM match_battles mb
                JOIN tournament_matches tm ON mb.tournament_match_id = tm.id
                JOIN events e ON tm.event_id = e.id
                JOIN tournament_results c ON c.id = CASE WHEN tm.player1_id = ? THEN mb.player1_combo_id ELSE mb.player2_combo_id END
                WHERE e.date >= ?
                  AND (tm.player1_id = ? OR tm.player2_id = ?)
                  AND mb.winner_id IS NOT NULL
                  AND mb.finish_type IN ('spin', 'over', 'burst', 'xtreme')
                  AND c.blade IS NOT NULL AND c.blade NOT LIKE '%Selecciona%'
                GROUP BY c.blade, c.ratchet, c.bit
                HAVING total >= 3
                ORDER BY (wins / total) DESC, total DESC
                LIMIT 1
            ", [$userId, $userId, $seasonStart, $userId, $userId]);

            if ($bestMyCombo) {
                $wr = round(($bestMyCombo->wins / $bestMyCombo->total) * 100);
                $insights[] = [
                    'type'  => 'info',
                    'icon'  => 'fa-star',
                    'title' => 'Combo más fiable en Arena',
                    'text'  => "{$bestMyCombo->blade} {$bestMyCombo->ratchet} {$bestMyCombo->bit} firma un {$wr}% de Winrate en {$bestMyCombo->total} combates.",
                ];
            }

            // 4. Blade rival más complicado (mín. 3 combates)
            $hardestEnemy = DB::selectOne("
                SELECT
                    c.blade,
                    COUNT(*) as total,
                    SUM(CASE WHEN mb.winner_id = ? THEN 1 ELSE 0 END) as wins
                FROM match_battles mb
                JOIN tournament_matches tm ON mb.tournament_match_id = tm.id
                JOIN events e ON tm.event_id = e.id
                JOIN tournament_results c ON c.id = CASE WHEN tm.player1_id = ? THEN mb.player2_combo_id ELSE mb.player1_combo_id END
                WHERE e.date >= ?
                  AND (tm.player1_id = ? OR tm.player2_id = ?)
                  AND mb.winner_id IS NOT NULL
                  AND mb.finish_type IN ('spin', 'over', 'burst', 'xtreme')
                  AND c.blade IS NOT NULL AND c.blade NOT LIKE '%Selecciona%'
                GROUP BY c.blade
                HAVING total >= 3
                ORDER BY (wins / total) ASC, total DESC
                LIMIT 1
            ", [$userId, $userId, $seasonStart, $userId, $userId]);

            if ($hardestEnemy && ($hardestEnemy->wins / $hardestEnemy->total) < 0.55) {
                $wr = round(($hardestEnemy->wins / $hardestEnemy->total) * 100);
                $insights[] = [
                    'type'  => 'danger',
                    'icon'  => 'fa-crosshairs',
                    'title' => 'Matchup a entrenar',
                    'text'  => "Contra {$hardestEnemy->blade} tienes un {$wr}% WR ({$hardestEnemy->wins}W de {$hardestEnemy->total} lances). Prepárale counter en Bey-Lab.",
                ];
            }

            return $insights;
        });
    }

    /**
     * Vitrina "Mi Deck / Combo Firma" del Blader para su Perfil Público (último deck S3 + Winrate real).
     */
    public function getSignatureDeck(int $userId): array
    {
        $seasonStart = (string) config('sbbl.season_start', '2026-09-01');
        $lastEventId = DB::table('tournament_results as tr')
            ->join('events as e', 'tr.event_id', '=', 'e.id')
            ->where('tr.user_id', $userId)
            ->where('e.date', '>=', $seasonStart)
            ->whereNotNull('tr.blade')
            ->where('tr.blade', 'NOT LIKE', '%Selecciona%')
            ->orderByDesc('e.date')
            ->orderByDesc('tr.id')
            ->value('tr.event_id');

        if (!$lastEventId) {
            return [];
        }

        $deckRows = DB::table('tournament_results')
            ->where('user_id', $userId)
            ->where('event_id', $lastEventId)
            ->whereNotNull('blade')
            ->where('blade', 'NOT LIKE', '%Selecciona%')
            ->orderBy('id', 'asc')
            ->take(3)
            ->get();

        $result = [];
        foreach ($deckRows as $c) {
            $stat = DB::selectOne("
                SELECT
                    COUNT(*) as total,
                    SUM(CASE WHEN mb.winner_id = ? THEN 1 ELSE 0 END) as wins,
                    SUM(CASE WHEN mb.winner_id != ? AND mb.winner_id IS NOT NULL THEN 1 ELSE 0 END) as losses,
                    SUM(CASE WHEN mb.winner_id = ? THEN LEAST(3, GREATEST(1, mb.points_awarded)) ELSE 0 END) as pts_won,
                    SUM(CASE WHEN mb.winner_id != ? AND mb.winner_id IS NOT NULL THEN LEAST(3, GREATEST(1, mb.points_awarded)) ELSE 0 END) as pts_lost,
                    SUM(CASE WHEN mb.winner_id = ? AND mb.finish_type = 'spin' THEN 1 ELSE 0 END) as spin_w,
                    SUM(CASE WHEN mb.winner_id = ? AND mb.finish_type = 'over' THEN 1 ELSE 0 END) as over_w,
                    SUM(CASE WHEN mb.winner_id = ? AND mb.finish_type = 'burst' THEN 1 ELSE 0 END) as burst_w,
                    SUM(CASE WHEN mb.winner_id = ? AND mb.finish_type = 'xtreme' THEN 1 ELSE 0 END) as xtreme_w,
                    SUM(CASE WHEN mb.winner_id != ? AND mb.finish_type = 'spin' THEN 1 ELSE 0 END) as spin_l,
                    SUM(CASE WHEN mb.winner_id != ? AND mb.finish_type = 'over' THEN 1 ELSE 0 END) as over_l,
                    SUM(CASE WHEN mb.winner_id != ? AND mb.finish_type = 'burst' THEN 1 ELSE 0 END) as burst_l,
                    SUM(CASE WHEN mb.winner_id != ? AND mb.finish_type = 'xtreme' THEN 1 ELSE 0 END) as xtreme_l
                FROM match_battles mb
                JOIN tournament_matches tm ON mb.tournament_match_id = tm.id
                JOIN events e ON tm.event_id = e.id
                JOIN tournament_results tr ON tr.id = CASE WHEN tm.player1_id = ? THEN mb.player1_combo_id ELSE mb.player2_combo_id END
                WHERE e.date >= ?
                  AND (tm.player1_id = ? OR tm.player2_id = ?)
                  AND mb.winner_id IS NOT NULL
                  AND mb.finish_type IN ('spin', 'over', 'burst', 'xtreme')
                  AND tr.blade = ? AND tr.ratchet = ? AND tr.bit = ?
            ", [
                $userId, $userId, $userId, $userId,
                $userId, $userId, $userId, $userId,
                $userId, $userId, $userId, $userId,
                $userId, $seasonStart, $userId, $userId,
                $c->blade, $c->ratchet, $c->bit,
            ]);

            $tot = (int) ($stat->total ?? 0);
            $w = (int) ($stat->wins ?? 0);
            $l = (int) ($stat->losses ?? 0);
            $ptsWon = (int) ($stat->pts_won ?? 0);
            $ptsLost = (int) ($stat->pts_lost ?? 0);

            $result[] = [
                'combo'         => trim("{$c->blade} {$c->ratchet} {$c->bit}"),
                'blade'         => $c->blade,
                'over_blade'    => ($c->over_blade && $c->over_blade !== '-') ? $c->over_blade : '',
                'assist_blade'  => ($c->assist_blade && $c->assist_blade !== '-') ? $c->assist_blade : '',
                'ratchet'       => $c->ratchet ?? '',
                'bit'           => $c->bit ?? '',
                'total'         => $tot,
                'wins'          => $w,
                'losses'        => $l,
                'winrate'       => $tot > 0 ? round(($w / $tot) * 100, 1) : null,
                'nap_ofensivo'  => $tot > 0 ? round($ptsWon / $tot, 2) : null,
                'nap_defensivo' => $tot > 0 ? round($ptsLost / $tot, 2) : null,
                'nap_neto'      => $tot > 0 ? round(($ptsWon - $ptsLost) / $tot, 2) : null,
                'finishes'      => [
                    'spin_w'   => (int) ($stat->spin_w ?? 0),
                    'spin_l'   => (int) ($stat->spin_l ?? 0),
                    'over_w'   => (int) ($stat->over_w ?? 0),
                    'over_l'   => (int) ($stat->over_l ?? 0),
                    'burst_w'  => (int) ($stat->burst_w ?? 0),
                    'burst_l'  => (int) ($stat->burst_l ?? 0),
                    'xtreme_w' => (int) ($stat->xtreme_w ?? 0),
                    'xtreme_l' => (int) ($stat->xtreme_l ?? 0),
                ],
            ];
        }

        return $result;
    }

    /**
     * Resumen Post-Torneo de un Blader para generar su Tarjeta Story PNG.
     */
    public function getTournamentCardSummary(int $userId, int $eventId): ?array
    {
        $event = DB::table('events as e')
            ->leftJoin('regions as r', 'e.region_id', '=', 'r.id')
            ->where('e.id', $eventId)
            ->select('e.id', 'e.name', 'e.date', 'e.city', 'r.name as region_name')
            ->first();

        if (!$event) {
            return null;
        }

        $assist = DB::table('assist_user_event')
            ->where('event_id', $eventId)
            ->where('user_id', $userId)
            ->first();

        $pointsGained = (int) DB::table('points_log')
            ->where('event_id', $eventId)
            ->where('user_id', $userId)
            ->where('modo', '!=', 'fantasy_reward')
            ->sum('puntos');

        $matches = DB::table('tournament_matches')
            ->where('event_id', $eventId)
            ->where('status', 'completed')
            ->where(function ($q) use ($userId) {
                $q->where('player1_id', $userId)->orWhere('player2_id', $userId);
            })
            ->get();

        $mWins = $matches->where('winner_id', $userId)->count();
        $mLosses = max(0, $matches->count() - $mWins);

        $finishes = DB::selectOne("
            SELECT
                SUM(CASE WHEN mb.finish_type = 'xtreme' THEN 1 ELSE 0 END) as xtreme_cnt,
                SUM(CASE WHEN mb.finish_type = 'burst' THEN 1 ELSE 0 END) as burst_cnt,
                SUM(CASE WHEN mb.finish_type = 'over' THEN 1 ELSE 0 END) as over_cnt,
                SUM(CASE WHEN mb.finish_type = 'spin' THEN 1 ELSE 0 END) as spin_cnt
            FROM match_battles mb
            JOIN tournament_matches tm ON mb.tournament_match_id = tm.id
            WHERE tm.event_id = ?
              AND mb.winner_id = ?
              AND mb.finish_type IN ('spin', 'over', 'burst', 'xtreme')
        ", [$eventId, $userId]);

        $deck = DB::table('tournament_results')
            ->where('event_id', $eventId)
            ->where('user_id', $userId)
            ->whereNotNull('blade')
            ->where('blade', 'NOT LIKE', '%Selecciona%')
            ->orderBy('id', 'asc')
            ->take(3)
            ->get()
            ->map(fn($c) => trim("{$c->blade} {$c->ratchet} {$c->bit}"))
            ->values()
            ->all();

        $user = User::with('profile')->find($userId);

        return [
            'event_name'    => $event->name,
            'event_date'    => \Carbon\Carbon::parse($event->date)->format('d/m/Y'),
            'event_city'    => $event->city ?: ($event->region_name ?: 'SBBL'),
            'puesto'        => $assist && $assist->puesto ? strtoupper($assist->puesto) : 'PARTICIPANTE',
            'points_gained' => $pointsGained,
            'match_wins'    => $mWins,
            'match_losses'  => $mLosses,
            'finishes'      => [
                'xtreme' => (int) ($finishes->xtreme_cnt ?? 0),
                'burst'  => (int) ($finishes->burst_cnt ?? 0),
                'over'   => (int) ($finishes->over_cnt ?? 0),
                'spin'   => (int) ($finishes->spin_cnt ?? 0),
            ],
            'deck'       => $deck,
            'user_name'  => $user ? $user->name : 'Blader',
            'avatar_url' => ($user && $user->profile) ? $user->profile->avatar_url : asset('storage/upload-profiles/Base/DranDagger.webp'),
            'tier'       => $user ? $this->getActiveTier($user) : null,
        ];
    }
}
