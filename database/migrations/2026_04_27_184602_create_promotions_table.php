<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('type', ['info', 'price']);
            $table->enum('adjustment_type', ['absolute', 'percent'])->nullable();
            $table->decimal('adjustment_value', 12, 2)->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'starts_at', 'ends_at'], 'promotions_active_range_idx');
            $table->index('deleted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotions');
    }
};
