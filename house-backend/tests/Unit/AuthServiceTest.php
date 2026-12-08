<?php

namespace Tests\Unit;

use App\Models\User;
use App\Repositories\Contracts\UserRepository;
use App\Services\Auth\AuthService;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;

class AuthServiceTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_registration_can_use_a_repository_without_a_database(): void
    {
        $user = new User;
        $freshUser = new User;
        $attributes = [
            'name' => 'Test user',
            'email' => 'user@example.test',
            'password' => 'private-password',
            'role' => 'seeker',
        ];
        $users = Mockery::mock(UserRepository::class);
        $users->shouldReceive('create')->once()->with($attributes)->andReturn($user);
        $users->shouldReceive('issueToken')->once()->with($user, 'auth_token')->andReturn('test-token');
        $users->shouldReceive('fresh')->once()->with($user)->andReturn($freshUser);

        $result = (new AuthService($users))->register($attributes);

        $this->assertSame('test-token', $result['access_token']);
        $this->assertSame('Bearer', $result['token_type']);
        $this->assertSame($freshUser, $result['user']);
    }

    public function test_profile_update_omits_an_empty_password_before_persistence(): void
    {
        $user = new User;
        $updatedUser = new User;
        $users = Mockery::mock(UserRepository::class);
        $users->shouldReceive('update')
            ->once()
            ->with($user, ['name' => 'Updated name'])
            ->andReturn($updatedUser);

        $result = (new AuthService($users))->updateProfile($user, [
            'name' => 'Updated name',
            'password' => null,
        ]);

        $this->assertSame($updatedUser, $result);
    }
}
