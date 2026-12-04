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
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->comment('個人存取權杖資料表');
            $table->id();
            $table->morphs('tokenable');
            $table->string('name')->comment('權杖名稱');
            $table->string('token', 64)->unique()->comment('權杖');
            $table->text('abilities')->nullable()->comment('權限');
            $table->timestamp('last_used_at')->nullable()->comment('最後使用時間');
            $table->timestamp('expires_at')->nullable()->comment('過期時間');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('personal_access_tokens');
    }
};
