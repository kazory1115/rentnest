<?php

namespace Tests\Unit;

use App\Enums\UserRole;
use PHPUnit\Framework\TestCase;

class UserRoleTest extends TestCase
{
    public function test_public_registration_only_allows_owners_and_seekers(): void
    {
        $this->assertEqualsCanonicalizing(['owner', 'seeker'], UserRole::registrationValues());
    }
}
