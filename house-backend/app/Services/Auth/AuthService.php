<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /**
     * @param  array{name: string, email: string, password: string, role: string}  $attributes
     * @return array{access_token: string, token_type: string, user: User}
     */
    public function register(array $attributes): array
    {
        $user = User::query()->create($attributes);

        return $this->tokenPayload($user);
    }

    /**
     * @param  array{email: string, password: string}  $credentials
     * @return array{access_token: string, token_type: string, user: User}
     *
     * @throws ValidationException
     */
    public function login(array $credentials): array
    {
        $user = User::query()->where('email', $credentials['email'])->first();

        if ($user === null || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['您輸入的帳號或密碼不正確。'],
            ]);
        }

        return $this->tokenPayload($user);
    }

    public function logout(User $user): void
    {
        $user->tokens()->delete();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateProfile(User $user, array $attributes): User
    {
        if (($attributes['password'] ?? null) === null) {
            unset($attributes['password']);
        }

        $user->update($attributes);

        return $user->fresh();
    }

    /**
     * @return array{access_token: string, token_type: string, user: User}
     */
    private function tokenPayload(User $user): array
    {
        return [
            'access_token' => $user->createToken('auth_token')->plainTextToken,
            'token_type' => 'Bearer',
            'user' => $user->fresh(),
        ];
    }
}
