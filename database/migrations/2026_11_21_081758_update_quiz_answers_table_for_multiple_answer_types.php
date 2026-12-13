<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_answers', function (Blueprint $table) {
            $table->foreignId('selected_option_id')
                ->nullable()
                ->change();

            $table->text('answer_text')->nullable();
        });

        Schema::create('quiz_answer_options', function (Blueprint $table) {
            $table->id();

            $table->foreignId('quiz_answer_id')
                ->constrained('quiz_answers')
                ->cascadeOnDelete();

            $table->foreignId('question_option_id')
                ->constrained('question_options')
                ->cascadeOnDelete();

            $table->timestamps();

            $table->unique(
                ['quiz_answer_id', 'question_option_id'],
                'quiz_answer_options_unique'
            );
        });
    }
    
    public function down(): void
    {
        Schema::dropIfExists('quiz_answer_options');

        Schema::table('quiz_answers', function (Blueprint $table) {
            $table->dropColumn('answer_text');
        });

        // selected_option_id tetap nullable untuk menghindari
        // kegagalan rollback jika sudah ada jawaban esai.
    }

};
