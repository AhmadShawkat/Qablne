<?php

use App\Enums\UserRole;
use App\Models\Coach;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->coach = User::factory()->create(['role' => UserRole::User]);
    Coach::factory()->create(['user_id' => $this->coach->id]);

    $this->otherCoach = User::factory()->create(['role' => UserRole::User]);
    Coach::factory()->create(['user_id' => $this->otherCoach->id]);

    $this->admin = User::factory()->create(['role' => UserRole::Admin]);
    $this->regular = User::factory()->create(['role' => UserRole::User]);
});

function sqlQuestionPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Coach SQL problem',
        'question_type' => 'sql',
        'statement' => 'Query the users table.',
        'schema_sql' => 'CREATE TABLE users (id INTEGER PRIMARY KEY);',
        'difficulty' => 'easy',
    ], $overrides);
}

it('lets a coach create a question and records authorship', function () {
    $this->actingAs($this->coach)
        ->postJson('/api/questions', sqlQuestionPayload(['visibility' => 'private']))
        ->assertCreated();

    $this->assertDatabaseHas('questions', [
        'title' => 'Coach SQL problem',
        'created_by' => $this->coach->id,
        'visibility' => 'private',
    ]);
});

it('defaults question visibility to public when omitted', function () {
    $this->actingAs($this->coach)
        ->postJson('/api/questions', sqlQuestionPayload())
        ->assertCreated();

    $this->assertDatabaseHas('questions', [
        'title' => 'Coach SQL problem',
        'visibility' => 'public',
    ]);
});

it('forbids a non-coach regular user from creating a question', function () {
    $this->actingAs($this->regular)
        ->postJson('/api/questions', sqlQuestionPayload())
        ->assertForbidden();
});

it('validates the source url', function () {
    $this->actingAs($this->coach)
        ->postJson('/api/questions', sqlQuestionPayload(['source_url' => 'not-a-url']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('source_url');
});

it('stores and exposes an optional source url on the detail endpoint', function () {
    $question = Question::factory()->authoredBy($this->coach)->create([
        'source_url' => 'https://codeforces.com/problemset/problem/1/A',
        'input_format' => 'n',
        'output_format' => 'answer',
    ]);

    $this->actingAs($this->coach)
        ->getJson("/api/questions/{$question->id}")
        ->assertOk()
        ->assertJsonPath('data.source_url', 'https://codeforces.com/problemset/problem/1/A')
        ->assertJsonPath('data.visibility', 'public')
        ->assertJsonPath('data.author.id', $this->coach->id);
});

it('lets a coach update only their own question', function () {
    $own = Question::factory()->authoredBy($this->coach)->create();
    $foreign = Question::factory()->authoredBy($this->otherCoach)->create();

    $this->actingAs($this->coach)
        ->putJson("/api/questions/{$own->id}", ['title' => 'Renamed by owner'])
        ->assertOk();

    $this->actingAs($this->coach)
        ->putJson("/api/questions/{$foreign->id}", ['title' => 'Hijack'])
        ->assertForbidden();
});

it('lets an admin update any coach question', function () {
    $question = Question::factory()->authoredBy($this->coach)->create();

    $this->actingAs($this->admin)
        ->putJson("/api/questions/{$question->id}", ['title' => 'Admin edit'])
        ->assertOk();
});

it('lets a coach delete only their own question', function () {
    $own = Question::factory()->authoredBy($this->coach)->create();
    $foreign = Question::factory()->authoredBy($this->otherCoach)->create();

    $this->actingAs($this->coach)->deleteJson("/api/questions/{$own->id}")->assertOk();
    $this->actingAs($this->coach)->deleteJson("/api/questions/{$foreign->id}")->assertForbidden();
});

it('hides a private question from non-owners in the library list', function () {
    Question::factory()->authoredBy($this->otherCoach)->private()->create(['title' => 'Secret']);
    Question::factory()->create(['title' => 'Open']);

    $response = $this->actingAs($this->regular)->getJson('/api/questions')->assertOk();

    $titles = collect($response->json('data'))->pluck('title');
    expect($titles)->toContain('Open')->not->toContain('Secret');
});

it('shows a private question to its owner but 403 to others', function () {
    $private = Question::factory()->authoredBy($this->otherCoach)->private()->create();

    $this->actingAs($this->otherCoach)->getJson("/api/questions/{$private->id}")->assertOk();
    $this->actingAs($this->admin)->getJson("/api/questions/{$private->id}")->assertOk();
    $this->actingAs($this->coach)->getJson("/api/questions/{$private->id}")->assertForbidden();
    $this->actingAs($this->regular)->getJson("/api/questions/{$private->id}")->assertForbidden();
});

it('returns the coach\'s own questions across all visibilities on the dashboard', function () {
    Question::factory()->authoredBy($this->coach)->create(['title' => 'Mine public']);
    Question::factory()->authoredBy($this->coach)->private()->create(['title' => 'Mine private']);
    Question::factory()->authoredBy($this->otherCoach)->create(['title' => 'Not mine']);

    $response = $this->actingAs($this->coach)->getJson('/api/coach/questions')->assertOk();

    $titles = collect($response->json('data'))->pluck('title');
    expect($titles)->toContain('Mine public')
        ->toContain('Mine private')
        ->not->toContain('Not mine');
});

it('filters the coach dashboard by visibility', function () {
    Question::factory()->authoredBy($this->coach)->create(['title' => 'Mine public']);
    Question::factory()->authoredBy($this->coach)->private()->create(['title' => 'Mine private']);

    $response = $this->actingAs($this->coach)
        ->getJson('/api/coach/questions?visibility=private')
        ->assertOk();

    $titles = collect($response->json('data'))->pluck('title');
    expect($titles)->toContain('Mine private')->not->toContain('Mine public');
});

it('rejects an invalid visibility filter on the dashboard with 422', function () {
    $this->actingAs($this->coach)
        ->getJson('/api/coach/questions?visibility=bogus')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('visibility');
});

it('forbids a non-coach from the coach questions dashboard', function () {
    $this->actingAs($this->regular)
        ->getJson('/api/coach/questions')
        ->assertForbidden();
});
