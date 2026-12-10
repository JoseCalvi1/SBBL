<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRpgRecruitsTable extends Migration
{
    public function up()
    {
        Schema::create('rpg_recruits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rpg_profile_id')->constrained('rpg_profiles')->onDelete('cascade');
            $table->foreignId('real_user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('custom_name', 80);
            $table->string('rarity', 24)->default('common');
            $table->string('seed', 64)->nullable();
            $table->string('passive_code', 64)->nullable();
            $table->json('base_stats')->nullable();
            $table->unsignedSmallInteger('level')->default(1);
            $table->unsignedInteger('xp')->default(0);
            $table->unsignedSmallInteger('affinity')->default(0);
            $table->unsignedTinyInteger('integrity')->default(100);
            $table->string('blade_id', 100)->nullable();
            $table->string('ratchet_id', 100)->nullable();
            $table->string('bit_id', 100)->nullable();
            $table->boolean('is_active')->default(false);
            $table->unsignedTinyInteger('slot_order')->nullable();
            $table->timestamps();

            $table->index(['rpg_profile_id', 'is_active', 'slot_order'], 'rpg_recruits_profile_active_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('rpg_recruits');
    }
}
