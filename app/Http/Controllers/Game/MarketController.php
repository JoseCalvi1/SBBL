<?php

namespace App\Http\Controllers\Game;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Team;
use App\Models\TeamActiveBuff;
use App\Models\TeamInventory;
use App\Models\User;
use App\Models\WordleWinner;
use App\Models\WordleWord;
use App\Models\Zone;
use App\Services\Conquest\ConquestService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MarketController extends Controller
{
    private ConquestService $conquestService;

    public function __construct(ConquestService $conquestService)
    {
        $this->conquestService = $conquestService;
    }

    public function index()
    {
        $user = Auth::user();
        $team = $user->active_team;

        $ctx = $this->conquestService->getTurnContext();
        $turnModifier = $ctx['modifier'];

        $items = Item::where('is_active', true)->get();
        $teamInventory = $team
            ? TeamInventory::with('item')->where('team_id', $team->id)->where('quantity', '>', 0)->get()
            : collect();
        $inventoryByItemId = $teamInventory->pluck('quantity', 'item_id');

        $activeBuffs = $team
            ? TeamActiveBuff::where('team_id', $team->id)->where('expires_at', '>', now())->get()
            : collect();

        $canSpin = (!$user->last_daily_reward_at || Carbon::parse($user->last_daily_reward_at)->diffInHours(now()) >= 24);
        $zones = Zone::orderBy('name')->get();
        $ownZones = $team ? $zones->where('team_id', $team->id)->values() : collect();
        $enemyZones = $team ? $zones->where('team_id', '!=', $team->id)->values() : $zones;

        $quotes = [
            'Cuanto más compras, más sube la demanda... y el precio.',
            'He notado que tu equipo acapara suministros. Eso te costará extra.',
            'El mercado fluctúa, Agente. Aprovecha cuando está bajo.',
            'Tengo lo que necesitas, pero la inflación no perdona.',
        ];
        $intendantQuote = $quotes[array_rand($quotes)];

        foreach ($items as $item) {
            $stock = (int) ($inventoryByItemId[$item->id] ?? 0);
            $dynamicData = $this->calculateDynamicCostFromStock($item, $team ? $stock : 0);

            $item->current_cost = $dynamicData['cost'];
            $item->inflation_percent = $dynamicData['inflation'];
            $item->stock_owned = $dynamicData['stock'];
        }

        $todayWord = WordleWord::where('scheduled_for', today())->first();
        $alreadyWon = WordleWinner::where('user_id', $user->id)
            ->where('won_at', today())
            ->exists();
        $upcomingWords = WordleWord::where('scheduled_for', '>=', today())
            ->orderBy('scheduled_for', 'asc')
            ->take(6)
            ->get();

        $isCaptain = $user->isCaptainOf($team);
        $canManageWordle = $user->hasAnyRole(['admin', 'editor']) || $user->id === 1;
        $cycleMissions = $this->conquestService->getCycleMissions($user, $ctx['start_date'], $ctx['current_round']);
        $achievements = $this->conquestService->getUserAchievements($user);
        $teamTreasury = $team ? (int) ($team->conquest_treasury ?? 0) : 0;

        return view('game.market', compact(
            'items', 'canSpin', 'zones', 'ownZones', 'enemyZones', 'intendantQuote',
            'todayWord', 'alreadyWon', 'upcomingWords',
            'team', 'activeBuffs', 'teamInventory',
            'isCaptain', 'canManageWordle', 'cycleMissions',
            'achievements', 'teamTreasury', 'turnModifier', 'ctx'
        ));
    }

    public function buy(Request $request)
    {
        $request->validate(['item_id' => 'required|integer|exists:items,id']);

        $user = Auth::user();
        $team = $user->active_team;
        $item = Item::where('is_active', true)->findOrFail($request->item_id);
        $useTreasury = (bool) $request->boolean('use_treasury', false);

        if (!$team) {
            return back()->with('error', 'Necesitas equipo para operar en el Mercado Negro.');
        }

        if ($useTreasury && !$user->isCaptainOf($team)) {
            return back()->with('error', 'Solo el Capitán puede gastar fondos de la Tesorería del equipo.');
        }

        if (!$useTreasury && !$user->profile) {
            return back()->with('error', 'Necesitas completar tu perfil de Blader antes de comprar suministros.');
        }

        try {
            $realCost = 0;

            DB::transaction(function () use ($user, $item, $team, $useTreasury, &$realCost) {
                $inventory = DB::table('team_inventory')
                    ->where('team_id', $team->id)
                    ->where('item_id', $item->id)
                    ->lockForUpdate()
                    ->first();

                $currentStock = $inventory ? (int) $inventory->quantity : 0;
                $dynamicData = $this->calculateDynamicCostFromStock($item, $currentStock);
                $realCost = $dynamicData['cost'];

                if ($useTreasury) {
                    $lockedTeam = Team::where('id', $team->id)->lockForUpdate()->first();
                    if ((int) $lockedTeam->conquest_treasury < $realCost) {
                        throw new \RuntimeException("TESORERÍA INSUFICIENTE. Se necesitan {$realCost} Lagartos.");
                    }
                    $lockedTeam->decrement('conquest_treasury', $realCost);
                } else {
                    if (!$user->payCoins($realCost)) {
                        throw new \RuntimeException("FONDOS INSUFICIENTES. Debido a la inflación, el precio actual es {$realCost} Lagartos.");
                    }
                }

                if ($inventory) {
                    DB::table('team_inventory')->where('id', $inventory->id)->increment('quantity');
                } else {
                    DB::table('team_inventory')->insert([
                        'team_id' => $team->id,
                        'item_id' => $item->id,
                        'quantity' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });

            $sourceLabel = $useTreasury ? 'con la Tesorería del equipo' : 'con tus fondos';
            return back()->with('success', "Has adquirido {$item->name} por {$realCost} Lagartos ({$sourceLabel}).");
        } catch (\Exception $e) {
            return back()->with('error', '⛔ ' . $e->getMessage());
        }
    }

    public function donateTreasury(Request $request)
    {
        $request->validate(['amount' => 'required|integer|min:10|max:5000']);

        $user = Auth::user();
        $team = $user->active_team;

        if (!$team) {
            return back()->with('error', 'Necesitas pertenecer a un equipo para donar a su tesorería.');
        }

        if (!$user->profile) {
            return back()->with('error', 'Necesitas un perfil activo para donar Lagartos.');
        }

        $amount = (int) $request->amount;

        try {
            DB::transaction(function () use ($user, $team, $amount) {
                $lockedTeam = Team::where('id', $team->id)->lockForUpdate()->first();
                if (!$user->payCoins($amount)) {
                    throw new \RuntimeException('No tienes suficientes Lagartos para esa donación.');
                }
                $lockedTeam->increment('conquest_treasury', $amount);
            });

            $this->conquestService->unlockAchievement($user->id, 'team_patron');

            return back()->with('success', "Has donado {$amount} Lagartos a la Tesorería de {$team->name}.");
        } catch (\Exception $e) {
            return back()->with('error', '⛔ ' . $e->getMessage());
        }
    }

    public function claimMission(Request $request)
    {
        $request->validate(['mission_code' => 'required|string|max:64']);

        $user = Auth::user();
        if (!$user->profile) {
            return back()->with('error', 'Necesitas completar tu perfil para reclamar recompensas.');
        }

        $ctx = $this->conquestService->getTurnContext();
        $turnNumber = $ctx['current_round'];
        $missions = collect($this->conquestService->getCycleMissions($user, $ctx['start_date'], $turnNumber));
        $mission = $missions->firstWhere('code', $request->mission_code);

        if (!$mission) {
            return back()->with('error', 'Misión no encontrada.');
        }

        if (!$mission['completed']) {
            return back()->with('error', 'Aún no has completado los requisitos de esta misión.');
        }

        try {
            DB::transaction(function () use ($user, $turnNumber, $mission) {
                $alreadyClaimed = DB::table('conquest_mission_claims')
                    ->where('user_id', $user->id)
                    ->where('turn_number', $turnNumber)
                    ->where('mission_code', $mission['code'])
                    ->lockForUpdate()
                    ->exists();

                if ($alreadyClaimed) {
                    throw new \RuntimeException('Ya has reclamado esta misión en este ciclo.');
                }

                DB::table('conquest_mission_claims')->insert([
                    'user_id' => $user->id,
                    'turn_number' => $turnNumber,
                    'mission_code' => $mission['code'],
                    'reward_coins' => $mission['reward'],
                    'claimed_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $user->addCoins((int) $mission['reward']);
            });

            return back()->with('success', "🎯 Misión «{$mission['title']}» completada: +{$mission['reward']} Lagartos.");
        } catch (\Exception $e) {
            return back()->with('error', '⛔ ' . $e->getMessage());
        }
    }

    public function spinRoulette()
    {
        $authUser = Auth::user();
        if (!$authUser->profile) {
            return response()->json(['error' => 'Necesitas tener un perfil creado para reclamar monedas.'], 422);
        }

        $ctx = $this->conquestService->getTurnContext();
        $isSupplyFever = (($ctx['modifier']['code'] ?? '') === 'supply_fever');

        try {
            $result = DB::transaction(function () use ($authUser, $isSupplyFever) {
                $user = User::where('id', $authUser->id)->lockForUpdate()->first();

                if ($user->last_daily_reward_at && Carbon::parse($user->last_daily_reward_at)->diffInHours(now()) < 24) {
                    return ['blocked' => true];
                }

                $rand = rand(1, 100);
                $reward = 0;
                $message = '';

                if ($user->faction === 'x') {
                    if ($rand <= 40) {
                        $reward = 50;
                        $message = '[Bonus X] Has encontrado suministros abandonados: +50 COINS.';
                    } elseif ($rand <= 80) {
                        $reward = 100;
                        $message = '[Bonus X] ¡Extracción limpia! Recompensa asegurada: +100 COINS.';
                    } elseif ($rand <= 90) {
                        $reward = 250;
                        $message = '[Bonus X] ¡Xtreme Dash! Has interceptado un convoy: +250 COINS.';
                    } else {
                        $reward = 500;
                        $message = '[Bonus X] ¡JACKPOT! Has hackeado la cuenta de ThuBerni15: +500 COINS.';
                    }
                } else {
                    if ($rand <= 30) {
                        $reward = 0;
                        $message = 'Parece que la incursión no ha salido bien.';
                    } elseif ($rand <= 60) {
                        $reward = 50;
                        $message = 'Has encontrado una billetera perdida: +50 COINS.';
                    } elseif ($rand <= 95) {
                        $reward = 100;
                        $message = '¡Buen trabajo mercenario! Recompensa estándar: +100 COINS.';
                    } else {
                        $reward = 500;
                        $message = '¡JACKPOT! Has hackeado la cuenta de ThuBerni15: +500 COINS.';
                    }
                }

                if ($isSupplyFever && $reward > 0) {
                    $reward *= 2;
                    $message .= " (⚡ Fiebre de Suministros x2 → +{$reward} COINS)";
                }

                if ($reward > 0) {
                    $user->addCoins($reward);
                }

                $user->last_daily_reward_at = now();
                $user->save();

                return [
                    'blocked' => false,
                    'reward' => $reward,
                    'message' => $message,
                    'new_balance' => $user->fresh()->coins,
                ];
            });

            if ($result['blocked']) {
                return response()->json(['error' => 'Ya has girado hoy. Vuelve mañana.'], 403);
            }

            return response()->json([
                'success' => true,
                'reward' => $result['reward'],
                'message' => $result['message'],
                'new_balance' => $result['new_balance'],
            ]);
        } catch (\Exception $e) {
            Log::error('Error en spinRoulette: ' . $e->getMessage());
            return response()->json(['error' => 'No se pudo procesar la incursión. Inténtalo de nuevo.'], 500);
        }
    }

    public function useRadar(Request $request)
    {
        $request->validate(['zone_slug' => 'required|exists:zones,slug']);

        $user = Auth::user();
        $team = $user->active_team;

        if (!$team) {
            return response()->json(['error' => 'No perteneces a ningún equipo activo.'], 403);
        }

        if (!$user->isCaptainOf($team)) {
            return response()->json(['error' => 'Solo el Capitán puede operar el satélite.'], 403);
        }

        $zone = Zone::where('slug', $request->zone_slug)->firstOrFail();

        try {
            $result = DB::transaction(function () use ($team, $zone) {
                $inventoryItem = TeamInventory::where('team_id', $team->id)
                    ->whereHas('item', fn ($q) => $q->where('code', 'intel_radar_zone'))
                    ->where('quantity', '>', 0)
                    ->lockForUpdate()
                    ->first();

                if (!$inventoryItem) {
                    return ['error' => 'No tienes satélites disponibles (Stock 0).', 'status' => 400];
                }

                // Comprobar si hay Jammer enemigo activo sobre esta provincia
                $jammed = DB::table('conquest_zone_effects')
                    ->where('zone_id', $zone->id)
                    ->where('effect_type', 'jammer')
                    ->where('team_id', '!=', $team->id)
                    ->where('expires_at', '>', now())
                    ->exists();

                $inventoryItem->decrement('quantity');

                if ($jammed) {
                    return ['jammed' => true];
                }

                $ctx = $this->conquestService->getTurnContext();
                $zoneStatsMap = $this->conquestService->buildZoneAttackStats(
                    $ctx['start_date'],
                    null,
                    null,
                    $zone->id,
                    null,
                    $ctx['modifier']['code'] ?? 'standard_war'
                );
                $zoneTeams = $zoneStatsMap[$zone->id]['teams'] ?? [];

                return [
                    'jammed' => false,
                    'data' => array_map(fn ($t) => [
                        'name' => $t['name'],
                        'color' => $t['color'],
                        'total_votes' => $t['votes'],
                    ], $zoneTeams),
                ];
            });

            if (isset($result['error'])) {
                return response()->json(['error' => $result['error']], $result['status']);
            }

            if (!empty($result['jammed'])) {
                return response()->json([
                    'success' => false,
                    'error' => '📡 SEÑAL INTERFERIDA: Un Jammer enemigo está bloqueando los sensores en ' . $zone->name . '.',
                ], 422);
            }

            return response()->json([
                'success' => true,
                'zone_name' => $zone->name,
                'data' => $result['data'],
            ]);
        } catch (\Exception $e) {
            Log::error('Error en useRadar: ' . $e->getMessage());
            return response()->json(['error' => 'Error interno del satélite. Inténtalo de nuevo más tarde.'], 500);
        }
    }

    public function useZoneEffect(Request $request)
    {
        $request->validate([
            'zone_slug' => 'required|exists:zones,slug',
            'effect_type' => 'required|in:fortify,jammer',
        ]);

        $user = Auth::user();
        $team = $user->active_team;

        if (!$team || !$user->isCaptainOf($team)) {
            return back()->with('error', '⛔ Solo el Capitán puede desplegar protocolos tácticos sobre provincias.');
        }

        $zone = Zone::where('slug', $request->zone_slug)->firstOrFail();
        $effectType = $request->effect_type;
        $itemCode = $effectType === 'fortify' ? 'fortify_zone' : 'jammer_zone';

        if ($effectType === 'fortify' && (int) $zone->team_id !== (int) $team->id) {
            return back()->with('error', '⛔ Solo puedes fortificar una provincia que pertenezca a tu equipo.');
        }

        $ctx = $this->conquestService->getTurnContext();

        try {
            DB::transaction(function () use ($team, $zone, $effectType, $itemCode, $ctx) {
                $inventoryItem = TeamInventory::where('team_id', $team->id)
                    ->whereHas('item', fn ($q) => $q->where('code', $itemCode))
                    ->where('quantity', '>', 0)
                    ->lockForUpdate()
                    ->first();

                if (!$inventoryItem) {
                    throw new \RuntimeException('No tienes unidades disponibles de este suministro.');
                }

                $alreadyActive = DB::table('conquest_zone_effects')
                    ->where('zone_id', $zone->id)
                    ->where('team_id', $team->id)
                    ->where('effect_type', $effectType)
                    ->where('expires_at', '>', now())
                    ->exists();

                if ($alreadyActive) {
                    throw new \RuntimeException("Este protocolo ya está activo en {$zone->name} este ciclo.");
                }

                DB::table('conquest_zone_effects')->insert([
                    'zone_id' => $zone->id,
                    'team_id' => $team->id,
                    'effect_type' => $effectType,
                    'expires_at' => $ctx['next_close'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $inventoryItem->decrement('quantity');
            });

            $label = $effectType === 'fortify' ? '🛡️ Fortificación (x1.5 DEF)' : '📡 Jammer Contraspionaje';
            return back()->with('success', "{$label} desplegado en {$zone->name} hasta el fin del ciclo.");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function useBlitz(Request $request)
    {
        $request->validate(['zone_slug' => 'required|exists:zones,slug']);

        $user = Auth::user();
        $team = $user->active_team;

        if (!$team) {
            return back()->with('error', 'Necesitas pertenecer a un equipo.');
        }

        $zone = Zone::where('slug', $request->zone_slug)->firstOrFail();
        if ((int) $zone->team_id === (int) $team->id) {
            return back()->with('error', 'No puedes atacar tu propia provincia.');
        }

        $ctx = $this->conquestService->getTurnContext();

        try {
            DB::transaction(function () use ($user, $team, $zone, $ctx) {
                $inventoryItem = TeamInventory::where('team_id', $team->id)
                    ->whereHas('item', fn ($q) => $q->where('code', 'blitz_deploy'))
                    ->where('quantity', '>', 0)
                    ->lockForUpdate()
                    ->first();

                if (!$inventoryItem) {
                    throw new \RuntimeException('Tu equipo no tiene Despliegue Relámpago en el arsenal.');
                }

                DB::table('conquest_votes')
                    ->where('user_id', $user->id)
                    ->where('created_at', '>=', $ctx['start_date'])
                    ->delete();

                DB::table('conquest_votes')->insert([
                    'user_id' => $user->id,
                    'zone_id' => $zone->id,
                    'team_id' => $team->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $inventoryItem->decrement('quantity');
            });

            return back()->with('success', "⚡ Despliegue Relámpago ejecutado: tu objetivo ahora es {$zone->name}.");
        } catch (\Exception $e) {
            return back()->with('error', '⛔ ' . $e->getMessage());
        }
    }

    public function activate(Request $request)
    {
        $request->validate(['inventory_id' => 'required|integer']);

        $user = Auth::user();
        $team = $user->active_team;

        if (!$team || !$user->isCaptainOf($team)) {
            return back()->with('error', '⛔ Solo el Comandante puede activar protocolos de guerra.');
        }

        $ctx = $this->conquestService->getTurnContext();

        try {
            $multiplier = 1.0;

            DB::transaction(function () use ($request, $team, $ctx, &$multiplier) {
                $inventoryItem = TeamInventory::with('item')
                    ->where('id', $request->inventory_id)
                    ->where('team_id', $team->id)
                    ->lockForUpdate()
                    ->first();

                if (!$inventoryItem || $inventoryItem->quantity < 1 || !$inventoryItem->item) {
                    throw new \RuntimeException('No hay stock de este suministro.');
                }

                $code = $inventoryItem->item->code;

                if (!str_starts_with($code, 'buff_')) {
                    throw new \RuntimeException('Este objeto se despliega con su botón específico en el arsenal.');
                }

                $exists = TeamActiveBuff::where('team_id', $team->id)
                    ->where('item_code', $code)
                    ->where('expires_at', '>', now())
                    ->exists();

                if ($exists) {
                    throw new \RuntimeException('⚠️ Este sistema YA está en línea. Espera al próximo ciclo.');
                }

                if (preg_match('/_([\d\.]+)$/', $code, $matches)) {
                    $multiplier = (float) $matches[1];
                }

                TeamActiveBuff::create([
                    'team_id' => $team->id,
                    'item_code' => $code,
                    'multiplier' => $multiplier,
                    'expires_at' => $ctx['next_close'],
                ]);

                $inventoryItem->decrement('quantity');
            });

            return back()->with('success', "SISTEMA ACTIVADO: Potencia aumentada (x{$multiplier}) hasta el fin del ciclo.");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    private function calculateDynamicCostFromStock(Item $item, int $stock): array
    {
        $inflationRate = 0.10;
        $multiplier = 1 + ($stock * $inflationRate);
        $newCost = (int) round($item->cost * $multiplier);

        return [
            'cost' => $newCost,
            'inflation' => (int) round(($stock * $inflationRate) * 100),
            'stock' => $stock,
        ];
    }

    public function storeWordle(Request $request)
    {
        $user = Auth::user();
        if (!$user->hasAnyRole(['admin', 'editor']) && $user->id !== 1) {
            abort(403);
        }

        $request->validate([
            'word' => 'required|alpha|min:3|max:12',
            'date' => 'required|date|after_or_equal:today',
        ]);

        WordleWord::updateOrCreate(
            ['scheduled_for' => $request->date],
            ['word' => strtoupper($request->word)]
        );

        return back()->with('success', 'Palabra del día programada.');
    }

    public function winWordle()
    {
        $user = Auth::user();
        if (!$user->profile) {
            return response()->json(['success' => false, 'message' => 'Necesitas un perfil activo para recibir monedas.'], 422);
        }

        $ctx = $this->conquestService->getTurnContext();
        $reward = (($ctx['modifier']['code'] ?? '') === 'supply_fever') ? 300 : 150;

        $claimed = DB::transaction(function () use ($user, $reward) {
            $exists = WordleWinner::where('user_id', $user->id)
                ->where('won_at', today())
                ->lockForUpdate()
                ->exists();

            if ($exists) {
                return false;
            }

            WordleWinner::create([
                'user_id' => $user->id,
                'won_at' => today(),
            ]);

            $user->addCoins($reward);
            return true;
        });

        if (!$claimed) {
            return response()->json(['success' => false, 'message' => 'Ya has reclamado este código hoy.']);
        }

        $this->conquestService->unlockAchievement($user->id, 'wordle_cipher');

        return response()->json([
            'success' => true,
            'message' => "{$reward} Lagartos añadidos.",
            'new_balance' => $user->fresh()->coins,
        ]);
    }

    public function deleteWordle($id)
    {
        $user = Auth::user();
        if (!$user->hasAnyRole(['admin', 'editor']) && $user->id !== 1) {
            abort(403);
        }

        $word = WordleWord::findOrFail($id);
        $word->delete();

        return back()->with('success', 'Frecuencia de cifrado eliminada del buffer.');
    }
}
