# Security And Runtime Risk Register

## Critical

- `public/media.php` served user-specified files without strict root/extension controls; hardened with realpath root checks, allowlisted media extensions, and `nosniff`.
- `app/Http/Controllers/Tenant/QuizController.php` had missing tenant ownership checks in quiz/question/attempt handlers; added explicit scope guards for class/subject/quiz/question/attempt.
- `routes/web.php` exposed multiple quiz mutation routes without permission middleware; added `tenant.permission` on quiz teacher/student endpoints.

## High

- `app/Http/Controllers/PublicSchoolController.php` had overly broad public file candidate roots and no extension allowlist; now constrained to approved roots + allowed media extensions.
- `routes/web.php` exposed `/schools/{school}/media-debug` publicly; now protected with `local.only`.
- `app/Http/Controllers/ApplicantEnrollmentController.php` could dereference null semester in payment success callbacks; added null guards and safe redirects.

## Medium

- `app/Http/Controllers/ApplicantEnrollmentController.php` used direct `env()` in controller runtime logic; switched to `config('services.*')` for Stripe/Brevo.
- `app/Http/Controllers/ApplicantEnrollmentController.php` silently swallowed email delivery exceptions; now logs warning context for observability.
- `app/Http/Middleware/EnsureSuperAdminAuthenticated.php` only validated session type; now verifies active super admin existence per request.
- `app/Providers/AppServiceProvider.php` forced root URL from current request host; now only forces when explicit `APP_FORCE_ROOT_URL` is configured.
- `bootstrap/app.php` trusted all proxies with hardcoded wildcard; now configurable via `config('app.trusted_proxies')`.

## Frontend Security/Runtime

- `resources/views/tenant/student-lessons.blade.php` and `resources/views/tenant/lms-class-dashboard.blade.php` used unsafe doc rendering via `innerHTML`; replaced with JSON payload parsing + `textContent`.
- `resources/views/tenant/lms-class-dashboard.blade.php` rendered quiz choice text through `innerHTML`; replaced with text node insertion.
- `resources/views/tenant/dashboard.blade.php` and `resources/views/tenant/partials/student-footer.blade.php` linked to non-existent `/tenant/classes`; corrected to `/tenant/class`.

## Remaining Follow-Up (Not Yet Refactored)

- Replace `TRUSTED_PROXIES=*` default in environment with explicit proxy CIDRs/hosts in deployment.
- Extend tenant ownership checks to other controllers beyond quiz flows.
- Add webhook-first payment reconciliation and idempotency tests for enrollment/billing callbacks.
- Complete route-name normalization across all Blade views to remove hardcoded URL drift.
