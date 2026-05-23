# Frontend Sink And Runtime Drift Map

## Hardened Sinks

- `resources/views/tenant/student-lessons.blade.php`
  - Replaced `data-doc-content="{{ $m->content }}"` + `innerHTML` rendering.
  - New approach: JSON-encoded content + `textContent` with `white-space: pre-wrap`.

- `resources/views/tenant/lms-class-dashboard.blade.php`
  - Replaced doc preview `innerHTML` sink with JSON parse + `textContent`.
  - Replaced quiz choice label insertion via template-string `innerHTML` with DOM text node insertion.

## Runtime Link Drift Fixed

- `resources/views/tenant/dashboard.blade.php`
  - Updated `/tenant/classes` to existing list route `/tenant/class`.

- `resources/views/tenant/partials/student-footer.blade.php`
  - Updated `/tenant/classes` to existing list route `/tenant/class`.

## Known Remaining Frontend Refactor Targets

- Empty-action forms (`action=""`) in:
  - `resources/views/tenant/billing.blade.php`
  - `resources/views/tenant/discount.blade.php`
  - `resources/views/tenant/scholarship.blade.php`
  - `resources/views/tenant/student-wallet.blade.php`
  - `resources/views/tenant/lms-class-dashboard.blade.php`
- Convert to explicit route actions or guarded JS submit handlers with fail-safe behavior.

- Additional `innerHTML` occurrences in `resources/views/tenant/lms-class-dashboard.blade.php` are still used for UI scaffolding.
  - Review each occurrence to distinguish static trusted markup from data-bound values.
  - Prefer `textContent`/DOM APIs for any user/database-originating strings.
