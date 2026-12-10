<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRpgActiveBattlesTable extends Migration
{
    public function up()
    {
        Schema::create('rpg_active_battles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('battle_kind', 24)->default('park'); // park, bounty, tournament, boss, pvp
            $table->string('stadium_type', 24)->default('street'); // street, xtreme, corrupt
            $table->string('modifier_code', 40)->default('none'); // hot_rail, levante_wind, no_repeat_move, corrupt_burst, none
            $table->unsignedTinyInteger('player_score')->default(0);
            $table->unsignedTinyInteger('enemy_score')->default(0);
            $table->unsignedSmallInteger('round_number')->default(1);
            $table->json('player_team_json');
            $table->json('enemy_team_json');
            $table->unsignedTinyInteger('active_player_idx')->default(0);
            $table->unsignedTinyInteger('active_enemy_idx')->default(0);
            $table->string('last_player_move', 32)->nullable();
            $table->json('battle_log_json')->nullable();
            $table->enum('status', ['active', 'won', 'lost'])->default('active');
            $table->timestamps();

            $table->index(['user_id', 'status'], 'rpg_active_battles_user_status_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('rpg_active_battles');
    }
}
