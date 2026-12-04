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
        Schema::create('users', function (Blueprint $table) {
            $table->comment('使用者資料表');
            $table->id()->comment('使用者 ID');
            $table->string('name')->comment('使用者名稱');
            $table->string('email')->unique()->comment('電子郵件');
            $table->timestamp('email_verified_at')->nullable()->comment('電子郵件驗證時間');
            $table->string('password')->comment('密碼');
            $table->string('role')->default('seeker')->comment('角色 (seeker/owner/admin)');
            $table->string('phone_number')->nullable()->comment('電話號碼');
            $table->string('line_id')->nullable()->comment('Line ID');
            $table->string('introduction')->nullable()->comment('介紹');

            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->comment('密碼重設權杖資料表');
            $table->string('email')->primary()->comment('電子郵件');
            $table->string('token')->comment('權杖');
            $table->timestamp('created_at')->nullable()->comment('建立時間');
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->comment('Session 資料表');
            $table->string('id')->primary()->comment('Session ID');
            $table->foreignId('user_id')->nullable()->index()->comment('使用者 ID');
            $table->string('ip_address', 45)->nullable()->comment('IP 位址');
            $table->text('user_agent')->nullable()->comment('使用者代理');
            $table->longText('payload')->comment('Payload');
            $table->integer('last_activity')->index()->comment('最後活動時間');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
