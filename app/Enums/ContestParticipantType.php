<?php

namespace App\Enums;

enum ContestParticipantType: string
{
    case Individual = 'individual';
    case Team = 'team';

    public function label(): string
    {
        return match ($this) {
            self::Individual => 'Individual',
            self::Team => 'Team',
        };
    }
}
