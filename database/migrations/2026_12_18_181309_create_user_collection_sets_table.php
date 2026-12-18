<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_collection_sets', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('collection_set_id')
                ->constrained('collection_sets')
                ->restrictOnDelete();

            $table->timestamp('completed_at');

            $table->timestamps();

            $table->unique(
                ['user_id', 'collection_set_id'],
                'user_collection_set_unique'
            );

            $table->index(['user_id', 'completed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_collection_sets');
    }
};
