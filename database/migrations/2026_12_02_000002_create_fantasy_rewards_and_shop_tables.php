<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFantasyRewardsAndShopTables extends Migration
{
    public function up()
    {
        Schema::table('fantasy_managers', function (Blueprint $table) {
            if (!Schema::hasColumn('fantasy_managers', 'active_theme')) {
                $table->string('active_theme', 40)->default('default')->after('total_points');
            }
            if (!Schema::hasColumn('fantasy_managers', 'active_card_frame')) {
                $table->string('active_card_frame', 40)->default('default')->after('active_theme');
            }
            if (!Schema::hasColumn('fantasy_managers', 'sponsor_badge')) {
                $table->string('sponsor_badge', 60)->nullable()->after('active_card_frame');
            }
            if (!Schema::hasColumn('fantasy_managers', 'has_season_pass')) {
                $table->boolean('has_season_pass')->default(false)->after('sponsor_badge');
            }
            if (!Schema::hasColumn('fantasy_managers', 'has_qol_pro')) {
                $table->boolean('has_qol_pro')->default(false)->after('has_season_pass');
            }
            if (!Schema::hasColumn('fantasy_managers', 'monthly_titles_count')) {
                $table->unsignedInteger('monthly_titles_count')->default(0)->after('has_qol_pro');
            }
        });

        if (!Schema::hasTable('fantasy_reward_payouts')) {
            Schema::create('fantasy_reward_payouts', function (Blueprint $table) {
                $table->id();
                $table->enum('period_type', ['weekly', 'monthly']);
                $table->string('period_key', 20);
                $table->unsignedTinyInteger('position');
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->foreignId('fantasy_manager_id')->constrained('fantasy_managers')->onDelete('cascade');
                $table->integer('points')->default(0);
                $table->integer('gems_awarded')->default(0);
                $table->boolean('aura_granted')->default(false);
                $table->timestamps();

                $table->unique(['period_type', 'period_key', 'position'], 'uq_fantasy_payout_period_pos');
            });
        }

        if (!Schema::hasTable('fantasy_achievements')) {
            Schema::create('fantasy_achievements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('fantasy_manager_id')->constrained('fantasy_managers')->onDelete('cascade');
                $table->string('achievement_key', 60);
                $table->integer('reward_coins')->default(0);
                $table->integer('reward_gems')->default(0);
                $table->timestamp('claimed_at')->nullable();
                $table->timestamps();

                $table->unique(['fantasy_manager_id', 'achievement_key'], 'uq_fantasy_manager_achievement');
            });
        }

        if (!Schema::hasTable('fantasy_cosmetics')) {
            Schema::create('fantasy_cosmetics', function (Blueprint $table) {
                $table->id();
                $table->foreignId('fantasy_manager_id')->constrained('fantasy_managers')->onDelete('cascade');
                $table->enum('cosmetic_type', ['theme', 'card_frame', 'badge']);
                $table->string('cosmetic_key', 60);
                $table->string('source', 30)->default('paypal');
                $table->timestamps();

                $table->unique(['fantasy_manager_id', 'cosmetic_type', 'cosmetic_key'], 'uq_fantasy_manager_cosmetic');
            });
        }

        if (!Schema::hasTable('fantasy_lineup_presets')) {
            Schema::create('fantasy_lineup_presets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('fantasy_manager_id')->constrained('fantasy_managers')->onDelete('cascade');
                $table->string('name', 60);
                $table->json('starter_roster_ids');
                $table->unsignedBigInteger('captain_roster_id')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('fantasy_paypal_orders')) {
            Schema::create('fantasy_paypal_orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->foreignId('fantasy_manager_id')->constrained('fantasy_managers')->onDelete('cascade');
                $table->string('product_key', 60);
                $table->string('product_type', 30);
                $table->decimal('gross_amount', 8, 2);
                $table->decimal('fee', 8, 2)->default(0);
                $table->decimal('net_amount', 8, 2)->default(0);
                $table->decimal('pot_contribution', 8, 2)->default(0);
                $table->string('paypal_order_id', 64)->unique();
                $table->string('paypal_capture_id', 64)->nullable()->unique();
                $table->enum('status', ['pending', 'completed', 'failed', 'refunded'])->default('pending');
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('fantasy_paypal_orders');
        Schema::dropIfExists('fantasy_lineup_presets');
        Schema::dropIfExists('fantasy_cosmetics');
        Schema::dropIfExists('fantasy_achievements');
        Schema::dropIfExists('fantasy_reward_payouts');

        Schema::table('fantasy_managers', function (Blueprint $table) {
            foreach (['monthly_titles_count', 'has_qol_pro', 'has_season_pass', 'sponsor_badge', 'active_card_frame', 'active_theme'] as $col) {
                if (Schema::hasColumn('fantasy_managers', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
}
