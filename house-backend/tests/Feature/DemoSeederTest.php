<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Factories\PropertyTypeFactory;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\PropertySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_can_be_seeded_twice_without_demo_accounts_or_listings(): void
    {
        $this->seed(CatalogSeeder::class);
        $this->seed(CatalogSeeder::class);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('properties', 0);
        $this->assertDatabaseCount('property_categories', 3);
        foreach (['rent', 'buy', 'transfer'] as $slug) {
            $this->assertDatabaseHas('property_categories', ['slug' => $slug]);
        }
        $this->assertDatabaseCount('property_types', count(PropertyTypeFactory::TYPES));
        $this->assertDatabaseCount('identity_requirements', 5);
    }

    public static function invalidPasswords(): array
    {
        return [[null], ['short']];
    }

    #[DataProvider('invalidPasswords')]
    public function test_invalid_demo_password_stops_before_writing_data(?string $password): void
    {
        config(['demo.admin_password' => $password]);
        try {
            $this->seed(PropertySeeder::class);
            $this->fail('An invalid demo password must fail.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('DEMO_ADMIN_PASSWORD', $exception->getMessage());
        }
        foreach (['users', 'properties', 'property_categories'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }

    public function test_demo_seeding_preserves_an_existing_accounts_password_and_adds_no_photos(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@example.com', 'name' => 'Existing admin']);
        $hash = $admin->password;
        config(['demo.admin_password' => 'new-private-password']);

        $this->seed(PropertySeeder::class);

        $this->assertSame($hash, $admin->fresh()->password);
        $this->assertSame('Existing admin', $admin->fresh()->name);
        $this->assertFalse(Hash::check('new-private-password', $admin->fresh()->password));
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('properties', 100);
        $this->assertDatabaseCount('property_images', 0);
    }
}
