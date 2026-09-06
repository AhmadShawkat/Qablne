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
| 2 | Coach application (apply → admin approve/reject) | ✅ done | `Qablne/coach-application` | _pending push_ |
| 3 | Coach questions + visibility + source_url + dashboard | todo | `Qablne/coach-questions` | — |
| 4 | Tutorials (1:1 per question) | todo | `Qablne/tutorials` | — |
| 5 | Public submissions list with gated source | todo | `Qablne/public-submissions` | — |
| 6 | Sheets (curated ordered lists) | todo | `Qablne/sheets` | — |
| 7A | Contests core + problems + registration + visibility override | todo | `Qablne/contests-core` | — |
| 7B | Contest submissions + standings + penalty + first-solve | todo | `Qablne/contests-standings` | — |
| 7C | Contest teams | todo | `Qablne/contests-teams` | — |
| 7D | Contest freeze + virtual participation | todo | `Qablne/contests-freeze-virtual` | — |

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
