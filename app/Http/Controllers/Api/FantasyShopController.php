<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FantasyManager;
use App\Models\FantasyRoster;
use App\Services\Fantasy\FantasyRewardsService;
use App\Services\Fantasy\FantasyService;
use App\Services\Fantasy\FantasyShopService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FantasyShopController extends Controller
{
    private FantasyShopService $shopService;
    private FantasyRewardsService $rewardsService;
    private FantasyService $fantasyService;

    public function __construct(
        FantasyShopService $shopService,
        FantasyRewardsService $rewardsService,
        FantasyService $fantasyService
    ) {
        $this->shopService = $shopService;
        $this->rewardsService = $rewardsService;
        $this->fantasyService = $fantasyService;
    }

    private function getManager(): ?FantasyManager
    {
        return FantasyManager::where('user_id', Auth::id())->first();
    }

    // --- A.4 LOGROS Y 2.3 MISIONES SEMANALES ---
    public function getAchievements()
    {
        $manager = $this->getManager();
        if (!$manager) {
            return response()->json(['error' => 'No mánager profile'], 400);
        }

        return response()->json($this->rewardsService->getAchievementsStatus($manager));
    }

    public function claimAchievement(Request $request)
    {
        $validated = $request->validate(['achievement_key' => 'required|string|max:60']);

        try {
            $res = $this->rewardsService->claimAchievement(Auth::id(), $validated['achievement_key']);
            return response()->json($res);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function getWeeklyMissions()
    {
        $manager = $this->getManager();
        if (!$manager) {
            return response()->json(['error' => 'No mánager profile'], 400);
        }

        return response()->json($this->rewardsService->getWeeklyMissionsStatus($manager));
    }

    public function claimWeeklyMission(Request $request)
    {
        $validated = $request->validate(['mission_key' => 'required|string|max:40']);

        try {
            $res = $this->rewardsService->claimWeeklyMission(Auth::id(), $validated['mission_key']);
            return response()->json($res);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    // --- C.1 - C.4 TIENDA PAYPAL NO-P2W ---
    public function getShopCatalog()
    {
        $manager = $this->getManager();
        if (!$manager) {
            return response()->json(['error' => 'No mánager profile'], 400);
        }

        return response()->json($this->shopService->getShopCatalog($manager));
    }

    public function createPayPalOrder(Request $request)
    {
        $validated = $request->validate(['product_key' => 'required|string|max:60']);
        $manager = $this->getManager();
        if (!$manager) {
            return response()->json(['error' => 'No mánager profile'], 400);
        }

        try {
            return response()->json($this->shopService->createPayPalOrder($manager, $validated['product_key']));
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function capturePayPalOrder(Request $request)
    {
        $validated = $request->validate(['order_id' => 'required|string|max:64']);
        $manager = $this->getManager();
        if (!$manager) {
            return response()->json(['error' => 'No mánager profile'], 400);
        }

        try {
            return response()->json($this->shopService->capturePayPalOrder($manager, $validated['order_id']));
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function equipCosmetic(Request $request)
    {
        $validated = $request->validate([
            'cosmetic_type' => 'required|in:theme,card_frame,badge',
            'cosmetic_key'  => 'nullable|string|max:60',
        ]);

        $manager = $this->getManager();
        if (!$manager) {
            return response()->json(['error' => 'No mánager profile'], 400);
        }

        $type = $validated['cosmetic_type'];
        $key = $validated['cosmetic_key'] ?? null;

        if ($type === 'badge' && empty($key)) {
            $manager->sponsor_badge = null;
            $manager->save();
            return response()->json(['message' => 'Emblema desactivado.']);
        }

        if ($key !== 'default') {
            $owns = DB::table('fantasy_cosmetics')
                ->where('fantasy_manager_id', $manager->id)
                ->where('cosmetic_type', $type)
                ->where('cosmetic_key', $key)
                ->exists();

            if (!$owns) {
                return response()->json(['error' => 'No tienes desbloqueado este cosmético.'], 403);
            }
        }

        if ($type === 'theme') {
            $manager->active_theme = $key;
        } elseif ($type === 'card_frame') {
            $manager->active_card_frame = $key;
        } elseif ($type === 'badge') {
            $manager->sponsor_badge = FantasyShopService::COSMETIC_LABELS['badge'][$key] ?? $key;
        }

        $manager->save();

        return response()->json([
            'message' => 'Cosmético aplicado correctamente.',
            'active'  => [
                'theme'         => $manager->active_theme,
                'card_frame'    => $manager->active_card_frame,
                'sponsor_badge' => $manager->sponsor_badge,
            ],
        ]);
    }

    // --- C.3 QOL: PRESETS DE ALINEACIÓN ---
    public function getPresets()
    {
        $manager = $this->getManager();
        if (!$manager) {
            return response()->json(['error' => 'No mánager profile'], 400);
        }

        $presets = DB::table('fantasy_lineup_presets')
            ->where('fantasy_manager_id', $manager->id)
            ->orderByDesc('id')
            ->get()
            ->map(function ($p) {
                $p->starter_roster_ids = json_decode($p->starter_roster_ids, true) ?: [];
                return $p;
            });

        return response()->json([
            'max_slots'   => $manager->has_qol_pro ? 5 : 1,
            'has_qol_pro' => (bool) $manager->has_qol_pro,
            'presets'     => $presets,
        ]);
    }

    public function savePreset(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|min:2|max:50',
        ]);

        $manager = $this->getManager();
        if (!$manager) {
            return response()->json(['error' => 'No mánager profile'], 400);
        }

        $maxSlots = $manager->has_qol_pro ? 5 : 1;
        $currentCount = DB::table('fantasy_lineup_presets')
            ->where('fantasy_manager_id', $manager->id)
            ->count();

        if ($currentCount >= $maxSlots) {
            return response()->json([
                'error' => "Límite alcanzado ({$maxSlots} preset" . ($maxSlots > 1 ? 's' : '') . '). Desbloquea Terminal QoL Pro para tener hasta 5.',
            ], 403);
        }

        $starters = FantasyRoster::where('fantasy_manager_id', $manager->id)
            ->where('status', 'starter')
            ->get();

        if ($starters->isEmpty()) {
            return response()->json(['error' => 'Debes tener al menos 1 titular guardado para crear un preset.'], 422);
        }

        $captain = $starters->firstWhere('is_captain', true);

        DB::table('fantasy_lineup_presets')->insert([
            'fantasy_manager_id' => $manager->id,
            'name'               => trim($validated['name']),
            'starter_roster_ids' => json_encode($starters->pluck('id')->values()->all()),
            'captain_roster_id'  => $captain ? $captain->id : null,
            'created_at'         => now(),
            'updated_at'         => now(),
        ]);

        return response()->json(['message' => 'Preset de alineación guardado.']);
    }

    public function applyPreset(int $id)
    {
        $manager = $this->getManager();
        if (!$manager) {
            return response()->json(['error' => 'No mánager profile'], 400);
        }

        $preset = DB::table('fantasy_lineup_presets')
            ->where('id', $id)
            ->where('fantasy_manager_id', $manager->id)
            ->first();

        if (!$preset) {
            return response()->json(['error' => 'Preset no encontrado.'], 404);
        }

        $starterIds = array_slice(json_decode($preset->starter_roster_ids, true) ?: [], 0, 3);

        DB::transaction(function () use ($manager, $starterIds, $preset) {
            FantasyRoster::where('fantasy_manager_id', $manager->id)
                ->update(['status' => 'bench', 'is_captain' => false]);

            if (!empty($starterIds)) {
                FantasyRoster::where('fantasy_manager_id', $manager->id)
                    ->whereIn('id', $starterIds)
                    ->update(['status' => 'starter']);

                if ($preset->captain_roster_id && in_array($preset->captain_roster_id, $starterIds)) {
                    FantasyRoster::where('fantasy_manager_id', $manager->id)
                        ->where('id', $preset->captain_roster_id)
                        ->update(['is_captain' => true]);
                }
            }
        });

        return response()->json(['message' => "Alineación '{$preset->name}' aplicada."]);
    }

    public function deletePreset(int $id)
    {
        $manager = $this->getManager();
        if (!$manager) {
            return response()->json(['error' => 'No mánager profile'], 400);
        }

        DB::table('fantasy_lineup_presets')
            ->where('id', $id)
            ->where('fantasy_manager_id', $manager->id)
            ->delete();

        return response()->json(['message' => 'Preset eliminado.']);
    }

    // --- C.3 QOL: ANALÍTICA PRO DE ROI ---
    public function getProAnalytics()
    {
        $manager = $this->getManager();
        if (!$manager) {
            return response()->json(['error' => 'No mánager profile'], 400);
        }

        if (!$manager->has_qol_pro) {
            return response()->json(['error' => 'Requiere Terminal QoL Pro.'], 403);
        }

        return response()->json($this->shopService->getProAnalytics($manager, $this->fantasyService));
    }
}
