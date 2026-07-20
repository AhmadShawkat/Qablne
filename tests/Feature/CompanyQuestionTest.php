<?php

use App\Models\Company;
use App\Models\CompanyQuestion;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);
//php artisan test --filter=CompanyQuestionTest
beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->user  = User::factory()->create(['role' => 'student']);
    $this->company = Company::factory()->create();
    $this->question = Question::factory()->create();
});

it('authenticated user can list company–question relations', function () {
    CompanyQuestion::factory(3)->create();
    $response = $this->actingAs($this->user)->getJson('/api/company-questions');
    $response->assertOk();
    $response->assertJsonCount(3, 'data');
});

it('authenticated user can view one relation', function () {
    $rel = CompanyQuestion::factory()->create();
    $response = $this->actingAs($this->user)->getJson("/api/company-questions/{$rel->id}");
    $response->assertOk();
    $response->assertJsonFragment(['company_id' => $rel->company_id]);
});

it('admin can create a relation', function () {
    $response = $this->actingAs($this->admin)->postJson('/api/company-questions', [
        'company_id'  => $this->company->id,
        'question_id' => $this->question->id,
    ]);
    $response->assertCreated();
    $this->assertDatabaseHas('company_question', [
        'company_id'  => $this->company->id,
        'question_id' => $this->question->id,
    ]);
});

it('non‑admin cannot create a relation', function () {
    $response = $this->actingAs($this->user)->postJson('/api/company-questions', [
        'company_id'  => $this->company->id,
        'question_id' => $this->question->id,
    ]);
    $response->assertForbidden();
});

it('admin can update a relation', function () {
    $rel = CompanyQuestion::factory()->create();
    $otherCompany = Company::factory()->create();
    $response = $this->actingAs($this->admin)->putJson("/api/company-questions/{$rel->id}", [
        'company_id'  => $otherCompany->id,
        'question_id' => $rel->question_id,
    ]);
    $response->assertOk();
    $this->assertDatabaseHas('company_question', [
        'company_id'  => $otherCompany->id,
        'question_id' => $rel->question_id,
    ]);
});

it('non‑admin cannot update a relation', function () {
    $rel = CompanyQuestion::factory()->create();
    $response = $this->actingAs($this->user)->putJson("/api/company-questions/{$rel->id}", [
        'company_id'  => $this->company->id,
        'question_id' => $this->question->id,
    ]);
    $response->assertForbidden();
});

it('admin can delete a relation', function () {
    $rel = CompanyQuestion::factory()->create();
    $response = $this->actingAs($this->admin)->deleteJson("/api/company-questions/{$rel->id}");
    $response->assertOk();
    $this->assertDatabaseMissing('company_question', ['id' => $rel->id]);
});

it('non‑admin cannot delete a relation', function () {
    $rel = CompanyQuestion::factory()->create();
    $response = $this->actingAs($this->user)->deleteJson("/api/company-questions/{$rel->id}");
    $response->assertForbidden();
});

it('validates required fields', function () {
    $response = $this->actingAs($this->admin)->postJson('/api/company-questions', []);
    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['company_id', 'question_id']);
});

it('validates unique combination', function () {
    CompanyQuestion::factory()->create([
        'company_id'  => $this->company->id,
        'question_id' => $this->question->id,
    ]);
    $response = $this->actingAs($this->admin)->postJson('/api/company-questions', [
        'company_id'  => $this->company->id,
        'question_id' => $this->question->id,
    ]);
    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['company_id']);
});
