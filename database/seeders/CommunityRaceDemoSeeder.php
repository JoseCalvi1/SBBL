<?php

namespace Database\Seeders;

use App\Models\CommunityRaceCycle;
use App\Models\CommunityRacePointLog;
use App\Models\CommunityRaceSquad;
use App\Models\CommunityRaceSquadMember;
use App\Models\CommunityRaceSquadMessage;
use App\Models\CommunityRaceStanding;
use App\Models\Event;
use App\Models\Province;
use App\Models\User;
use App\Services\CommunityRace\CommunityRaceService;
use App\Services\CommunityRace\SquadNameGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CommunityRaceDemoSeeder extends Seeder
{
    public function run()
    {
        $users = User::orderBy('id')->get();
        if ($users->isEmpty()) {
            $this->command->warn('No hay usuarios en la BD para generar la demo de Community Race.');
            return;
        }

        $provinces = Province::with('region')->inRandomOrder()->get();
        $events = Event::orderBy('id')->limit(6)->get();
        $generator = new SquadNameGenerator();

        DB::transaction(function () use ($users, $provinces, $events, $generator) {
            // Limpiar datos previos de demo en Community Race
            CommunityRaceSquadMessage::query()->delete();
            CommunityRacePointLog::query()->delete();
            CommunityRaceSquadMember::query()->delete();
            CommunityRaceSquad::query()->delete();
            CommunityRaceCycle::query()->delete();
            CommunityRaceStanding::query()->delete();

            $seasonYear = 2027;

            // =========================================================================
            // 1. CICLO CERRADO DE ENERO (Para poblar Ranking General e Historial)
            // =========================================================================
            $janCycle = CommunityRaceCycle::create([
                'season_year' => $seasonYear,
                'month' => 1,
                'code' => "{$seasonYear}-01",
                'squad_size' => 5,
                'status' => 'closed',
                'starts_at' => "{$seasonYear}-01-01",
                'ends_at' => "{$seasonYear}-01-31",
                'closed_at' => now()->subDays(15),
            ]);

            $janChunks = $users->chunk(5);
            $usedJanNames = [];
            foreach ($janChunks as $idx => $chunk) {
                $meta = $generator->generate($usedJanNames, $idx);
                $usedJanNames[] = $meta['name'];

                $squadPoints = [24, 19, 14][$idx] ?? 12;

                $squad = CommunityRaceSquad::create([
                    'cycle_id' => $janCycle->id,
                    'name' => $meta['name'],
                    'icon' => $meta['icon'],
                    'color_token' => $meta['color_token'],
                    'total_points' => $squadPoints,
                    'effective_points' => $squadPoints,
                    'members_count' => $chunk->count(),
                    'avg_seed_points' => 35 + ($idx * 3),
                ]);

                foreach ($chunk->values() as $mIdx => $user) {
                    $prov = $provinces->isNotEmpty() ? $provinces[($user->id + $mIdx) % $provinces->count()] : null;
                    $contrib = max(1, intdiv($squadPoints, $chunk->count()) + ($mIdx === 0 ? 2 : 0));

                    CommunityRaceSquadMember::create([
                        'cycle_id' => $janCycle->id,
                        'squad_id' => $squad->id,
                        'user_id' => $user->id,
                        'region_id' => $prov ? $prov->region_id : null,
                        'province_id' => $prov ? $prov->id : null,
                        'seed_points' => 20 + ($mIdx * 8),
                        'contributed_points' => $contrib,
                        'tournaments_played' => 1,
                        'is_eligible' => true,
                        'awarded_points' => $squadPoints,
                        'joined_at' => now()->subDays(30),
                    ]);

                    CommunityRaceStanding::create([
                        'season_year' => $seasonYear,
                        'user_id' => $user->id,
                        'total_points' => $squadPoints,
                        'cycles_played' => 1,
                        'best_squad_points' => $squadPoints,
                    ]);
                }
            }

            // =========================================================================
            // 2. CICLO ACTIVO DE FEBRERO (Escuadrones en curso + Logs + Chat privado)
            // =========================================================================
            $febCycle = CommunityRaceCycle::create([
                'season_year' => $seasonYear,
                'month' => 2,
                'code' => "{$seasonYear}-02",
                'squad_size' => 5,
                'status' => 'active',
                'starts_at' => "{$seasonYear}-02-01",
                'ends_at' => "{$seasonYear}-02-28",
            ]);

            // Reordenamos ligeramente para simular cambio de compañeros respecto a enero
            $rotatedUsers = $users->values();
            $userOne = $rotatedUsers->first();
            $others = $rotatedUsers->slice(1)->reverse()->values();
            $febPool = collect([$userOne])->merge($others);

            $febChunks = $febPool->chunk(5);
            $usedFebNames = [];
            $service = app(CommunityRaceService::class);

            foreach ($febChunks as $idx => $chunk) {
                $meta = $generator->generate($usedFebNames, $idx + 3);
                $usedFebNames[] = $meta['name'];

                $squad = CommunityRaceSquad::create([
                    'cycle_id' => $febCycle->id,
                    'name' => $meta['name'],
                    'icon' => $meta['icon'],
                    'color_token' => $meta['color_token'],
                    'total_points' => 0,
                    'effective_points' => 0,
                    'members_count' => $chunk->count(),
                    'avg_seed_points' => 42,
                ]);

                $zones = [];
                foreach ($chunk->values() as $mIdx => $user) {
                    $prov = $provinces->isNotEmpty() ? $provinces[($user->id * 3 + $mIdx) % $provinces->count()] : null;
                    if ($prov) {
                        $zones[] = $prov->name;
                    }

                    CommunityRaceSquadMember::create([
                        'cycle_id' => $febCycle->id,
                        'squad_id' => $squad->id,
                        'user_id' => $user->id,
                        'region_id' => $prov ? $prov->region_id : null,
                        'province_id' => $prov ? $prov->id : null,
                        'seed_points' => 25 + ($mIdx * 7),
                        'contributed_points' => 0,
                        'tournaments_played' => 0,
                        'is_eligible' => false,
                        'awarded_points' => 0,
                        'joined_at' => now()->subDays(5),
                    ]);

                    // Damos puntos a los 3 primeros de cada escuadrón usando eventos reales (si existen)
                    if ($mIdx < 3 && $events->isNotEmpty()) {
                        $ev = $events[($idx + $mIdx) % $events->count()];
                        $pts = [6, 4, 3][$mIdx] ?? 2;

                        // Evitar colisión de unique (event_id, user_id)
                        $alreadyLogged = CommunityRacePointLog::where('event_id', $ev->id)
                            ->where('user_id', $user->id)
                            ->exists();

                        if (!$alreadyLogged) {
                            CommunityRacePointLog::create([
                                'cycle_id' => $febCycle->id,
                                'squad_id' => $squad->id,
                                'user_id' => $user->id,
                                'event_id' => $ev->id,
                                'points' => $pts,
                                'source' => 'hub_close',
                            ]);
                        }
                    }
                }

                $service->recalculateSquadTotals($squad->id);

                $zonesText = !empty($zones) ? implode(', ', array_unique($zones)) : 'toda España';
                CommunityRaceSquadMessage::create([
                    'squad_id' => $squad->id,
                    'user_id' => null,
                    'is_system' => true,
                    'message' => "⚡ ¡Nace {$squad->name}! Alianza formada con bladers de {$zonesText}. ¡Presentaos y seguid los torneos de vuestros compañeros!",
                ]);

                // Mensajes de ejemplo en el escuadrón 1 (el del usuario ID 1)
                if ($idx === 0 && $chunk->count() >= 2) {
                    $firstMate = $chunk->values()->get(0);
                    $secondMate = $chunk->values()->get(1);

                    CommunityRaceSquadMessage::create([
                        'squad_id' => $squad->id,
                        'user_id' => null,
                        'is_system' => true,
                        'message' => "🔥 {$firstMate->name} ha sumado +6 pts para la alianza tras cerrar el torneo en el Hub.",
                    ]);

                    CommunityRaceSquadMessage::create([
                        'squad_id' => $squad->id,
                        'user_id' => $secondMate->id,
                        'is_system' => false,
                        'message' => '¡Buenas! Qué buena mezcla de provincias nos ha tocado este mes, yo juego torneo este sábado 💪',
                    ]);
                }
            }
        });

        $this->command->info('✅ CommunityRaceDemoSeeder ejecutado correctamente (ciclos 2027-01 cerrado y 2027-02 activo).');
    }
}
