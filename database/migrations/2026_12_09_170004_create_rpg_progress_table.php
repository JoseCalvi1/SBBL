<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRpgProgressTable extends Migration
{
    public function up()
    {
        Schema::create('rpg_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rpg_profile_id')->constrained('rpg_profiles')->onDelete('cascade');
            $table->string('flag_key', 120);
            $table->text('flag_value')->nullable();
            $table->timestamps();

            $table->unique(['rpg_profile_id', 'flag_key'], 'rpg_progress_profile_flag_uq');
        });
    }

    public function down()
    {
        Schema::dropIfExists('rpg_progress');
    }
}
