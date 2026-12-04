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
        Schema::create('living_conveniences', function (Blueprint $table) {
            $table->comment('生活機能資料表');
            $table->id()->comment('生活機能 ID');
            $table->string('name')->comment('生活機能名稱');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('living_conveniences');
    }
};
