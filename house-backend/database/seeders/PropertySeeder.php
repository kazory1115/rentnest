<?php

namespace Database\Seeders;

use App\Models\Amenity;
use App\Models\Feature;
use App\Models\Furniture;
use App\Models\IdentityRequirement;
use App\Models\LivingConvenience;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyType;
use App\Models\TransportationOption;
use App\Models\User;
use Database\Factories\AmenityFactory;
use Database\Factories\FeatureFactory;
use Database\Factories\FurnitureFactory;
use Database\Factories\LivingConvenienceFactory;
use Database\Factories\PropertyCategoryFactory;
use Database\Factories\PropertyTypeFactory;
use Database\Factories\TransportationOptionFactory;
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
            ['email' => 'demo-admin@example.test'],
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

        // 創建房產分類
        foreach (PropertyCategoryFactory::CATEGORIES as $category) {
            PropertyCategory::firstOrCreate(['slug' => $category['slug']], ['name' => $category['name']]);
        }

        // 創建房產類型
        foreach (PropertyTypeFactory::TYPES as $name) {
            PropertyType::firstOrCreate(['name' => $name]);
        }

        // 創建特色
        foreach (FeatureFactory::NAMES as $name) {
            Feature::firstOrCreate(['name' => $name]);
        }

        // 創建傢俱
        foreach (FurnitureFactory::NAMES as $name) {
            Furniture::firstOrCreate(['name' => $name]);
        }

        // 創建設備
        foreach (AmenityFactory::NAMES as $name) {
            Amenity::firstOrCreate(['name' => $name]);
        }

        // 創建生活機能
        foreach (LivingConvenienceFactory::NAMES as $name) {
            LivingConvenience::firstOrCreate(['name' => $name]);
        }

        // 創建週邊交通
        foreach (TransportationOptionFactory::NAMES as $name) {
            TransportationOption::firstOrCreate(['name' => $name]);
        }

        // 創建身份要求
        $identityRequirements = ['學生', '上班族', '家庭', '情侶', '社會人士'];
        foreach ($identityRequirements as $name) {
            IdentityRequirement::firstOrCreate(['name' => $name]);
        }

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

            // 隨機創建 1 到 3 張圖片
            // \App\Models\PropertyImage::factory(rand(1, 3))->create(['property_id' => $property->id]);
        });
    }
}
