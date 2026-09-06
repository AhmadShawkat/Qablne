# Frontend Integration Guide — Coach, Tutorials, Sheets, Public Submissions & ICPC Contests

**How to use this file:** paste it to the frontend assistant with an instruction like:

> "This is the API contract for a new backend feature set on the TechHire (Qablne) API. Build the
> frontend (React) to consume these endpoints. Follow the global conventions, request/response
> shapes, status codes, and behavioral rules exactly. Ask me before inventing any field or endpoint
> not listed here."

The backend is a Laravel REST API. Everything below is **new or changed** by this feature set; existing
endpoints (auth, questions library, provider marketplace, dashboards) are unchanged unless noted.

---

## 1. Global conventions

- **Base URL:** all paths are under `/api`.
- **Auth:** Sanctum **cookie/session (SPA)** — NOT bearer tokens. Flow:
  1. `GET /sanctum/csrf-cookie` (sets the XSRF cookie).
  2. `POST /api/auth/login` with `{ email, password }`.
  3. Every request must send cookies (`withCredentials: true` / `credentials: 'include'`) and header
     `Accept: application/json`. Axios sends the `X-XSRF-TOKEN` header automatically from the cookie.
  - `GET /api/auth/me` returns the current user; `POST /api/auth/logout` ends the session.
  - Unauthenticated protected calls return **401**.
- **Locale:** send `Accept-Language: en` or `ar` (or `ar-EG`) to localize `message` / validation text.
- **Success envelope:**
  ```json
  { "success": true, "message": "…", "data": … }
  ```
  Paginated lists also include:
  ```json
  "meta": { "current_page": 1, "per_page": 15, "total": 42, "last_page": 3, "from": 1, "to": 15 }
  ```
- **Error envelope:**
  ```json
  { "success": false, "message": "…", "errors": { "field": ["message"] } }  // 422 only
  { "success": false, "message": "…", "errors": null }                        // 403 / 404 / 409
  ```
- **Status codes used:** `200` ok, `201` created, `401` unauthenticated, `403` forbidden,
  `404` not found, `409` conflict (duplicate / bad state / closed window), `422` validation.
- **Pagination inputs (list endpoints):** `?page=`, `?per_page=` (default 15, max 100), `?search=`
  where supported. Invalid supported params return **422** (don't silently ignore).

---

## 2. Roles & capabilities (who sees what)

- Stored `role` is still one of `user` | `provider` | `admin` (unchanged).
- **"Coach" is an additive capability**, independent of `role`. A user can be a regular user AND a
  coach, or a provider AND a coach ("provider-coach"). Admins implicitly supersede coaches.
- **Detecting coach status on the frontend:** `GET /api/auth/me`, `POST /api/auth/login`, and
  `POST /api/auth/register` now return capability flags on the user payload:
  ```json
  { "id": 42, "name": "Sam", "email": "…", "role": "provider", "status": "available",
    "is_admin": false, "is_provider": true, "is_coach": true,   // ← gate coach/provider UI off these
    "profile": { … } }
  ```
  Use `data.is_coach` to show coach UI, `data.is_admin` for admin screens, etc. (You can still probe
  `GET /api/coach/profile` — `200`/`404`/`403` — for the full coach profile when you need it.)
- **Capability → UI gating:**
  - *Apply to be a coach:* any signed-in non-admin who isn't already a coach.
  - *Author questions / sheets / contests, add tutorials:* coaches and admins.
  - *Coach dashboard, "my questions":* coaches (and admins).
  - *Admin review of coach applications:* admins.

---

## 3. Coach application & profile

### Apply / view own application
- `POST /api/coach/applications` — apply to become a coach.
  - Body: `motivation` (required, 20–2000 chars), `bio?` (≤2000), `codeforces_url?`, `leetcode_url?`,
    `github_url?` (each a valid URL ≤500), `category_ids` (required array of ≥1 existing category ids).
  - `201` → `data` = application (see shape below).
  - `403` if the caller is an admin or already a coach.
  - `409` if a pending application already exists, or a soft-deleted coach profile exists.
- `GET /api/coach/application` — the caller's latest application. `200` or `404` (never applied).

**Application shape** (`data`):
```json
{
  "id": 1, "status": "pending",            // pending | approved | rejected
  "motivation": "…", "bio": "…",
  "codeforces_url": "https://…",           // key present ONLY when the user provided it
  "leetcode_url": "https://…",             // (same — omitted entirely when empty)
  "github_url": "https://…",               // (same)
  "category_ids": [3, 7],
  "rejection_note": null, "reviewed_at": null, "created_at": "2026-09-06T12:00:00.000000Z"
}
```
> ⚠️ The three link fields are **omitted from the JSON entirely when empty** — don't assume the keys exist.

### Own coach profile
- `GET /api/coach/profile` — `200` (coach) / `404` (not a coach) / `403` (admin).
- `PUT /api/coach/profile` — update own profile. Body: `bio?`, `codeforces_url?`, `leetcode_url?`,
  `github_url?`, `is_active?` (bool), `category_ids?` (array of ≥1 existing ids).

**Coach profile shape** (`data`):
```json
{
  "id": 5, "user": { "id": 42, "name": "Sam" },
  "bio": "…",
  "codeforces_url": "https://…",           // again: omitted when empty
  "leetcode_url": "https://…", "github_url": "https://…",
  "is_active": true,
  "categories": [ { "id": 3, "name": "Graphs" } ]
}
```

### Admin review
- `GET /api/admin/coach-applications` — paginated queue. `?status=pending|approved|rejected`.
- `GET /api/admin/coach-applications/{id}` — one application.
- `PUT /api/admin/coach-applications/{id}/approve` — approve (creates the coach profile). `409` if not pending.
- `PUT /api/admin/coach-applications/{id}/reject` — reject. Body: `note?` (≤500). `409` if not pending.
- All admin-only → `403` otherwise.

---

## 4. Coach-authored questions (+ visibility, source URL, dashboard)

Question authoring is now open to **coaches and admins** (previously admin-only). A coach may edit/delete
**only questions they authored**; admins may edit any.

### Write endpoints (policy-gated: admin or coach-owner)
- `POST /api/questions` — create a question.
- `PUT /api/questions/{question}` — update (coach: own only).
- `DELETE /api/questions/{question}` — delete (coach: own only).
- The legacy `POST|PUT|DELETE /api/admin/questions[...]` routes still exist and behave identically.

**Create/update body** (same as the existing admin question form, plus two new optional fields):
- `title` (required, unique), `question_type` (`cp`|`oop`|`sql`), `statement` (required),
  `constraints?`, `difficulty` (`easy`|`medium`|`hard`).
- CP only: `input_format`, `output_format` (required for `cp`, prohibited otherwise).
- SQL only: `schema_sql` (required for `sql`, prohibited otherwise), `is_ordered?` (bool).
- `time_limit_ms?`, `memory_limit_mb?`, `tags?[]`, `companies?[]`.
- CP/OOP languages: `allowed_languages[]` (+ `language_driver_codes` map, required for `oop`) — SQL sends none.
- **NEW** `visibility?` — `public` | `private`. **Optional; defaults to `public`.** (A coach "chooses"
  by sending it; omitting = public.)
- **NEW** `source_url?` — optional URL (≤500) of where the problem came from.
- `201` returns the created question model. `422` on validation. `403` if not coach/admin.

### Visibility rules (apply everywhere questions are read)
- **Public** questions: visible to everyone. **Private** questions: visible only to the author + admins.
- `GET /api/questions` (library) already filters to public + your own.
- `GET /api/questions/{id}` (detail) → **403** if the question is private and you're not the author/admin.
- The problem-of-the-day / recommendations only surface public questions.

### Question detail now includes (added fields in bold)
`GET /api/questions/{id}` `data`:
```json
{
  "id": 1, "title": "…", "question_type": "cp", "statement": "…",
  "constraints": "…", "input_format": "…", "output_format": "…",
  "schema_sql": null, "schema": null,
  "visibility": "public",                                  // NEW
  "source_url": "https://codeforces.com/…",                // NEW (nullable)
  "author": { "id": 42, "name": "Sam" },                   // NEW ("Admin"/null when unauthored)
  "difficulty": "easy", "time_limit_ms": 3000, "memory_limit_mb": 256,
  "tags": [], "companies": [], "languages": [], "allowed_languages": [], "sample_test_cases": []
}
```

### Coach dashboard ("my questions")
- `GET /api/coach/questions` — the caller's own questions across **all** visibilities.
  - Filters: `?difficulty=`, `?type=cp|oop|sql`, `?visibility=public|private`, `?tag=`, `?company=`,
    `?search=`, pagination. `403` if not coach/admin.
  - Each row:
    ```json
    { "id": 1, "title": "…", "question_type": "cp", "difficulty": "easy",
      "visibility": "private", "time_limit_ms": 3000, "memory_limit_mb": 256,
      "tags": [], "companies": [], "is_solved": false }
    ```

---

## 5. Tutorials (one editorial per question)

Each question has **at most one** tutorial (rich-text body + a list of videos). Visible to anyone who can
**view the question** (so a tutorial on a private problem is 403 to non-owners). Admins manage the tutorial
on any question; coaches only on the questions they authored.

- `GET /api/questions/{question}/tutorial` — `200` (tutorial) / `404` (none) / `403` (can't view the question).
- `POST /api/questions/{question}/tutorial` — create or **replace** (upsert). `201` on first create, `200` on replace.
  - Body: `body` (required, rich text/markdown), `video_urls?` — array of `{ "url": "https://…", "title": "…" }`
    (`url` required per item, ≤500; `title` optional ≤200).
- `PUT /api/questions/{question}/tutorial` — update. Body: `body?`, `video_urls?`. `404` if none yet.
- `DELETE /api/questions/{question}/tutorial` — remove. `404` if none.

**Tutorial shape** (`data`):
```json
{
  "id": 9, "question_id": 1, "body": "## Approach …",
  "video_urls": [ { "url": "https://youtube.com/…", "title": "Walkthrough" } ],
  "author": { "id": 42, "name": "Sam" },
  "created_at": "…Z", "updated_at": "…Z"
}
```

---

## 6. Public submissions feed (Codeforces-style, source gated)

`GET /api/questions/{question}/submissions` is now a **public feed** — everyone sees every submission's
verdict metadata and submitter. Full `source_code`/`stderr` is only included when the viewer may read it.

- Query: `?status=` (a submission status value), `?user_id=` (filter to one submitter), pagination. Invalid → 422.
- **Who can read the source of a row:** the viewer's **own** rows always; **others'** rows only if the viewer
  is an admin, authored the question, or has **solved** that question.
- Each row:
  ```json
  {
    "id": 100, "question_id": 1,
    "user": { "id": 7, "name": "Lee" },
    "language_id": 3, "status": "accepted",
    "time_ms": 120, "memory_kb": 2048,
    "can_view_source": true,             // use this to show/hide the "view code" button
    "source_code": "…",                  // present ONLY when can_view_source is true
    "stderr": null,                      // present ONLY when can_view_source is true
    "created_at": "…Z"
  }
  ```
  > When `can_view_source` is `false`, the `source_code` and `stderr` keys are **absent**.
- Unchanged: `POST /api/questions/{question}/submissions` (submit) and `GET /api/submissions/{id}`
  (single submission — still owner/admin only).

---

## 7. Sheets (curated ordered problem lists)

Coaches and admins curate ordered lists with `public`/`private` visibility. Owners edit only their own
sheets; admins any. When viewing a sheet, each problem carries the viewer's own solved state, and private
problems inside a public sheet are hidden from non-owners.

- `GET /api/sheets` — list (public + your own). `?visibility=public|private`, `?search=`, pagination.
  Row: `{ id, title, description, visibility, questions_count, creator: {id,name}, created_at }`.
- `GET /api/sheets/{sheet}` — detail. `403` if private and not owner/admin.
  ```json
  {
    "id": 4, "title": "DP Ladder", "description": "…", "visibility": "public",
    "creator": { "id": 42, "name": "Sam" },
    "problems": [
      { "position": 1, "question": { "id": 10, "title": "…", "difficulty": "easy", "question_type": "cp" },
        "is_solved": true }
    ],
    "created_at": "…Z"
  }
  ```
- `POST /api/sheets` — create (coach/admin). Body: `title` (required, ≤255), `description?` (≤2000),
  `visibility?` (`public`|`private`, default public).
- `PUT /api/sheets/{sheet}` — update own/any.
- `DELETE /api/sheets/{sheet}` — delete own/any.
- `POST /api/sheets/{sheet}/problems` — add a problem. Body: `question_id` (required, existing),
  `position?` (defaults to end). `409` if already in the sheet.
- `DELETE /api/sheets/{sheet}/problems/{question}` — remove a problem.
- `PUT /api/sheets/{sheet}/problems/order` — reorder. Body:
  `{ "items": [ { "question_id": 10, "position": 1 }, { "question_id": 12, "position": 2 } ] }`
  (positions and question_ids each distinct). `409` if an item isn't in the sheet; `422` on duplicate positions.
- Add/remove/reorder all return the refreshed sheet detail.

---

## 8. Contests (full ICPC)

Coaches and admins create contests; users register (individually or as teams) and submit during the
contest window; a live scoreboard ranks by ICPC rules.

### Contest lifecycle
- Stored `status`: `draft` | `published`. The API also returns a derived **`state`**:
  `draft` | `upcoming` | `running` | `ended` (computed from the clock). Drafts are visible only to the
  owner/admin.

### CRUD & registration
- `GET /api/contests` — list (published + your own drafts). `?status=draft|published`, `?search=`, pagination.
  Row (summary):
  ```json
  { "id": 1, "title": "Autumn Cup", "state": "upcoming",
    "starts_at": "…Z", "ends_at": "…Z", "is_team_based": false, "allow_virtual": true,
    "participants_count": 12, "creator": { "id": 42, "name": "Sam" } }
  ```
- `GET /api/contests/{contest}` — detail:
  ```json
  { "id": 1, "title": "…", "description": "…", "status": "published", "state": "running",
    "starts_at": "…Z", "ends_at": "…Z", "freeze_minutes": 30, "penalty_per_wrong": 20,
    "is_team_based": false, "allow_virtual": true, "participants_count": 12,
    "is_registered": true, "can_access_problems": true,      // use these to drive the UI
    "creator": { "id": 42, "name": "Sam" } }
  ```
- `POST /api/contests` — create (coach/admin). Body: `title` (required), `description?`,
  `starts_at` (required ISO, now-or-future), `ends_at` (required ISO, after start),
  `freeze_minutes?` (int ≥0, must be ≤ contest duration), `allow_virtual?` (bool), `is_team_based?` (bool),
  `penalty_per_wrong?` (int, default 20), `status?` (`draft`|`published`).
- `PUT /api/contests/{contest}` / `DELETE /api/contests/{contest}` — owner/admin.
- `POST /api/contests/{contest}/register` — register as an **individual**. `403` if draft or ended;
  `409` if already registered or the contest is team-based.
- `POST /api/contests/{contest}/teams` — register a **team** (team contests only). Body:
  `name` (required, unique per contest), `member_ids` (required array of user ids),
  `captain_id` (required; must be one of `member_ids`). `409` for non-team contest / a member already
  participating / duplicate team name; `422` if captain isn't a member. Returns:
  ```json
  { "id": 3, "contest_id": 1, "name": "Alpha",
    "members": [ { "id": 7, "name": "Lee", "is_captain": true }, { "id": 8, "name": "Ana", "is_captain": false } ] }
  ```
- `POST /api/contests/{contest}/virtual/start` — begin a personal **virtual** run (contest must have
  `allow_virtual: true`). `403` if not allowed; `409` if already participating. The participant then runs the
  contest on their own clock `[now, now + duration]` (works even after the real contest ended).

### Problems (visibility override + window gating)
Problems are only readable when you may see them: **admin/owner always**; during the live window **only
registered participants** (or a virtual participant within their own window); **everyone after the contest
ends**. A contest problem may reference a **private** question — it's revealed inside the contest under
these rules and nowhere else.

- `GET /api/contests/{contest}/problems` — the problem set. `403` while locked (before start / not
  registered). Rows: `{ alias, position, points, question: { id, title, difficulty }, is_solved }`.
- `GET /api/contests/{contest}/problems/{alias}` — one problem's **full statement** (same shape as the
  question detail in §4, embedded under `question`). `403` while locked; `404` for an unknown letter.
  ```json
  { "alias": "A", "points": 1, "position": 1, "question": { …full question detail… } }
  ```
- `POST /api/contests/{contest}/problems` — add a problem (owner/admin). Body: `question_id` (required),
  `alias?` (1–3 letters, auto-assigned A, B, … if omitted), `points?` (≥1, default 1), `position?`.
  A coach can only add a question they can **see** (own or public) → `403` otherwise; `409` on duplicate
  question or alias.
- `DELETE /api/contests/{contest}/problems/{alias}` — remove (owner/admin).

### Submitting inside a contest
- `POST /api/contests/{contest}/problems/{alias}/submissions` — submit to a contest problem.
  - Body: `source_code` (required); `language_id` (required for cp/oop, **prohibited** for sql).
  - Only **registered participants** may submit, and only while their window is open. `403` if not
    registered / not started; `409` if the window has closed; `404` for an unknown alias.
  - Reuses the normal grading pipeline — the returned submission starts as `pending` and is graded async.
  - **Team contests:** any team member submits; it's attributed to the team.

### Standings (live ICPC scoreboard)
- `GET /api/contests/{contest}/standings` — the scoreboard. `?mode=real` (default) or `?mode=virtual`.
  ```json
  {
    "contest_id": 1, "mode": "real", "frozen": false, "penalty_per_wrong": 20,
    "rows": [
      {
        "rank": 1,
        "participant": {
          "id": 5, "type": "individual",
          "user": { "id": 7, "name": "Lee" },      // null for team rows
          "team": null                              // { id, name, members[] } for team rows
        },
        "solved": 2, "penalty": 120,
        "problems": {
          "A": { "attempts": 3, "solved": true, "solve_time": 30, "is_first_solve": false, "frozen": false },
          "B": { "attempts": 1, "solved": true, "solve_time": 50, "is_first_solve": true,  "frozen": false }
        }
      }
    ]
  }
  ```
  - **Ranking:** by `solved` desc, then `penalty` asc (ties share a rank).
  - **Penalty** for a solved problem = solve-minutes-from-start + `penalty_per_wrong` × rejected attempts
    before the solve. `solve_time` is minutes from the participant's start.
  - **First solve:** `is_first_solve` marks the earliest solver of each problem — highlight it.
  - **Freeze:** when `frozen: true` (top-level), a non-privileged viewer inside the freeze window sees
    cells with `frozen: true` where late verdicts are hidden (show a "?"/pending style; `solved` reflects
    only pre-freeze results). Admin/owner always see the truth; the board unfreezes after the contest ends.
  - **Virtual:** `?mode=virtual` is a **separate board** for virtual participants on their own clocks; the
    default real board excludes them.

---

## 9. Cross-cutting behaviors to implement in the UI

- **Private content 403s** — treat `403` on a question/sheet/contest/tutorial as "you can't see this",
  not an error toast; hide the entity instead.
- **`can_view_source` / `can_access_problems` / `is_registered` flags** — drive buttons off these rather
  than re-deriving permissions client-side.
- **409 conflicts** carry a human `message` — surface it (already registered, duplicate, window closed, etc.).
- **Async grading** — a fresh submission is `pending`; poll `GET /api/questions/{id}/submissions` (or the
  single submission) until the status is final (`accepted`, `wrong_answer`, `tle`, `mle`, `runtime_error`,
  `compile_error`).
- **Times are ISO-8601 UTC** — render in the user's timezone; contest windows are server-authoritative.

---

## 10. Capability flags on the user payload

`GET /api/auth/me`, `POST /api/auth/login`, and `POST /api/auth/register` return `is_admin`,
`is_provider`, and `is_coach` booleans on the user object (see §2). Gate all coach/provider/admin UI off
these — no extra round-trips needed.

---

## 11. Suggested frontend surfaces to build

- **Become-a-coach:** application form + status page; admin review queue (approve/reject).
- **Coach dashboard:** "my questions" (with visibility toggle), question authoring form (adds a
  visibility step + optional source URL), tutorial editor per owned question.
- **Problem page additions:** a "Tutorial/Editorial" tab; a public "Submissions" tab (with source gated
  by `can_view_source`); show `source_url` as an "original problem" link when present.
- **Sheets:** browse/list, sheet detail with ordered problems + per-problem solved state, coach
  create/edit + drag-to-reorder.
- **Contests:** list; contest detail (register / start-virtual buttons driven by `is_registered`,
  `allow_virtual`, `state`); problem list + problem view (gated); in-contest submit; live standings with
  first-solve highlight and freeze handling; a separate virtual standings view.
