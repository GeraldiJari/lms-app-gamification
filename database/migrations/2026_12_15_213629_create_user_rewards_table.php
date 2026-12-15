<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_profile_settings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->unique()
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('equipped_avatar_id')
                ->nullable()
                ->constrained('rewards')
                ->nullOnDelete();

            $table->foreignId('equipped_frame_id')
                ->nullable()
                ->constrained('rewards')
                ->nullOnDelete();

            $table->foreignId('equipped_title_id')
                ->nullable()
                ->constrained('rewards')
                ->nullOnDelete();

            $table->foreignId('equipped_decoration_id')
                ->nullable()
                ->constrained('rewards')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_profile_settings');
    }
};