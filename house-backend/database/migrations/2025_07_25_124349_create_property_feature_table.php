<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('property_feature', function (Blueprint $table) {
            $table->comment('房產與特色關聯表');
            $table->foreignId('property_id')->constrained()->onDelete('cascade')->comment('房產 ID');
            $table->foreignId('feature_id')->constrained()->onDelete('cascade')->comment('特色 ID');
            $table->primary(['property_id', 'feature_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('property_feature');
    }
};
