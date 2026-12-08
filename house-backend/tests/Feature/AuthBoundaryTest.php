<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public static function invalidRegistration(): array
    {
        return [
            'duplicate email' => [['email' => 'taken@example.test'], 'email'],
            'short password' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'],
            'confirmation mismatch' => [['password_confirmation' => 'different-password'], 'password'],
        ];
    }

    #[DataProvider('invalidRegistration')]
    public function test_invalid_registration_does_not_create_a_user_or_token(array $overrides, string $field): void
    {
        User::factory()->create(['email' => 'taken@example.test']);

        $this->postJson('/api/register', array_merge([
            'name' => 'New user',
            'email' => 'new@example.test',
            'password' => 'private-password',
            'password_confirmation' => 'private-password',
            'role' => 'owner',
        ], $overrides))->assertUnprocessable()->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_registration_hashes_the_password_and_hides_credentials(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'New user', 'email' => 'new@example.test', 'role' => 'seeker',
            'password' => 'private-password', 'password_confirmation' => 'private-password',
        ])->assertOk()->assertJsonMissingPath('user.password')->assertJsonMissingPath('user.remember_token');

        $user = User::query()->findOrFail($response->json('user.id'));
        $this->assertTrue(Hash::check('private-password', $user->password));
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_unknown_email_and_incorrect_password_do_not_issue_tokens(): void
    {
        User::factory()->create(['email' => 'known@example.test']);

        foreach (['missing@example.test', 'known@example.test'] as $email) {
            $this->postJson('/api/login', ['email' => $email, 'password' => 'wrong-password'])
                ->assertUnprocessable()->assertJsonValidationErrors('email');
        }

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_profile_update_keeps_the_password_when_null_and_accepts_its_own_email(): void
    {
        $user = User::factory()->create();
        $originalHash = $user->password;

        $this->actingAs($user, 'sanctum')->putJson('/api/user', [
            'name' => 'Updated', 'email' => $user->email, 'password' => null,
        ])->assertOk()->assertJsonPath('user.name', 'Updated')->assertJsonMissingPath('user.password');

        $this->assertSame($originalHash, $user->fresh()->password);
    }

    public function test_profile_update_cannot_take_another_users_email(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user, 'sanctum')->putJson('/api/user', ['email' => $other->email])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->assertSame($user->email, $user->fresh()->email);
    }

    public function test_logout_revokes_all_tokens_and_revoked_tokens_cannot_authenticate(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('current')->plainTextToken;
        $otherToken = $user->createToken('other-device')->plainTextToken;

        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_login_rate_limit_returns_429_after_ten_failed_attempts(): void
    {
        foreach (range(1, 10) as $attempt) {
            $this->postJson('/api/login', ['email' => 'missing@example.test', 'password' => 'wrong-password'])
                ->assertUnprocessable();
        }

        $this->postJson('/api/login', ['email' => 'missing@example.test', 'password' => 'wrong-password'])
            ->assertTooManyRequests();
    }
}
