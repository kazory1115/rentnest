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
        Schema::create('property_images', function (Blueprint $table) {
            $table->comment('房產圖片資料表');
            $table->id()->comment('圖片 ID');
            $table->foreignId('property_id')->constrained()->onDelete('cascade')->comment('房產 ID');
            $table->string('image_path')->comment('圖片路徑');
            $table->integer('order')->default(0)->comment('顯示順序');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('property_images');
    }
};
