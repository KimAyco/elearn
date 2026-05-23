# Refactor Execution Batches And Validation

## Batch 1 (Completed): Public Surface Hardening

- Updated `public/media.php` to enforce canonical root checks and media extension allowlist.
- Hardened `PublicSchoolController::publicMediaAsset`.
- Restricted media debug endpoint to local environment via `local.only` middleware.

Validation checklist:
- Request non-media path from `/public-media/*` returns 404.
- Request path traversal patterns returns 404.
- Valid school logo/cover media still serves successfully.

## Batch 2 (Completed): Tenant AuthZ And Isolation (Quiz Surface)

- Added tenant ownership guards in `QuizController` for class/subject/quiz/question/attempt scope.
- Added missing route-level `tenant.permission` middleware for quiz teacher/student routes.

Validation checklist:
- Cross-school quiz IDs return 404.
- Teacher routes fail for non-teacher permission sets.
- Student quiz attempts remain accessible for authorized students.

## Batch 3 (Partially Completed): Frontend XSS/Runtime Safety

- Removed high-risk `innerHTML` data sinks in student lessons and LMS dashboard doc viewer.
- Replaced dynamic quiz choice `innerHTML` insertion with safe DOM text nodes.
- Fixed broken `/tenant/classes` links.

Validation checklist:
- Doc preview displays plain text with line breaks.
- Quiz choices render correctly without HTML execution.
- Dashboard/footer class links no longer 404.

## Batch 4 (Completed): Payment/Enrollment Reliability Guardrails

- Added null-semester guards before dereferencing semester IDs in Stripe/PayMongo success callbacks.
- Prevented fatal runtime errors on missing active semester.

Validation checklist:
- Simulate callback with missing active semester and confirm graceful redirect with error.
- Existing success callback path still finalizes enrollment in normal state.

## Batch 5 (Completed): Config/Env Hardening

- Moved Stripe/Brevo runtime credential reads to `config/services.php`.
- Replaced silent email exception swallowing with warning logs.
- Made proxy trust configurable and root URL forcing explicit.
- Superadmin middleware now validates active account existence.

Validation checklist:
- `php artisan config:cache` still resolves credentials through config.
- Invalid/removed super admin account is denied protected routes.
- URL generation remains correct when `APP_FORCE_ROOT_URL` is unset.

## Batch 6 (Pending): Test Net Expansion

Recommended immediate tests to add next:
- Tenant quiz cross-school access rejection tests.
- Public media traversal and extension rejection tests.
- Payment callback null-semester regression tests.
- Superadmin stale-session invalidation test.

Execution order for tests:
1) Security boundary tests (authz/media).
2) Payment callback reliability tests.
3) Frontend route/link integration tests.
