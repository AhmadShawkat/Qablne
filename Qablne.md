# TechHire — Technical Interview & Problem Solving Platform

> A marketplace where students practice coding problems (judged in-platform via a self-hosted Piston sandbox) and book paid technical interviews with senior engineers.

---

## Table of Contents

1. [Project Overview](#1-project-overview)
2. [Tech Stack](#2-tech-stack)
3. [User Roles](#3-user-roles)
4. [Core Flows](#4-core-flows)
   - [Problem Solving Flow](#41-problem-solving-flow)
   - [Interview Booking Flow](#42-interview-booking-flow)
   - [Authentication Flow (Sanctum SPA / Cookie)](#43-authentication-flow-sanctum-spa--cookie)
5. [Database Schema](#5-database-schema)
6. [Entity Relationships](#6-entity-relationships)
7. [API Endpoints](#7-api-endpoints)
8. [Frontend Pages](#8-frontend-pages)
9. [Key Design Decisions](#9-key-design-decisions)
10. [Development Phases](#10-development-phases)

---

## 1. Project Overview

TechHire has two main features:

**Problem Bank** — A curated library of coding problems, judged **in-platform** using a self-hosted [Piston](https://github.com/engineer-man/piston) code execution sandbox. Authenticated accounts write and submit code directly on the platform — no redirect to a third-party judge. CP and OOP submissions run through Piston, while SQL submissions run against an isolated in-memory SQLite database.

**Interview Marketplace** — Students browse and book paid one-on-one technical interviews with verified providers (senior engineers, tech leads). Payment is handled externally between student and provider. The platform manages scheduling, status, and meeting links.

---

## 2. Tech Stack

| Layer          | Technology                                 |
|----------------|--------------------------------------------|
| Backend        | Laravel 13 (REST API)                      |
| Frontend       | React + TailwindCSS                        |
| Database       | MySQL                                      |
| Auth           | Laravel Sanctum (cookie/SPA session-based) |
| File Storage   | Laravel Storage (local for dev, S3 for prod) |
| Mail           | Laravel Mail (SMTP) — for notifications    |
| Problem Judge  | Self-hosted [Piston](https://github.com/engineer-man/piston) (Docker) — code execution sandbox |
| Job Queue      | Laravel Queue (grading is async, one job per submission) |

---

## 3. User Roles

| Role       | Description                                                    |
|------------|----------------------------------------------------------------|
| `user`     | Default regular account; solves problems and books sessions     |
| `provider` | Offers paid interview sessions and manages availability         |
| `admin`    | Manages problems, categories, tags, companies, and all users   |

Every public registration starts with the `user` role. A regular user becomes a
`provider` only after completing the provider profile; public registration never
accepts a role selection. `admin` is assigned only through an administrative flow.

`Student` is a product persona, not a stored authentication role. Problem-solving
permissions are cumulative across the three stored roles: a provider retains every
standard authenticated-member problem-solving capability, and an admin also retains
those capabilities alongside separately protected management permissions.

Therefore `user`, `provider`, and `admin` accounts can all browse and view questions,
create CP submissions, poll submissions they are allowed to view, list only their own
per-question submission history, and retrieve only their own solved-problem progress.
Provider and admin attempts are recorded against their own `users.id`; changing role
does not merge progress with another account.

**Coach is an additive capability, not a fourth role.** A coach is represented by a
`coaches` profile row (granted through a coach application + admin approval), *not* by a
value in `users.role`. This keeps the single-value role column unchanged while allowing any
combination — a regular user who is also a coach, or a provider who is also a coach
("provider-coach"). A user's coach status is checked via `User::isCoach()` (the presence of a
`coaches` row), never off the role column, so becoming a coach never alters the role and a
regular-user coach remains eligible for provider onboarding. Admins implicitly supersede
coaches. Coaches may **author their own questions, tutorials, sheets, and contests** and manage
only what they authored; admins manage anything. See §11.

The auth payload (`/api/auth/me`, `login`, `register`) exposes `is_admin`, `is_provider`, and
`is_coach` booleans so the SPA can gate UI without extra round-trips.

---

## 4. Core Flows

### 4.1 Problem Solving Flow

This platform runs its **own judge**, powered by a self-hosted Piston instance (Docker). Piston only executes code and returns stdout/stderr/exit info — the platform owns the supported CP judging logic, including test-case comparison and verdict mapping.

**Question types**: `cp`, `oop`, `sql` — see `questions.question_type` in the schema below. All three types enter the submissions pipeline: CP uses stdin/stdout comparison, OOP adds a language-specific driver harness, and SQL compares structured row sets in SQLite.

```
[Admin]
  1. Creates a question on the platform:
       - title, question_type ('cp' | 'oop' | 'sql')
       - difficulty, tags, companies
       - language (for cp/oop: the language(s) allowed; for sql: n/a)
       - input_format + output_format (cp only — required user-facing format descriptions)
       - driver_code   (oop only — harness that instantiates/calls the student's class)
       - schema_sql    (sql only — CREATE TABLE + seed INSERT statements)
  2. Adds one or more test_cases:
       - cp/oop: input (stdin) + expected_output (stdout)
       - sql:    expected_result (serialized expected row set)
     Each test case can be marked is_sample (shown to student) or hidden (used for grading only)

[Authenticated problem solver: user, provider, or admin]
  1. Authenticates with an account
  2. Browses problems on the platform (sees title, difficulty, tags, companies, type)
  3. Opens a problem → writes code directly in an in-browser editor
  4. Submits a CP solution → platform creates an account-owned `submissions` row
     (status = 'pending')
  4a. May run code against exposed sample cases synchronously without creating a
      submission or solved-progress record

[Backend — async grading job]
  5. Queued job picks up the submission
  6. Builds the CP Piston request: files = [submitted code]; stdin = test_case.input;
     run limits come from the question while compilation uses the independent
     `PISTON_COMPILE_TIMEOUT_MS` service limit (10 seconds by default)
  7. Calls self-hosted Piston: POST http://piston:2000/api/v2/execute
  8. For each test case:
       - compare Piston's trimmed stdout to test_case.expected_output
  9. Aggregates verdict across all test cases:
       'accepted' only if every test case passes
       otherwise the first failing reason: 'wrong_answer' | 'compile_error' |
       'runtime_error' | 'tle' (run_timeout exceeded) | 'mle' (run_memory_limit exceeded)
 10. Updates submissions.status, time_ms, memory_kb
 11. If 'accepted' and this is the account's first accepted submission for this question →
     insert into user_solved_questions for the same users.id
```

> **Piston is self-hosted, not the public API.** As of Feb 2026 the public Piston API
> (`emkc.org`) is no longer freely available for general use. Run Piston yourself via
> Docker (`docker-compose up piston_api`), install the language packages you need
> (`java`, `cpp`, `python`, `sqlite3`, etc.), and point the backend at your own instance.

> **Type-specific grading:** OOP combines the submitted source with the configured
> language driver before Piston execution. SQL omits `language_id` and executes the
> submitted query against a throwaway in-memory SQLite database.

> **Concurrency**: grading runs through Laravel queued jobs so submission spikes (e.g.
> many students submitting during a class) don't block the web server or overwhelm the
> Piston instance. Scale to multiple queue workers as load grows.

---

### 4.2 Interview Booking Flow

Payment is **external** — handled between student and provider outside the platform.

```
[Provider applicant]
  1. Registers as a regular user
  2. Completes the provider profile with categories (skills), hourly price, and country; the account then receives the provider role
  3. Sets calendar-first, specific-date availability or secondary weekly recurring availability, choosing a fixed 30-, 60-, or 90-minute slot duration

[Student]
  1. Browses providers (filter by category, price, country)
  2. Opens provider profile → sees open time slots
  3. Picks a slot → fills in session notes → clicks "Book"
  4. Appointment created with status = 'pending'
  5. Email sent to provider: "New booking request from [student name]"

[Provider]
  6. Sees booking in dashboard → confirms or declines
  7. If confirmed:
       - Status → 'confirmed'
       - Provider adds meeting link (Zoom / Google Meet / etc.)
       - Email sent to student: "Session confirmed. Meeting: [link]"

[Both]
  8. Reminder email sent 24 hours before the session

[After session]
  9. Provider marks session as 'completed'
 10. Provider confirms payment received externally
 11. Status → 'completed'
```

**Notification method**: Email only (MVP). Laravel Mail, free, zero dependency.
No WhatsApp, no in-app chat, no Google Calendar for MVP.

---

### 4.3 Authentication Flow (Sanctum SPA / Cookie)

TechHire uses **Sanctum's cookie/SPA mode**, not token-based auth. The React frontend and
Laravel backend are treated as a single trusted first-party app (same top-level domain in
production), so authentication is just a Laravel session, secured with an `httpOnly` cookie
and CSRF protection — not a bearer token stored in `localStorage`.

```
[React — on app load, before any protected call]
  1. GET /sanctum/csrf-cookie
       → Laravel sets two cookies in the browser:
           - XSRF-TOKEN     (readable by JS — proves the request came from our own frontend)
           - laravel_session (httpOnly — stores the session ID, invisible to JS)

[React — login]
  2. POST /api/auth/login  { email, password }
       + X-XSRF-TOKEN header (read from the XSRF-TOKEN cookie)
     Laravel:
       - Auth::attempt(email, password)
       - request()->session()->regenerate()   → new session ID, prevents session fixation
       - Creates a session record in the DB
       - Writes the session ID into the laravel_session cookie
       - Returns user data as JSON

[React — any protected request, e.g. GET /api/appointments]
  3. Browser automatically sends the laravel_session cookie (no manual token handling)
     Laravel (auth:sanctum middleware):
       - Reads laravel_session cookie
       - Looks up the session record in the DB → gets user_id
       - Loads the User model, allows the request

[React — logout]
  4. POST /api/auth/logout
     Laravel:
       - Auth::guard('web')->logout()
       - request()->session()->invalidate()      → destroys the session record in the DB
       - request()->session()->regenerateToken()  → issues a fresh CSRF token
       - Clears the laravel_session cookie
```

**Why cookie/SPA mode instead of Sanctum's token mode (or JWT)?**
- The React app and API are first-party and same-site, so there's no need for a portable
  bearer token — a session cookie is simpler and more secure for this case.
- `httpOnly` cookies can't be read by JavaScript, so an XSS bug can't steal the session the
  way it could steal a token sitting in `localStorage`.
- Sessions live in the database, so `admin` can suspend or block a user and it takes effect
  immediately — a JWT would stay valid until it naturally expired.
- CSRF is the tradeoff of using cookies (the browser sends them automatically, even to
  requests it didn't mean to make), so every state-changing request must include the
  `X-XSRF-TOKEN` header, which Laravel checks against the session.
- If a native mobile app is added in Phase 3, Sanctum's **token mode** can run side-by-side
  with cookie mode without changing the web auth setup.

**Three lines of config that make it work:**

| File | Line | Purpose |
|------|------|---------|
| `bootstrap/app.php` | `$middleware->statefulApi();` | Tells Laravel to check the session cookie for auth on API routes |
| `config/cors.php` | `'supports_credentials' => true` | Lets the browser send cookies on cross-origin requests from React |
| `config/sanctum.php` | `'stateful' => ['localhost:5173', 'techhire.test', ...]` | Lists which frontend origins are trusted to use cookie/session auth |

---

## 5. Database Schema

### Table 1 — `users`

```sql
CREATE TABLE users (
    id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name              VARCHAR(100)    NOT NULL UNIQUE,
    -- `name` is the single public handle used everywhere (groups, contests,
    -- standings, lookups): unique and restricted to ^[A-Za-z0-9_]{3,30}$ at the
    -- validation layer. There is no separate username field.
    email             VARCHAR(191)    NOT NULL UNIQUE,
    name_changed_at   TIMESTAMP       NULL,
    -- Records the last rename (null = never changed since registration). `name`
    -- is immutable except during a fixed window each year — January 1–2 — and
    -- then only once per calendar year. The initial name set at registration is
    -- not a change. A rename attempt outside the window is a 409.
    password          VARCHAR(255)    NOT NULL,
    -- 255 is required — bcrypt hashes are 60 chars but Laravel standard is 255
    role              ENUM('user','provider','admin') NOT NULL DEFAULT 'user',
    status            ENUM('available','suspended','blocked') NOT NULL DEFAULT 'available',
    email_verified_at TIMESTAMP       NULL,
    created_at        TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

---

### Table 2 — `countries`

```sql
CREATE TABLE countries (
    id        SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name      VARCHAR(100) NOT NULL UNIQUE,
    iso_code  CHAR(2)      NOT NULL UNIQUE,
    -- ISO 3166-1 alpha-2: 'PS', 'US', 'DE', 'EG'
    -- Used for flags and identifying the country in code
    dial_code VARCHAR(6)   NOT NULL
    -- Phone prefix: '+970', '+1', '+49', '+20'
    -- Used to display and format provider phone numbers
);
```

---

### Table 3 — `profiles`

```sql
CREATE TABLE profiles (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id             BIGINT UNSIGNED NOT NULL UNIQUE,
    bio                 TEXT,
    photo_path          VARCHAR(500),
    -- Store the file PATH on disk or S3, never store images as BLOB in the DB
    -- BLOB bloats the database, breaks backups, and cannot be served via CDN
    linkedin_url        VARCHAR(500),
    github_url          VARCHAR(500),
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

---

### Table 4 — `categories`

```sql
CREATE TABLE categories (
    id   SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
    -- Examples: 'Dynamic Programming', 'System Design', 'Graphs', 'SQL'
    -- Used for both problem tags and provider skills
);
```

---

### Table 5 — `providers`

```sql
CREATE TABLE providers (
    id               BIGINT UNSIGNED   AUTO_INCREMENT PRIMARY KEY,
    user_id          BIGINT UNSIGNED   NOT NULL UNIQUE,
    country_id       SMALLINT UNSIGNED,
    phone_number     VARCHAR(20),
    -- Store local number only, without dial code
    headline          VARCHAR(160),
    -- Full number = countries.dial_code + providers.phone_number
    -- Example: dial_code='+970', phone_number='599123456' → +970599123456
    hour_price       DECIMAL(10, 2)    NOT NULL,
    -- DECIMAL not FLOAT — FLOAT has rounding errors, never use it for money
    currency         CHAR(3)           NOT NULL DEFAULT 'USD',
    -- ISO 4217 currency code: 'USD', 'EUR', 'ILS', 'EGP'
    timezone         VARCHAR(64)       NOT NULL DEFAULT 'UTC',
    -- Valid IANA timezone used to interpret provider availability wall times
    -- Tells students what currency the price is in
    -- Example: one provider charges 50 USD, another charges 200 ILS
    years_experience TINYINT UNSIGNED,
    is_active        BOOLEAN           NOT NULL DEFAULT TRUE,
    created_at       TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)    REFERENCES users(id)     ON DELETE CASCADE,
    FOREIGN KEY (country_id) REFERENCES countries(id) ON DELETE SET NULL
);
```

---

### Table 6 — `category_provider` (pivot)

```sql
CREATE TABLE category_provider (
    id          BIGINT UNSIGNED   AUTO_INCREMENT PRIMARY KEY,
    provider_id BIGINT UNSIGNED   NOT NULL,
    category_id SMALLINT UNSIGNED NOT NULL,

    UNIQUE KEY uq_provider_category (provider_id, category_id),
    FOREIGN KEY (provider_id) REFERENCES providers(id)  ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);
```

---

### Table 7 — `tags`

```sql
CREATE TABLE tags (
    id   SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
    -- Problem-specific tags: 'greedy', 'binary-search', 'two-pointers', 'dp', 'graphs'
    -- Different from categories (which are broader skill areas)
);
```

---

### Table 8 — `questions`

```sql
CREATE TABLE questions (
    id                BIGINT UNSIGNED   AUTO_INCREMENT PRIMARY KEY,
    title             VARCHAR(255)      NOT NULL,
    question_type     ENUM('cp','oop','sql') NOT NULL DEFAULT 'cp',
    -- 'cp'  → classic stdin/stdout judged problem
    -- 'oop' → student implements a class/interface, graded via driver_code
    -- 'sql' → student writes a query, graded via schema_sql + expected result sets
    statement         TEXT NOT NULL,
    -- Full problem statement / prompt, shown to the student
    input_format      TEXT,
    -- CP only: required description of the stdin contract shown to the student
    output_format     TEXT,
    -- CP only: required description of the stdout contract shown to the student
    allowed_languages JSON,
    -- Which Piston languages this question accepts, e.g. '["cpp","java","python"]'
    -- NULL/omitted for 'sql' (language is implicitly SQL)
    driver_code       TEXT,
    -- 'oop' only: platform-authored harness that instantiates the student's class
    -- and calls its methods, printing results to stdout in a fixed format.
    -- Sent to Piston alongside the student's file(s) as an additional file.
    schema_sql        TEXT,
    -- 'sql' only: CREATE TABLE + seed INSERT statements, prepended to the
    -- student's query before being run through Piston's sqlite3 runtime.
    time_limit_ms     INT UNSIGNED     DEFAULT 3000,
    -- Passed to Piston as run_timeout; compilation instead uses the service-level
    -- PISTON_COMPILE_TIMEOUT_MS setting (10 seconds by default)
    memory_limit_mb   INT UNSIGNED     DEFAULT 256,
    -- Passed to Piston as run_memory_limit (in bytes, convert on send)
    difficulty        ENUM('easy','medium','hard') NOT NULL DEFAULT 'medium',
    created_by        BIGINT UNSIGNED,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);
```

---

### Table 8a — `test_cases`

```sql
CREATE TABLE test_cases (
    id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    question_id      BIGINT UNSIGNED NOT NULL,
    input            TEXT,
    -- cp/oop: stdin passed to Piston for this test case
    -- sql: unused (NULL) — sql problems are graded against expected_result instead
    expected_output  TEXT,
    -- cp/oop: exact (or trimmed) stdout expected from Piston
    expected_result  JSON,
    -- sql only: expected row set, e.g. '[{"id":1,"name":"Ada"}, {"id":2,"name":"Lin"}]'
    -- Compared as a set of rows, not as raw text — see judging notes in section 4.1
    is_sample        BOOLEAN NOT NULL DEFAULT FALSE,
    -- TRUE  → shown to student on the problem page (helps them debug)
    -- FALSE → hidden, used only during grading
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
);
```

---

### Table 8b — `submissions`

```sql
CREATE TABLE submissions (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       BIGINT UNSIGNED NOT NULL,
    question_id   BIGINT UNSIGNED NOT NULL,
    language_id   BIGINT UNSIGNED NOT NULL,
    -- Authoritative language/version reference. Clients send this numeric ID;
    -- legacy language and language_version strings are not stored on submissions.
    source_code   MEDIUMTEXT NOT NULL,
    status        ENUM(
                    'pending',        -- queued, not yet graded
                    'running',        -- grading job in progress
                    'accepted',       -- passed all test cases
                    'wrong_answer',   -- output didn't match on at least one test case
                    'compile_error',  -- failed Piston's compile stage
                    'runtime_error',  -- non-zero exit / crash during run
                    'tle',            -- exceeded run_timeout
                    'mle'             -- exceeded run_memory_limit
                  ) NOT NULL DEFAULT 'pending',
    failed_test_case_id BIGINT UNSIGNED,
    -- First test case that failed, if any — helps show students what broke
    time_ms       INT UNSIGNED,
    memory_kb     INT UNSIGNED,
    stderr        TEXT,
    -- Captured from Piston, shown to student on compile_error/runtime_error
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)              REFERENCES users(id)       ON DELETE CASCADE,
    FOREIGN KEY (question_id)          REFERENCES questions(id)   ON DELETE CASCADE,
    FOREIGN KEY (language_id)          REFERENCES languages(id)   ON DELETE RESTRICT,
    FOREIGN KEY (failed_test_case_id)  REFERENCES test_cases(id)  ON DELETE SET NULL
);
```

---

### Table 9 — `question_tag` (pivot)

```sql
CREATE TABLE question_tag (
    question_id BIGINT UNSIGNED   NOT NULL,
    tag_id      SMALLINT UNSIGNED NOT NULL,

    PRIMARY KEY (question_id, tag_id),
    FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE,
    FOREIGN KEY (tag_id)      REFERENCES tags(id)      ON DELETE CASCADE
);
```

---

### Table 10 — `companies`

```sql
CREATE TABLE companies (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(191)   NOT NULL UNIQUE,
    -- Examples: 'Google', 'Amazon', 'Microsoft', 'Booking.com'
    logo_path  VARCHAR(500),
    website    VARCHAR(500),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```

---

### Table 11 — `company_question` (pivot)

```sql
CREATE TABLE company_question (
    company_id  BIGINT UNSIGNED NOT NULL,
    question_id BIGINT UNSIGNED NOT NULL,

    PRIMARY KEY (company_id, question_id),
    FOREIGN KEY (company_id)  REFERENCES companies(id)  ON DELETE CASCADE,
    FOREIGN KEY (question_id) REFERENCES questions(id)  ON DELETE CASCADE
);
```

---

### Table 12 — `provider_availability`

```sql
CREATE TABLE provider_availability (
    id            BIGINT UNSIGNED   AUTO_INCREMENT PRIMARY KEY,
    provider_id   BIGINT UNSIGNED   NOT NULL,
    is_recurring  BOOLEAN           NOT NULL DEFAULT FALSE,
    -- TRUE  → repeats every week on day_of_week
    -- FALSE → one-time slot on specific_date
    day_of_week   TINYINT UNSIGNED,
    -- Used when is_recurring = TRUE
    -- 0 = Sunday, 1 = Monday, ..., 6 = Saturday
    specific_date DATE,
    -- Used when is_recurring = FALSE
    start_time    TIME NOT NULL,
    end_time      TIME NOT NULL,
    slot_duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 60,
    -- Allowed values: 30, 60, or 90. Existing and omitted input defaults to 60.
    -- start_time/end_time define a window; this value controls how the window is divided.
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (provider_id) REFERENCES providers(id) ON DELETE CASCADE
);
```

---

### Table 13 — `appointments`

```sql
CREATE TABLE appointments (
    id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    provider_id       BIGINT UNSIGNED NOT NULL,
    student_id        BIGINT UNSIGNED NOT NULL,
    -- student_id references users.id directly (not providers)
    date              DATE            NOT NULL,
    start_time        TIME            NOT NULL,
    end_time          TIME            NOT NULL,
    starts_at         TIMESTAMP,       -- canonical appointment start instant in UTC
    ends_at           TIMESTAMP,       -- canonical appointment end instant in UTC

    status            ENUM(
                        'pending',    -- student booked, waiting for provider to confirm
                        'confirmed',  -- provider confirmed, meeting link added
                        'cancelled',  -- cancelled by either side
                        'completed',  -- session happened
                        'no_show'     -- student or provider did not show up
                      ) NOT NULL DEFAULT 'pending',
    meeting_link      VARCHAR(500),
    -- Provider adds a Zoom / Google Meet / Teams link after confirming
    -- Students receive it by email when status changes to 'confirmed'
    notes             TEXT,
    -- Student writes their goals / questions before the session
    price_at_booking  DECIMAL(10, 2) NOT NULL,
    -- Snapshot of providers.hour_price at the time of booking; this remains an hourly rate
    -- Important: provider might change their price later, this preserves what was agreed
    -- The appointment total is derived as price_at_booking * duration_minutes / 60
    currency          CHAR(3)        NOT NULL DEFAULT 'USD',
    -- Copy of providers.currency at booking time, same reason as above
    payment_confirmed BOOLEAN        NOT NULL DEFAULT FALSE,
    -- Provider manually marks TRUE after receiving payment externally
    cancelled_by      BIGINT UNSIGNED,
    -- users.id of whoever cancelled, for reference
    cancellation_note TEXT,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (provider_id)  REFERENCES providers(id) ON DELETE RESTRICT,
    FOREIGN KEY (student_id)   REFERENCES users(id)     ON DELETE RESTRICT,
    FOREIGN KEY (cancelled_by) REFERENCES users(id)     ON DELETE SET NULL
);
```

---

### Table 14 — `user_solved_questions`

```sql
CREATE TABLE user_solved_questions (
    user_id           BIGINT UNSIGNED NOT NULL,
    question_id       BIGINT UNSIGNED NOT NULL,
    solved_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    submission_id     BIGINT UNSIGNED,
    -- The submissions.id that first earned 'accepted' for this question
    -- Stored as proof of the accepted submission (replaces old cf_submission_id)

    PRIMARY KEY (user_id, question_id),
    FOREIGN KEY (user_id)        REFERENCES users(id)        ON DELETE CASCADE,
    FOREIGN KEY (question_id)    REFERENCES questions(id)    ON DELETE CASCADE,
    FOREIGN KEY (submission_id)  REFERENCES submissions(id)  ON DELETE SET NULL
);
```

---

## 6. Entity Relationships

```
users
 ├── profiles              (1-to-1)
 ├── providers             (1-to-1, only if role='provider')
 │    ├── category_provider  → categories
 │    ├── provider_availability
 │    └── appointments (as provider)
 │
 ├── appointments (as student)
 └── user_solved_questions → questions


questions
 ├── question_tag          → tags
 ├── company_question      → companies
 ├── test_cases
 └── submissions
      └── user_solved_questions (via submission_id, first accepted submission)
```

---

## 7. API Endpoints

### Auth

Auth is **cookie/session-based** via Sanctum SPA mode (see [4.3](#43-authentication-flow-sanctum-spa--cookie)),
not a bearer token. `GET /sanctum/csrf-cookie` must be called once before `login` and before
any other state-changing request; all state-changing requests must include the `X-XSRF-TOKEN`
header read from the `XSRF-TOKEN` cookie.

| Method | Endpoint                | Description                                   | Access  |
|--------|--------------------------|------------------------------------------------|---------|
| GET    | `/sanctum/csrf-cookie`  | Issues `XSRF-TOKEN` + `laravel_session` cookies | Public  |
| POST   | `/api/auth/register`    | Register a regular user (no role input)          | Public  |
| POST   | `/api/auth/login`       | Login → starts a session, sets session cookie   | Public  |
| POST   | `/api/auth/logout`      | Invalidates the session, clears the cookie      | Auth    |
| GET    | `/api/auth/me`          | Get current user + profile (+ `is_admin`/`is_provider`/`is_coach` flags) | Auth    |

> `login`, `register`, and `me` include `is_admin`, `is_provider`, and `is_coach` booleans on the
> user payload (coach is an additive capability — see §3). The full coach/tutorials/sheets/contests
> endpoint surface is documented in **§11** and in `docs/coach-feature/FRONTEND_INTEGRATION.md`.

### Profile

| Method | Endpoint            | Description                              | Access |
|--------|---------------------|------------------------------------------|--------|
| GET    | `/api/profile`      | Get own profile                          | Auth   |
| PUT    | `/api/profile`      | Update bio, photo, social links | Auth |

### Problems

| Method | Endpoint                        | Description                                                 | Access   |
|--------|----------------------------------|----------------------------------------------------------------|----------|
| GET    | `/api/questions`                | List problems (filter: tag, difficulty, company, type). **Now filters by visibility: public + your own.** | Auth |
| GET    | `/api/questions/{id}`           | Single problem detail + tags + companies + sample test cases. **+`visibility`, `source_url`, `author`; 403 for a private problem you don't own.** | Auth |
| GET    | `/api/questions/solved`         | List problems solved by the authenticated account           | Auth     |
| POST   | `/api/questions`                | **Create a question (visibility, optional `source_url`)**   | Admin **or coach** |
| PUT    | `/api/questions/{id}`           | **Update a question**                                       | Admin, **or authoring coach (own only)** |
| DELETE | `/api/questions/{id}`           | **Delete a question**                                       | Admin, **or authoring coach (own only)** |
| GET    | `/api/coach/questions`          | **Coach dashboard — own questions, all visibilities**       | Admin **or coach** |
| GET/POST/PUT/DELETE | `/api/questions/{id}/tutorial` | **One editorial per question (see §11)**     | View: anyone who can view the question · Write: admin or authoring coach |

> **Change:** question authoring is no longer admin-only — coaches author and manage their own
> problems. Each question has a `visibility` (`public`/`private`, default `public`) and an optional
> `source_url`. The legacy `/api/admin/questions[...]` write routes still work. See §11.

### Submissions

| Method | Endpoint                           | Description                                                                | Access  |
|--------|-------------------------------------|-------------------------------------------------------------------------------|---------|
| POST   | `/api/questions/{id}/submissions`  | Submit CP, OOP, or SQL source under the authenticated account and queue grading | Auth |
| POST   | `/api/questions/{id}/run`          | Run CP, OOP, or SQL source synchronously against exposed samples only     | Auth    |
| GET    | `/api/submissions`                 | Global submissions feed. Filters: `search`, `question_id`, `type`, `status`, `language`, `user_id`, `mine`, `date_from`, `date_to` | Auth |
| GET    | `/api/submissions/{id}`            | Poll an owned submission; admins may inspect any individual submission    | Auth    |
| GET    | `/api/questions/{id}/submissions`  | **Public submission feed for the problem** (everyone's rows). Filters `?status=`, `?user_id=`. | Auth    |

> **Change:** the per-question submissions list is now a **public feed** (Codeforces-style). Every
> row shows the submitter and verdict metadata; full `source_code`/`stderr` is included only when the
> viewer may read it — their own rows always, and others' rows only if the viewer is an admin,
> authored the question, or has solved it (row flag `can_view_source`). The single-submission detail
> (`GET /api/submissions/{id}`) is unchanged (owner/admin). See §11.

Submission creation and sample execution accept `source_code` plus `language_id`
for CP/OOP. SQL must omit `language_id`. Source code is limited to 65,535
characters. `piston_language`, `driver_code`, and arbitrary account IDs are not
sample-run inputs. A selected language must be active and attached to the question.

`POST /api/questions/{id}/run` executes only `test_cases.is_sample = TRUE` rows,
in stable ID order, using the question's Piston time and memory limits and the same
trimmed-output comparison and verdict mapping as asynchronous grading. It returns
HTTP 200 with `accepted`, `wrong_answer`, `compile_error`, `runtime_error`, `tle`,
or `mle`; `accepted` means only that the exposed samples passed. The endpoint never
creates a `submissions` row, enters submission history, or changes
`user_solved_questions`.

```json
{
  "success": true,
  "message": "Sample run completed.",
  "data": {
    "question_id": 1,
    "language_id": 6,
    "status": "accepted",
    "passed_count": 1,
    "total_count": 1,
    "time_ms": 18,
    "memory_kb": 2048,
    "stderr": null,
    "test_cases": [
      {
        "sample_test_case_id": 31,
        "status": "accepted",
        "input": "2 2",
        "expected_output": "4",
        "actual_output": "4\n",
        "time_ms": 18,
        "memory_kb": 2048,
        "stderr": null
      }
    ]
  }
}
```

### Reference data

| Method | Endpoint         | Description                      | Access |
|--------|------------------|----------------------------------|--------|
| GET    | `/api/countries` | Paginated country reference list | Auth   |
| POST   | `/api/countries` | Create country reference data    | Admin  |
| PUT    | `/api/countries/{id}` | Update country reference data | Admin  |
| DELETE | `/api/countries/{id}` | Delete country reference data | Admin  |

### Providers

| Method | Endpoint                           | Description                              | Access   |
|--------|------------------------------------|------------------------------------------|----------|
| GET    | `/api/providers`                   | Active marketplace list with validated filters and pagination | Auth |
| GET    | `/api/providers/{id}`              | Provider profile + categories            | Auth     |
| GET    | `/api/providers/{id}/availability` | Calculated slots (`from_date`, `to_date`) | Auth     |
| GET    | `/api/provider/profile`             | Get own provider profile or detect incomplete onboarding | User / Provider |
| POST   | `/api/provider/profile`             | Complete provider onboarding and receive the provider role | User |
| PUT    | `/api/provider/profile`            | Update own provider profile              | Provider |
| POST   | `/api/provider/availability`       | Add availability slot                    | Provider |
| GET    | `/api/provider/availability`       | List own availability rules              | Provider |
| DELETE | `/api/provider/availability/{id}`  | Remove availability slot                 | Provider |

### Appointments

| Method | Endpoint                              | Description                               | Access   |
|--------|---------------------------------------|-------------------------------------------|----------|
| POST   | `/api/appointments`                   | Book an appointment                       | User     |
| GET    | `/api/appointments`                   | List my appointments (student or provider) | Auth    |
| GET    | `/api/appointments/{id}`              | Appointment detail                        | Auth     |
| PUT    | `/api/appointments/{id}/confirm`      | Confirm + add meeting link                | Provider |
| PUT    | `/api/appointments/{id}/cancel`       | Cancel with optional note                 | Auth     |
| PUT    | `/api/appointments/{id}/complete`     | Mark session as done                      | Provider |
| PUT    | `/api/appointments/{id}/payment`      | Mark payment received externally          | Provider |
| PUT    | `/api/appointments/{id}/no-show`      | Mark a started confirmed session no-show | Provider |

#### Marketplace and booking API contract

All successful responses use `{ success: true, message, data }`. Paginated country, provider, and appointment lists also include `meta` with `current_page`, `per_page`, `total`, `last_page`, `from`, and `to`. Validation errors are `422`; authorization failures are `403`; missing resources are `404`; stale slots, overlapping availability, and invalid state transitions are `409` with `{ success: false, message, errors: null }`.

`GET /api/countries` is the authenticated country lookup used by provider onboarding and marketplace filters. It accepts trimmed `search`, exact `name`, `sort_by=name`, `sort_dir`, `page`, and `per_page`. Each item exposes only `id`, `name`, `iso_code`, and `dial_code`. Admins can create, update, and delete country reference data through `POST /api/countries`, `PUT /api/countries/{id}`, and `DELETE /api/countries/{id}`; there is intentionally no single-country `GET /api/countries/{id}` endpoint. Country writes require a unique name, a unique normalized two-letter ISO code, and a `+`-prefixed numeric dial code. Deleting a country sets linked provider `country_id` values to `null`.

`GET /api/providers` accepts `category_id`, `country_id`, `min_price`, `max_price`, trimmed `search`, `sort_by`, `sort_dir`, `page`, and `per_page`. `sort_by` is limited to `hour_price`, `years_experience`, and `created_at`. Results contain active providers only and each item exposes:

- `id`, `headline`, `photo_path`, `hour_price`, `currency`, `years_experience`, `timezone`, `is_active`
- `user: { id, name }`
- nullable `country: { id, name, iso_code }`
- `categories: [{ id, name }]`

`GET /api/providers/{id}` exposes the same marketplace data plus `biography`, `linkedin_url`, and `github_url`. Public marketplace responses never expose `phone_number` or the country `dial_code`. An inactive profile is visible only to its owner and admins.

`GET /api/provider/profile` is the onboarding-state endpoint. A regular user without a provider record receives the shared `404` error envelope, a provider receives their composed own profile, and admins receive `403`. The own-profile response may additionally expose `phone_number` and the country `dial_code`.

`POST /api/provider/profile` is available only to a regular `user`. It accepts `country_id`, `category_ids`, nullable `headline`, nullable `biography`, `hour_price`, `currency`, `phone_number`, `timezone`, nullable `years_experience`, and optional `is_active`. Country, at least one distinct category, a unique phone number, and a valid IANA timezone are required. Currency, timezone, and headline are normalized before persistence. When `is_active` is omitted, the database default is `true`. Provider creation, category synchronization, biography persistence, and promotion to the `provider` role occur in one transaction and return `201`. The database enforces one provider record per user; stale or concurrent duplicate creation conflicts return `409` without exposing database details.

`PUT /api/provider/profile` uses the same marketplace fields to update an existing provider profile. It is provider-only and returns the shared `404` envelope if a provider-role account has no provider record.

Availability rules are provider-local wall times. A rule response contains `id`, `is_recurring`, nullable `day_of_week`, nullable `specific_date`, `start_time`, `end_time`, `slot_duration_minutes`, and `timezone`. `slot_duration_minutes` is restricted to `30`, `60`, or `90`; omitted legacy input defaults to `60`. The availability window must contain at least one complete slot. Overlapping recurring or one-time rules return `409`.

The provider frontend uses a monthly calendar as its primary availability editor: choose a date, start time, and fixed duration, then calculate the end time. Weekly recurring windows remain supported as a secondary scheduling mode. One-time availability is additive alongside recurring availability; it is not a blackout or date override.

`GET /api/providers/{id}/availability` requires provider-local `from_date` and `to_date` (`Y-m-d`) from today through 60 days ahead. It expands recurring rules, includes future one-time rules, divides each window into consecutive slots using that rule's `slot_duration_minutes`, discards shorter remainders, and subtracts pending and confirmed appointments using interval overlap. Each slot contains:

- provider-local `date`, `start_time`, `end_time`, and `timezone`
- canonical UTC `starts_at` and `ends_at` in ISO 8601 format
- `duration_minutes`, matching the exact elapsed time between `starts_at` and `ends_at`

`POST /api/appointments` accepts only:

```json
{
  "provider_id": 123,
  "starts_at": "2026-08-05T07:00:00Z",
  "duration_minutes": 90,
  "notes": "Optional, at most 1000 characters"
}
```

The timestamp may use `Z` or an explicit offset. `duration_minutes` is restricted to `30`, `60`, or `90` and defaults to `60` when omitted by a legacy client. The backend converts the timestamp to UTC and requires an exact currently calculated slot matching both `starts_at` and `duration_minutes` within the provider-local 60-day range. It uses the matched slot's canonical `ends_at`, snapshots the hourly price and currency, and creates `pending`. A missing, changed, deleted, duration-mismatched, inactive, or overlapping slot returns `409`; the backend never changes the requested duration or chooses another slot. The provider row is locked while the slot is checked and created to prevent concurrent overlapping bookings. Only `pending` and `confirmed` appointments block slots; adjacent intervals are allowed.

Appointment list/detail items expose:

- `id`, UTC `starts_at`, UTC `ends_at`, `duration_minutes`, `provider_timezone`, `status`, nullable `notes`
- `provider: { id, user: { id, name } }`
- `student: { id, name }`
- participant-only nullable `meeting_link`
- hourly `price_at_booking`, prorated `total_price`, `currency`, `payment_confirmed`, nullable `cancelled_by`, nullable `cancellation_note`

Students list/view only their appointments, providers only appointments for their provider record, and admins may list/view all. `GET /api/appointments` accepts `status`, `page`, and `per_page`, ordered by `starts_at DESC, id DESC`.

Supported transitions are:

- `pending -> confirmed`: owning provider, required valid `meeting_link`
- `pending|confirmed -> cancelled`: participating student or owning provider
- `confirmed -> completed`: owning provider
- `completed -> payment_confirmed=true`: owning provider, once
- `confirmed -> no_show`: owning provider, only after `starts_at`
### Admin


| Method | Endpoint                        | Description                  | Access |
|--------|---------------------------------|------------------------------|--------|
| GET    | `/api/admin/users`              | List all users               | Admin  |
| PUT    | `/api/admin/users/{id}/status`  | Block / suspend a user       | Admin  |
| POST   | `/api/admin/questions`          | Add new problem (title, type, statement, CP formats, driver_code/schema_sql) | Admin  |
| PUT    | `/api/admin/questions/{id}`     | Edit problem                  | Admin  |
| DELETE | `/api/admin/questions/{id}`     | Delete problem                | Admin  |
| GET    | `/api/admin/questions/{id}/test-cases`    | List all sample and hidden test cases for a question | Admin |
| POST   | `/api/admin/questions/{id}/test-cases`   | Add a test case (input/expected_output or expected_result) | Admin |
| DELETE | `/api/admin/test-cases/{id}`    | Remove a test case            | Admin  |
| POST   | `/api/admin/categories`         | Create category               | Admin  |
| POST   | `/api/admin/tags`               | Create tag                    | Admin  |
| POST   | `/api/admin/companies`          | Add company                   | Admin  |

For CP question creation, `input_format` and `output_format` are required
non-empty strings and `schema_sql` must be omitted. For SQL question creation,
`schema_sql` is a required non-empty string while `input_format`,
`output_format`, and language fields must be omitted. OOP questions must omit
`input_format`, `output_format`, and `schema_sql`.

The admin test-case list is paginated with validated `page` and `per_page`
parameters. It returns both sample and hidden cases in stable ID order. This
admin contract does not change `GET /api/questions/{id}`: authenticated students
still receive sample test cases only.

---

## 8. Frontend Pages

| Route                   | Page                             | Role     |
|-------------------------|----------------------------------|----------|
| `/`                     | Landing page                     | Public   |
| `/register`             | Register a regular user (no role choice) | Public   |
| `/login`                | Login                            | Public   |
| `/problems`             | Problem list with filters        | Auth     |
| `/problems/:id`         | Problem detail + Solve button    | Auth     |
| `/providers`            | Provider marketplace             | Auth     |
| `/providers/:id`        | Provider profile + booking       | Auth     |
| `/dashboard`            | User: solved problems, sessions    | User |
| `/dashboard/provider`   | Provider: sessions, earnings     | Provider |
| `/appointments/:id`     | Appointment detail + meeting link | Auth    |
| `/profile`              | Edit profile                     | Auth     |
| `/admin`                | Admin panel                      | Admin    |

---

## 9. Key Design Decisions

### Why switch from Codeforces to a self-hosted Piston judge?
Codeforces gave us sandboxing for free, but at the cost of full control: problems technically belong to CF's platform conventions, students leave the site to solve them, and grading is limited to whatever CF's Gym/API supports. Piston is an open-source sandbox (isolate + Docker) that we run ourselves — students never leave the platform, and we own the entire judging pipeline: test cases, verdicts, and question types beyond classic stdin/stdout (OOP, SQL). The tradeoff is real: Piston only executes code, it doesn't judge — we build and own that logic (see section 4.1) — and we now operate a sandboxing service ourselves rather than depending on someone else's.

### Why self-hosted Piston, not the public API?
As of Feb 2026, the public Piston API is no longer freely available for general use — access is granted at the maintainer's discretion for low-volume, non-commercial cases. For a real platform with real users, self-hosting via Docker is the only reliable option, and it's also what removes the old 5 requests/second rate limit the public API had.

### Why three question types (cp / oop / sql) instead of one generic judge?
Each type needs a different comparison strategy: cp/oop compare stdout text, sql compares parsed row sets (order usually shouldn't matter). Modeling `question_type` explicitly keeps the grading job simple — it branches once on type instead of trying to force every problem through one comparison method that doesn't fit all of them.

### Why a separate `driver_code` field for OOP problems?
Piston executes files, it has no concept of "call this method and check the return value." The driver is a normal program (written by admins) that imports the student's class, calls its methods, and prints results — so from Piston's point of view it's just another stdout-diffing job, same pipeline as CP.

### Why compare row sets instead of raw text for SQL?
A logically correct query can still fail a naive string diff due to row order, column order, or whitespace. Storing `expected_result` as structured JSON and comparing parsed rows (respecting `ORDER BY` only when the problem explicitly requires it) avoids penalizing correct answers for superficial formatting differences.

### Why email and not WhatsApp or in-app chat?
- WhatsApp Business API requires Meta approval and costs per message (via Twilio etc.)
- In-app real-time chat requires WebSocket infrastructure and adds significant scope
- Laravel Mail is free, built-in, and handles all booking notification needs for MVP
- Add WhatsApp or chat in Phase 2 based on user feedback

### Why Sanctum cookie/SPA auth instead of tokens or JWT?
React and the Laravel API are first-party and same-site, so a portable bearer token buys
nothing here. A session cookie is `httpOnly` (immune to XSS-based theft, unlike a token in
`localStorage`) and lives in the database, so admins can suspend or block a user and the
change takes effect immediately — a JWT would remain valid until expiry regardless. The
cost is CSRF exposure, handled by the `X-XSRF-TOKEN` header Sanctum issues via
`/sanctum/csrf-cookie`. Full flow in [4.3](#43-authentication-flow-sanctum-spa--cookie). If a
native mobile app is added later, Sanctum's token mode can run alongside cookie mode without
touching the web auth setup.

### Why skip Google Calendar for now?
Every user (student AND provider) would need to do Google OAuth. That's friction and complexity at registration. Email reminders cover the core need. Add optional calendar sync in Phase 2.

### Why `price_at_booking` and `currency` copied into appointments?
A provider might raise their hourly price after a booking is made. The appointment must preserve the hourly rate and currency that were agreed at booking time. `total_price` is derived from that snapshot and the persisted `starts_at`/`ends_at` duration, so 30-, 60-, and 90-minute appointments remain historically correct without a redundant duration or total column. This is standard e-commerce practice — snapshot prices, never reference live prices for historical records.

### Why `photo_path` instead of BLOB?
- BLOBs bloat the database size dramatically
- DB backups become huge and slow
- Images cannot be served via CDN from a BLOB
- File path + Laravel Storage (or S3) is the correct approach for any file

### Why `DECIMAL(10,2)` for prices?
`FLOAT` and `DOUBLE` have binary floating-point representation errors. `DECIMAL` is exact. Example: `FLOAT` might store `49.99` as `49.990002`. Never use `FLOAT` for money.

---

## 10. Development Phases

### Phase 1 — MVP
- [ ] Auth (register / login / profile)
- [ ] Self-hosted Piston instance (Docker) with core language packages installed
- [ ] Problem list with tag, difficulty, and type filters
- [ ] In-browser code editor + submission flow (cp question type first)
- [ ] Async grading job (queue → Piston → verdict → submissions table)
- [ ] OOP question type (driver_code harness support)
- [ ] Provider listing and profile
- [ ] Availability management
- [ ] Appointment booking + email notifications
- [ ] Admin panel for managing problems, users, companies

### Phase 2
- [ ] SQL question type (schema_sql + row-set comparison judging)
- [ ] Google Calendar sync (optional, provider can connect their account)
- [ ] WhatsApp notifications via Twilio
- [x] Reviews and ratings for providers
- [ ] Student progress heatmap (solved problems over time)
- [x] Problem sets and custom contest creation *(implemented as Sheets + full ICPC Contests — see §11)*
- [x] Coach role, editorials/tutorials, and public submission feed *(see §11)*

### Phase 3
- [ ] Internal payment gateway (Stripe)
- [ ] In-app real-time chat (Laravel Reverb / WebSockets)
- [ ] Collaborative code editor during interview sessions
- [ ] Video interview integration (Jitsi / Daily.co)
- [ ] AI-powered post-session feedback

---

## 11. Coach Capability, Editorials, Sheets & Contests

This section documents the coach feature set. The complete request/response contract for the
frontend lives in `docs/coach-feature/FRONTEND_INTEGRATION.md`.

### 11.1 Coach capability & application
- **Coach** is an additive capability (a `coaches` row), independent of `users.role` (see §3).
- Granted via an application reviewed by an admin, mirroring the provider flow but **without changing
  the role**: apply → admin approves → a `coaches` profile is created and expertise categories synced.
- Endpoints: `POST /api/coach/applications`, `GET /api/coach/application`, `GET|PUT /api/coach/profile`;
  admin `GET /api/admin/coach-applications[/{id}]`, `PUT .../{id}/approve`, `PUT .../{id}/reject`.

### 11.2 New tables
- `coaches` — `user_id` (unique), `bio?`, `codeforces_url?`, `leetcode_url?`, `github_url?`,
  `is_active`, timestamps, soft deletes. Pivot `category_coach`.
- `coach_applications` — `user_id`, `motivation`, `bio?`, three url columns, `category_ids` (json),
  `status` (`pending`/`approved`/`rejected`), `reviewed_by?`, `reviewed_at?`, `rejection_note?`.
- `questions` gains **`visibility`** (`public`/`private`, default `public`) and **`source_url`** (nullable).
  `questions.created_by` is now populated (author) and enforced for coach ownership.
- `tutorials` — one per question (unique `question_id`): `body` (rich text), `video_urls` (json array
  of `{url, title?}`), `created_by?`.
- `sheets` — `title`, `description?`, `visibility`, `created_by`, `group_id?`; pivot `sheet_question` (`position`).
- `contests` — `title`, `description?`, `created_by`, `group_id?`, `starts_at`, `ends_at`, `freeze_minutes`,
  `allow_virtual`, `is_team_based`, `penalty_per_wrong`, `status` (`draft`/`published`).
- `contest_problems` — `contest_id`, `question_id`, `alias` (A, B, …), `position`, `points`.
- `contest_participants` — `contest_id`, `user_id?`, `team_id?`, `type` (`individual`/`team`),
  `virtual_started_at?`.
- `contest_teams` + `contest_team_user` (`is_captain`) — team registration.
- `contest_submissions` — links a graded `submissions` row to its contest context
  (`contest_problem_id`, `participant_id`, `submitted_at`); the `submissions` table is unchanged.
- `groups` — `name`, `description?`, `created_by`, `visibility` (`public`/`private`), derived
  `join_policy` (`open` for public, `approval_required` for private), private `invite_token`,
  `registration_opens_at?`, `registration_closes_at?`. A coach/admin-owned container for sheets + contests.
- `group_members` — `group_id`, `user_id`, `status` (`pending`/`accepted`/`rejected`), `type`
  (`join_request`/`invitation`), `invited_by?`, `reviewed_by?`, `reviewed_at?`, `rejection_note?`;
  unique `(group_id, user_id)`.
- `contests`/`sheets` each gain a nullable **`group_id`** (FK, nulled on group delete) associating the
  row with a group.

### 11.3 Questions, tutorials, submissions
- **Question authoring** is now open to coaches and admins; a coach may edit/delete only questions they
  authored. `visibility` gates reads everywhere (public + own; admins see all); private problems 404/403
  to non-owners; the daily/recommended engine only surfaces public problems.
- **Tutorials** (LeetCode-style editorials): one per question, `GET|POST|PUT|DELETE
  /api/questions/{id}/tutorial`. Viewable by anyone who can view the question; writable by an admin or
  the authoring coach. POST upserts (1:1).
- **Submission feeds**: `GET /api/questions/{id}/submissions` lists one problem and
  `GET /api/submissions` lists attempts across all visible problems. Full source is gated by
  `can_view_source` (own rows always; others' only for admin / question author / a solver).

### 11.4 Sheets
- Curated ordered problem lists (coach + admin), `public`/`private`. `GET /api/sheets`,
  `GET /api/sheets/{id}`, `POST/PUT/DELETE /api/sheets[/{id}]`, and problem management
  `POST /api/sheets/{id}/problems`, `DELETE /api/sheets/{id}/problems/{question}`,
  `PUT /api/sheets/{id}/problems/order`. Viewing shows per-problem solved state; private problems inside
  a public sheet are hidden from non-owners. A sheet may belong to a group (§11.6), which restricts it to
  the group's members.

### 11.5 Contests (full ICPC)
- Coaches/admins create contests; users register individually (`POST /api/contests/{id}/register`) or as
  teams (`POST /api/contests/{id}/teams`), or run virtually (`POST /api/contests/{id}/virtual/start`).
- **Contest-scoped visibility override** — a contest problem may reference a private question, revealed
  only to admin/owner (always), to registered participants during the live window, and to everyone after
  the contest ends. Problem endpoints: `GET /api/contests/{id}/problems`,
  `GET /api/contests/{id}/problems/{alias}`, `POST` (add), `DELETE` (remove).
- **Submissions** during a contest: `POST /api/contests/{id}/problems/{alias}/submissions` (registered
  participants, live window only) — reuses the normal grading pipeline and records the contest link.
- **Standings**: `GET /api/contests/{id}/standings?mode=real|virtual` — ranked by problems solved then
  penalty (solve-minutes + `penalty_per_wrong` × rejected attempts before the solve), with per-problem
  first-solve flags, scoreboard **freeze** for non-privileged viewers in the final window, and separate
  **virtual** boards on each participant's own clock.
- A contest may belong to a group (§11.6), which restricts registration, virtual start, and problem
  access to the group's members (this holds even after the contest ends).

### 11.6 Groups (owner-managed cohorts)
- A **group** is a coach/admin-owned container for sheets and contests: `GET /api/groups`,
  `GET /api/groups/{id}`, `POST/PUT/DELETE /api/groups[/{id}]`.
- **Share-link flow**: an owner/admin retrieves the stable copyable link with
  `GET /api/groups/{id}/invite-link` and may send it manually by email or any other channel. The
  authenticated recipient follows the frontend link, which calls `POST /api/groups/join/{token}`.
  A public group accepts the recipient immediately; a private group creates a pending
  `join_request` for owner review. Link use respects the optional registration window, owners cannot
  join their own group, and invalid tokens return 404.
- **Name flow**: an owner/admin calls `POST /api/groups/{id}/invitations` with
  `{ name }` (the recipient's unique name handle). For a public group the existing account becomes
  accepted immediately. For a private group this creates a pending `invitation`; it does not grant
  membership until the recipient accepts. Recipients list pending invitations with
  `GET /api/group-invitations` and answer with `PUT /api/group-invitations/{invitation}/accept|decline`.
  Invitation records are visible and actionable only by their recipient.
- **Join-request review** (owner/admin): `GET /api/groups/{id}/members` (paginated, `?status=`
  filter), `PUT /api/groups/{id}/members/{member}/accept`, and `PUT .../reject` (optional `note`).
  These review actions apply only to pending share-link `join_request` rows; recipient-side name
  invitations cannot be accepted or rejected by the owner.
- **Visibility**: a group is listed/viewable to admins, its owner, anyone if `public`, and its accepted
  members. Both `GroupSummary` and `GroupDetail` carry the caller's `membership_status`,
  `is_member`, `is_owner`, and `can_manage`, so an owner is never presented with a join action.
  The member roster is owner/admin-only.
- **Group-scoped content**: attaching a contest/sheet to a group (`group_id` on create/update — only a
  group you own, else 403) makes it **members-only** — visible and usable (list, show, problems,
  registration, team registration, virtual start) solely by the group owner, accepted members, and
  admins. Standalone (`group_id` null) content keeps its normal public/published visibility. Deleting a
  group that still has attached contests/sheets is a 409 — detach them first.

---

*Version 1.0 — Backend: Laravel 13 | Frontend: React + TailwindCSS*
