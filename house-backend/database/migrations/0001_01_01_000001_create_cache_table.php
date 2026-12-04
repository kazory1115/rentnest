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
        Schema::create('cache', function (Blueprint $table) {
            $table->comment('快取資料表');
            $table->string('key')->primary()->comment('快取鍵');
            $table->mediumText('value')->comment('快取值');
            $table->integer('expiration')->comment('過期時間');
        });

        Schema::create('cache_locks', function (Blueprint $table) {
            $table->comment('快取鎖資料表');
            $table->string('key')->primary()->comment('快取鎖鍵');
            $table->string('owner')->comment('擁有者');
            $table->integer('expiration')->comment('過期時間');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cache');
        Schema::dropIfExists('cache_locks');
    }
};
