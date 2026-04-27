<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotion_bindings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_id')
                ->constrained('promotions')
                ->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()
                ->constrained('products')
                ->cascadeOnDelete();
            $table->foreignId('building_id')->nullable()
                ->constrained('buildings')
                ->cascadeOnDelete();
            $table->foreignId('residential_complex_id')->nullable()
                ->constrained('residential_complexes')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->index(['promotion_id', 'product_id']);
            $table->index(['promotion_id', 'building_id']);
            $table->index(['promotion_id', 'residential_complex_id']);
            $table->index('product_id');
            $table->index('building_id');
            $table->index('residential_complex_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_bindings');
    }
};
