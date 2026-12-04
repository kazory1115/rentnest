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
        Schema::create('properties', function (Blueprint $table) {
            $table->comment('房產資料表');
            $table->id()->comment('房產 ID');
            $table->foreignId('user_id')->constrained()->onDelete('cascade')->comment('使用者 ID');
            $table->foreignId('category_id')->constrained('property_categories')->onDelete('cascade')->comment('類別 ID');
            $table->string('title')->comment('標題');
            $table->text('description')->nullable()->comment('描述');
            $table->string('address')->comment('地址');
            $table->string('city')->comment('城市');
            $table->string('district')->comment('區域');
            $table->decimal('lon', 10, 7)->comment('經度');
            $table->decimal('lat', 10, 7)->comment('緯度');
            $table->foreignId('type_id')->constrained('property_types')->onDelete('cascade')->comment('類型 ID');
            $table->integer('price')->comment('價格 (依類型可為租金、售價、頂讓金)');
            $table->float('size')->comment('坪數');
            $table->integer('bedrooms')->comment('臥室數量');
            $table->integer('bathrooms')->comment('衛浴數量');
            $table->integer('construction_year')->nullable()->comment('建造年份');
            $table->integer('floor')->nullable()->comment('所在樓層');
            $table->integer('total_floors')->nullable()->comment('總樓層');
            $table->enum('lease_type', ['short', 'long'])->nullable()->comment('出租方式');
            $table->date('move_in_date')->nullable()->comment('可遷入日期');
            $table->enum('gender_requirement', ['any', 'male', 'female'])->nullable()->comment('性別要求');
            $table->integer('view_count')->default(0)->comment('房產頁面瀏覽次數');

            // Fields for Sales
            $table->decimal('price_per_ping', 10, 2)->nullable()->comment('每坪單價 (買賣用)');

            // Fields for Business Transfer
            $table->integer('monthly_rent')->nullable()->comment('月租金 (頂讓用)');
            $table->string('business_type')->nullable()->comment('業務類型 (頂讓用)');
            $table->text('included_equipment')->nullable()->comment('包含設備 (頂讓用)');
            $table->string('reason_for_transfer')->nullable()->comment('頂讓原因 (頂讓用)');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
