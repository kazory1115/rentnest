<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase; // 每次測試後重置資料庫
    use WithFaker;       // 使用 Faker 產生假資料

    /**
     * 測試使用者註冊功能。
     * 確保使用者可以成功註冊並在資料庫中建立記錄。
     */
    public function test_user_can_register(): void
    {
        // 準備使用者註冊資料
        $userData = [
            'name' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => UserRole::Seeker->value,
        ];

        // 發送註冊請求
        $response = $this->postJson('/api/register', $userData);

        // 斷言響應狀態為 200 (成功)
        $response->assertStatus(200)
                 // 斷言響應 JSON 結構包含預期的鍵
            ->assertJsonStructure([
                'message',
                'access_token',
                'token_type',
                'user' => ['id', 'name', 'email'],
            ])
            ->assertJsonPath('user.role', UserRole::Seeker->value);

        // 斷言資料庫中存在該使用者記錄
        $this->assertDatabaseHas('users', [
            'email' => $userData['email'],
            'role' => UserRole::Seeker->value,
        ]);
    }

    /**
     * 測試使用者登入功能。
     * 確保已註冊的使用者可以成功登入並獲取 token。
     */
    public function test_user_can_login(): void
    {
        // 建立一個測試使用者
        $user = User::factory()->create([
            'password' => bcrypt('password'), // 設定密碼以便登入
        ]);

        // 準備登入資料
        $loginData = [
            'email' => $user->email,
            'password' => 'password',
        ];

        // 發送登入請求
        $response = $this->postJson('/api/login', $loginData);

        // 斷言響應狀態為 200 (成功)
        $response->assertStatus(200)
                 // 斷言響應 JSON 結構包含預期的鍵
            ->assertJsonStructure([
                'message',
                'access_token',
                'token_type',
                'user' => ['id', 'name', 'email'],
            ]);
    }

    /**
     * 測試使用者登出功能。
     * 確保已登入的使用者可以成功登出並撤銷 token。
     */
    public function test_user_can_logout(): void
    {
        // 建立一個測試使用者並產生 token
        $user = User::factory()->create();
        $token = $user->createToken('test_token')->plainTextToken;

        // 發送登出請求，並帶上認證 token
        $response = $this->postJson('/api/logout', [], [
            'Authorization' => 'Bearer '.$token,
        ]);

        // 斷言響應狀態為 200 (成功)
        $response->assertStatus(200)
                 // 斷言響應 JSON 包含成功訊息
            ->assertJson([
                'message' => '已成功登出',
            ]);

        // 驗證 token 是否已被撤銷 (使用者沒有任何 token)
        $this->assertCount(0, $user->tokens);
    }

    /**
     * 測試已認證使用者獲取個人資訊功能。
     * 確保已登入的使用者可以成功獲取自己的資訊。
     */
    public function test_authenticated_user_can_get_user_info(): void
    {
        // 建立一個測試使用者並產生 token
        $user = User::factory()->create();
        $token = $user->createToken('test_token')->plainTextToken;

        // 發送獲取使用者資訊請求，並帶上認證 token
        $response = $this->getJson('/api/user', [
            'Authorization' => 'Bearer '.$token,
        ]);

        // 斷言響應狀態為 200 (成功)
        $response->assertStatus(200)
                 // 斷言響應 JSON 包含正確的使用者 email
            ->assertJson(['email' => $user->email]);
    }

    /**
     * 測試未認證使用者無法獲取個人資訊功能。
     * 確保未登入的使用者無法獲取個人資訊。
     */
    public function test_unauthenticated_user_cannot_get_user_info(): void
    {
        // 發送獲取使用者資訊請求，不帶認證 token
        $response = $this->getJson('/api/user');

        // 斷言響應狀態為 401 (未認證)
        $response->assertStatus(401);
    }

    public function test_public_registration_rejects_admin_role(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Not an admin',
            'email' => 'not-an-admin@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => UserRole::Admin->value,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('role');

        $this->assertDatabaseMissing('users', [
            'email' => 'not-an-admin@example.com',
        ]);
    }

    public function test_registration_only_persists_validated_fields(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Validated User',
            'email' => 'validated@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => UserRole::Owner->value,
            'introduction' => 'This field is not accepted during registration.',
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('users', [
            'email' => 'validated@example.com',
            'role' => UserRole::Owner->value,
            'introduction' => null,
        ]);
    }

    public function test_user_can_update_profile_without_changing_role(): void
    {
        $user = User::factory()->seeker()->create([
            'introduction' => 'Old introduction',
        ]);

        $response = $this->actingAs($user, 'sanctum')->putJson('/api/user', [
            'name' => 'Updated Name',
            'introduction' => null,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
            'role' => UserRole::Admin->value,
        ]);

        $response->assertOk()
            ->assertJsonPath('user.name', 'Updated Name')
            ->assertJsonPath('user.role', UserRole::Seeker->value)
            ->assertJsonPath('user.introduction', null);

        $user->refresh();

        $this->assertSame(UserRole::Seeker, $user->role);
        $this->assertTrue(Hash::check('new-password', $user->password));
    }
}
