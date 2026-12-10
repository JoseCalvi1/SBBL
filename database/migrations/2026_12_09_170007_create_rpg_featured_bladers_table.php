<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRpgFeaturedBladersTable extends Migration
{
    public function up()
    {
        Schema::create('rpg_featured_bladers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('display_name', 80);
            $table->string('title_role', 100);
            $table->unsignedTinyInteger('act_number')->default(1);
            $table->string('map_id', 64)->default('jerez_plaza');
            $table->integer('pos_x')->default(0);
            $table->integer('pos_y')->default(0);
            $table->enum('npc_type', ['park_boss', 'dialogue_npc', 'judge', 'tournament_ace'])->default('dialogue_npc');
            $table->string('avatar_seed', 100)->nullable();
            $table->json('dialogue_intro')->nullable();
            $table->text('dialogue_win')->nullable();
            $table->text('dialogue_lose')->nullable();
            $table->json('custom_deck')->nullable();
            $table->unsignedInteger('reward_coins')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['act_number', 'map_id', 'is_active'], 'rpg_featured_act_map_active_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('rpg_featured_bladers');
    }
}
