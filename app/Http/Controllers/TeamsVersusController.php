<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Profile;
use App\Models\Team;
use App\Models\TeamsVersus;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class TeamsVersusController extends Controller
{
    /**
     * Verifica que el usuario autenticado tenga rol de admin o juez.
     */
    private function authorizeStaff(): void
    {
        if (!Auth::check() || !Auth::user()->hasAnyRole(['admin', 'juez', 'arbitro'])) {
            abort(403, 'No tienes permisos para gestionar duelos de equipos.');
        }
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $this->authorizeStaff();

        // 1. Usamos 'with' para traer los equipos de golpe (Evita N+1)
        // 2. Paginamos de 15 en 15 o 20 en 20 para no saturar la vista.
        $versus = TeamsVersus::with(['versus_1', 'versus_2'])
            ->where('created_at', '>=', config('sbbl.season_start') . ' 00:00:00')
            ->orderBy('id', 'DESC')
            ->paginate(50);

        return view('teams_versus.index', compact('versus'));
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function show_all()
    {
        // 1. Ampliamos la memoria por seguridad al renderizar las imágenes
        ini_set('memory_limit', '1024M');

        $currentMonth = \Carbon\Carbon::now()->month;
        $currentYear = \Carbon\Carbon::now()->year;

        // 2. Optimizamos la consulta con "with" seleccionando solo lo necesario
        // y usamos "paginate" en lugar de "get" para no saturar la vista.
        $versus = \App\Models\TeamsVersus::with([
                'versus_1' => function($q) { $q->select('id', 'name', 'logo', 'image'); },
                'versus_2' => function($q) { $q->select('id', 'name', 'logo', 'image'); }
            ])
            ->where('status', 'CLOSED')
            ->whereMonth('created_at', $currentMonth)
            ->whereYear('created_at', $currentYear)
            ->orderBy('id', 'DESC')
            ->paginate(12); // <-- Trae las batallas de 12 en 12

        return view('teams_versus.all', compact('versus'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        // Seleccionamos solo ID y Nombre para dejar las imágenes fuera de la RAM
        $teams = Team::select('id', 'name')->orderBy('name')->get();

        return view('teams_versus.create', compact('teams'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'team_id_1' => 'required|exists:teams,id',
            'team_id_2' => 'required|exists:teams,id|different:team_id_1',
            'result_1'  => 'required|integer|min:0',
            'result_2'  => 'required|integer|min:0',
            'url'       => Auth::user()->hasAnyRole(['juez', 'admin', 'arbitro']) ? 'nullable|url' : 'required|url',
            'modalidad' => 'required|string|max:50',
        ]);

        $team_id_1 = $data['team_id_1'];
        $team_id_2 = $data['team_id_2'];

        $primer_dia_mes_actual = Carbon::now()->startOfMonth();
        $ultimo_dia_mes_actual = Carbon::now()->endOfMonth();

        // 1. Comprobar límite máximo de 5 duelos por equipo al mes
        $partidas_equipo_1 = TeamsVersus::where(function($q) use ($team_id_1) {
            $q->where('team_id_1', $team_id_1)->orWhere('team_id_2', $team_id_1);
        })->whereBetween('created_at', [$primer_dia_mes_actual, $ultimo_dia_mes_actual])->count();

        $partidas_equipo_2 = TeamsVersus::where(function($q) use ($team_id_2) {
            $q->where('team_id_1', $team_id_2)->orWhere('team_id_2', $team_id_2);
        })->whereBetween('created_at', [$primer_dia_mes_actual, $ultimo_dia_mes_actual])->count();

        if ($partidas_equipo_1 >= 5 || $partidas_equipo_2 >= 5) {
            return redirect()->back()->withInput()->with('error', 'El máximo de duelos de equipos por mes es 5. Uno de estos equipos ya ha alcanzado el límite.');
        }

        $se_enfrentaron = TeamsVersus::where(function($query) use ($team_id_1, $team_id_2) {
            $query->where(function($q) use ($team_id_1, $team_id_2) {
                $q->where('team_id_1', $team_id_1)
                ->where('team_id_2', $team_id_2);
            })
            ->orWhere(function($q) use ($team_id_1, $team_id_2) {
                $q->where('team_id_1', $team_id_2)
                ->where('team_id_2', $team_id_1);
            });
        })
        ->whereBetween('created_at', [$primer_dia_mes_actual, $ultimo_dia_mes_actual])
        ->where('matchup', $data['modalidad'])
        ->exists();

        if ($se_enfrentaron) {
            return redirect()->back()->withInput()->with('error', 'Estos equipos ya se han enfrentado una vez este mes');
        }

        DB::table('teams_versus')->insert([
            'team_id_1'  => $data['team_id_1'],
            'team_id_2'  => $data['team_id_2'],
            'result_1'   => $data['result_1'],
            'result_2'   => $data['result_2'],
            'matchup'    => $data['modalidad'],
            'url'        => $data['url'] ?? null,
            'status'     => 'OPEN',
            'created_at' => \Carbon\Carbon::now(),
        ]);

        // 🔁 Redirige en lugar de renderizar
        return redirect()->route('teams_versus.all')
            ->with('success', 'Duelo añadido correctamente');
    }

    /**
     * Display the specified resource.
     */
    public function show(TeamsVersus $duel)
    {
        if (Auth::check() && Auth::user()->hasAnyRole(['admin', 'juez', 'arbitro'])) {
            return redirect()->route('teams_versus.edit', $duel->id);
        }

        return redirect()->route('teams_versus.all');
    }


    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\TeamsVersus  $duel
     * @return \Illuminate\Http\Response
     */
    public function edit(TeamsVersus $duel)
    {
        $this->authorizeStaff();

        $teams = Team::select('id', 'name')->orderBy('name')->get();

        return view('teams_versus.edit', compact('duel', 'teams'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\TeamsVersus  $duel
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, TeamsVersus $duel)
    {
        $this->authorizeStaff();

        $data = $request->validate([
            'team_id_1' => 'required|exists:teams,id',
            'team_id_2' => 'required|exists:teams,id|different:team_id_1',
            'result_1'  => 'required|integer|min:0',
            'result_2'  => 'required|integer|min:0',
            'modalidad' => 'nullable|string|max:50',
            'url'       => 'nullable|url',
            'status'    => 'nullable|in:OPEN,CLOSED,INVALID',
        ]);

        DB::transaction(function () use ($data, $duel, $request) {
            $lockedDuel = TeamsVersus::lockForUpdate()->findOrFail($duel->id);

            $wasScored = ($lockedDuel->status !== 'OPEN' && $lockedDuel->status !== 'INVALID');
            $oldWinnerId = null;
            if ($lockedDuel->result_1 > $lockedDuel->result_2) {
                $oldWinnerId = $lockedDuel->team_id_1;
            } elseif ($lockedDuel->result_2 > $lockedDuel->result_1) {
                $oldWinnerId = $lockedDuel->team_id_2;
            }

            $lockedDuel->team_id_1 = $data['team_id_1'];
            $lockedDuel->team_id_2 = $data['team_id_2'];
            $lockedDuel->result_1 = $data['result_1'];
            $lockedDuel->result_2 = $data['result_2'];
            if (!empty($data['modalidad'])) {
                $lockedDuel->matchup = $data['modalidad'];
            }
            if ($request->has('url')) {
                $lockedDuel->url = $data['url'] ?? null;
            }
            if (!empty($data['status'])) {
                $lockedDuel->status = $data['status'];
            }
            $lockedDuel->save();

            $isNowScored = ($lockedDuel->status !== 'OPEN' && $lockedDuel->status !== 'INVALID');
            $newWinnerId = null;
            if ($lockedDuel->result_1 > $lockedDuel->result_2) {
                $newWinnerId = $lockedDuel->team_id_1;
            } elseif ($lockedDuel->result_2 > $lockedDuel->result_1) {
                $newWinnerId = $lockedDuel->team_id_2;
            }

            if ($wasScored && $oldWinnerId && (!$isNowScored || (int) $oldWinnerId !== (int) $newWinnerId)) {
                $oldWinner = Team::lockForUpdate()->find($oldWinnerId);
                if ($oldWinner && $oldWinner->points_x3 > 0) {
                    $oldWinner->decrement('points_x3');
                }
            }

            if ($isNowScored && $newWinnerId && (!$wasScored || (int) $oldWinnerId !== (int) $newWinnerId)) {
                Team::where('id', $newWinnerId)->increment('points_x3', 1);
            }
        });

        return redirect()->route('teams_versus.index')->with('success', 'Duelo actualizado correctamente.');
    }


    public function versus()
    {
        $teamsVersus = TeamsVersus::where('status', '!=' , null)->orderBy('created_at', 'DESC')->get();

        $create = TeamsVersus::where('status', '!=' , null)
                        ->where('team_id_1', '=', Auth::user()->team_id)
                        ->orWhere('team_id_2', '=', Auth::user()->team_id)
                        ->orderBy('created_at', 'DESC')
                        ->first();

        $diasDiferencia = 6;
        if($create) {
            $hoy = Carbon::parse(Carbon::now());
            $duel = Carbon::parse($create->created_at);
            $diasDiferencia = $duel->diffInDays($hoy);
        }

        return view('generations.versus', compact('teamsVersus', 'diasDiferencia'));
    }


    public function puntuarDuelo(Request $request, $id, $mode, $winner)
    {
        $this->authorizeStaff();

        $alreadyClosed = false;

        DB::transaction(function () use ($id, &$alreadyClosed) {
            $duel = TeamsVersus::lockForUpdate()->findOrFail($id);

            if ($duel->status !== 'OPEN') {
                $alreadyClosed = true;
                return;
            }

            $duel->status = 'CLOSED';
            $duel->save();

            // Determinar el equipo ganador basado en los resultados del duelo
            $winnerId = null;
            if ($duel->result_1 > $duel->result_2) {
                $winnerId = $duel->team_id_1;
            } elseif ($duel->result_2 > $duel->result_1) {
                $winnerId = $duel->team_id_2;
            }

            if ($winnerId) {
                DB::table('teams')
                    ->where('id', $winnerId)
                    ->increment('points_x3', 1);
            }
        });

        if ($alreadyClosed) {
            return redirect()->back()->with('error', 'Este duelo ya había sido resuelto.');
        }

        return redirect()->back()->with('success', 'Puntuaciones actualizadas correctamente');
    }

    // Cambiar estado a INVALID y retirar puntos si ya estaba puntuado
    public function invalidate($id)
    {
        $this->authorizeStaff();

        DB::transaction(function () use ($id) {
            $duel = TeamsVersus::lockForUpdate()->findOrFail($id);

            // Si el duelo NO estaba abierto ni ya invalidado, significa que ya se había puntuado
            if ($duel->status !== 'OPEN' && $duel->status !== 'INVALID') {
                $winnerTeamId = null;
                if ($duel->result_1 > $duel->result_2) {
                    $winnerTeamId = $duel->team_id_1;
                } elseif ($duel->result_2 > $duel->result_1) {
                    $winnerTeamId = $duel->team_id_2;
                }

                if ($winnerTeamId) {
                    $winnerTeam = Team::lockForUpdate()->find($winnerTeamId);
                    if ($winnerTeam && $winnerTeam->points_x3 > 0) {
                        $winnerTeam->decrement('points_x3');
                    }
                }
            }

            $duel->status = 'INVALID';
            $duel->save();
        });

        return back()->with('success', 'El duelo ha sido invalidado y el punto ha sido retirado del equipo.');
    }

    // Eliminar el duelo por completo y retirar puntos si aplica
    public function destroy($id)
    {
        $this->authorizeStaff();

        DB::transaction(function () use ($id) {
            $duel = TeamsVersus::lockForUpdate()->findOrFail($id);

            // Si se borra un duelo puntuado, quitamos el punto
            if ($duel->status !== 'OPEN' && $duel->status !== 'INVALID') {
                $winnerTeamId = null;
                if ($duel->result_1 > $duel->result_2) {
                    $winnerTeamId = $duel->team_id_1;
                } elseif ($duel->result_2 > $duel->result_1) {
                    $winnerTeamId = $duel->team_id_2;
                }

                if ($winnerTeamId) {
                    $winnerTeam = Team::lockForUpdate()->find($winnerTeamId);
                    if ($winnerTeam && $winnerTeam->points_x3 > 0) {
                        $winnerTeam->decrement('points_x3');
                    }
                }
            }

            $duel->delete();
        });

        return back()->with('success', 'El duelo ha sido eliminado permanentemente y los marcadores han sido ajustados.');
    }
}
