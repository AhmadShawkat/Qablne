<?php

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

//php artisan test --filter=CategoryTest
beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->student = User::factory()->create(['role' => 'student']);
});

it('can list categories', function () {
    Category::factory()->count(3)->create();

    $response = $this->actingAs($this->student)->getJson('/api/categories');

    $response->assertStatus(200)
        ->assertJsonCount(3, 'data');
});

it('can show a single category', function () {
    $category = Category::factory()->create();

    $response = $this->actingAs($this->student)->getJson("/api/categories/{$category->id}");

    $response->assertStatus(200)
        ->assertJsonFragment(['name' => $category->name]);
});

it('admin can create a category', function () {
    $payload = ['name' => 'New Category'];

    $response = $this->actingAs($this->admin)->postJson('/api/categories', $payload);

    $response->assertStatus(201)
        ->assertJsonFragment(['name' => 'New Category']);

    $this->assertDatabaseHas('categories', ['name' => 'New Category']);
});

it('student cannot create a category', function () {
    $payload = ['name' => 'Unauthorized Category'];

    $response = $this->actingAs($this->student)->postJson('/api/categories', $payload);

    $response->assertStatus(403);
});

it('admin can update a category', function () {
    $category = Category::factory()->create();
    $payload = ['name' => 'Updated Name'];

    $response = $this->actingAs($this->admin)->putJson("/api/categories/{$category->id}", $payload);

    $response->assertStatus(200)
        ->assertJsonFragment(['name' => 'Updated Name']);

    $this->assertDatabaseHas('categories', ['name' => 'Updated Name']);
});

it('student cannot update a category', function () {
    $category = Category::factory()->create();
    $payload = ['name' => 'Unauthorized Update'];

    $response = $this->actingAs($this->student)->putJson("/api/categories/{$category->id}", $payload);

    $response->assertStatus(403);
});

it('admin can delete a category', function () {
    $category = Category::factory()->create();

    $response = $this->actingAs($this->admin)->deleteJson("/api/categories/{$category->id}");

    $response->assertStatus(200);

    $this->assertDatabaseMissing('categories', ['id' => $category->id]);
});

it('student cannot delete a category', function () {
    $category = Category::factory()->create();

    $response = $this->actingAs($this->student)->deleteJson("/api/categories/{$category->id}");

    $response->assertStatus(403);
});

it('requires name when creating a category', function () {
    $response = $this->actingAs($this->admin)->postJson('/api/categories', []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('name');
});

it('requires name when updating a category', function () {
    $category = Category::factory()->create();

    $response = $this->actingAs($this->admin)->putJson("/api/categories/{$category->id}", []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('name');
});
