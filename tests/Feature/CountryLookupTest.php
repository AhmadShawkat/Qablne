<?php

use App\Models\Country;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create(['role' => 'user']);
});

it('requires authentication to list countries', function () {
    $this->getJson('/api/countries')->assertUnauthorized();
});

it('returns a paginated frontend-safe country list', function () {
    Country::query()->create([
        'name' => 'Palestine',
        'iso_code' => 'PS',
        'dial_code' => '+970',
    ]);

    $this->actingAs($this->user)
        ->getJson('/api/countries')
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Palestine')
        ->assertJsonStructure([
            'data' => [[
                'id',
                'name',
                'iso_code',
                'dial_code',
            ]],
            'meta' => [
                'current_page',
                'per_page',
                'total',
                'last_page',
                'from',
                'to',
            ],
        ])
        ->assertJsonMissingPath('data.0.created_at')
        ->assertJsonMissingPath('data.0.updated_at');
});

it('filters searches and sorts countries through shared list options', function () {
    Country::query()->create([
        'name' => 'Palestine',
        'iso_code' => 'PS',
        'dial_code' => '+970',
    ]);
    Country::query()->create([
        'name' => 'Germany',
        'iso_code' => 'DE',
        'dial_code' => '+49',
    ]);
    Country::query()->create([
        'name' => 'Egypt',
        'iso_code' => 'EG',
        'dial_code' => '+20',
    ]);

    $this->actingAs($this->user)
        ->getJson('/api/countries?search='.urlencode(' erm ').'&sort_by=name&sort_dir=asc')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Germany');

    $this->actingAs($this->user)
        ->getJson('/api/countries?name='.urlencode(' Egypt '))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.iso_code', 'EG');
});

it('validates country list options and pagination', function () {
    foreach ([
        'search[]=invalid' => 'search',
        'name[]=invalid' => 'name',
        'sort_by=iso_code' => 'sort_by',
        'sort_dir=sideways' => 'sort_dir',
        'page=0' => 'page',
        'per_page=101' => 'per_page',
    ] as $query => $field) {
        $this->actingAs($this->user)
            ->getJson('/api/countries?'.$query)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);
    }
});
