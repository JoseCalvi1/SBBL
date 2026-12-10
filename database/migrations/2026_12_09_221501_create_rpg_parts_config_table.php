<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRpgPartsConfigTable extends Migration
{
    public function up()
    {
        Schema::create('rpg_parts_config', function (Blueprint $table) {
            $table->id();
            $table->enum('part_category', ['blade', 'ratchet', 'bit']);
            $table->string('part_code', 120);
            $table->boolean('is_enabled')->default(true);
            $table->enum('part_type', ['attack', 'defense', 'stamina', 'balance'])->default('balance');
            $table->unsignedSmallInteger('atk')->default(10);
            $table->unsignedSmallInteger('def')->default(10);
            $table->unsignedSmallInteger('sta')->default(10);
            $table->unsignedSmallInteger('spd')->default(10);
            $table->enum('rarity', ['silver', 'gold', 'epic', 'legendary', 'xtreme'])->default('silver');
            $table->unsignedInteger('shop_price')->nullable();
            $table->timestamps();

            $table->unique(['part_category', 'part_code'], 'rpg_parts_cat_code_uq');
            $table->index(['part_category', 'is_enabled'], 'rpg_parts_cat_enabled_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('rpg_parts_config');
    }
}
