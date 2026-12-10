<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRpgProfilesTable extends Migration
{
    public function up()
    {
        Schema::create('rpg_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->onDelete('cascade');
            $table->string('blader_name', 60);
            $table->json('avatar_config')->nullable();
            $table->unsignedTinyInteger('current_act')->default(1);
            $table->string('map_id', 64)->default('jerez_plaza');
            $table->integer('pos_x')->default(0);
            $table->integer('pos_y')->default(0);
            $table->unsignedInteger('seals')->default(0);
            $table->unsignedInteger('coins')->default(300);
            $table->unsignedInteger('scrap')->default(25);
            $table->unsignedInteger('kits')->default(2);
            $table->json('contracts_json')->nullable();
            $table->unsignedInteger('xp_total')->default(0);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('rpg_profiles');
    }
}
