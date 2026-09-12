<?php

use App\Models\Appointment;
use App\Models\Coach;
use App\Models\CoachApplication;
use App\Models\Contest;
use App\Models\ContestParticipant;
use App\Models\ContestProblem;
use App\Models\ContestSubmission;
use App\Models\ContestTeam;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\Provider;
use App\Models\ProviderApplication;
use App\Models\ProviderReview;
use App\Models\Question;
use App\Models\Sheet;
use App\Models\Submission;
use App\Models\Tutorial;
use App\Models\User;
use App\Models\UserSolvedQuestion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('seeds a complete connected demo dataset', function () {
    $this->seed();

    expect(User::count())->toBe(13)
        ->and(Provider::count())->toBe(2)
        ->and(Coach::count())->toBe(2)
        ->and(ProviderApplication::count())->toBe(3)
        ->and(CoachApplication::count())->toBe(3)
        ->and(Question::count())->toBe(7)
        ->and(Tutorial::count())->toBe(7)
        ->and(Submission::count())->toBe(9)
        ->and(UserSolvedQuestion::count())->toBe(2)
        ->and(Appointment::count())->toBe(5)
        ->and(ProviderReview::count())->toBe(2)
        ->and(Group::count())->toBe(2)
        ->and(GroupMember::count())->toBe(3)
        ->and(Sheet::count())->toBe(3)
        ->and(Contest::count())->toBe(4)
        ->and(ContestProblem::count())->toBe(6)
        ->and(ContestParticipant::count())->toBe(3)
        ->and(ContestTeam::count())->toBe(1)
        ->and(ContestSubmission::count())->toBe(2);

    expect(Submission::query()->distinct()->pluck('status')->map->value->all())
        ->toContain(
            'pending', 'running', 'accepted', 'wrong_answer',
            'compile_error', 'runtime_error', 'tle', 'mle',
        );
    expect(Appointment::query()->distinct()->pluck('status')->map->value->all())
        ->toContain('pending', 'confirmed', 'cancelled', 'completed', 'no_show');

    $student = User::where('email', 'student@example.com')->firstOrFail();
    $providerCoach = User::where('email', 'provider.coach@example.com')->firstOrFail();

    expect(Hash::check('Password1!', $student->password))->toBeTrue()
        ->and($student->profile)->not->toBeNull()
        ->and($student->solvedQuestions)->not->toBeEmpty()
        ->and($providerCoach->provider)->not->toBeNull()
        ->and($providerCoach->coach)->not->toBeNull();

    $team = ContestTeam::where('name', 'Binary Brigade')->firstOrFail();
    expect($team->members)->toHaveCount(2)
        ->and((bool) $team->members->firstWhere('email', 'student2@example.com')->pivot->is_captain)->toBeTrue();
});
