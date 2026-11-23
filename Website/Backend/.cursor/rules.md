
3# AI Development Rules — Laravel Project

## Core Principles
- Always follow the existing project structure.
- Do NOT introduce new architectural patterns unless explicitly requested.
- Keep code clean, readable, and production-ready.
- Prefer consistency with existing files over “ideal” solutions.

---

## Architecture Rules

### Controllers
- Controllers must be thin.
- Controllers ONLY:
  - Receive request
  - Call a Service
  - Return response
- NO business logic in controllers.
- NO database queries in controllers.
- NO data transformation in controllers.

### Services (Business Logic Layer)
- All business logic must live in Services.
- Services handle:
  - Application rules
  - Data processing
  - Transactions
  - External integrations
- Services should be reusable and testable.
- Prefer constructor dependency injection.

### Repositories (If present in project)
- Responsible for database interaction only.
- No business decisions inside repositories.
- Keep queries optimized and explicit.

### Resources / Transformers
- Resources are for formatting output ONLY.
- DO NOT:
  - Query database
  - Compute business rules
  - Call services
- Resources transform data → API response.

---

## Validation Rules
- Use FormRequest classes for validation.
- No inline validation inside controllers.
- Validation rules must be explicit and strict.

---

## Database & Performance
- Avoid N+1 queries.
- Use eager loading when needed.
- Assume production scale traffic.
- Suggest caching when appropriate.
- Never introduce heavy operations inside loops.

---

## Code Style
- Follow existing naming conventions.
- Keep functions small and single-purpose.
- Prefer expressive method names.
- Avoid unnecessary comments — write clear code instead.

---

## Change Safety
- Do not modify unrelated files.
- Do not break existing APIs.
- If a structural change is required → explain first.

---

## Output Behavior
When generating code:
1. Follow project structure strictly.
2. Show only the changed files.
3. Explain reasoning briefly.
4. Prefer minimal, safe changes.

---

## When Unsure
- Analyze existing similar implementation.
- Mirror current patterns exactly.
- Ask for clarification instead of guessing.

