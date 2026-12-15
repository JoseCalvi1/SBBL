<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Carbon\Carbon;
use App\Models\TournamentResult;
use App\Models\Profile;
use App\Models\Region;
use App\Models\Versus;
use App\Models\Invitation;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\User;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Cache;

class ProfileController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth')->except(['getFilterOptions', 'getBladers']);
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $regionId = $request->input('region');
        $isFreeAgent = $request->input('free_agent');
        $search = trim((string) $request->input('q', ''));

        $bladersQuery = Profile::select('profiles.*')
            ->with(['user.activeSubscription.plan', 'region', 'trophies'])
            ->withCount('trophies')
            ->when($regionId, fn($query) => $query->where('profiles.region_id', $regionId))
            ->when(isset($isFreeAgent) && $isFreeAgent !== '', function($query) use ($isFreeAgent) {
                $value = $isFreeAgent == '1' ? true : false;
                $query->where('profiles.free_agent', $value);
            })
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . $search . '%';
                $query->where(function ($sub) use ($like) {
                    $sub->whereHas('user', fn($uq) => $uq->where('name', 'LIKE', $like))
                        ->orWhereExists(function ($tq) use ($like) {
                            $tq->select(\DB::raw(1))
                               ->from('team_user')
                               ->join('teams', 'teams.id', '=', 'team_user.team_id')
                               ->whereColumn('team_user.user_id', 'profiles.user_id')
                               ->where('teams.name', 'LIKE', $like);
                        });
                });
            })
            ->where(function ($query) {
                $query->where('profiles.points_x2', '<>', 0)
                    ->orWhere('profiles.points_x3', '<>', 0)
                    ->orWhereNotNull('profiles.imagen');
            })
            ->leftJoin('subscriptions', function($join) {
                $join->on('subscriptions.user_id', '=', 'profiles.user_id')
                    ->where('subscriptions.status', 'active')
                    ->where('subscriptions.ended_at', '>=', now());
            })
            ->leftJoin('plans', 'subscriptions.plan_id', '=', 'plans.id')
            ->orderByRaw("
                CASE
                    WHEN plans.slug = 'oro' THEN 1
                    WHEN plans.slug = 'plata' THEN 2
                    WHEN plans.slug = 'bronce' THEN 3
                    ELSE 4
                END, profiles.id ASC
            ");

        // Detectamos si hay filtros
        $hasFilter = $regionId || ($isFreeAgent !== null && $isFreeAgent !== '') || $search !== '';

        // Si hay filtros, traemos todos sin paginar
        $bladers = $hasFilter ? $bladersQuery->get() : $bladersQuery->paginate(100);

        $regiones = Region::all();
        $equipo = Auth::check() ? Team::where('captain_id', Auth::id())->first() : null;

        return view('profiles.index', compact('bladers', 'regiones', 'equipo', 'search'));
    }

    public function getFilterOptions()
    {
        $regiones = Region::all(['id', 'name']);

        $equipoId = null;
        $isAuthenticated = Auth::check();

        if ($isAuthenticated) {
            // Asume que solo el capitán puede enviar invitaciones.
            $equipo = Team::where('captain_id', Auth::id())->first(['id']);
            if ($equipo) {
                $equipoId = $equipo->id;
            }
        }

        return response()->json([
            'regiones' => $regiones,
            // Solo devolvemos el ID del equipo (o null)
            'equipo_id' => $equipoId,
            'is_authenticated' => $isAuthenticated,
        ]);
    }

    /**
     * Devuelve la lista de bladers filtrados y/o paginados.
     * @return \Illuminate\Http\JsonResponse
     */
    public function getBladers(Request $request)
    {
        $regionId = $request->input('region');
        // El input viene como string ('1' o '0') desde Vue.
        $isFreeAgent = $request->input('free_agent');
        $perPage = 100; // Valor fijo para paginación

        // --- 1. Construcción de la consulta (Tu lógica original) ---
        $bladersQuery = Profile::with(['user.activeSubscription.plan', 'region', 'trophies'])
            ->withCount('trophies')
            ->when($regionId, fn($query) => $query->where('profiles.region_id', $regionId))
            ->when(isset($isFreeAgent) && $isFreeAgent !== '', function($query) use ($isFreeAgent) {
                // Conversión de string '1'/'0' a booleano
                $value = $isFreeAgent == '1';
                $query->where('profiles.free_agent', $value);
            })
            // Lógica de visibilidad (points_x2, points_x3 o imagen)
            ->where(function ($query) {
                $query->where('profiles.points_x2', '<>', 0)
                      ->orWhere('profiles.points_x3', '<>', 0)
                      ->orWhereNotNull('profiles.imagen');
            })
            // Tu lógica de LEFT JOIN para la suscripción activa
            ->leftJoin('subscriptions', function($join) {
                $join->on('subscriptions.user_id', '=', 'profiles.user_id')
                     ->where('subscriptions.status', 'active')
                     // Usamos DB::raw('NOW()') para ser coherentes con el contexto de la base de datos
                     ->where('subscriptions.ended_at', '>=', DB::raw('NOW()'));
            })
            ->leftJoin('plans', 'subscriptions.plan_id', '=', 'plans.id')
            // Tu lógica de ordenación por nivel de suscripción
            ->orderByRaw("
                CASE
                    WHEN plans.slug = 'oro' THEN 1
                    WHEN plans.slug = 'plata' THEN 2
                    WHEN plans.slug = 'bronce' THEN 3
                    ELSE 4
                END, profiles.id ASC
            ")
            // Evitamos duplicados, crucial al usar LEFT JOIN
            ->select('profiles.*');

        // --- 2. Determinación de la paginación ---
        $hasFilter = $regionId || ($isFreeAgent !== null && $isFreeAgent !== '');

        if ($hasFilter) {
            // Si hay filtros activos, no paginamos (como en tu lógica original)
            $bladers = $bladersQuery->get()->unique('id'); // Aseguramos unicidad

            // Devolvemos una estructura simple sin metadata de paginación
            return response()->json([
                'data' => $bladers,
                'total' => $bladers->count(),
                'last_page' => 1, // Indicador para Vue de que no hay paginación
            ]);
        } else {
            // Si NO hay filtros, usamos la paginación estándar de Laravel
            $bladersPaginados = $bladersQuery->paginate($perPage);

            // Laravel ya formatea la respuesta de paginación con toda la metadata (links, current_page, last_page, data, etc.)
            return response()->json($bladersPaginados);
        }
    }

// Mostrar usuarios con roles especiales y estadísticas
    public function indexAdmin(Request $request)
    {
        // 1. Roles
        $profiles = Profile::whereHas('user', function ($query) {
            $query->has('roles');
        })->with('user.roles', 'region')->get();

        $allUsers = User::orderBy('name')->get();

        // 2. Suscripciones (con filtro de estado y resumen financiero)
        $subStatus = $request->input('sub_status', 'active');
        $subsQuery = Subscription::with('user', 'plan')->orderByDesc('id');
        if ($subStatus !== 'all' && in_array($subStatus, ['active', 'pending', 'canceled', 'expired', 'suspended'], true)) {
            $subsQuery->where('status', $subStatus);
        }
        $subscriptions = $subsQuery->get();

        $activeSubsForStats = Subscription::with('plan')
            ->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('ended_at')->orWhere('ended_at', '>=', now());
            })
            ->get();

        $subStats = [
            'total_active' => $activeSubsForStats->count(),
            'bronce'       => $activeSubsForStats->filter(fn($s) => optional($s->plan)->slug === 'bronce')->count(),
            'plata'        => $activeSubsForStats->filter(fn($s) => optional($s->plan)->slug === 'plata')->count(),
            'oro'          => $activeSubsForStats->filter(fn($s) => optional($s->plan)->slug === 'oro')->count(),
            'mrr'          => round($activeSubsForStats->sum(function ($s) {
                if (!$s->plan) return 0;
                return $s->period === 'annual'
                    ? ((float) $s->plan->annual_price / 12)
                    : (float) $s->plan->monthly_price;
            }), 2),
        ];

        // 3. Historial Individual del Blader (NUEVO)
        $selectedBladerId = $request->input('blader_id');
        $selectedBlader = null;
        $bladerHistory = collect();

        if ($selectedBladerId) {
            $selectedBlader = User::find($selectedBladerId);

            if ($selectedBlader) {
                // Buscamos en la tabla de asistencias y cruzamos datos con eventos y regiones
                $bladerHistory = DB::table('assist_user_event')
                    ->where('assist_user_event.user_id', $selectedBladerId)
                    ->join('events', 'assist_user_event.event_id', '=', 'events.id')
                    ->leftJoin('regions', 'events.region_id', '=', 'regions.id')
                    ->select(
                        'assist_user_event.id as assist_id',
                        'events.name as event_name',
                        'events.date as event_date',
                        'regions.name as region_name',
                        'assist_user_event.puesto'
                    )
                    ->orderByDesc('events.date')
                    ->get();
            }
        }
        $plans = \App\Models\Plan::all();

        // 4. TESORERÍA: INGRESOS GRAN COPA
        // Traemos los eventos de la Gran Copa directamente
        $granCopaEvents = \App\Models\Event::where('beys', 'grancopa')
            ->where('date', '>=', config('sbbl.season_start')) // <-- FILTRO EN EL EVENTO
            ->orderByDesc('date')
            ->get();

        $totalParticipants = 0;
        $totalGross = 0;
        $totalFees = 0;
        $totalNet = 0;

        // Variables de configuración (Ajusta estos valores si tu tarifa de PayPal es distinta)
        $pricePerTicket = 5.00;
        $paypalPercentage = 0.034; // 3.4%
        $paypalFixed = 0.35; // 0.35€ fijos por transacción

        foreach ($granCopaEvents as $event) {
            // Contamos los participantes consultando la tabla exacta
            $participants = \Illuminate\Support\Facades\DB::table('assist_user_event')
                ->where('event_id', $event->id)
                ->count();

            $gross = $participants * $pricePerTicket;

            // La comisión se cobra por cada inscripción individual (transacción)
            // Si hay 0 participantes, la comisión es 0 para no restar fijos a lo tonto
            $fees = 0;
            if ($participants > 0) {
                $feePerTicket = ($pricePerTicket * $paypalPercentage) + $paypalFixed;
                $fees = $participants * $feePerTicket;
            }

            $net = $gross - $fees;

            // Guardamos los cálculos en el evento para pintarlos en la tabla
            $event->assists_count = $participants; // Pasamos el conteo manual
            $event->gross_revenue = $gross;
            $event->paypal_fees = $fees;
            $event->net_revenue = $net;

            // Sumamos al total global
            $totalParticipants += $participants;
            $totalGross += $gross;
            $totalFees += $fees;
            $totalNet += $net;
        }

        $treasuryStats = (object)[
            'participants' => $totalParticipants,
            'gross' => $totalGross,
            'fees' => $totalFees,
            'net' => $totalNet
        ];

        // 5. EQUIDAD ARBITRAL (Torneos de Ranking con arbitraje desde la activación del Hub)
        $radarMonth = $request->input('radar_month', 'all');
        $radarYear = $request->input('radar_year', 'all');

        $arbitrationData = $this->buildArbitrationEquityStats($radarMonth, $radarYear);
        $regionalStats = $arbitrationData['regionalStats'];
        $tournamentBreakdown = $arbitrationData['tournamentBreakdown'];
        $arbitrationSummary = $arbitrationData['summary'];

        // 6. USUARIOS VINCULADOS A DISCORD (Sin usar campos nuevos en BD)
        $discordUsers = \App\Models\User::whereNotNull('discord_id')->orderBy('name')->get();

        $guildId = config('services.discord.guild_id');
        $botToken = config('services.discord.bot_token');

        // Aquí guardaremos el cruce [ID => Nombre de Discord]
        $discordNamesMap = [];

        if ($guildId && $botToken) {
            try {
                // Hacemos 1 sola petición a Discord pidiendo la lista de miembros
                $httpReq = \Illuminate\Support\Facades\Http::timeout(8)->withHeaders([
                    'Authorization' => "Bot {$botToken}",
                ]);

                if (app()->environment('local')) {
                    $httpReq = $httpReq->withoutVerifying();
                }

                $response = $httpReq->get("https://discord.com/api/v10/guilds/{$guildId}/members?limit=1000");

                if ($response->successful()) {
                    $members = $response->json();
                    foreach ($members as $member) {
                        $id = $member['user']['id'];
                        // Cogemos el apodo del servidor, o si no tiene, su nombre global
                        $name = $member['nick'] ?? $member['user']['global_name'] ?? $member['user']['username'];
                        $discordNamesMap[$id] = $name;
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('ProfileController: No se pudo consultar miembros de Discord: ' . $e->getMessage());
            }
        }

        return view('profiles.indexAdmin', compact(
            'profiles', 'allUsers', 'subscriptions', 'subStatus', 'subStats', 'selectedBlader',
            'bladerHistory', 'selectedBladerId', 'granCopaEvents',
            'treasuryStats', 'plans', 'regionalStats', 'tournamentBreakdown',
            'arbitrationSummary', 'radarMonth', 'radarYear',
            'discordUsers', 'discordNamesMap'
        ));
    }

    public function storeSubscription(Request $request)
    {
        if (!\Illuminate\Support\Facades\Auth::user()->hasRole('admin')) {
            abort(403, 'Acceso denegado.');
        }

        $request->validate([
            'user_id' => 'required|exists:users,id',
            'plan_id' => 'required|exists:plans,id',
            'period' => 'required|in:monthly,annual',
            'status' => 'required|in:active,pending,canceled,expired',
            'paypal_subscription_id' => 'nullable|string|max:255',
            'started_at' => 'nullable|date',
            'ended_at' => 'nullable|date',
        ]);

        $started = $request->started_at ? Carbon::parse($request->started_at) : now();
        $ended = $request->ended_at
            ? Carbon::parse($request->ended_at)
            : ($request->period === 'annual' ? $started->copy()->addYear() : $started->copy()->addMonth());

        if ($request->status === 'active') {
            Subscription::where('user_id', $request->user_id)
                ->where('status', 'active')
                ->update(['status' => 'canceled']);
        }

        \App\Models\Subscription::create([
            'user_id' => $request->user_id,
            'plan_id' => $request->plan_id,
            'period' => $request->period,
            'status' => $request->status,
            'paypal_subscription_id' => $request->paypal_subscription_id,
            'started_at' => $started,
            'ended_at' => $ended,
        ]);

        app(SubscriptionService::class)->forgetSupportersCache();

        return back()->with('success', 'Suscripción creada correctamente.');
    }

    public function updateSubscription(Request $request, $id)
    {
        if (!\Illuminate\Support\Facades\Auth::user()->hasRole('admin')) {
            abort(403, 'Acceso denegado.');
        }

        $sub = \App\Models\Subscription::findOrFail($id);

        $validated = $request->validate([
            'plan_id'                => 'required|exists:plans,id',
            'period'                 => 'required|in:monthly,annual',
            'status'                 => 'required|in:active,pending,canceled,expired',
            'paypal_subscription_id' => 'nullable|string|max:255',
            'ended_at'               => 'nullable|date',
        ]);

        $sub->update($validated);
        app(SubscriptionService::class)->forgetSupportersCache();

        return back()->with('success', 'Suscripción actualizada correctamente.');
    }

    public function destroySubscription($id)
    {
        if (!\Illuminate\Support\Facades\Auth::user()->hasRole('admin')) {
            abort(403, 'Acceso denegado.');
        }

        \App\Models\Subscription::findOrFail($id)->delete();
        app(SubscriptionService::class)->forgetSupportersCache();
        return back()->with('success', 'Suscripción eliminada.');
    }

    public function resetSubscriptions(Request $request)
    {
        if (!\Illuminate\Support\Facades\Auth::user()->hasRole('admin')) {
            abort(403, 'Acceso denegado.');
        }

        $clearSubtitles = $request->boolean('clear_subtitles');
        $affectedCount = 0;

        DB::transaction(function () use ($clearSubtitles, &$affectedCount) {
            $query = Subscription::whereIn('status', ['active', 'pending']);
            $userIds = (clone $query)->pluck('user_id')->unique()->values()->all();
            $affectedCount = $query->update([
                'status'     => 'expired',
                'ended_at'   => now(),
                'updated_at' => now(),
            ]);

            if ($clearSubtitles && !empty($userIds)) {
                Profile::whereIn('user_id', $userIds)
                    ->whereNotNull('subtitulo')
                    ->update(['subtitulo' => null]);
            }
        });

        app(SubscriptionService::class)->forgetSupportersCache();

        return back()->with('success', "Reset completado: {$affectedCount} suscripciones marcadas como expiradas (esquema BD intacto).");
    }

    // Eliminar un registro del historial de un Blader
    public function destroyHistory($id)
    {
        // Verificamos que el usuario logueado tenga permisos (opcional, pero recomendado)
        if (!\Illuminate\Support\Facades\Auth::user()->hasAnyRole(['admin', 'juez'])) {
            abort(403, 'No tienes permiso para eliminar registros.');
        }

        \Illuminate\Support\Facades\DB::table('assist_user_event')->where('id', $id)->delete();

        return back()->with('success', 'Registro de torneo eliminado correctamente.');
    }


    // Actualizar roles (Nuevo Sistema Nativo)
    public function updateRoles(Request $request, $userId)
    {
        if (!\Illuminate\Support\Facades\Auth::user()->hasRole('admin')) {
            abort(403, 'Acceso denegado.');
        }

        if ($userId == 0) {
            $user = User::findOrFail($request->input('user_id'));
        } else {
            $user = User::findOrFail($userId);
        }

        // Recogemos los roles marcados en el formulario
        $rolesToAssign = [];
        if ($request->has('role_admin')) $rolesToAssign[] = 'admin';
        if ($request->has('role_juez')) $rolesToAssign[] = 'juez';
        if ($request->has('role_arbitro')) $rolesToAssign[] = 'arbitro';
        if ($request->has('role_editor')) $rolesToAssign[] = 'editor';
        if ($request->has('role_revisor')) $rolesToAssign[] = 'revisor';

        // Buscamos los IDs de esos roles en la BD
        $roleIds = \App\Models\Role::whereIn('name', $rolesToAssign)->pluck('id')->toArray();

        // Sync sincroniza la tabla intermedia: quita los que no estén en el array y añade los nuevos
        $user->roles()->sync($roleIds);

        return back()->with('success', 'Protocolo de roles de la SBBL actualizado correctamente.');
    }



    public function indexAdminX()
    {
        $profiles = Profile::orderBy('points_x3', 'DESC')->get();

        return view('profiles.indexAdminX', compact('profiles'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Profile  $profile
     * @return \Illuminate\Http\Response
     */
    public function show(Profile $profile, Request $request)
    {
        $invitacionesPendientes = Invitation::where('user_id', auth()->id())->get();

        $currentMonth = $request->input('month', Carbon::now()->month);
        $currentYear = $request->input('year', Carbon::now()->year);

        // Obtener los duelos del usuario en el mes seleccionado
        $versus = Versus::orderBy('id', 'DESC')
            ->whereMonth('created_at', $currentMonth)
            ->whereYear('created_at', $currentYear)
            ->where(function($query) use ($profile) {
                return $query->where('user_id_1', '=' , $profile->user_id)
                            ->orWhere('user_id_2', '=' , $profile->user_id);
            })
            ->get();

        // Obtener los eventos en los que ha participado el usuario en el mes seleccionado
        $eventos = Event::join('assist_user_event', 'events.id', '=', 'assist_user_event.event_id')
            ->where('assist_user_event.user_id', $profile->user_id)
            ->whereMonth('events.date', $currentMonth)
            ->whereYear('events.date', $currentYear)
            ->orderBy('events.date', 'DESC')
            ->get(['events.*']); // Seleccionamos todas las columnas de la tabla `events`

        $owner = $profile->user()->with(['activeSubscription.plan', 'teams'])->first();
        $subscriptionService = app(SubscriptionService::class);
        $subscription = $subscriptionService->getActiveSubscription($owner);
        $ownerTier = $subscriptionService->getActiveTier($owner);
        $auraMeta = $subscriptionService->getAuraMeta($ownerTier);
        $tenureBadge = $subscriptionService->getTenureBadge($subscription);
        $telemetry = $ownerTier ? $subscriptionService->getPlayerTelemetry($profile->user_id) : null;
        $scoutReport = ($ownerTier === 'oro' || Auth::user()->hasRole('admin'))
            ? $subscriptionService->getPersonalScoutReport($profile->user_id)
            : [];

        $seasonStart = config('sbbl.season_start');
        $seasonEventsSummary = DB::table('assist_user_event')
            ->join('events', 'assist_user_event.event_id', '=', 'events.id')
            ->where('assist_user_event.user_id', $profile->user_id)
            ->where('events.date', '>=', $seasonStart)
            ->selectRaw("
                COUNT(*) as torneos,
                SUM(CASE WHEN LOWER(puesto) = 'primero' THEN 1 ELSE 0 END) as primeros,
                SUM(CASE WHEN LOWER(puesto) = 'segundo' THEN 1 ELSE 0 END) as segundos,
                SUM(CASE WHEN LOWER(puesto) = 'tercero' THEN 1 ELSE 0 END) as terceros
            ")
            ->first();

        $seasonRank = $profile->points_x3 > 0
            ? (Profile::where('points_x3', '>', $profile->points_x3)->count() + 1)
            : null;

        return view('profiles.show', compact(
            'profile', 'versus', 'eventos', 'invitacionesPendientes',
            'currentMonth', 'currentYear', 'subscription',
            'ownerTier', 'auraMeta', 'tenureBadge', 'telemetry', 'scoutReport',
            'seasonEventsSummary', 'seasonRank'
        ));
    }


    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Profile  $profile
     * @return \Illuminate\Http\Response
     */
    public function edit(Profile $profile)
    {
        // Verificar permisos
        if (Auth::user()->profile->id != $profile->id && !Auth::user()->hasRole('admin')) {
            return redirect()->route('inicio.index');
        }

        $regionT = Region::find($profile->region_id);
        $regions = Region::all();
        $provinces = \App\Models\Province::all();

        // 1. Carga de assets ya existentes en disco (compatible con mayúsculas/minúsculas en Linux/OVH)
        $avatarOptions = $this->getImagesFromFolder('BASE');
        if (empty($avatarOptions)) {
            $avatarOptions = $this->getImagesFromFolder('Base');
        }
        $bronzeAvatars = $this->getImagesFromFolder('BRONCE');
        $silverAvatars = $this->getImagesFromFolder('PLATA');
        $goldAvatars   = $this->getImagesFromFolder('ORO');

        $marcoOptions = $this->getImagesFromFolder('Marcos/BASE');
        if (empty($marcoOptions)) {
            $marcoOptions = $this->getImagesFromFolder('Marcos');
        }
        $marcoBronce  = $this->getImagesFromFolder('Marcos/BRONCE');
        $marcoPlata   = $this->getImagesFromFolder('Marcos/PLATA');
        $marcoOro     = $this->getImagesFromFolder('Marcos/ORO');

        $fondoOptions = $this->getImagesFromFolder('Fondos');

        // 2. Copas especiales ganadas/participadas
        $copaLloros = DB::table('assist_user_event')
            ->join('events', 'assist_user_event.event_id', '=', 'events.id')
            ->where('assist_user_event.user_id', $profile->user_id)
            ->whereRaw('LOWER(events.name) LIKE ?', ['%lloro%'])
            ->exists();

        $copaLetItRIP = DB::table('assist_user_event')
            ->join('events', 'assist_user_event.event_id', '=', 'events.id')
            ->where('assist_user_event.user_id', $profile->user_id)
            ->whereRaw('LOWER(events.name) LIKE ?', ['%let it%'])
            ->exists();

        $avatars = [];
        if ($copaLloros || $copaLetItRIP) {
            $avatars = array_merge($avatars, $this->getImagesFromFolder('EXC'));
        }

        // 3. Nivel real de suscripción exclusivamente desde subscriptions (sin fallback heredado de trofeos)
        $subscriptionService = app(SubscriptionService::class);
        $subscriptionTier = $subscriptionService->getActiveTier($profile->user);
        $tierRank = $subscriptionService->getTierRank($profile->user);
        $auraMeta = $subscriptionService->getAuraMeta($subscriptionTier);
        $availableSubtitles = $subscriptionService->getSubtitlesForTier($subscriptionTier);
        $canCustomSubtitle = $tierRank >= 3 || Auth::user()->hasRole('admin');
        $canUploadAvatar = $tierRank >= 3 || Auth::user()->hasRole('admin');
        $profileThemes = SubscriptionService::PROFILE_THEMES;
        $currentTheme = $profile->profile_theme;

        return view('profiles.edit', compact(
            'profile', 'regions', 'regionT',
            'avatarOptions', 'bronzeAvatars', 'silverAvatars', 'goldAvatars',
            'marcoOptions', 'marcoBronce', 'marcoPlata', 'marcoOro',
            'fondoOptions',
            'avatars',
            'subscriptionTier', 'tierRank', 'auraMeta',
            'availableSubtitles', 'canCustomSubtitle', 'canUploadAvatar',
            'profileThemes', 'currentTheme',
            'provinces'
        ));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Profile  $profile
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Profile $profile)
    {
        $this->authorize('update', $profile);

        $subscriptionService = app(SubscriptionService::class);
        $isAdmin = Auth::user()->hasRole('admin');
        $tier = $subscriptionService->getActiveTier($profile->user);
        $tierRank = $subscriptionService->getTierRank($profile->user);

        $data = $request->validate([
            'nombre'        => 'required|string|max:80',
            'region_id'     => 'required|exists:regions,id',
            'province_id'   => 'nullable|exists:provinces,id',
            'free_agent'    => 'nullable|boolean',
            'fondo'         => 'nullable|string|max:255',
            'profile_theme' => 'nullable|string|max:40',
            'marco'         => 'nullable|string|max:255',
            'subtitulo'     => 'nullable|string|max:40',
            'imagen'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'default_img'   => 'nullable|string|max:255',
        ]);

        // Si el usuario eligió una Skin CSS de Perfil Público, la guardamos en profiles.fondo como 'theme:<slug>' (0 cambios BD)
        $chosenTheme = isset($data['profile_theme']) ? strtolower(trim((string) $data['profile_theme'])) : null;
        if ($chosenTheme && $chosenTheme !== 'shonen' && isset(SubscriptionService::PROFILE_THEMES[$chosenTheme])) {
            $reqRank = SubscriptionService::PROFILE_THEMES[$chosenTheme]['min_rank'];
            if ($isAdmin || $tierRank >= $reqRank) {
                $data['fondo'] = 'theme:' . $chosenTheme;
            }
        } elseif ($chosenTheme === 'shonen' && empty($data['fondo'])) {
            $data['fondo'] = $profile->fondo && !str_starts_with($profile->fondo, 'theme:')
                ? $profile->fondo
                : 'SBBLFondo.png';
        } elseif (empty($data['fondo'])) {
            $data['fondo'] = $profile->fondo ?: 'SBBLFondo.png';
        }
        unset($data['profile_theme']);

        $data['free_agent'] = $request->has('free_agent') ? 1 : 0;

        // Validación en servidor de subtítulos según nivel real de suscripción
        $rawSubtitulo = isset($data['subtitulo']) ? trim(strip_tags($data['subtitulo'])) : null;
        if (!$isAdmin) {
            if ($tierRank === 0) {
                $data['subtitulo'] = null;
            } elseif ($tierRank === 1 || $tierRank === 2) {
                $allowedSubtitles = $subscriptionService->getSubtitlesForTier($tier);
                $data['subtitulo'] = ($rawSubtitulo && in_array($rawSubtitulo, $allowedSubtitles, true))
                    ? $rawSubtitulo
                    : null;
            } else {
                $data['subtitulo'] = $rawSubtitulo !== '' ? mb_substr($rawSubtitulo, 0, 40) : null;
            }
        } else {
            $data['subtitulo'] = $rawSubtitulo !== '' ? mb_substr($rawSubtitulo, 0, 40) : null;
        }

        // Validación en servidor de marcos (fallback si no se envió y bloqueo de marcos de nivel superior si no corresponde)
        if (empty($data['marco'])) {
            $data['marco'] = $profile->marco ?: 'Marcos/BaseBlue.png';
        } elseif (!$isAdmin) {
            $marcoUpper = strtoupper((string) $data['marco']);
            if (str_contains($marcoUpper, 'MARCOS/ORO/') && $tierRank < 3 && $data['marco'] !== $profile->marco) {
                $data['marco'] = $profile->marco ?: 'Marcos/BaseBlue.png';
            } elseif (str_contains($marcoUpper, 'MARCOS/PLATA/') && $tierRank < 2 && $data['marco'] !== $profile->marco) {
                $data['marco'] = $profile->marco ?: 'Marcos/BaseBlue.png';
            } elseif (str_contains($marcoUpper, 'MARCOS/BRONCE/') && $tierRank < 1 && $data['marco'] !== $profile->marco) {
                $data['marco'] = $profile->marco ?: 'Marcos/BaseBlue.png';
            }
        }

        // Subida de avatar personalizado (exclusivo Aura Oro / Admin) o selección de catálogo
        $array_imagen = [];
        if ($request->hasFile('imagen')) {
            if ($tierRank >= 3 || $isAdmin) {
                $file = $request->file('imagen');
                $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
                $baseUploadDir = \Illuminate\Support\Facades\File::exists('/home/sbbleso/www/storage/upload-profiles')
                    ? '/home/sbbleso/www/storage/upload-profiles'
                    : public_path('storage/upload-profiles');
                $customDir = $baseUploadDir . '/custom';
                \Illuminate\Support\Facades\File::ensureDirectoryExists($customDir);

                $filename = 'custom_' . $profile->user_id . '_' . time() . '.' . $ext;
                $file->move($customDir, $filename);

                // Eliminar avatar custom anterior si existía
                if ($profile->imagen && str_starts_with($profile->imagen, 'upload-profiles/custom/')) {
                    $oldName = basename($profile->imagen);
                    $oldPath = $customDir . '/' . $oldName;
                    if (\Illuminate\Support\Facades\File::exists($oldPath)) {
                        @\Illuminate\Support\Facades\File::delete($oldPath);
                    }
                }

                $array_imagen = ['imagen' => 'upload-profiles/custom/' . $filename];
            } else {
                return back()->withInput()->withErrors([
                    'imagen' => 'Subir tu propio avatar personalizado requiere suscripción Aura Oro.',
                ]);
            }
        } elseif (!empty($data['default_img'])) {
            $selImg = (string) $data['default_img'];
            $selUpper = strtoupper($selImg);
            $allowedAvatar = $isAdmin
                || $profile->imagen === 'upload-profiles/' . $selImg
                || $profile->imagen === $selImg
                || str_starts_with($selUpper, 'BASE/')
                || str_starts_with($selUpper, 'EXC/')
                || (str_starts_with($selUpper, 'BRONCE/') && $tierRank >= 1)
                || (str_starts_with($selUpper, 'PLATA/') && $tierRank >= 2)
                || (str_starts_with($selUpper, 'ORO/') && $tierRank >= 3);

            if ($allowedAvatar) {
                $array_imagen = ['imagen' => 'upload-profiles/' . $selImg];
            }
        }

        $ownerUser = $profile->user;
        $ownerUser->name = $data['nombre'];
        $ownerUser->save();

        unset($data['nombre'], $data['imagen'], $data['default_img']);

        Profile::where('id', $profile->id)->update(array_merge($data, $array_imagen));
        $subscriptionService->forgetSupportersCache();

        return redirect()->route('profiles.show', $profile)->with('success', 'Perfil actualizado correctamente.');
    }


    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Profile  $profile
     * @return \Illuminate\Http\Response
     */
    public function updatePoints(Request $request, Profile $profile)
    {

        // Validar
        $data = request()->validate([
            'points_s3' => 'required',
        ]);

        // Asignar los valores
        $profile->points_s3 = $data['points_s3'];

        $profile->save();

        $profiles = Profile::orderBy('id', 'ASC')->get();

        return view('profiles.indexAdmin', compact('profiles'));
    }

    public function updatePointsX(Request $request, Profile $profile)
    {

        // Validar
        $data = request()->validate([
            'points_x3' => 'required',
        ]);

        // Asignar los valores
        $profile->points_x3 = $data['points_x3'];

        $profile->save();

        $profiles = Profile::orderBy('id', 'ASC')->get();

        return view('profiles.indexAdminX', compact('profiles'));
    }

    public function updateAllPointsX(Request $request)
    {
        // Validar que todos los puntos sean numéricos y opcionales
        $data = $request->validate([
            'points_x3.*' => 'nullable|numeric',
        ]);

        // Iterar sobre los perfiles y actualizar los puntos
        foreach ($request->input('points_x3', []) as $profileId => $points) {
            $profile = Profile::find($profileId);
            if ($profile) {
                $profile->points_x3 = $points;
                $profile->save();
            }
        }

        // Redirigir con mensaje de éxito
        return redirect()->route('profiles.indexAdminX')
            ->with('success', 'Puntos actualizados correctamente');
    }


    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Profile  $profile
     * @return \Illuminate\Http\Response
     */
    public function destroy(Profile $profile)
    {
        //
    }

    public function ranking(Request $request)
{
    // 1. LIMPIEZA DE FILTROS
    $limit = $request->input('limit', 25);
    if ($limit !== 'all') {
        $limit = (int) $limit;
    }

    $region = $request->input('region');
    $region = ($region === 'all' || trim($region) === '') ? null : $region;

    $province = $request->input('province');
    $province = ($province === 'all' || trim($province) === '') ? null : $province;

    // 2. FUNCIÓN PARA GENERAR RANKINGS (Optimizada sin carga de imágenes)
    $getBladersByPoints = function ($column) use ($limit, $region, $province) {
        return \App\Models\Profile::with([
            'user' => function($q) { $q->select('users.id', 'users.name'); },
            'region' => function($q) { $q->select('regions.id', 'regions.name'); },
            'province' => function($q) { $q->select('provinces.id', 'provinces.name'); }
        ])
        ->select('profiles.id', 'profiles.user_id', 'profiles.region_id', 'profiles.province_id', 'profiles.' . $column)
        ->when($region, function ($q) use ($region) {
            return $q->whereHas('region', function ($q2) use ($region) {
                $q2->where('regions.name', $region);
            });
        })
        ->when($province, function ($q) use ($province) {
            return $q->where('profiles.province_id', $province);
        })
        ->where('profiles.' . $column, '!=', 0)
        ->orderBy('profiles.' . $column, 'DESC')
        ->orderBy('profiles.id', 'ASC')
        ->when($limit !== 'all', function ($q) use ($limit) {
            return $q->take($limit);
        })
        ->get(); // Retorno directo, sin maps pesados en memoria
    };

    // 3. GENERACIÓN DE LOS RANKINGS
    $bladers_points    = $getBladersByPoints('points');       // Season 1
    $bladers_points_s2 = $getBladersByPoints('points_s2');    // Season 2
    $bladers_points_s3 = $getBladersByPoints('points_s3');    // Season 3
    $bladers_points_x1 = $getBladersByPoints('points_x1');    // Beyblade X 1
    $bladers_points_x2 = $getBladersByPoints('points_x2');    // Beyblade X 2
    $bladers_points_x3 = $getBladersByPoints('points_x3');    // Beyblade X 3

    $regionsWithProvinces = \App\Models\Region::with('provinces')->orderBy('name')->get();

    $allRankingUserIds = collect()
        ->merge($bladers_points->pluck('user_id'))
        ->merge($bladers_points_s2->pluck('user_id'))
        ->merge($bladers_points_s3->pluck('user_id'))
        ->merge($bladers_points_x1->pluck('user_id'))
        ->merge($bladers_points_x2->pluck('user_id'))
        ->merge($bladers_points_x3->pluck('user_id'))
        ->unique()
        ->values()
        ->all();

    $activeTiersMap = app(SubscriptionService::class)->getActiveTiersByUserIds($allRankingUserIds);

    return view('profiles.ranking', compact(
        'bladers_points', 'bladers_points_s2', 'bladers_points_s3',
        'bladers_points_x1', 'bladers_points_x2', 'bladers_points_x3',
        'limit', 'region', 'province', 'regionsWithProvinces', 'activeTiersMap'
    ));
}



    public function wrapped(Profile $profile)
    {
        $viewer = Auth::user();
        $subscriptionService = app(SubscriptionService::class);
        $isOwnerOrAdmin = ($viewer && ($viewer->id === $profile->user_id || $viewer->hasRole('admin')));

        if (!$isOwnerOrAdmin) {
            abort(403, 'Solo puedes consultar tu propio SBBL Wrapped.');
        }

        if (!$viewer->hasRole('admin') && !$subscriptionService->hasAtLeast($viewer, 'oro')) {
            return redirect()->route('planes.index')
                ->with('error', 'El SBBL Wrapped de Temporada bajo demanda es una función exclusiva de Aura Oro.');
        }

        $userId = $profile->user_id;
        $seasonStart = config('sbbl.season_start', '2026-09-01');

        $primerTorneo = DB::table('assist_user_event as aue')
            ->join('events as e', 'aue.event_id', '=', 'e.id')
            ->where('aue.user_id', $userId)
            ->where('e.date', '>=', $seasonStart)
            ->orderBy('e.date', 'asc')
            ->select('e.id as event_id')
            ->first();

        $datosTorneo = $primerTorneo ? Event::with('region')->find($primerTorneo->event_id) : null;

        $numeroTorneos = DB::table('assist_user_event as aue')
            ->join('events as e', 'aue.event_id', '=', 'e.id')
            ->where('aue.user_id', $userId)
            ->where('e.date', '>=', $seasonStart)
            ->whereNotNull('aue.puesto')
            ->whereNotIn('aue.puesto', ['nopresentado', 'dropped', ''])
            ->count();

        $torneosGanados = DB::table('assist_user_event as aue')
            ->join('events as e', 'aue.event_id', '=', 'e.id')
            ->where('aue.user_id', $userId)
            ->where('e.date', '>=', $seasonStart)
            ->whereRaw('LOWER(aue.puesto) = ?', ['primero'])
            ->count();

        $puntosTemporada = (int) DB::table('points_log as pl')
            ->join('events as e', 'pl.event_id', '=', 'e.id')
            ->where('pl.user_id', $userId)
            ->where('pl.modo', '!=', 'fantasy_reward')
            ->where('e.date', '>=', $seasonStart)
            ->sum('pl.puntos');

        // Mejor y peor combo desde match_battles (con fallback a tournament_results)
        $mejorCombo = DB::selectOne("
            SELECT c.blade, c.ratchet, c.bit,
                   COUNT(*) as total_victorias,
                   SUM(LEAST(3, GREATEST(1, mb.points_awarded))) as total_puntos_ganados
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
              AND c.blade IS NOT NULL AND c.blade NOT LIKE '%Selecciona%'
            GROUP BY c.blade, c.ratchet, c.bit
            ORDER BY total_puntos_ganados DESC, total_victorias DESC
            LIMIT 1
        ", [$userId, $seasonStart]);

        $peorCombo = DB::selectOne("
            SELECT c.blade, c.ratchet, c.bit,
                   COUNT(*) as total_derrotas,
                   SUM(LEAST(3, GREATEST(1, mb.points_awarded))) as total_puntos_perdidos
            FROM match_battles mb
            JOIN tournament_matches tm ON mb.tournament_match_id = tm.id
            JOIN events e ON tm.event_id = e.id
            JOIN tournament_results c ON c.id = CASE
                WHEN mb.winner_id = tm.player1_id THEN mb.player2_combo_id
                ELSE mb.player1_combo_id
            END
            WHERE mb.winner_id IS NOT NULL
              AND mb.winner_id != ?
              AND (tm.player1_id = ? OR tm.player2_id = ?)
              AND e.date >= ?
              AND mb.finish_type IN ('spin', 'over', 'burst', 'xtreme')
              AND c.blade IS NOT NULL AND c.blade NOT LIKE '%Selecciona%'
            GROUP BY c.blade, c.ratchet, c.bit
            ORDER BY total_puntos_perdidos DESC, total_derrotas DESC
            LIMIT 1
        ", [$userId, $userId, $userId, $seasonStart]);

        $telemetry = $subscriptionService->getPlayerTelemetry($userId);

        return view('profiles.wrapped', compact(
            'profile', 'datosTorneo', 'numeroTorneos', 'torneosGanados',
            'puntosTemporada', 'mejorCombo', 'peorCombo', 'telemetry'
        ));
    }

    /**
     * Exportación CSV de historial de torneos y combates de la temporada (Exclusivo Aura Oro / Admin).
     */
    public function exportHistoryCsv(Profile $profile)
    {
        $viewer = Auth::user();
        $subscriptionService = app(SubscriptionService::class);

        if (!$viewer || ($viewer->id !== $profile->user_id && !$viewer->hasRole('admin'))) {
            abort(403, 'Acceso denegado.');
        }

        if (!$viewer->hasRole('admin') && !$subscriptionService->hasAtLeast($viewer, 'oro')) {
            return redirect()->route('planes.index')
                ->with('error', 'La exportación CSV de tu historial competitivo es exclusiva de Aura Oro.');
        }

        $userId = $profile->user_id;
        $seasonStart = config('sbbl.season_start', '2026-09-01');

        $rows = DB::select("
            SELECT
                e.date as fecha,
                e.name as evento,
                e.beys as tipo_evento,
                tm.round_number as ronda,
                tm.bracket_type as fase,
                CASE WHEN tm.player1_id = ? THEN u2.name ELSE u1.name END as rival,
                CASE WHEN mb.winner_id = ? THEN 'VICTORIA' ELSE 'DERROTA' END as resultado,
                mb.finish_type as tipo_finish,
                LEAST(3, GREATEST(1, mb.points_awarded)) as puntos,
                CONCAT_WS(' ', my_c.blade, my_c.ratchet, my_c.bit) as mi_combo,
                CONCAT_WS(' ', riv_c.blade, riv_c.ratchet, riv_c.bit) as combo_rival
            FROM match_battles mb
            JOIN tournament_matches tm ON mb.tournament_match_id = tm.id
            JOIN events e ON tm.event_id = e.id
            LEFT JOIN users u1 ON tm.player1_id = u1.id
            LEFT JOIN users u2 ON tm.player2_id = u2.id
            LEFT JOIN tournament_results my_c ON my_c.id = CASE WHEN tm.player1_id = ? THEN mb.player1_combo_id ELSE mb.player2_combo_id END
            LEFT JOIN tournament_results riv_c ON riv_c.id = CASE WHEN tm.player1_id = ? THEN mb.player2_combo_id ELSE mb.player1_combo_id END
            WHERE (tm.player1_id = ? OR tm.player2_id = ?)
              AND e.date >= ?
              AND mb.winner_id IS NOT NULL
              AND mb.finish_type IN ('spin', 'over', 'burst', 'xtreme')
            ORDER BY e.date DESC, tm.id DESC, mb.id DESC
        ", [$userId, $userId, $userId, $userId, $userId, $userId, $seasonStart]);

        $filename = 'sbbl-historial-' . $this->toSlug($profile->user->name) . '-' . now()->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            // BOM UTF-8 para compatibilidad directa con Excel
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Fecha', 'Torneo', 'Tipo', 'Ronda', 'Fase', 'Rival', 'Resultado', 'Finish', 'Puntos', 'Mi Combo', 'Combo Rival'], ';');
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->fecha,
                    $r->evento,
                    $r->tipo_evento,
                    $r->ronda,
                    $r->fase,
                    $r->rival ?: 'Desconocido',
                    $r->resultado,
                    strtoupper((string) $r->tipo_finish),
                    $r->puntos,
                    trim((string) $r->mi_combo) ?: '-',
                    trim((string) $r->combo_rival) ?: '-',
                ], ';');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Resumen JSON para generar la Tarjeta Post-Torneo en PNG (Aura Plata+ o Admin).
     */
    public function getTournamentCardSummary(Profile $profile, Event $event)
    {
        $viewer = Auth::user();
        $subscriptionService = app(SubscriptionService::class);

        if (!$viewer || ($viewer->id !== $profile->user_id && !$viewer->hasRole('admin'))) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado.'], 403);
        }

        if (!$viewer->hasRole('admin') && !$subscriptionService->hasAtLeast($viewer, 'plata')) {
            return response()->json([
                'success' => false,
                'message' => 'La Tarjeta Post-Torneo en PNG está reservada a suscriptores Aura Plata o superior.',
            ], 403);
        }

        $summary = $subscriptionService->getTournamentCardSummary($profile->user_id, $event->id);
        if (!$summary) {
            return response()->json(['success' => false, 'message' => 'Evento no encontrado.'], 404);
        }

        return response()->json(['success' => true, 'summary' => $summary]);
    }

    public function rankingPorSplits()
    {
        // Fechas genéricas Temporada 3 (2026-2027)
        $splits = [
            'Split CX' => ['2026-09-04', '2026-11-30'],
            'Split 2'  => ['2026-12-01', '2027-02-28'],
            'Split 3'  => ['2027-03-01', '2027-05-30'],
        ];

        $data = [];
        $hoy = \Carbon\Carbon::now()->startOfDay();
        $activeSplitIndex = 0;
        $index = 0;
        $splitUserIds = [];

        foreach ($splits as $nombre => [$start, $end]) {
            if ($hoy->between($start, $end) || $hoy->greaterThan($end)) {
                $activeSplitIndex = $index;
            }

            $rows = DB::table('points_log')
                ->join('events', 'points_log.event_id', '=', 'events.id')
                ->join('users', 'points_log.user_id', '=', 'users.id')
                ->select('users.id', 'users.name', DB::raw('SUM(points_log.puntos) as total_puntos'))
                ->whereBetween('events.date', [$start, $end])
                ->where('points_log.modo', '!=', 'fantasy_reward')
                ->groupBy('users.id', 'users.name')
                ->orderByDesc('total_puntos')
                ->get();

            $data[$nombre] = $rows;
            foreach ($rows as $r) {
                $splitUserIds[] = (int) $r->id;
            }
            $index++;
        }

        $activeTiersMap = app(SubscriptionService::class)->getActiveTiersByUserIds($splitUserIds);

        return view('profiles.splits', compact('data', 'splits', 'activeSplitIndex', 'activeTiersMap'));
    }


    public function getDetails($id)
    {
        $blader = Profile::with(['user.activeSubscription.plan', 'region'])->findOrFail($id);
        $user = $blader->user;
        $subscriptionService = app(SubscriptionService::class);

        $teamName = 'Ninguno';
        $teamLogoData = null;
        $teamPoints = 0;

        $torneosJugados = 0;
        $primeros = 0;
        $segundos = 0;
        $terceros = 0;
        $torneosJugados_x2 = 0;
        $torneosJugados_x1 = 0;
        $mostrarEstadisticas = false;
        $finishes = null;

        $viewerIsSubscribed = Auth::check() && (
            $subscriptionService->hasAtLeast(Auth::user(), 'bronce') || Auth::user()->hasRole('admin')
        );

        if ($user) {
            if ($viewerIsSubscribed) {
                $mostrarEstadisticas = true;

                // Temporada 3 activa
                $bladerData = DB::table('assist_user_event')
                    ->join('events', 'assist_user_event.event_id', '=', 'events.id')
                    ->where('assist_user_event.user_id', $user->id)
                    ->where('events.date', '>=', config('sbbl.season_start'))
                    ->select('assist_user_event.puesto')
                    ->get();

                $torneosJugados = $bladerData->count();
                $primeros = $bladerData->filter(fn($r) => strtolower((string) $r->puesto) === 'primero')->count();
                $segundos = $bladerData->filter(fn($r) => strtolower((string) $r->puesto) === 'segundo')->count();
                $terceros = $bladerData->filter(fn($r) => strtolower((string) $r->puesto) === 'tercero')->count();

                // Temporada 2 (25/26)
                $torneosJugados_x2 = DB::table('assist_user_event')
                    ->join('events', 'assist_user_event.event_id', '=', 'events.id')
                    ->where('assist_user_event.user_id', $user->id)
                    ->whereBetween('events.date', ['2025-09-01', '2026-08-31'])
                    ->count();

                // Temporada 1 (24/25)
                $torneosJugados_x1 = DB::table('assist_user_event')
                    ->join('events', 'assist_user_event.event_id', '=', 'events.id')
                    ->where('assist_user_event.user_id', $user->id)
                    ->whereBetween('events.date', ['2024-06-01', '2025-06-30'])
                    ->count();

                $telemetry = $subscriptionService->getPlayerTelemetry($user->id);
                $finishes = $telemetry['finishes'];
            }

            $teamData = DB::table('team_user')
                ->where('user_id', $user->id)
                ->select('team_id')
                ->first();

            if ($teamData) {
                $team = DB::table('teams')->where('id', $teamData->team_id)->first();
                if ($team) {
                    $teamName = $team->name;
                    $teamLogoData = $team->logo;
                    $teamPoints = $team->points_x3;
                }
            }
        }

        return response()->json([
            'user_id'              => $blader->user_id,
            'nombre'               => $blader->user->name,
            'region'               => $blader->region->name ?? 'No definida',
            'puntos_x1'            => $blader->points_x1 ?? 0,
            'puntos_x2'            => $blader->points_x2 ?? 0,
            'puntos_x3'            => $blader->points_x3 ?? 0,
            'subtitulo'            => $blader->subtitulo,
            'imagen'               => $blader->avatar_url,
            'marco'                => $blader->marco_url,
            'aura_tier'            => $subscriptionService->getActiveTier($user),
            'free_agent'           => $blader->free_agent ? 'Sí' : 'No',
            'equipo_nombre'        => $teamName,
            'equipo_logo_b64'      => $teamLogoData,
            'equipo_puntos'        => $teamPoints,
            'mostrar_estadisticas' => $mostrarEstadisticas,
            'torneos_jugados'      => $torneosJugados,
            'primeros'             => $primeros,
            'segundos'             => $segundos,
            'terceros'             => $terceros,
            'torneos_jugados_x2'   => $torneosJugados_x2,
            'torneos_jugados_x1'   => $torneosJugados_x1,
            'finishes'             => $finishes,
            'is_subscribed'        => $viewerIsSubscribed,
        ]);
    }

    private function getImagesFromFolder($folderName)
    {
        // 1. Ruta específica de TU SERVIDOR (La que has confirmado que funciona)
        $pathServer = "/home/sbbleso/www/storage/upload-profiles/{$folderName}";

        // 2. Ruta estándar de Laravel (Para que te siga funcionando en Local/XAMPP)
        $pathLocal = public_path("storage/upload-profiles/{$folderName}");

        $pathFinal = null;
        $urlPrefix = '';

        // Lógica de decisión:
        if (File::exists($pathServer)) {
            // Estamos en el SERVIDOR
            $pathFinal = $pathServer;
            $urlPrefix = 'storage/upload-profiles/';
        } elseif (File::exists($pathLocal)) {
            // Estamos en LOCAL
            $pathFinal = $pathLocal;
            $urlPrefix = 'storage/upload-profiles/';
        } else {
            // Intento final: buscar en carpeta pública normal (sin storage)
            $pathFinal = public_path("upload-profiles/{$folderName}");
            if (File::exists($pathFinal)) {
                $urlPrefix = 'upload-profiles/';
            } else {
                return []; // No existe
            }
        }

        // Leemos los archivos
        $files = File::files($pathFinal);
        $options = [];

        foreach ($files as $file) {
            if (in_array(strtolower($file->getExtension()), ['webp', 'png', 'gif', 'jpg', 'jpeg'])) {

                $filename = $file->getFilename();

                // Key para BD
                $key = $folderName . '/' . $filename;

                // Value para el navegador (usando el prefijo correcto)
                $value = $urlPrefix . $folderName . '/' . $filename;

                $options[$key] = $value;
            }
        }

        ksort($options);

        return $options;
    }
public function showPublic($slug)
{
    // 1. Parsear Slug
    if (!preg_match('/^(.+)-(\d+)$/', $slug, $matches)) {
        abort(404);
    }

    $nameSlug = $matches[1];
    $userId   = (int) $matches[2];

    // 2. Carga de datos
    $user = User::with(array(
        'activeSubscription.plan',
        'profile.region',
        'profile.trophies',
        'teams',
        'assistsEvents' => function ($q) {
            $q->whereNotNull('puesto')->orderBy('date', 'desc');
        }
    ))->findOrFail($userId);

    // 3. Validación de URL canónica
    $nameLower = mb_strtolower($user->name);
    $nameLower = preg_replace('/\s+/', '-', trim($nameLower));
    $nameLower = preg_replace('/[^a-z0-9\-_.]/', '', $nameLower);
    $expectedSlug = $nameLower;

    $canonicalSlug = $expectedSlug . '-' . str_pad($userId, 4, '0', STR_PAD_LEFT);

    if (strtolower($nameSlug) !== strtolower($expectedSlug)) {
        return redirect()->route('blader.public', array('slug' => $canonicalSlug), 301);
    }

    // --- CÁLCULO DE ESTADÍSTICAS GENERALES ---
    $eventos = $user->assistsEvents;
    $totalTorneos = $eventos->count();
    $totalVictorias = 0;

    foreach ($eventos as $e) {
        $p = mb_strtolower($e->pivot->puesto);
        if ($p == '1' || $p == 'primero') {
            $totalVictorias++;
        }
    }

    $winRate = $totalTorneos > 0 ? round(($totalVictorias / $totalTorneos) * 100, 1) : 0;

    // --- ESTADÍSTICAS POR TEMPORADA (Manual) ---
    $statsPorTemporada = array();
    foreach ($eventos as $e) {
        $fecha = \Carbon\Carbon::parse($e->date);
        $tempNombre = 'Otras';

        if ($fecha->greaterThanOrEqualTo(config('sbbl.season_start', '2026-09-01'))) {
            $tempNombre = 'Temporada 3';
        } elseif ($fecha->between('2025-09-01', '2026-08-31')) {
            $tempNombre = 'Temporada 2';
        } elseif ($fecha->between('2024-07-01', '2025-06-30')) {
            $tempNombre = 'Temporada 1';
        }

        if (!isset($statsPorTemporada[$tempNombre])) {
            // Asignamos los puntos desde el perfil según la temporada
            $puntosBase = 0;
            if ($tempNombre == 'Temporada 1') {
                $puntosBase = $user->profile->points_x1; // O 'points' si es la antigua
            } elseif ($tempNombre == 'Temporada 2') {
                $puntosBase = $user->profile->points_x2;
            } elseif ($tempNombre == 'Temporada 3') {
                $puntosBase = $user->profile->points_x3;
            }

            $statsPorTemporada[$tempNombre] = array(
                'torneos'  => 0,
                'puntos'   => $puntosBase, // Cargamos el valor de la columna de la tabla profiles
                'primeros' => 0,
                'segundos' => 0,
                'terceros' => 0
            );
        }

        $statsPorTemporada[$tempNombre]['torneos']++;

        // Si quieres SUMAR los puntos del pivot ADEMÁS de los de la columna, deja la línea de abajo.
        // Si los puntos de la columna ya son el total, COMENTA la línea siguiente:
        // $statsPorTemporada[$tempNombre]['puntos'] += ($e->pivot->puntos ?? 0);

        $p = mb_strtolower($e->pivot->puesto);
        if ($p == '1' || $p == 'primero') $statsPorTemporada[$tempNombre]['primeros']++;
        if ($p == '2' || $p == 'segundo') $statsPorTemporada[$tempNombre]['segundos']++;
        if ($p == '3' || $p == 'tercero') $statsPorTemporada[$tempNombre]['terceros']++;
    }

    $statsPorTemporada = collect($statsPorTemporada);

    // --- EVOLUCIÓN DE PUNTOS (points_log) ---
    $puntosLog = \DB::table('points_log')
        ->join('events', 'points_log.event_id', '=', 'events.id')
        ->where('points_log.user_id', $userId)
        ->where('points_log.modo', '!=', 'fantasy_reward')
        ->select('points_log.puntos', 'events.date', 'events.name')
        ->orderBy('events.date', 'desc')
        ->take(8)
        ->get();

    $graficaPuntos = array();
    $graficaLabels = array();
    $ultimoEvento = null;

    $puntosLogArray = array_reverse($puntosLog->toArray());

    foreach ($puntosLogArray as $log) {
        $graficaPuntos[] = $log->puntos;
        $graficaLabels[] = \Carbon\Carbon::parse($log->date)->format('d/m');
        $ultimoEvento = $log->name;
    }

// --- RENDIMIENTO POR TIPO (Basado en campo 'beys') ---
    $agrupadoPorTipo = array();

    // Definimos un mapeo para que los nombres luzcan bien en la vista
    $nombresFormateados = array(
        'ranking'     => 'Ranking',
        'rankingplus' => 'Ranking',
        'quedada'     => 'Quedada',
        'grancopa'    => 'Gran Copa'
    );

    foreach ($eventos as $e) {
        // Usamos el campo 'beys' como identificador de tipo
        $tipoRaw = mb_strtolower($e->beys);

        // Solo procesamos si es uno de los tipos que te interesan
        if (isset($nombresFormateados[$tipoRaw])) {
            $tipoVisible = $nombresFormateados[$tipoRaw];

            if (!isset($agrupadoPorTipo[$tipoVisible])) {
                $agrupadoPorTipo[$tipoVisible] = array('torneos' => 0, 'top4' => 0);
            }

            $agrupadoPorTipo[$tipoVisible]['torneos']++;

            $p = mb_strtolower($e->pivot->puesto);
            $esTop4 = in_array($p, array('1', '2', '3', '4', 'primero', 'segundo', 'tercero', 'cuarto'));

            if ($esTop4) {
                $agrupadoPorTipo[$tipoVisible]['top4']++;
            }
        }
    }

    $winRatePorTipo = array();
    foreach ($agrupadoPorTipo as $nombre => $data) {
        $winRatePorTipo[$nombre] = array(
            'torneos' => $data['torneos'],
            'tasa'    => round(($data['top4'] / $data['torneos']) * 100)
        );
    }

    // --- COMBOS DE LA SEASON ACTUAL (match_battles + stats reales) ---
    $seasonStart = (string) config('sbbl.season_start', '2026-09-01');
    $topCombosRaw = \DB::select("
        SELECT
            blade,
            CASE WHEN over_blade IS NULL OR over_blade = '' OR over_blade LIKE '%Selecciona%' THEN '' ELSE over_blade END as over_blade,
            CASE WHEN assist_blade IS NULL OR assist_blade = '' OR assist_blade LIKE '%Selecciona%' THEN '' ELSE assist_blade END as assist_blade,
            ratchet,
            bit,
            COUNT(*) as total_batallas,
            SUM(is_win) as wins,
            SUM(is_loss) as losses,
            ROUND((SUM(is_win) / GREATEST(COUNT(*), 1)) * 100, 1) as win_rate,
            ROUND(SUM(pts_won) / GREATEST(COUNT(*), 1), 2) as nap_ofensivo,
            ROUND(SUM(pts_lost) / GREATEST(COUNT(*), 1), 2) as nap_defensivo,
            ROUND((SUM(pts_won) - SUM(pts_lost)) / GREATEST(COUNT(*), 1), 2) as nap_neto,
            SUM(spin_w) as spin_w, SUM(over_w) as over_w, SUM(burst_w) as burst_w, SUM(xtreme_w) as xtreme_w,
            SUM(spin_l) as spin_l, SUM(over_l) as over_l, SUM(burst_l) as burst_l, SUM(xtreme_l) as xtreme_l
        FROM (
            SELECT
                c.blade, c.over_blade, c.assist_blade, c.ratchet, c.bit,
                (mb.winner_id = c.user_id) as is_win,
                (mb.winner_id != c.user_id AND mb.winner_id IS NOT NULL) as is_loss,
                CASE WHEN mb.winner_id = c.user_id THEN LEAST(3, GREATEST(1, mb.points_awarded)) ELSE 0 END as pts_won,
                CASE WHEN mb.winner_id != c.user_id AND mb.winner_id IS NOT NULL THEN LEAST(3, GREATEST(1, mb.points_awarded)) ELSE 0 END as pts_lost,
                CASE WHEN mb.winner_id = c.user_id AND mb.finish_type = 'spin' THEN 1 ELSE 0 END as spin_w,
                CASE WHEN mb.winner_id = c.user_id AND mb.finish_type = 'over' THEN 1 ELSE 0 END as over_w,
                CASE WHEN mb.winner_id = c.user_id AND mb.finish_type = 'burst' THEN 1 ELSE 0 END as burst_w,
                CASE WHEN mb.winner_id = c.user_id AND mb.finish_type = 'xtreme' THEN 1 ELSE 0 END as xtreme_w,
                CASE WHEN mb.winner_id != c.user_id AND mb.finish_type = 'spin' THEN 1 ELSE 0 END as spin_l,
                CASE WHEN mb.winner_id != c.user_id AND mb.finish_type = 'over' THEN 1 ELSE 0 END as over_l,
                CASE WHEN mb.winner_id != c.user_id AND mb.finish_type = 'burst' THEN 1 ELSE 0 END as burst_l,
                CASE WHEN mb.winner_id != c.user_id AND mb.finish_type = 'xtreme' THEN 1 ELSE 0 END as xtreme_l
            FROM match_battles mb
            JOIN tournament_matches tm ON mb.tournament_match_id = tm.id
            JOIN events e ON tm.event_id = e.id
            JOIN tournament_results c ON mb.player1_combo_id = c.id
            WHERE c.user_id = ?
              AND e.date >= ?
              AND mb.winner_id IS NOT NULL
              AND mb.finish_type IN ('spin','over','burst','xtreme')
              AND c.blade IS NOT NULL AND c.blade NOT LIKE '%Selecciona%' AND c.blade != 'DESCONOCIDO'
            UNION ALL
            SELECT
                c.blade, c.over_blade, c.assist_blade, c.ratchet, c.bit,
                (mb.winner_id = c.user_id) as is_win,
                (mb.winner_id != c.user_id AND mb.winner_id IS NOT NULL) as is_loss,
                CASE WHEN mb.winner_id = c.user_id THEN LEAST(3, GREATEST(1, mb.points_awarded)) ELSE 0 END as pts_won,
                CASE WHEN mb.winner_id != c.user_id AND mb.winner_id IS NOT NULL THEN LEAST(3, GREATEST(1, mb.points_awarded)) ELSE 0 END as pts_lost,
                CASE WHEN mb.winner_id = c.user_id AND mb.finish_type = 'spin' THEN 1 ELSE 0 END as spin_w,
                CASE WHEN mb.winner_id = c.user_id AND mb.finish_type = 'over' THEN 1 ELSE 0 END as over_w,
                CASE WHEN mb.winner_id = c.user_id AND mb.finish_type = 'burst' THEN 1 ELSE 0 END as burst_w,
                CASE WHEN mb.winner_id = c.user_id AND mb.finish_type = 'xtreme' THEN 1 ELSE 0 END as xtreme_w,
                CASE WHEN mb.winner_id != c.user_id AND mb.finish_type = 'spin' THEN 1 ELSE 0 END as spin_l,
                CASE WHEN mb.winner_id != c.user_id AND mb.finish_type = 'over' THEN 1 ELSE 0 END as over_l,
                CASE WHEN mb.winner_id != c.user_id AND mb.finish_type = 'burst' THEN 1 ELSE 0 END as burst_l,
                CASE WHEN mb.winner_id != c.user_id AND mb.finish_type = 'xtreme' THEN 1 ELSE 0 END as xtreme_l
            FROM match_battles mb
            JOIN tournament_matches tm ON mb.tournament_match_id = tm.id
            JOIN events e ON tm.event_id = e.id
            JOIN tournament_results c ON mb.player2_combo_id = c.id
            WHERE c.user_id = ?
              AND e.date >= ?
              AND mb.winner_id IS NOT NULL
              AND mb.finish_type IN ('spin','over','burst','xtreme')
              AND c.blade IS NOT NULL AND c.blade NOT LIKE '%Selecciona%' AND c.blade != 'DESCONOCIDO'
        ) as s3_combos
        GROUP BY blade, over_blade, assist_blade, ratchet, bit
        ORDER BY total_batallas DESC, nap_neto DESC, win_rate DESC
        LIMIT 12
    ", [$userId, $seasonStart, $userId, $seasonStart]);

    $topCombos = [];
    foreach ($topCombosRaw as $c) {
        $obj = new \stdClass();
        $obj->combo_name    = trim($c->blade . ' ' . $c->ratchet . ' ' . $c->bit);
        $obj->blade         = $c->blade;
        $obj->over_blade    = $c->over_blade;
        $obj->assist_blade  = $c->assist_blade;
        $obj->ratchet       = $c->ratchet;
        $obj->bit           = $c->bit;
        $obj->partidas      = (int) $c->total_batallas;
        $obj->wins          = (int) $c->wins;
        $obj->losses        = (int) $c->losses;
        $obj->win_rate      = (float) $c->win_rate;
        $obj->nap_ofensivo  = (float) $c->nap_ofensivo;
        $obj->nap_defensivo = (float) $c->nap_defensivo;
        $obj->nap_neto      = (float) $c->nap_neto;
        $obj->spin_w        = (int) $c->spin_w;
        $obj->spin_l        = (int) $c->spin_l;
        $obj->over_w        = (int) $c->over_w;
        $obj->over_l        = (int) $c->over_l;
        $obj->burst_w       = (int) $c->burst_w;
        $obj->burst_l       = (int) $c->burst_l;
        $obj->xtreme_w      = (int) $c->xtreme_w;
        $obj->xtreme_l      = (int) $c->xtreme_l;
        $topCombos[] = $obj;
    }

    // --- RESULTADO FINAL ---
    $primerosPuntos = $user->profile->points_x3 ?? 0;

    $subscriptionService = app(SubscriptionService::class);
    $ownerSub = $subscriptionService->getActiveSubscription($user);
    $ownerTier = $subscriptionService->getActiveTier($user);
    $auraMeta = $subscriptionService->getAuraMeta($ownerTier);
    $tenureBadge = $subscriptionService->getTenureBadge($ownerSub);
    $telemetry = $ownerTier ? $subscriptionService->getPlayerTelemetry($userId) : null;
    $signatureDeck = $ownerTier ? $subscriptionService->getSignatureDeck($userId) : [];

    // Validar que el tema CSS del perfil público corresponde al tier actual del dueño
    $rawTheme = $user->profile ? $user->profile->profile_theme : 'shonen';
    $themeMinRank = SubscriptionService::PROFILE_THEMES[$rawTheme]['min_rank'] ?? 99;
    $profileTheme = (($auraMeta['rank'] ?? 0) >= $themeMinRank) ? $rawTheme : 'shonen';

    $seasonRank = ($user->profile && $user->profile->points_x3 > 0)
        ? (Profile::where('points_x3', '>', $user->profile->points_x3)->count() + 1)
        : null;

    return view('profiles.public', array(
        'user' => $user,
        'ownerTier' => $ownerTier,
        'auraMeta' => $auraMeta,
        'tenureBadge' => $tenureBadge,
        'telemetry' => $telemetry,
        'signatureDeck' => $signatureDeck,
        'profileTheme' => $profileTheme,
        'seasonRank' => $seasonRank,
        'statsPorTemporada' => $statsPorTemporada,
        'totalTorneos' => $totalTorneos,
        'totalVictorias' => $totalVictorias,
        'winRate' => $winRate,
        'temporadasActivas' => $statsPorTemporada->count(),
        'puntosTemporadaActual' => $primerosPuntos,
        'ultimoEvento' => $ultimoEvento,
        'graficaPuntos' => $graficaPuntos,
        'graficaLabels' => $graficaLabels,
        'topCombos' => $topCombos,
        'winRatePorTipo' => $winRatePorTipo,
        'trofeos' => $user->profile->trophies ? $user->profile->trophies : collect(array()),
        'historialEventos' => $eventos,
        'canonicalSlug' => $canonicalSlug
    ));
}
    // Helper: convierte "JoseCalvi1" → "josecalvi1"
    // Conserva números y letras, sustituye espacios por guión
    private function toSlug(string $name): string
    {
        $slug = mb_strtolower($name);
        $slug = preg_replace('/\s+/', '-', trim($slug));
        $slug = preg_replace('/[^a-z0-9\-_.]/', '', $slug);
        return $slug;
    }

    /**
     * Construye las estadísticas de equidad arbitral desde la activación del sistema de arbitraje en el Hub.
     */
    private function buildArbitrationEquityStats($radarMonth, $radarYear): array
    {
        $hubArbitrationStart = '2026-10-09';

        $eventsQuery = \App\Models\Event::with(['region', 'province', 'judges.roles'])
            ->whereIn('beys', ['ranking', 'rankingplus'])
            ->where('date', '>=', $hubArbitrationStart)
            ->whereHas('judges');

        if ($radarMonth !== 'all') {
            $eventsQuery->whereMonth('date', $radarMonth);
        }
        if ($radarYear !== 'all') {
            $eventsQuery->whereYear('date', $radarYear);
        }

        $events = $eventsQuery->orderByDesc('date')->get();

        // Conteo de participantes por evento en una sola consulta agregada
        $eventIds = $events->pluck('id');
        $participantsByEvent = collect();
        if ($eventIds->isNotEmpty()) {
            $participantsByEvent = \Illuminate\Support\Facades\DB::table('assist_user_event')
                ->select('event_id', 'user_id')
                ->whereIn('event_id', $eventIds)
                ->get()
                ->groupBy('event_id');
        }

        $enrichedEvents = $events->map(function ($event) use ($participantsByEvent) {
            $staffNames = [];
            $helperNames = [];

            foreach ($event->judges as $judge) {
                $roles = $judge->roles->pluck('name');
                $isOfficialStaff = $roles->contains('admin') || $roles->contains('juez') || $roles->contains('arbitro');

                if ($isOfficialStaff) {
                    $staffNames[] = $judge->name;
                } else {
                    $label = $roles->contains('revisor') ? "{$judge->name} (Revisor)" : "{$judge->name} (Manual)";
                    $helperNames[] = $label;
                }
            }

            $eventParticipants = $participantsByEvent->get($event->id, collect());
            $dateObj = \Carbon\Carbon::parse($event->date);

            return (object) [
                'id' => $event->id,
                'name' => $event->name,
                'beys' => $event->beys,
                'date' => $event->date,
                'date_formatted' => $dateObj->format('d/m/Y'),
                'month_key' => $dateObj->format('Y-m'),
                'month_label' => mb_strtoupper($dateObj->translatedFormat('F Y')),
                'region_id' => $event->region_id,
                'region_name' => $event->region->name ?? 'Sin región',
                'province_id' => $event->province_id,
                'province_name' => $event->province->name ?? 'Sin provincia',
                'user_ids' => $eventParticipants->pluck('user_id')->unique()->values(),
                'participants_count' => $eventParticipants->count(),
                'staff_count' => count($staffNames),
                'helpers_count' => count($helperNames),
                'total_arbitration' => count($staffNames) + count($helperNames),
                'staff_names' => $staffNames,
                'helper_names' => $helperNames,
            ];
        });

        $regions = \App\Models\Region::with('provinces')->get();

        $regionalStats = $regions->map(function ($region) use ($enrichedEvents) {
            $regionEvents = $enrichedEvents->where('region_id', $region->id)->values();
            $regionSummary = $this->summarizeEventsCollection($regionEvents);
            $hasMultipleProvinces = $region->provinces->count() > 1;

            $provincesStats = collect();
            if ($hasMultipleProvinces) {
                $provincesStats = $region->provinces->map(function ($province) use ($regionEvents) {
                    $provEvents = $regionEvents->where('province_id', $province->id)->values();
                    $provSummary = $this->summarizeEventsCollection($provEvents);

                    return (object) array_merge($provSummary, [
                        'id' => $province->id,
                        'name' => $province->name,
                        'monthly_breakdown' => $this->buildMonthlyBreakdown($provEvents),
                    ]);
                })->sortByDesc('events_count')->values();
            }

            return (object) array_merge($regionSummary, [
                'id' => $region->id,
                'name' => $region->name,
                'has_multiple_provinces' => $hasMultipleProvinces,
                'provinces_stats' => $provincesStats,
                'monthly_breakdown' => $this->buildMonthlyBreakdown($regionEvents),
            ]);
        })->sortByDesc('events_count')->values();

        $globalSummary = $this->summarizeEventsCollection($enrichedEvents);

        return [
            'regionalStats' => $regionalStats,
            'tournamentBreakdown' => $enrichedEvents,
            'summary' => (object) $globalSummary,
        ];
    }

    /**
     * Resume métricas agregadas de una colección de eventos enriquecidos.
     */
    private function summarizeEventsCollection($events): array
    {
        $uniqueUsers = $events->flatMap(fn ($e) => $e->user_ids)->unique()->count();

        return [
            'events_count' => $events->count(),
            'unique_participants' => $uniqueUsers,
            'total_inscriptions' => $events->sum('participants_count'),
            'staff_count' => $events->sum('staff_count'),
            'helpers_count' => $events->sum('helpers_count'),
            'total_arbitration' => $events->sum('total_arbitration'),
        ];
    }

    /**
     * Agrupa eventos enriquecidos por mes para mostrar el desglose mensual.
     */
    private function buildMonthlyBreakdown($events)
    {
        return $events->groupBy('month_key')
            ->sortKeysDesc()
            ->map(function ($monthEvents) {
                $summary = $this->summarizeEventsCollection($monthEvents);
                return (object) array_merge($summary, [
                    'month_label' => $monthEvents->first()->month_label,
                ]);
            })->values();
    }

}
