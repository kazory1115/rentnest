<?php

use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;

$app = require __DIR__.'/bootstrap.php';
$app->make(Kernel::class)->bootstrap();

if (Artisan::call('migrate', ['--force' => true]) !== 0) {
    throw new RuntimeException('E2E database migrations failed.');
}

$password = getenv('RENTNEST_E2E_PASSWORD');
if (! $password) {
    throw new RuntimeException('E2E requires a generated fixture password.');
}

$owner = User::factory()->owner()->create([
    'name' => 'Smoke Owner', 'email' => 'owner@example.test', 'password' => $password,
]);
User::factory()->seeker()->create([
    'name' => 'Smoke Seeker', 'email' => 'seeker@example.test', 'password' => $password,
]);
User::factory()->admin()->create([
    'name' => 'Smoke Admin', 'email' => 'admin@example.test', 'password' => $password,
]);

$category = PropertyCategory::factory()->create(['name' => '租賃', 'slug' => 'rent']);
PropertyCategory::factory()->create(['name' => '買賣', 'slug' => 'buy']);
PropertyCategory::factory()->create(['name' => '頂讓', 'slug' => 'transfer']);
$type = PropertyType::factory()->create(['name' => '套房']);
Property::factory()->for($owner)->create([
    'title' => '青禾煙霧測試套房',
    'category_id' => $category->id,
    'type_id' => $type->id,
    'city' => '台北市',
    'district' => '大安區',
]);
