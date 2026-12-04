<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_each_supported_role(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (UserRole::cases() as $index => $role) {
            $email = "managed-{$index}@example.com";

            $this->actingAs($admin, 'sanctum')->postJson('/api/admin/users', [
                'name' => "Managed {$role->value}",
                'email' => $email,
                'password' => 'password',
                'role' => $role->value,
                'phone_number' => null,
            ])->assertCreated()
                ->assertJsonPath('user.role', $role->value);

            $this->assertDatabaseHas('users', [
                'email' => $email,
                'role' => $role->value,
            ]);
        }
    }

    public function test_non_admin_cannot_manage_users(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/admin/users')
            ->assertForbidden();
    }

    public function test_admin_update_uses_validated_whitelist_and_can_clear_nullable_fields(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->seeker()->create([
            'phone_number' => '0912345678',
            'email_verified_at' => now()->subDay(),
        ]);
        $verifiedAt = $user->email_verified_at;

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/admin/users/{$user->id}", [
                'name' => 'Updated User',
                'role' => UserRole::Owner->value,
                'phone_number' => null,
                'password' => 'new-password',
                'email_verified_at' => now()->addYear()->toISOString(),
            ])
            ->assertOk()
            ->assertJsonPath('user.role', UserRole::Owner->value)
            ->assertJsonPath('user.phone_number', null);

        $user->refresh();

        $this->assertSame(UserRole::Owner, $user->role);
        $this->assertNull($user->phone_number);
        $this->assertTrue($verifiedAt->equalTo($user->email_verified_at));
        $this->assertTrue(Hash::check('new-password', $user->password));
    }

    public function test_deleting_user_removes_owned_property_images(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $owner = User::factory()->owner()->create();
        PropertyCategory::factory()->create();
        PropertyType::factory()->create();
        $property = Property::factory()->create(['user_id' => $owner->id]);
        $path = "properties/{$property->id}/listing.jpg";
        Storage::disk('public')->put($path, 'image-contents');
        $image = $property->images()->create([
            'image_path' => Storage::disk('public')->url($path),
        ]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/admin/users/{$owner->id}")
            ->assertOk()
            ->assertJson(['message' => '用戶刪除成功']);

        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseMissing('users', ['id' => $owner->id]);
        $this->assertDatabaseMissing('properties', ['id' => $property->id]);
        $this->assertDatabaseMissing('property_images', ['id' => $image->id]);
    }

    public function test_admin_user_validation_rejects_unknown_role(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/users', [
            'name' => 'Legacy Role',
            'email' => 'legacy-role@example.com',
            'password' => 'password',
            'role' => 'user',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('role');
    }
}
