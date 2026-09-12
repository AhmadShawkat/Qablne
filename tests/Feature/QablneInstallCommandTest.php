<?php

use App\Models\ContestSubmission;
use App\Models\Question;
use App\Models\User;

beforeEach(function () {
    $this->artisan('migrate:fresh', ['--force' => true])->assertSuccessful();
});

it('cancels fresh installation without deleting data when confirmation is declined', function () {
    $user = User::factory()->create();

    $this->artisan('qablne:install')
        ->expectsConfirmation('This will drop every database table and replace all data. Continue?', 'no')
        ->expectsOutput('Installation cancelled; the database was not changed.')
        ->assertFailed();

    expect(User::find($user->id))->not->toBeNull();
});

it('performs a guarded fresh installation and seeds all related tables', function () {
    User::factory()->create();

    $this->artisan('qablne:install')
        ->expectsConfirmation('This will drop every database table and replace all data. Continue?', 'yes')
        ->expectsOutputToContain('Qablne installed successfully.')
        ->assertSuccessful();

    expect(User::count())->toBe(13)
        ->and(Question::count())->toBe(7)
        ->and(ContestSubmission::count())->toBe(2);
});

it('blocks an unforced fresh installation in production', function () {
    $this->app['env'] = 'production';

    $this->artisan('qablne:install')
        ->expectsOutput('Qablne installation is blocked in production unless --force is supplied.')
        ->assertFailed();
});
