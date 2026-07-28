<?php

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Question;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->student = User::factory()->create([
        'role' => UserRole::Student,
    ]);
});

dataset('filter option lists', [
    'tags' => ['/api/tags', Tag::class],
    'companies' => ['/api/companies', Company::class],
]);

it('returns frontend-safe tag summaries without pivot or persistence fields', function () {
    $tag = Tag::factory()->create(['name' => 'Arrays']);
    $question = Question::factory()->create();
    $tag->questions()->attach($question);

    $response = $this->actingAs($this->student)
        ->getJson('/api/tags')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('message', 'Tag list retrieved successfully')
        ->assertJsonStructure([
            'data' => [[
                'id',
                'name',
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

    expect($response->json('data.0'))->toBe([
        'id' => $tag->id,
        'name' => 'Arrays',
    ]);
});

it('returns frontend-safe company summaries with a nullable logo path', function () {
    $company = Company::factory()->create([
        'name' => 'Qablne',
        'website' => 'https://qablne.test',
        'logo_path' => null,
    ]);
    $question = Question::factory()->create();
    $company->questions()->attach($question);

    $response = $this->actingAs($this->student)
        ->getJson('/api/companies')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('message', 'Company list retrieved successfully')
        ->assertJsonStructure([
            'data' => [[
                'id',
                'name',
                'logo_path',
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

    expect($response->json('data.0'))->toBe([
        'id' => $company->id,
        'name' => 'Qablne',
        'logo_path' => null,
    ]);
});

it('searches trimmed option names', function (string $uri, string $modelClass) {
    $match = $modelClass::factory()->create(['name' => 'Binary Search']);
    $modelClass::factory()->create(['name' => 'Graph Traversal']);

    $response = $this->actingAs($this->student)
        ->getJson($uri.'?search=%20binary%20')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    expect($response->json('data.0.id'))->toBe($match->id);
})->with('filter option lists');

it('filters options by their exact trimmed name', function (string $uri, string $modelClass) {
    $match = $modelClass::factory()->create(['name' => 'Dynamic Programming']);
    $modelClass::factory()->create(['name' => 'Dynamic Arrays']);

    $response = $this->actingAs($this->student)
        ->getJson($uri.'?name=%20Dynamic%20Programming%20')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    expect($response->json('data.0.id'))->toBe($match->id);
})->with('filter option lists');

it('sorts options by name in the requested direction', function (string $uri, string $modelClass) {
    $modelClass::factory()->create(['name' => 'Alpha']);
    $modelClass::factory()->create(['name' => 'Charlie']);
    $modelClass::factory()->create(['name' => 'Bravo']);

    $response = $this->actingAs($this->student)
        ->getJson($uri.'?sort_by=name&sort_dir=desc')
        ->assertOk();

    expect(collect($response->json('data'))->pluck('name')->all())->toBe([
        'Charlie',
        'Bravo',
        'Alpha',
    ]);
})->with('filter option lists');

it('returns the shared pagination metadata', function (string $uri, string $modelClass) {
    $modelClass::factory()->count(17)->create();

    $this->actingAs($this->student)
        ->getJson($uri.'?page=2&per_page=5')
        ->assertOk()
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('meta.current_page', 2)
        ->assertJsonPath('meta.per_page', 5)
        ->assertJsonPath('meta.total', 17)
        ->assertJsonPath('meta.last_page', 4)
        ->assertJsonPath('meta.from', 6)
        ->assertJsonPath('meta.to', 10);
})->with('filter option lists');

it('rejects invalid list query values', function (string $uri) {
    foreach ([
        'sort_by=website' => 'sort_by',
        'sort_dir=sideways' => 'sort_dir',
        'page=0' => 'page',
        'page=abc' => 'page',
        'per_page=0' => 'per_page',
        'per_page=101' => 'per_page',
        'per_page=abc' => 'per_page',
    ] as $query => $field) {
        $this->actingAs($this->student)
            ->getJson($uri.'?'.$query)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);
    }
})->with([
    'tags' => ['/api/tags'],
    'companies' => ['/api/companies'],
]);

it('rejects arrays for every scalar list parameter', function (string $uri) {
    foreach ([
        'search' => 'term',
        'name' => 'Arrays',
        'sort_by' => 'name',
        'sort_dir' => 'asc',
        'page' => 1,
        'per_page' => 15,
    ] as $field => $value) {
        $query = http_build_query([$field => [$value]]);

        $this->actingAs($this->student)
            ->getJson($uri.'?'.$query)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);
    }
})->with([
    'tags' => ['/api/tags'],
    'companies' => ['/api/companies'],
]);

it('uses the model-specific localized validation message', function (
    string $uri,
    string $model
) {
    $this->actingAs($this->student)
        ->getJson(
            $uri.'?sort_by=invalid',
            ['Accept-Language' => 'ar']
        )
        ->assertUnprocessable()
        ->assertJsonPath(
            'errors.sort_by.0',
            trans(
                'messages.validation.sort_by_in',
                ['model' => trans('models.'.$model, locale: 'ar')],
                locale: 'ar'
            )
        );
})->with([
    'tags' => ['/api/tags', 'tag'],
    'companies' => ['/api/companies', 'company'],
]);
