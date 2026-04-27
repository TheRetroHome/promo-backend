<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Совместимость симметрична. Чтобы не дублировать запись (A,B) и (B,A),
        // храним всегда упорядоченную пару — promotion_a_id < promotion_b_id.
        Schema::create('promotion_compatibilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_a_id')
                ->constrained('promotions')
                ->cascadeOnDelete();
            $table->foreignId('promotion_b_id')
                ->constrained('promotions')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['promotion_a_id', 'promotion_b_id'], 'promo_compat_pair_uq');
            $table->index('promotion_b_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_compatibilities');
    }
};
