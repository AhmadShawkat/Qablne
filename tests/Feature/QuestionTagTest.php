<?php

use App\Enums\UserRole;
use App\Models\Question;
use App\Models\QuestionTag;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);
//php artisan test --filter=QuestionTagTest

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => UserRole::Admin->value]);
    $this->student = User::factory()->create(['role' => UserRole::Student->value]);
    $this->question = Question::factory()->create();
    $this->tag = Tag::factory()->create();
});

// ---------- LIST ----------

it('can list question tags as student', function () {
    QuestionTag::factory()->create([
        'question_id' => $this->question->id,
        'tag_id'      => $this->tag->id,
    ]);

    $response = $this->actingAs($this->student)->getJson('/api/question-tags');

    $response->assertStatus(200)
        ->assertJsonCount(1, 'data');
});

it('can list question tags as admin', function () {
    QuestionTag::factory()->create([
        'question_id' => $this->question->id,
        'tag_id'      => $this->tag->id,
    ]);

    $response = $this->actingAs($this->admin)->getJson('/api/question-tags');

    $response->assertStatus(200)
        ->assertJsonCount(1, 'data');
});

// ---------- SHOW ----------

it('can show a question tag as student', function () {
    $qt = QuestionTag::factory()->create([
        'question_id' => $this->question->id,
        'tag_id'      => $this->tag->id,
    ]);

    $response = $this->actingAs($this->student)->getJson('/api/question-tags/'.$qt->id);

    $response->assertStatus(200)
        ->assertJsonPath('data.id', $qt->id);
});

it('can show a question tag as admin', function () {
    $qt = QuestionTag::factory()->create([
        'question_id' => $this->question->id,
        'tag_id'      => $this->tag->id,
    ]);

    $response = $this->actingAs($this->admin)->getJson('/api/question-tags/'.$qt->id);

    $response->assertStatus(200)
        ->assertJsonPath('data.id', $qt->id);
});

// ---------- CREATE ----------

it('can create a question tag as admin', function () {
    $response = $this->actingAs($this->admin)->postJson('/api/question-tags', [
        'question_id' => $this->question->id,
        'tag_id'      => $this->tag->id,
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.question_id', $this->question->id)
        ->assertJsonPath('data.tag_id', $this->tag->id);

    $this->assertDatabaseHas('question_tag', [
        'question_id' => $this->question->id,
        'tag_id'      => $this->tag->id,
    ]);
});

it('cannot create a question tag as student', function () {
    $response = $this->actingAs($this->student)->postJson('/api/question-tags', [
        'question_id' => $this->question->id,
        'tag_id'      => $this->tag->id,
    ]);

    $response->assertStatus(403);
});

// ---------- UPDATE ----------

it('can update a question tag as admin', function () {
    $qt = QuestionTag::factory()->create([
        'question_id' => $this->question->id,
        'tag_id'      => $this->tag->id,
    ]);

    $otherTag = Tag::factory()->create();

    $response = $this->actingAs($this->admin)->putJson('/api/question-tags/'.$qt->id, [
        'question_id' => $this->question->id,
        'tag_id'      => $otherTag->id,
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('data.tag_id', $otherTag->id);

    $this->assertDatabaseHas('question_tag', [
        'question_id' => $this->question->id,
        'tag_id'      => $otherTag->id,
    ]);
});

it('cannot update a question tag as student', function () {
    $qt = QuestionTag::factory()->create([
        'question_id' => $this->question->id,
        'tag_id'      => $this->tag->id,
    ]);

    $response = $this->actingAs($this->student)->putJson('/api/question-tags/'.$qt->id, [
        'question_id' => $this->question->id,
        'tag_id'      => $this->tag->id,
    ]);

    $response->assertStatus(403);
});

// ---------- DELETE ----------

it('can delete a question tag as admin', function () {
    $qt = QuestionTag::factory()->create([
        'question_id' => $this->question->id,
        'tag_id'      => $this->tag->id,
    ]);

    $response = $this->actingAs($this->admin)->deleteJson('/api/question-tags/'.$qt->id);

    $response->assertStatus(200);

    $this->assertDatabaseMissing('question_tag', [
        'id' => $qt->id,
    ]);
});

it('cannot delete a question tag as student', function () {
    $qt = QuestionTag::factory()->create([
        'question_id' => $this->question->id,
        'tag_id'      => $this->tag->id,
    ]);

    $response = $this->actingAs($this->student)->deleteJson('/api/question-tags/'.$qt->id);

    $response->assertStatus(403);
});

// ---------- VALIDATION ----------

it('cannot create a question tag with missing fields', function () {
    $response = $this->actingAs($this->admin)->postJson('/api/question-tags', []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['question_id', 'tag_id']);
});

it('cannot create a duplicate question tag for the same question', function () {
    QuestionTag::factory()->create([
        'question_id' => $this->question->id,
        'tag_id'      => $this->tag->id,
    ]);

    $response = $this->actingAs($this->admin)->postJson('/api/question-tags', [
        'question_id' => $this->question->id,
        'tag_id'      => $this->tag->id,
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('tag_id');
});

it('cannot update a question tag to a duplicate tag for the same question', function () {
    $qt = QuestionTag::factory()->create([
        'question_id' => $this->question->id,
        'tag_id'      => $this->tag->id,
    ]);

    $otherTag = Tag::factory()->create();

    // create another pivot with the same question and otherTag
    QuestionTag::factory()->create([
        'question_id' => $this->question->id,
        'tag_id'      => $otherTag->id,
    ]);

    // try to update $qt to use the tag that is already taken ($otherTag)
    $response = $this->actingAs($this->admin)->putJson('/api/question-tags/'.$qt->id, [
        'question_id' => $this->question->id,
        'tag_id'      => $otherTag->id,
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('tag_id');
});

it('allows updating a question tag to its own current values', function () {
    $qt = QuestionTag::factory()->create([
        'question_id' => $this->question->id,
        'tag_id'      => $this->tag->id,
    ]);

    $response = $this->actingAs($this->admin)->putJson('/api/question-tags/'.$qt->id, [
        'question_id' => $this->question->id,
        'tag_id'      => $this->tag->id,
    ]);

    $response->assertStatus(200);
});

// ---------- GUEST ----------

it('cannot list question tags as guest', function () {
    QuestionTag::factory()->create([
        'question_id' => $this->question->id,
        'tag_id'      => $this->tag->id,
    ]);

    $response = $this->getJson('/api/question-tags');

    $response->assertStatus(401);
});

it('cannot create a question tag as guest', function () {
    $response = $this->postJson('/api/question-tags', [
        'question_id' => $this->question->id,
        'tag_id'      => $this->tag->id,
    ]);

    $response->assertStatus(401);
});

it('cannot update a question tag as guest', function () {
    $qt = QuestionTag::factory()->create([
        'question_id' => $this->question->id,
        'tag_id'      => $this->tag->id,
    ]);

    $response = $this->putJson('/api/question-tags/'.$qt->id, [
        'question_id' => $this->question->id,
        'tag_id'      => $this->tag->id,
    ]);

    $response->assertStatus(401);
});

it('cannot delete a question tag as guest', function () {
    $qt = QuestionTag::factory()->create([
        'question_id' => $this->question->id,
        'tag_id'      => $this->tag->id,
    ]);

    $response = $this->deleteJson('/api/question-tags/'.$qt->id);

    $response->assertStatus(401);
});

// ---------- CASCADE ----------

it('cascades delete from question to pivot rows', function () {
    $tag = Tag::factory()->create();
    $question = Question::factory()->create();

    $question->tags()->attach($tag->id);

    $this->assertDatabaseHas('question_tag', [
        'tag_id' => $tag->id,
        'question_id' => $question->id,
    ]);

    $this->actingAs($this->admin)->deleteJson('/api/admin/questions/'.$question->id)
        ->assertStatus(200);

    $this->assertDatabaseMissing('question_tag', [
        'tag_id' => $tag->id,
        'question_id' => $question->id,
    ]);
});

it('cascades delete from tag to pivot rows', function () {
    $tag = Tag::factory()->create();
    $question = Question::factory()->create();

    $question->tags()->attach($tag->id);

    $this->assertDatabaseHas('question_tag', [
        'tag_id' => $tag->id,
        'question_id' => $question->id,
    ]);

    $this->actingAs($this->admin)->deleteJson('/api/tags/'.$tag->id)
        ->assertStatus(200);

    $this->assertDatabaseMissing('question_tag', [
        'tag_id' => $tag->id,
        'question_id' => $question->id,
    ]);
});
