<?php

namespace App\Enums;

enum UserRole:string
{
    case Admin = 'admin';
    case Provider = 'provider';
    case Student = 'student';

     public function label(): string
     {
         return match ($this) {
             self::Admin => 'Admin',
             self::Provider => 'Provider',
             self::Student => 'Student',
         };
     }
}
