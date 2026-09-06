<?php

use App\Enums\UserRole;
use App\Models\Coach;
use App\Models\Question;
use App\Models\Sheet;
use App\Models\User;
use App\Models\UserSolvedQuestion;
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

it('lets a coach create a sheet and forbids a non-coach', function () {
    $this->actingAs($this->coach)
        ->postJson('/api/sheets', ['title' => 'DP Ladder', 'visibility' => 'public'])
        ->assertCreated()
        ->assertJsonPath('data.title', 'DP Ladder')
        ->assertJsonPath('data.visibility', 'public');

    $this->assertDatabaseHas('sheets', ['title' => 'DP Ladder', 'created_by' => $this->coach->id]);

    $this->actingAs($this->regular)
        ->postJson('/api/sheets', ['title' => 'Nope'])
        ->assertForbidden();
});

it('validates the sheet payload', function () {
    $this->actingAs($this->coach)
        ->postJson('/api/sheets', ['visibility' => 'bogus'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['title', 'visibility']);
});

it('lists public sheets to everyone but hides private ones from non-owners', function () {
    Sheet::factory()->ownedBy($this->otherCoach)->create(['title' => 'Public one']);
    Sheet::factory()->ownedBy($this->otherCoach)->private()->create(['title' => 'Secret one']);

    $response = $this->actingAs($this->regular)->getJson('/api/sheets')->assertOk();
    $titles = collect($response->json('data'))->pluck('title');

    expect($titles)->toContain('Public one')->not->toContain('Secret one');
});

it('shows a private sheet to its owner and admin but 403 to others', function () {
    $private = Sheet::factory()->ownedBy($this->otherCoach)->private()->create();

    $this->actingAs($this->otherCoach)->getJson("/api/sheets/{$private->id}")->assertOk();
    $this->actingAs($this->admin)->getJson("/api/sheets/{$private->id}")->assertOk();
    $this->actingAs($this->coach)->getJson("/api/sheets/{$private->id}")->assertForbidden();
    $this->actingAs($this->regular)->getJson("/api/sheets/{$private->id}")->assertForbidden();
});

it('lets only the owner or an admin edit a sheet', function () {
    $sheet = Sheet::factory()->ownedBy($this->coach)->create();

    $this->actingAs($this->coach)
        ->putJson("/api/sheets/{$sheet->id}", ['title' => 'Renamed'])
        ->assertOk();

    $this->actingAs($this->admin)
        ->putJson("/api/sheets/{$sheet->id}", ['title' => 'Admin rename'])
        ->assertOk();

    $this->actingAs($this->otherCoach)
        ->putJson("/api/sheets/{$sheet->id}", ['title' => 'Hijack'])
        ->assertForbidden();
});

it('adds, reorders, and removes problems (owner only)', function () {
    $sheet = Sheet::factory()->ownedBy($this->coach)->create();
    $q1 = Question::factory()->create();
    $q2 = Question::factory()->create();

    // A non-owner cannot add.
    $this->actingAs($this->otherCoach)
        ->postJson("/api/sheets/{$sheet->id}/problems", ['question_id' => $q1->id])
        ->assertForbidden();

    // Owner adds two problems (auto positions 1, 2).
    $this->actingAs($this->coach)
        ->postJson("/api/sheets/{$sheet->id}/problems", ['question_id' => $q1->id])
        ->assertOk();
    $this->actingAs($this->coach)
        ->postJson("/api/sheets/{$sheet->id}/problems", ['question_id' => $q2->id])
        ->assertOk();

    // Duplicate add → 409.
    $this->actingAs($this->coach)
        ->postJson("/api/sheets/{$sheet->id}/problems", ['question_id' => $q1->id])
        ->assertStatus(409);

    // Reorder.
    $response = $this->actingAs($this->coach)
        ->putJson("/api/sheets/{$sheet->id}/problems/order", [
            'items' => [
                ['question_id' => $q1->id, 'position' => 2],
                ['question_id' => $q2->id, 'position' => 1],
            ],
        ])
        ->assertOk();

    $ordered = collect($response->json('data.problems'))->pluck('question.id');
    expect($ordered->first())->toBe($q2->id);

    // Remove.
    $this->actingAs($this->coach)
        ->deleteJson("/api/sheets/{$sheet->id}/problems/{$q1->id}")
        ->assertOk();

    $this->assertDatabaseMissing('sheet_question', [
        'sheet_id' => $sheet->id,
        'question_id' => $q1->id,
    ]);
});

it('rejects reordering a problem that is not in the sheet with 409', function () {
    $sheet = Sheet::factory()->ownedBy($this->coach)->create();
    $inSheet = Question::factory()->create();
    $outside = Question::factory()->create();
    $sheet->questions()->attach($inSheet->id, ['position' => 1]);

    $this->actingAs($this->coach)
        ->putJson("/api/sheets/{$sheet->id}/problems/order", [
            'items' => [['question_id' => $outside->id, 'position' => 1]],
        ])
        ->assertStatus(409);
});

it('rejects reorder payloads with duplicate positions', function () {
    $sheet = Sheet::factory()->ownedBy($this->coach)->create();
    $q1 = Question::factory()->create();
    $q2 = Question::factory()->create();
    $sheet->questions()->attach($q1->id, ['position' => 1]);
    $sheet->questions()->attach($q2->id, ['position' => 2]);

    $this->actingAs($this->coach)
        ->putJson("/api/sheets/{$sheet->id}/problems/order", [
            'items' => [
                ['question_id' => $q1->id, 'position' => 1],
                ['question_id' => $q2->id, 'position' => 1],
            ],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('items.1.position');
});

it('reports each problem\'s solved state for the viewing user', function () {
    $sheet = Sheet::factory()->ownedBy($this->coach)->create();
    $solved = Question::factory()->create();
    $unsolved = Question::factory()->create();
    $sheet->questions()->attach($solved->id, ['position' => 1]);
    $sheet->questions()->attach($unsolved->id, ['position' => 2]);

    UserSolvedQuestion::factory()->create([
        'user_id' => $this->regular->id,
        'question_id' => $solved->id,
    ]);

    $response = $this->actingAs($this->regular)->getJson("/api/sheets/{$sheet->id}")->assertOk();

    $byId = collect($response->json('data.problems'))->keyBy('question.id');
    expect($byId[$solved->id]['is_solved'])->toBeTrue()
        ->and($byId[$unsolved->id]['is_solved'])->toBeFalse();
});

it('hides a private problem inside a sheet from non-owner viewers', function () {
    $sheet = Sheet::factory()->ownedBy($this->coach)->create(['visibility' => 'public']);
    $publicQ = Question::factory()->create(['title' => 'Open']);
    $privateQ = Question::factory()->authoredBy($this->coach)->private()->create(['title' => 'Hidden']);
    $sheet->questions()->attach($publicQ->id, ['position' => 1]);
    $sheet->questions()->attach($privateQ->id, ['position' => 2]);

    // Non-owner sees only the public problem.
    $response = $this->actingAs($this->regular)->getJson("/api/sheets/{$sheet->id}")->assertOk();
    $titles = collect($response->json('data.problems'))->pluck('question.title');
    expect($titles)->toContain('Open')->not->toContain('Hidden');

    // The owner sees both.
    $ownerResponse = $this->actingAs($this->coach)->getJson("/api/sheets/{$sheet->id}")->assertOk();
    $ownerTitles = collect($ownerResponse->json('data.problems'))->pluck('question.title');
    expect($ownerTitles)->toContain('Open')->toContain('Hidden');
});
