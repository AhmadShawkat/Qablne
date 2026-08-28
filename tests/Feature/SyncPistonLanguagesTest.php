<?php

use App\Models\Language;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

it('synchronizes only the latest installed version of each selectable Piston language', function () {
    $oldPython = Language::factory()->create([
        'piston_language' => 'python',
        'display_name' => 'Python',
        'version' => '3.9.0',
        'source_file_name' => 'main.py',
        'is_active' => true,
    ]);
    $removedLanguage = Language::factory()->create([
        'piston_language' => 'removed',
        'display_name' => 'Removed',
        'version' => '1.0.0',
        'source_file_name' => 'main.txt',
        'is_active' => true,
    ]);

    Http::fake([
        '*/api/v2/runtimes' => Http::response([
            ['language' => 'python', 'version' => '3.9.0', 'aliases' => ['py']],
            ['language' => 'python', 'version' => '3.12.0', 'aliases' => ['py']],
            ['language' => 'javascript', 'version' => '18.15.0', 'aliases' => ['js']],
            ['language' => 'javascript', 'version' => '20.11.1', 'aliases' => ['js']],
            ['language' => 'sqlite3', 'version' => '3.36.0', 'aliases' => ['sql']],
        ]),
    ]);

    $this->artisan('languages:sync')
        ->expectsOutput('Synchronized 2 latest Piston languages.')
        ->assertSuccessful();

    $this->assertDatabaseHas('languages', [
        'piston_language' => 'python',
        'display_name' => 'Python',
        'version' => '3.12.0',
        'source_file_name' => 'main.py',
        'is_active' => true,
    ]);
    $this->assertDatabaseHas('languages', [
        'piston_language' => 'javascript',
        'display_name' => 'JavaScript',
        'version' => '20.11.1',
        'source_file_name' => 'index.js',
        'is_active' => true,
    ]);
    $this->assertDatabaseMissing('languages', [
        'piston_language' => 'sqlite3',
    ]);

    expect($oldPython->refresh()->is_active)->toBeFalse()
        ->and($removedLanguage->refresh()->is_active)->toBeFalse();
});

it('does not change languages when Piston returns no selectable runtimes', function () {
    $language = Language::factory()->create(['is_active' => true]);

    Http::fake([
        '*/api/v2/runtimes' => Http::response([]),
    ]);

    $this->artisan('languages:sync')
        ->expectsOutput('Piston returned no selectable language runtimes; no database changes were made.')
        ->assertFailed();

    expect($language->refresh()->is_active)->toBeTrue();
});
