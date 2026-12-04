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
        Schema::create('property_transportation', function (Blueprint $table) {
            $table->comment('房產與交通關聯表');
            $table->foreignId('property_id')->constrained()->onDelete('cascade')->comment('房產 ID');
            $table->foreignId('transportation_option_id')->constrained('transportation_options')->onDelete('cascade')->comment('交通選項 ID');
            $table->primary(['property_id', 'transportation_option_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('property_transportation');
    }
};
