<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTitleBadgeToRpgProfilesTable extends Migration
{
    public function up()
    {
        Schema::table('rpg_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('rpg_profiles', 'title_badge')) {
                $table->string('title_badge', 80)->nullable()->after('blader_name');
            }
        });
    }

    public function down()
    {
        Schema::table('rpg_profiles', function (Blueprint $table) {
            if (Schema::hasColumn('rpg_profiles', 'title_badge')) {
                $table->dropColumn('title_badge');
            }
        });
    }
}
