<?php

namespace App\Services\Fantasy;

use App\Models\FantasyManager;
use App\Models\FantasyRoster;
use App\Services\Payment\PayPalService;
use App\Services\Payment\TreasuryService;
use Exception;
use Illuminate\Support\Facades\DB;

class FantasyShopService
{
    /**
     * Catálogo 100% No Pay-to-Win (precios calculados exclusivamente en servidor).
     * pot_ratio indica qué porcentaje del importe NETO (tras comisión PayPal)
     * suma al Bote Comunitario de Premios / Liga.
     */
    public const PRODUCTS = [
        // C.1 Cosméticos
        'pack_theme_reactor' => [
            'type'        => 'cosmetic_pack',
            'title'       => 'Pack Reactor Carmesí',
            'description' => 'Tema de terminal "Modo Reactor" + Marco holográfico "Neón Carmesí" para tus cartas.',
            'price'       => 2.99,
            'pot_ratio'   => 1.00,
            'repeatable'  => false,
            'grants'      => [
                ['type' => 'theme', 'key' => 'reactor'],
                ['type' => 'card_frame', 'key' => 'neon_crimson'],
            ],
        ],
        'pack_frame_gold' => [
            'type'        => 'cosmetic_pack',
            'title'       => 'Pack Sponsor Nacional',
            'description' => 'Tema "Obsidian Gold" + Marco "Dorado Nacional" + Emblema "Sponsor Oficial SBBL" en el ranking.',
            'price'       => 2.99,
            'pot_ratio'   => 1.00,
            'repeatable'  => false,
            'grants'      => [
                ['type' => 'theme', 'key' => 'obsidian_gold'],
                ['type' => 'card_frame', 'key' => 'gold_national'],
                ['type' => 'badge', 'key' => 'sponsor_oficial'],
            ],
        ],
        'pack_cyber_glitch' => [
            'type'        => 'cosmetic_pack',
            'title'       => 'Pack Cyber Glitch',
            'description' => 'Tema "Cyber Matrix" + Marco animado "Glitch Cyberpunk" para titulares.',
            'price'       => 1.99,
            'pot_ratio'   => 1.00,
            'repeatable'  => false,
            'grants'      => [
                ['type' => 'theme', 'key' => 'cyber_matrix'],
                ['type' => 'card_frame', 'key' => 'cyber_glitch'],
            ],
        ],

        // C.2 Pase de Temporada Cosmético + Bote Comunitario
        'season_pass_cosmetic' => [
            'type'        => 'season_pass',
            'title'       => 'Pase de Temporada Cosmético',
            'description' => 'Desbloquea 5 niveles de cosméticos exclusivos según tus puntos Fantasy.',
            'price'       => 4.99,
            'pot_ratio'   => 1.00,
            'repeatable'  => false,
            'grants'      => [
                ['type' => 'badge', 'key' => 'season_pass_s26'],
            ],
        ],

        // C.3 QoL Pro (Comodidad, 0 ventaja en puntos)
        'qol_pro_pack' => [
            'type'        => 'qol_pro',
            'title'       => 'Terminal QoL Pro',
            'description' => '5 slots de Alineaciones Guardadas (Presets) + Analítica Pro de ROI en tu historial. 0 ventaja en puntos.',
            'price'       => 2.99,
            'pot_ratio'   => 1.00,
            'repeatable'  => false,
            'grants'      => [],
        ],

        // C.4 Aportaciones Libres (Donaciones)
        'donation_1' => [
            'type'        => 'donation',
            'title'       => 'Café para el Servidor (1€)',
            'description' => 'Aportación directa para servidores y liga. Desbloquea el badge conmemorativo "Apoyo SBBL".',
            'price'       => 1.00,
            'pot_ratio'   => 1.00,
            'repeatable'  => true,
            'grants'      => [
                ['type' => 'badge', 'key' => 'apoyo_sbbl'],
            ],
        ],
        'donation_3' => [
            'type'        => 'donation',
            'title'       => 'Aportación Bote Liga (3€)',
            'description' => 'Aportación de apoyo para la temporada SBBL. Desbloquea el badge "Mecenas SBBL".',
            'price'       => 3.00,
            'pot_ratio'   => 1.00,
            'repeatable'  => true,
            'grants'      => [
                ['type' => 'badge', 'key' => 'mecenas_sbbl'],
            ],
        ],
        'donation_5' => [
            'type'        => 'donation',
            'title'       => 'Aportación Bote Nacional (5€)',
            'description' => 'Aportación de apoyo para el Nacional SBBL. Desbloquea el badge "Patrocinador Nacional".',
            'price'       => 5.00,
            'pot_ratio'   => 1.00,
            'repeatable'  => true,
            'grants'      => [
                ['type' => 'badge', 'key' => 'patrocinador_nacional'],
            ],
        ],
    ];

    /**
     * Etiquetas legibles de cosméticos y niveles del Pase de Temporada (C.2).
     */
    public const COSMETIC_LABELS = [
        'theme' => [
            'default'       => 'Cyber Dark (Base)',
            'reactor'       => 'Modo Reactor',
            'obsidian_gold' => 'Obsidian Gold',
            'cyber_matrix'  => 'Cyber Matrix',
            'valkyrie_blue' => 'Modo Valkyrie (Pase)',
        ],
        'card_frame' => [
            'default'       => 'Estándar',
            'neon_crimson'  => 'Neón Carmesí',
            'gold_national' => 'Dorado Nacional',
            'cyber_glitch'  => 'Glitch Cyberpunk',
            'chrome_prism'  => 'Cromado Prisma (Pase)',
        ],
        'badge' => [
            'sponsor_oficial'       => '⭐ Sponsor Oficial SBBL',
            'season_pass_s26'       => '⚡ Pase Temporada S26',
            'apoyo_sbbl'            => '☕ Apoyo SBBL',
            'mecenas_sbbl'          => '💎 Mecenas SBBL',
            'patrocinador_nacional' => '👑 Patrocinador Nacional',
            'manager_del_mes'       => '🏆 Mánager del Mes',
        ],
    ];

    public const SEASON_PASS_TIERS = [
        ['level' => 1, 'points_required' => 0,   'label' => 'Badge Pase S26',          'type' => 'badge',      'key' => 'season_pass_s26'],
        ['level' => 2, 'points_required' => 50,  'label' => 'Tema Modo Valkyrie',      'type' => 'theme',      'key' => 'valkyrie_blue'],
        ['level' => 3, 'points_required' => 120, 'label' => 'Marco Cromado Prisma',    'type' => 'card_frame', 'key' => 'chrome_prism'],
        ['level' => 4, 'points_required' => 250, 'label' => 'Tema Obsidian Gold',      'type' => 'theme',      'key' => 'obsidian_gold'],
        ['level' => 5, 'points_required' => 450, 'label' => 'Marco Dorado Nacional',   'type' => 'card_frame', 'key' => 'gold_national'],
    ];

    private PayPalService $paypalService;
    private TreasuryService $treasuryService;

    public function __construct(PayPalService $paypalService, TreasuryService $treasuryService)
    {
        $this->paypalService = $paypalService;
        $this->treasuryService = $treasuryService;
    }

    /**
     * Sincroniza cosméticos del Pase de Temporada según puntos actuales del mánager.
     */
    public function syncSeasonPassUnlocks(FantasyManager $manager): void
    {
        if (!$manager->has_season_pass) {
            return;
        }

        $pts = (int) $manager->total_points;
        foreach (self::SEASON_PASS_TIERS as $tier) {
            if ($pts >= $tier['points_required']) {
                DB::table('fantasy_cosmetics')->updateOrInsert(
                    [
                        'fantasy_manager_id' => $manager->id,
                        'cosmetic_type'      => $tier['type'],
                        'cosmetic_key'       => $tier['key'],
                    ],
                    [
                        'source'     => 'season_pass',
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        }
    }

    /**
     * Devuelve el catálogo completo, cosméticos desbloqueados, progreso del pase y Bote Comunitario.
     */
    public function getShopCatalog(FantasyManager $manager): array
    {
        $this->syncSeasonPassUnlocks($manager);

        $ownedOrders = DB::table('fantasy_paypal_orders')
            ->where('fantasy_manager_id', $manager->id)
            ->where('status', 'completed')
            ->pluck('product_key')
            ->unique()
            ->values()
            ->all();

        $ownedCosmetics = DB::table('fantasy_cosmetics')
            ->where('fantasy_manager_id', $manager->id)
            ->get()
            ->groupBy('cosmetic_type')
            ->map(fn($rows) => $rows->pluck('cosmetic_key')->values()->all())
            ->all();

        $communityPot = (float) DB::table('fantasy_paypal_orders')
            ->where('status', 'completed')
            ->sum('pot_contribution');

        $products = [];
        foreach (self::PRODUCTS as $key => $p) {
            $alreadyOwned = !$p['repeatable'] && in_array($key, $ownedOrders, true);
            if ($key === 'season_pass_cosmetic' && $manager->has_season_pass) {
                $alreadyOwned = true;
            }
            if ($key === 'qol_pro_pack' && $manager->has_qol_pro) {
                $alreadyOwned = true;
            }

            $products[] = [
                'key'         => $key,
                'type'        => $p['type'],
                'title'       => $p['title'],
                'description' => $p['description'],
                'price'       => $p['price'],
                'pot_percent' => (int) round($p['pot_ratio'] * 100),
                'repeatable'  => $p['repeatable'],
                'owned'       => $alreadyOwned,
            ];
        }

        $seasonPassTiers = array_map(function ($tier) use ($manager) {
            return array_merge($tier, [
                'unlocked' => $manager->has_season_pass && ((int) $manager->total_points >= $tier['points_required']),
            ]);
        }, self::SEASON_PASS_TIERS);

        return [
            'paypal' => [
                'configured' => $this->paypalService->isConfigured(),
                'client_id'  => $this->paypalService->getClientId(),
                'currency'   => $this->paypalService->getCurrency(),
                'mode'       => $this->paypalService->getMode(),
            ],
            'community_pot' => [
                'amount' => round($communityPot, 2),
                'goal'   => 250.00,
            ],
            'products' => $products,
            'owned_cosmetics' => [
                'theme'      => array_values(array_unique(array_merge(['default'], $ownedCosmetics['theme'] ?? []))),
                'card_frame' => array_values(array_unique(array_merge(['default'], $ownedCosmetics['card_frame'] ?? []))),
                'badge'      => $ownedCosmetics['badge'] ?? [],
            ],
            'cosmetic_labels' => self::COSMETIC_LABELS,
            'active' => [
                'theme'           => $manager->active_theme ?: 'default',
                'card_frame'      => $manager->active_card_frame ?: 'default',
                'sponsor_badge'   => $manager->sponsor_badge,
                'has_season_pass' => (bool) $manager->has_season_pass,
                'has_qol_pro'     => (bool) $manager->has_qol_pro,
            ],
            'season_pass' => [
                'active' => (bool) $manager->has_season_pass,
                'points' => (int) $manager->total_points,
                'tiers'  => $seasonPassTiers,
            ],
        ];
    }

    /**
     * Crea una orden PayPal v2 para un producto no-P2W del Fantasy.
     */
    public function createPayPalOrder(FantasyManager $manager, string $productKey): array
    {
        if (!isset(self::PRODUCTS[$productKey])) {
            throw new Exception('Producto no válido.');
        }

        $product = self::PRODUCTS[$productKey];

        if (!$product['repeatable']) {
            $alreadyOwned = DB::table('fantasy_paypal_orders')
                ->where('fantasy_manager_id', $manager->id)
                ->where('product_key', $productKey)
                ->where('status', 'completed')
                ->exists();

            if ($alreadyOwned) {
                throw new Exception('Ya posees este producto en tu cuenta.');
            }
        }

        $customId = "fantasy:{$manager->id}:{$productKey}";
        $order = $this->paypalService->createOrder(
            (float) $product['price'],
            'SBBL Fantasy — ' . $product['title'],
            $customId,
            $productKey
        );

        $orderId = (string) ($order['id'] ?? '');
        if ($orderId === '') {
            throw new Exception('PayPal no devolvió un ID de orden válido.');
        }

        DB::table('fantasy_paypal_orders')->insert([
            'user_id'            => $manager->user_id,
            'fantasy_manager_id' => $manager->id,
            'product_key'        => $productKey,
            'product_type'       => $product['type'],
            'gross_amount'       => $product['price'],
            'fee'                => 0,
            'net_amount'         => 0,
            'pot_contribution'   => 0,
            'paypal_order_id'    => $orderId,
            'status'             => 'pending',
            'created_at'         => now(),
            'updated_at'         => now(),
        ]);

        return ['order_id' => $orderId];
    }

    /**
     * Captura, verifica, registra en Tesorería y desbloquea los cosméticos/QoL de forma atómica.
     */
    public function capturePayPalOrder(FantasyManager $manager, string $orderId): array
    {
        $orderRow = DB::table('fantasy_paypal_orders')
            ->where('paypal_order_id', $orderId)
            ->where('fantasy_manager_id', $manager->id)
            ->first();

        if (!$orderRow) {
            throw new Exception('Orden de Fantasy no encontrada.');
        }

        if ($orderRow->status === 'completed') {
            return ['message' => 'Pago ya procesado anteriormente.', 'already_completed' => true];
        }

        $product = self::PRODUCTS[$orderRow->product_key] ?? null;
        if (!$product) {
            throw new Exception('Producto asociado no encontrado.');
        }

        $orderData = $this->paypalService->captureOrder($orderId);
        $verified = $this->paypalService->extractVerifiedCapture($orderData, (float) $product['price']);

        $gross = (float) $verified['gross_amount'];
        $fee = (float) $verified['fee'];
        $net = (float) $verified['net_amount'];
        $potContribution = round(max(0, $net * (float) $product['pot_ratio']), 2);

        DB::transaction(function () use ($manager, $orderRow, $product, $verified, $gross, $fee, $net, $potContribution) {
            $lockedOrder = DB::table('fantasy_paypal_orders')
                ->where('id', $orderRow->id)
                ->lockForUpdate()
                ->first();

            if ($lockedOrder->status === 'completed') {
                return;
            }

            $lockedManager = FantasyManager::where('id', $manager->id)->lockForUpdate()->first();

            DB::table('fantasy_paypal_orders')
                ->where('id', $lockedOrder->id)
                ->update([
                    'gross_amount'      => $gross,
                    'fee'               => $fee,
                    'net_amount'        => $net,
                    'pot_contribution'  => $potContribution,
                    'paypal_capture_id' => $verified['capture_id'],
                    'status'            => 'completed',
                    'updated_at'        => now(),
                ]);

            // Desbloquear cosméticos del producto
            foreach ($product['grants'] as $grant) {
                DB::table('fantasy_cosmetics')->updateOrInsert(
                    [
                        'fantasy_manager_id' => $lockedManager->id,
                        'cosmetic_type'      => $grant['type'],
                        'cosmetic_key'       => $grant['key'],
                    ],
                    [
                        'source'     => 'paypal',
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );

                if ($grant['type'] === 'badge') {
                    $label = self::COSMETIC_LABELS['badge'][$grant['key']] ?? $grant['key'];
                    $lockedManager->sponsor_badge = $label;
                }
            }

            if ($lockedOrder->product_key === 'season_pass_cosmetic') {
                $lockedManager->has_season_pass = true;
            }

            if ($lockedOrder->product_key === 'qol_pro_pack') {
                $lockedManager->has_qol_pro = true;
            }

            $lockedManager->save();

            if ($lockedManager->has_season_pass) {
                $this->syncSeasonPassUnlocks($lockedManager);
            }

            // Registrar ingreso en Tesorería SBBL
            $category = $product['type'] === 'donation' ? 'Fantasy Bote' : 'Fantasy Cosméticos';
            $this->treasuryService->recordPayPalIncome([
                'category'          => $category,
                'gross_amount'      => $gross,
                'fee'               => $fee,
                'net_amount'        => $net,
                'description'       => "SBBL Fantasy: {$product['title']}",
                'notes'             => "Aportación al Bote Comunitario: {$potContribution} EUR",
                'paypal_order_id'   => $lockedOrder->paypal_order_id,
                'paypal_capture_id' => $verified['capture_id'],
                'user_id'           => $lockedManager->user_id,
            ]);
        });

        return [
            'message'          => "¡Gracias por apoyar a la SBBL! {$product['title']} desbloqueado.",
            'pot_contribution' => $potContribution,
        ];
    }

    /**
     * C.3 Analítica Pro de ROI y rendimiento del mánager.
     */
    public function getProAnalytics(FantasyManager $manager, FantasyService $fantasyService): array
    {
        $metricsMap = $fantasyService->getAllPlayerMetrics();
        $roster = FantasyRoster::where('fantasy_manager_id', $manager->id)->with('player.user:id,name')->get();

        $totalInvested = 0;
        $totalCurrentValue = 0;
        $rosterRoi = [];

        foreach ($roster as $card) {
            $buy = (int) $card->buy_price;
            $current = (int) ($metricsMap[(int) $card->fantasy_real_player_id]['dynamic_price'] ?? $buy);
            $diff = $current - $buy;
            $roiPct = $buy > 0 ? round(($diff / $buy) * 100, 1) : 0.0;

            $totalInvested += $buy;
            $totalCurrentValue += $current;

            $rosterRoi[] = [
                'name'          => $card->player && $card->player->user ? $card->player->user->name : 'Blader',
                'status'        => $card->status,
                'buy_price'     => $buy,
                'current_value' => $current,
                'diff'          => $diff,
                'roi_pct'       => $roiPct,
            ];
        }

        usort($rosterRoi, fn($a, $b) => $b['diff'] <=> $a['diff']);

        $eventLogs = DB::table('points_log')
            ->where('user_id', $manager->user_id)
            ->where('modo', 'fantasy_reward')
            ->selectRaw('event_id, SUM(puntos) as pts')
            ->groupBy('event_id')
            ->get();

        $avgPerEvent = $eventLogs->count() > 0 ? round($eventLogs->avg('pts'), 1) : 0.0;
        $bestEvent = $eventLogs->count() > 0 ? (int) $eventLogs->max('pts') : 0;

        $top10Avg = (float) (DB::table('fantasy_managers')
            ->orderByDesc('total_points')
            ->limit(10)
            ->avg('total_points') ?? 0);

        return [
            'total_invested'      => $totalInvested,
            'total_current_value' => $totalCurrentValue,
            'net_profit'          => $totalCurrentValue - $totalInvested,
            'portfolio_roi_pct'   => $totalInvested > 0 ? round((($totalCurrentValue - $totalInvested) / $totalInvested) * 100, 1) : 0.0,
            'events_scored'       => $eventLogs->count(),
            'avg_points_event'    => $avgPerEvent,
            'best_event_points'   => $bestEvent,
            'my_total_points'     => (int) $manager->total_points,
            'top10_avg_points'    => round($top10Avg, 1),
            'roster_roi'          => $rosterRoi,
        ];
    }
}
