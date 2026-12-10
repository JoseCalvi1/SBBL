<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRpgInventoriesTable extends Migration
{
    public function up()
    {
        Schema::create('rpg_inventories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rpg_profile_id')->constrained('rpg_profiles')->onDelete('cascade');
            $table->enum('part_category', ['blade', 'ratchet', 'bit']);
            $table->string('part_code', 100);
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedTinyInteger('upgrade_level')->default(0);
            $table->timestamps();

            $table->unique(['rpg_profile_id', 'part_category', 'part_code', 'upgrade_level'], 'rpg_inv_profile_part_lvl_uq');
            $table->index(['rpg_profile_id', 'part_category'], 'rpg_inv_profile_cat_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('rpg_inventories');
    }
}
