<?php

namespace App\Enums;

enum ApplicableTo: string
{

    case Cp = 'cp';
    case Oop = 'oop';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::Cp => 'CP',
            self::Oop => 'Oop',
            self::Both => 'Both',
        };
    }
}
