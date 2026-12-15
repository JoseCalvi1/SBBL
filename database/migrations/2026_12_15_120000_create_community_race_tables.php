<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCommunityRaceTables extends Migration
{
    public function up()
    {
        Schema::create('community_race_cycles', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('season_year');
            $table->unsignedTinyInteger('month'); // 1..5
            $table->string('code', 16)->unique(); // Ej: 2027-01
            $table->unsignedTinyInteger('squad_size')->default(5);
            $table->enum('status', ['active', 'closed'])->default('active');
            $table->date('starts_at');
            $table->date('ends_at');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->unique(['season_year', 'month']);
            $table->index(['status', 'season_year']);
        });

        Schema::create('community_race_squads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cycle_id')->constrained('community_race_cycles')->onDelete('cascade');
            $table->string('name', 80);
            $table->string('icon', 60)->default('fas fa-shield-alt');
            $table->string('color_token', 24)->default('cyan');
            $table->unsignedInteger('total_points')->default(0);
            $table->unsignedInteger('effective_points')->default(0); // Con normalización si aplica al cierre
            $table->unsignedTinyInteger('members_count')->default(0);
            $table->decimal('avg_seed_points', 8, 2)->default(0);
            $table->timestamps();

            $table->unique(['cycle_id', 'name']);
            $table->index(['cycle_id', 'total_points']);
        });

        Schema::create('community_race_squad_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cycle_id')->constrained('community_race_cycles')->onDelete('cascade');
            $table->foreignId('squad_id')->constrained('community_race_squads')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('region_id')->nullable()->constrained('regions')->onDelete('set null');
            $table->foreignId('province_id')->nullable()->constrained('provinces')->onDelete('set null');
            $table->unsignedInteger('seed_points')->default(0);
            $table->unsignedInteger('contributed_points')->default(0);
            $table->unsignedTinyInteger('tournaments_played')->default(0);
            $table->boolean('is_eligible')->default(false);
            $table->unsignedInteger('awarded_points')->default(0);
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();

            $table->unique(['cycle_id', 'user_id']);
            $table->index(['squad_id', 'contributed_points']);
            $table->index(['user_id', 'cycle_id']);
        });

        Schema::create('community_race_point_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cycle_id')->constrained('community_race_cycles')->onDelete('cascade');
            $table->foreignId('squad_id')->constrained('community_race_squads')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('event_id')->constrained('events')->onDelete('cascade');
            $table->unsignedInteger('points')->default(0);
            $table->string('source', 24)->default('hub_close'); // hub_close | validated
            $table->timestamps();

            $table->unique(['event_id', 'user_id']);
            $table->index(['cycle_id', 'squad_id']);
        });

        Schema::create('community_race_standings', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('season_year');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->unsignedInteger('total_points')->default(0);
            $table->unsignedTinyInteger('cycles_played')->default(0);
            $table->unsignedInteger('best_squad_points')->default(0);
            $table->timestamps();

            $table->unique(['season_year', 'user_id']);
            $table->index(['season_year', 'total_points']);
        });

        Schema::create('community_race_squad_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('squad_id')->constrained('community_race_squads')->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->boolean('is_system')->default(false);
            $table->text('message');
            $table->timestamps();

            $table->index(['squad_id', 'id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('community_race_squad_messages');
        Schema::dropIfExists('community_race_standings');
        Schema::dropIfExists('community_race_point_logs');
        Schema::dropIfExists('community_race_squad_members');
        Schema::dropIfExists('community_race_squads');
        Schema::dropIfExists('community_race_cycles');
    }
}
