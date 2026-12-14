<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('achievement_rewards', function (Blueprint $table) {
            $table->id();

            $table->foreignId('achievement_id')
                ->constrained()
                ->cascadeOnDelete();

            // points, badge, title, frame, avatar, decoration.
            $table->string('type', 30);

            // Detail reward dalam format JSON.
            $table->json('reward_data');

            $table->timestamps();

            $table->index(['achievement_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('achievement_rewards');
    }
};