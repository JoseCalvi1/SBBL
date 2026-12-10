<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddStoryFieldsToRpgFeaturedBladersTable extends Migration
{
    public function up()
    {
        Schema::table('rpg_featured_bladers', function (Blueprint $table) {
            $table->string('story_role_key', 40)->nullable()->after('npc_type')->index();
            $table->json('avatar_config')->nullable()->after('avatar_seed');
        });
    }

    public function down()
    {
        Schema::table('rpg_featured_bladers', function (Blueprint $table) {
            $table->dropIndex(['story_role_key']);
            $table->dropColumn(['story_role_key', 'avatar_config']);
        });
    }
}
