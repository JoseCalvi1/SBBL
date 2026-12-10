<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPointCostToRpgPartsConfigTable extends Migration
{
    public function up()
    {
        Schema::table('rpg_parts_config', function (Blueprint $table) {
            $table->unsignedSmallInteger('point_cost')->default(10)->after('shop_price');
        });
    }

    public function down()
    {
        Schema::table('rpg_parts_config', function (Blueprint $table) {
            $table->dropColumn('point_cost');
        });
    }
}
