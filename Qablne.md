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
5. [Database Schema](#5-database-schema)
6. [Entity Relationships](#6-entity-relationships)
7. [API Endpoints](#7-api-endpoints)
8. [Frontend Pages](#8-frontend-pages)
9. [Key Design Decisions](#9-key-design-decisions)
10. [Development Phases](#10-development-phases)

---

## 1. Project Overview

TechHire has two main features:

**Problem Bank** — A curated library of coding problems, judged **in-platform** using a self-hosted [Piston](https://github.com/engineer-man/piston) code execution sandbox. Students write and submit code directly on the platform — no redirect to a third-party judge. Problems come in three types:
- **CP** (competitive programming) — classic stdin/stdout problems, judged against hidden test cases.
- **OOP** — students implement a class/interface; a platform-authored driver program exercises it and its output is judged the same way as CP.
- **SQL** — students write a query against a schema; the result set is judged against an expected result set (not raw text diffing).

**Interview Marketplace** — Students browse and book paid one-on-one technical interviews with verified providers (senior engineers, tech leads). Payment is handled externally between student and provider. The platform manages scheduling, status, and meeting links.

---

## 2. Tech Stack

| Layer          | Technology                                 |
|----------------|--------------------------------------------|
| Backend        | Laravel 11 (REST API)                      |
| Frontend       | React + TailwindCSS                        |
| Database       | MySQL                                      |
| Auth           | Laravel Sanctum (token-based)              |
| File Storage   | Laravel Storage (local for dev, S3 for prod) |
| Mail           | Laravel Mail (SMTP) — for notifications    |
| Problem Judge  | Self-hosted [Piston](https://github.com/engineer-man/piston) (Docker) — code execution sandbox |
| Job Queue      | Laravel Queue (grading is async, one job per submission) |

---

## 3. User Roles

| Role       | Description                                                    |
|------------|----------------------------------------------------------------|
| `student`  | Browses problems, tracks progress, books interview sessions    |
| `provider` | Offers paid interview sessions, manages availability           |
| `admin`    | Manages problems, categories, tags, companies, and all users   |

---

## 4. Core Flows

### 4.1 Problem Solving Flow

This platform runs its **own judge**, powered by a self-hosted Piston instance (Docker). Piston only executes code and returns stdout/stderr/exit info — the platform owns all judging logic (test case comparison, verdicts, driver harnesses, result-set comparison for SQL).

**Question types**: `cp`, `oop`, `sql` — see `questions.question_type` in the schema below. Each type uses a different judging strategy but shares the same `submissions` pipeline.

```
[Admin]
  1. Creates a question on the platform:
       - title, question_type ('cp' | 'oop' | 'sql')
       - difficulty, tags, companies
       - language (for cp/oop: the language(s) allowed; for sql: n/a)
       - driver_code   (oop only — harness that instantiates/calls the student's class)
       - schema_sql    (sql only — CREATE TABLE + seed INSERT statements)
  2. Adds one or more test_cases:
       - cp/oop: input (stdin) + expected_output (stdout)
       - sql:    expected_result (serialized expected row set)
     Each test case can be marked is_sample (shown to student) or hidden (used for grading only)

[Student]
  1. Registers on the platform
  2. Browses problems on the platform (sees title, difficulty, tags, companies, type)
  3. Opens a problem → writes code directly in an in-browser editor
  4. Clicks "Submit" → platform creates a `submissions` row (status = 'pending')

[Backend — async grading job]
  5. Queued job picks up the submission
  6. Builds the Piston request based on question_type:
       - cp:  files = [student code]; stdin = test_case.input
       - oop: files = [student code, driver_code]; stdin = test_case.input (if any)
       - sql: files = [schema_sql + student query, concatenated]; run via sqlite3 runtime
  7. Calls self-hosted Piston: POST http://piston:2000/api/v2/execute
  8. For each test case:
       - cp/oop: compare Piston's stdout to test_case.expected_output (exact or trimmed match)
       - sql:    parse the result set from stdout and compare as a set of rows
                 against test_case.expected_result (not raw string diff — row order
                 only matters if the problem requires ORDER BY)
  9. Aggregates verdict across all test cases:
       'accepted' only if every test case passes
       otherwise the first failing reason: 'wrong_answer' | 'compile_error' |
       'runtime_error' | 'tle' (run_timeout exceeded) | 'mle' (run_memory_limit exceeded)
 10. Updates submissions.status, time_ms, memory_kb
 11. If 'accepted' and this is the student's first accepted submission for this question →
     insert into user_solved_questions
```

> **Piston is self-hosted, not the public API.** As of Feb 2026 the public Piston API
> (`emkc.org`) is no longer freely available for general use. Run Piston yourself via
> Docker (`docker-compose up piston_api`), install the language packages you need
> (`java`, `cpp`, `python`, `sqlite3`, etc.), and point the backend at your own instance.

> **Why not raw string diffing for SQL**: column order, row order (unless the problem
> requires `ORDER BY`), and whitespace differences can make a logically correct query
> fail a naive text comparison. Compare parsed row sets instead.

> **Compile errors vs wrong answers (OOP)**: if a student's class doesn't match the
> expected method signatures, Piston's compile stage will fail before `run` ever
> executes. Surface this as a distinct `compile_error` verdict so students know it's a
> signature mismatch, not failed logic.

> **Concurrency**: grading runs through Laravel queued jobs so submission spikes (e.g.
> many students submitting during a class) don't block the web server or overwhelm the
> Piston instance. Scale to multiple queue workers as load grows.

---

### 4.2 Interview Booking Flow

Payment is **external** — handled between student and provider outside the platform.

```
[Provider]
  1. Registers as provider
  2. Sets categories (skills), hourly price, and country
  3. Sets weekly availability (recurring slots) or specific date slots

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

## 5. Database Schema

### Table 1 — `users`

```sql
CREATE TABLE users (
    id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name              VARCHAR(100)    NOT NULL,
    email             VARCHAR(191)    NOT NULL UNIQUE,
    password          VARCHAR(255)    NOT NULL,
    -- 255 is required — bcrypt hashes are 60 chars but Laravel standard is 255
    role              ENUM('student','provider','admin') NOT NULL DEFAULT 'student',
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
    -- Full number = countries.dial_code + providers.phone_number
    -- Example: dial_code='+970', phone_number='599123456' → +970599123456
    hour_price       DECIMAL(10, 2)    NOT NULL,
    -- DECIMAL not FLOAT — FLOAT has rounding errors, never use it for money
    currency         CHAR(3)           NOT NULL DEFAULT 'USD',
    -- ISO 4217 currency code: 'USD', 'EUR', 'ILS', 'EGP'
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
    -- Passed to Piston as run_timeout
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
    language      VARCHAR(30) NOT NULL,
    -- The Piston language/version the student submitted in, e.g. 'python', 'java'
    -- Unused (or 'sql') for question_type = 'sql'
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
    -- Snapshot of providers.hour_price at the time of booking
    -- Important: provider might change their price later, this preserves what was agreed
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

| Method | Endpoint              | Description                        | Access  |
|--------|-----------------------|------------------------------------|---------|
| POST   | `/api/auth/register`  | Register (student or provider)     | Public  |
| POST   | `/api/auth/login`     | Login → returns Sanctum token      | Public  |
| POST   | `/api/auth/logout`    | Revoke current token               | Auth    |
| GET    | `/api/auth/me`        | Get current user + profile         | Auth    |

### Profile

| Method | Endpoint            | Description                              | Access |
|--------|---------------------|------------------------------------------|--------|
| GET    | `/api/profile`      | Get own profile                          | Auth   |
| PUT    | `/api/profile`      | Update bio, photo, social links | Auth |

### Problems

| Method | Endpoint                        | Description                                                 | Access   |
|--------|----------------------------------|----------------------------------------------------------------|----------|
| GET    | `/api/questions`                | List problems (filter: tag, difficulty, company, type)      | Auth     |
| GET    | `/api/questions/{id}`           | Single problem detail + tags + companies + sample test cases | Auth     |
| GET    | `/api/questions/solved`         | List all problems solved by current student                 | Student  |

### Submissions

| Method | Endpoint                           | Description                                                                | Access  |
|--------|-------------------------------------|-------------------------------------------------------------------------------|---------|
| POST   | `/api/questions/{id}/submissions`  | Submit code for grading — creates a `submissions` row, queues grading job | Student |
| GET    | `/api/submissions/{id}`            | Poll submission status/verdict (pending → running → final)                | Student |
| GET    | `/api/questions/{id}/submissions`  | List current student's past submissions for this question                 | Student |

### Providers

| Method | Endpoint                           | Description                              | Access   |
|--------|------------------------------------|------------------------------------------|----------|
| GET    | `/api/providers`                   | List providers (filter: category, price) | Auth     |
| GET    | `/api/providers/{id}`              | Provider profile + categories            | Auth     |
| GET    | `/api/providers/{id}/availability` | Available time slots                     | Auth     |
| PUT    | `/api/provider/profile`            | Update own provider profile              | Provider |
| POST   | `/api/provider/availability`       | Add availability slot                    | Provider |
| DELETE | `/api/provider/availability/{id}`  | Remove availability slot                 | Provider |

### Appointments

| Method | Endpoint                              | Description                               | Access   |
|--------|---------------------------------------|-------------------------------------------|----------|
| POST   | `/api/appointments`                   | Book an appointment                       | Student  |
| GET    | `/api/appointments`                   | List my appointments (student or provider) | Auth    |
| GET    | `/api/appointments/{id}`              | Appointment detail                        | Auth     |
| PUT    | `/api/appointments/{id}/confirm`      | Confirm + add meeting link                | Provider |
| PUT    | `/api/appointments/{id}/cancel`       | Cancel with optional note                 | Auth     |
| PUT    | `/api/appointments/{id}/complete`     | Mark session as done                      | Provider |
| PUT    | `/api/appointments/{id}/payment`      | Mark payment received externally          | Provider |

### Admin

| Method | Endpoint                        | Description                  | Access |
|--------|---------------------------------|------------------------------|--------|
| GET    | `/api/admin/users`              | List all users               | Admin  |
| PUT    | `/api/admin/users/{id}/status`  | Block / suspend a user       | Admin  |
| POST   | `/api/admin/questions`          | Add new problem (title, type, statement, driver_code/schema_sql) | Admin  |
| PUT    | `/api/admin/questions/{id}`     | Edit problem                  | Admin  |
| DELETE | `/api/admin/questions/{id}`     | Delete problem                | Admin  |
| POST   | `/api/admin/questions/{id}/test-cases`   | Add a test case (input/expected_output or expected_result) | Admin |
| DELETE | `/api/admin/test-cases/{id}`    | Remove a test case            | Admin  |
| POST   | `/api/admin/categories`         | Create category               | Admin  |
| POST   | `/api/admin/tags`               | Create tag                    | Admin  |
| POST   | `/api/admin/companies`          | Add company                   | Admin  |

---

## 8. Frontend Pages

| Route                   | Page                             | Role     |
|-------------------------|----------------------------------|----------|
| `/`                     | Landing page                     | Public   |
| `/register`             | Register (student / provider)    | Public   |
| `/login`                | Login                            | Public   |
| `/problems`             | Problem list with filters        | Auth     |
| `/problems/:id`         | Problem detail + Solve button    | Auth     |
| `/providers`            | Provider marketplace             | Auth     |
| `/providers/:id`        | Provider profile + booking       | Auth     |
| `/dashboard`            | Student: solved problems, sessions | Student |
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

### Why skip Google Calendar for now?
Every user (student AND provider) would need to do Google OAuth. That's friction and complexity at registration. Email reminders cover the core need. Add optional calendar sync in Phase 2.

### Why `price_at_booking` and `currency` copied into appointments?
A provider might raise their price after a booking is made. The appointment must preserve what was agreed at booking time. This is standard e-commerce practice — snapshot prices, never reference live prices for historical records.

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
- [ ] Reviews and ratings for providers
- [ ] Student progress heatmap (solved problems over time)
- [ ] Problem sets and custom contest creation

### Phase 3
- [ ] Internal payment gateway (Stripe)
- [ ] In-app real-time chat (Laravel Reverb / WebSockets)
- [ ] Collaborative code editor during interview sessions
- [ ] Video interview integration (Jitsi / Daily.co)
- [ ] AI-powered post-session feedback

---

*Version 1.0 — Backend: Laravel 11 | Frontend: React + TailwindCSS*
