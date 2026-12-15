<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\MatchBattle;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\Province;
use App\Models\Region;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\TournamentMatch;
use App\Models\TournamentResult;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoLeagueSeeder extends Seeder
{
    /**
     * Genera datos realistas e idempotentes para rankings, equipos, torneos y BeyLab.
     */
    public function run(): void
    {
        Model::unguard();
        try {
            $this->seedLeague();
        } finally {
            Model::reguard();
        }
    }

    private function seedLeague(): void
    {
        if (Region::count() === 0) {
            $this->call(RegionSeed::class);
        }
        if (Province::count() === 0) {
            $this->call(ProvinceSeeder::class);
        }

        $regions = Region::with('provinces')->get();
        if ($regions->isEmpty()) {
            $this->command?->warn('No hay regiones disponibles; abortando DemoLeagueSeeder.');
            return;
        }

        $bladersSpec = [
            ['name' => 'KuroDran',      'email' => 'kurodran@sbbl.test',      'x1' => 145, 'x2' => 180, 'x3' => 210, 's1' => 95,  's2' => 110, 's3' => 130, 'sub' => 'Rey del Xtreme Dash',       'fa' => false],
            ['name' => 'ValkyrieX',     'email' => 'valkyriex@sbbl.test',     'x1' => 132, 'x2' => 165, 'x3' => 195, 's1' => 88,  's2' => 102, 's3' => 120, 'sub' => 'Velocidad Supersónica',     'fa' => false],
            ['name' => 'CobaltAce',     'email' => 'cobaltace@sbbl.test',     'x1' => 120, 'x2' => 150, 'x3' => 178, 's1' => 80,  's2' => 96,  's3' => 115, 'sub' => 'Estratega de Stamina',      'fa' => false],
            ['name' => 'ShadowPhoenix', 'email' => 'shadowphoenix@sbbl.test', 'x1' => 110, 'x2' => 138, 'x3' => 162, 's1' => 75,  's2' => 88,  's3' => 104, 'sub' => 'Renacido en el Estadio',    'fa' => false],
            ['name' => 'AeroBlitz',     'email' => 'aeroblitz@sbbl.test',     'x1' => 98,  'x2' => 124, 'x3' => 149, 's1' => 68,  's2' => 82,  's3' => 95,  'sub' => 'Impacto Aéreo',             'fa' => false],
            ['name' => 'IgnisBlade',    'email' => 'ignisblade@sbbl.test',    'x1' => 90,  'x2' => 112, 'x3' => 135, 's1' => 60,  's2' => 74,  's3' => 88,  'sub' => 'Furia Carmesí',             'fa' => false],
            ['name' => 'NovaSpin',      'email' => 'novaspin@sbbl.test',      'x1' => 84,  'x2' => 105, 'x3' => 122, 's1' => 55,  's2' => 66,  's3' => 79,  'sub' => 'Maestro del Spin Finish',   'fa' => false],
            ['name' => 'TitanBurst',    'email' => 'titanburst@sbbl.test',    'x1' => 76,  'x2' => 95,  'x3' => 114, 's1' => 50,  's2' => 60,  's3' => 72,  'sub' => 'Rompe-Ratchets',            'fa' => false],
            ['name' => 'ZeroXtreme',    'email' => 'zeroxtreme@sbbl.test',    'x1' => 68,  'x2' => 84,  'x3' => 98,  's1' => 42,  's2' => 52,  's3' => 65,  'sub' => 'Todo o Nada',               'fa' => true],
            ['name' => 'VortexKing',    'email' => 'vortexking@sbbl.test',    'x1' => 58,  'x2' => 72,  'x3' => 86,  's1' => 36,  's2' => 45,  's3' => 58,  'sub' => 'Agente Libre Competitivo',  'fa' => true],
            ['name' => 'CrimsonFang',   'email' => 'crimsonfang@sbbl.test',   'x1' => 46,  'x2' => 60,  'x3' => 74,  's1' => 28,  's2' => 38,  's3' => 48,  'sub' => null,                        'fa' => true],
            ['name' => 'SilverGuard',   'email' => 'silverguard@sbbl.test',   'x1' => 35,  'x2' => 48,  'x3' => 60,  's1' => 20,  's2' => 30,  's3' => 40,  'sub' => null,                        'fa' => true],
        ];

        $users = [];
        foreach ($bladersSpec as $idx => $spec) {
            $region = $regions[$idx % $regions->count()];
            $province = $region->provinces->first();

            $user = User::firstOrCreate(
                ['email' => $spec['email']],
                [
                    'name'     => $spec['name'],
                    'is_admin' => false,
                    'password' => Hash::make('password123'),
                ]
            );

            Profile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'region_id'   => $region->id,
                    'province_id' => $province?->id,
                    'subtitulo'   => $spec['sub'],
                    'free_agent'  => $spec['fa'],
                    'marco'       => 'Marcos/BaseBlue.png',
                    'fondo'       => 'SBBLFondo.png',
                    'points'      => $spec['s1'],
                    'points_s2'   => $spec['s2'],
                    'points_s3'   => $spec['s3'],
                    'points_g1'   => (int) round($spec['x3'] * 0.5),
                    'points_x1'   => $spec['x1'],
                    'points_x2'   => $spec['x2'],
                    'points_x3'   => $spec['x3'],
                ]
            );

            $users[] = $user;
        }

        // Suscripciones de prueba si existen planes
        $plans = Plan::all()->keyBy('slug');
        if ($plans->isNotEmpty()) {
            $tierAssignments = [
                0 => 'oro',
                1 => 'oro',
                2 => 'plata',
                3 => 'bronce',
            ];
            foreach ($tierAssignments as $uIdx => $slug) {
                if (isset($users[$uIdx], $plans[$slug])) {
                    Subscription::updateOrCreate(
                        ['user_id' => $users[$uIdx]->id, 'status' => 'active'],
                        [
                            'plan_id'    => $plans[$slug]->id,
                            'period'     => 'monthly',
                            'started_at' => now()->subDays(15),
                            'ended_at'   => now()->addDays(15),
                        ]
                    );
                }
            }
        }

        // Equipos competitivos (4 equipos con 2 miembros cada uno; los últimos 4 bladers quedan como agentes libres)
        $teamsSpec = [
            [
                'name'        => 'Crimson Apex',
                'description' => 'Escuadra ofensiva especializada en Xtreme Dash y presión temprana en el estadio.',
                'color'       => '#dc2626',
                'captain_idx' => 0,
                'member_idxs' => [0, 4],
                'x1' => 240, 'x2' => 300, 'x3' => 360,
            ],
            [
                'name'        => 'Cobalt Vanguard',
                'description' => 'Equipo táctico enfocado en control de centro y consistencia en formatos 3on3.',
                'color'       => '#2563eb',
                'captain_idx' => 1,
                'member_idxs' => [1, 5],
                'x1' => 220, 'x2' => 275, 'x3' => 330,
            ],
            [
                'name'        => 'Shadow Syndicate',
                'description' => 'Especialistas en contraataque y combos híbridos de equilibrio.',
                'color'       => '#7c3aed',
                'captain_idx' => 2,
                'member_idxs' => [2, 6],
                'x1' => 198, 'x2' => 250, 'x3' => 295,
            ],
            [
                'name'        => 'Solaris Knights',
                'description' => 'Cantera competitiva de alto rendimiento en torneos regionales.',
                'color'       => '#d97706',
                'captain_idx' => 3,
                'member_idxs' => [3, 7],
                'x1' => 175, 'x2' => 220, 'x3' => 265,
            ],
        ];

        foreach ($teamsSpec as $tSpec) {
            $captain = $users[$tSpec['captain_idx']];
            $team = Team::firstOrCreate(
                ['name' => $tSpec['name']],
                [
                    'description' => $tSpec['description'],
                    'captain_id'  => $captain->id,
                    'status'      => 'accepted',
                ]
            );

            DB::table('teams')->where('id', $team->id)->update([
                'color'     => $tSpec['color'],
                'points_x1' => $tSpec['x1'],
                'points_x2' => $tSpec['x2'],
                'points_x3' => $tSpec['x3'],
                'status'    => 'accepted',
            ]);

            foreach ($tSpec['member_idxs'] as $mIdx) {
                $member = $users[$mIdx];
                DB::table('team_user')->updateOrInsert(
                    ['team_id' => $team->id, 'user_id' => $member->id],
                    [
                        'is_captain' => $mIdx === $tSpec['captain_idx'],
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        }

        // Eventos / Torneos de la temporada activa (>= 2026-09-01)
        $baseRegion = $regions->first();
        $baseProvince = $baseRegion->provinces->first();
        $seasonStart = config('sbbl.season_start', '2026-09-01');

        $eventsSpec = [
            [
                'name'   => 'SBBL Regional Open Madrid (Demo)',
                'date'   => date('Y-m-d', strtotime($seasonStart . ' +25 days')),
                'status' => 'finalizado',
                'city'   => 'Madrid',
            ],
            [
                'name'   => 'Copa Xtreme Otoño SBBL (Demo)',
                'date'   => date('Y-m-d', strtotime($seasonStart . ' +60 days')),
                'status' => 'finalizado',
                'city'   => 'Barcelona',
            ],
            [
                'name'   => 'Torneo Clasificatorio Invierno (Demo)',
                'date'   => now()->addDays(14)->format('Y-m-d'),
                'status' => 'abierto',
                'city'   => 'Valencia',
            ],
        ];

        $sampleCombos = [
            ['blade' => 'Dran Buster',    'ratchet' => '1-60', 'bit' => 'Flat'],
            ['blade' => 'Wizard Rod',     'ratchet' => '9-60', 'bit' => 'Ball'],
            ['blade' => 'Phoenix Wing',   'ratchet' => '3-60', 'bit' => 'Rush'],
            ['blade' => 'Cobalt Dragoon', 'ratchet' => '5-60', 'bit' => 'Elevate'],
            ['blade' => 'Aero Pegasus',   'ratchet' => '3-70', 'bit' => 'Low Rush'],
            ['blade' => 'Silver Wolf',    'ratchet' => '9-70', 'bit' => 'Hexa'],
            ['blade' => 'Hells Scythe',   'ratchet' => '4-60', 'bit' => 'Orb'],
            ['blade' => 'Tyranno Beat',   'ratchet' => '7-60', 'bit' => 'Point'],
        ];

        $finishTypes = [
            ['type' => 'spin',   'pts' => 1],
            ['type' => 'over',   'pts' => 2],
            ['type' => 'burst',  'pts' => 2],
            ['type' => 'xtreme', 'pts' => 3],
        ];

        foreach ($eventsSpec as $eIdx => $eSpec) {
            $event = Event::firstOrCreate(
                ['name' => $eSpec['name']],
                [
                    'mode'        => 'ranking',
                    'beys'        => '3on3',
                    'city'        => $eSpec['city'],
                    'location'    => 'Pabellón Central ' . $eSpec['city'],
                    'region_id'   => $baseRegion->id,
                    'province_id' => $baseProvince?->id,
                    'date'        => $eSpec['date'],
                    'time'        => '10:30:00',
                    'status'      => $eSpec['status'],
                    'stadiums'    => 4,
                    'max_players' => 32,
                    'created_by'  => $users[0]->name,
                ]
            );

            // Inscripciones / asistencias para los 8 primeros bladers
            $participants = array_slice($users, 0, 8);
            foreach ($participants as $pIdx => $participant) {
                DB::table('assist_user_event')->updateOrInsert(
                    ['user_id' => $participant->id, 'event_id' => $event->id],
                    [
                        'puesto'     => $eSpec['status'] === 'finalizado' ? (string) ($pIdx + 1) : null,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }

            if ($eSpec['status'] !== 'finalizado') {
                continue;
            }

            // Si ya tiene resultados sembrados, no duplicar
            if (TournamentResult::where('event_id', $event->id)->exists()) {
                continue;
            }

            $combosByUser = [];
            foreach ($participants as $pIdx => $participant) {
                $combo = $sampleCombos[($pIdx + $eIdx) % count($sampleCombos)];
                $wins = max(1, 6 - intdiv($pIdx, 2));
                $losses = 6 - $wins;
                $combosByUser[$participant->id] = TournamentResult::create([
                    'user_id'         => $participant->id,
                    'event_id'        => $event->id,
                    'blade'           => $combo['blade'],
                    'ratchet'         => $combo['ratchet'],
                    'bit'             => $combo['bit'],
                    'victorias'       => $wins,
                    'derrotas'        => $losses,
                    'puntos_ganados'  => $wins * 4,
                    'puntos_perdidos' => $losses * 2,
                ]);
            }

            // 4 enfrentamientos suizos de ejemplo con batallas individuales
            for ($m = 0; $m < 4; $m++) {
                $p1 = $participants[$m * 2];
                $p2 = $participants[$m * 2 + 1];

                $match = TournamentMatch::create([
                    'event_id'      => $event->id,
                    'round_number'  => 1,
                    'bracket_type'  => 'swiss',
                    'player1_id'    => $p1->id,
                    'player2_id'    => $p2->id,
                    'winner_id'     => $p1->id,
                    'player1_score' => 4,
                    'player2_score' => 2,
                    'status'        => 'completed',
                ]);

                $f1 = $finishTypes[($m + $eIdx) % count($finishTypes)];
                $f2 = $finishTypes[($m + $eIdx + 1) % count($finishTypes)];

                MatchBattle::create([
                    'tournament_match_id' => $match->id,
                    'player1_combo_id'    => $combosByUser[$p1->id]->id,
                    'player2_combo_id'    => $combosByUser[$p2->id]->id,
                    'winner_id'           => $p1->id,
                    'finish_type'         => $f1['type'],
                    'points_awarded'      => $f1['pts'],
                ]);

                MatchBattle::create([
                    'tournament_match_id' => $match->id,
                    'player1_combo_id'    => $combosByUser[$p1->id]->id,
                    'player2_combo_id'    => $combosByUser[$p2->id]->id,
                    'winner_id'           => $p2->id,
                    'finish_type'         => $f2['type'],
                    'points_awarded'      => $f2['pts'],
                ]);
            }
        }
    }
}
