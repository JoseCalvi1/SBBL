<?php

namespace App\Http\Controllers\Rpg;

use App\Http\Controllers\Controller;
use App\Models\Rpg\RpgFeaturedBlader;
use App\Models\Rpg\RpgPartConfig;
use App\Models\Rpg\RpgProfile;
use App\Models\Rpg\RpgSetting;
use App\Models\User;
use App\Services\Rpg\RpgConfigService;
use App\Services\Rpg\RpgPartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RpgAdminController extends Controller
{
    private RpgConfigService $configService;
    private RpgPartService $partService;

    public function __construct(RpgConfigService $configService, RpgPartService $partService)
    {
        $this->configService = $configService;
        $this->partService = $partService;
    }

    public function index()
    {
        $settingsMap = $this->configService->all();
        $featuredBladers = RpgFeaturedBlader::with(['user:id,name', 'user.profile.region:id,name'])
            ->orderBy('act_number')
            ->orderBy('map_id')
            ->orderBy('id')
            ->get();

        $mapCatalog = $this->configService->getMapCatalog();

        // Lectura ligera de catálogos de piezas (sin columnas longtext imagen/tarjeta)
        $parts = [
            'blades'   => DB::table('blades')->whereNotNull('nombre_takara')->orderBy('nombre_takara')->pluck('nombre_takara')->values()->all(),
            'ratchets' => DB::table('ratchets')->whereNotNull('nombre')->orderBy('nombre')->pluck('nombre')->values()->all(),
            'bits'     => DB::table('bits')->whereNotNull('nombre')->orderBy('nombre')->pluck('nombre')->values()->all(),
        ];

        $stats = [
            'rpg_enabled'       => $this->configService->getBool('rpg_enabled', true),
            'active_acts_count' => collect([1, 2, 3, 4])->filter(fn ($n) => $this->configService->getBool("act_{$n}_enabled", $n === 1))->count(),
            'featured_count'    => $featuredBladers->count(),
            'featured_active'   => $featuredBladers->where('is_active', true)->count(),
            'profiles_count'    => DB::table('rpg_profiles')->count(),
        ];

        $rpgProfiles = RpgProfile::with('user:id,name')
            ->orderByDesc('updated_at')
            ->limit(50)
            ->get();

        if (RpgPartConfig::count() === 0) {
            $this->partService->syncFromOfficialCatalog();
        }
        $partsPool = RpgPartConfig::orderBy('part_category')
            ->orderBy('part_code')
            ->get();

        return view('rpg.admin.index', compact(
            'settingsMap',
            'featuredBladers',
            'mapCatalog',
            'parts',
            'stats',
            'rpgProfiles',
            'partsPool'
        ));
    }

    public function getSettings()
    {
        return response()->json([
            'map'   => $this->configService->all(),
            'items' => RpgSetting::orderBy('group')->orderBy('id')->get(),
        ]);
    }

    public function updateSettings(Request $request)
    {
        $keyValues = [];

        if ($request->has('values') && is_array($request->input('values'))) {
            $validKeys = RpgSetting::pluck('key')->all();
            foreach ($request->input('values') as $key => $value) {
                if (in_array($key, $validKeys, true)) {
                    $keyValues[$key] = $value;
                }
            }
        } else {
            $validated = $request->validate([
                'settings'         => 'required|array',
                'settings.*.key'   => 'required|string|exists:rpg_settings,key',
                'settings.*.value' => 'nullable',
            ]);

            foreach ($validated['settings'] as $item) {
                $keyValues[$item['key']] = $item['value'] ?? '';
            }
        }

        $updatedMap = $this->configService->bulkUpdate($keyValues);

        return response()->json([
            'success' => true,
            'message' => 'Configuración guardada y caché actualizada al instante.',
            'map'     => $updatedMap,
        ]);
    }

    public function searchUsers(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $users = User::with(['profile:id,user_id,region_id,imagen,points_x3,subtitulo', 'profile.region:id,name'])
            ->where(function ($query) use ($q) {
                $query->where('name', 'LIKE', "%{$q}%");
                if (ctype_digit($q)) {
                    $query->orWhere('id', (int) $q);
                }
            })
            ->select('id', 'name', 'faction')
            ->orderBy('name')
            ->limit(15)
            ->get()
            ->map(function (User $u) {
                $profile = $u->profile;

                return [
                    'id'          => $u->id,
                    'name'        => $u->name,
                    'region_name' => optional(optional($profile)->region)->name ?? 'Sin región',
                    'points_x3'   => (int) ($profile->points_x3 ?? 0),
                    'subtitulo'   => $profile->subtitulo ?? null,
                    'avatar_url'  => $profile ? $profile->avatar_url : asset('storage/upload-profiles/Base/DranDagger.webp'),
                ];
            });

        return response()->json($users);
    }

    public function indexFeaturedBladers()
    {
        return response()->json(
            RpgFeaturedBlader::with(['user:id,name', 'user.profile.region:id,name'])
                ->orderBy('act_number')
                ->orderBy('map_id')
                ->orderBy('id')
                ->get()
        );
    }

    public function storeFeaturedBlader(Request $request)
    {
        $validated = $this->validateFeaturedBlader($request);
        $blader = RpgFeaturedBlader::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Blader influyente creado correctamente.',
            'blader'  => $blader->load(['user:id,name', 'user.profile.region:id,name']),
        ], 201);
    }

    public function updateFeaturedBlader(Request $request, RpgFeaturedBlader $blader)
    {
        $validated = $this->validateFeaturedBlader($request, true);
        $blader->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Blader influyente actualizado correctamente.',
            'blader'  => $blader->fresh(['user:id,name', 'user.profile.region:id,name']),
        ]);
    }

    public function destroyFeaturedBlader(RpgFeaturedBlader $blader)
    {
        $blader->delete();

        return response()->json([
            'success' => true,
            'message' => 'Blader influyente eliminado.',
        ]);
    }

    public function clearCache()
    {
        $this->configService->clearCache();
        $this->configService->all();
        $this->partService->clearCache();
        $this->partService->allIndexed();

        return response()->json([
            'success' => true,
            'message' => 'Caché del RPG y del Pool de Piezas recargada al instante.',
        ]);
    }

    public function syncOfficialParts()
    {
        $created = $this->partService->syncFromOfficialCatalog();
        $all = RpgPartConfig::orderBy('part_category')->orderBy('part_code')->get();

        return response()->json([
            'success' => true,
            'message' => "Sincronización completada: {$created} piezas nuevas importadas (Total: {$all->count()}).",
            'parts'   => $all,
        ]);
    }

    public function updatePartConfig(Request $request, RpgPartConfig $part)
    {
        $validated = $request->validate([
            'is_enabled' => 'required|boolean',
            'part_type'  => 'required|in:attack,defense,stamina,balance',
            'atk'        => 'required|integer|min:1|max:99',
            'def'        => 'required|integer|min:1|max:99',
            'sta'        => 'required|integer|min:1|max:99',
            'spd'        => 'required|integer|min:1|max:99',
            'rarity'     => 'required|in:silver,gold,epic,legendary,xtreme',
            'shop_price' => 'nullable|integer|min:10|max:50000',
            'point_cost' => 'sometimes|integer|min:1|max:100',
        ]);

        $part->update($validated);
        $this->partService->clearCache();

        return response()->json([
            'success' => true,
            'message' => "Pieza {$part->part_code} guardada y sincronizada en el RPG.",
            'part'    => $part->fresh(),
        ]);
    }

    public function updatePlayerProfile(Request $request, RpgProfile $profile)
    {
        $validated = $request->validate([
            'coins'              => 'required|integer|min:0|max:1000000',
            'scrap'              => 'required|integer|min:0|max:100000',
            'kits'               => 'required|integer|min:0|max:999',
            'seals'              => 'required|integer|min:0|max:20',
            'xp_total'           => 'required|integer|min:0|max:1000000',
            'map_id'             => 'required|string|max:64',
            'contract_standard'  => 'sometimes|integer|min:0|max:999',
            'contract_pro'       => 'sometimes|integer|min:0|max:999',
            'contract_master'    => 'sometimes|integer|min:0|max:999',
        ]);

        $contracts = (array) ($profile->contracts_json ?? []);
        if (isset($validated['contract_standard'])) $contracts['standard'] = (int) $validated['contract_standard'];
        if (isset($validated['contract_pro'])) $contracts['pro'] = (int) $validated['contract_pro'];
        if (isset($validated['contract_master'])) $contracts['master'] = (int) $validated['contract_master'];

        $profile->coins = (int) $validated['coins'];
        $profile->scrap = (int) $validated['scrap'];
        $profile->kits = (int) $validated['kits'];
        $profile->seals = (int) $validated['seals'];
        $profile->xp_total = (int) $validated['xp_total'];
        $profile->map_id = $validated['map_id'];
        $profile->contracts_json = $contracts;
        $profile->save();

        return response()->json([
            'success' => true,
            'message' => "Perfil de {$profile->blader_name} actualizado.",
            'profile' => $profile->fresh('user:id,name'),
        ]);
    }

    protected function validateFeaturedBlader(Request $request, bool $isUpdate = false): array
    {
        $req = $isUpdate ? 'sometimes' : 'required';

        $data = $request->validate([
            'user_id'              => 'sometimes|nullable|exists:users,id',
            'display_name'         => "$req|string|max:80",
            'title_role'           => "$req|string|max:100",
            'act_number'           => "$req|integer|min:1|max:20",
            'map_id'               => "$req|string|max:64",
            'pos_x'                => "$req|integer|min:0|max:500",
            'pos_y'                => "$req|integer|min:0|max:500",
            'npc_type'             => "$req|in:park_boss,dialogue_npc,judge,tournament_ace",
            'story_role_key'       => 'sometimes|nullable|string|max:40',
            'avatar_seed'          => 'sometimes|nullable|string|max:100',
            'avatar_config'        => 'sometimes|nullable|array',
            'avatar_config.skin'        => 'sometimes|nullable|in:tone_1,tone_2,tone_3,tone_4,tone_5',
            'avatar_config.hairStyle'   => 'sometimes|nullable|in:spiky,bob,ponytail,cap,short',
            'avatar_config.hairColor'   => ['sometimes', 'nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'avatar_config.outfitStyle' => 'sometimes|nullable|in:street,jacket,hoodie,pro',
            'avatar_config.outfitColor' => ['sometimes', 'nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'avatar_config.accessory'   => 'sometimes|nullable|in:none,visor,scarf,headband',
            'dialogue_intro'       => 'sometimes|nullable|array',
            'dialogue_intro.*'     => 'nullable|string|max:400',
            'dialogue_win'         => 'sometimes|nullable|string|max:500',
            'dialogue_lose'        => 'sometimes|nullable|string|max:500',
            'custom_deck'          => 'sometimes|nullable|array|max:3',
            'custom_deck.*.blade'   => 'nullable|string|max:100',
            'custom_deck.*.ratchet' => 'nullable|string|max:100',
            'custom_deck.*.bit'     => 'nullable|string|max:100',
            'reward_coins'         => 'sometimes|integer|min:0|max:100000',
            'is_active'            => 'sometimes|boolean',
        ]);

        if (isset($data['dialogue_intro']) && is_array($data['dialogue_intro'])) {
            $data['dialogue_intro'] = array_values(array_filter(
                array_map(fn ($line) => trim((string) $line), $data['dialogue_intro']),
                fn ($line) => $line !== ''
            ));
        }

        if (isset($data['custom_deck']) && is_array($data['custom_deck'])) {
            $data['custom_deck'] = array_values(array_filter(
                array_map(function ($slot) {
                    return [
                        'blade'   => trim((string) ($slot['blade'] ?? '')),
                        'ratchet' => trim((string) ($slot['ratchet'] ?? '')),
                        'bit'     => trim((string) ($slot['bit'] ?? '')),
                    ];
                }, $data['custom_deck']),
                fn ($slot) => $slot['blade'] !== ''
            ));
        }

        return $data;
    }
}
