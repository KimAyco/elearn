# Route Permission Matrix (Priority Surface)

This matrix focuses on public/auth/tenant-superadmin routes with highest security and runtime impact.

| Area | Route Pattern | Middleware | Intended Role/Scope | Controller Guard Status |
|---|---|---|---|---|
| Public media | `/public-media/{path}` | none | public media read only | Hardened candidate roots + extension allowlist in `PublicSchoolController::publicMediaAsset` |
| Public media debug | `/schools/{school}/media-debug` | `local.only` | local diagnostics only | Local-env gated in middleware and controller |
| Tenant quiz create | `/tenant/lms/classes/{classGroup}/{subject}/quizzes` | `tenant.context`, `tenant.permission:teacher.content.manage` | teacher content management in active school | Added class/subject school ownership checks |
| Tenant quiz add question | `/tenant/lms/quizzes/{quiz}/questions` | `tenant.context`, `tenant.permission:teacher.content.manage` | teacher content management | Added quiz school ownership checks |
| Tenant quiz delete question | `/tenant/lms/quizzes/questions/{question}` | `tenant.context`, `tenant.permission:teacher.content.manage` | teacher content management | Added question->quiz school ownership checks |
| Tenant quiz publish | `/tenant/lms/quizzes/{quiz}/publish` | `tenant.context`, `tenant.permission:teacher.content.manage` | teacher content management | Added quiz scope validation |
| Tenant quiz results | `/tenant/lms/quizzes/{quiz}/results` | `tenant.context`, `tenant.permission:teacher.content.manage` | teacher grading/review | Added quiz scope validation |
| Tenant essay grade | `/tenant/lms/attempts/{attempt}/grade` | `tenant.context`, `tenant.permission:teacher.content.manage` | teacher grading | Added attempt->quiz scope validation |
| Tenant student quiz show/start/submit | `/tenant/lms/quizzes/{quiz}[/(start|submit)]` | `tenant.context`, `tenant.permission:student.records.view` | student in active tenant school | Added quiz scope validation |
| Tenant gradebook | `/tenant/lms/classes/{classGroup}/{subject}/gradebook` | `tenant.context`, `tenant.permission:teacher.content.manage` | teacher class gradebook | Added class/subject school ownership checks |
| Superadmin protected area | `/superadmin/*` | `superadmin.auth` | active super admin only | Middleware now validates DB existence + active status |

## Matrix Gaps To Address Next

- Build full controller-to-route ownership matrix for `TenantPortalController`, `ClearanceController`, and `DocumentRequestController`.
- Normalize all tenant/student links to named routes (current mix of hardcoded URLs remains across views).
- Add explicit tenant permission middleware to any remaining high-impact write routes without role constraints.
