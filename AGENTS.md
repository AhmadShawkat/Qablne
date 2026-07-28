# Qablne Repository Guidance

This file is the active guidance for agents working in this repository. Treat
`INSTRUCTIONS.md` as historical context only; do not use it as the controlling
instruction source.

## Collaboration and approval

- Explain what will change and why before making changes.
- Obtain the user's approval before creating a branch, editing files, running
  state-changing commands, or performing external actions.
- Use `features/<name>` or `Qablne/<name>` for branches when changes are approved.
- Do not commit, push, open a pull request, delete data, or alter unrelated work
  unless the user explicitly approves that action.
- Preserve existing user changes and stop to discuss genuine conflicts.

## Sources of truth

- Read `Qablne.md` for product behavior, schema, roles, and endpoint contracts.
- Inspect the current implementation before designing a change. The closest
  working code is the style reference.
- When documentation and code disagree, explain the conflict and obtain approval
  for the chosen behavior instead of silently guessing.

## Backend architecture

- This is Laravel 13 on PHP 8.3 with Pest feature tests.
- Keep controllers thin: authorize, consume validated input, call a service, and
  return through the shared `ApiResponse` methods.
- Use a dedicated Form Request whenever an endpoint needs strict validation,
  including query parameters that must return 422 when invalid.
- Keep authorization in policies and domain/query behavior in services or focused
  model scopes.
- Reuse `HasPagination`, `Filterable`, enums, relationships, and existing service
  methods when they fit. Do not duplicate shared behavior or broaden a shared
  abstraction for one endpoint without a demonstrated need.
- Use API Resources when an endpoint needs an explicit public response contract or
  must prevent sensitive model fields from leaking.
- Keep validation and success messages localized in the existing
  `resources/lang` files.
- Do not expose hidden test cases, source solutions, driver code, schema setup,
  submission internals, credentials, or pivot metadata.
- Prevent N+1 queries by eager loading relationships and calculating per-user
  state in the main query where practical.

## Scope and quality

- Change only files required by the approved slice. Do not refactor neighboring
  endpoints opportunistically.
- Prefer deterministic pagination with an explicit stable secondary ordering.
- Validate filter and pagination inputs; do not silently ignore invalid supported
  parameters.
- Do not add dependencies when Laravel or the existing code already provides the
  required behavior.
- Follow the formatting and naming style of the touched files. Do not perform
  broad mechanical formatting.

## Verification

- Add or update Pest feature tests for authentication, authorization, validation,
  filtering, response shape, data isolation, and sensitive-field exclusions.
- Tests use the configured in-memory SQLite database unless a task explicitly
  requires another environment.
- Run the focused tests first, then the full suite when the focused tests pass.
- Review `git diff` and `git status` before reporting completion.
- Report exactly what changed, what was tested, and any remaining limitation.
