<?php

namespace App\Enums;

enum QuestionsType: string
{
    case Cp = 'cp';
    case Oop= 'oop';

    case Sql ='sql';

    public function label(): string
    {
        return match ($this) {
            self::Cp => 'Cp',
            self::Oop => 'Oop',
            self::Sql => 'Sql',
        };
    }
}
