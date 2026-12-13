<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('points', function (Blueprint $table) {
            $table->unique('user_id', 'points_user_id_unique');
        });

        Schema::table('point_logs', function (Blueprint $table) {
            $table->unique(
                ['user_id', 'source_type', 'source_id'],
                'point_logs_unique_reward'
            );
        });

        Schema::table('user_badges', function (Blueprint $table) {
            $table->unique(
                ['user_id', 'badge_id'],
                'user_badges_user_badge_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('user_badges', function (Blueprint $table) {
            $table->dropUnique('user_badges_user_badge_unique');
        });

        Schema::table('point_logs', function (Blueprint $table) {
            $table->dropUnique('point_logs_unique_reward');
        });

        Schema::table('points', function (Blueprint $table) {
            $table->dropUnique('points_user_id_unique');
        });
    }
};
