<?php

use App\Enums\UserRole;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

//php artisan test --filter=TagTest

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => UserRole::Admin->value]);
    $this->student = User::factory()->create(['role' => UserRole::Student->value]);
});

// ---------- LIST ----------

it('can list tags as student', function () {
    Tag::factory()->count(3)->create();

    $response = $this->actingAs($this->student)->getJson('/api/tags');

    $response->assertStatus(200)
        ->assertJsonCount(3, 'data');
});

it('can list tags as admin', function () {
    Tag::factory()->count(3)->create();

    $response = $this->actingAs($this->admin)->getJson('/api/tags');

    $response->assertStatus(200)
        ->assertJsonCount(3, 'data');
});

// ---------- SHOW ----------

it('can show a tag as student', function () {
    $tag = Tag::factory()->create();

    $response = $this->actingAs($this->student)->getJson('/api/tags/'.$tag->id);

    $response->assertStatus(200)
        ->assertJsonPath('data.id', $tag->id);
});

it('can show a tag as admin', function () {
    $tag = Tag::factory()->create();

    $response = $this->actingAs($this->admin)->getJson('/api/tags/'.$tag->id);

    $response->assertStatus(200)
        ->assertJsonPath('data.id', $tag->id);
});

// ---------- CREATE ----------

it('can create a tag as admin', function () {
    $response = $this->actingAs($this->admin)->postJson('/api/tags', [
        'name' => 'New Tag',
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.name', 'New Tag');

    $this->assertDatabaseHas('tags', ['name' => 'New Tag']);
});

it('cannot create a tag as student', function () {
    $response = $this->actingAs($this->student)->postJson('/api/tags', [
        'name' => 'Student Tag',
    ]);

    $response->assertStatus(403);
});

// ---------- UPDATE ----------

it('can update a tag as admin', function () {
    $tag = Tag::factory()->create();

    $response = $this->actingAs($this->admin)->putJson('/api/tags/'.$tag->id, [
        'name' => 'Updated Tag',
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('data.name', 'Updated Tag');

    $this->assertDatabaseHas('tags', ['name' => 'Updated Tag']);
});

it('cannot update a tag as student', function () {
    $tag = Tag::factory()->create();

    $response = $this->actingAs($this->student)->putJson('/api/tags/'.$tag->id, [
        'name' => 'Student Update',
    ]);

    $response->assertStatus(403);
});

// ---------- DELETE ----------

it('can delete a tag as admin', function () {
    $tag = Tag::factory()->create();

    $response = $this->actingAs($this->admin)->deleteJson('/api/tags/'.$tag->id);

    $response->assertStatus(200);

    $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
});

it('cannot delete a tag as student', function () {
    $tag = Tag::factory()->create();

    $response = $this->actingAs($this->student)->deleteJson('/api/tags/'.$tag->id);

    $response->assertStatus(403);
});

it('cannot create a tag with empty name', function () {
    $response = $this->actingAs($this->admin)->postJson('/api/tags', [
        'name' => '',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('name');
});

it('cannot create a tag with duplicate name', function () {
    Tag::factory()->create(['name' => 'Graphs']);

    $response = $this->actingAs($this->admin)->postJson('/api/tags', [
        'name' => 'Graphs',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('name');
});

it('cannot update a tag to an empty name', function () {
    $tag = Tag::factory()->create();

    $response = $this->actingAs($this->admin)->putJson('/api/tags/'.$tag->id, [
        'name' => '',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('name');
});

it('cannot update a tag to a name that already exists on another tag', function () {
    $existing = Tag::factory()->create(['name' => 'Greedy']);
    $tag = Tag::factory()->create(['name' => 'Two Pointers']);

    $response = $this->actingAs($this->admin)->putJson('/api/tags/'.$tag->id, [
        'name' => 'Greedy',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('name');
});

it('allows updating a tag to its own current name', function () {
    $tag = Tag::factory()->create(['name' => 'Dynamic Programming']);

    $response = $this->actingAs($this->admin)->putJson('/api/tags/'.$tag->id, [
        'name' => 'Dynamic Programming',
    ]);

    $response->assertStatus(200);
});

// ---------- GUEST ----------

it('cannot list tags as guest', function () {
    Tag::factory()->count(3)->create();

    $response = $this->getJson('/api/tags');

    $response->assertStatus(401);
});

it('cannot create a tag as guest', function () {
    $response = $this->postJson('/api/tags', ['name' => 'Guest Tag']);

    $response->assertStatus(401);
});

it('cannot update a tag as guest', function () {
    $tag = Tag::factory()->create();

    $response = $this->putJson('/api/tags/'.$tag->id, ['name' => 'Guest Update']);

    $response->assertStatus(401);
});

it('cannot delete a tag as guest', function () {
    $tag = Tag::factory()->create();

    $response = $this->deleteJson('/api/tags/'.$tag->id);

    $response->assertStatus(401);
});

// ---------- CASCADE ----------

//TODO when i create a Question Factory
it('cascades delete to question_tag pivot rows', function () {
    $tag = Tag::factory()->create();
    $question = \App\Models\Question::factory()->create();

    $question->tags()->attach($tag->id); // adjust to your actual relation/pivot method

    $this->assertDatabaseHas('question_tag', [
        'tag_id' => $tag->id,
        'question_id' => $question->id,
    ]);

    $this->actingAs($this->admin)->deleteJson('/api/tag/'.$tag->id)
        ->assertStatus(200);

    $this->assertDatabaseMissing('question_tag', [
        'tag_id' => $tag->id,
        'question_id' => $question->id,
    ]);
});
