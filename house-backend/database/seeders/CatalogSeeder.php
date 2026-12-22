<?php

namespace Database\Seeders;

use App\Models\Amenity;
use App\Models\Feature;
use App\Models\Furniture;
use App\Models\IdentityRequirement;
use App\Models\LivingConvenience;
use App\Models\PropertyCategory;
use App\Models\PropertyType;
use App\Models\TransportationOption;
use Database\Factories\AmenityFactory;
use Database\Factories\FeatureFactory;
use Database\Factories\FurnitureFactory;
use Database\Factories\LivingConvenienceFactory;
use Database\Factories\PropertyCategoryFactory;
use Database\Factories\PropertyTypeFactory;
use Database\Factories\TransportationOptionFactory;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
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
    }
}
