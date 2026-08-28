# Piston Submission Grading — Implementation Report

**Date:** 2026-08-28

**Branch:** `piston/setup`

**Commit/push:** Requested for `origin/piston/setup`

**New branch created:** No

## 1. Objective

Repair the incomplete Piston submission implementation without broad refactoring.
The completed slice supports asynchronous grading for CP questions, validates the
selected language against the question, records grading results, and preserves the
existing API response conventions.

OOP driver execution and SQL result-set grading are intentionally outside this
slice. The submission endpoint rejects those question types until their grading
strategies are implemented.

## 2. Problems found before the fix

- `SubmissionService.php` contained an incomplete `else if` and could not be parsed.
- `PistonController.php` was incomplete, had a syntax error, had no route, and
  duplicated the submission endpoint.
- `CreateSubmitRequest.php` was empty and unused.
- The submission controller returned a raw `Submission` model despite declaring a
  `JsonResponse` return type.
- Piston execution happened during the API request and inside a database transaction.
- `SubmissionService::execute()` declared one `TestCase` but received a collection.
- The grading code read `expected_result`, which belongs to SQL questions, instead of
  CP/OOP `expected_output`.
- The grading result was created inside a closure and then referenced outside its
  scope.
- Submission verdicts, metrics, stderr, and first-solve records were not persisted.
- Any existing language could be submitted, even when inactive or not enabled for
  the requested question.
- The Piston source filename was assembled from the language display name instead of
  using `languages.source_file_name`.
- Newly created submissions did not expose their database-default `pending` status
  until the model was refreshed.
- Newly added Arabic validation strings were outside the `validation` array and were
  corrupted.

## 3. Implemented changes

### `app/Http/Controllers/Api/SubmissionController.php`

- Restored the shared `created()` response envelope and HTTP `201` status.
- Creates the submission with status `pending`.
- Dispatches `GradingJob` instead of calling Piston during the request.
- Removed unused imports and the request-level database transaction.

The endpoint now performs only authorization, validated submission creation, queue
dispatch, and response generation.

### `app/Http/Requests/CreateSubmissionRequest.php`

- Replaced the old language string with `language_id` validation.
- Requires the language to exist and be active.
- Requires the language to be attached to the current question through
  `question_language`.
- Rejects OOP and SQL submissions because this grading slice implements CP only.
- Returns localized validation messages.

### `app/Jobs/GradingJob.php`

- Added a Laravel queued job for grading.
- Delegates domain behavior to `SubmissionService`.
- If the queue job permanently fails, marks unfinished submissions as
  `runtime_error` with a safe generic error rather than exposing infrastructure
  details.
- Does not overwrite an already finalized submission.

### `app/Services/PistonService.php`

- Uses the configured `PISTON_URL` base URL.
- Uses the language's exact `source_file_name`.
- Sends the language, version, source, stdin, CPU limits, wall-time limits, and memory
  limits expected by Piston's `/api/v2/execute` endpoint.
- Converts `memory_limit_mb` to bytes before sending it.
- Uses safe fallback limits when nullable question limits are absent.
- Applies an HTTP timeout based on the question time limit.
- Logs failed Piston responses internally and throws a generic exception without
  returning the Piston response body to students.

Reference: <https://github.com/engineer-man/piston#execute-endpoint>

### `app/Services/SubmissionService.php`

- Refreshes new submissions so the API response includes database defaults such as
  `pending`.
- Skips submissions that already have a final verdict.
- Prevents unsupported non-CP questions from entering the CP grader.
- Requires at least one configured test case.
- Changes the submission to `running` before execution.
- Executes test cases sequentially and stops at the first failure.
- Compares trimmed Piston stdout with `test_cases.expected_output`.
- Maps Piston results to:

| Piston/result condition | Submission verdict |
|---|---|
| Compile stage failure | `compile_error` |
| Run status `TO` | `tle` |
| Memory-limit signal/message | `mle` |
| Other non-zero/signal/run failure | `runtime_error` |
| Output mismatch | `wrong_answer` |
| Every test passes | `accepted` |

- Stores the first failed test-case ID where applicable.
- Stores maximum wall/CPU time and peak memory across executed test cases.
- Stores compile/runtime stderr or Piston's stage message.
- Creates the student's first `user_solved_questions` record transactionally after
  acceptance.
- Uses `firstOrCreate` so later accepted submissions do not replace the original
  first-solve evidence.

### Configuration and localization

- Added `PISTON_URL=http://localhost:2000` to `.env.example`.
- Added the `piston.base_url` service configuration.
- Added the CP-only submission validation message in English and Arabic.
- Repaired the placement and Arabic text of the branch's language-validation
  messages.

### Removed unused files

- `app/Http/Controllers/Api/PistonController.php`
- `app/Http/Requests/CreateSubmitRequest.php`

These files were untracked, unused, and syntactically incomplete. Because they were
untracked, Git cannot restore their previous incomplete contents.

## 4. Tests added and updated

### `tests/Feature/SubmissionTest.php`

Coverage now verifies:

- A student receives `201` with a pending submission.
- A grading job is queued.
- The submission is stored with `language_id`.
- A language not enabled for the question is rejected.
- An inactive language is rejected.
- Unsupported OOP grading is rejected.
- Invalid requests create no submission and queue no job.
- Existing authorization and submission isolation behavior still works.

### `tests/Feature/SubmissionGradingTest.php`

Piston is mocked; tests never call a real external service. Coverage verifies:

- Passing every test produces `accepted`.
- The first accepted submission creates a solved-question record.
- Piston receives the correct URL, runtime, version, filename, and limits.
- Time and memory metrics are recorded.
- Wrong answers stop at the first failing test case.
- Compile errors map to `compile_error`.
- Runtime errors map to `runtime_error`.
- Timeouts map to `tle`.
- Memory-limit failures map to `mle`.
- Failed queue jobs leave a final safe verdict.

## 5. Verification results

### Focused tests

Command:

```text
php artisan test tests/Feature/SubmissionTest.php tests/Feature/SubmissionGradingTest.php tests/Feature/QuestionLanguageTest.php
```

Result: **25 passed, 93 assertions**.

### Full suite

Command:

```text
php artisan test
```

Result: **323 tests, 320 passed, 3 failed, 1242 assertions**.

The three failures were isolated and are unrelated to the Piston/submission changes:

1. `tests/Feature/TagTest.php:222` calls `/api/tag/{id}`, while the registered route
   is `/api/tags/{id}`. It receives `404` instead of `200`.
2. `tests/Feature/TestCaseTest.php:27` expects `Created successfully`, while the
   existing endpoint returns the localized `Test case created successfully`.
3. `tests/Feature/TestCaseTest.php:65` expects `Deleted successfully`, while the
   existing endpoint returns the localized `Test case deleted successfully`.

Those unrelated tests and endpoints were not changed.

### Additional checks

- PHP syntax checks passed for every PHP file changed on the branch.
- Laravel Pint passed for all files touched by this fix.
- `git diff --check` passed.
- No live Piston request was made during verification.

## 6. Runtime requirements

Before using grading outside the mocked tests:

1. Run a self-hosted Piston instance with the required language runtimes installed.
2. Set `PISTON_URL` in the environment, for example:

   ```text
   PISTON_URL=http://localhost:2000
   ```

3. Run a Laravel queue worker because grading is asynchronous:

   ```text
   php artisan queue:work
   ```

4. Ensure every CP question has at least one test case and at least one active
   language attached through `question_language`.

## 7. Known limitations

- Only CP submissions are accepted by this implementation.
- OOP needs a complete, language-aware driver-file naming and harness strategy.
- SQL needs sqlite execution plus structured row-set comparison rather than stdout
  string comparison.
- A real self-hosted Piston instance was not available during automated verification;
  all integration responses were mocked using Laravel's HTTP fake.

## 8. Repository state

- Work remains on the existing `piston/setup` branch.
- No commit was created.
- No files were pushed.
- No pull request was opened.
- No new branch was created.
- Existing unrelated working-tree changes were preserved.
- `app/Services/PistonService.php` already had staged content before this fix; the
  corrected version remains additionally modified in the working tree and was not
  staged by this work.
