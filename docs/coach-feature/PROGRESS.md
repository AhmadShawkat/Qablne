# Coach Feature — Progress Tracker

Single source of truth for the multi-slice coach feature. Design lives in the plan:
`C:\Users\ahmad\.claude\plans\i-want-to-add-linear-pizza.md`.

**Workflow:** one slice per session. On finishing a slice: run the focused test + full suite +
Pint, mark it ✅ here with branch + SHA, commit & push under the user's identity (`AhmadShawkat`,
**no Claude trailers**), then start a new session for the next slice.

**Note:** `tests/Feature/TagTest.php::it cascades delete to question_tag pivot rows` fails on
`main` too — a pre-existing, unrelated failure. Not introduced by this feature.

| # | Slice | Status | Branch | Commit |
|---|-------|--------|--------|--------|
| 1 | Coach capability foundation (additive) | ✅ done | `Qablne/coach-capability` | `154f086` |
| 2 | Coach application (apply → admin approve/reject) | ✅ done | `Qablne/coach-application` | `49248ee` |
| 3 | Coach questions + visibility + source_url + dashboard | ✅ done | `Qablne/coach-questions` | `4453cbc` |
| 4 | Tutorials (1:1 per question) | ✅ done | `Qablne/tutorials` | `4531b1d` |
| 5 | Public submissions list with gated source | ✅ done | `Qablne/public-submissions` | `5d3f9e2` |
| 6 | Sheets (curated ordered lists) | ✅ done | `Qablne/sheets` | `e67ecd9` |
| 7A | Contests core + problems + registration + visibility override | ✅ done | `Qablne/contests-core` | `affceb2` |
| 7B | Contest submissions + standings + penalty + first-solve | ✅ done | `Qablne/contests-standings` | `647a6cc` |
| 7C | Contest teams | ✅ done | `Qablne/contests-teams` | `08c9115` |
| 7D | Contest freeze + virtual participation | ✅ done | `Qablne/contests-freeze-virtual` | `0cbe5bd` |
| 8 | Usernames / handles (add-by-username foundation) | ✅ done | `Qablne/usernames` | _pending push_ |
| 9 | Private access lists (invite by username) for sheets & contests | todo | `Qablne/private-access-lists` | — |

**Addendum (Slices 8 & 9):** redefine `private` for sheets/contests as an **invite list** (owner + admin +
users added by username), Codeforces-style. Full design in the plan's "Addendum — Slices 8 & 9".

**🎉 All 7 slices complete.** Every branch is pushed; merge in order (1 → 7D). See the per-slice
notes below and the plan for the `Qablne.md` contract updates still to apply.

## Slice 1 — Coach capability foundation ✅

Coach modeled as an additive capability (a `coaches` row + `User::isCoach()`), independent of the
single-valued `users.role` column — so any combination (regular-coach, provider-coach) works and the
role is never mutated.

**Added:**
- `database/migrations/2026_09_06_000001_create_coaches_table.php` (user_id unique FK, bio, 3 profile
  urls, is_active, timestamps, softDeletes)
- `database/migrations/2026_09_06_000002_create_category_coach_table.php` (expertise pivot)
- `app/Models/Coach.php` (Filterable, SoftDeletes; `user()`, `categories()`, scopes)
- `app/Models/User.php` — `coach()` HasOne, `isCoach()` (relationLoaded-aware), `canAuthorQuestions()`
- `database/factories/CoachFactory.php`
- `tests/Feature/CoachCapabilityTest.php` (9 tests, all pass)

**Tests:** 533/534 pass (the 1 failure is the pre-existing `TagTest` one noted above).

## Slice 2 — Coach application ✅

Coach onboarding mirrors the provider application → admin-approval flow, but approval creates a
`Coach` profile **without touching `users.role`** (the one deliberate divergence). Providers may
apply; admins may not (they already supersede coaches). An active coach applying again gets 403 from
the policy; the service 409s only guard the race / soft-deleted-profile edge cases — same shape as
the provider flow.

**Added:**
- `app/Enums/CoachApplicationStatus.php`
- `database/migrations/2026_09_06_000010_create_coach_applications_table.php`
- `app/Models/CoachApplication.php`; `User::coachApplications()`
- Requests: `ApplyCoachRequest`, `ListCoachApplicationsRequest`, `RejectCoachApplicationRequest`,
  `UpdateCoachProfileRequest`
- Policies: `CoachApplicationPolicy`, `CoachPolicy`
- Services: `CoachApplicationService`, `CoachService` (createCoachProfile / getProfile / updateCoachProfile)
- Controllers: `CoachApplicationController`, `CoachController`
- Resources: `CoachApplicationResource`, `CoachProfileResource`
- Routes: `coach/` (profile GET/PUT, applications POST, application GET) + admin `coach-applications`
- Localization: `resources/lang/{en,ar}/coaches.php` + `models.php` (coach, coach_application)
- `database/factories/CoachApplicationFactory.php`
- Tests: `CoachApplicationTest` (17), `CoachProfileTest` (5) — all pass

**Tests:** 555/556 pass (only the pre-existing `TagTest` failure remains).

## Slice 3 — Coach questions + visibility + source_url + dashboard ✅

Coaches author questions they own (`created_by`), edit/delete only their own, and choose
public/private per question. Added an optional `source_url`. Coaches get an authoring dashboard.

**Key decisions:**
- `visibility` is **optional on input, defaulting to `public`** (the DB column default). Making it
  *required* would have broken existing admin create tests (full-payload create expects 201; the
  non-admin create expects 403, but validation runs before the policy so a missing required field
  would 422 first). Optional-with-default is non-breaking and coaches still choose.
- New questions always set `created_by` to the author (admins included → enables "my questions").
- Visibility is enforced in SQL via `Question::scopeVisibleTo` (public OR own; admins see all),
  applied before pagination so `meta.total` stays correct. Also applied to `/api/questions/solved`.
- The **suggestion service** (`daily` + `recommended`) is constrained to public questions so a
  private problem can't leak as problem-of-the-day or a recommendation.
- `visibility` is exposed on the **coach dashboard only**, via a dedicated
  `OwnedQuestionSummaryResource` — NOT added to the shared `QuestionSummaryResource`, so the public
  library / dashboard-solved contracts (and their tests) are unchanged.

**Added / changed:**
- `app/Enums/QuestionVisibility.php`
- `database/migrations/2026_09_06_000020_add_authorship_to_questions_table.php` (visibility, source_url, composite index)
- `Question`: fillable + cast + `scopeVisibleTo`
- `QuestionPolicy`: view = admin|public|owner; create = admin|coach; update/delete = admin|owner
- `QuestionService`: `getLibrary(User)` visibility filter + `getOwnedByCoach`; `loadDetail` eager-loads creator
- `QuestionSuggestionService`: public-only
- Requests: `CreateQuestionRequest`/`UpdateQuestionRequest` (+visibility, +source_url), new `ListOwnedQuestionsRequest`
- `QuestionController`: `store` records author; new `mine`; `index`/`solved` respect visibility
- Resources: `QuestionDetailResource` (+visibility, source_url, author); new `OwnedQuestionSummaryResource`
- Routes: `POST/PUT/DELETE /api/questions` (policy-gated), `GET /api/coach/questions`; `/api/admin/questions*` kept
- Localization: `messages.validation` (visibility/source_url) en+ar; `QuestionFactory` (+visibility, `private()`, `authoredBy()`)
- Tests: `CoachQuestionTest` (14) — all pass

**Tests:** 570/571 pass (only the pre-existing `TagTest` failure remains).

## Slice 4 — Tutorials (1:1 per question) ✅

Each question has at most one tutorial (editorial): rich-text `body` + a JSON list of
`{url, title?}` videos. Enforced 1:1 by a unique `question_id`. Admins manage the tutorial on any
question; a coach only on the questions they authored.

**Key decisions:**
- **Viewing is gated by the question's own visibility**, not a separate rule: the show endpoint
  authorizes `view` on the *question* via `QuestionPolicy`, so a tutorial on a private problem is
  403 to non-owners (never leaks the private problem's editorial). This resolved the open question
  from the plan (tutorials are "visible to all" only for questions the viewer can already see).
- POST is an **upsert** (`updateOrCreate` on `question_id`): first write 201, subsequent writes 200
  and replace — keeps strict 1:1 without a separate 409 path.
- `video_urls` stored as JSON `[{url, title?}]` (cast to array), matching the existing JSON-column
  convention; no extra table.

**Added:**
- `database/migrations/2026_09_06_000030_create_tutorials_table.php` (unique question_id, body, video_urls json, created_by)
- `app/Models/Tutorial.php`; `Question::tutorial()` HasOne
- `app/Policies/TutorialPolicy.php` (create(User,Question) / update / delete = admin || question author)
- Requests: `StoreTutorialRequest`, `UpdateTutorialRequest`
- `app/Services/TutorialService.php` (upsertForQuestion / updateTutorial)
- `app/Http/Resources/TutorialResource.php`
- `app/Http/Controllers/Api/TutorialController.php` (show/store/update/destroy keyed by {question})
- Routes: `GET/POST/PUT/DELETE /api/questions/{question}/tutorial`
- Localization: `resources/lang/{en,ar}/tutorials.php` + `models.php` (tutorial)
- `database/factories/TutorialFactory.php`
- Tests: `TutorialTest` (10) — all pass

**Tests:** 580/581 pass (only the pre-existing `TagTest` failure remains).

## Slice 5 — Public submissions list with gated source ✅

The per-question submissions feed is now public (Codeforces-style): everyone sees each
submission's verdict metadata and submitter identity. Full `source_code`/`stderr` is included only
when the viewer may read it — their own rows always, and others' only if the viewer is an admin,
authored the question, or has already solved it.

**Key decisions:**
- The `can_view_source` decision is computed **once per page** in the controller (one
  `user_solved_questions` existence check + admin/author checks), then stamped per row as an
  attribute — **no N+1**. Own rows are always visible regardless.
- Introduced a dedicated **`SubmissionListResource`** (adds `user`, `can_view_source`, conditional
  `source_code`/`stderr`). The single-submission detail (`GET /api/submissions/{id}`) and its
  `SubmissionResource` are **unchanged** — that endpoint stays admin/owner-only, so its source was
  never public.
- Added `status` + `user_id` query filters (validated → 422).
- **Contract change:** the existing `SubmissionTest` "lists only the authenticated account's
  history" test was rewritten to "lists everyone's submissions" (the intended new behavior).

**Added / changed:**
- `app/Http/Requests/ListQuestionSubmissionsRequest.php` (status, user_id filters)
- `app/Http/Resources/SubmissionListResource.php` (gated source)
- `SubmissionController::index`: public list, page-level source gate, eager-load user, filters
- Localization: `messages.validation` submission_status_in / submission_user_id_* (en+ar)
- Tests: new `PublicSubmissionsTest` (7); `SubmissionTest` index test updated — all pass

**Tests:** 587/588 pass (only the pre-existing `TagTest` failure remains).

## Slice 6 — Sheets (curated ordered lists) ✅

Coaches and admins curate ordered problem lists with public/private visibility. Viewers see their
own per-problem solved state; owners edit only their own sheets (admins any).

**Key decisions:**
- Sheet visibility mirrors question visibility (reuses `QuestionVisibility` + a `scopeVisibleTo`).
- **Nested problem visibility:** a sheet's problem list is filtered by the *viewer's* question
  visibility (`loadForView` applies `Question::scopeVisibleTo`), so a private problem placed in a
  public sheet stays hidden from non-owners. `questions_count` is likewise scoped to visible
  problems, so the count matches the list.
- Per-problem `is_solved` computed via a single `withExists` scoped to the viewer — no N+1.
- Pivot table is `sheet_question` with an explicit `position`; ordering via
  `->orderBy('sheet_question.position')`. Add appends at max+1; reorder validates every item
  belongs to the sheet (409 otherwise) inside a transaction.

**Added:**
- Migrations `create_sheets_table`, `create_sheet_question_table`
- `app/Models/Sheet.php` (Filterable, `creator`, `questions` withPivot, `scopeVisibleTo`)
- `app/Policies/SheetPolicy.php` (view = admin|public|owner; create = admin|coach; update/delete/manageProblems = admin|owner)
- Requests: `StoreSheetRequest`, `UpdateSheetRequest`, `ListSheetsRequest`, `AddSheetProblemRequest`, `ReorderSheetRequest`
- `app/Services/SheetService.php` (getAllVisible / createForOwner / addProblem / removeProblem / reorder / loadForView)
- Resources: `SheetSummaryResource`, `SheetDetailResource`
- `app/Http/Controllers/Api/SheetController.php`
- Routes: `sheets/` (CRUD + `problems` add/remove + `problems/order`)
- Localization: `resources/lang/{en,ar}/sheets.php` + `models.php` (sheet)
- `database/factories/SheetFactory.php` (+ `private()`, `ownedBy()`)
- Tests: `SheetTest` (10) — all pass

**Tests:** 597/598 pass (only the pre-existing `TagTest` failure remains).

## Slice 7A — Contests core + problems + registration + visibility override ✅

The ICPC contest foundation: coaches/admins create contests (draft/published, individual or team,
freeze + virtual flags carried for later stages), attach questions as lettered problems, and users
register as individuals. Contest lifecycle state (draft/upcoming/running/ended) is **derived from
the clock**, not stored.

**Key decisions:**
- **Contest-scoped visibility override** (`ContestService::canAccessProblems`) is the only place a
  private/unpublished question is revealed: admin/owner always; before start → locked; during the
  live window → registered participants only; after end → public. The problem-view endpoints use a
  dedicated `ContestProblemResource` that bypasses the global question visibility (access already
  authorized), exposing statement/samples but never hidden test cases.
- **Adding a problem is gated by the actor's own question visibility** (`authorize('view', $question)`)
  so a coach can't add — and thereby leak — someone else's private problem. Admins add any.
- Aliases auto-assign spreadsheet-style (A..Z, AA..); duplicate question or alias → 409.
- Individual registration only here; team contests reject it with 409 (teams arrive in 7C). The
  `contest_participants.team_id` column exists now but its FK is deferred to 7C.
- `contest_problems` has no timestamps (`$timestamps = false`).

**Added:**
- Enums `ContestStatus`, `ContestParticipantType`
- Migrations `create_contests_table`, `create_contest_problems_table`, `create_contest_participants_table`
- Models `Contest` (lifecycle helpers, `scopeVisibleTo`), `ContestProblem`, `ContestParticipant`
- `ContestPolicy` (view = admin|owner|published; create = admin|coach; manage/register gated)
- `ContestService` (getAllVisible / createForOwner / addProblem / removeProblem / registerIndividual / canAccessProblems / findProblemByAlias / alias generator)
- Requests: `StoreContestRequest` (timing + freeze≤duration), `UpdateContestRequest`, `AddContestProblemRequest`, `ListContestsRequest`
- Resources: `ContestSummaryResource`, `ContestDetailResource`, `ContestProblemSummaryResource`, `ContestProblemResource`
- Controllers: `ContestController`, `ContestProblemController`
- Routes: `contests/` (CRUD + register + problems index/show/add/remove)
- Localization: `resources/lang/{en,ar}/contests.php` + `models.php` (contest, contest_problem)
- Factories: `ContestFactory` (draft/running/ended/teamBased/ownedBy), `ContestProblemFactory`, `ContestParticipantFactory`
- Tests: `ContestCoreTest` (13) — all pass

**Tests:** 610/611 pass (only the pre-existing `TagTest` failure remains).

## Slice 7B — Contest submissions + standings + penalty + first-solve ✅

Participants submit to contest problems through the normal grading pipeline; a `contest_submissions`
link table ties each submission to its contest context (the `submissions` table is untouched). A
standings service computes the live ICPC scoreboard.

**Key decisions:**
- **Submissions reuse `SubmissionService::create` + `GradingJob`** unchanged; the contest link is a
  separate row. Only registered participants may submit, and only while the contest is live (before
  start → 403 locked; after end → 409 over).
- **Standings math:** rank by solved desc, then penalty asc, then earliest last-solve. Penalty for a
  solved problem = solve-minutes-from-start + `penalty_per_wrong` × rejected attempts *before* the
  solve; attempts after the solve and unsolved problems don't add penalty; pending/running verdicts
  are ignored. Per-problem first-solve is flagged. Standard competition ranking (ties share a rank).
- Computed in **bounded queries** (one join over `contest_submissions`+`submissions`, aggregated in
  PHP) — no N+1. The start clock already reads `virtual_started_at` when present, so 7D's virtual
  standings drop in without reworking the math.
- A dedicated `CreateContestSubmissionRequest` resolves the target question from the contest+alias
  (mirrors the normal submission validation); an unknown alias validates minimally and 404s in the
  controller.

**Added:**
- `database/migrations/2026_09_06_000053_create_contest_submissions_table.php`
- `app/Models/ContestSubmission.php`
- `ContestService`: `participantFor` / `assertCanSubmit` / `recordContestSubmission`
- `app/Services/ContestStandingsService.php` (the scoreboard algorithm)
- `app/Http/Requests/CreateContestSubmissionRequest.php`
- `app/Http/Controllers/Api/ContestSubmissionController.php`; `ContestController::standings`
- Routes: `POST /contests/{contest}/problems/{alias}/submissions`, `GET /contests/{contest}/standings`
- Localization: `contests.php` not_registered / contest_over / standings_retrieved (en+ar)
- `database/factories/ContestSubmissionFactory.php`
- Tests: `ContestStandingsTest` (6), `ContestSubmissionTest` (4) — all pass

**Tests:** 620/621 pass (only the pre-existing `TagTest` failure remains).

## Slice 7C — Contest teams ✅

Team contests: register a named team of members with a captain; members compete as one participant.

**Key decisions:**
- **Participation is resolved team-aware** (`ContestService::participantFor`): a user's individual
  registration OR the team participant of a team they belong to. So `assertCanSubmit`,
  `canAccessProblems`, and `isParticipant` all work transparently for team members, and a member's
  submission is attributed to the **team** participant.
- **Standings are transparent to teams** — they already key on `participant_id`; the service just
  loads `team.members` and shapes a `team` block (name + members) alongside `user`.
- One-team-or-registration-per-user-per-contest enforced in a locked transaction (checks both
  existing individual participants and existing team memberships); unique team name per contest
  (DB unique + 409); captain must be one of the members (422).
- The `contest_participants.team_id` FK is added only on non-SQLite drivers (SQLite can't
  `ALTER TABLE ADD FOREIGN KEY`); the relation works without the DB constraint in tests.
- **Deferred:** live roster editing before start (captain add/remove members) — registration +
  participation + standings are complete; roster edits can be a follow-up.

**Added:**
- Migrations `create_contest_teams_table` (+ participant team_id FK where supported), `create_contest_team_user_table`
- `app/Models/ContestTeam.php`; `ContestParticipant::team()`
- `ContestService::registerTeam` + team-aware `participantFor`/`isParticipant`
- `RegisterTeamRequest`, `ContestTeamResource`, `ContestTeamController`
- Standings service loads + shapes team participants
- Route `POST /contests/{contest}/teams`; localization (en+ar); `ContestTeamFactory`
- Tests: `ContestTeamTest` (7) — all pass

**Tests:** 627/628 pass (only the pre-existing `TagTest` failure remains).

## Slice 7D — Contest freeze + virtual participation ✅

Completes ICPC: the classic scoreboard freeze and personal virtual runs.

**Key decisions:**
- **Freeze:** the standings service takes the viewer and a mode. In real mode, when `freeze_minutes`
  > 0 and the clock is inside `[freezeStart, ends_at)`, a **non-privileged** viewer's cells hide any
  verdict submitted after the freeze (marked `frozen: true`); solved/penalty reflect only pre-freeze
  results, and per-problem first-solve is computed from revealed accepts only. Admin/owner always see
  the live truth; the board unfreezes for everyone once the contest ends.
- **Virtual participation:** `POST /contests/{contest}/virtual/start` creates a participant with
  `virtual_started_at = now` (requires `allow_virtual`; 409 if already participating). Problem access
  and submission windows became **participant-aware** (`windowOpenFor`): virtual participants run on
  their own `[virtual_started_at, +duration]` clock — so they can play after the real contest ended —
  while real participants use the contest window. `assertCanSubmit`/`canAccessProblems` were
  refactored accordingly (7A/7B/7C behavior preserved — full suite still green).
- **Separate boards:** `?mode=virtual` scores only virtual participants (on their own clocks) and the
  default real board excludes them, so virtual runs never mutate the real standings. The standings
  math needed no change — 7B already keyed the start clock off `virtual_started_at`.

**Added / changed:**
- `ContestService`: `startVirtual`, `windowOpenFor`; window-aware `assertCanSubmit` + `canAccessProblems`
- `ContestStandingsService::compute(contest, viewer, mode)` — freeze cutoff + real/virtual filtering + `frozen` flags
- `ContestController`: `virtualStart`; `standings` now passes viewer + `?mode`
- Route `POST /contests/{contest}/virtual/start`; localization virtual_started / virtual_not_allowed (en+ar)
- Tests: `ContestFreezeVirtualTest` (5) — all pass (uses `Carbon::setTestNow` to drive the clock)

**Tests:** 632/633 pass (only the pre-existing `TagTest` failure remains).

---

## Feature complete

All 7 slices are implemented, tested, and pushed as branches `Qablne/coach-capability` →
`Qablne/contests-freeze-virtual`. Suite: **632/633** (the one failure, `TagTest`, pre-exists on
`main`). Still outstanding (product/docs, not code): update `Qablne.md` per the conflicts listed in
the plan (coach capability, coach-authored questions, question `visibility`/`source_url`, public
submissions, sheets + full ICPC contests). Optional follow-ups noted in-slice: contest team roster
editing before start (7C).

## Slice 8 — Usernames / handles ✅

Groundwork for "add by username": a real unique `username` handle on users, **required at signup**,
existing users **backfilled** with a generated handle, editable in profile. Exposed on /me, login,
register, the submissions feed, and standings; a lookup endpoint resolves a handle for the add-access UI.

**Key decisions:**
- The column is `nullable unique` at the DB level so the prod backfill is safe; new signups are
  application-required (`RegisterFormRequest`). Backfill generates `slug(name)_id` (id suffix = unique).
- One central fix — `UserFactory` defaults a unique username — keeps all ~40 user-creating test files
  green. The existing `AuthRegistrationRoleTest` got the new field.
- `username` lives on `users`, so `ProfileController::update` applies it there (out of `ProfileService`).

**Added / changed:** `add_username_to_users` migration (+backfill); `User` fillable;
`RegisterFormRequest` + `AuthService::register`; `UpdateProfileRequest` + `ProfileController`
(username edit); `UserLookupController` + route `GET /api/users/by-username/{username}`; username in
`SubmissionListResource` + standings; `UserFactory`; en+ar validation strings; `UsernameTest` (6).

**Tests:** 640/641 pass (only the pre-existing `TagTest` failure remains).

**Tests:** 640/641 pass (only the pre-existing `++` failure remains).
