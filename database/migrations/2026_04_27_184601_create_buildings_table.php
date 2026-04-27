<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buildings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('residential_complex_id')
                ->constrained('residential_complexes')
                ->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();

            $table->index('residential_complex_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buildings');
    }
};
