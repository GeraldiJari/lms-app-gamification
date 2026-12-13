<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('point_logs', 'rule_key')) {
    Schema::table('point_logs', function (Blueprint $table) {
        $table->string('rule_key')->nullable()->after('source_id');
    });
}

        $indexes = collect(DB::select("SHOW INDEX FROM point_logs"))
    ->pluck('Key_name')
    ->unique()
    ->all();

if (!in_array('point_logs_user_id_index', $indexes)) {
    Schema::table('point_logs', function (Blueprint $table) {
        $table->index('user_id', 'point_logs_user_id_index');
    });
}

       if (in_array('point_logs_unique_reward', $indexes)) {
    Schema::table('point_logs', function (Blueprint $table) {
        $table->dropUnique('point_logs_unique_reward');
    });
}

        Schema::table('point_logs', function (Blueprint $table) {
            $table->unique(
                ['user_id', 'source_type', 'source_id', 'rule_key'],
                'point_logs_unique_rule_reward'
            );
        });
    }

    public function down(): void
    {
        Schema::table('point_logs', function (Blueprint $table) {
            $table->dropUnique('point_logs_unique_rule_reward');
        });

        Schema::table('point_logs', function (Blueprint $table) {
            $table->dropIndex('point_logs_user_id_index');
        });

        Schema::table('point_logs', function (Blueprint $table) {
            $table->unique(
                ['user_id', 'source_type', 'source_id'],
                'point_logs_unique_reward'
            );
        });

        Schema::table('point_logs', function (Blueprint $table) {
            $table->dropColumn('rule_key');
        });
    }
};
