<?php

namespace Tests\Unit;

use App\Models\User;
use App\Repositories\Contracts\UserRepository;
use App\Services\Auth\AuthService;
use PHPUnit\Framework\TestCase;

class AuthServiceTest extends TestCase
{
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
        $users = $this->createMock(UserRepository::class);
        $users->expects($this->once())->method('create')->with($attributes)->willReturn($user);
        $users->expects($this->once())->method('issueToken')->with($user, 'auth_token')->willReturn('test-token');
        $users->expects($this->once())->method('fresh')->with($user)->willReturn($freshUser);

        $result = (new AuthService($users))->register($attributes);

        $this->assertSame('test-token', $result['access_token']);
        $this->assertSame('Bearer', $result['token_type']);
        $this->assertSame($freshUser, $result['user']);
    }

    public function test_profile_update_omits_an_empty_password_before_persistence(): void
    {
        $user = new User;
        $updatedUser = new User;
        $users = $this->createMock(UserRepository::class);
        $users->expects($this->once())->method('update')
            ->with($user, ['name' => 'Updated name'])
            ->willReturn($updatedUser);

        $result = (new AuthService($users))->updateProfile($user, [
            'name' => 'Updated name',
            'password' => null,
        ]);

        $this->assertSame($updatedUser, $result);
    }
}
