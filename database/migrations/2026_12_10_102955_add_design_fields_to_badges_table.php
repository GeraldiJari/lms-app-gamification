<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('badges', function (Blueprint $table) {
            $table->string('icon', 30)->nullable()->after('description');
            $table->string('image_path')->nullable()->after('icon');
            $table->string('rarity', 30)->default('common')->after('image_path');
            $table->boolean('is_active')->default(true)->after('required_points');
        });
    }

    public function down(): void
    {
        Schema::table('badges', function (Blueprint $table) {
            $table->dropColumn([
                'icon',
                'image_path',
                'rarity',
                'is_active',
            ]);
        });
    }
};
