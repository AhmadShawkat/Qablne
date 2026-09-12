<?php

use App\Enums\SubmissionStatus;
use App\Models\Language;
use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserSolvedQuestion;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->viewer = User::factory()->create(['name' => 'viewer']);
    $this->other = User::factory()->create(['name' => 'ada_solver']);
    $this->python = Language::factory()->create([
        'piston_language' => 'python',
        'display_name' => 'Python',
    ]);
    $this->cpp = Language::factory()->create([
        'piston_language' => 'cpp',
        'display_name' => 'C++',
    ]);
    $this->cp = Question::factory()->create(['title' => 'Pair Sum']);
    $this->oop = Question::factory()->oop()->create(['title' => 'Design Cache']);
    $this->sql = Question::factory()->sql()->create(['title' => 'Active Accounts']);

    $this->cpSubmission = Submission::factory()->create([
        'user_id' => $this->other->id,
        'question_id' => $this->cp->id,
        'language_id' => $this->python->id,
        'status' => SubmissionStatus::Accepted,
        'source_code' => 'SECRET CP',
        'created_at' => '2026-09-10 12:00:00',
    ]);
    $this->oopSubmission = Submission::factory()->create([
        'user_id' => $this->viewer->id,
        'question_id' => $this->oop->id,
        'language_id' => $this->cpp->id,
        'status' => SubmissionStatus::WrongAnswer,
        'source_code' => 'MY OOP CODE',
        'created_at' => '2026-09-11 12:00:00',
    ]);
    $this->sqlSubmission = Submission::factory()->create([
        'user_id' => $this->other->id,
        'question_id' => $this->sql->id,
        'language_id' => null,
        'status' => SubmissionStatus::RuntimeError,
        'created_at' => '2026-09-12 12:00:00',
    ]);
});

it('lists submissions across CP, OOP, and SQL with problem, user, and language metadata', function () {
    $this->actingAs($this->viewer)
        ->getJson('/api/submissions')
        ->assertOk()
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('data.0.question.type', 'sql')
        ->assertJsonPath('data.0.language', null)
        ->assertJsonPath('data.1.question.title', 'Design Cache')
        ->assertJsonPath('data.1.language.value', 'cpp')
        ->assertJsonPath('data.2.user.name', 'ada_solver');
});

it('filters the global feed by search, problem, type, status, language, account, mine, and date', function () {
    $requests = [
        '/api/submissions?search=Pair' => $this->cpSubmission->id,
        "/api/submissions?question_id={$this->oop->id}" => $this->oopSubmission->id,
        '/api/submissions?type=sql' => $this->sqlSubmission->id,
        '/api/submissions?status=accepted' => $this->cpSubmission->id,
        '/api/submissions?language=cpp' => $this->oopSubmission->id,
        "/api/submissions?user_id={$this->other->id}&date_to=2026-09-10" => $this->cpSubmission->id,
        '/api/submissions?mine=true&date_from=2026-09-11' => $this->oopSubmission->id,
        '/api/submissions?search=ada_solver&type=cp' => $this->cpSubmission->id,
    ];

    foreach ($requests as $url => $expectedId) {
        $this->actingAs($this->viewer)
            ->getJson($url)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $expectedId);
    }

    $this->actingAs($this->viewer)
        ->getJson('/api/submissions?search=nonexistent_handle')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('hides private-question submissions and preserves source visibility rules', function () {
    $private = Question::factory()->private()->authoredBy($this->other)->create();
    Submission::factory()->create([
        'user_id' => $this->other->id,
        'question_id' => $private->id,
        'language_id' => $this->python->id,
    ]);

    $this->actingAs($this->viewer)
        ->getJson('/api/submissions')
        ->assertOk()
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('data.1.can_view_source', true)
        ->assertJsonPath('data.1.source_code', 'MY OOP CODE')
        ->assertJsonPath('data.2.can_view_source', false)
        ->assertJsonMissingPath('data.2.source_code');

    UserSolvedQuestion::factory()->create([
        'user_id' => $this->viewer->id,
        'question_id' => $this->cp->id,
    ]);

    $this->actingAs($this->viewer)
        ->getJson("/api/submissions?question_id={$this->cp->id}")
        ->assertOk()
        ->assertJsonPath('data.0.can_view_source', true)
        ->assertJsonPath('data.0.source_code', 'SECRET CP');
});

it('requires authentication and rejects invalid global filters', function () {
    $this->getJson('/api/submissions')->assertUnauthorized();

    $this->actingAs($this->viewer)
        ->getJson('/api/submissions?type=essay&status=nope&language=missing&mine=maybe&date_from=11-09-2026&date_to=2026-09-01')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['type', 'status', 'language', 'mine', 'date_from', 'date_to']);
});
