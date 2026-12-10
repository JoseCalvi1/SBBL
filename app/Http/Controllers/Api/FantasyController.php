<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FantasyItem;
use App\Models\FantasyManager;
use App\Models\FantasyRealPlayer;
use App\Models\FantasyRoster;
use App\Services\Fantasy\FantasyService;
use App\Services\Subscription\SubscriptionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FantasyController extends Controller
{
    private FantasyService $fantasyService;

    public function __construct(FantasyService $fantasyService)
    {
        $this->fantasyService = $fantasyService;
    }

    public function getMyTeam()
    {
        $manager = FantasyManager::where('user_id', Auth::id())->first();
        if (!$manager) {
            return response()->json(['error' => 'No mánager profile'], 400);
        }

        $todosLosObjetos = FantasyItem::where('fantasy_manager_id', $manager->id)->get();
        $metricsMap = $this->fantasyService->getAllPlayerMetrics();

        $roster = FantasyRoster::where('fantasy_manager_id', $manager->id)
            ->with('player.user')
            ->get()
            ->map(function ($carta) use ($todosLosObjetos, $metricsMap) {
                $equipados = $todosLosObjetos->where('fantasy_roster_id', $carta->id);

                $carta->equipped_items = [
                    'lanzador'   => $equipados->where('slot_type', 'lanzador')->first(),
                    'equipacion' => $equipados->where('slot_type', 'equipacion')->first(),
                    'guantes'    => $equipados->where('slot_type', 'guantes')->first(),
                    'mascara'    => $equipados->where('slot_type', 'mascara')->first(),
                ];

                if ($carta->player) {
                    $carta->player->detailed_stats = $metricsMap[(int) $carta->player->id]
                        ?? $this->fantasyService->getMetricsForPlayer($carta->player);
                }

                return $carta;
            });

        $inventarioLibre = $todosLosObjetos->whereNull('fantasy_roster_id')->values();

        $rewardsService = app(\App\Services\Fantasy\FantasyRewardsService::class);

        return response()->json([
            'roster'             => $roster,
            'inventory_items'    => $inventarioLibre,
            'wallet'             => ['coins' => $manager->coins_balance, 'gems' => $manager->gems_balance],
            'total_points'       => (int) $manager->total_points,
            'last_round_summary' => $this->fantasyService->getLastRoundSummary($manager),
            'weekly_duel'        => $rewardsService->getOrCreateCurrentDuel($manager),
            'cosmetics'          => [
                'theme'                => $manager->active_theme ?: 'default',
                'card_frame'           => $manager->active_card_frame ?: 'default',
                'sponsor_badge'        => $manager->sponsor_badge,
                'has_season_pass'      => (bool) $manager->has_season_pass,
                'has_qol_pro'          => (bool) $manager->has_qol_pro,
                'monthly_titles_count' => (int) ($manager->monthly_titles_count ?? 0),
                'h2h_wins'             => (int) ($manager->h2h_wins ?? 0),
                'h2h_win_streak'       => (int) ($manager->h2h_win_streak ?? 0),
            ],
        ]);
    }

    public function getMarketPlayers()
    {
        $manager = Auth::user()->fantasyManager;
        $myPlayerIds = $manager
            ? FantasyRoster::where('fantasy_manager_id', $manager->id)->pluck('fantasy_real_player_id')
            : collect();

        $marketPlayers = FantasyRealPlayer::whereNotIn('id', $myPlayerIds)
            ->where('is_active', true)
            ->with('user:id,name')
            ->get();

        $metricsMap = $this->fantasyService->getAllPlayerMetrics();

        return $marketPlayers->map(function ($p) use ($metricsMap) {
            $metrics = $metricsMap[(int) $p->id] ?? $this->fantasyService->getMetricsForPlayer($p);

            return [
                'id'                 => $p->id,
                'name'               => $p->user ? $p->user->name : 'Blader #' . $p->id,
                'price'              => $metrics['dynamic_price'],
                'has_upcoming_event' => $metrics['has_upcoming_event'] ?? false,
                'is_active_player'   => $metrics['is_active_player'] ?? false,
                'detailed_stats'     => $metrics,
            ];
        })->values();
    }

    public function saveLineup(Request $request)
    {
        $validated = $request->validate([
            'roster'              => 'required|array',
            'roster.*.id'         => 'required|integer',
            'roster.*.status'     => 'required|in:starter,bench',
            'roster.*.is_captain' => 'sometimes|boolean',
        ]);

        $manager = Auth::user()->fantasyManager;
        if (!$manager) {
            return response()->json(['error' => 'No mánager profile'], 400);
        }

        $rosterData = $validated['roster'];
        $startersCount = 0;
        $captainsCount = 0;

        foreach ($rosterData as $item) {
            if ($item['status'] === 'starter') {
                $startersCount++;
                if (!empty($item['is_captain'])) {
                    $captainsCount++;
                }
            } elseif (!empty($item['is_captain'])) {
                return response()->json(['error' => 'Solo un titular puede ser capitán.'], 422);
            }
        }

        if ($startersCount > 3) {
            return response()->json(['error' => 'Máximo 3 titulares permitidos.'], 422);
        }

        if ($captainsCount > 1) {
            return response()->json(['error' => 'Solo puedes asignar 1 capitán.'], 422);
        }

        DB::transaction(function () use ($rosterData, $manager) {
            foreach ($rosterData as $item) {
                FantasyRoster::where('id', $item['id'])
                    ->where('fantasy_manager_id', $manager->id)
                    ->update([
                        'status'     => $item['status'],
                        'is_captain' => ($item['status'] === 'starter') && !empty($item['is_captain']),
                    ]);
            }
        });

        return response()->json(['message' => '¡Alineación y Capitán guardados!']);
    }

    public function buyPlayer(Request $request)
    {
        $request->validate(['player_id' => 'required|integer|exists:fantasy_real_players,id']);

        $playerToBuy = FantasyRealPlayer::findOrFail($request->player_id);
        $metrics = $this->fantasyService->getMetricsForPlayer($playerToBuy);
        $precioDinamico = $metrics['dynamic_price'];

        return DB::transaction(function () use ($playerToBuy, $precioDinamico) {
            $manager = FantasyManager::where('user_id', Auth::id())->lockForUpdate()->first();
            if (!$manager) {
                return response()->json(['error' => 'No mánager profile'], 400);
            }

            if ($manager->coins_balance < $precioDinamico) {
                return response()->json(['error' => 'Fondos insuficientes. Necesitas ' . $precioDinamico . ' créditos.'], 400);
            }

            $manager->decrement('coins_balance', $precioDinamico);

            FantasyRoster::create([
                'fantasy_manager_id'     => $manager->id,
                'fantasy_real_player_id' => $playerToBuy->id,
                'status'                 => 'bench',
                'buy_price'              => $precioDinamico,
            ]);

            return response()->json(['message' => '¡Fichaje completado por ' . $precioDinamico . ' créditos!']);
        });
    }

    public function sellPlayer(Request $request)
    {
        $request->validate(['roster_id' => 'required|integer']);

        return DB::transaction(function () use ($request) {
            $manager = FantasyManager::where('user_id', Auth::id())->lockForUpdate()->first();
            if (!$manager) {
                return response()->json(['error' => 'No mánager profile'], 400);
            }

            $rosterItem = FantasyRoster::with('player')
                ->where('id', $request->roster_id)
                ->where('fantasy_manager_id', $manager->id)
                ->lockForUpdate()
                ->first();

            if (!$rosterItem) {
                return response()->json(['error' => 'Jugador no encontrado en tu equipo'], 404);
            }

            $metrics = $rosterItem->player
                ? $this->fantasyService->getMetricsForPlayer($rosterItem->player)
                : ['dynamic_price' => $rosterItem->buy_price];
            $sellPrice = (int) round($metrics['dynamic_price'] * 0.8);

            $manager->increment('coins_balance', $sellPrice);
            $rosterItem->delete();

            return response()->json([
                'message'    => '¡Jugador vendido por ' . $sellPrice . ' créditos!',
                'sell_price' => $sellPrice,
            ]);
        });
    }

    public function getRanking()
    {
        $managers = DB::table('fantasy_managers')
            ->join('users', 'fantasy_managers.user_id', '=', 'users.id')
            ->where(function ($q) {
                $q->where('fantasy_managers.total_points', '>', 0)
                  ->orWhereExists(function ($sub) {
                      $sub->select(DB::raw(1))
                          ->from('fantasy_rosters')
                          ->whereColumn('fantasy_rosters.fantasy_manager_id', 'fantasy_managers.id');
                  });
            })
            ->select(
                'users.id',
                'users.name',
                'fantasy_managers.total_points as points',
                'fantasy_managers.sponsor_badge',
                'fantasy_managers.monthly_titles_count'
            )
            ->orderByDesc('fantasy_managers.total_points')
            ->orderBy('users.name')
            ->limit(200)
            ->get();

        $tiersMap = app(SubscriptionService::class)
            ->getActiveTiersByUserIds($managers->pluck('id')->all());

        $finalRanking = $managers->values()->map(function ($row, $index) use ($tiersMap) {
            return [
                'id'                   => (int) $row->id,
                'name'                 => $row->name,
                'aura_tier'            => $tiersMap[$row->id] ?? null,
                'sponsor_badge'        => $row->sponsor_badge,
                'monthly_titles_count' => (int) ($row->monthly_titles_count ?? 0),
                'points'               => (int) ($row->points ?? 0),
                'position'             => $index + 1,
            ];
        });

        return response()->json($finalRanking->toArray());
    }

    public function openGachaPack(Request $request)
    {
        $validated = $request->validate([
            'type'   => 'sometimes|in:standard,premium',
            'amount' => 'sometimes|integer|in:1,10',
        ]);

        $tipo = $validated['type'] ?? 'standard';
        $cantidad = (int) ($validated['amount'] ?? 1);

        if ($tipo === 'premium') {
            $costeGemas = ($cantidad === 10) ? 850 : (100 * $cantidad);
        } else {
            $costeGemas = ($cantidad === 10) ? 350 : (40 * $cantidad);
        }
        $multiplicador = ($tipo === 'premium') ? 1.2 : 1.0;

        return DB::transaction(function () use ($tipo, $costeGemas, $cantidad, $multiplicador) {
            $manager = FantasyManager::where('user_id', Auth::id())->lockForUpdate()->first();
            if (!$manager) {
                $manager = FantasyManager::create([
                    'user_id'       => Auth::id(),
                    'coins_balance' => 500,
                    'gems_balance'  => 100,
                    'total_points'  => 0,
                ]);
            }

            if ($manager->gems_balance < $costeGemas) {
                return response()->json(['error' => 'No tienes Gemas suficientes.'], 400);
            }

            $manager->decrement('gems_balance', $costeGemas);

            $mercado = $this->getMarketPlayers()->toArray();

            // 1. Priorizar jugadores activos con >= 3 pts recientes; si no hay suficientes, activos; si no, todo el mercado
            $mercadoFiltrado = array_filter($mercado, function ($p) {
                $puntos = $p['detailed_stats']['total_last_5'] ?? 0;
                $isActive = $p['is_active_player'] ?? false;
                return $isActive && $puntos >= 3;
            });

            if (empty($mercadoFiltrado)) {
                $mercadoFiltrado = array_filter($mercado, fn($p) => !empty($p['is_active_player']));
            }

            if (empty($mercadoFiltrado)) {
                $mercadoFiltrado = $mercado;
            }

            // 2. Ordenar por precio descendente y quedarnos con el Top 80 activo
            usort($mercadoFiltrado, fn($a, $b) => ($b['price'] ?? 0) <=> ($a['price'] ?? 0));
            $poolGacha = array_slice($mercadoFiltrado, 0, 80);

            $existingPlayerIds = FantasyRoster::where('fantasy_manager_id', $manager->id)
                ->pluck('fantasy_real_player_id')
                ->flip()
                ->all();

            $raritiesRolled = [];
            for ($i = 0; $i < $cantidad; $i++) {
                $tirada = random_int(1, 100);
                $rareza = 'COMÚN';
                if ($tirada > 75 && $tirada <= 90) {
                    $rareza = 'RARO';
                } elseif ($tirada > 90 && $tirada <= 98) {
                    $rareza = 'ÉPICO';
                } elseif ($tirada > 98) {
                    $rareza = 'LEGENDARIO';
                }
                $raritiesRolled[] = $rareza;
            }

            // Garantizado en x10: Estándar => al menos 1 RARO+; Premium => al menos 1 ÉPICO+
            if ($cantidad === 10) {
                if ($tipo === 'premium') {
                    $hasEpicPlus = collect($raritiesRolled)->contains(fn($r) => in_array($r, ['ÉPICO', 'LEGENDARIO'], true));
                    if (!$hasEpicPlus) {
                        $raritiesRolled[9] = 'ÉPICO';
                    }
                } else {
                    $hasRarePlus = collect($raritiesRolled)->contains(fn($r) => in_array($r, ['RARO', 'ÉPICO', 'LEGENDARIO'], true));
                    if (!$hasRarePlus) {
                        $raritiesRolled[9] = 'RARO';
                    }
                }
            }

            $resultados = [];

            foreach ($raritiesRolled as $rareza) {
                $jugadoresPosibles = array_filter($poolGacha, fn($p) => ($p['detailed_stats']['rarity'] ?? 'COMÚN') === $rareza);
                if (empty($jugadoresPosibles)) {
                    $jugadoresPosibles = $poolGacha;
                }

                $jugadorPremiado = $jugadoresPosibles[array_rand($jugadoresPosibles)];
                $isDuplicate = isset($existingPlayerIds[$jugadorPremiado['id']]);
                $existingPlayerIds[$jugadorPremiado['id']] = true;

                $nuevoRoster = FantasyRoster::create([
                    'fantasy_manager_id'     => $manager->id,
                    'fantasy_real_player_id' => $jugadorPremiado['id'],
                    'status'                 => 'bench',
                    'buy_price'              => $jugadorPremiado['price'],
                    'is_captain'             => false,
                    'level_multiplier'       => $multiplicador,
                ]);

                $jugadorPremiado['roster_id'] = $nuevoRoster->id;
                $jugadorPremiado['is_duplicate'] = $isDuplicate;
                $jugadorPremiado['level_multiplier'] = $multiplicador;

                $resultados[] = $jugadorPremiado;
            }

            return response()->json(['players' => $resultados]);
        });
    }

    public function bulkSellPlayers(Request $request)
    {
        $validated = $request->validate([
            'roster_ids'   => 'required|array|min:1',
            'roster_ids.*' => 'integer',
        ]);

        return DB::transaction(function () use ($validated) {
            $manager = FantasyManager::where('user_id', Auth::id())->lockForUpdate()->first();
            if (!$manager) {
                return response()->json(['error' => 'No tienes cuenta de Mánager iniciada.'], 400);
            }

            $rosters = FantasyRoster::with('player')
                ->whereIn('id', $validated['roster_ids'])
                ->where('fantasy_manager_id', $manager->id)
                ->where('status', 'bench')
                ->lockForUpdate()
                ->get();

            if ($rosters->isEmpty()) {
                return response()->json(['error' => 'No se encontraron esos jugadores en tu banquillo.'], 400);
            }

            $metricsMap = $this->fantasyService->getAllPlayerMetrics();
            $totalGanado = 0;

            foreach ($rosters as $r) {
                $dynamicPrice = $metricsMap[(int) $r->fantasy_real_player_id]['dynamic_price'] ?? $r->buy_price;
                $totalGanado += (int) round($dynamicPrice * 0.8);
                $r->delete();
            }

            $manager->increment('coins_balance', $totalGanado);

            return response()->json([
                'message' => '¡Vendidos ' . $rosters->count() . " Bladers por $totalGanado Créditos!",
            ]);
        });
    }

    public function getHistory()
    {
        $manager = Auth::user()->fantasyManager;
        if (!$manager) {
            return response()->json([]);
        }

        $logs = DB::table('points_log')
            ->where('user_id', $manager->user_id)
            ->where('modo', 'fantasy_reward')
            ->orderByDesc('created_at')
            ->get();

        $eventIds = $logs->pluck('event_id')->unique()->filter()->values()->all();
        $lineupsByEvent = collect();

        if (!empty($eventIds)) {
            $lineupsByEvent = DB::table('fantasy_event_lineups')
                ->join('users', 'fantasy_event_lineups.fantasy_real_player_id', '=', 'users.id')
                ->whereIn('fantasy_event_lineups.event_id', $eventIds)
                ->where('fantasy_event_lineups.fantasy_manager_id', $manager->id)
                ->select(
                    'fantasy_event_lineups.event_id',
                    'users.name as player_name',
                    'fantasy_event_lineups.is_captain',
                    'fantasy_event_lineups.level_multiplier'
                )
                ->get()
                ->groupBy('event_id');
        }

        $historial = $logs->map(function ($log) use ($lineupsByEvent) {
            return [
                'event_id'     => $log->event_id,
                'total_points' => $log->puntos,
                'date'         => Carbon::parse($log->created_at)->format('d/m/Y'),
                'lineup'       => $lineupsByEvent->get($log->event_id, collect())->values(),
            ];
        })->values();

        return response()->json($historial);
    }

    public function claimDailyReward()
    {
        return DB::transaction(function () {
            $manager = FantasyManager::where('user_id', Auth::id())->lockForUpdate()->first();
            if (!$manager) {
                return response()->json(['error' => 'No manager found.'], 400);
            }

            $today = Carbon::today();
            $lastReward = $manager->last_login_reward_at ? Carbon::parse($manager->last_login_reward_at)->startOfDay() : null;

            if ($lastReward && $lastReward->equalTo($today)) {
                return response()->json(['status' => 'already_claimed']);
            }

            if ($lastReward && $lastReward->equalTo($today->copy()->subDay())) {
                $manager->login_streak += 1;
            } else {
                $manager->login_streak = 1;
            }

            $streakDay = (($manager->login_streak - 1) % 7) + 1;
            $coinsReward = 0;
            $gemsReward = 0;

            switch ($streakDay) {
                case 1: $coinsReward = 100; break;
                case 2: $coinsReward = 200; break;
                case 3: $coinsReward = 300; break;
                case 4: $gemsReward = 50; break;
                case 5: $coinsReward = 400; break;
                case 6: $coinsReward = 500; break;
                case 7: $gemsReward = 100; break;
            }

            if ($coinsReward > 0) {
                $manager->coins_balance += $coinsReward;
            }
            if ($gemsReward > 0) {
                $manager->gems_balance += $gemsReward;
            }

            $manager->last_login_reward_at = $today->toDateString();
            $manager->save();

            return response()->json([
                'status' => 'claimed',
                'day'    => $streakDay,
                'coins'  => $coinsReward,
                'gems'   => $gemsReward,
                'wallet' => [
                    'coins' => $manager->coins_balance,
                    'gems'  => $manager->gems_balance,
                ],
            ]);
        });
    }

    public function fusePlayers(Request $request)
    {
        $realPlayerId = $request->input('fantasy_real_player_id');
        $currentLevel = (float) $request->input('current_level', 1.0);

        if (!$realPlayerId) {
            return response()->json(['error' => 'ID de jugador no válido.'], 400);
        }

        $nextLevel = 1.2;
        $nombreRango = 'Premium (x1.2)';

        if ($currentLevel == 1.2) {
            $nextLevel = 1.5;
            $nombreRango = 'Súper Cibernético (x1.5)';
        } elseif ($currentLevel >= 1.5) {
            return response()->json(['error' => 'Este Blader ya ha alcanzado el nivel máximo de evolución.'], 400);
        }

        return DB::transaction(function () use ($realPlayerId, $currentLevel, $nextLevel, $nombreRango) {
            $manager = FantasyManager::where('user_id', Auth::id())->lockForUpdate()->first();
            if (!$manager) {
                return response()->json(['error' => 'No mánager profile'], 400);
            }

            $copias = FantasyRoster::where('fantasy_manager_id', $manager->id)
                ->where('fantasy_real_player_id', $realPlayerId)
                ->where('status', 'bench')
                ->where('level_multiplier', $currentLevel)
                ->lockForUpdate()
                ->take(3)
                ->get();

            if ($copias->count() < 3) {
                return response()->json(['error' => 'Necesitas al menos 3 copias idénticas de este mismo nivel en el banquillo.'], 400);
            }

            $precioCompraOriginal = $copias->first()->buy_price;

            foreach ($copias as $carta) {
                $carta->delete();
            }

            FantasyRoster::create([
                'fantasy_manager_id'     => $manager->id,
                'fantasy_real_player_id' => $realPlayerId,
                'status'                 => 'bench',
                'buy_price'              => $precioCompraOriginal,
                'is_captain'             => false,
                'level_multiplier'       => $nextLevel,
            ]);

            return response()->json([
                'message' => "🧬 ¡Mutación exitosa! Tu Blader ha evolucionado al rango: $nombreRango",
            ]);
        });
    }

    public function equipItem(Request $request)
    {
        $validated = $request->validate([
            'roster_id' => 'required|integer',
            'item_id'   => 'nullable|integer',
            'slot_type' => 'required|in:lanzador,equipacion,guantes,mascara',
        ]);

        $manager = FantasyManager::where('user_id', Auth::id())->first();
        if (!$manager) {
            return response()->json(['error' => 'No mánager profile'], 400);
        }

        $rosterId = $validated['roster_id'];
        $itemId = $validated['item_id'] ?? null;
        $slotType = $validated['slot_type'];

        $blader = FantasyRoster::where('id', $rosterId)->where('fantasy_manager_id', $manager->id)->first();
        if (!$blader) {
            return response()->json(['error' => 'Blader no encontrado en tu plantilla.'], 400);
        }

        if (!$itemId) {
            FantasyItem::where('fantasy_roster_id', $rosterId)
                ->where('slot_type', $slotType)
                ->update(['fantasy_roster_id' => null]);

            return response()->json(['message' => 'Objeto enviado de vuelta al inventario.']);
        }

        $item = FantasyItem::where('id', $itemId)
            ->where('fantasy_manager_id', $manager->id)
            ->where('slot_type', $slotType)
            ->first();

        if (!$item) {
            return response()->json(['error' => 'El objeto seleccionado no es válido para esta ranura.'], 400);
        }

        DB::transaction(function () use ($rosterId, $itemId, $slotType) {
            FantasyItem::where('fantasy_roster_id', $rosterId)
                ->where('slot_type', $slotType)
                ->update(['fantasy_roster_id' => null]);

            FantasyItem::where('id', $itemId)->update(['fantasy_roster_id' => null]);
            FantasyItem::where('id', $itemId)->update(['fantasy_roster_id' => $rosterId]);
        });

        return response()->json(['message' => '¡Equipamiento acoplado y calibrado con éxito!']);
    }

    public function openItemPack(Request $request)
    {
        $validated = $request->validate([
            'currency' => 'sometimes|in:coins,gems',
            'amount'   => 'sometimes|integer|in:1,5',
        ]);

        $currency = $validated['currency'] ?? 'coins';
        $amount = (int) ($validated['amount'] ?? 1);

        $costGems = ($amount === 5) ? 110 : 25;
        $costCoins = ($amount === 5) ? 900 : 200;

        return DB::transaction(function () use ($currency, $amount, $costGems, $costCoins) {
            $manager = FantasyManager::where('user_id', Auth::id())->lockForUpdate()->first();
            if (!$manager) {
                return response()->json(['error' => 'No se encontró el perfil de mánager.'], 400);
            }

            if ($currency === 'gems') {
                if ($manager->gems_balance < $costGems) {
                    return response()->json(['error' => "No tienes Gemas suficientes (Cuesta {$costGems} 💎)."], 400);
                }
                $manager->decrement('gems_balance', $costGems);
            } else {
                if ($manager->coins_balance < $costCoins) {
                    return response()->json(['error' => "No tienes Créditos suficientes (Cuesta {$costCoins} ⟠)."], 400);
                }
                $manager->decrement('coins_balance', $costCoins);
            }

            $slots = ['lanzador', 'equipacion', 'guantes', 'mascara'];
            $items = [];

            for ($i = 0; $i < $amount; $i++) {
                $slotElegido = $slots[array_rand($slots)];

                $tirada = random_int(1, 100);
                if ($tirada <= 70) {
                    $rareza = 'COMÚN';
                    $color = '#c5c6c7';
                    $mult = 1.01;
                    $nombres = [
                        'lanzador'   => 'Lanzador Ligero Proto',
                        'equipacion' => 'Camiseta SBBL de Entrenamiento',
                        'guantes'    => 'Guante de Agarre Básico',
                        'mascara'    => 'Visor de Datos Simple',
                    ];
                } elseif ($tirada <= 92) {
                    $rareza = 'RARO';
                    $color = '#66fcf1';
                    $mult = 1.03;
                    $nombres = [
                        'lanzador'   => 'String Launcher Custom',
                        'equipacion' => 'Sudadera Neón Espectador',
                        'guantes'    => 'Mitones de Cuero Reforzado',
                        'mascara'    => 'Máscara Antigas Filtrante',
                    ];
                } else {
                    $rareza = 'ÉPICO';
                    $color = '#e0129a';
                    $mult = 1.05;
                    $nombres = [
                        'lanzador'   => 'Lanzador Digital SBBL Pro',
                        'equipacion' => 'Chaqueta de Competición Élite',
                        'guantes'    => 'Guantelete de Titanio Termoajustado',
                        'mascara'    => 'Visor Holográfico Cyberpunk',
                    ];
                }

                $items[] = FantasyItem::create([
                    'fantasy_manager_id' => $manager->id,
                    'name'               => $nombres[$slotElegido],
                    'slot_type'          => $slotElegido,
                    'rarity'             => $rareza,
                    'rarity_color'       => $color,
                    'stat_multiplier'    => $mult,
                    'fantasy_roster_id'  => null,
                ]);
            }

            return response()->json([
                'message' => '¡Suministros desencriptados con éxito!',
                'item'    => $items[0],
                'items'   => $items,
                'wallet'  => ['coins' => $manager->coins_balance, 'gems' => $manager->gems_balance],
            ]);
        });
    }
}
