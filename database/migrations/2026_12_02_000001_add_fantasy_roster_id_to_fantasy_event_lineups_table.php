<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFantasyRosterIdToFantasyEventLineupsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('fantasy_event_lineups', 'fantasy_roster_id')) {
            Schema::table('fantasy_event_lineups', function (Blueprint $table) {
                $table->unsignedBigInteger('fantasy_roster_id')->nullable()->after('fantasy_manager_id');
                $table->index('fantasy_roster_id', 'idx_fel_roster_id');
            });
        }

        if (!Schema::hasColumn('fantasy_managers', 'total_points')) {
            Schema::table('fantasy_managers', function (Blueprint $table) {
                $table->integer('total_points')->default(0)->after('gems_balance');
            });
        }
    }

    public function down()
    {
        Schema::table('fantasy_event_lineups', function (Blueprint $table) {
            $table->dropIndex('idx_fel_roster_id');
            $table->dropColumn('fantasy_roster_id');
        });
    }
}
