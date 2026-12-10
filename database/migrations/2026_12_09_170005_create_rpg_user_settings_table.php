<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRpgUserSettingsTable extends Migration
{
    public function up()
    {
        Schema::create('rpg_user_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->onDelete('cascade');
            $table->boolean('sfx_enabled')->default(true);
            $table->boolean('bgm_enabled')->default(true);
            $table->enum('text_speed', ['slow', 'normal', 'fast'])->default('normal');
            $table->boolean('show_dpad')->default(true);
            $table->enum('default_battle_mode', ['tactical', 'auto'])->default('tactical');
            $table->string('battle_cry', 120)->nullable();
            $table->boolean('allow_as_npc')->default(true);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('rpg_user_settings');
    }
}
