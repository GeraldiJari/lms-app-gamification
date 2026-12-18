<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collection_set_rewards', function (Blueprint $table) {
            $table->id();

            $table->foreignId('collection_set_id')
                ->constrained('collection_sets')
                ->cascadeOnDelete();

            $table->foreignId('reward_id')
                ->nullable()
                ->constrained('rewards')
                ->restrictOnDelete();

            $table->string('type', 30);

            $table->json('reward_data')->nullable();

            $table->timestamps();

            $table->index(['collection_set_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_set_rewards');
    }
};
