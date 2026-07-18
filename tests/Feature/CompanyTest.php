<?php

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

//php artisan test --filter=CompanyTest

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => UserRole::Admin->value]);
    $this->student = User::factory()->create(['role' => UserRole::Student->value]);
});

// ---------- LIST ----------

it('can list companies as student', function () {
    Company::factory()->count(3)->create();

    $response = $this->actingAs($this->student)->getJson('/api/companies');

    $response->assertStatus(200)
        ->assertJsonCount(3, 'data');
});

it('can list companies as admin', function () {
    Company::factory()->count(3)->create();

    $response = $this->actingAs($this->admin)->getJson('/api/companies');

    $response->assertStatus(200)
        ->assertJsonCount(3, 'data');
});

// ---------- SHOW ----------

it('can show a company as student', function () {
    $company = Company::factory()->create();

    $response = $this->actingAs($this->student)->getJson('/api/companies/'.$company->id);

    $response->assertStatus(200)
        ->assertJsonPath('data.id', $company->id);
});

it('can show a company as admin', function () {
    $company = Company::factory()->create();

    $response = $this->actingAs($this->admin)->getJson('/api/companies/'.$company->id);

    $response->assertStatus(200)
        ->assertJsonPath('data.id', $company->id);
});

// ---------- CREATE ----------

it('can create a company as admin', function () {
    $response = $this->actingAs($this->admin)->postJson('/api/companies', [
        'name' => 'New Company',
        'website' => 'https://example.com',
        'logo_path' => 'logos/example.png',
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.name', 'New Company');

    $this->assertDatabaseHas('companies', ['name' => 'New Company']);
});

it('cannot create a company as student', function () {
    $response = $this->actingAs($this->student)->postJson('/api/companies', [
        'name' => 'Student Company',
    ]);

    $response->assertStatus(403);
});

// ---------- UPDATE ----------

it('can update a company as admin', function () {
    $company = Company::factory()->create();

    $response = $this->actingAs($this->admin)->putJson('/api/companies/'.$company->id, [
        'name' => 'Updated Company',
        'website' => 'https://updated.com',
        'logo_path' => 'logos/updated.png',
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('data.name', 'Updated Company');

    $this->assertDatabaseHas('companies', ['name' => 'Updated Company']);
});

it('cannot update a company as student', function () {
    $company = Company::factory()->create();

    $response = $this->actingAs($this->student)->putJson('/api/companies/'.$company->id, [
        'name' => 'Student Update',
    ]);

    $response->assertStatus(403);
});

// ---------- DELETE ----------

it('can delete a company as admin', function () {
    $company = Company::factory()->create();

    $response = $this->actingAs($this->admin)->deleteJson('/api/companies/'.$company->id);

    $response->assertStatus(200);

    $this->assertDatabaseMissing('companies', ['id' => $company->id]);
});

it('cannot delete a company as student', function () {
    $company = Company::factory()->create();

    $response = $this->actingAs($this->student)->deleteJson('/api/companies/'.$company->id);

    $response->assertStatus(403);
});

// ---------- VALIDATION ----------

it('cannot create a company with empty name', function () {
    $response = $this->actingAs($this->admin)->postJson('/api/companies', [
        'name' => '',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('name');
});

it('cannot create a company with duplicate name', function () {
    Company::factory()->create(['name' => 'TechCorp']);

    $response = $this->actingAs($this->admin)->postJson('/api/companies', [
        'name' => 'TechCorp',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('name');
});

it('cannot update a company to an empty name', function () {
    $company = Company::factory()->create();

    $response = $this->actingAs($this->admin)->putJson('/api/companies/'.$company->id, [
        'name' => '',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('name');
});

it('cannot update a company to a name that already exists on another company', function () {
    $existing = Company::factory()->create(['name' => 'Alpha']);
    $company = Company::factory()->create(['name' => 'Beta']);

    $response = $this->actingAs($this->admin)->putJson('/api/companies/'.$company->id, [
        'name' => 'Alpha',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('name');
});

it('allows updating a company to its own current name', function () {
    $company = Company::factory()->create(['name' => 'Gamma']);

    $response = $this->actingAs($this->admin)->putJson('/api/companies/'.$company->id, [
        'name' => 'Gamma',
    ]);

    $response->assertStatus(200);
});

it('cannot create a company with invalid website', function () {
    $response = $this->actingAs($this->admin)->postJson('/api/companies', [
        'name' => 'Bad URL',
        'website' => 'not-a-url',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('website');
});

it('cannot create a company with website exceeding max length', function () {
    $longUrl = 'https://' . str_repeat('a', 500) . '.com';

    $response = $this->actingAs($this->admin)->postJson('/api/companies', [
        'name' => 'Long URL',
        'website' => $longUrl,
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('website');
});

it('cannot create a company with logo_path exceeding max length', function () {
    $longPath = str_repeat('a', 501);

    $response = $this->actingAs($this->admin)->postJson('/api/companies', [
        'name' => 'Long Logo',
        'logo_path' => $longPath,
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('logo_path');
});

// ---------- GUEST ----------

it('cannot list companies as guest', function () {
    Company::factory()->count(3)->create();

    $response = $this->getJson('/api/companies');

    $response->assertStatus(401);
});

it('cannot create a company as guest', function () {
    $response = $this->postJson('/api/companies', ['name' => 'Guest Company']);

    $response->assertStatus(401);
});

it('cannot update a company as guest', function () {
    $company = Company::factory()->create();

    $response = $this->putJson('/api/companies/'.$company->id, ['name' => 'Guest Update']);

    $response->assertStatus(401);
});

it('cannot delete a company as guest', function () {
    $company = Company::factory()->create();

    $response = $this->deleteJson('/api/companies/'.$company->id);

    $response->assertStatus(401);
});

// ---------- CASCADE ----------

//TODO when i create a Question Factory
it('cascades delete to company_question pivot rows', function () {
    $company = Company::factory()->create();
    $question = \App\Models\Question::factory()->create();

    $question->companies()->attach($company->id); // adjust to your actual relation/pivot method

    $this->assertDatabaseHas('company_question', [
        'company_id' => $company->id,
        'question_id' => $question->id,
    ]);

    $this->actingAs($this->admin)->deleteJson('/api/companies/'.$company->id)
        ->assertStatus(200);

    $this->assertDatabaseMissing('company_question', [
        'company_id' => $company->id,
        'question_id' => $question->id,
    ]);
});
