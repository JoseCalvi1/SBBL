<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFantasyMissionsAndDuelsTables extends Migration
{
    public function up()
    {
        Schema::table('fantasy_managers', function (Blueprint $table) {
            if (!Schema::hasColumn('fantasy_managers', 'h2h_wins')) {
                $table->unsignedInteger('h2h_wins')->default(0)->after('monthly_titles_count');
            }
            if (!Schema::hasColumn('fantasy_managers', 'h2h_win_streak')) {
                $table->unsignedInteger('h2h_win_streak')->default(0)->after('h2h_wins');
            }
        });

        if (!Schema::hasTable('fantasy_weekly_missions')) {
            Schema::create('fantasy_weekly_missions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('fantasy_manager_id')->constrained('fantasy_managers')->onDelete('cascade');
                $table->string('week_key', 12);
                $table->string('mission_key', 40);
                $table->integer('reward_coins')->default(0);
                $table->integer('reward_gems')->default(0);
                $table->timestamp('claimed_at')->nullable();
                $table->timestamps();

                $table->unique(['fantasy_manager_id', 'week_key', 'mission_key'], 'uq_fwm_manager_week_mission');
            });
        }

        if (!Schema::hasTable('fantasy_weekly_duels')) {
            Schema::create('fantasy_weekly_duels', function (Blueprint $table) {
                $table->id();
                $table->string('week_key', 12)->index();
                $table->foreignId('manager1_id')->constrained('fantasy_managers')->onDelete('cascade');
                $table->foreignId('manager2_id')->constrained('fantasy_managers')->onDelete('cascade');
                $table->integer('manager1_points')->default(0);
                $table->integer('manager2_points')->default(0);
                $table->unsignedBigInteger('winner_manager_id')->nullable();
                $table->enum('status', ['active', 'completed'])->default('active');
                $table->integer('reward_coins')->default(250);
                $table->timestamps();

                $table->index(['week_key', 'manager1_id'], 'idx_fwd_week_m1');
                $table->index(['week_key', 'manager2_id'], 'idx_fwd_week_m2');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('fantasy_weekly_duels');
        Schema::dropIfExists('fantasy_weekly_missions');

        Schema::table('fantasy_managers', function (Blueprint $table) {
            foreach (['h2h_win_streak', 'h2h_wins'] as $col) {
                if (Schema::hasColumn('fantasy_managers', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
}
