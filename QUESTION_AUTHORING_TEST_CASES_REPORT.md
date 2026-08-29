# Question Authoring and Test-Case Listing Report

Date: 2026-08-29

## Executive summary

This change adds the backend support needed for a Codeforces-style CP authoring
experience and for reopening a question's hidden test cases after the creation
dialog closes.

The existing `schema_sql` backend contract was intentionally preserved:

- SQL questions require `schema_sql` as a non-empty string.
- CP and OOP questions prohibit `schema_sql`; clients must omit the key.
- The backend was not weakened to accept `schema_sql: null`.

CP questions now have separate `input_format` and `output_format` fields. These
describe the stdin and stdout contracts shown to students. They do not replace
sample or hidden test-case `input` and `expected_output` values.

An admin-only paginated endpoint now returns every test case for one question,
including hidden grading cases. The student-facing question endpoint continues
to return samples only.

## Implemented API contracts

### Create a CP question

`POST /api/admin/questions`

```json
{
  "title": "Two Sum",
  "question_type": "cp",
  "statement": "Given an array of integers, find two values whose sum is the target.",
  "input_format": "The first line contains n and target. The second line contains n integers.",
  "output_format": "Print the two matching indices.",
  "difficulty": "easy",
  "allowed_languages": ["cpp", "java", "python"]
}
```

For CP questions:

- `input_format` is required and must be a non-empty string.
- `output_format` is required and must be a non-empty string.
- `schema_sql` must be omitted completely.

### Create an OOP question

```json
{
  "title": "Implement a Stack",
  "question_type": "oop",
  "statement": "Implement the required Stack class.",
  "difficulty": "medium",
  "allowed_languages": ["cpp"],
  "language_driver_codes": {
    "cpp": "// platform driver code"
  }
}
```

For OOP questions, `schema_sql`, `input_format`, and `output_format` must all be
omitted. Driver code remains required for each selected language.

### Create a SQL question

```json
{
  "title": "List Active Users",
  "question_type": "sql",
  "statement": "Return every active user ordered by id.",
  "schema_sql": "CREATE TABLE users (id INTEGER PRIMARY KEY, active INTEGER NOT NULL);",
  "difficulty": "easy"
}
```

For SQL questions:

- `schema_sql` is required and must be a non-empty string.
- `input_format`, `output_format`, `allowed_languages`, `languages`, and driver
  code fields must be omitted.
- Sending `"schema_sql": null` remains invalid.

### Type transitions

- Changing SQL or OOP to CP requires `input_format`, `output_format`, and at
  least one applicable language.
- Changing CP to OOP or SQL clears stored CP input/output formats.
- Changing CP or OOP to SQL requires `schema_sql` and removes question-language
  rows.
- Changing SQL to CP or OOP clears `schema_sql`.

Existing CP rows may have null formats because the migration does not invent or
backfill author-written content. A partial update to an existing CP question is
still allowed. The formats become mandatory when a new CP question is created
or another question type is changed to CP.

### List all test cases as an admin

`GET /api/admin/questions/{question}/test-cases?page=1&per_page=15`

Example response:

```json
{
  "success": true,
  "message": "Test case list retrieved successfully",
  "data": [
    {
      "id": 10,
      "input": "2 3",
      "expected_output": "5",
      "expected_result": null,
      "is_sample": true
    },
    {
      "id": 11,
      "input": "1000000 1000000",
      "expected_output": "2000000",
      "expected_result": null,
      "is_sample": false
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 2,
    "last_page": 1,
    "from": 1,
    "to": 2
  }
}
```

Security and isolation behavior:

- Only admins can use this endpoint.
- Unauthenticated requests return `401`.
- Authenticated non-admin requests return `403`.
- Results are limited to the question named in the route.
- Sample and hidden cases are returned in deterministic ascending ID order.
- `page` and `per_page` are validated; `per_page` is limited to 100.
- `GET /api/questions/{question}` remains student-safe and returns only test
  cases where `is_sample` is true.

## Database change

Migration:

`database/migrations/2026_08_29_000000_add_input_output_format_to_questions_table.php`

It adds two nullable `TEXT` columns to `questions`:

- `input_format`
- `output_format`

The columns are nullable at the database level to preserve existing data and
support non-CP question types. The Form Requests enforce the type-aware public
contract.

Deployment requires:

```powershell
php artisan migrate
```

The migration was exercised through the configured in-memory SQLite database by
the feature tests. No migration was run against the developer's persistent local
database during this task.

## Main implementation files

- `app/Http/Requests/CreateQuestionRequest.php`
- `app/Http/Requests/UpdateQuestionRequest.php`
- `app/Http/Requests/ListTestCasesRequest.php`
- `app/Http/Resources/QuestionDetailResource.php`
- `app/Http/Resources/AdminTestCaseResource.php`
- `app/Http/Controllers/Api/TestCaseController.php`
- `app/Policies/TestCasePolicy.php`
- `app/Services/QuestionService.php`
- `app/Services/TestCaseService.php`
- `app/Models/Question.php`
- `routes/api.php`
- `resources/lang/en/messages.php`
- `resources/lang/ar/messages.php`
- `Qablne.md`

## Tests added or updated

Coverage includes:

- CP creation with stored input/output formats.
- Required CP input/output validation.
- Prohibition of CP-only format fields for SQL.
- Public question-detail response shape.
- Format requirements when transitioning to CP.
- Clearing formats when transitioning away from CP.
- Admin access to both sample and hidden cases.
- Question-level test-case data isolation.
- Stable paginated test-case ordering.
- Pagination validation.
- Student and unauthenticated access denial.
- Continued exclusion of hidden cases from student question details.

Verification results:

- Focused Pest run: **38 passed**, **135 assertions**.
- PHP syntax checks: passed for every modified implementation PHP file.
- Scoped Laravel Pint check: passed for the new and contract-focused PHP files.
- Route inspection: confirmed the new admin GET route alongside the existing POST
  route.
- Full Pest run: **336 passed out of 337**, **1312 assertions**.

The single full-suite failure is unrelated and reproducible independently in
`tests/Feature/TagTest.php`. Its cascade test calls the nonexistent singular
route `/api/tag/{id}` while the implemented route is `/api/tags/{id}`, producing
the expected 404. That unrelated test or tag route was not changed in this
approved slice.

## Frontend status and required implementation

The available sibling `Qablne-Frontend` repository was inspected before this
work. Its checked-out branch and all local/remote branches contain only the
frontend foundation and landing page. There is currently no admin question
form, question API client, payload builder, or `schema_sql` code to patch.

When that form is added or its actual source location is provided, it must:

1. Show and require `input_format` and `output_format` for CP.
2. Hide and omit those two keys for OOP and SQL.
3. Show Schema SQL only for SQL, label it as required, trim it, and reject an
   empty value before submission.
4. Omit `schema_sql` completely for CP and OOP; never serialize it as null.
5. Rebuild the request payload from the selected question type instead of
   spreading all form state into every request.
6. Load `GET /api/admin/questions/{question}/test-cases` whenever the test-case
   manager opens, so both sample and hidden cases can be reviewed after closing
   and reopening the dialog.
7. Render `statement`, `input_format`, and `output_format` as separate sections
   on CP question pages, followed by sample test cases.

A safe payload-building shape is:

```ts
const payload = {
  title: values.title.trim(),
  question_type: values.question_type,
  statement: values.statement.trim(),
  difficulty: values.difficulty,
  ...(values.question_type === 'cp'
    ? {
        input_format: values.input_format.trim(),
        output_format: values.output_format.trim(),
        allowed_languages: values.allowed_languages,
      }
    : {}),
  ...(values.question_type === 'sql'
    ? { schema_sql: values.schema_sql.trim() }
    : {}),
};
```

OOP-specific language and driver fields should be added only in the OOP branch
of the builder. The key rule is that inactive type-specific fields are absent,
not null and not empty strings.

## Repository state

No branch, commit, push, pull request, persistent database migration, or external
action was performed. The unrelated pre-existing untracked files `toArray()` and
`toJson()` were left untouched.
