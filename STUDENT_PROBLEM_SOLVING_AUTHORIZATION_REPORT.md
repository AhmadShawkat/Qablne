# Student Problem-Solving Authorization Contract Report

Date: 2026-08-29

Branch: `Qablne/student-problem-authorization`

Backend baseline: `252948a`

## Executive summary

The backend now applies the approved cumulative role hierarchy to the complete
CP problem-solving flow. The stored authentication roles remain `user`,
`provider`, and `admin`; student is a product persona, not a fourth role.

All three authenticated roles can browse questions, view question details,
create CP submissions, poll submissions allowed by the ownership policy, list
only their own per-question submission history, and retrieve only their own
solved-question progress. Administrative question management remains
admin-only.

The implementation is intentionally small. No endpoint, service, policy,
request, resource, model, migration, dependency, or grading abstraction was
added. Existing submission creation, validation, resource serialization,
grading, and solved-progress behavior was reused.

## Exact files changed for this authorization slice

- `app/Policies/SubmissionPolicy.php`
- `app/Http/Controllers/Api/SubmissionController.php`
- `routes/api.php`
- `tests/Feature/SubmissionTest.php`
- `tests/Feature/SubmissionGradingTest.php`
- `tests/Feature/QuestionTest.php`
- `Qablne.md`
- `.gitignore` (explicit exception for this named report)
- `STUDENT_PROBLEM_SOLVING_AUTHORIZATION_REPORT.md`

The working tree already contained separate uncommitted question-authoring and
submission-resource work before this slice began. Those changes were preserved.
In particular, the existing `SubmissionResource` implementation and its use in
`SubmissionController` were retained rather than duplicated.

## Policy behavior before and after

### `SubmissionPolicy::create`

Before:

```php
return $user->isRegular();
```

This allowed `user` and returned HTTP 403 for `provider` and `admin`.

After:

```php
return true;
```

The submission routes remain behind `auth:sanctum`, so the policy is reached
only for an authenticated account. The three stored roles can now create a CP
submission. `SubmissionService::create()` continues assigning `auth()->id()` as
the submission `user_id`.

### `SubmissionPolicy::viewAnyForQuestion`

Before:

```php
return $user->isRegular();
```

This allowed only `user` accounts to use per-question history.

After:

```php
return true;
```

All authenticated roles can enter the endpoint. The controller still applies:

```php
->where('user_id', $user->id)
```

Consequently provider and admin history requests do not expose submissions from
another account. History ordering now uses `created_at DESC, id DESC` so
pagination is deterministic when submissions share a timestamp.

### `SubmissionPolicy::view`

This policy was already correct and was not changed:

```php
return $user->isAdmin() || $user->id === $submission->user_id;
```

Users and providers can poll their own submissions, non-admin accounts cannot
poll another account's submission, and admins can inspect any individual
submission.

### `QuestionPolicy`

Question authorization was already correct and was not changed:

- `viewAny` allows every authenticated account.
- `view` allows every authenticated account.
- `create`, `update`, and `delete` require `isAdmin()`.

The `GET /api/questions`, `GET /api/questions/{question}`, and
`GET /api/questions/solved` routes all remain protected by `auth:sanctum`.
The solved endpoint queries the authenticated user's `solvedQuestions`
relationship, so each role receives its own progress only.

## Final authorization matrix

| Operation | `user` | `provider` | `admin` | Unauthenticated |
|---|---:|---:|---:|---:|
| Browse question library | 200 | 200 | 200 | 401 |
| View question details | 200 | 200 | 200 | 401 |
| View own solved questions | 200 | 200 | 200 | 401 |
| Create valid CP submission | 201 | 201 | 201 | 401 |
| List own per-question history | 200 | 200 | 200 | 401 |
| View own individual submission | 200 | 200 | 200 | 401 |
| View another account's individual submission | 403 | 403 | 200 | 401 |
| Create/update/delete questions | 403 | 403 | Allowed | 401 |
| Submit inactive or unassigned language | 422 | 422 | 422 | 401 |
| Submit OOP or SQL question | 422 | 422 | 422 | 401 |

An admin's history endpoint remains self-scoped even though an admin can inspect
another individual submission by ID. This distinction preserves the existing
student-facing history contract.

## Submission request and response contracts

The creation request remains:

```json
{
  "language_id": 1,
  "source_code": "print(input())"
}
```

`piston_language` is not accepted in place of `language_id`. Existing validation
still requires an integer, active language attached to the selected question and
a string `source_code`. Only CP questions can be submitted.

Creation, individual polling, and history continue to use the dedicated
`SubmissionResource`. Its stable fields are:

```text
id, question_id, language_id, source_code, status, time_ms,
memory_kb, stderr, created_at
```

History continues to use the shared paginator envelope with `current_page`,
`per_page`, `total`, `last_page`, `from`, and `to`. Hidden test-case input,
expected output, failed test-case metadata, driver code, schema configuration,
and judge harnesses are not serialized.

## Grading and solved progress

No grading implementation change was necessary. The existing role-independent
flow already:

1. creates a `pending` submission for `auth()->id()`;
2. dispatches `GradingJob`;
3. transitions the submission to `running`;
4. records the final verdict, metrics, and safe stderr where applicable; and
5. calls `UserSolvedQuestion::firstOrCreate()` with the submission's `user_id`
   and `question_id` after acceptance.

Focused tests prove accepted submissions record progress for `user`, `provider`,
and `admin` under that same account ID. A repeated accepted submission leaves
one solved row and preserves the first accepted submission reference. Wrong
answers, compile errors, runtime errors, timeouts, memory-limit errors, and a
permanently failed grading job do not create solved progress.

## Test coverage added or updated

### Submission creation

- Valid CP creation for `user`, `provider`, and `admin`.
- Correct authenticated `user_id` assignment.
- `GradingJob` dispatch for every successful role.
- HTTP 401 for unauthenticated creation.
- Required-field and `language_id` contract preservation.
- Inactive and question-unassigned language rejection for every role.
- OOP and SQL rejection for every role.

### Submission history and individual polling

- Self-only paginated history for all three roles.
- Cross-account history isolation.
- Stable `SubmissionResource` fields and shared pagination metadata.
- User/provider ownership and cross-account HTTP 403 behavior.
- Admin access to any individual submission.
- HTTP 401 for unauthenticated history and polling.

### Question and progress authorization

- Library, detail, and solved-list access for all three roles.
- Solved-list isolation between accounts.
- HTTP 401 for unauthenticated library, detail, and solved-list requests.
- Provider and user denial for admin question management.
- Accepted progress for all three roles and idempotent repeated solves.
- No progress for unsuccessful or failed grading outcomes.

## Verification commands and results

### Scoped formatter and syntax checks

```powershell
vendor\bin\pint app\Policies\SubmissionPolicy.php tests\Feature\SubmissionTest.php tests\Feature\SubmissionGradingTest.php tests\Feature\QuestionTest.php
php -l app\Policies\SubmissionPolicy.php
php -l app\Http\Controllers\Api\SubmissionController.php
php -l routes\api.php
php -l tests\Feature\SubmissionTest.php
php -l tests\Feature\SubmissionGradingTest.php
php -l tests\Feature\QuestionTest.php
```

Result: Pint passed and every listed PHP file reported no syntax errors.

The final scoped `vendor\bin\pint --test ...` check also passed.

### Required focused feature suite

```powershell
php artisan test tests\Feature\SubmissionTest.php tests\Feature\SubmissionGradingTest.php tests\Feature\QuestionTest.php tests\Feature\QuestionLibraryTest.php tests\Feature\QuestionLanguageTest.php
```

Result: **93 passed, 442 assertions**.

### Full backend suite

```powershell
php artisan test
```

Result: **372 tests, 371 passed, 1 failed, 1492 assertions**.

The one failure is unrelated and existed outside this authorization slice:
`tests/Feature/TagTest.php` expects HTTP 200 from the nonexistent singular route
`/api/tag/{id}`, while the registered route is `/api/tags/{id}`. The request
therefore returns HTTP 404. Neither the tag test nor the tag routes were changed.

### Additional verification

- `git diff --check`: passed.
- Route inspection confirmed all five question/submission routes and the
  individual submission route remain registered.
- No real Piston network request was made; grading integration tests use Laravel
  HTTP fakes.
- Tests used the configured in-memory SQLite database. No persistent database
  migration was run.

## Remaining limitations

There is no authorization limitation preventing the frontend from exposing the
complete CP editor, submission polling, per-question history, and solved progress
to `user`, `provider`, and `admin` accounts.

Runtime grading still requires a configured self-hosted Piston service and a
running Laravel queue worker. OOP and SQL submission/grading remain deliberately
unsupported and return HTTP 422; those strategies are outside this task.

## Other possible cumulative-hierarchy conflicts observed

No unrelated authorization was broadened. The following existing appointment
behavior may need a separate product decision:

- `AppointmentPolicy::create()` uses `isRegular()`, so providers and admins cannot
  book an appointment as the student/customer persona.
- `AppointmentService::getForUser()` shows a provider only provider-owned
  appointments rather than also including appointments booked by that same user
  account as a student.

Provider onboarding policies also contain role-specific lifecycle checks such as
`ProviderPolicy::createOwn()` requiring a regular user. Those may be intentional
because an existing provider should not create a second provider profile, so they
were not classified as defects or changed here.

## Repository state

- Work is on `Qablne/student-problem-authorization`.
- The completed working tree was committed and pushed after explicit user
  authorization.
- No pull request was opened.
- No frontend file was changed.
- No dependency was added.
- The unrelated `toArray())` and `toJson()` parse-error artifacts were preserved
  locally and excluded from the commit.
