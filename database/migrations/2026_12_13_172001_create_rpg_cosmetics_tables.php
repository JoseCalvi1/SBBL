<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRpgCosmeticsTables extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('rpg_cosmetics')) {
            Schema::create('rpg_cosmetics', function (Blueprint $table) {
                $table->id();
                $table->string('code', 80)->unique();
                $table->string('name', 120);
                $table->enum('category', ['outfit', 'hat', 'launcher', 'trail', 'portrait_frame'])->default('outfit');
                $table->enum('rarity', ['Gratis', 'Raro', 'Épico', 'Legendario'])->default('Gratis');
                $table->unsignedInteger('price_coins')->nullable();
                $table->decimal('price_eur', 6, 2)->nullable();
                $table->boolean('is_purchasable')->default(false);
                $table->json('preview_data')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['category', 'is_active']);
            });
        }

        if (!Schema::hasTable('rpg_user_cosmetics')) {
            Schema::create('rpg_user_cosmetics', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('rpg_cosmetic_id');
                $table->enum('acquired_via', ['starter', 'event', 'shop_coins', 'shop_eur'])->default('starter');
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['user_id', 'rpg_cosmetic_id'], 'rpg_user_cosmetics_unique');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('rpg_cosmetic_id')->references('id')->on('rpg_cosmetics')->onDelete('cascade');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('rpg_user_cosmetics');
        Schema::dropIfExists('rpg_cosmetics');
    }
}
