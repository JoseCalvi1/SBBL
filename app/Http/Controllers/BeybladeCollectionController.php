<?php

namespace App\Http\Controllers;

use App\Models\AssistBlade;
use App\Models\BeybladeCollection;
use App\Models\Bit;
use App\Models\Blade;
use App\Models\OverBlade;
use App\Models\Ratchet;
use App\Services\Analytics\BeyLabService;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BeybladeCollectionController extends Controller
{
    private const ALLOWED_TYPES = ['Blade', 'Over Blade', 'Ratchet', 'Bit', 'Assist Blade'];

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            if (!$user || (!$user->hasRole('admin') && !app(SubscriptionService::class)->hasAtLeast($user, 'plata'))) {
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => 'Requiere Aura Plata o superior.'], 403);
                }
                return redirect()->route('planes.index')
                    ->with('error', 'Mi Arsenal (Colección de Piezas) es una ventaja exclusiva de Aura Plata o superior.');
            }
            return $next($request);
        });
    }

    public function index(BeyLabService $beyLabService)
    {
        $userId = Auth::id();

        $blades        = Blade::orderBy('nombre_takara')->get()->toArray();
        $over_blades   = OverBlade::orderBy('nombre')->get()->toArray();
        $assist_blades = AssistBlade::orderBy('nombre')->get()->toArray();
        $ratchets      = Ratchet::orderBy('nombre')->get()->toArray();
        $bits          = Bit::orderBy('nombre')->get()->toArray();

        $myBlades = BeybladeCollection::where('type', 'Blade')
            ->where('user_id', $userId)
            ->with('partBlade')
            ->get()
            ->sortBy(fn($item) => $item->partBlade->nombre_takara ?? '');

        $myOverBlades = BeybladeCollection::where('type', 'Over Blade')
            ->where('user_id', $userId)
            ->with('partOverBlade')
            ->get()
            ->sortBy(fn($item) => $item->partOverBlade->nombre ?? '');

        $myRatchets = BeybladeCollection::where('type', 'Ratchet')
            ->where('user_id', $userId)
            ->with('partRatchet')
            ->get()
            ->sortBy(fn($item) => $item->partRatchet->nombre ?? '');

        $myBits = BeybladeCollection::where('type', 'Bit')
            ->where('user_id', $userId)
            ->with('partBit')
            ->get()
            ->sortBy(fn($item) => $item->partBit->nombre ?? '');

        $myAssistBlades = BeybladeCollection::where('type', 'Assist Blade')
            ->where('user_id', $userId)
            ->with('partAssistBlade')
            ->get()
            ->sortBy(fn($item) => $item->partAssistBlade->nombre ?? '');

        // KPIs del Arsenal
        $allCollections = collect()
            ->merge($myBlades)
            ->merge($myOverBlades)
            ->merge($myRatchets)
            ->merge($myBits)
            ->merge($myAssistBlades);

        $uniquePartsCount = $allCollections->count();
        $totalUnitsCount  = (int) $allCollections->sum(fn($i) => max(1, (int) ($i->quantity ?? 1)));

        $bladesWithWeight = $myBlades->filter(fn($i) => (float) ($i->weight ?? 0) > 0);
        $avgBladeWeight   = $bladesWithWeight->isNotEmpty() ? round($bladesWithWeight->avg('weight'), 2) : null;
        $heaviestBlade    = $bladesWithWeight->sortByDesc('weight')->first();

        $totalCatalogCount = count($blades) + count($over_blades) + count($ratchets) + count($bits) + count($assist_blades);
        $ownedCatalogUnique = $myBlades->pluck('part_id')->unique()->count()
            + $myOverBlades->pluck('part_id')->unique()->count()
            + $myRatchets->pluck('part_id')->unique()->count()
            + $myBits->pluck('part_id')->unique()->count()
            + $myAssistBlades->pluck('part_id')->unique()->count();
        $catalogCoverage = $totalCatalogCount > 0 ? round(($ownedCatalogUnique / $totalCatalogCount) * 100, 1) : 0;

        $arsenalStats = [
            'unique_parts'     => $uniquePartsCount,
            'total_units'      => $totalUnitsCount,
            'avg_blade_weight' => $avgBladeWeight,
            'heaviest_blade'   => $heaviestBlade ? [
                'name'   => $heaviestBlade->partBlade->nombre_takara ?? 'N/A',
                'weight' => (float) $heaviestBlade->weight,
            ] : null,
            'catalog_coverage' => $catalogCoverage,
            'owned_catalog'    => $ownedCatalogUnique,
            'total_catalog'    => $totalCatalogCount,
        ];

        // Cruce con Meta de Bey-Lab (cacheado 10 min en BeyLabService)
        $metaCombos = collect($beyLabService->getHubMeta(3, 'all'));
        $ownedBladeNames = $myBlades->map(fn($i) => mb_strtolower(trim((string) ($i->partBlade->nombre_takara ?? ''))))->filter()->flip();
        $ownedRatchetNames = $myRatchets->map(fn($i) => mb_strtolower(trim((string) ($i->partRatchet->nombre ?? ''))))->filter()->flip();
        $ownedBitNames = $myBits->map(fn($i) => mb_strtolower(trim((string) ($i->partBit->nombre ?? ''))))->filter()->flip();

        $metaPartsRank = [];
        $readyMetaCombos = [];
        $almostMetaCombos = [];

        foreach ($metaCombos as $idx => $combo) {
            $bLow = mb_strtolower(trim((string) $combo->blade));
            $rLow = mb_strtolower(trim((string) $combo->ratchet));
            $bitLow = mb_strtolower(trim((string) $combo->bit));

            // Guardamos la mejor posición Meta por pieza para mostrar badge en tablas
            if ($idx < 15) {
                $tierTag = $idx < 5 ? 'META S' : 'META A';
                $metaPartsRank['blade'][$bLow] = $metaPartsRank['blade'][$bLow] ?? $tierTag;
                $metaPartsRank['ratchet'][$rLow] = $metaPartsRank['ratchet'][$rLow] ?? $tierTag;
                $metaPartsRank['bit'][$bitLow] = $metaPartsRank['bit'][$bitLow] ?? $tierTag;
            }

            $hasB = isset($ownedBladeNames[$bLow]);
            $hasR = isset($ownedRatchetNames[$rLow]);
            $hasBit = isset($ownedBitNames[$bitLow]);

            $missing = [];
            if (!$hasB) $missing[] = $combo->blade;
            if (!$hasR) $missing[] = $combo->ratchet;
            if (!$hasBit) $missing[] = $combo->bit;

            if (count($missing) === 0 && count($readyMetaCombos) < 12) {
                $readyMetaCombos[] = $combo;
            } elseif (count($missing) === 1 && count($almostMetaCombos) < 12) {
                $combo->missing_part = $missing[0];
                $almostMetaCombos[] = $combo;
            }
        }

        return view('database.collection', compact(
            'blades', 'over_blades', 'assist_blades', 'ratchets', 'bits',
            'myBlades', 'myOverBlades', 'myRatchets', 'myBits', 'myAssistBlades',
            'arsenalStats', 'metaPartsRank', 'readyMetaCombos', 'almostMetaCombos'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'part_id'  => 'required|integer',
            'weight'   => 'nullable|numeric|min:0|max:200',
            'color'    => 'nullable|string|max:100',
            'comment'  => 'nullable|string|max:255',
            'quantity' => 'nullable|integer|min:1|max:999',
            'type'     => 'required|string|in:' . implode(',', self::ALLOWED_TYPES),
        ]);

        $item = BeybladeCollection::create([
            'user_id'  => Auth::id(),
            'part_id'  => (int) $validated['part_id'],
            'weight'   => $validated['weight'] ?? null,
            'color'    => isset($validated['color']) ? trim($validated['color']) : null,
            'comment'  => isset($validated['comment']) ? trim($validated['comment']) : null,
            'quantity' => max(1, (int) ($validated['quantity'] ?? 1)),
            'type'     => $validated['type'],
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Pieza añadida al arsenal.',
                'item'    => $this->formatCollectionItem($item),
            ]);
        }

        return redirect()->back()->with('success', 'Pieza añadida correctamente.');
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'part_id'  => 'required|integer',
            'weight'   => 'nullable|numeric|min:0|max:200',
            'color'    => 'nullable|string|max:100',
            'quantity' => 'nullable|integer|min:1|max:999',
            'comment'  => 'nullable|string|max:255',
            'type'     => 'required|string|in:' . implode(',', self::ALLOWED_TYPES),
        ]);

        $item = BeybladeCollection::where('user_id', Auth::id())->findOrFail($id);

        $item->part_id  = (int) $validated['part_id'];
        $item->weight   = $validated['weight'] ?? null;
        $item->color    = isset($validated['color']) ? trim($validated['color']) : null;
        $item->quantity = max(1, (int) ($validated['quantity'] ?? 1));
        $item->comment  = isset($validated['comment']) ? trim($validated['comment']) : null;
        $item->save();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Pieza actualizada.',
                'item'    => $this->formatCollectionItem($item),
            ]);
        }

        return redirect()->back()->with('success', 'Pieza actualizada correctamente.');
    }

    public function updateQuantity(Request $request, $id)
    {
        $request->validate([
            'delta'    => 'nullable|integer|in:-1,1',
            'quantity' => 'nullable|integer|min:1|max:999',
        ]);

        $item = BeybladeCollection::where('user_id', Auth::id())->findOrFail($id);

        if ($request->filled('quantity')) {
            $newQty = max(1, (int) $request->input('quantity'));
        } else {
            $delta = (int) $request->input('delta', 0);
            $newQty = max(1, ((int) ($item->quantity ?? 1)) + $delta);
        }

        $item->quantity = $newQty;
        $item->save();

        return response()->json([
            'success'  => true,
            'id'       => $item->id,
            'quantity' => $item->quantity,
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $collection = BeybladeCollection::where('user_id', Auth::id())->findOrFail($id);
        $collection->delete();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Pieza eliminada de tu colección.']);
        }

        return redirect()->back()->with('success', 'Pieza eliminada de tu colección.');
    }

    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids'   => 'required|array',
            'ids.*' => 'integer|exists:beyblade_collections,id',
        ]);

        $deleted = BeybladeCollection::whereIn('id', $request->ids)
            ->where('user_id', Auth::id())
            ->delete();

        return response()->json(['success' => true, 'message' => "$deleted piezas eliminadas."]);
    }

    private function formatCollectionItem(BeybladeCollection $item): array
    {
        $name = 'N/A';
        switch ($item->type) {
            case 'Blade':
                $item->load('partBlade');
                $name = $item->partBlade->nombre_takara ?? 'N/A';
                break;
            case 'Over Blade':
                $item->load('partOverBlade');
                $name = $item->partOverBlade->nombre ?? 'N/A';
                break;
            case 'Ratchet':
                $item->load('partRatchet');
                $name = $item->partRatchet->nombre ?? 'N/A';
                break;
            case 'Bit':
                $item->load('partBit');
                $name = $item->partBit->nombre ?? 'N/A';
                break;
            case 'Assist Blade':
                $item->load('partAssistBlade');
                $name = $item->partAssistBlade->nombre ?? 'N/A';
                break;
        }

        return [
            'id'       => $item->id,
            'part_id'  => $item->part_id,
            'type'     => $item->type,
            'name'     => $name,
            'weight'   => $item->weight,
            'color'    => $item->color,
            'quantity' => $item->quantity ?? 1,
            'comment'  => $item->comment,
        ];
    }
}
