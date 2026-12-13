<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('join_code', 12)
                ->nullable()
                ->unique();
        });

        // Buat kode untuk kursus yang sudah ada.
        DB::table('courses')
            ->whereNull('join_code')
            ->orderBy('id')
            ->each(function ($course) {
                do {
                    $code = Str::upper(Str::random(8));
                } while (
                    DB::table('courses')
                        ->where('join_code', $code)
                        ->exists()
                );

                DB::table('courses')
                    ->where('id', $course->id)
                    ->update(['join_code' => $code]);
            });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropUnique(['join_code']);
            $table->dropColumn('join_code');
        });
    }
};