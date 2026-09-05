<?php

use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function schemaSqlQuestion(string $schema): Question
{
    return Question::factory()->sql()->create(['schema_sql' => $schema]);
}

it('exposes a structured schema (tables, columns/types, sample rows) for SQL questions', function () {
    $question = schemaSqlQuestion(
        'CREATE TABLE orders (id INTEGER, customer TEXT, amount INTEGER);'
        ."INSERT INTO orders VALUES (1,'Ada',50),(2,'Lin',80);"
    );

    $this->actingAs(User::factory()->create())
        ->getJson("/api/questions/{$question->id}")
        ->assertOk()
        ->assertJsonPath('data.schema.tables.0.name', 'orders')
        ->assertJsonCount(3, 'data.schema.tables.0.columns')
        ->assertJsonPath('data.schema.tables.0.columns.0.name', 'id')
        ->assertJsonPath('data.schema.tables.0.columns.0.type', 'INTEGER')
        ->assertJsonPath('data.schema.tables.0.columns.1.name', 'customer')
        ->assertJsonPath('data.schema.tables.0.columns.1.type', 'TEXT')
        ->assertJsonPath('data.schema.tables.0.row_count', 2)
        ->assertJsonPath('data.schema.tables.0.preview_count', 2)
        ->assertJsonCount(2, 'data.schema.tables.0.rows')
        ->assertJsonPath('data.schema.tables.0.rows.0.customer', 'Ada');
});

it('lists multiple tables in CREATE order', function () {
    $question = schemaSqlQuestion(
        'CREATE TABLE authors (id INTEGER, name TEXT);'
        .'CREATE TABLE books (id INTEGER, author_id INTEGER);'
    );

    $this->actingAs(User::factory()->create())
        ->getJson("/api/questions/{$question->id}")
        ->assertOk()
        ->assertJsonPath('data.schema.tables.0.name', 'authors')
        ->assertJsonPath('data.schema.tables.1.name', 'books');
});

it('caps the row preview at the configured limit but reports the true row_count', function () {
    config(['questions.schema_preview_rows' => 2]);

    $question = schemaSqlQuestion(
        'CREATE TABLE nums (n INTEGER);'
        .'INSERT INTO nums VALUES (1),(2),(3),(4),(5);'
    );

    $this->actingAs(User::factory()->create())
        ->getJson("/api/questions/{$question->id}")
        ->assertOk()
        ->assertJsonPath('data.schema.tables.0.row_count', 5)
        ->assertJsonPath('data.schema.tables.0.preview_count', 2)
        ->assertJsonCount(2, 'data.schema.tables.0.rows');
});

it('returns a null schema for non-SQL questions', function () {
    $question = Question::factory()->create(); // default cp

    $this->actingAs(User::factory()->create())
        ->getJson("/api/questions/{$question->id}")
        ->assertOk()
        ->assertJsonPath('data.schema', null);
});
