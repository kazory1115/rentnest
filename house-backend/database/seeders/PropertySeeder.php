<?php

namespace Database\Seeders;

use App\Models\Amenity;
use App\Models\Feature;
use App\Models\Furniture;
use App\Models\IdentityRequirement;
use App\Models\LivingConvenience;
use App\Models\Property;
use App\Models\TransportationOption;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PropertySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = config('demo.admin_password');
        if (! is_string($password) || strlen($password) < 12) {
            throw new \RuntimeException('Set DEMO_ADMIN_PASSWORD to a private value of at least 12 characters before seeding.');
        }

        // Fictional demo account. Do not overwrite an existing account or assume ID 1.
        $user = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'RentNest 展示管理員',
                'email_verified_at' => now(),
                'role' => 'admin',
                'password' => Hash::make($password),
                'phone_number' => null,
                'line_id' => null,
                'introduction' => '虛構展示帳號，物件資訊僅供作品操作示範。',
            ]
        );

        $this->call(CatalogSeeder::class);

        // 獲取所有屬性，以便後續關聯
        $allFeatures = Feature::all();
        $allFurniture = Furniture::all();
        $allAmenities = Amenity::all();
        $allLivingConveniences = LivingConvenience::all();
        $allTransportationOptions = TransportationOption::all();
        $allIdentityRequirements = IdentityRequirement::all(); // Get all identity requirements

        // 創建 100 個房產物件
        Property::factory(100)->create(['user_id' => $user->id])->each(function ($property) use ($allFeatures, $allFurniture, $allAmenities, $allLivingConveniences, $allTransportationOptions, $allIdentityRequirements) {
            // 隨機關聯特色
            $property->features()->attach(
                $allFeatures->random(rand(1, min(5, $allFeatures->count())))->pluck('id')->toArray()
            );

            // 隨機關聯傢俱
            $property->furniture()->attach(
                $allFurniture->random(rand(1, min(5, $allFurniture->count())))->pluck('id')->toArray()
            );

            // 隨機關聯設備
            $property->amenities()->attach(
                $allAmenities->random(rand(1, min(5, $allAmenities->count())))->pluck('id')->toArray()
            );

            // 隨機關聯生活機能
            $property->livingConveniences()->attach(
                $allLivingConveniences->random(rand(1, min(3, $allLivingConveniences->count())))->pluck('id')->toArray()
            );

            // 隨機關聯週邊交通
            $property->transportationOptions()->attach(
                $allTransportationOptions->random(rand(1, min(3, $allTransportationOptions->count())))->pluck('id')->toArray()
            );

            // 隨機關聯身份要求
            $property->identityRequirements()->attach(
                $allIdentityRequirements->random(rand(1, min(2, $allIdentityRequirements->count())))->pluck('id')->toArray()
            );

            // 展示物件不預建圖片，前端顯示缺圖提示，照片由屋主自行上傳。
        });
    }
}
