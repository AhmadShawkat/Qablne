<?php

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->student = User::factory()->create(['role' => 'student']);
});

it('can list categories', function () {
    Category::factory()->count(3)->create();

    Sanctum::actingAs($this->student, ['*']);
    $response = $this->getJson('/api/category');

    $response->assertStatus(200)
        ->assertJsonCount(3, 'data');
});

it('can show a single category', function () {
    $category = Category::factory()->create();

    Sanctum::actingAs($this->student, ['*']);
    $response = $this->getJson("/api/category/{$category->id}");

    $response->assertStatus(200)
        ->assertJsonFragment(['name' => $category->name]);
});

it('admin can create a category', function () {
    $payload = ['name' => 'New Category'];

    Sanctum::actingAs($this->admin, ['*']);
    $response = $this->postJson('/api/category', $payload);

    $response->assertStatus(201)
        ->assertJsonFragment(['name' => 'New Category']);

    $this->assertDatabaseHas('categories', ['name' => 'New Category']);
});

it('student cannot create a category', function () {
    $payload = ['name' => 'Unauthorized Category'];

    Sanctum::actingAs($this->student, ['*']);
    $response = $this->postJson('/api/category', $payload);

    $response->assertStatus(403);
});

it('admin can update a category', function () {
    $category = Category::factory()->create();
    $payload = ['name' => 'Updated Name'];

    Sanctum::actingAs($this->admin, ['*']);
    $response = $this->putJson("/api/category/{$category->id}", $payload);

    $response->assertStatus(200)
        ->assertJsonFragment(['name' => 'Updated Name']);

    $this->assertDatabaseHas('categories', ['name' => 'Updated Name']);
});

it('student cannot update a category', function () {
    $category = Category::factory()->create();
    $payload = ['name' => 'Unauthorized Update'];

    Sanctum::actingAs($this->student, ['*']);
    $response = $this->putJson("/api/category/{$category->id}", $payload);

    $response->assertStatus(403);
});

it('admin can delete a category', function () {
    $category = Category::factory()->create();

    Sanctum::actingAs($this->admin, ['*']);
    $response = $this->deleteJson("/api/category/{$category->id}");

    $response->assertStatus(200);

    $this->assertDatabaseMissing('categories', ['id' => $category->id]);
});

it('student cannot delete a category', function () {
    $category = Category::factory()->create();

    Sanctum::actingAs($this->student, ['*']);
    $response = $this->deleteJson("/api/category/{$category->id}");

    $response->assertStatus(403);
});

it('requires name when creating a category', function () {
    Sanctum::actingAs($this->admin, ['*']);
    $response = $this->postJson('/api/category', []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('name');
});

it('requires name when updating a category', function () {
    $category = Category::factory()->create();

    Sanctum::actingAs($this->admin, ['*']);
    $response = $this->putJson("/api/category/{$category->id}", []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('name');
});
