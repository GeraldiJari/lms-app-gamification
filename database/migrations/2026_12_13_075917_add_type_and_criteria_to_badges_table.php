<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('badges', function (Blueprint $table) {
            $table->string('type', 30)
                ->default('point')
                ->after('description')
                ->index();

            $table->json('criteria')
                ->nullable()
                ->after('type');
        });
    }

    public function down(): void
    {
        Schema::table('badges', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropColumn(['type', 'criteria']);
        });
    }
};