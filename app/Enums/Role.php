<?php

namespace App\Enums;

/**
 * Account role of a user.
 *
 * Every self-registered account is a Member; Officers are created by staff only.
 */
enum Role: string
{
    case Member = 'member';
    case Officer = 'officer';

    /**
     * Whether this role may use the officer back office.
     */
    public function isOfficer(): bool
    {
        return $this === self::Officer;
    }

    /**
     * The web path a user with this role lands on after logging in.
     */
    public function homePath(): string
    {
        return match ($this) {
            self::Officer => '/officer',
            self::Member => '/',
        };
    }
}
