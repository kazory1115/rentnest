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
        Schema::create('property_living_convenience', function (Blueprint $table) {
            $table->comment('房產與生活機能關聯表');
            $table->foreignId('property_id')->constrained()->onDelete('cascade')->comment('房產 ID');
            $table->foreignId('living_convenience_id')->constrained('living_conveniences')->onDelete('cascade')->comment('生活機能 ID');
            $table->primary(['property_id', 'living_convenience_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('property_living_convenience');
    }
};
