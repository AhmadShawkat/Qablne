<div align="center">

# TechHire · _Qablne_

**A Laravel 13 REST API for a technical-interview platform — an in-platform coding judge and a marketplace for paid mock interviews.**

[![PHP 8.3](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)](https://laravel.com/)
[![Sanctum](https://img.shields.io/badge/Auth-Sanctum%20(cookie%2FSPA)-FF2D20?logo=laravel&logoColor=white)](https://laravel.com/docs/sanctum)
[![Pest](https://img.shields.io/badge/Tested%20with-Pest-5B9A68?logo=pestphp&logoColor=white)](https://pestphp.com/)
[![Piston](https://img.shields.io/badge/Judge-Self--hosted%20Piston-2496ED?logo=docker&logoColor=white)](https://github.com/engineer-man/piston)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](#license)

</div>

> [!NOTE]
> This repository is the **backend API only**. The React frontend lives in a separate repository.
> `Qablne.md` is the **product & contract source of truth** — schema, roles, and exact response shapes. Read it before changing any API behavior.

---

## Table of Contents

- [Overview](#overview)
- [Features](#features)
- [Tech stack](#tech-stack)
- [Getting started](#getting-started)
  - [Prerequisites](#prerequisites)
  - [Installation](#installation)
  - [Running the code judge (Piston)](#running-the-code-judge-piston)
- [Testing](#testing)
- [Architecture](#architecture)
- [The grading pipeline](#the-grading-pipeline)
- [Authentication](#authentication)
- [User roles & identity](#user-roles--identity)
- [API surface](#api-surface)
- [Project layout](#project-layout)
- [Working agreement](#working-agreement)
- [Further documentation](#further-documentation)
- [License](#license)

---

## Overview

TechHire (internal name **Qablne**) brings two products together behind one API:

🧑‍💻 **A coding problem judge** — a curated problem bank graded **entirely in-platform**, with no redirect to a third-party judge. Code is executed in a self-hosted [Piston](https://github.com/engineer-man/piston) sandbox (for `cp`/`oop`) or against an isolated in-memory SQLite database (for `sql`), and verdicts are computed by the platform's own logic.

🤝 **An interview marketplace** — students browse and book paid one-on-one technical interviews with verified **providers** (senior engineers, tech leads). The platform owns scheduling, availability, the appointment lifecycle, and reviews; payment is settled externally between the two parties.

Around the problem bank sit **sheets** (curated problem lists), **groups** (Codeforces-style membership containers), and **ICPC-style contests** with teams, virtual participation, and live standings.

---

## Features

### Problem judge
- **Three problem types, one lifecycle** — `cp`, `oop`, and `sql` share a single submission flow, status set, and result shape, differing only in the grading engine.
- **Asynchronous grading** — each submission is graded by a queued `GradingJob`, so submission spikes (e.g. a whole class submitting at once) never block the web server.
- **Sample runs** — `POST /questions/{id}/run` executes only the visible sample cases, with no submission row and no effect on solved progress.
- **Per-user progress** — first accepted submission records a solved-question row; dashboard endpoints expose progress and streaks.
- **Editorial tutorials** — one per question, authored by admins or the question's coach-author.

### Learning structures
- **Sheets** — ordered, curated problem lists authored by coaches and admins.
- **Groups** — private, Codeforces-style containers for sheets and contests, with invite links, name-handle invitations, and owner-managed membership (join → accept/reject).
- **Contests** — ICPC-style with registration, teams, virtual starts, freeze, and standings.

### Marketplace
- **Provider onboarding** via application + admin approval (no instant self-onboarding).
- **Calendar-first availability** with fixed 30/60/90-minute slots and optional weekly recurrence.
- **Appointment lifecycle** — book → confirm/cancel → complete, with payment and no-show handling.
- **Reviews** for providers.

### Platform
- **Coach capability** — an additive capability (not a role) granted via application + approval.
- **Admin management** — users, questions, test cases, and application review.
- **Reference data** — categories, tags, companies, countries, and languages.

---

## Tech stack

| Layer | Technology |
|-------|------------|
| Framework | **Laravel 13** (REST API) |
| Language | **PHP 8.3** |
| Authentication | **Laravel Sanctum** — cookie / SPA session-based (not bearer tokens) |
| Database | **MySQL** in production · in-memory **SQLite** in tests |
| Queue | Laravel Queue (`database`) — grading runs async, one job per submission |
| Code execution | Self-hosted **[Piston](https://github.com/engineer-man/piston)** sandbox (Docker) |
| Testing | **[Pest](https://pestphp.com/)** feature tests |
| Formatting | **[Laravel Pint](https://laravel.com/docs/pint)** |

---

## Getting started

### Prerequisites

- PHP **8.3+** with the standard Laravel extensions
- Composer
- MySQL 8+ for local development (the test suite uses SQLite automatically)
- Node.js + npm (bundled Vite assets)
- Docker — to run the Piston judge locally

### Installation

```bash
# 1. Install dependencies, create .env, generate a key, migrate, build assets
composer setup

# 2. Edit .env — point DB_* at your MySQL database and PISTON_URL at your judge
#    (see .env.example for every value)

# 3. Pull the available language runtimes from your Piston instance
php artisan languages:sync

# 4. (Optional) Reset and seed a complete connected demo dataset
php artisan qablne:install

# 5. Run the HTTP server, queue worker, and Vite together
composer dev
```

Verify it's up: `GET /api/ping` → `{ "message": "TechHire API is running." }`

> [!IMPORTANT]
> **Grading is asynchronous — a queue worker must be running** for submissions to leave the `pending` state. `composer dev` starts one for local development. In production, run a persistent worker instead of `queue:listen`:
>
> ```bash
> php artisan queue:work database --queue=default --tries=1 --timeout=120
> ```
>
> Keep `DB_QUEUE_RETRY_AFTER` greater than the worker's `--timeout` so a long grading job is never released and run twice.

### Running the code judge (Piston)

`cp` and `oop` submissions execute in a self-hosted Piston sandbox — the public `emkc.org` API is no longer freely available. Run Piston via Docker, install the language packages you need (`cpp`, `python`, `java`, `sqlite3`, …), then sync them into the `languages` table:

```bash
php artisan languages:sync
```

Configuration lives in `config/services.php` → `services.piston`:

| Env var | Purpose | Default |
|---------|---------|---------|
| `PISTON_URL` | Base URL of the Piston instance | `http://localhost:2000` |
| `PISTON_COMPILE_TIMEOUT_MS` | Compile timeout (service-level) | `10000` |
| `PISTON_SINGLE_FILE_LANGUAGES` | Runtimes whose package executes only the first file | `java` |

Per-run `time_limit_ms` and `memory_limit_mb` come from the question itself. For `oop` in single-file languages (e.g. Java's `java Main.java` mode), the driver harness and student code are **merged into one source file** before execution.

---

## Testing

Tests are **Pest feature tests** running on in-memory SQLite with `QUEUE_CONNECTION=sync`, so dispatched grading jobs run inline. Each test opts into `RefreshDatabase` individually — it is **not** applied globally.

```bash
composer test                                               # config:clear + full suite
php artisan test                                            # full suite
php artisan test --filter=SampleRun                         # by name substring
php artisan test tests/Feature/SubmissionGradingTest.php    # a single file
./vendor/bin/pint                                           # format (Laravel Pint)
```

The suite covers auth, authorization, validation, filtering, response shape, data isolation, and sensitive-field exclusion across every feature — ~70 feature test files spanning the judge, marketplace, groups, and contests.

---

## Architecture

Each request flows through thin, single-responsibility layers:

```
routes/api.php
     │
     ▼
Controller ──▶ FormRequest (validation) + Policy (authorization)
     │
     ▼
Service (domain logic / queries) ──▶ Model ──▶ API Resource ──▶ ApiResponse
```

| Layer | Directory | Responsibility |
|-------|-----------|----------------|
| **Controllers** | `app/Http/Controllers/Api` | Authorize, accept a validated request, call one service method, return via `ApiResponse`. No business logic. |
| **Services** | `app/Services` | All domain logic & queries. Most extend `BaseService` (`getAll/find/create/update/delete`, auto `scopeFilter`, deterministic `orderBy('id')`). `SubmissionService` owns grading. |
| **FormRequests** | `app/Http/Requests` | Validate everything — **including list/query/pagination params** (invalid supported params return `422`, never silently ignored). |
| **Policies** | `app/Policies` | All authorization. Auto-discovered (Laravel 13 convention). |
| **API Resources** | `app/Http/Resources` | Define the public contract and keep sensitive fields from leaking. |
| **Enums** | `app/Enums` | Backed string enums cast on models (`UserRole`, `SubmissionStatus`, `QuestionsType`, `ContestStatus`, `GroupMemberStatus`, …). |

### Response envelope

Every response is `{ success, message, data }`. Paginated responses add a `meta` block (`current_page`, `per_page`, `total`, `last_page`, `from`, `to`). Errors are `{ success, message, errors }`.

**409 Conflict** is used for stale slots, overlapping availability, duplicate providers, out-of-window renames, and invalid state transitions — thrown as exceptions and rendered to the envelope by the handler in `bootstrap/app.php`. All `api/*` exceptions render as JSON. User-facing strings are localized via `trans(...)` in `lang/`.

---

## The grading pipeline

The core domain. All three question types share one lifecycle and differ only in the engine `SubmissionService::evaluateForType` dispatches to.

```
POST /questions/{id}/submissions
        │  create pending row (owned by auth user) → dispatch GradingJob
        ▼
GradingJob (queued) → SubmissionService::grade → status: running
        │  load test cases in stable id order
        ▼
   ┌──────────────── evaluateForType ────────────────┐
   │ cp / oop → Piston /api/v2/execute per test case  │   verdict order:
   │            (stdout comparison)                   │   compile_error → tle → mle
   │ sql      → in-memory SQLite seeded from          │   → runtime_error → wrong_answer
   │            schema_sql (row-set comparison)       │   → accepted
   └──────────────────────────────────────────────────┘
        │  short-circuit on the FIRST failing case
        ▼
   accepted (all pass) ──▶ firstOrCreate user_solved_questions (first accept only, in a tx)
```

| Type | Test-case fields | Notes |
|------|------------------|-------|
| `cp` | `input` (stdin) + `expected_output` (trimmed stdout) | Pure stdin/stdout judging. |
| `oop` | `input` + `expected_output` | Adds a per-question+language `driver_code` harness. |
| `sql` | `expected_result` (JSON row set) | Unordered multiset by default; exact sequence when the question is `is_ordered`. `language_id` is `null`. |

`GradingJob::failed` marks any non-final submission `runtime_error`, so a submission is never left stuck. `POST /questions/{id}/run` reuses the same verdict logic against **sample cases only**.

**Submission statuses:** `pending` · `running` · `accepted` · `wrong_answer` · `compile_error` · `runtime_error` · `tle` · `mle` — where only `accepted` passes and only `pending`/`running` are non-final.

---

## Authentication

TechHire uses **Sanctum's cookie / SPA mode**, not token auth. The React app and API are a first-party, same-site pair, so auth is a Laravel session secured by an `httpOnly` cookie plus CSRF protection — no bearer token in `localStorage`.

```
React, on load   →  GET /sanctum/csrf-cookie        (sets XSRF-TOKEN + laravel_session)
React, login     →  POST /api/auth/login            (+ X-XSRF-TOKEN header)
React, requests  →  cookie sent automatically; auth:sanctum resolves the user
React, logout    →  POST /api/auth/logout           (session invalidated, token rotated)
```

Why cookie mode: `httpOnly` cookies survive XSS better than tokens, sessions live in the DB (so an admin suspending a user takes effect immediately), and token mode can run side-by-side later for a native app. The tradeoff is CSRF — every state-changing request must send `X-XSRF-TOKEN`.

---

## User roles & identity

The stored `users.role` column has three values — **`user`**, **`provider`**, **`admin`** — and problem-solving permissions are **cumulative** (providers and admins keep every standard member capability).

- Public registration always starts as **`user`**; a role can never be chosen at signup.
- **`provider`** — offers paid sessions; granted via application + admin approval.
- **`admin`** — manages the platform; assigned only through an administrative flow.
- **Coach** is an *additive capability, not a role* — a `coaches` profile row (application + approval), checked via `User::isCoach()`. Coaches author their own questions, tutorials, sheets, and contests; admins manage anything. Any combination is allowed (e.g. a "provider-coach").
- **Student** is a product persona, not a stored role.

The auth payload (`/auth/me`, `login`, `register`) exposes `is_admin`, `is_provider`, and `is_coach` booleans so the SPA can gate UI without extra round-trips.

**Name handle.** `users.name` is the single public handle used everywhere (groups, contests, standings, lookups): unique and restricted to `^[A-Za-z0-9_]{3,30}$`. It is immutable except once per calendar year during a fixed January 1–2 window; renames outside the window return `409`. Account status is one of `available` · `suspended` · `blocked`.

---

## API surface

All routes are prefixed `/api`. Everything except `ping`, `register`, and `login` requires Sanctum authentication.

| Area | Base path | Highlights |
|------|-----------|------------|
| Auth | `/auth/*` | register, login (throttled 5/min), logout, me |
| Questions | `/questions/*` | list, show, `solved`, `suggestions`; tutorials; submit & run |
| Submissions | `/submissions`, `/questions/{id}/submissions` | own history, poll status |
| Sheets | `/sheets/*` | curated problem lists (coach + admin author) |
| Groups | `/groups/*`, `/group-invitations/*` | membership, invite links, invitations |
| Contests | `/contests/*` | register, teams, virtual start, standings, problems, submissions |
| Providers | `/providers/*`, `/provider/*` | public profiles, reviews, availability; own profile & applications |
| Coaches | `/coach/*` | own profile, application, authoring dashboard |
| Appointments | `/appointments/*` | book, confirm, cancel, complete, payment, no-show |
| Reference | `/categories`, `/tags`, `/companies`, `/countries`, `/languages` | taxonomy & lookups |
| Dashboard | `/dashboard/*` | own progress, solved questions, streak |
| Admin | `/admin/*` | users, questions, test cases, application review |

See `routes/api.php` for the complete list and `Qablne.md` for exact request/response shapes.

---

## Project layout

```
app/
├── Console/Commands/      languages:sync · qablne:install
├── Enums/                 backed string enums cast on models
├── Http/
│   ├── Controllers/Api/   thin controllers
│   ├── Requests/          validation (incl. list/query params)
│   └── Resources/         public response contracts
├── Models/                31 Eloquent models
├── Policies/              authorization (auto-discovered)
└── Services/              domain logic (BaseService, SubmissionService, PistonService, …)
routes/api.php             the entire API surface
config/services.php        Piston configuration
database/migrations/       schema history
tests/Feature/             Pest feature tests
lang/                      localized user-facing strings
```

---

## Working agreement

From `AGENTS.md`:

- Get approval before creating branches, editing files, or running state-changing commands.
- Branch names: `features/<name>` or `Qablne/<name>`.
- Change only what the approved slice needs — no opportunistic refactors or new dependencies.
- Add/update Pest tests for auth, authorization, validation, filtering, response shape, data isolation, and sensitive-field exclusion. Run focused tests first, then the full suite.
- Never expose hidden test cases, driver code, schema SQL, submission internals, credentials, or pivot metadata.
- Prevent N+1 — eager-load relationships; compute per-user state in the main query.

---

## Further documentation

| File | What it is |
|------|------------|
| **`Qablne.md`** | **Product & contract source of truth** — schema, roles, endpoint response shapes, design rationale. Read it before changing API behavior. |
| `CLAUDE.md` | Repo working guide — architecture, commands, conventions. |
| `AGENTS.md` | Active working agreement (approval, branch naming, scope discipline). |
| `INSTRUCTIONS.md` | Historical only — **not** authoritative. |

When code and `Qablne.md` disagree, surface the conflict rather than silently guessing.

---

## License

Released under the [MIT License](https://opensource.org/licenses/MIT).
