<?php

namespace App\Enums;

enum UserStatus: string
{
    case Available = 'available';
    case Suspended = 'suspended';
    case Blocked = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Available',
            self::Suspended => 'Suspended',
            self::Blocked => 'Blocked',
        };
    }
}
