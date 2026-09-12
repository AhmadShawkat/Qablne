<?php

use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CoachApplicationController;
use App\Http\Controllers\Api\CoachController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\CompanyQuestionController;
use App\Http\Controllers\Api\ContestController;
use App\Http\Controllers\Api\ContestProblemController;
use App\Http\Controllers\Api\ContestSubmissionController;
use App\Http\Controllers\Api\ContestTeamController;
use App\Http\Controllers\Api\CountryController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\GroupController;
use App\Http\Controllers\Api\LanguageController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ProviderApplicationController;
use App\Http\Controllers\Api\ProviderController;
use App\Http\Controllers\Api\QuestionController;
use App\Http\Controllers\Api\QuestionTagController;
use App\Http\Controllers\Api\SheetController;
use App\Http\Controllers\Api\SubmissionController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\Api\TestCaseController;
use App\Http\Controllers\Api\TutorialController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\UserLookupController;
use App\Http\Controllers\Api\UserSolvedQuestionController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', function () {
    return response()->json(['message' => 'TechHire API is running.']);
});

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

Route::middleware('auth:sanctum')->prefix('categories')->group(function () {
    Route::get('', [CategoryController::class, 'index']);
    Route::get('{category}', [CategoryController::class, 'show']);
    Route::post('', [CategoryController::class, 'store']);
    Route::put('{category}', [CategoryController::class, 'update']);
    Route::delete('{category}', [CategoryController::class, 'destroy']);
});

Route::middleware('auth:sanctum')->prefix('tags')->group(function () {
    Route::get('', [TagController::class, 'index']);
    Route::get('{tag}', [TagController::class, 'show']);
    Route::post('', [TagController::class, 'store']);
    Route::put('{tag}', [TagController::class, 'update']);
    Route::delete('{tag}', [TagController::class, 'destroy']);
});

Route::middleware('auth:sanctum')->prefix('companies')->group(function () {
    Route::get('', [CompanyController::class, 'index']);
    Route::get('{company}', [CompanyController::class, 'show']);
    Route::post('', [CompanyController::class, 'store']);
    Route::put('{company}', [CompanyController::class, 'update']);
    Route::delete('{company}', [CompanyController::class, 'destroy']);
});

Route::middleware('auth:sanctum')->prefix('countries')->group(function () {
    Route::get('', [CountryController::class, 'index']);
    Route::post('', [CountryController::class, 'store']);
    Route::put('{country}', [CountryController::class, 'update']);
    Route::delete('{country}', [CountryController::class, 'destroy']);
});

Route::middleware('auth:sanctum')->get('/languages', [LanguageController::class, 'index']);

// ─── Dashboard (own progress; any authenticated role) ───────────────
Route::middleware('auth:sanctum')->get('/dashboard/progress', [DashboardController::class, 'progress']);
Route::middleware('auth:sanctum')->get('/dashboard/solved-questions', [DashboardController::class, 'solvedQuestions']);

Route::middleware('auth:sanctum')->prefix('profiles')->group(function () {
    Route::get('', [ProfileController::class, 'show']);
    Route::put('', [ProfileController::class, 'update']);
});

// Resolve a name handle to a public user stub (for "add by name" UIs).
Route::middleware('auth:sanctum')->get('/users/by-name/{name}', [UserLookupController::class, 'byName']);

// ─── Provider (public) routes ───────────────────────────────────────
Route::middleware('auth:sanctum')->prefix('providers')->group(function () {
    Route::get('', [ProviderController::class, 'index']);
    Route::get('{provider}', [ProviderController::class, 'show']);
    Route::get('{provider}/availability', [ProviderController::class, 'availabilityIndex']);
    Route::get('{provider}/reviews', [ProviderController::class, 'reviewIndex']);
    Route::post('{provider}/reviews', [ProviderController::class, 'reviewStore']);
    Route::delete('{provider}/reviews', [ProviderController::class, 'reviewDestroy']);
});

// ─── Provider (own profile) routes ──────────────────────────────────
Route::middleware('auth:sanctum')->prefix('provider')->group(function () {
    Route::put('profile', [ProviderController::class, 'updateProfile']);
    Route::get('profile', [ProviderController::class, 'getProfile']);
    // Becoming a provider is application + admin approval; there is no instant
    // self-onboarding. See the admin provider-applications routes below.
    Route::post('applications', [ProviderApplicationController::class, 'store']);
    Route::get('application', [ProviderApplicationController::class, 'showOwn']);
    Route::get('availability', [ProviderController::class, 'availabilityManageIndex']);
    Route::post('availability', [ProviderController::class, 'availabilityStore']);
    Route::delete('availability/{availability}', [ProviderController::class, 'availabilityDestroy']);
});

// ─── Coach (own profile + application) routes ───────────────────────
Route::middleware('auth:sanctum')->prefix('coach')->group(function () {
    Route::get('profile', [CoachController::class, 'getProfile']);
    Route::put('profile', [CoachController::class, 'updateProfile']);
    // Becoming a coach is application + admin approval (an additive capability;
    // it does not change the user's role). See the admin coach-applications routes.
    Route::post('applications', [CoachApplicationController::class, 'store']);
    Route::get('application', [CoachApplicationController::class, 'showOwn']);
    // Authoring dashboard: the coach's own questions (all visibilities).
    Route::get('questions', [QuestionController::class, 'mine']);
});

// ─── Questions (public / authenticated) ────────────────────────────
Route::middleware('auth:sanctum')->prefix('questions')->group(function () {
    Route::get('', [QuestionController::class, 'index']);
    Route::get('solved', [QuestionController::class, 'solved']);
    Route::get('suggestions', [QuestionController::class, 'suggestions']);
    Route::get('{question}', [QuestionController::class, 'show']);

    // Authoring (admin or coach-owner; enforced by QuestionPolicy).
    Route::post('', [QuestionController::class, 'store']);
    Route::put('{question}', [QuestionController::class, 'update']);
    Route::delete('{question}', [QuestionController::class, 'destroy']);

    // Tutorial (editorial): one per question. Viewable by anyone who can view
    // the question; writable by admin or the question's author-coach.
    Route::get('{question}/tutorial', [TutorialController::class, 'show']);
    Route::post('{question}/tutorial', [TutorialController::class, 'store']);
    Route::put('{question}/tutorial', [TutorialController::class, 'update']);
    Route::delete('{question}/tutorial', [TutorialController::class, 'destroy']);
});

// ─── Sheets (curated problem lists) ─────────────────────────────────
Route::middleware('auth:sanctum')->prefix('sheets')->group(function () {
    Route::get('', [SheetController::class, 'index']);
    Route::get('{sheet}', [SheetController::class, 'show']);
    Route::post('', [SheetController::class, 'store']);           // coach + admin
    Route::put('{sheet}', [SheetController::class, 'update']);
    Route::delete('{sheet}', [SheetController::class, 'destroy']);
    Route::post('{sheet}/problems', [SheetController::class, 'addProblem']);
    Route::put('{sheet}/problems/order', [SheetController::class, 'reorder']);
    Route::delete('{sheet}/problems/{question}', [SheetController::class, 'removeProblem']);
});

// ─── Groups (Codeforces-style; container for sheets + contests) ──────
Route::middleware('auth:sanctum')->prefix('groups')->group(function () {
    Route::post('join/{token}', [GroupController::class, 'joinViaLink']);
    Route::get('', [GroupController::class, 'index']);
    Route::get('{group}', [GroupController::class, 'show']);
    Route::post('', [GroupController::class, 'store']);              // coach + admin
    Route::put('{group}', [GroupController::class, 'update']);
    Route::delete('{group}', [GroupController::class, 'destroy']);
    Route::get('{group}/invite-link', [GroupController::class, 'inviteLink']);
    Route::post('{group}/invitations', [GroupController::class, 'invite']);
    Route::get('{group}/members', [GroupController::class, 'members']);            // owner + admin
    Route::put('{group}/members/{member}/accept', [GroupController::class, 'acceptMember']);
    Route::put('{group}/members/{member}/reject', [GroupController::class, 'rejectMember']);
});

Route::middleware('auth:sanctum')->prefix('group-invitations')->group(function () {
    Route::get('', [GroupController::class, 'invitations']);
    Route::put('{invitation}/accept', [GroupController::class, 'acceptInvitation']);
    Route::put('{invitation}/decline', [GroupController::class, 'declineInvitation']);
});

// ─── Contests (ICPC) ────────────────────────────────────────────────
Route::middleware('auth:sanctum')->prefix('contests')->group(function () {
    Route::get('', [ContestController::class, 'index']);
    Route::get('{contest}', [ContestController::class, 'show']);
    Route::post('', [ContestController::class, 'store']);            // coach + admin
    Route::put('{contest}', [ContestController::class, 'update']);
    Route::delete('{contest}', [ContestController::class, 'destroy']);
    Route::post('{contest}/register', [ContestController::class, 'register']);
    Route::post('{contest}/teams', [ContestTeamController::class, 'store']);
    Route::post('{contest}/virtual/start', [ContestController::class, 'virtualStart']);
    Route::get('{contest}/standings', [ContestController::class, 'standings']);

    Route::get('{contest}/problems', [ContestProblemController::class, 'index']);
    Route::post('{contest}/problems', [ContestProblemController::class, 'store']);   // owner + admin
    Route::get('{contest}/problems/{alias}', [ContestProblemController::class, 'show']);
    Route::delete('{contest}/problems/{alias}', [ContestProblemController::class, 'destroy']);
    Route::post('{contest}/problems/{alias}/submissions', [ContestSubmissionController::class, 'store']);
});

// ─── Question Tags ──────────────────────────────────────────────────
Route::middleware('auth:sanctum')->prefix('question-tags')->group(function () {
    Route::get('', [QuestionTagController::class, 'index']);
    Route::get('{questionTag}', [QuestionTagController::class, 'show']);
    Route::post('', [QuestionTagController::class, 'store']);
    Route::put('{questionTag}', [QuestionTagController::class, 'update']);
    Route::delete('{questionTag}', [QuestionTagController::class, 'destroy']);
});

// ─── Company–Question pivot ─────────────────────────────────────────
Route::middleware('auth:sanctum')->prefix('company-questions')->group(function () {
    Route::get('', [CompanyQuestionController::class, 'index']);
    Route::get('{companyQuestion}', [CompanyQuestionController::class, 'show']);
    Route::post('', [CompanyQuestionController::class, 'store']);
    Route::put('{companyQuestion}', [CompanyQuestionController::class, 'update']);
    Route::delete('{companyQuestion}', [CompanyQuestionController::class, 'destroy']);
});

// ─── Admin routes ─────────────────────────────────────────────────
Route::middleware('auth:sanctum')->prefix('admin')->group(function () {
    // Users
    Route::post('/users', [UserController::class, 'store']);
    Route::get('/users', [UserController::class, 'index']);
    Route::get('/users/{user}', [UserController::class, 'show']);
    Route::put('/users/{user}', [UserController::class, 'update']);
    Route::delete('/users/{user}', [UserController::class, 'destroy']);
    Route::put('/users/{user}/status', [UserController::class, 'updateStatus']);
    Route::put('/users/{user}/role', [UserController::class, 'updateRole']);

    // Questions (admin only)
    Route::post('/questions', [QuestionController::class, 'store']);
    Route::put('/questions/{question}', [QuestionController::class, 'update']);
    Route::delete('/questions/{question}', [QuestionController::class, 'destroy']);

    // Test cases (admin only)
    Route::get('/questions/{question}/test-cases', [TestCaseController::class, 'index']);
    Route::post('/questions/{question}/test-cases', [TestCaseController::class, 'store']);
    Route::delete('/test-cases/{test_case}', [TestCaseController::class, 'destroy']);

    // Provider applications review
    Route::get('/provider-applications', [ProviderApplicationController::class, 'index']);
    Route::get('/provider-applications/{application}', [ProviderApplicationController::class, 'show']);
    Route::put('/provider-applications/{application}/approve', [ProviderApplicationController::class, 'approve']);
    Route::put('/provider-applications/{application}/reject', [ProviderApplicationController::class, 'reject']);

    // Coach applications review
    Route::get('/coach-applications', [CoachApplicationController::class, 'index']);
    Route::get('/coach-applications/{application}', [CoachApplicationController::class, 'show']);
    Route::put('/coach-applications/{application}/approve', [CoachApplicationController::class, 'approve']);
    Route::put('/coach-applications/{application}/reject', [CoachApplicationController::class, 'reject']);
});

// ─── User Solved Questions ─────────────────────────────────────────
Route::middleware('auth:sanctum')->prefix('user-solved-questions')->group(function () {
    Route::get('', [UserSolvedQuestionController::class, 'index']);
    Route::get('{userSolvedQuestion}', [UserSolvedQuestionController::class, 'show']);
    Route::post('', [UserSolvedQuestionController::class, 'store']);
    Route::put('{userSolvedQuestion}', [UserSolvedQuestionController::class, 'update']);
    Route::delete('{userSolvedQuestion}', [UserSolvedQuestionController::class, 'destroy']);
});

// ─── Submissions (authenticated users) ───────────────────────────────────
Route::middleware('auth:sanctum')->prefix('submissions')->group(function () {
    Route::get('', [SubmissionController::class, 'globalIndex']);
    Route::get('{submission}', [SubmissionController::class, 'show']);
});

// ─── Submissions per question (authenticated users) ──────────────────────
Route::middleware('auth:sanctum')->prefix('questions/{question}/submissions')->group(function () {
    Route::get('', [SubmissionController::class, 'index']);
    Route::post('', [SubmissionController::class, 'store']);
});

Route::middleware('auth:sanctum')->post(
    'questions/{question}/run',
    [SubmissionController::class, 'run']
);

// ─── Appointments ─────────────────────────────────────────────────
Route::middleware('auth:sanctum')->prefix('appointments')->group(function () {
    Route::get('', [AppointmentController::class, 'index']);
    Route::get('{appointment}', [AppointmentController::class, 'show']);
    Route::post('', [AppointmentController::class, 'store']);
    Route::put('{appointment}/confirm', [AppointmentController::class, 'confirm']);
    Route::put('{appointment}/cancel', [AppointmentController::class, 'cancel']);
    Route::put('{appointment}/complete', [AppointmentController::class, 'complete']);
    Route::put('{appointment}/payment', [AppointmentController::class, 'payment']);
    Route::put('{appointment}/no-show', [AppointmentController::class, 'noShow']);
});
