<?php

use App\Models\Category;
use App\Models\Country;
use App\Models\Provider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->student = User::factory()->create(['role' => 'student']);
});

it('returns only active providers using a stable frontend-safe shape', function () {
    $active = Provider::factory()->create();
    Provider::factory()->create(['is_active' => false]);

    $category = Category::factory()->create();
    $active->categories()->attach($category);

    $response = $this->actingAs($this->student)
        ->getJson('/api/providers')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $active->id)
        ->assertJsonStructure([
            'data' => [[
                'id',
                'user' => ['id', 'name'],
                'country',
                'categories' => [['id', 'name']],
                'hour_price',
                'currency',
                'years_experience',
                'is_active',
            ]],
            'meta' => [
                'current_page',
                'per_page',
                'total',
                'last_page',
                'from',
                'to',
            ],
        ]);

    expect($response->json('data.0.user'))->not->toHaveKeys([
        'email',
        'password',
        'role',
        'status',
    ]);
});

it('filters active providers by category country price and trimmed name', function () {
    $country = Country::query()->create([
        'name' => 'Palestine',
        'iso_code' => 'PS',
        'dial_code' => '+970',
    ]);
    $category = Category::factory()->create();

    $match = Provider::factory()->create(['hour_price' => 75]);
    $match->country()->associate($country)->save();
    $match->categories()->attach($category);
    $match->user->update(['name' => 'Ada Lovelace']);

    Provider::factory()->create(['hour_price' => 75]);

    $query = http_build_query([
        'category_id' => $category->id,
        'country_id' => $country->id,
        'min_price' => 50,
        'max_price' => 100,
        'search' => ' Ada ',
    ]);

    $this->actingAs($this->student)
        ->getJson('/api/providers?'.$query)
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $match->id)
        ->assertJsonPath('data.0.country.id', $country->id);
});

it('validates provider filters pagination and sorting', function () {
    foreach ([
        'category_id=invalid' => 'category_id',
        'country_id=invalid' => 'country_id',
        'min_price=-1' => 'min_price',
        'min_price=100&max_price=50' => 'max_price',
        'sort_by=email' => 'sort_by',
        'sort_dir=sideways' => 'sort_dir',
        'page=0' => 'page',
        'per_page=101' => 'per_page',
    ] as $query => $field) {
        $this->actingAs($this->student)
            ->getJson('/api/providers?'.$query)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);
    }
});

it('sorts providers by an allow-listed field', function () {
    Provider::factory()->create(['hour_price' => 30]);
    Provider::factory()->create(['hour_price' => 80]);
    Provider::factory()->create(['hour_price' => 50]);

    $response = $this->actingAs($this->student)
        ->getJson('/api/providers?sort_by=hour_price&sort_dir=asc')
        ->assertOk();

    expect(collect($response->json('data'))->pluck('hour_price')->all())
        ->toBe([30, 50, 80]);
});
