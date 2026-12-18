<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collection_set_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('collection_set_id')
                ->constrained('collection_sets')
                ->cascadeOnDelete();

            $table->foreignId('reward_id')
                ->constrained('rewards')
                ->restrictOnDelete();

            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->unique(
                ['collection_set_id', 'reward_id'],
                'collection_set_item_unique'
            );

            $table->index(['collection_set_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_set_items');
    }
};
