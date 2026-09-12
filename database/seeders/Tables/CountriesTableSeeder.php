<?php

namespace Database\Seeders\Tables;

use App\Models\Country;
use Illuminate\Database\Seeder;

class CountriesTableSeeder extends Seeder
{
    public function run(): void
    {
        Country::insert([
            ['name' => 'Palestine', 'iso_code' => 'PS', 'dial_code' => '+970'],
            ['name' => 'Jordan', 'iso_code' => 'JO', 'dial_code' => '+962'],
            ['name' => 'Egypt', 'iso_code' => 'EG', 'dial_code' => '+20'],
            ['name' => 'Germany', 'iso_code' => 'DE', 'dial_code' => '+49'],
            ['name' => 'United States', 'iso_code' => 'US', 'dial_code' => '+1'],
        ]);
    }
}
