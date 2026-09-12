<?php

namespace Database\Seeders\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class SeedLookup
{
    public static function id(string $table, string $column, mixed $value): int
    {
        $id = DB::table($table)->where($column, $value)->value('id');

        if ($id === null) {
            throw new RuntimeException("Missing seeder prerequisite: {$table}.{$column}={$value}");
        }

        return (int) $id;
    }

    public static function user(string $email): int
    {
        return self::id('users', 'email', $email);
    }

    public static function category(string $name): int
    {
        return self::id('categories', 'name', $name);
    }

    public static function language(string $name): int
    {
        return self::id('languages', 'piston_language', $name);
    }

    public static function question(string $title): int
    {
        return self::id('questions', 'title', $title);
    }

    public static function provider(string $email): int
    {
        return self::id('providers', 'user_id', self::user($email));
    }

    public static function group(string $name): int
    {
        return self::id('groups', 'name', $name);
    }

    public static function contest(string $title): int
    {
        return self::id('contests', 'title', $title);
    }
}
