<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePushSubscriptionsAndDeckReminders extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('push_subscriptions')) {
            Schema::create('push_subscriptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->text('endpoint');
                $table->string('endpoint_hash', 64)->unique();
                $table->string('public_key', 255)->nullable();
                $table->string('auth_token', 255)->nullable();
                $table->string('content_encoding', 32)->default('aes128gcm');
                $table->timestamps();

                $table->index('user_id');
            });
        }

        if (Schema::hasTable('assist_user_event') && !Schema::hasColumn('assist_user_event', 'deck_reminder_sent_at')) {
            Schema::table('assist_user_event', function (Blueprint $table) {
                $table->timestamp('deck_reminder_sent_at')->nullable();
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('assist_user_event') && Schema::hasColumn('assist_user_event', 'deck_reminder_sent_at')) {
            Schema::table('assist_user_event', function (Blueprint $table) {
                $table->dropColumn('deck_reminder_sent_at');
            });
        }

        Schema::dropIfExists('push_subscriptions');
    }
}
