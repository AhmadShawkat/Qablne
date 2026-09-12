<?php

namespace Database\Seeders\Tables;

use App\Models\Company;
use Illuminate\Database\Seeder;

class CompaniesTableSeeder extends Seeder
{
    public function run(): void
    {
        Company::insert([
            ['name' => 'Google', 'website' => 'https://www.google.com', 'logo_path' => null],
            ['name' => 'Microsoft', 'website' => 'https://www.microsoft.com', 'logo_path' => null],
            ['name' => 'Amazon', 'website' => 'https://www.amazon.com', 'logo_path' => null],
            ['name' => 'Meta', 'website' => 'https://www.meta.com', 'logo_path' => null],
        ]);
    }
}
