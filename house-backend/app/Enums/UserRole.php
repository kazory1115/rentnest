<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Owner = 'owner';
    case Seeker = 'seeker';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $role): string => $role->value,
            self::cases(),
        );
    }

    /**
     * Roles that may be selected through public registration.
     *
     * @return list<string>
     */
    public static function registrationValues(): array
    {
        return [self::Owner->value, self::Seeker->value];
    }
}
