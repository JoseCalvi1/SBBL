<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRpgSettingsTable extends Migration
{
    public function up()
    {
        Schema::create('rpg_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->enum('group', ['acts', 'combat', 'economy', 'community'])->default('acts');
            $table->string('label', 120);
            $table->string('description', 255)->nullable();
            $table->timestamps();

            $table->index('group', 'rpg_settings_group_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('rpg_settings');
    }
}
