<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            // Default false agar kuis lama yang memiliki essay
            // tidak tanpa sengaja menggunakan penilaian otomatis.
            $table->boolean('auto_scoring')->default(false);

            $table->unsignedInteger('max_attempts')->default(1);
        });
    }

    public function down(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropColumn([
                'auto_scoring',
                'max_attempts',
            ]);
        });
    }
};
