<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_answers', function (Blueprint $table) {
            $table->integer('essay_score')->nullable()->after('answer_text');
            $table->text('essay_feedback')->nullable()->after('essay_score');
        });
    }

    public function down(): void
    {
        Schema::table('quiz_answers', function (Blueprint $table) {
            $table->dropColumn([
                'essay_score',
                'essay_feedback',
            ]);
        });
    }
};
