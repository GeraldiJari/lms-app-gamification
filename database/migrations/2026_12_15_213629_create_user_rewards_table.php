<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_rewards', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('reward_id')
                ->constrained('rewards')
                ->restrictOnDelete();

            // Sumber perolehan item, misalnya UserAchievement.
            $table->nullableMorphs('source');

            $table->timestamp('acquired_at')->useCurrent();

            $table->timestamps();

            // Satu siswa hanya memiliki satu kepemilikan
            // untuk setiap jenis Reward.
            $table->unique(
                ['user_id', 'reward_id'],
                'user_reward_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_rewards');
    }
};