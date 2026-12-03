<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UpgradeConquestV2Tables extends Migration
{
    public function up()
    {
        // 1. Ampliar tabla zones (región autonómica, capitales x2, racha de control)
        Schema::table('zones', function (Blueprint $table) {
            if (!Schema::hasColumn('zones', 'region')) {
                $table->string('region', 80)->nullable()->after('slug');
            }
            if (!Schema::hasColumn('zones', 'is_capital')) {
                $table->boolean('is_capital')->default(false)->after('region');
            }
            if (!Schema::hasColumn('zones', 'streak')) {
                $table->unsignedInteger('streak')->default(0)->after('defense_bonus');
            }
        });

        // 2. Hucha / Tesorería de equipo en teams
        Schema::table('teams', function (Blueprint $table) {
            if (!Schema::hasColumn('teams', 'conquest_treasury')) {
                $table->unsignedInteger('conquest_treasury')->default(0)->after('pinned_message_updated_at');
            }
        });

        // 3. Ampliar conquest_history para Replay y estadísticas ricas
        Schema::table('conquest_history', function (Blueprint $table) {
            if (!Schema::hasColumn('conquest_history', 'turn_number')) {
                $table->unsignedInteger('turn_number')->nullable()->after('id');
            }
            if (!Schema::hasColumn('conquest_history', 'loser_team_id')) {
                $table->unsignedBigInteger('loser_team_id')->nullable()->after('winner_team_id');
            }
            if (!Schema::hasColumn('conquest_history', 'defense_power')) {
                $table->unsignedInteger('defense_power')->default(0)->after('points_spent');
            }
            if (!Schema::hasColumn('conquest_history', 'was_conquest')) {
                $table->boolean('was_conquest')->default(true)->after('defense_power');
            }
        });

        // 4. Tabla de turnos (Modificador global, MVPs, Batalla del Turno)
        if (!Schema::hasTable('conquest_turns')) {
            Schema::create('conquest_turns', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('turn_number')->unique();
                $table->string('modifier_code', 50);
                $table->string('modifier_name', 100);
                $table->string('modifier_desc', 255);
                $table->unsignedBigInteger('mvp_attack_user_id')->nullable();
                $table->unsignedInteger('mvp_attack_power')->default(0);
                $table->unsignedBigInteger('mvp_defense_user_id')->nullable();
                $table->unsignedInteger('mvp_defense_power')->default(0);
                $table->unsignedBigInteger('battle_of_turn_zone_id')->nullable();
                $table->unsignedInteger('changes_count')->default(0);
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
            });
        }

        // 5. Efectos activos sobre zonas concretas (Fortificación / Jammer)
        if (!Schema::hasTable('conquest_zone_effects')) {
            Schema::create('conquest_zone_effects', function (Blueprint $table) {
                $table->id();
                $table->foreignId('zone_id')->constrained('zones')->onDelete('cascade');
                $table->foreignId('team_id')->constrained('teams')->onDelete('cascade');
                $table->string('effect_type', 32); // 'fortify' | 'jammer'
                $table->timestamp('expires_at');
                $table->timestamps();
            });
        }

        // 6. Reclamación de misiones del ciclo
        if (!Schema::hasTable('conquest_mission_claims')) {
            Schema::create('conquest_mission_claims', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->unsignedInteger('turn_number');
                $table->string('mission_code', 64);
                $table->unsignedInteger('reward_coins')->default(0);
                $table->timestamp('claimed_at');
                $table->timestamps();
                $table->unique(['user_id', 'turn_number', 'mission_code'], 'cq_mission_unique');
            });
        }

        // 7. Logros permanentes de Conquista
        if (!Schema::hasTable('conquest_achievements')) {
            Schema::create('conquest_achievements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->string('achievement_code', 64);
                $table->timestamp('unlocked_at');
                $table->timestamps();
                $table->unique(['user_id', 'achievement_code'], 'cq_achievement_unique');
            });
        }

        // 8. Poblar regiones autonómicas y capitales en zones
        $regionsBySlug = [
            'alava' => 'País Vasco', 'guipuzcoa' => 'País Vasco', 'vizcaya' => 'País Vasco',
            'almeria' => 'Andalucía', 'cadiz' => 'Andalucía', 'cordoba' => 'Andalucía', 'granada' => 'Andalucía',
            'huelva' => 'Andalucía', 'jaen' => 'Andalucía', 'malaga' => 'Andalucía', 'sevilla' => 'Andalucía',
            'huesca' => 'Aragón', 'teruel' => 'Aragón', 'zaragoza' => 'Aragón',
            'asturias' => 'Asturias',
            'baleares' => 'Illes Balears',
            'las-palmas' => 'Canarias', 'tenerife' => 'Canarias',
            'cantabria' => 'Cantabria',
            'albacete' => 'Castilla-La Mancha', 'ciudad-real' => 'Castilla-La Mancha', 'cuenca' => 'Castilla-La Mancha',
            'guadalajara' => 'Castilla-La Mancha', 'toledo' => 'Castilla-La Mancha',
            'avila' => 'Castilla y León', 'burgos' => 'Castilla y León', 'leon' => 'Castilla y León',
            'palencia' => 'Castilla y León', 'salamanca' => 'Castilla y León', 'segovia' => 'Castilla y León',
            'soria' => 'Castilla y León', 'valladolid' => 'Castilla y León', 'zamora' => 'Castilla y León',
            'barcelona' => 'Cataluña', 'girona' => 'Cataluña', 'lleida' => 'Cataluña', 'tarragona' => 'Cataluña',
            'alicante' => 'Comunidad Valenciana', 'castellon' => 'Comunidad Valenciana', 'valencia' => 'Comunidad Valenciana',
            'badajoz' => 'Extremadura', 'caceres' => 'Extremadura',
            'coruna' => 'Galicia', 'lugo' => 'Galicia', 'ourense' => 'Galicia', 'pontevedra' => 'Galicia',
            'madrid' => 'Comunidad de Madrid',
            'murcia' => 'Región de Murcia',
            'navarra' => 'Navarra',
            'rioja' => 'La Rioja',
            'ceuta' => 'Ceuta',
            'melilla' => 'Melilla',
        ];

        foreach ($regionsBySlug as $slug => $region) {
            DB::table('zones')->where('slug', $slug)->update([
                'region' => $region,
                'is_capital' => in_array($slug, ['madrid', 'barcelona', 'valencia', 'sevilla', 'vizcaya'], true),
            ]);
        }

        // 9. Sembrar nuevos ítems tácticos en Mercado Negro
        $newItems = [
            [
                'code' => 'fortify_zone',
                'name' => 'Fortificación de Zona',
                'description' => 'Blinda una provincia aliada durante este ciclo, multiplicando su defensa x1.5.',
                'cost' => 800,
                'is_active' => true,
            ],
            [
                'code' => 'jammer_zone',
                'name' => 'Jammer Contraspionaje',
                'description' => 'Interfiere los satélites enemigos sobre una provincia durante este ciclo.',
                'cost' => 650,
                'is_active' => true,
            ],
            [
                'code' => 'blitz_deploy',
                'name' => 'Despliegue Relámpago',
                'description' => 'Permite cambiar tu objetivo de ataque una vez incluso en fin de semana de resolución.',
                'cost' => 1200,
                'is_active' => true,
            ],
        ];

        foreach ($newItems as $item) {
            DB::table('items')->updateOrInsert(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'cost' => $item['cost'],
                    'is_active' => $item['is_active'],
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }

    public function down()
    {
        Schema::dropIfExists('conquest_achievements');
        Schema::dropIfExists('conquest_mission_claims');
        Schema::dropIfExists('conquest_zone_effects');
        Schema::dropIfExists('conquest_turns');
    }
}
