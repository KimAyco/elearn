

<?php $__env->startSection('title', 'Admin Tools - School Portal'); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('tenant.partials.tenant-mock-ui', [], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<div class="app-shell tenant-ui-mock">
    <?php echo $__env->make('tenant.partials.sidebar', ['active' => 'admin', 'sidebarClass' => 'sidebar--edu-mock'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="main-content">
        <?php echo $__env->make('tenant.partials.mock-topbar', [], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        <main class="page-body admin-dashboard">
            <div class="page-header">
                <div class="breadcrumb">
                    <a href="<?php echo e(url('/tenant/dashboard')); ?>">Dashboard</a>
                    <span class="breadcrumb-sep">&gt;</span>
                    <span>Admin Tools</span>
                </div>
                <h1>School Admin & Curriculum Management</h1>
                <p>Manage academic structure, courses, subjects, offerings, and school staff assignments.</p>
            </div>

            <?php if(session('status')): ?>
                <div class="alert success">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                    <span><?php echo e(session('status')); ?></span>
                </div>
            <?php endif; ?>

            <?php if($errors->any()): ?>
                <div class="alert error">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                    <span><?php echo e($errors->first()); ?></span>
                </div>
            <?php endif; ?>

            
            <div data-tabs="admin-tabs">
            <div class="tabs">
                <a class="tab-btn <?php echo e(($activeAdminTab ?? 'structure') === 'structure' ? 'active' : ''); ?>" data-tab="structure" href="<?php echo e(url('/tenant/admin')); ?>">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>
                    </svg>
                    Academic Structure
                </a>
                <a class="tab-btn <?php echo e(($activeAdminTab ?? 'structure') === 'subjects' ? 'active' : ''); ?>" data-tab="subjects" href="<?php echo e(url('/tenant/admin/subjects')); ?>">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                    </svg>
                    Subjects
                </a>
                <a class="tab-btn <?php echo e(($activeAdminTab ?? 'structure') === 'classes' ? 'active' : ''); ?>" data-tab="classes" href="<?php echo e(url('/tenant/admin/classes')); ?>">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="16" rx="2"></rect><path d="M8 2v4"></path><path d="M16 2v4"></path><path d="M3 10h18"></path>
                    </svg>
                    Classes
                </a>
                <a class="tab-btn <?php echo e(($activeAdminTab ?? 'structure') === 'roles' ? 'active' : ''); ?>" data-tab="roles" href="<?php echo e(url('/tenant/admin/roles')); ?>">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                    School Staffs
                </a>
                <a class="tab-btn <?php echo e(($activeAdminTab ?? 'structure') === 'students' ? 'active' : ''); ?>" data-tab="students" href="<?php echo e(url('/tenant/admin/students')); ?>">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>
                    </svg>
                    Students
                </a>
            </div>

            
            <div class="tab-panel <?php echo e(($activeAdminTab ?? 'structure') === 'structure' ? 'active' : ''); ?>" data-panel="structure">
                <?php if (! empty($isBrandNewSchool)): ?>
                    <div class="ai-setup-banner">
                        <div class="ai-setup-banner__icon" aria-hidden="true">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 2l2.39 4.84L20 8l-4 3.9.94 5.5L12 14.77 7.06 17.4 8 11.9 4 8l5.61-1.16z"/>
                            </svg>
                        </div>
                        <div class="ai-setup-banner__body">
                            <h3>Set up your school with AI</h3>
                            <p>Your school doesn't have any departments, programs, or subjects yet. Let the AI assistant draft them for you in minutes — you can review and edit everything before saving.</p>
                            <div class="ai-setup-banner__actions">
                                <button type="button" class="btn primary js-ai-setup-open">Start AI setup</button>
                                <a href="<?php echo e(url('/tenant/admin/structure/add')); ?>" class="btn ghost">Set up manually</a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="admin-structure-fab-row">
                    <a
                        href="<?php echo e(url('/tenant/admin/structure/add')); ?>"
                        class="btn primary admin-structure-fab"
                        title="Create new departments and programs"
                    >
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/><path d="M12 11v6"/><path d="M9 14h6"/>
                        </svg>
                        Add Department &amp; Program
                    </a>
                    <button
                        type="button"
                        class="btn ghost admin-structure-ai-btn js-ai-setup-open"
                        title="Use the AI assistant to draft departments, programs, subjects, or curriculum"
                    >
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 2l2.39 4.84L20 8l-4 3.9.94 5.5L12 14.77 7.06 17.4 8 11.9 4 8l5.61-1.16z"/>
                        </svg>
                        AI Setup
                    </button>
                </div>

                
                <div class="card structure-card">
                    <div class="structure-card-header">
                        <h2 class="structure-card-title">Academic Structure</h2>
                        <div class="structure-card-meta">
                            <span class="structure-meta-pill"><?php echo e($departments->count()); ?> departments</span>
                            <span class="structure-meta-pill"><?php echo e($programs->count()); ?> programs</span>
                        </div>
                    </div>
                    <div class="tree-wrap structure-tree">
                        <?php
                            $schoolName = $colleges->first()->name ?? 'School';
                        ?>
                        <details class="tree-school" open>
                            <summary class="tree-school-summary">
                                <span class="tree-node-dot school"></span>
                                <span class="tree-school-name"><?php echo e($schoolName); ?></span>
                            </summary>
                            <div class="tree-children">
                                <?php $__empty_1 = true; $__currentLoopData = $departments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <details class="tree-department" open>
                                        <summary class="tree-department-summary">
                                            <span class="tree-node-dot department"></span>
                                            <span class="tree-department-name"><?php echo e($d->name); ?></span>
                                            <span class="tree-department-count"><?php echo e($programs->where('department_id', $d->id)->count()); ?> programs</span>
                                            <?php
                                                $deptDeans = $deansByDepartmentId[$d->id] ?? [];
                                                $deptPopoverId = 'dean-popover-' . $d->id;
                                            ?>
                                            <?php if(!empty($deptDeans)): ?>
                                                <span class="tree-department-dean">
                                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;opacity:0.7;"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                                    <?php echo e(implode(', ', $deptDeans)); ?>

                                                </span>
                                            <?php else: ?>
                                                <span class="tree-department-dean tree-department-dean--none">No dean assigned</span>
                                            <?php endif; ?>
                                            <button type="button"
                                                    class="dean-edit-btn"
                                                    title="Set dean for this department"
                                                    onclick="event.preventDefault(); event.stopPropagation(); toggleDeanPopover('<?php echo e($deptPopoverId); ?>')">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                            </button>
                                        </summary>
                                        <div id="<?php echo e($deptPopoverId); ?>" class="dean-popover" style="display:none;" onclick="event.stopPropagation()">
                                            <div class="dean-popover-inner">
                                                <span class="dean-popover-title">Set Dean — <?php echo e($d->name); ?></span>
                                                <form method="post"
                                                      action="<?php echo e(url('/tenant/admin/departments/' . $d->id . '/set-dean')); ?>"
                                                      class="dean-popover-form">
                                                    <?php echo csrf_field(); ?>
                                                    <select name="user_id" class="dean-popover-select" required>
                                                        <option value="">— Select a staff member —</option>
                                                        <?php foreach($managedUsers as $mu): ?>
                                                            <option value="<?php echo e((int) $mu['user']->id); ?>"
                                                                <?php echo e(in_array($mu['user']->full_name ?? '', $deptDeans) ? 'selected' : ''); ?>>
                                                                <?php echo e($mu['user']->full_name ?? ''); ?>

                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <div class="dean-popover-actions">
                                                        <button type="submit" class="btn sm primary">Save</button>
                                                        <?php if(!empty($deptDeans)): ?>
                                                            <button type="submit" name="clear" value="1" class="btn sm ghost"
                                                                    onclick="this.form.querySelector('[name=user_id]').removeAttribute('required');">
                                                                Remove dean
                                                            </button>
                                                        <?php endif; ?>
                                                        <button type="button" class="btn sm ghost" onclick="toggleDeanPopover('<?php echo e($deptPopoverId); ?>')">Cancel</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                        <div class="tree-program-list">
                                            <?php $__empty_2 = true; $__currentLoopData = $programs->where('department_id', $d->id); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_2 = false; ?>
                                                <?php
                                                    $programPanelId = 'program-plan-' . $p->id;
                                                    $programYearCount = max(1, min(8, (int) ($p->curriculum_year_count ?? 4)));
                                                    $programItems = $curriculumItems
                                                        ->where('program_id', $p->id)
                                                        ->sort(function ($a, $b) {
                                                            if ((int) $a->year_level !== (int) $b->year_level) {
                                                                return (int) $a->year_level <=> (int) $b->year_level;
                                                            }
                                                            $termOrder = ['1ST' => 1, '2ND' => 2, '3RD' => 3, '4TH' => 4, 'SUMMER' => 5];
                                                            $orderA = $termOrder[strtoupper(trim($a->semester->term_code ?? ''))] ?? 99;
                                                            $orderB = $termOrder[strtoupper(trim($b->semester->term_code ?? ''))] ?? 99;
                                                            if ($orderA !== $orderB) {
                                                                return $orderA <=> $orderB;
                                                            }
                                                            return (int) $a->id <=> (int) $b->id;
                                                        });
                                                    $programItemsByYear = $programItems->groupBy('year_level');
                                                    $programPlannedCount = $programItems->count();
                                                    $programSubjectsBank = $subjects->filter(
                                                        fn ($sub): bool => ($sub->status ?? 'active') === 'active'
                                                    );
                                                    $programActiveSubjectBankCount = $programSubjectsBank->count();
                                                    $programSubjects = $programSubjectsBank->filter(
                                                        fn ($sub): bool => ! $programItems->contains(
                                                            fn ($item): bool => (int) $item->subject_id === (int) $sub->id
                                                        )
                                                    );
                                                    $prospectusesForProgram = ($programProspectusesByProgramId[$p->id] ?? collect())->values();
                                                ?>
                                                <button
                                                    type="button"
                                                    class="tree-program-item program-plan-toggle"
                                                    data-target="<?php echo e($programPanelId); ?>"
                                                    aria-expanded="false"
                                                >
                                                    <span class="tree-node-dot program"></span>
                                                    <span class="tree-program-code"><?php echo e($p->code); ?></span>
                                                    <span class="tree-program-name"><?php echo e($p->name); ?></span>
                                                    <span class="tree-program-badge"><?php echo e(ucfirst($p->degree_level)); ?></span>
                                                    <span class="tree-program-badge"><?php echo e($programYearCount); ?> yrs</span>
                                                    <span class="tree-program-plan"><?php echo e($programPlannedCount); ?> planned</span>
                                                </button>
                                                <?php echo $__env->make('tenant.partials.program-curriculum-modal', [
                                                    'programPanelId' => $programPanelId,
                                                    'program' => $p,
                                                    'programYearCount' => $programYearCount,
                                                    'programItemsByYear' => $programItemsByYear,
                                                    'programPlannedCount' => $programPlannedCount,
                                                    'programSubjects' => $programSubjects,
                                                    'programActiveSubjectBankCount' => $programActiveSubjectBankCount,
                                                    'prospectusesForProgram' => $prospectusesForProgram,
                                                    'fixedSemesters' => $fixedSemesters,
                                                ], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_2): ?>
                                                <div class="text-muted">No programs in this department yet.</div>
                                            <?php endif; ?>
                                        </div>
                                    </details>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <div class="text-muted">No departments yet. Add one above.</div>
                                <?php endif; ?>
                            </div>
                        </details>
                    </div>
                </div>
            </div>

            
            <div class="tab-panel <?php echo e(($activeAdminTab ?? 'structure') === 'subjects' ? 'active' : ''); ?>" data-panel="subjects">
                <button
                    type="button"
                    class="btn primary admin-subject-fab"
                    data-role-modal-open="subject-bank-modal"
                    title="Add a new subject to the bank"
                >
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                    </svg>
                    Subject Bank
                </button>

                <div id="subject-bank-modal" class="role-form-modal" hidden>
                    <div class="role-form-dialog" role="dialog" aria-modal="true" aria-label="Subject Bank">
                        <div class="card-header">
                            <h2>Subject Bank</h2>
                            <button type="button" class="btn sm ghost" data-role-modal-close>Close</button>
                        </div>
                        <form method="post" action="<?php echo e(url('/tenant/admin/subjects')); ?>" class="stack">
                            <?php echo csrf_field(); ?>
                            <div class="form-group">
                                <label>Department (Optional)</label>
                                <select name="department_id">
                                    <option value="">General</option>
                                    <?php $__currentLoopData = $departments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($d->id); ?>"><?php echo e($d->name); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                            <div class="inline">
                                <div class="form-group">
                                    <label>Subject Code</label>
                                    <input name="code" required placeholder="e.g. MATH101">
                                </div>
                                <div class="form-group">
                                    <label>Units</label>
                                    <input name="units" type="number" step="0.1" min="0.1" value="3" required>
                                </div>
                                <div class="form-group" data-subject-default-unit-price="<?php echo e($pricePerCourseUnit !== null ? number_format((float) $pricePerCourseUnit, 2, '.', '') : ''); ?>">
                                    <label>Price per course unit (PHP)</label>
                                    <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                                        <input name="price_per_course_unit_effective" type="number" step="0.01" min="0" style="width:8rem;" value="<?php echo e($pricePerCourseUnit !== null ? number_format((float) $pricePerCourseUnit, 2, '.', '') : ''); ?>" placeholder="<?php echo e($pricePerCourseUnit === null ? 'Set Finance rate or enter' : ''); ?>">
                                        <?php if ($pricePerCourseUnit !== null): ?>
                                            <button type="button" class="btn sm ghost" data-action="use-default-subject-unit-price">Use default price</button>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($pricePerCourseUnit === null): ?>
                                        <p class="text-muted">No school Finance per-unit rate yet; enter a rate here or set Finance first.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Title</label>
                                <input name="title" required placeholder="e.g. College Algebra">
                            </div>
                            <div class="inline">
                                <div class="form-group">
                                    <label>Weekly Hours</label>
                                    <input name="weekly_hours" type="number" step="0.1" min="0.1" value="3" required>
                                </div>
                                <div class="form-group">
                                    <label>Duration (Weeks)</label>
                                    <input name="duration_weeks" type="number" min="1" value="9" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Prerequisites (Optional)</label>
                                @include('tenant.partials.subject-prerequisites-picker', [
                                    'pickerId' => 'subject-prereq-new',
                                    'candidates' => $subjects->sortBy('code')->values(),
                                    'selectedIds' => [],
                                ])
                            </div>
                            <button class="btn success" type="submit">Add to Subject Bank</button>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2>Subject Bank Catalog</h2>
                        <span class="badge blue"><?php echo e($subjects->count()); ?> subjects</span>
                    </div>
                    <div class="table-wrap subject-bank-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Title</th>
                                    <th>Units</th>
                                    <th>Computed Price</th>
                                    <th>Hrs/Wk</th>
                                    <th>Weeks</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                    <?php $__empty_1 = true; $__currentLoopData = $subjects; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <?php
                                        $effectiveUnitRate = $s->price_per_course_unit_override !== null
                                            ? (float) $s->price_per_course_unit_override
                                            : ($pricePerCourseUnit !== null ? (float) $pricePerCourseUnit : null);
                                        $computedSubjectPrice = $effectiveUnitRate !== null
                                            ? round((float) $s->units * $effectiveUnitRate, 2)
                                            : (float) ($s->price_per_subject ?? 0);
                                    ?>
                                    <tr class="subject-row-toggle" data-role-modal-open="subject-edit-modal-<?php echo e($s->id); ?>" tabindex="0" role="button">
                                        <td><span class="badge blue"><?php echo e($s->code); ?></span></td>
                                        <td style="font-weight:500;"><?php echo e($s->title); ?></td>
                                        <td><?php echo e($s->units); ?></td>
                                        <td>PHP <?php echo e(number_format((float) $computedSubjectPrice, 2)); ?></td>
                                        <td><?php echo e($s->weekly_hours); ?></td>
                                        <td><?php echo e($s->duration_weeks); ?> wks</td>
                                        <td><span class="badge <?php echo e($s->status === 'active' ? 'green' : 'red'); ?>"><?php echo e($s->status); ?></span></td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <tr><td colspan="7" class="text-muted">No subjects in the bank yet. Add one above.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <?php $__currentLoopData = $subjects; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $subjectEditEffectiveUnit = $s->price_per_course_unit_override !== null
                            ? number_format((float) $s->price_per_course_unit_override, 2, '.', '')
                            : ($pricePerCourseUnit !== null ? number_format((float) $pricePerCourseUnit, 2, '.', '') : '');
                    ?>
                    <div id="subject-edit-modal-<?php echo e($s->id); ?>" class="role-form-modal" hidden>
                        <div class="role-form-dialog" role="dialog" aria-modal="true" aria-label="Edit Subject">
                            <div class="card-header">
                                <h2>Edit Subject: <?php echo e($s->code); ?></h2>
                                <button type="button" class="btn sm ghost" data-role-modal-close>Close</button>
                            </div>
                            <form method="post" action="<?php echo e(url('/tenant/admin/subjects/' . $s->id . '/update')); ?>" class="stack">
                                <?php echo csrf_field(); ?>
                                <div class="inline">
                                    <div class="form-group">
                                        <label>Department</label>
                                        <select name="department_id">
                                            <option value="">General</option>
                                            <?php $__currentLoopData = $departments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <option value="<?php echo e($d->id); ?>" <?php echo e((int) ($s->department_id ?? 0) === (int) $d->id ? 'selected' : ''); ?>><?php echo e($d->name); ?></option>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>Status</label>
                                        <select name="status" required>
                                            <option value="active" <?php echo e($s->status === 'active' ? 'selected' : ''); ?>>Active</option>
                                            <option value="inactive" <?php echo e($s->status === 'inactive' ? 'selected' : ''); ?>>Inactive</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="inline">
                                    <div class="form-group">
                                        <label>Subject Code</label>
                                        <input name="code" value="<?php echo e($s->code); ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Title</label>
                                        <input name="title" value="<?php echo e($s->title); ?>" required>
                                    </div>
                                </div>
                                <div class="inline">
                                    <div class="form-group">
                                        <label>Units</label>
                                        <input name="units" type="number" step="0.1" min="0.1" value="<?php echo e($s->units); ?>" required>
                                    </div>
                                    <div class="form-group" data-subject-default-unit-price="<?php echo e($pricePerCourseUnit !== null ? number_format((float) $pricePerCourseUnit, 2, '.', '') : ''); ?>">
                                        <label>Price per course unit (PHP)</label>
                                        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                                            <input name="price_per_course_unit_effective" type="number" step="0.01" min="0" style="width:8rem;" value="<?php echo e($subjectEditEffectiveUnit); ?>" placeholder="<?php echo e($pricePerCourseUnit === null && $s->price_per_course_unit_override === null ? 'Enter rate' : ''); ?>">
                                            <?php if ($pricePerCourseUnit !== null): ?>
                                                <button type="button" class="btn sm ghost" data-action="use-default-subject-unit-price">Use default price</button>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($pricePerCourseUnit === null): ?>
                                            <p class="text-muted">No Finance per-unit rate; this value is stored as the subject rate.</p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="form-group">
                                        <label>Weekly Hours</label>
                                        <input name="weekly_hours" type="number" step="0.1" min="0.1" value="<?php echo e($s->weekly_hours); ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Duration (Weeks)</label>
                                        <input name="duration_weeks" type="number" min="1" value="<?php echo e($s->duration_weeks); ?>" required>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Prerequisites (Optional)</label>
                                    @include('tenant.partials.subject-prerequisites-picker', [
                                        'pickerId' => 'subject-prereq-'.$s->id,
                                        'candidates' => $subjects->sortBy('code')->filter(fn ($sub) => (int) $sub->id !== (int) $s->id)->values(),
                                        'selectedIds' => $s->prerequisites->pluck('id')->map(fn ($id) => (int) $id)->all(),
                                    ])
                                </div>
                                <div style="display:flex; justify-content:flex-end; gap:8px;">
                                    <button class="btn primary sm" type="submit">Save Subject</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <script>
                (function () {
                    document.addEventListener('click', function (e) {
                        var btn = e.target.closest('[data-action="use-default-subject-unit-price"]');
                        if (!btn) return;
                        var wrap = btn.closest('[data-subject-default-unit-price]');
                        if (!wrap) return;
                        var def = wrap.getAttribute('data-subject-default-unit-price');
                        var inp = wrap.querySelector('input[name="price_per_course_unit_effective"]');
                        if (inp && def !== null && def !== '') {
                            inp.value = def;
                        }
                    });
                })();
                </script>
            </div>

            
            <div class="tab-panel" data-panel="offerings">
                <div class="grid cols-3 mb-20">
                    
                    <div class="card">
                        <div class="card-header">
                            <h2>
                                <div class="card-icon amber">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                                    </svg>
                                </div>
                                Add Academic Year
                            </h2>
                        </div>
                        <form method="post" action="<?php echo e(url('/tenant/admin/academic-years')); ?>" class="stack">
                            <?php echo csrf_field(); ?>
                            <div class="form-group">
                                <label>Name</label>
                                <input name="name" placeholder="2026-2027" required title="Format: YYYY-YYYY with the second year exactly one year after the first">
                            </div>
                            <div class="inline">
                                <div class="form-group">
                                    <label>Start Date</label>
                                    <input name="start_date" type="date" required>
                                </div>
                                <div class="form-group">
                                    <label>End Date</label>
                                    <input name="end_date" type="date" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status" required>
                                    <option value="planned">Planned</option>
                                    <option value="active">Active</option>
                                    <option value="closed">Closed</option>
                                </select>
                            </div>
                            <button class="btn primary" type="submit">Add Academic Year</button>
                        </form>
                    </div>

                    
                    <div class="card">
                        <div class="card-header">
                            <h2>
                                <div class="card-icon purple">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                                    </svg>
                                </div>
                                Add Semester
                            </h2>
                        </div>
                        <form method="post" action="<?php echo e(url('/tenant/admin/semesters')); ?>" class="stack">
                            <?php echo csrf_field(); ?>
                            <div class="form-group">
                                <label>Academic Year</label>
                                <select name="academic_year_id" required>
                                    <?php $__empty_1 = true; $__currentLoopData = $academicYears; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ay): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                        <option value="<?php echo e($ay->id); ?>"><?php echo e($ay->name); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                        <option value="">No academic years - create one first</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="inline">
                                <div class="form-group">
                                    <label>Term</label>
                                    <select name="term_code" required>
                                        <?php foreach($school->term_labels as $index => $label): ?>
                                            <?php $termCode = $school->term_codes[$index] ?? null; ?>
                                            <?php if($termCode): ?>
                                                <option value="<?php echo e($termCode); ?>"><?php echo e($label); ?></option>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Name</label>
                                    <input name="name" placeholder="1st Sem 2024-2025" required>
                                </div>
                            </div>
                            <div class="inline">
                                <div class="form-group">
                                    <label>Start Date</label>
                                    <input name="start_date" type="date" required>
                                </div>
                                <div class="form-group">
                                    <label>End Date</label>
                                    <input name="end_date" type="date" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status" required>
                                    <option value="planned">Planned</option>
                                    <option value="enrollment_open">Enrollment Open</option>
                                    <option value="in_progress">In Progress</option>
                                    <option value="closed">Closed</option>
                                </select>
                            </div>
                            <button class="btn primary" type="submit">Add Semester</button>
                        </form>
                    </div>

                    
                    <div class="card">
                        <div class="card-header">
                            <h2>
                                <div class="card-icon green">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><line x1="9" y1="15" x2="15" y2="15"/>
                                    </svg>
                                </div>
                                Create Subject Offering
                            </h2>
                        </div>
                        <form method="post" action="<?php echo e(url('/tenant/admin/offerings')); ?>" class="stack">
                            <?php echo csrf_field(); ?>
                            <div class="form-group">
                                <label>Semester</label>
                                <select name="semester_id" required>
                                    <?php $__empty_1 = true; $__currentLoopData = $semesters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sem): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                        <option value="<?php echo e($sem->id); ?>"><?php echo e($sem->name); ?> (<?php echo e($sem->status); ?>)</option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                        <option value="">No semesters - create one first</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Subject</label>
                                <select name="subject_id" required>
                                    <?php $__empty_1 = true; $__currentLoopData = $subjects; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sub): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                        <option value="<?php echo e($sub->id); ?>"><?php echo e($sub->code); ?> - <?php echo e($sub->title); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                        <option value="">No subjects - create one first</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Teacher (Optional)</label>
                                <select name="teacher_user_id">
                                    <option value="">- Assign Later -</option>
                                    <?php $__currentLoopData = $teachers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($t->id); ?>"><?php echo e($t->full_name); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Schedule Summary</label>
                                <input name="schedule_summary" placeholder="MWF 8:00-9:00 AM">
                            </div>
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status" required>
                                    <option value="draft">Draft</option>
                                    <option value="open">Open for Enrollment</option>
                                    <option value="closed">Closed</option>
                                </select>
                            </div>
                            <button class="btn primary" type="submit">Create Offering</button>
                        </form>
                    </div>
                </div>

                
                <div class="card mb-20">
                    <div class="card-header">
                        <h2>
                            <div class="card-icon blue">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                </svg>
                            </div>
                            Add Section to Offering
                        </h2>
                    </div>
                    <form method="post" action="<?php echo e(url('/tenant/admin/sections')); ?>" class="inline">
                        <?php echo csrf_field(); ?>
                        <div class="form-group" style="flex:2;">
                            <label>Subject Offering</label>
                            <select name="subject_offering_id" required>
                                <?php $__currentLoopData = $offerings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($o->id); ?>"><?php echo e($o->subject->code ?? 'Subj #'.$o->subject_id); ?> - <?php echo e($o->semester->name ?? 'Sem #'.$o->semester_id); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div class="form-group" style="flex:0.5;">
                            <label>Section ID</label>
                            <input name="identifier" placeholder="A" required>
                        </div>
                        <div class="form-group" style="flex:0.5;">
                            <label>Max Capacity</label>
                            <input name="max_capacity" type="number" placeholder="40" required>
                        </div>
                        <div class="form-group" style="flex:0.5;">
                            <label>Status</label>
                            <select name="status" required>
                                <option value="open">Open</option>
                                <option value="closed">Closed</option>
                            </select>
                        </div>
                        <div class="form-group" style="flex:0 0 auto; align-self:flex-end;">
                            <button class="btn primary" type="submit">Add Section</button>
                        </div>
                    </form>
                </div>

                
                <div class="card">
                    <div class="card-header">
                        <h2>Subject Offerings</h2>
                        <span class="badge blue"><?php echo e($offerings->count()); ?></span>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Subject</th>
                                    <th>Semester</th>
                                    <th>Teacher</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $__empty_1 = true; $__currentLoopData = $offerings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <tr>
                                        <td>#<?php echo e($o->id); ?></td>
                                        <td><span class="badge blue"><?php echo e($o->subject->code ?? 'N/A'); ?></span> <?php echo e($o->subject->title ?? 'N/A'); ?></td>
                                        <td><?php echo e($o->semester->name ?? 'N/A'); ?></td>
                                        <td><?php echo e($o->teacher->full_name ?? '-'); ?></td>
                                        <td><span class="badge <?php echo e($o->status === 'open' ? 'green' : ($o->status === 'draft' ? 'amber' : 'red')); ?>"><?php echo e($o->status); ?></span></td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <tr><td colspan="5" class="text-muted">No offerings yet.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="tab-panel" data-panel="planner">
                <div class="grid cols-1 mb-20">
                    <div class="card">
                        <div class="card-header">
                            <h2>
                                <div class="card-icon blue">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3 3h18v18H3z"/><path d="M3 9h18"/><path d="M9 9v12"/>
                                    </svg>
                                </div>
                                Plan Program Curriculum
                            </h2>
                        </div>
                        <form method="post" action="<?php echo e(url('/tenant/admin/curriculum-items')); ?>" class="stack">
                            <?php echo csrf_field(); ?>
                            <div class="form-group">
                                <label>Department</label>
                                <select id="planner_department_id">
                                    <option value="">All Departments</option>
                                    <?php $__currentLoopData = $departments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($d->id); ?>"><?php echo e($d->name); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Program Offered</label>
                                <select name="program_id" id="planner_program_id" required>
                                    <?php $__currentLoopData = $programs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($p->id); ?>" data-department-id="<?php echo e($p->department_id); ?>"><?php echo e($p->code); ?> - <?php echo e($p->name); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                            <div class="inline">
                                <div class="form-group">
                                    <label>Year Level</label>
                                    <select name="year_level" required>
                                        <?php for($y=1; $y<=6; $y++): ?>
                                            <option value="<?php echo e($y); ?>">Year <?php echo e($y); ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Semester</label>
                                    <select name="semester_id" required>
                                        <?php $__empty_1 = true; $__currentLoopData = $fixedSemesters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $fixedSemester): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                            <?php
                                                $fixedTermCode = $fixedSemester['model']->term_code ?? null;
                                                $fixedTermOrder = $fixedTermCode === '1ST'
                                                    ? 1
                                                    : ($fixedTermCode === '2ND'
                                                        ? 2
                                                        : ($fixedTermCode === '3RD'
                                                            ? 3
                                                            : ($fixedTermCode === '4TH'
                                                                ? 4
                                                                : ($fixedTermCode === 'SUMMER' ? 5 : 99))));
                                            ?>
                                            <option value="<?php echo e($fixedSemester['model']->id); ?>" data-term-order="<?php echo e($fixedTermOrder); ?>"><?php echo e($fixedSemester['label']); ?></option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                            <option value="" disabled selected>No fixed semesters found</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Subject (From Subject Bank)</label>
                                <select name="subject_id" required>
                                    <?php $__currentLoopData = $subjects; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sub): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($sub->id); ?>"><?php echo e($sub->code); ?> - <?php echo e($sub->title); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                            <button class="btn primary" type="submit">Add Subject to Plan</button>
                        </form>
                    </div>

                </div>

                <div class="card">
                    <div class="card-header">
                        <h2>Curriculum Map</h2>
                        <span class="badge blue"><?php echo e($curriculumItems->count()); ?> items</span>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Department</th>
                                    <th>Program</th>
                                    <th>Year</th>
                                    <th>Semester</th>
                                    <th>Subject</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $__empty_1 = true; $__currentLoopData = $curriculumItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <tr>
                                        <td><?php echo e($item->program->department->name ?? 'N/A'); ?></td>
                                        <td><span class="badge blue"><?php echo e($item->program->code ?? 'N/A'); ?></span> <?php echo e($item->program->name ?? 'N/A'); ?></td>
                                        <td>Year <?php echo e($item->year_level); ?></td>
                                        <td>
                                            <?php if(($item->semester->term_code ?? null) === '1ST'): ?>
                                                First Semester
                                            <?php elseif(($item->semester->term_code ?? null) === '2ND'): ?>
                                                Second Semester
                                            <?php elseif(($item->semester->term_code ?? null) === '3RD'): ?>
                                                Third Term
                                            <?php elseif(($item->semester->term_code ?? null) === '4TH'): ?>
                                                Fourth Term
                                            <?php else: ?>
                                                <?php echo e($item->semester->name ?? 'N/A'); ?>

                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge"><?php echo e($item->subject->code ?? 'N/A'); ?></span> <?php echo e($item->subject->title ?? 'N/A'); ?></td>
                                        <td>
                                            <form method="post" action="<?php echo e(url('/tenant/admin/curriculum-items/' . $item->id . '/remove')); ?>">
                                                <?php echo csrf_field(); ?>
                                                <button class="btn danger sm" type="submit">Remove</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <tr><td colspan="6" class="text-muted">No curriculum items yet. Add one from the planner above.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="tab-panel classes-tab <?php echo e(($activeAdminTab ?? 'structure') === 'classes' ? 'active' : ''); ?>" data-panel="classes">
                <div class="card mb-16 classes-hero-card">
                    <div class="classes-hero-inner">
                        <div class="classes-hero-actions">
                            <span class="classes-hero-label">Actions</span>
                            <div class="class-actions">
                                <button type="button" class="btn sm primary" data-role-modal-open="class-modal-group-builder">Group Builder</button>
                                <button type="button" class="btn sm primary" data-role-modal-open="class-modal-profiles-breaks">Profiles &amp; Breaks</button>
                                <button type="button" class="btn sm success" data-role-modal-open="class-modal-generate-schedule">Generate Schedule</button>
                                <form method="post" action="<?php echo e(url('/tenant/admin/classes/schedules/clear-all')); ?>" onsubmit="return confirm('Clear all generated schedules for all class groups? This cannot be undone.');" class="classes-hero-form-inline">
                                    <?php echo csrf_field(); ?>
                                    <button class="btn sm danger" type="submit">Clear Schedules</button>
                                </form>
                            </div>
                        </div>
                        <div class="classes-hero-term">
                            <span class="classes-hero-label">Current term</span>
                            <form method="post" action="<?php echo e(url('/tenant/admin/classes/current-term/confirm')); ?>" class="classes-current-term-form" id="classes-current-term-confirm-form" role="group" aria-label="Select current term, then save">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="academic_year_id" id="classes-term-inp-ay" value="">
                                <input type="hidden" name="term_code" id="classes-term-inp-tc" value="">
                                <input type="hidden" name="create_next_school_year" id="classes-term-inp-create" value="0">
                                <button type="button" class="btn sm ghost classes-term-arrow" id="classes-term-btn-prev" title="Previous term" aria-label="Previous term" <?php if(empty($classesTermSlotsPayload ?? [])): ?>disabled<?php endif; ?>>
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
                                </button>
                                <span class="classes-term-display" id="classes-term-display"><?php echo e($currentSchoolYearName ?? ''); ?> · <?php echo e($currentTermLabel ?? ''); ?></span>
                                <button type="button" class="btn sm ghost classes-term-arrow" id="classes-term-btn-next" title="Next term" aria-label="Next term" <?php if(empty($classesTermSlotsPayload ?? [])): ?>disabled<?php endif; ?>>
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
                                </button>
                                <button type="submit" class="btn sm primary" id="classes-term-btn-save" disabled>Save</button>
                            </form>
                            <script>
                            (function () {
                                var slots = <?php echo json_encode($classesTermSlotsPayload ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
                                var initialIndex = <?php echo (int) ($classesTermInitialSlotIndex ?? 0); ?>;
                                var firstTermCode = <?php echo json_encode($school->term_codes[0] ?? '1ST'); ?>;
                                var firstTermLabel = <?php echo json_encode($school->term_labels[0] ?? '1st Sem'); ?>;
                                var form = document.getElementById('classes-current-term-confirm-form');
                                if (!form || !slots.length) { return; }
                                var elAy = document.getElementById('classes-term-inp-ay');
                                var elTc = document.getElementById('classes-term-inp-tc');
                                var elCreate = document.getElementById('classes-term-inp-create');
                                var elDisp = document.getElementById('classes-term-display');
                                var btnPrev = document.getElementById('classes-term-btn-prev');
                                var btnNext = document.getElementById('classes-term-btn-next');
                                var btnSave = document.getElementById('classes-term-btn-save');
                                var pendingIndex = initialIndex;
                                var termCodes = <?php echo json_encode($school->term_codes ?? ['1ST','2ND']); ?>;
                                var termLabels = <?php echo json_encode($school->term_labels ?? ['1st Sem','2nd Sem']); ?>;
                                var appendNextCount = 0;
                                function nextYearName(name, offset) {
                                    var m = String(name).trim().match(/^(\d{4})\s*-\s*(\d{4})$/);
                                    if (!m) { return name; }
                                    return (parseInt(m[1], 10) + offset) + '-' + (parseInt(m[2], 10) + offset);
                                }
                                function isDirty() {
                                    return appendNextCount > 0 || (pendingIndex !== initialIndex);
                                }
                                function render() {
                                    if (appendNextCount > 0) {
                                        var numTerms = termCodes.length || 1;
                                        var addedYears = Math.floor((appendNextCount - 1) / numTerms) + 1;
                                        var termIndex = (appendNextCount - 1) % numTerms;
                                        
                                        elDisp.textContent = nextYearName(slots[slots.length - 1].academic_year_name, addedYears) + ' \u00b7 ' + (termLabels[termIndex] || termCodes[termIndex]);
                                        elAy.value = '';
                                        elAy.disabled = true;
                                        elTc.value = termCodes[termIndex];
                                        elCreate.value = addedYears;
                                    } else {
                                        var s = slots[pendingIndex];
                                        elDisp.textContent = s.academic_year_name + ' \u00b7 ' + s.term_label;
                                        elAy.disabled = false;
                                        elAy.value = String(s.academic_year_id);
                                        elTc.value = s.term_code;
                                        elCreate.value = '0';
                                    }
                                    btnSave.disabled = !isDirty();
                                    btnPrev.disabled = appendNextCount <= 0 && pendingIndex <= 0;
                                    btnNext.disabled = false; // Never disable next, allow infinite future
                                }
                                btnPrev.addEventListener('click', function () {
                                    if (appendNextCount > 0) { appendNextCount--; }
                                    else if (pendingIndex > 0) { pendingIndex--; }
                                    render();
                                });
                                btnNext.addEventListener('click', function () {
                                    if (pendingIndex < slots.length - 1) { pendingIndex++; }
                                    else if (pendingIndex === slots.length - 1) { appendNextCount++; }
                                    render();
                                });
                                if (initialIndex < 0 || initialIndex >= slots.length) { pendingIndex = 0; }
                                render();
                            })();
                            </script>
                        </div>
                        <div class="classes-stats">
                            <span class="classes-stat-pill"><?php echo e($classGroups->count()); ?> groups</span>
                            <span class="classes-stat-pill"><?php echo e($classDayProfiles->count()); ?> profiles</span>
                            <span class="classes-stat-pill"><?php echo e($teachers->count()); ?> teachers</span>
                            <?php if($selectedClassGroup): ?>
                            <span class="classes-stat-pill"><?php echo e($classSessions->count()); ?> sessions</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="card settings-card mb-16">
                    <div class="settings-card-header">
                        <h2 class="settings-card-title">Academic Term System</h2>
                        <p class="settings-card-subtitle">Configure how many terms per academic year your school uses</p>
                    </div>
                    <form method="post" action="<?php echo e(url('/tenant/admin/settings/term-system')); ?>" class="term-system-form">
                        <?php echo csrf_field(); ?>
                        <div class="term-system-options">
                            <label class="term-system-option">
                                <input type="radio" name="term_system" value="semester" 
                                       <?php echo e(($school->term_system ?? 'semester') === 'semester' ? 'checked' : ''); ?>>
                                <div class="option-card">
                                    <strong>Semester System</strong>
                                    <span class="option-desc">2 terms per year</span>
                                    <small class="option-example">1st Sem, 2nd Sem</small>
                                </div>
                            </label>
                            <label class="term-system-option">
                                <input type="radio" name="term_system" value="trimester"
                                       <?php echo e(($school->term_system ?? 'semester') === 'trimester' ? 'checked' : ''); ?>>
                                <div class="option-card">
                                    <strong>Trimester System</strong>
                                    <span class="option-desc">3 terms per year</span>
                                    <small class="option-example">1st Tri, 2nd Tri, 3rd Tri</small>
                                </div>
                            </label>
                            <label class="term-system-option">
                                <input type="radio" name="term_system" value="quarter"
                                       <?php echo e(($school->term_system ?? 'semester') === 'quarter' ? 'checked' : ''); ?>>
                                <div class="option-card">
                                    <strong>Quarter System</strong>
                                    <span class="option-desc">4 terms per year</span>
                                    <small class="option-example">1st Qtr, 2nd Qtr, 3rd Qtr, 4th Qtr</small>
                                </div>
                            </label>
                        </div>
                        <div class="term-system-actions">
                            <button type="submit" class="btn primary">Save Term System</button>
                            <span class="term-system-note">Note: Changing this may affect existing semester records.</span>
                        </div>
                    </form>
                </div>

                <div class="classes-hero-cta-wrap mb-16">
                    <a href="<?php echo e(url('/tenant/admin/class-groups')); ?>" class="btn primary classes-hero-cta">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                        Manage Class Groups
                        <span class="classes-hero-cta-badge"><?php echo e($classGroupsActive->count()); ?></span>
                    </a>
                    <p class="classes-hero-cta-hint">View and edit capacity and enrollment for active class groups (not archived).</p>
                </div>

                <div id="class-modal-time-profile" class="role-form-modal" hidden>
                    <div class="role-form-dialog" role="dialog" aria-modal="true" aria-label="Class Time Profile">
                        <div class="card-header">
                            <h2>Class Time Profile</h2>
                            <button type="button" class="btn sm ghost" data-role-modal-close>Close</button>
                        </div>
                        <form method="post" action="<?php echo e(url('/tenant/admin/classes/day-profiles')); ?>" class="stack">
                            <?php echo csrf_field(); ?>
                            <div class="form-group">
                                <label>Profile Name</label>
                                <input name="name" placeholder="Default Weekday Profile" required>
                            </div>
                            <div class="inline">
                                <div class="form-group">
                                    <label>Class Starts</label>
                                    <input name="class_start_time" type="time" required>
                                </div>
                                <div class="form-group">
                                    <label>Class Ends</label>
                                    <input name="class_end_time" type="time" required>
                                </div>
                            </div>
                            <input type="hidden" name="slot_minutes" value="30">
                            <button class="btn primary" type="submit">Create Time Profile</button>
                        </form>
                    </div>
                </div>

                <div id="class-modal-group-builder" class="role-form-modal" hidden>
                    <div class="role-form-dialog" role="dialog" aria-modal="true" aria-label="Class Group Builder">
                        <div class="card-header">
                            <h2>Class Group Builder</h2>
                            <button type="button" class="btn sm ghost" data-role-modal-close>Close</button>
                        </div>
                        <form method="post" action="<?php echo e(url('/tenant/admin/classes/groups')); ?>" class="stack">
                            <?php echo csrf_field(); ?>
                            <div class="form-group">
                                <label>Program</label>
                                <select name="program_id" required>
                                    <?php $__currentLoopData = $programs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($p->id); ?>"><?php echo e($p->code); ?> - <?php echo e($p->name); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Year Level</label>
                                <select name="year_level" required>
                                    <?php for($y=1; $y<=8; $y++): ?>
                                        <option value="<?php echo e($y); ?>">Year <?php echo e($y); ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Class Group Name</label>
                                <input name="name" placeholder="BSIT 1-A" required>
                            </div>
                            <div class="form-group">
                                <label>Day Profile</label>
                                <select name="day_profile_id" required>
                                    <?php $__empty_4 = true; $__currentLoopData = $classDayProfiles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $profile): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_4 = false; ?>
                                        <option value="<?php echo e($profile->id); ?>"><?php echo e($profile->name); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_4): ?>
                                        <option value="">No profile yet - create one first</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <button class="btn primary" type="submit">Create Class Group</button>
                        </form>
                    </div>
                </div>

                <div id="class-modal-generate-schedule" class="role-form-modal" hidden>
                    <div class="role-form-dialog" role="dialog" aria-modal="true" aria-label="Generate Schedule">
                        <div class="card-header">
                            <h2>Generate Schedule</h2>
                            <button type="button" class="btn sm ghost" data-role-modal-close>Close</button>
                        </div>
                        <?php
                            $activeGenerationTermCode = strtoupper((string) ($currentTermCode ?? '1ST'));
                            $generatableSemesters = collect($fixedSemesters)->filter(function ($fixedSemester) use ($activeGenerationTermCode) {
                                return strtoupper((string) ($fixedSemester['model']->term_code ?? '')) === $activeGenerationTermCode;
                            })->values();
                        ?>
                        <form method="post" action="<?php echo e(url('/tenant/admin/classes/generate-semester')); ?>" class="stack">
                            <?php echo csrf_field(); ?>
                            <div class="form-group">
                                <label>Semester (Generate All Class Groups)</label>
                                <select name="semester_id" required>
                                    <?php $__empty_4 = true; $__currentLoopData = $generatableSemesters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $fixedSemester): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_4 = false; ?>
                                        <option value="<?php echo e($fixedSemester['model']->id); ?>"><?php echo e($fixedSemester['label']); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_4): ?>
                                        <option value="">No active semester available</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <button class="btn primary" type="submit">Generate All (Semester)</button>
                        </form>
                        <?php if($selectedClassGroup): ?>
                            <div style="display:flex; gap:8px; margin-top:10px; flex-wrap:wrap;">
                                <form method="post" action="<?php echo e(url('/tenant/admin/classes/groups/' . $selectedClassGroup->id . '/draft-sessions/delete')); ?>">
                                    <?php echo csrf_field(); ?>
                                    <button class="btn danger sm" type="submit">Delete Draft Sessions</button>
                                </form>
                                <form method="post" action="<?php echo e(url('/tenant/admin/classes/groups/' . $selectedClassGroup->id . '/schedule/delete')); ?>" onsubmit="return confirm('Delete all scheduled sessions for this class group?');">
                                    <?php echo csrf_field(); ?>
                                    <button class="btn danger sm" type="submit">Delete Full Schedule</button>
                                </form>
                            </div>
                        <?php endif; ?>
                        <?php
                            $classGenerateReport = session('classes_generate_report');
                        ?>
                        <?php if(is_array($classGenerateReport) && ($classGenerateReport['scope'] ?? '') === 'semester'): ?>
                            <?php
                                $reportTotals = (array) ($classGenerateReport['totals'] ?? []);
                                $reportGroups = (array) ($classGenerateReport['groups'] ?? []);
                            ?>
                            <div class="class-run-summary">
                                <div><strong>Last Run:</strong> Semester-wide</div>
                                <div>Placed: <?php echo e((int) ($reportTotals['placed'] ?? 0)); ?></div>
                                <div>Unplaced: <?php echo e((int) ($reportTotals['unplaced_count'] ?? 0)); ?></div>
                                <div>TBA Teacher Sessions: <?php echo e((int) ($reportTotals['unassigned_teacher_count'] ?? 0)); ?></div>
                                <?php if($reportGroups !== []): ?>
                                    <div class="class-run-groups">
                                        <?php $__currentLoopData = $reportGroups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $groupReport): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <div class="class-run-group-item">
                                                <strong><?php echo e($groupReport['class_group_name'] ?? ('Group #' . ($groupReport['class_group_id'] ?? '?'))); ?></strong>
                                                <span>Placed: <?php echo e((int) ($groupReport['placed'] ?? 0)); ?></span>
                                                <span>Unplaced: <?php echo e((int) ($groupReport['unplaced_count'] ?? 0)); ?></span>
                                                <span>TBA: <?php echo e((int) ($groupReport['unassigned_teacher_count'] ?? 0)); ?></span>
                                            </div>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php elseif($latestClassGenerationRun): ?>
                            <?php $runSummary = (array) ($latestClassGenerationRun->summary_json ?? []); ?>
                            <div class="class-run-summary">
                                <div><strong>Last Run:</strong> <?php echo e($latestClassGenerationRun->created_at); ?></div>
                                <div>Placed: <?php echo e((int) ($runSummary['placed'] ?? 0)); ?></div>
                                <div>Unplaced: <?php echo e((int) ($runSummary['unplaced_count'] ?? 0)); ?></div>
                                <div>TBA Teacher Sessions: <?php echo e((int) ($runSummary['unassigned_teacher_count'] ?? 0)); ?></div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div id="class-modal-profiles-breaks" class="role-form-modal class-profiles-modal" hidden>
                    <div class="role-form-dialog" role="dialog" aria-modal="true" aria-label="Profiles and Breaks">
                        <div class="card-header">
                            <h2>Profiles and Breaks</h2>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <span class="badge blue"><?php echo e($classDayProfiles->count()); ?> profiles</span>
                                <button type="button" class="btn sm primary" data-role-modal-open="class-modal-time-profile">Add Time Profile</button>
                                <button type="button" class="btn sm ghost" data-role-modal-close>Close</button>
                            </div>
                        </div>
                        <div class="class-profile-grid">
                            <?php $__empty_4 = true; $__currentLoopData = $classDayProfiles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $profile): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_4 = false; ?>
                                <div class="class-profile-card">
                                    <form method="post" action="<?php echo e(url('/tenant/admin/classes/day-profiles/' . $profile->id)); ?>" class="stack">
                                        <?php echo csrf_field(); ?>
                                        <div class="form-group">
                                            <label>Name</label>
                                            <input name="name" value="<?php echo e($profile->name); ?>" required>
                                        </div>
                                        <div class="inline">
                                            <div class="form-group">
                                                <label>Start</label>
                                                <input name="class_start_time" type="time" value="<?php echo e(substr((string) $profile->class_start_time, 0, 5)); ?>" required>
                                            </div>
                                            <div class="form-group">
                                                <label>End</label>
                                                <input name="class_end_time" type="time" value="<?php echo e(substr((string) $profile->class_end_time, 0, 5)); ?>" required>
                                            </div>
                                        </div>
                                        <input type="hidden" name="slot_minutes" value="30">
                                        <div class="form-group">
                                            <label>Class Days</label>
                                            <div class="role-checkbox-list">
                                                <?php $__currentLoopData = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dayValue => $dayLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <label class="role-checkbox-item">
                                                        <input type="checkbox" name="days_mask[]" value="<?php echo e($dayValue); ?>" <?php echo e(in_array($dayValue, (array) ($profile->days_mask ?? []), true) ? 'checked' : ''); ?>>
                                                        <span><?php echo e($dayLabel); ?></span>
                                                    </label>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            </div>
                                        </div>
                                        <button class="btn sm primary" type="submit">Update Profile</button>
                                    </form>
                                    <form method="post" action="<?php echo e(url('/tenant/admin/classes/day-profiles/' . $profile->id . '/remove')); ?>" onsubmit="return confirm('Delete this time profile? This cannot be undone.');" style="margin-top:8px;">
                                        <?php echo csrf_field(); ?>
                                        <button class="btn sm danger" type="submit">Delete Time Profile</button>
                                    </form>

                                    <div class="class-break-list">
                                        <h4>Break Blocks</h4>
                                        <?php $__empty_5 = true; $__currentLoopData = $profile->breaks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $break): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_5 = false; ?>
                                            <div class="class-break-item">
                                                <span><?php echo e($break->label); ?> (<?php echo e(substr((string) $break->start_time, 0, 5)); ?>-<?php echo e(substr((string) $break->end_time, 0, 5)); ?>)</span>
                                                <form method="post" action="<?php echo e(url('/tenant/admin/classes/breaks/' . $break->id . '/remove')); ?>">
                                                    <?php echo csrf_field(); ?>
                                                    <button class="btn sm danger" type="submit">Remove</button>
                                                </form>
                                            </div>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_5): ?>
                                            <div class="text-muted">No breaks yet.</div>
                                        <?php endif; ?>
                                    </div>

                                    <form method="post" action="<?php echo e(url('/tenant/admin/classes/day-profiles/' . $profile->id . '/breaks')); ?>" class="inline">
                                        <?php echo csrf_field(); ?>
                                        <div class="form-group" style="flex:1;">
                                            <label>Label</label>
                                            <input name="label" placeholder="Lunch" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Start</label>
                                            <input name="start_time" type="time" required>
                                        </div>
                                        <div class="form-group">
                                            <label>End</label>
                                            <input name="end_time" type="time" required>
                                        </div>
                                        <div class="form-group" style="align-self:flex-end;">
                                            <button class="btn sm primary" type="submit">Add Break</button>
                                        </div>
                                    </form>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_4): ?>
                                <div class="text-muted">No class day profile yet.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="classes-hero-cta-wrap mb-16">
                    <a href="<?php echo e(url('/tenant/admin/classes/timetable')); ?>" class="btn primary classes-hero-cta">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="16" rx="2"/><path d="M8 2v4"/><path d="M16 2v4"/><path d="M3 10h18"/>
                        </svg>
                        Weekly Timetable
                    </a>
                    <p class="classes-hero-cta-hint">View and edit the weekly schedule for a class group (sessions, teachers, move slots).</p>
                </div>
                <div class="classes-hero-cta-wrap mb-16">
                    <a href="<?php echo e(url('/tenant/admin/classes/teacher-schedule')); ?>" class="btn primary classes-hero-cta">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                        Teacher Weekly Schedule
                    </a>
                    <p class="classes-hero-cta-hint">View teaching load by teacher; filter by class group if needed.</p>
                </div>
            </div>

            <div class="tab-panel <?php echo e(($activeAdminTab ?? 'structure') === 'roles' ? 'active' : ''); ?>" data-panel="roles">
                <div class="card mb-20">
                    <div class="card-header">
                        <h2>School Staff Actions</h2>
                    </div>
                    <div class="role-actions">
                        <button type="button" class="btn primary" data-role-modal-open="role-modal-create-user">Create User Account</button>
                        <button type="button" class="btn primary" data-role-modal-open="role-modal-assign-role">Assign School Staff to User</button>
                        <button type="button" class="btn success" data-role-modal-open="role-modal-assign-teacher">Assign Teacher to Offering</button>
                    </div>
                </div>

                <div id="role-modal-create-user" class="role-form-modal" hidden>
                    <div class="role-form-dialog" role="dialog" aria-modal="true" aria-label="Create User Account">
                        <div class="card-header">
                            <h2>Create User Account</h2>
                            <button type="button" class="btn sm ghost" data-role-modal-close>Close</button>
                        </div>
                        <form method="post" action="<?php echo e(url('/tenant/admin/users')); ?>" class="stack">
                            <?php echo csrf_field(); ?>
                            <div class="form-group">
                                <label>Full Name</label>
                                <input name="full_name" placeholder="e.g. Jane Doe" required>
                            </div>
                            <div class="form-group">
                                <label>Email</label>
                                <input name="email" type="email" placeholder="user@school.edu" required>
                            </div>
                            <div class="form-group">
                                <label>Phone (Optional)</label>
                                <input name="phone" placeholder="+63 9xx xxx xxxx">
                            </div>
                            <div class="form-group">
                                <label>Password</label>
                                <div class="input-wrap">
                                    <input name="password" type="password" minlength="8" required style="width:100%; box-sizing:border-box;">
                                    @include('partials.password-visibility-toggle')
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Confirm Password</label>
                                <div class="input-wrap">
                                    <input name="password_confirmation" type="password" minlength="8" required style="width:100%; box-sizing:border-box;">
                                    @include('partials.password-visibility-toggle')
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Assign Initial Role (Optional)</label>
                                <select name="role_id">
                                    <option value="">None</option>
                                    <?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($r->id); ?>"><?php echo e($r->name); ?> (<?php echo e($r->code); ?>)</option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                            <button class="btn primary" type="submit">Create User</button>
                        </form>
                    </div>
                </div>

                <div id="role-modal-assign-role" class="role-form-modal" hidden>
                    <div class="role-form-dialog" role="dialog" aria-modal="true" aria-label="Assign School Staff to User">
                        <div class="card-header">
                            <h2>Assign School Staff to User</h2>
                            <button type="button" class="btn sm ghost" data-role-modal-close>Close</button>
                        </div>
                        <form method="post" action="<?php echo e(url('/tenant/admin/roles/assign')); ?>" class="stack">
                            <?php echo csrf_field(); ?>
                            <div class="form-group">
                                <label>Select User</label>
                                <select name="user_id">
                                    <?php $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($u->id); ?>"><?php echo e($u->full_name); ?> - <?php echo e($u->email); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Select Role</label>
                                <select name="role_id">
                                    <?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($r->id); ?>"><?php echo e($r->name); ?> (<?php echo e($r->code); ?>)</option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Department (required for Dean)</label>
                                <select name="department_id">
                                    <?php if($departments->isEmpty()): ?>
                                        <option value="">No departments available</option>
                                    <?php else: ?>
                                        <option value="">None</option>
                                        <?php $__currentLoopData = $departments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($d->id); ?>"><?php echo e($d->name); ?> (<?php echo e($d->code); ?>)</option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    <?php endif; ?>
                                </select>
                                <p class="text-muted">Choose department when assigning dean role. <?php if($departments->isEmpty()): ?>Create a department first in Academic Structure.<?php endif; ?></p>
                            </div>
                            <button class="btn primary" type="submit">Assign School Staff</button>
                        </form>
                    </div>
                </div>

                <div id="role-modal-assign-teacher" class="role-form-modal" hidden>
                    <div class="role-form-dialog" role="dialog" aria-modal="true" aria-label="Assign Teacher to Offering">
                        <div class="card-header">
                            <h2>Assign Teacher to Offering</h2>
                            <button type="button" class="btn sm ghost" data-role-modal-close>Close</button>
                        </div>
                        <form method="post" action="<?php echo e(url('/tenant/dean/assign-teacher')); ?>" class="stack">
                            <?php echo csrf_field(); ?>
                            <div class="form-group">
                                <label>Subject Offering</label>
                                <select name="subject_offering_id">
                                    <?php $__currentLoopData = $offerings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($o->id); ?>">
                                            <?php echo e($o->subject->code ?? 'Subj #'.$o->subject_id); ?> - <?php echo e($o->semester->name ?? 'Sem #'.$o->semester_id); ?>
                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Teacher</label>
                                <select name="teacher_user_id">
                                    <?php $__currentLoopData = $teachers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($t->id); ?>"><?php echo e($t->full_name); ?> - <?php echo e($t->email); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                            <button class="btn success" type="submit">Assign Teacher</button>
                        </form>
                    </div>
                </div>

                <div class="card user-management-card">
                    <div class="card-header">
                        <h2>User Management</h2>
                        <span class="badge blue"><?php echo e($managedUsers->count()); ?> users</span>
                    </div>
                    <?php
                        $umRoleFilterMap = [];
                        foreach (($managedUsers ?? collect()) as $umEntry) {
                            foreach ($umEntry['roles'] ?? [] as $umUr) {
                                $umCode = $umUr->role->code ?? null;
                                if (! $umCode || ! (bool) $umUr->is_active) {
                                    continue;
                                }
                                $umNorm = strtolower((string) $umCode);
                                if (! isset($umRoleFilterMap[$umNorm])) {
                                    $umRoleFilterMap[$umNorm] = trim((string) ($umUr->role->name ?? '')) !== ''
                                        ? (string) $umUr->role->name
                                        : ucfirst(str_replace('_', ' ', (string) $umCode));
                                }
                            }
                        }
                        ksort($umRoleFilterMap, SORT_NATURAL);
                    ?>
                    <div class="user-management-toolbar">
                        <div class="form-group" style="margin:0;">
                            <label for="user-management-search">Search User</label>
                            <input id="user-management-search" type="search" placeholder="Search by name, email, school staff, or user id...">
                        </div>
                        <div class="form-group um-toolbar-role-filter" style="margin:0;">
                            <label for="user-management-role-filter">Role</label>
                            <select id="user-management-role-filter" aria-label="Filter staff by role">
                                <option value="">All roles</option>
                                <?php $__currentLoopData = $umRoleFilterMap; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $umCode => $umLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($umCode); ?>"><?php echo e($umLabel); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table class="user-management-table user-management-table--staff">
                            <thead>
                                <tr>
                                    <th>Staff</th>
                                    <th>Contact</th>
                                    <th>Roles</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                        <?php $__empty_4 = true; $__currentLoopData = $managedUsers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $entry): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_4 = false; ?>
                            <?php $u = $entry['user']; ?>
                            <?php
                                $activeStaffRoles = collect($entry['roles'])->filter(fn ($ur): bool => (bool) $ur->is_active);
                                $activeRoleCodes = $activeStaffRoles
                                    ->map(fn ($ur): string => strtolower((string) ($ur->role->code ?? '')))
                                    ->filter()
                                    ->unique()
                                    ->values()
                                    ->all();
                                $hasActiveTeacherRole = $activeStaffRoles->contains(fn ($ur): bool => ($ur->role->code ?? null) === 'teacher');
                                $assignedTeacherSubjectIds = collect($teacherSubjectMap[$u->id] ?? [])->map(fn ($id) => (int) $id);
                            ?>
                            <tr
                                data-user-row
                                data-search="<?php echo e(strtolower(($u->full_name ?? '') . ' ' . ($u->email ?? '') . ' #' . ($u->id ?? '') . ' ' . ($u->phone ?? ''))); ?>"
                                data-active-roles="<?php echo e(implode(',', $activeRoleCodes)); ?>"
                            >
                                <td class="um-user-cell">
                                    <div class="um-user-name"><?php echo e($u->full_name); ?></div>
                                    <div class="um-user-id">#<?php echo e($u->id); ?></div>
                                    <span class="um-card-status um-card-status--<?php echo e($u->status === 'active' ? 'active' : 'inactive'); ?>" title="<?php echo e($u->status === 'active' ? 'Active' : 'Disabled'); ?>">
                                        <?php echo e($u->status === 'active' ? 'Active' : 'Disabled'); ?>
                                    </span>
                                </td>
                                <td class="um-contact-cell">
                                    <div class="um-contact-primary"><?php echo e($u->email); ?></div>
                                    <div class="um-contact-secondary"><?php echo e($u->phone ?? 'No phone'); ?></div>
                                </td>
                                <td class="um-roles-cell">
                                    <div class="um-roles-badges">
                                        <?php if($activeStaffRoles->isEmpty()): ?>
                                            <span class="text-muted" style="font-size:0.85rem;">No active roles</span>
                                        <?php else: ?>
                                            <?php $__currentLoopData = $activeStaffRoles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ur): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <?php
                                                    $rc = $ur->role->code ?? '';
                                                    $roleLabel = trim((string) ($ur->role->name ?? '')) !== ''
                                                        ? (string) $ur->role->name
                                                        : ucfirst(str_replace('_', ' ', $rc !== '' ? $rc : 'role'));
                                                    if ($rc === 'dean' && $ur->department) {
                                                        $roleLabel .= ' — ' . $ur->department->name;
                                                    }
                                                ?>
                                                <span class="um-role-text-chip"><?php echo e($roleLabel); ?></span>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="um-actions-cell">
                                    <div class="um-role-actions">
                                        <button type="button" class="btn sm ghost" data-role-modal-open="role-modal-user-<?php echo e($u->id); ?>">Edit staffs</button>
                                        <?php if($hasActiveTeacherRole): ?>
                                            <button type="button" class="btn sm primary" data-role-modal-open="teacher-subject-modal-user-<?php echo e($u->id); ?>">Teachable subjects</button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <tr hidden>
                                <td colspan="4" class="um-card-modals">
                                                <div id="role-modal-user-<?php echo e($u->id); ?>" class="role-form-modal" hidden>
                                                    <div class="role-form-dialog" role="dialog" aria-modal="true" aria-label="Edit User School Staffs">
                                                        <div class="card-header">
                                                            <h2>Edit School Staffs: <?php echo e($u->full_name); ?></h2>
                                                            <button type="button" class="btn sm ghost" data-role-modal-close>Close</button>
                                                        </div>

                                                        <div class="stack">
                                                            <div class="form-group">
                                                                <label>Current School Staffs</label>
                                                                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                                                                    <?php $__empty_6 = true; $__currentLoopData = $entry['roles']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ur): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_6 = false; ?>
                                                                        <form method="post" action="<?php echo e(url('/tenant/admin/user-roles/' . $ur->id . '/status')); ?>">
                                                                            <?php echo csrf_field(); ?>
                                                                            <input type="hidden" name="is_active" value="<?php echo e($ur->is_active ? 0 : 1); ?>">
                                                                            <button class="btn sm <?php echo e($ur->is_active ? 'ghost' : 'primary'); ?>" type="submit">
                                                                                <?php echo e($ur->is_active ? 'Deactivate' : 'Activate'); ?> <?php echo e($ur->role->name ?? $ur->role->code); ?><?php echo e((($ur->role->code ?? null) === 'dean' && $ur->department) ? ' - ' . $ur->department->name : ''); ?>
                                                                            </button>
                                                                        </form>
                                                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_6): ?>
                                                                        <span class="text-muted">No school staffs assigned yet.</span>
                                                                    <?php endif; ?>
                                                                </div>
                                                            </div>

                                                            <form method="post" action="<?php echo e(url('/tenant/admin/roles/assign-bulk')); ?>" class="stack">
                                                                <?php echo csrf_field(); ?>
                                                                <input type="hidden" name="user_id" value="<?php echo e($u->id); ?>">
                                                                <?php
                                                                    $activeDeanRole = collect($entry['roles'])->first(function ($ur) {
                                                                        return ($ur->role->code ?? null) === 'dean' && (bool) $ur->is_active;
                                                                    });
                                                                ?>
                                                                <div class="form-group">
                                                                    <label>Set Active School Staff(s)</label>
                                                                    <div class="role-checkbox-list">
                                                                        <?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                                            <?php
                                                                                $isChecked = collect($entry['roles'])->contains(function ($ur) use ($r) {
                                                                                    return (int) $ur->role_id === (int) $r->id && (bool) $ur->is_active;
                                                                                });
                                                                            ?>
                                                                            <label class="role-checkbox-item">
                                                                                <input type="checkbox" name="role_ids[]" value="<?php echo e($r->id); ?>" <?php echo e($isChecked ? 'checked' : ''); ?>>
                                                                                <span><?php echo e($r->name); ?> (<?php echo e($r->code); ?>)</span>
                                                                            </label>
                                                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                                    </div>
                                                                    <p class="text-muted">Check one or more school staffs to keep active, then save. Unchecked ones will be deactivated.</p>
                                                                </div>
                                                                <div class="form-group">
                                                                    <label>Dean Department (required if Dean is checked)</label>
                                                                    <select name="dean_department_id">
                                                                        <option value="">Select department</option>
                                                                        <?php $__currentLoopData = $departments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                                            <option value="<?php echo e($d->id); ?>" <?php echo e((int) old('dean_department_id', (int) ($activeDeanRole?->department_id ?? 0)) === (int) $d->id ? 'selected' : ''); ?>>
                                                                                <?php echo e($d->name); ?> (<?php echo e($d->code); ?>)
                                                                            </option>
                                                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                                    </select>
                                                                    <p class="text-muted">Used only for Dean role assignment.</p>
                                                                </div>
                                                                <button class="btn primary" type="submit">Save School Staffs</button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                                <?php if($hasActiveTeacherRole): ?>
                                                    <div id="teacher-subject-modal-user-<?php echo e($u->id); ?>" class="role-form-modal" hidden>
                                                        <div class="role-form-dialog" role="dialog" aria-modal="true" aria-label="Set Teachable Subjects">
                                                            <div class="card-header">
                                                                <h2>Set Teachable Subjects: <?php echo e($u->full_name); ?></h2>
                                                                <button type="button" class="btn sm ghost" data-role-modal-close>Close</button>
                                                            </div>
                                                            <form method="post" action="<?php echo e(url('/tenant/admin/teachers/subjects/sync')); ?>" class="stack">
                                                                <?php echo csrf_field(); ?>
                                                                <input type="hidden" name="user_id" value="<?php echo e($u->id); ?>">
                                                                <div class="form-group">
                                                                    <label>Allowed Subjects</label>
                                                                    <div class="role-checkbox-list" style="max-height: 280px; overflow: auto; border: 1px solid var(--border); border-radius: 10px; padding: 10px;">
                                                                        <?php $__empty_7 = true; $__currentLoopData = $subjects; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $subject): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_7 = false; ?>
                                                                            <label class="role-checkbox-item">
                                                                                <input
                                                                                    type="checkbox"
                                                                                    name="subject_ids[]"
                                                                                    value="<?php echo e($subject->id); ?>"
                                                                                    <?php echo e($assignedTeacherSubjectIds->contains((int) $subject->id) ? 'checked' : ''); ?>
                                                                                >
                                                                                <span><?php echo e($subject->code); ?> - <?php echo e($subject->title); ?></span>
                                                                            </label>
                                                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_7): ?>
                                                                            <span class="text-muted">No subjects available in Subject Bank yet.</span>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                    <p class="text-muted">Only checked subjects can be assigned to this teacher in offerings.</p>
                                                                </div>
                                                                <button class="btn primary" type="submit">Save Teachable Subjects</button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_4): ?>
                            <tr>
                                <td colspan="4" class="text-muted">No school users found yet. Create a user and assign a school staff.</td>
                            </tr>
                        <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="tab-panel <?php echo e(($activeAdminTab ?? 'structure') === 'students' ? 'active' : ''); ?>" data-panel="students">
                <div class="card user-management-card">
                    <div class="card-header">
                        <h2>Students</h2>
                        <span class="badge blue"><?php echo e(($enrolledStudentUsers ?? collect())->count()); ?> enrolled</span>
                        <span class="badge" style="margin-left:6px;"><?php echo e(($notEnrolledStudentUsers ?? collect())->count()); ?> not enrolled</span>
                    </div>
                    <div class="students-management-subtabs">
                        <button type="button" class="student-subtab-btn active" data-student-subtab="enrolled">
                            Enrolled
                            <span class="badge blue" style="font-size:0.65rem; padding:2px 6px;"><?php echo e(($enrolledStudentUsers ?? collect())->count()); ?></span>
                        </button>
                        <button type="button" class="student-subtab-btn" data-student-subtab="not-enrolled">
                            Not enrolled
                            <span class="badge" style="font-size:0.65rem; padding:2px 6px;"><?php echo e(($notEnrolledStudentUsers ?? collect())->count()); ?></span>
                        </button>
                        <button type="button" class="btn primary sm students-create-btn" data-role-modal-open="student-modal-create">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            Create Student
                        </button>
                    </div>
                    <div class="user-management-toolbar">
                        <div class="form-group" style="margin:0;">
                            <label>Search Student</label>
                            <input id="student-management-search" type="search" placeholder="Search by name, email, or user id...">
                        </div>
                    </div>
                    <div class="student-subpanel active" data-student-subpanel="enrolled">
                        <?php echo $__env->make('tenant.partials.admin-student-management-table', [
                            'studentList' => $enrolledStudentUsers ?? collect(),
                            'studentCurrentEnrollmentLabelByUserId' => $studentCurrentEnrollmentLabelByUserId,
                            'emptyMessage' => 'No enrolled students yet.',
                        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    </div>
                    <div class="student-subpanel" data-student-subpanel="not-enrolled">
                        <?php echo $__env->make('tenant.partials.admin-student-management-table', [
                            'studentList' => $notEnrolledStudentUsers ?? collect(),
                            'studentCurrentEnrollmentLabelByUserId' => $studentCurrentEnrollmentLabelByUserId,
                            'emptyMessage' => 'No students without an active enrollment.',
                        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    </div>
                    <div id="student-modal-create" class="role-form-modal" hidden>
                        <div class="role-form-dialog" role="dialog" aria-modal="true" aria-label="Create Student Account" style="max-width:680px; width:100%;">
                            <div class="card-header">
                                <h2>Create Student Account</h2>
                                <button type="button" class="btn sm ghost" data-role-modal-close>Close</button>
                            </div>
                            <?php if($errors->hasBag('student_create') || ($errors->any() && old('_form') === 'student_create')): ?>
                                <div class="alert error" style="margin:0 0 14px;">
                                    <?php echo e($errors->first()); ?>
                                </div>
                            <?php endif; ?>
                            <form method="post" action="<?php echo e(url('/tenant/admin/students')); ?>" class="stack">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="_form" value="student_create">
                                <p style="margin:0 0 8px; font-size:0.85rem; color:var(--muted);">Student information</p>
                                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                                    <div class="form-group" style="margin:0; grid-column:1 / -1;">
                                        <label>Student status <span style="color:var(--red)">*</span></label>
                                        <select name="applicant_type" required>
                                            <option value="">— Select —</option>
                                            <option value="new_applicant" <?php echo e(old('applicant_type') === 'new_applicant' ? 'selected' : ''); ?>>New student</option>
                                            <option value="transferee" <?php echo e(old('applicant_type') === 'transferee' ? 'selected' : ''); ?>>Transferee</option>
                                        </select>
                                        <span style="display:block; margin-top:4px; font-size:0.78rem; color:var(--muted);">Transferees may need registrar setup for credited subjects.</span>
                                    </div>
                                    <div class="form-group" style="margin:0;">
                                        <label>First name <span style="color:var(--red)">*</span></label>
                                        <input name="first_name" value="<?php echo e(old('first_name')); ?>" placeholder="Juan" required>
                                    </div>
                                    <div class="form-group" style="margin:0;">
                                        <label>Middle name</label>
                                        <input name="middle_name" value="<?php echo e(old('middle_name')); ?>" placeholder="Santos">
                                    </div>
                                    <div class="form-group" style="margin:0;">
                                        <label>Last name <span style="color:var(--red)">*</span></label>
                                        <input name="last_name" value="<?php echo e(old('last_name')); ?>" placeholder="Dela Cruz" required>
                                    </div>
                                    <div class="form-group" style="margin:0;">
                                        <label>Suffix</label>
                                        <input name="suffix" value="<?php echo e(old('suffix')); ?>" placeholder="Jr., Sr., III">
                                    </div>
                                </div>

                                <p style="margin:14px 0 8px; font-size:0.85rem; color:var(--muted);">Account credentials</p>
                                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                                    <div class="form-group" style="margin:0;">
                                        <label>Email <span style="color:var(--red)">*</span></label>
                                        <input name="email" type="email" value="<?php echo e(old('email')); ?>" placeholder="student@school.edu" required>
                                    </div>
                                    <div class="form-group" style="margin:0;">
                                        <label>Password <span style="color:var(--red)">*</span></label>
                                        <div class="input-wrap">
                                            <input name="password" type="password" minlength="8" required style="width:100%;box-sizing:border-box;">
                                            @include('partials.password-visibility-toggle')
                                        </div>
                                    </div>
                                    <div class="form-group" style="margin:0;">
                                        <label>Confirm Password <span style="color:var(--red)">*</span></label>
                                        <div class="input-wrap">
                                            <input name="password_confirmation" type="password" minlength="8" required style="width:100%;box-sizing:border-box;">
                                            @include('partials.password-visibility-toggle')
                                        </div>
                                    </div>
                                </div>

                                <p style="margin:14px 0 8px; font-size:0.85rem; color:var(--muted);">Personal information</p>
                                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                                    <div class="form-group" style="margin:0;">
                                        <label>Phone</label>
                                        <input name="phone" value="<?php echo e(old('phone')); ?>" placeholder="+63 9xx xxx xxxx">
                                    </div>
                                    <div class="form-group" style="margin:0;">
                                        <label>Birth Date</label>
                                        <input name="birth_date" type="date" value="<?php echo e(old('birth_date')); ?>">
                                    </div>
                                    <div class="form-group" style="margin:0;">
                                        <label>Gender</label>
                                        <select name="gender">
                                            <option value="">— Select —</option>
                                            <option value="male" <?php echo e(old('gender') === 'male' ? 'selected' : ''); ?>>Male</option>
                                            <option value="female" <?php echo e(old('gender') === 'female' ? 'selected' : ''); ?>>Female</option>
                                            <option value="other" <?php echo e(old('gender') === 'other' ? 'selected' : ''); ?>>Other / Prefer not to say</option>
                                        </select>
                                    </div>
                                    <div class="form-group" style="margin:0; grid-column:1 / -1;">
                                        <label>Address</label>
                                        <input name="address" value="<?php echo e(old('address')); ?>" placeholder="Full home address">
                                    </div>
                                </div>

                                <p style="margin:14px 0 8px; font-size:0.85rem; color:var(--muted);">Academic profile</p>
                                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                                    <div class="form-group" style="margin:0;">
                                        <label>Student No.</label>
                                        <input name="student_no" value="<?php echo e(old('student_no')); ?>" placeholder="e.g. 2024-00001">
                                    </div>
                                    <div class="form-group" style="margin:0;">
                                        <label>Year Level</label>
                                        <select name="year_level">
                                            <option value="">— Not set —</option>
                                            <?php for ($y = 1; $y <= 6; $y++): ?>
                                                <option value="<?php echo e($y); ?>" <?php echo e(old('year_level') == $y ? 'selected' : ''); ?>>Year <?php echo e($y); ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                    <div class="form-group" style="margin:0; grid-column:1 / -1;">
                                        <label>Program</label>
                                        <select name="program_id">
                                            <option value="">— Not assigned —</option>
                                            <?php $__currentLoopData = $programs ?? collect(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $prog): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <option value="<?php echo e($prog->id); ?>" <?php echo e(old('program_id') == $prog->id ? 'selected' : ''); ?>>
                                                    <?php echo e(trim(($prog->code ?? '') . ' - ' . $prog->name, ' -')); ?>
                                                </option>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </select>
                                    </div>
                                </div>

                                <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:18px;">
                                    <button type="button" class="btn ghost" data-role-modal-close>Cancel</button>
                                    <button type="submit" class="btn primary">Create Student</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div id="student-progress-modal" class="role-form-modal student-progress-modal" hidden>
                        <div class="role-form-dialog student-profile-dialog" role="dialog" aria-modal="true" aria-label="Student Profile">
                            
                            <div class="student-profile-header">
                                <div class="student-profile-avatar-section">
                                    <div class="student-profile-avatar" id="student-profile-avatar">
                                        <span id="student-profile-initials">N/A</span>
                                    </div>
                                    <div class="student-profile-header-info">
                                        <h2 class="student-profile-name" id="student-profile-name">Student Profile</h2>
                                        <div class="student-profile-id-label" id="student-profile-student-no">Student ID: N/A</div>
                                    </div>
                                </div>
                                <div class="student-profile-header-badges">
                                    <span class="student-profile-badge status-badge" id="student-profile-status-badge">Active</span>
                                    <span class="student-profile-badge academic-badge" id="student-profile-academic-badge">Enrolled</span>
                                    <span class="student-profile-badge financial-badge" id="student-profile-financial-badge">Cleared</span>
                                    <a href="#" id="student-profile-full-link" class="btn sm student-profile-view-link">View Full Profile</a>
                                    <button type="button" class="btn sm ghost student-profile-close-btn" id="student-progress-close">Close</button>
                                </div>
                            </div>

                            <div class="student-profile-grid">
                                <div class="student-profile-card sp-card-personal">
                                    <div class="student-profile-card-head">
                                        <h3 class="student-profile-card-title">Personal Information</h3>
                                        <?php if(!empty($canEditStudentPersonal)): ?>
                                            <div class="student-profile-card-head-actions">
                                                <button type="button" class="btn sm ghost student-profile-personal-edit-btn" id="student-profile-reset-password" hidden>Reset password</button>
                                                <button type="button" class="btn sm ghost student-profile-personal-edit-btn" id="student-profile-personal-edit" hidden>Edit</button>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div id="student-profile-personal-view">
                                        <div class="student-profile-info-list">
                                            <div class="student-profile-info-item">
                                                <span class="info-label">Email</span>
                                                <span class="info-value" id="student-profile-email">N/A</span>
                                            </div>
                                            <div class="student-profile-info-item">
                                                <span class="info-label">Phone</span>
                                                <span class="info-value" id="student-profile-phone">N/A</span>
                                            </div>
                                            <div class="student-profile-info-item">
                                                <span class="info-label">Birth Date</span>
                                                <span class="info-value" id="student-profile-birthdate">N/A</span>
                                            </div>
                                            <div class="student-profile-info-item">
                                                <span class="info-label">Gender</span>
                                                <span class="info-value" id="student-profile-gender">N/A</span>
                                            </div>
                                            <div class="student-profile-info-item">
                                                <span class="info-label">Address</span>
                                                <span class="info-value" id="student-profile-address">N/A</span>
                                            </div>
                                            <div class="student-profile-info-item student-profile-info-item--readonly">
                                                <span class="info-label">Last Login</span>
                                                <span class="info-value" id="student-profile-last-login">N/A</span>
                                            </div>
                                        </div>
                                    </div>
                                    <?php if(!empty($canEditStudentPersonal)): ?>
                                    <form id="student-profile-personal-form" class="student-profile-personal-form" hidden>
                                        <div class="student-profile-field">
                                            <label for="student-profile-input-email">Email</label>
                                            <input type="email" id="student-profile-input-email" name="email" required maxlength="190" autocomplete="off">
                                        </div>
                                        <div class="student-profile-field">
                                            <label for="student-profile-input-phone">Phone</label>
                                            <input type="text" id="student-profile-input-phone" name="phone" maxlength="40" autocomplete="off">
                                        </div>
                                        <div class="student-profile-field">
                                            <label for="student-profile-input-birthdate">Birth Date</label>
                                            <input type="date" id="student-profile-input-birthdate" name="birth_date">
                                        </div>
                                        <div class="student-profile-field">
                                            <label for="student-profile-input-gender">Gender</label>
                                            <select id="student-profile-input-gender" name="gender">
                                                <option value="">—</option>
                                                <option value="male">Male</option>
                                                <option value="female">Female</option>
                                                <option value="other">I'd rather not say</option>
                                            </select>
                                        </div>
                                        <div class="student-profile-field">
                                            <label for="student-profile-input-address">Address</label>
                                            <textarea id="student-profile-input-address" name="address" rows="3" maxlength="255"></textarea>
                                        </div>
                                        <div class="student-profile-personal-form-actions">
                                            <button type="button" class="btn sm ghost" id="student-profile-personal-cancel">Cancel</button>
                                            <button type="submit" class="btn sm primary" id="student-profile-personal-save">Save changes</button>
                                        </div>
                                    </form>
                                    <?php endif; ?>
                                </div>

                                <div class="student-profile-card">
                                    <h3 class="student-profile-card-title">Academic Summary</h3>
                                    <div class="student-profile-metrics">
                                        <div class="student-profile-metric">
                                            <span class="metric-value" id="student-profile-year-level">N/A</span>
                                            <span class="metric-label">Year Level</span>
                                        </div>
                                        <div class="student-profile-metric">
                                            <span class="metric-value" id="student-profile-passed-count">0</span>
                                            <span class="metric-label">Passed</span>
                                        </div>
                                        <div class="student-profile-metric">
                                            <span class="metric-value" id="student-profile-failed-count">0</span>
                                            <span class="metric-label">Failed</span>
                                        </div>
                                    </div>
                                    <div class="student-profile-info-list">
                                        <div class="student-profile-info-item">
                                            <span class="info-label">Program</span>
                                            <span class="info-value" id="student-profile-program">N/A</span>
                                        </div>
                                        <div class="student-profile-info-item">
                                            <span class="info-label">Department</span>
                                            <span class="info-value" id="student-profile-department">N/A</span>
                                        </div>
                                        <div class="student-profile-info-item">
                                            <span class="info-label">Status</span>
                                            <span class="info-value">
                                                <span class="student-progress-chip" id="student-profile-qualification">N/A</span>
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div class="student-profile-card">
                                    <h3 class="student-profile-card-title">Financial Summary</h3>
                                    <div class="student-profile-financial-highlight">
                                        <span class="financial-label">Wallet Balance</span>
                                        <span class="financial-amount" id="student-profile-wallet-balance">₱0.00</span>
                                    </div>
                                    <div class="student-profile-info-list">
                                        <div class="student-profile-info-item">
                                            <span class="info-label">Total Billed</span>
                                            <span class="info-value" id="student-profile-total-billed">₱0.00</span>
                                        </div>
                                        <div class="student-profile-info-item">
                                            <span class="info-label">Total Paid</span>
                                            <span class="info-value" id="student-profile-total-paid">₱0.00</span>
                                        </div>
                                        <div class="student-profile-info-item">
                                            <span class="info-label">Outstanding</span>
                                            <span class="info-value outstanding" id="student-profile-outstanding">₱0.00</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="student-profile-card sp-full">
                                    <h3 class="student-profile-card-title">Program Progress</h3>
                                    <div class="program-progress-container" id="student-profile-program-progress">
                                        <p class="text-muted">No program data available</p>
                                    </div>
                                </div>

                                <div class="student-profile-card sp-full">
                                    <h3 class="student-profile-card-title">Current Enrollment <span class="card-subtitle" id="student-profile-term">N/A</span></h3>
                                    <div class="student-profile-table-container">
                                        <table class="student-profile-table" id="student-profile-enrollment-table">
                                            <thead>
                                                <tr>
                                                    <th>Subject Code</th>
                                                    <th>Subject Title</th>
                                                    <th>Section</th>
                                                    <th>Units</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody id="student-profile-enrollment-body">
                                                <tr><td colspan="5" class="text-muted">No current enrollment</td></tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <div class="student-profile-card sp-full">
                                    <h3 class="student-profile-card-title">Grade History</h3>
                                    <div class="student-profile-grades-container" id="student-profile-grades-container">
                                        <p class="text-muted">No grade history available</p>
                                    </div>
                                </div>

                                <div class="student-profile-card">
                                    <h3 class="student-profile-card-title">Document Requests</h3>
                                    <div class="student-profile-list-container" id="student-profile-documents-container">
                                        <div class="student-profile-list-item">
                                            <span class="text-muted">No document requests</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="student-profile-card">
                                    <h3 class="student-profile-card-title">Clearances</h3>
                                    <div class="student-profile-list-container" id="student-profile-clearances-container">
                                        <div class="student-profile-list-item">
                                            <span class="text-muted">No clearance records</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="student-profile-card sp-full">
                                    <h3 class="student-profile-card-title">Billing History</h3>
                                    <div class="student-profile-table-container">
                                        <table class="student-profile-table" id="student-profile-billing-table">
                                            <thead>
                                                <tr>
                                                    <th>Description</th>
                                                    <th>Amount Due</th>
                                                    <th>Amount Paid</th>
                                                    <th>Status</th>
                                                    <th>Due Date</th>
                                                </tr>
                                            </thead>
                                            <tbody id="student-profile-billing-body">
                                                <tr><td colspan="5" class="text-muted">No billing records</td></tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                            </div>

                        </div>
                    </div>

                    <?php if(!empty($canEditStudentPersonal)): ?>
                    <div id="student-profile-credential-modal" class="role-form-modal student-profile-credential-modal" hidden>
                        <div class="role-form-dialog" role="dialog" aria-modal="true" aria-label="Confirm school admin credentials">
                            <div class="card-header">
                                <h3>Confirm school admin credentials</h3>
                                <p class="text-muted" style="margin:6px 0 0; font-size:0.85rem;">Enter your school administrator password to save changes to this student's personal information.</p>
                            </div>
                            <form id="student-profile-credential-form" class="student-profile-credential-form">
                                <label for="student-profile-admin-password">School admin password</label>
                                <div class="input-wrap">
                                    <input type="password" id="student-profile-admin-password" name="admin_password" required autocomplete="current-password" class="input">
                                    @include('partials.password-visibility-toggle')
                                </div>
                                <p id="student-profile-credential-error" class="student-profile-credential-error" hidden></p>
                                <div class="student-profile-credential-actions">
                                    <button type="button" class="btn sm ghost" id="student-profile-credential-cancel">Cancel</button>
                                    <button type="submit" class="btn sm primary" id="student-profile-credential-confirm">Confirm &amp; save</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div id="student-profile-password-modal" class="role-form-modal student-profile-credential-modal" hidden>
                        <div class="role-form-dialog" role="dialog" aria-modal="true" aria-label="Reset student password">
                            <div class="card-header">
                                <h3>Reset student password</h3>
                                <p class="text-muted" style="margin:6px 0 0; font-size:0.85rem;">Set a new login password for this student. Your school administrator password is required to confirm.</p>
                            </div>
                            <form id="student-profile-password-form" class="student-profile-credential-form">
                                <div class="student-profile-field">
                                    <label for="student-profile-new-password">New password</label>
                                    <div class="input-wrap">
                                        <input type="password" id="student-profile-new-password" name="password" required minlength="8" maxlength="200" autocomplete="new-password" class="input">
                                        @include('partials.password-visibility-toggle')
                                    </div>
                                </div>
                                <div class="student-profile-field">
                                    <label for="student-profile-new-password-confirmation">Confirm new password</label>
                                    <div class="input-wrap">
                                        <input type="password" id="student-profile-new-password-confirmation" name="password_confirmation" required minlength="8" maxlength="200" autocomplete="new-password" class="input">
                                        @include('partials.password-visibility-toggle')
                                    </div>
                                </div>
                                <div class="student-profile-field">
                                    <label for="student-profile-password-admin-password">School admin password</label>
                                    <div class="input-wrap">
                                        <input type="password" id="student-profile-password-admin-password" name="admin_password" required autocomplete="current-password" class="input">
                                        @include('partials.password-visibility-toggle')
                                    </div>
                                </div>
                                <p id="student-profile-password-error" class="student-profile-credential-error" hidden></p>
                                <div class="student-profile-credential-actions">
                                    <button type="button" class="btn sm ghost" id="student-profile-password-cancel">Cancel</button>
                                    <button type="submit" class="btn sm primary" id="student-profile-password-submit">Reset password</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            </div>
            <?php echo $__env->make('tenant.partials.admin-ai-setup-modal', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </main>
    </div>
</div>
<?php $__env->startPush('styles'); ?>
<style>
/* Structure tab: primary FAB + AI link — single fixed row so widths never overlap */
.admin-structure-fab-row {
    position: fixed;
    right: 22px;
    bottom: 22px;
    z-index: 1400;
    display: flex;
    flex-direction: row-reverse;
    flex-wrap: wrap;
    align-items: center;
    justify-content: flex-end;
    gap: 10px;
    max-width: calc(100vw - 32px);
    pointer-events: none;
}

.admin-structure-fab-row > * {
    pointer-events: auto;
    flex: 0 0 auto;
}

/* Add Department / Add Program */
.admin-structure-fab {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    border-radius: 999px;
    padding: 10px 14px;
    box-shadow: 0 10px 24px rgba(15, 23, 42, 0.18);
}

.admin-structure-fab svg {
    flex: 0 0 auto;
}

.admin-structure-fab:focus-visible {
    outline: 3px solid rgba(37, 99, 235, 0.35);
    outline-offset: 3px;
}

/* AI Setup (always to the left of the green FAB in LTR) */
.admin-structure-ai-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    border-radius: 999px;
    padding: 10px 14px;
    background: #fff;
    border: 1px solid #c7d2fe;
    color: #3730a3;
    box-shadow: 0 8px 18px rgba(15, 23, 42, 0.12);
}
.admin-structure-ai-btn:hover { background: #eef2ff; }
.admin-structure-ai-btn svg { flex: 0 0 auto; color: #6366f1; }

@media (max-width: 720px) {
    .admin-structure-fab-row {
        right: 16px;
        bottom: 16px;
        max-width: calc(100vw - 24px);
        flex-direction: column-reverse;
        align-items: flex-end;
        gap: 8px;
    }

    .admin-structure-fab {
        padding: 10px 12px;
        font-size: 0.9rem;
    }
}

/* AI Setup welcome banner (only shown for brand-new schools) */
.ai-setup-banner {
    display: flex;
    gap: 16px;
    align-items: flex-start;
    padding: 18px 20px;
    margin-bottom: 18px;
    background: linear-gradient(135deg, #eef2ff 0%, #e0f2fe 100%);
    border: 1px solid #c7d2fe;
    border-radius: 14px;
}
.ai-setup-banner__icon {
    flex: 0 0 auto;
    width: 48px;
    height: 48px;
    border-radius: 12px;
    background: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #6366f1;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
}
.ai-setup-banner__body { flex: 1 1 auto; min-width: 0; }
.ai-setup-banner__body h3 {
    margin: 0 0 4px;
    font-size: 1rem;
    color: #1e293b;
}
.ai-setup-banner__body p {
    margin: 0 0 10px;
    font-size: 0.88rem;
    color: #475569;
}
.ai-setup-banner__actions { display: flex; gap: 10px; flex-wrap: wrap; }

/* Subject Bank — floating button on subjects tab */
.admin-subject-fab {
    position: fixed;
    right: 22px;
    bottom: 22px;
    z-index: 1400;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    border-radius: 999px;
    padding: 10px 14px;
    box-shadow: 0 10px 24px rgba(15, 23, 42, 0.18);
}

.admin-subject-fab svg { flex: 0 0 auto; }

.admin-subject-fab:focus-visible {
    outline: 3px solid rgba(37, 99, 235, 0.35);
    outline-offset: 3px;
}

@media (max-width: 520px) {
    .admin-subject-fab {
        right: 16px;
        bottom: 16px;
        padding: 10px 12px;
        font-size: 0.9rem;
    }
}

.admin-structure-panels {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.admin-structure-panel {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 20px 24px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.04);
}

.admin-structure-panel-title {
    margin: 0 0 16px;
    font-size: 0.95rem;
    font-weight: 700;
    color: #1e293b;
}

.admin-structure-form-grid {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    gap: 14px 18px;
}

.admin-structure-form-grid--program {
    gap: 14px 18px;
}

.admin-structure-field {
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-width: 0;
}

.admin-structure-field--grow { flex: 1 1 180px; }
.admin-structure-field--action {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-shrink: 0;
    margin-left: auto;
}

.admin-structure-label {
    font-size: 0.78rem;
    font-weight: 600;
    color: #64748b;
}

.admin-structure-input {
    padding: 8px 12px;
    font-size: 0.9rem;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background: #fff;
    min-width: 100px;
}

.admin-structure-input:focus {
    outline: none;
    border-color: #94a3b8;
    box-shadow: 0 0 0 2px rgba(148, 163, 184, 0.2);
}

.admin-structure-field--grow .admin-structure-input { min-width: 140px; }

.admin-structure-hint {
    font-size: 0.8rem;
    color: #94a3b8;
}

@media (max-width: 900px) {
    .admin-structure-panels { grid-template-columns: 1fr; }
    .admin-structure-form-grid { align-items: stretch; }
    .admin-structure-field--action { margin-left: 0; margin-top: 4px; }
}

/* Term System Configuration */
.settings-card {
    padding: 0;
    overflow: hidden;
    border-radius: 12px;
    border: 1px solid var(--border, #e2e8f0);
    box-shadow: var(--shadow-sm, 0 1px 3px rgba(0,0,0,0.04));
    background: var(--surface, white);
}

.settings-card.mb-20 {
    margin-bottom: 20px;
}

.settings-card-header {
    padding: 18px 24px;
    border-bottom: 1px solid var(--border, #e2e8f0);
    background: var(--surface-2, #f8fafc);
}

.settings-card-title {
    margin: 0;
    font-size: 1.05rem;
    font-weight: 700;
    color: var(--ink, #1e293b);
}

.settings-card-subtitle {
    margin: 4px 0 0;
    font-size: 0.85rem;
    color: var(--muted, #6b7fa8);
}

.term-system-form {
    padding: 24px;
}

.term-system-options {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
    margin-bottom: 20px;
}

.term-system-option {
    display: block;
    cursor: pointer;
    position: relative;
}

.term-system-option input[type="radio"] {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}

.option-card {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 18px;
    border: 2px solid var(--border, #e2e8f0);
    border-radius: var(--radius, 10px);
    background: var(--surface, white);
    transition: all 0.2s ease;
}

.term-system-option:hover .option-card {
    border-color: var(--border-2, #c8d5f0);
    background: var(--surface-2, #f8fafc);
}

.term-system-option input[type="radio"]:checked + .option-card {
    border-color: var(--accent, #2563eb);
    background: var(--accent-l, #eff6ff);
    box-shadow: 0 0 0 3px var(--accent-l2, #dbeafe);
}

.option-card strong {
    font-size: 0.95rem;
    font-weight: 700;
    color: var(--ink, #1e293b);
}

.option-desc {
    font-size: 0.85rem;
    color: var(--ink-2, #3a4f72);
}

.option-example {
    font-size: 0.75rem;
    color: var(--muted, #6b7fa8);
    font-weight: 500;
}

.term-system-actions {
    display: flex;
    align-items: center;
    gap: 16px;
}

.term-system-note {
    font-size: 0.8rem;
    color: var(--muted, #6b7fa8);
    font-style: italic;
}

@media (max-width: 900px) {
    .term-system-options {
        grid-template-columns: 1fr;
    }
    
    .term-system-actions {
        flex-direction: column;
        align-items: flex-start;
    }
}

/* Academic Structure card — clean hierarchy */
.structure-card {
    padding: 0;
    overflow: hidden;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 1px 3px rgba(0,0,0,0.04);
}
.structure-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    padding: 16px 20px;
    border-bottom: 1px solid #e2e8f0;
    background: #fafbfc;
}
.structure-card-title {
    margin: 0;
    font-size: 1.05rem;
    font-weight: 700;
    color: #1e293b;
}
.structure-card-meta {
    display: flex;
    align-items: center;
    gap: 8px;
}
.structure-meta-pill {
    font-size: 0.8rem;
    font-weight: 500;
    padding: 4px 10px;
    border-radius: 999px;
    background: #f1f5f9;
    color: #64748b;
}
.structure-meta {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

body.program-modal-open {
    overflow: hidden;
}

.structure-tree {
    padding: 20px 24px 24px;
}

.structure-tree details {
    margin: 0;
}

.structure-tree summary {
    list-style: none;
    cursor: pointer;
}

.structure-tree summary::-webkit-details-marker {
    display: none;
}

.tree-school-summary {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 0;
}

.tree-school-name {
    font-size: 1.15rem;
    font-weight: 700;
    color: #1e293b;
    letter-spacing: -0.01em;
}

.tree-children {
    margin-top: 4px;
    margin-left: 20px;
    padding-left: 20px;
    border-left: 2px solid #e2e8f0;
}

.tree-department {
    margin-bottom: 16px;
}

.tree-department:last-child {
    margin-bottom: 0;
}

.tree-department-summary {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 14px;
    margin: 4px 0;
    border-radius: 10px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
}

.tree-department-summary:hover {
    background: #f1f5f9;
}

.tree-department-name {
    font-weight: 600;
    font-size: 0.95rem;
    color: #334155;
    flex: 1;
}

.tree-department-count {
    font-size: 0.8rem;
    color: #64748b;
    font-weight: 500;
}

.tree-department-dean {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 0.78rem;
    color: #475569;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    border-radius: 20px;
    padding: 2px 10px 2px 8px;
    font-weight: 500;
    white-space: nowrap;
    max-width: 260px;
    overflow: hidden;
    text-overflow: ellipsis;
}

.tree-department-dean--none {
    color: #94a3b8;
    background: transparent;
    border-color: transparent;
    font-style: italic;
    font-weight: 400;
}

/* Dean edit button */
.dean-edit-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: transparent;
    border: 1px solid transparent;
    border-radius: 6px;
    padding: 3px 5px;
    cursor: pointer;
    color: #94a3b8;
    transition: color 0.15s, background 0.15s, border-color 0.15s;
    flex-shrink: 0;
    line-height: 1;
}
.dean-edit-btn:hover {
    color: #3b82f6;
    background: #eff6ff;
    border-color: #bfdbfe;
}

/* Dean inline panel — renders in normal flow inside <details>, no absolute positioning */
.dean-popover {
    margin: 0 0 8px 32px;
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    padding: 14px 16px 12px;
    max-width: 480px;
}
.dean-popover-inner {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.dean-popover-title {
    font-size: 0.82rem;
    font-weight: 700;
    color: #334155;
}
.dean-popover-form {
    display: flex;
    flex-direction: row;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.dean-popover-select {
    flex: 1 1 200px;
    min-width: 160px;
    padding: 6px 10px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 0.85rem;
    color: #334155;
    background: #fff;
}
.dean-popover-actions {
    display: flex;
    gap: 6px;
    flex-shrink: 0;
    flex-wrap: wrap;
}

.tree-program-list {
    margin-top: 8px;
    margin-left: 8px;
    padding-left: 16px;
    border-left: 1px solid #e2e8f0;
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.tree-program-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 14px;
    width: 100%;
    text-align: left;
    background: transparent;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 0.9rem;
    transition: background 0.15s;
}

.tree-program-item:hover {
    background: #f8fafc;
}

.tree-program-item[aria-expanded="true"] {
    background: #f1f5f9;
    outline: 1px solid #e2e8f0;
}

.tree-program-code {
    font-weight: 600;
    color: #475569;
    font-size: 0.85rem;
    min-width: 52px;
}

.tree-program-name {
    flex: 1;
    color: #334155;
}

.tree-program-badge,
.tree-program-plan {
    font-size: 0.75rem;
    font-weight: 500;
    padding: 2px 8px;
    border-radius: 6px;
    background: #f1f5f9;
    color: #64748b;
}

.tree-program-plan {
    background: #fef3c7;
    color: #92400e;
}

.program-plan-modal {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.45);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1200;
    padding: 20px;
}

.program-plan-modal[hidden] {
    display: none !important;
}

.program-plan-dialog {
    width: min(1320px, 96vw);
    max-height: 92vh;
    overflow: auto;
    background: #fcfdff;
    border: 1px solid #d7e3f6;
    border-radius: 20px;
    box-shadow: 0 24px 50px rgba(15, 23, 42, 0.24);
    padding: 20px;
}

.program-plan-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 16px;
    padding-bottom: 16px;
    border-bottom: 1px solid #dbe6f7;
}

.program-plan-eyebrow {
    display: inline-block;
    margin-bottom: 6px;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: #2563eb;
}

.program-plan-title {
    margin: 0;
    font-size: 1.1rem;
}

.program-plan-tagline {
    margin: 6px 0 0;
    max-width: 62ch;
    color: #64748b;
    font-size: 0.88rem;
    line-height: 1.45;
}

.program-plan-head-main {
    min-width: 0;
}

.program-plan-stat-chips {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    margin-top: 12px;
}

.program-plan-chip {
    font-size: 0.75rem;
    font-weight: 600;
    padding: 4px 10px;
    border-radius: 999px;
    background: #f1f5f9;
    color: #475569;
    border: 1px solid #e2e8f0;
}

.program-plan-tabs-wrap {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.program-plan-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    padding: 8px;
    margin: 0;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #f8fafc;
}

.program-plan-tab {
    margin: 0;
    border: none;
    border-radius: 10px;
    padding: 10px 16px;
    font-size: 0.9rem;
    font-weight: 600;
    color: #64748b;
    background: transparent;
    cursor: pointer;
    font-family: inherit;
    transition: background 0.15s ease, color 0.15s ease;
}

.program-plan-tab:hover {
    color: #334155;
    background: rgba(255, 255, 255, 0.75);
}

.program-plan-tab[aria-selected="true"] {
    color: #0f172a;
    background: #fff;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08);
}

.program-plan-tab:focus-visible {
    outline: 2px solid #2563eb;
    outline-offset: 2px;
}

.program-plan-tab-panel {
    min-width: 0;
}

.program-plan-tab-panel[hidden] {
    display: none !important;
}

.program-plan-build-layout {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.program-plan-card-add {
    max-width: min(720px, 100%);
}

.program-plan-saved-layout,
.program-plan-settings-layout {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 16px;
    align-items: start;
}

.program-plan-card {
    border: 1px solid #dbe6f7;
    border-radius: 16px;
    background: #fff;
    padding: 16px;
    box-shadow: 0 8px 22px rgba(15, 23, 42, 0.05);
}

.program-plan-card-warning {
    border-color: #fed7aa;
    background: #fffaf4;
}

.program-plan-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 10px;
}

.program-plan-card-head h4 {
    margin: 0;
    font-size: 0.95rem;
}

.program-plan-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.program-plan-list-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 2px;
}

.program-plan-subtitle {
    margin: 0;
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: .04em;
    color: var(--muted);
}

.program-plan-row-pending-remove td {
    opacity: 0.65;
}

.program-plan-row-pending-remove td:nth-child(1),
.program-plan-row-pending-remove td:nth-child(2) {
    text-decoration: line-through;
}

.program-plan-remove[data-pending="true"] {
    background: #d97706;
}

.program-plan-remove[data-pending="true"]:hover {
    background: #b45309;
}

.program-plan-empty-state {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 6px;
    padding: 18px 16px;
    color: #64748b;
    background: #f8fbff;
}

.program-plan-empty-state strong {
    color: #0f172a;
}

.year-segment {
    border: 1px solid #dbe6f7;
    border-radius: 16px;
    background: #ffffff;
    overflow: hidden;
    box-shadow: 0 8px 22px rgba(15, 23, 42, 0.04);
}

.year-segment-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 16px;
    background: #f5f9ff;
    border-bottom: 1px solid #dbe6f7;
}

.year-segment-header h5 {
    margin: 0;
    font-size: 0.9rem;
    font-weight: 700;
    color: var(--ink);
}

.semester-separator-row td {
    padding: 0;
    background: #f8fbff;
    border-bottom: 1px solid #dbe6f7;
}

.semester-separator {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 7px 14px;
}

.semester-separator::before,
.semester-separator::after {
    content: '';
    height: 1px;
    background: #cfdcf4;
    flex: 1;
}

.semester-separator span {
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: .06em;
    text-transform: uppercase;
    color: var(--muted);
    white-space: nowrap;
}

.tree-program-name {
    font-weight: 500;
    color: var(--ink);
}

.tree-node-dot {
    width: 8px;
    height: 8px;
    border-radius: 999px;
    display: inline-block;
    flex-shrink: 0;
}

.tree-node-dot.school {
    background: #3b82f6;
}

.tree-node-dot.department {
    background: #10b981;
}

.tree-node-dot.program {
    background: #8b5cf6;
}

.subject-bank-scroll {
    max-height: 420px;
    overflow-y: auto;
}

.subject-row-toggle {
    cursor: pointer;
}

.subject-row-toggle:focus-visible {
    outline: 3px solid rgba(37, 99, 235, 0.20);
    outline-offset: -3px;
}

.subject-bank-scroll table tbody tr.subject-row-toggle:hover {
    background: #f8fafc;
}

.role-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.class-profile-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 12px;
}

.classes-tab {
    position: relative;
}

.classes-tab .card {
    border-radius: 14px;
    border: 1px solid #dce6f6;
    box-shadow: 0 8px 18px rgba(15, 23, 42, 0.04);
    overflow: hidden;
}

.classes-tab .card-header {
    background: linear-gradient(180deg, #fbfdff 0%, #f5f9ff 100%);
    border-bottom: 1px solid #dce6f6;
    padding-top: 12px;
    padding-bottom: 12px;
}

.classes-hero-card {
    background: var(--surface);
    border: 1px solid var(--border);
    padding: 12px 16px;
}

.classes-hero-inner {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 16px 24px;
}

.classes-hero-label {
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .04em;
    color: var(--muted);
    flex-shrink: 0;
}

.classes-hero-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.classes-hero-actions .class-actions { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }

.classes-hero-form-inline { margin: 0; display: inline; }

.classes-hero-term {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.classes-current-term-form {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    margin: 0;
}

.classes-term-arrow {
    min-width: 36px;
    padding: 6px 8px;
}

.classes-term-arrow:disabled {
    opacity: 0.35;
    cursor: not-allowed;
}

.classes-term-display {
    font-size: 0.88rem;
    font-weight: 700;
    color: var(--text);
    white-space: nowrap;
}

.classes-stats {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    margin-left: auto;
}

.classes-stat-pill {
    font-size: 0.8rem;
    padding: 4px 10px;
    border-radius: 999px;
    background: #f1f5f9;
    color: var(--ink);
    font-weight: 600;
}

.classes-hero-cta-wrap {
    padding: 16px 20px;
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    background: var(--surface);
}

.classes-hero-cta {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
}

.classes-hero-cta-badge {
    font-size: 0.8rem;
    padding: 2px 8px;
    border-radius: 999px;
    background: rgba(255,255,255,0.25);
    font-weight: 600;
}

.classes-hero-cta-hint {
    margin: 10px 0 0;
    font-size: 0.875rem;
    color: var(--muted);
}

.class-actions {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
    align-items: center;
}

.class-actions form {
    margin: 0;
}

.class-filter-form {
    flex-wrap: nowrap;
    margin: 0;
    border: 1px solid #dce6f6;
    background: #f8fbff;
    border-radius: 12px;
    padding: 8px 10px;
}

.class-filter-form select {
    min-height: 36px;
    border-radius: 10px;
    border-color: #c8d7f2;
    background: #fff;
}

.class-filter-form label {
    font-weight: 600;
}

.class-profile-card {
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 12px;
    background: #fdfefe;
}

.class-break-list {
    border-top: 1px solid var(--border);
    margin-top: 10px;
    padding-top: 10px;
}

.class-break-list h4 {
    margin: 0 0 8px;
    font-size: 0.9rem;
}

.class-break-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 6px;
}

.class-run-summary {
    margin-top: 10px;
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 10px;
    background: #f8fbff;
    display: grid;
    gap: 4px;
    font-size: 0.9rem;
}

.class-run-groups {
    margin-top: 8px;
    border-top: 1px dashed #cfdcf0;
    padding-top: 8px;
    display: grid;
    gap: 6px;
}

.class-run-group-item {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    font-size: 0.82rem;
}

.weekly-grid-wrap {
    border: 1px solid #d6e1f4;
    border-radius: 14px;
    margin-bottom: 12px;
    overflow: auto;
    background: linear-gradient(180deg, #ffffff 0%, #fbfdff 100%);
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.8);
}

.weekly-grid {
    display: grid;
    grid-template-columns: 110px repeat(5, minmax(180px, 1fr));
    min-width: 980px;
}

.weekly-grid-head {
    font-weight: 700;
    font-size: 0.82rem;
    letter-spacing: .03em;
    text-transform: uppercase;
    color: var(--muted);
    background: #f7faff;
    border-bottom: 1px solid var(--border);
    border-right: 1px solid var(--border);
    padding: 8px;
    position: sticky;
    top: 0;
    z-index: 4;
}

.weekly-grid-head.time-col {
    left: 0;
    z-index: 6;
}

.weekly-grid-time {
    border-right: 1px solid var(--border);
    border-bottom: 1px solid var(--border);
    padding: 8px;
    font-size: 0.82rem;
    color: var(--muted);
    font-weight: 600;
    background: #fcfdff;
    position: sticky;
    left: 0;
    z-index: 3;
}

.weekly-grid-time.hour {
    font-weight: 700;
    color: #3f5480;
    border-bottom-color: transparent;
}

.weekly-grid-time.half {
    color: transparent;
    border-bottom-style: solid;
    border-bottom-color: var(--border);
}

.weekly-grid-cell {
    border-right: 1px solid var(--border);
    border-bottom: 1px solid var(--border);
    min-height: 38px;
    height: 38px;
    padding: 0;
    position: relative;
    overflow: visible;
    background: rgba(255, 255, 255, 0.7);
}

.weekly-grid-cell.hour {
    border-bottom-color: transparent;
}

.weekly-grid-chip {
    border-radius: 8px;
    padding: 4px 6px;
    display: grid;
    gap: 2px;
    font-size: 0.74rem;
    line-height: 1.2;
}

.weekly-grid-chip-span {
    position: absolute;
    z-index: 5;
    box-sizing: border-box;
    overflow: hidden;
    box-shadow: 0 3px 10px rgba(15, 23, 42, 0.10);
    border: 1px solid rgba(15, 23, 42, 0.08);
    backdrop-filter: blur(0.5px);
}

.weekly-grid-chip.lecture {
    background: #dcfce7;
    color: #166534;
}

.weekly-grid-chip.lab {
    background: #fef3c7;
    color: #92400e;
}

.class-session-actions {
    display: grid;
    gap: 6px;
}

.classes-tab .table-wrap {
    border: 1px solid #d6e1f4;
    border-radius: 12px;
    overflow: auto;
    background: #ffffff;
}

.classes-tab .class-session-table {
    margin: 0;
}

.classes-tab .class-session-table th {
    position: sticky;
    top: 0;
    z-index: 2;
    background: #f3f8ff;
}

.classes-tab .class-session-table tbody tr:nth-child(even) {
    background: #fbfdff;
}

.classes-tab .class-session-table tbody tr:hover {
    background: #eef5ff;
}

.class-session-table td {
    vertical-align: top;
}

.class-group-settings-card {
    padding: 0;
    overflow: hidden;
}

.class-group-settings-header {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 16px;
    border-bottom: 1px solid var(--border);
    background: #fafbfc;
}

.class-group-settings-title {
    margin: 0;
    font-size: 1rem;
    font-weight: 700;
}

.class-group-settings-table-wrap {
    border: none;
    border-radius: 0;
    max-height: 60vh;
    overflow: auto;
}

.class-group-settings-card .class-group-settings-table-wrap {
    border: none;
}

.class-group-settings-table {
    width: 100%;
    margin: 0;
    font-size: 0.875rem;
}

.class-group-settings-table th {
    background: #f1f5f9;
    position: sticky;
    top: 0;
    z-index: 1;
    padding: 8px 12px;
    text-align: left;
    font-weight: 600;
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: .03em;
    color: var(--muted);
}

.class-group-settings-table td {
    vertical-align: middle;
    padding: 8px 12px;
    border-bottom: 1px solid #eee;
}

.class-group-settings-table tbody tr:nth-child(even) {
    background: #fafbfc;
}

.class-group-settings-table .class-group-name { font-weight: 600; white-space: nowrap; }
.class-group-settings-table .class-group-program { max-width: 220px; color: var(--muted); font-size: 0.82rem; }

.class-group-settings-cell {
    white-space: nowrap;
}

.class-group-settings-form {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}

.class-group-capacity-input {
    width: 64px;
    padding: 4px 8px;
    font-size: 0.85rem;
}

.class-group-enrollment-select {
    padding: 4px 8px;
    font-size: 0.85rem;
    min-width: 80px;
}

@media (max-width: 900px) {
    .classes-hero-inner {
        flex-direction: column;
        align-items: stretch;
    }

    .classes-stats { margin-left: 0; }

    .classes-hero-actions .class-actions {
        flex-wrap: wrap;
    }

    .class-filter-form {
        flex-wrap: wrap;
        width: 100%;
    }

    .class-group-settings-form {
        flex-wrap: wrap;
    }

    .class-group-capacity-input,
    .class-group-enrollment-select {
        min-width: 0;
    }
}

.user-management-toolbar {
    padding: 0 14px 12px;
    display: flex;
    flex-wrap: wrap;
    gap: 16px 24px;
    align-items: flex-end;
}

.user-management-toolbar .form-group {
    flex: 1 1 220px;
    min-width: 0;
}

.user-management-toolbar .um-toolbar-role-filter {
    flex: 0 1 200px;
}

.user-management-toolbar .um-toolbar-role-filter select {
    width: 100%;
    min-height: 40px;
    padding: 8px 10px;
    border-radius: 8px;
    border: 1px solid var(--border-2, #e2e8f0);
    font-size: 0.88rem;
    background: var(--bg, #fff);
    color: var(--ink, #0f172a);
}

/* User Management — mini profile cards */
.um-cards-wrap {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
    padding: 0 14px 14px;
}

@media (max-width: 1100px) {
    .um-cards-wrap {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 720px) {
    .um-cards-wrap {
        grid-template-columns: 1fr;
    }
}

.um-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06), 0 1px 2px rgba(0,0,0,0.04);
    transition: box-shadow 0.2s ease, transform 0.2s ease;
}

.um-card:hover {
    box-shadow: 0 8px 24px rgba(0,0,0,0.08), 0 2px 6px rgba(0,0,0,0.04);
}

.um-card--inactive {
    opacity: 0.85;
}

.um-card--inactive .um-card-banner { background: linear-gradient(135deg, #94a3b8 0%, #64748b 100%); }
.um-card--inactive .um-card-avatar { background: linear-gradient(135deg, #64748b 0%, #475569 100%); }

.um-card-banner {
    height: 32px;
    background: linear-gradient(135deg,rgb(113, 116, 122) 0%,rgb(191, 197, 208) 100%);
}

.um-card-profile {
    position: relative;
    padding: 0 16px 14px;
    display: flex;
    flex-wrap: wrap;
    align-items: flex-start;
    gap: 12px;
}

.um-card-avatar {
    width: 44px;
    height: 44px;
    margin-top: -22px;
    flex-shrink: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.15rem;
    font-weight: 700;
    color: #fff;
    background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.3);
    border: 2px solid #fff;
}

.um-card-meta {
    flex: 1;
    min-width: 0;
    padding-top: 4px;
}

.um-name-row {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}

.um-name-row .um-user-name {
    margin-bottom: 0;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.um-name-dots {
    display: flex;
    align-items: center;
    margin-left: auto;
    padding-left: 6px;
}

.um-role-chip {
    width: 12px;
    height: 12px;
    border-radius: 999px;
    border: 2px solid #fff;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.18);
    flex-shrink: 0;
}

.um-role-chip + .um-role-chip {
    margin-left: -5px;
}

.um-role-chip--school-admin,
.um-role-chip--admin { background: #2563eb; }

.um-role-chip--teacher { background: #dc2626; }

.um-role-chip--dean { background: #16a34a; }

.um-role-chip--registrar-staff,
.um-role-chip--registrar { background: #7c3aed; }

.um-role-chip--finance-staff,
.um-role-chip--finance { background: #d97706; }

.um-role-chip--default { background: #64748b; }

.um-user-name {
    font-weight: 700;
    font-size: 1.05rem;
    line-height: 1.3;
    color: #0f172a;
    margin-bottom: 2px;
}

.um-card .um-user-id {
    font-size: 0.75rem;
    color: #64748b;
    display: block;
    margin-bottom: 6px;
}

.um-card-status {
    display: inline-block;
    font-size: 0.7rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 2px 8px;
    border-radius: 6px;
}

.um-card-status--active {
    background: #dcfce7;
    color: #166534;
}

.um-card-status--inactive {
    background: #fef3c7;
    color: #92400e;
}

.um-card-contact {
    padding: 12px 16px;
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.um-contact-item {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 0.875rem;
    color: #475569;
}

.um-contact-icon {
    flex-shrink: 0;
    color: #94a3b8;
}

.um-card-roles {
    padding: 14px 16px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    border-top: 1px solid #e2e8f0;
}

.um-card-roles .um-role-actions {
    margin-top: 0;
}

.um-roles-label {
    font-size: 0.7rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #64748b;
    margin-bottom: 2px;
}

.um-card-modals {
    height: 0;
}

.um-cards-empty {
    grid-column: 1 / -1;
    padding: 32px;
    text-align: center;
    color: var(--muted);
    background: #f8fafc;
    border-radius: 16px;
    border: 1px dashed #cbd5e1;
}

.user-management-table {
    width: 100%;
    table-layout: fixed;
}

.user-management-table th,
.user-management-table td {
    vertical-align: top;
}

.user-management-table th:nth-child(1),
.user-management-table td:nth-child(1) {
    width: 26%;
}

.user-management-table th:nth-child(2),
.user-management-table td:nth-child(2) {
    width: 20%;
}

.user-management-table th:nth-child(3),
.user-management-table td:nth-child(3) {
    width: 44%;
}

.user-management-table th:nth-child(4),
.user-management-table td:nth-child(4) {
    width: 10%;
}

/* Staff table needs wider action column for two buttons. */
.user-management-table--staff th:nth-child(1),
.user-management-table--staff td:nth-child(1) {
    width: 26%;
}

.user-management-table--staff th:nth-child(2),
.user-management-table--staff td:nth-child(2) {
    width: 20%;
}

.user-management-table--staff th:nth-child(3),
.user-management-table--staff td:nth-child(3) {
    width: 24%;
}

.user-management-table--staff th:nth-child(4),
.user-management-table--staff td:nth-child(4) {
    width: 30%;
}

.user-management-table--students th:nth-child(1),
.user-management-table--students td:nth-child(1) {
    width: 28%;
}

.user-management-table--students th:nth-child(2),
.user-management-table--students td:nth-child(2) {
    width: 24%;
}

.user-management-table--students th:nth-child(3),
.user-management-table--students td:nth-child(3) {
    width: 24%;
}

.user-management-table--students th:nth-child(4),
.user-management-table--students td:nth-child(4) {
    width: 14%;
}

.user-management-table--students th:nth-child(5),
.user-management-table--students td:nth-child(5) {
    width: 10%;
}

.students-management-subtabs {
    display: flex;
    align-items: center;
    gap: 2px;
    margin: 0 0 14px;
    border-bottom: 2px solid var(--border);
    padding-bottom: 2px;
}

.students-create-btn {
    margin-left: auto;
    margin-bottom: 4px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    gap: 5px;
}

.student-subtab-btn {
    padding: 10px 16px;
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--muted);
    background: none;
    border: none;
    cursor: pointer;
    border-bottom: 2px solid transparent;
    margin-bottom: -2px;
    transition: color .15s, border-color .15s;
    display: flex;
    align-items: center;
    gap: 6px;
}

.student-subtab-btn:hover {
    color: var(--ink);
}

.student-subtab-btn.active {
    color: var(--accent);
    border-bottom-color: var(--accent);
}

.student-subpanel {
    display: none;
}

.student-subpanel.active {
    display: block;
}

.um-user-name {
    font-weight: 700;
    font-size: 1rem;
}

.um-user-id,
.um-contact-secondary {
    font-size: 0.78rem;
    color: var(--muted);
}

.um-contact-primary {
    font-weight: 500;
    font-size: 0.9rem;
}

.um-term-cell,
.um-roles-cell {
    vertical-align: middle !important;
}

.um-term-pill,
.um-status-pill {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 26px;
    padding: 4px 10px;
    border-radius: 8px;
    border: 1px solid transparent;
    font-size: 0.74rem;
    font-weight: 700;
    letter-spacing: 0.02em;
    text-transform: uppercase;
    white-space: nowrap;
    line-height: 1.1;
}

.um-term-pill--active {
    color: #166534;
    background: #ecfdf3;
    border-color: #86efac;
}

.um-term-pill--empty {
    color: #92400e;
    background: #fffbeb;
    border-color: #fcd34d;
}

.um-status-pill--active {
    color: #166534;
    background: #ecfdf3;
    border-color: #86efac;
}

.um-status-pill--inactive {
    color: #9a3412;
    background: #fff7ed;
    border-color: #fdba74;
}

.um-roles-badges {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 8px;
    align-items: center;
}

.um-role-text-chip {
    display: inline-flex;
    align-items: center;
    max-width: 100%;
    padding: 4px 10px;
    border-radius: 8px;
    font-size: 0.8rem;
    font-weight: 600;
    line-height: 1.25;
    color: var(--ink, #0f172a);
    background: var(--surface-2, #f1f5f9);
    border: 1px solid var(--border-2, #e2e8f0);
}

.um-role-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.um-card .um-role-actions .btn {
    font-size: 0.8rem;
}

.um-actions-cell {
    text-align: center;
}

.user-management-table--staff .um-actions-cell {
    text-align: right;
}

.user-management-table--staff .um-role-actions {
    justify-content: flex-end;
    flex-wrap: nowrap;
}

.um-actions-wrap {
    display: flex;
    justify-content: center;
}

/* Student Profile Dialog */
.student-profile-dialog {
    max-height: 92vh;
    padding: 0;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}

/* Profile Header */
.student-profile-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    padding: 20px 24px;
    background: var(--accent, #2563eb);
    color: white;
    flex-shrink: 0;
}

.student-profile-avatar-section {
    display: flex;
    align-items: center;
    gap: 16px;
    flex: 1;
    min-width: 0;
}

.student-profile-avatar {
    width: 64px;
    height: 64px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    font-weight: 700;
    color: white;
    flex-shrink: 0;
    border: 3px solid rgba(255, 255, 255, 0.3);
}

.student-profile-header-info {
    min-width: 0;
}

.student-profile-name {
    margin: 0;
    font-size: 1.35rem;
    font-weight: 700;
    color: white;
    line-height: 1.25;
    word-break: break-word;
}

.student-profile-id-label {
    margin-top: 4px;
    font-size: 0.9rem;
    color: rgba(255, 255, 255, 0.85);
}

.student-profile-header-badges {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    justify-content: flex-end;
}

.student-profile-view-link {
    background: rgba(255, 255, 255, 0.95) !important;
    color: var(--accent, #2563eb) !important;
    border: none;
    font-weight: 600;
}

.student-profile-close-btn {
    color: #fff !important;
    border-color: rgba(255, 255, 255, 0.45) !important;
}

.student-profile-close-btn:hover {
    background: rgba(255, 255, 255, 0.12) !important;
}

.student-profile-info-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.student-profile-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 12px;
}

.student-profile-card-head .student-profile-card-title {
    margin: 0;
}

.student-profile-card-head-actions {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
    flex-wrap: wrap;
    justify-content: flex-end;
}

.student-profile-personal-edit-btn {
    flex-shrink: 0;
    font-size: 0.75rem;
    padding: 4px 10px;
}

.sp-card-personal.is-editing .student-profile-card-head-actions {
    display: none;
}

#student-profile-personal-view[hidden],
.student-profile-personal-form[hidden] {
    display: none !important;
}

.sp-card-personal.is-editing #student-profile-personal-view {
    display: none !important;
}

.sp-card-personal.is-editing .student-profile-personal-form {
    display: flex;
}

.sp-card-personal:not(.is-editing) .student-profile-personal-form {
    display: none !important;
}

.student-profile-personal-form {
    flex-direction: column;
    gap: 12px;
}

.student-profile-field label {
    display: block;
    font-size: 0.72rem;
    font-weight: 700;
    color: var(--muted, #64748b);
    text-transform: uppercase;
    letter-spacing: 0.04em;
    margin-bottom: 4px;
}

.student-profile-field .input-wrap {
    position: relative;
}

.student-profile-field .input-wrap input {
    width: 100%;
    box-sizing: border-box;
    padding: 8px 40px 8px 10px;
}

.student-profile-field input,
.student-profile-field select,
.student-profile-field textarea {
    width: 100%;
    box-sizing: border-box;
    padding: 8px 10px;
    border: 1px solid var(--border, #e2e8f0);
    border-radius: 8px;
    font-size: 0.88rem;
    color: var(--ink, #1e293b);
    background: #fff;
}

.student-profile-field textarea {
    resize: vertical;
    min-height: 72px;
}

.student-profile-personal-form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    padding-top: 4px;
}

.student-profile-credential-modal .role-form-dialog {
    width: min(420px, 92vw);
    padding: 18px;
}

.student-profile-credential-form {
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin-top: 12px;
}

.student-profile-credential-form label {
    font-size: 0.85rem;
    font-weight: 600;
    color: var(--ink, #1e293b);
}

.student-profile-credential-form .input-wrap {
    position: relative;
}

.student-profile-credential-form .input-wrap input {
    width: 100%;
    box-sizing: border-box;
    padding-right: 40px;
}

.student-profile-credential-actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
}

.student-profile-credential-error {
    margin: 0;
    font-size: 0.82rem;
    color: #b91c1c;
}

.student-profile-badge {
    padding: 6px 12px;
    border-radius: 8px;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    white-space: nowrap;
}

.student-profile-badge.status-badge {
    background: rgba(16, 185, 129, 0.2);
    color: #d1fae5;
    border: 1px solid rgba(16, 185, 129, 0.4);
}

.student-profile-badge.academic-badge {
    background: rgba(59, 130, 246, 0.2);
    color: #dbeafe;
    border: 1px solid rgba(59, 130, 246, 0.4);
}

.student-profile-badge.financial-badge {
    background: rgba(245, 158, 11, 0.2);
    color: #fef3c7;
    border: 1px solid rgba(245, 158, 11, 0.4);
}

.student-profile-badge.financial-badge.has-balance {
    background: rgba(239, 68, 68, 0.2);
    color: #fee2e2;
    border: 1px solid rgba(239, 68, 68, 0.4);
}

/* Profile Grid */
.student-profile-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
    padding: 20px 24px 24px;
    overflow-y: auto;
    flex: 1;
    min-height: 0;
    background: var(--bg, #f4f7fe);
    align-content: start;
}

.student-profile-card {
    background: var(--surface, white);
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius, 12px);
    padding: 18px;
    box-shadow: var(--shadow-sm, 0 1px 3px rgba(0, 0, 0, 0.04));
    min-width: 0;
}

.student-profile-card-wide,
.student-profile-card.sp-full {
    grid-column: 1 / -1;
}

.student-profile-card.sp-span-2 {
    grid-column: span 2;
}

@media (min-width: 960px) {
    .student-profile-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .student-profile-card.sp-span-2 {
        grid-column: span 2;
    }
}

.student-profile-card-title {
    margin: 0 0 14px;
    font-size: 0.85rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--muted, #6b7fa8);
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.card-subtitle {
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: none;
    letter-spacing: 0.02em;
    color: var(--muted, #94a3b8);
}

/* Info List */
.student-profile-info-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.student-profile-info-item {
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 4px;
    padding: 10px 12px;
    border-radius: 8px;
    background: var(--surface-2, #f8fafc);
    border: 1px solid var(--border, #f1f5f9);
}

.student-profile-info-item:last-child {
    border-bottom: none;
}

.info-label {
    font-size: 0.72rem;
    font-weight: 700;
    color: var(--muted, #64748b);
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

.info-value {
    font-size: 0.88rem;
    color: var(--ink, #1e293b);
    text-align: left;
    word-break: break-word;
    overflow-wrap: anywhere;
    line-height: 1.4;
}

.info-value.outstanding {
    color: var(--red, #dc2626);
    font-weight: 700;
}

/* Metrics */
.student-profile-metrics {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
    margin-bottom: 14px;
}

.student-profile-metric {
    background: var(--surface-2, #f8fafc);
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius-sm, 10px);
    padding: 12px;
    text-align: center;
}

.metric-value {
    display: block;
    font-size: 1.6rem;
    font-weight: 800;
    color: var(--ink, #1e293b);
    line-height: 1;
}

.metric-label {
    display: block;
    font-size: 0.7rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--muted, #6b7fa8);
    font-weight: 700;
    margin-top: 6px;
}

/* Financial Highlight */
.student-profile-financial-highlight {
    background: var(--accent, #2563eb);
    border-radius: var(--radius-sm, 10px);
    padding: 16px;
    text-align: center;
    margin-bottom: 14px;
}

.financial-label {
    display: block;
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: rgba(255, 255, 255, 0.85);
    font-weight: 700;
}

.financial-amount {
    display: block;
    font-size: 1.8rem;
    font-weight: 800;
    color: white;
    margin-top: 4px;
}

/* Tables */
.student-profile-table-container {
    overflow-x: auto;
    max-height: 300px;
    overflow-y: auto;
}

.student-profile-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.85rem;
}

.student-profile-table thead {
    position: sticky;
    top: 0;
    background: var(--surface-2, #f8fafc);
    z-index: 10;
}

.student-profile-table th {
    padding: 10px 12px;
    text-align: left;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--muted, #6b7fa8);
    border-bottom: 2px solid var(--border, #e2e8f0);
}

.student-profile-table td {
    padding: 10px 12px;
    border-bottom: 1px solid var(--border, #f1f5f9);
    color: var(--ink-2, #334155);
    vertical-align: top;
    word-break: break-word;
    overflow-wrap: anywhere;
}

.student-profile-table td:first-child {
    white-space: nowrap;
    width: 1%;
}

.student-profile-table tbody tr:hover {
    background: var(--surface-2, #f8fafc);
}

.student-profile-table .text-muted {
    color: var(--muted, #94a3b8);
    font-style: italic;
    text-align: center;
}

/* Status badges in tables */
.status-pill {
    display: inline-block;
    padding: 4px 8px;
    border-radius: 6px;
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
}

.status-pill.passed {
    background: var(--green-l, #d1fae5);
    color: var(--green, #065f46);
}

.status-pill.failed {
    background: var(--red-l, #fee2e2);
    color: var(--red, #991b1b);
}

.status-pill.pending {
    background: var(--amber-l, #fef3c7);
    color: var(--amber, #92400e);
}

.status-pill.verified {
    background: var(--accent-l, #dbeafe);
    color: var(--accent, #1e40af);
}

.status-pill.enrolled {
    background: var(--purple-l, #e0e7ff);
    color: var(--purple, #3730a3);
}

/* Grade History */
.student-profile-grades-container {
    display: flex;
    flex-direction: column;
    gap: 14px;
    max-height: 300px;
    overflow-y: auto;
}

.grade-term-section {
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius-sm, 8px);
    overflow: hidden;
}

.grade-term-header {
    background: var(--surface-2, #f8fafc);
    padding: 10px 14px;
    font-weight: 700;
    font-size: 0.85rem;
    color: var(--ink-2, #334155);
    border-bottom: 1px solid var(--border, #e2e8f0);
}

.grade-term-list {
    display: flex;
    flex-direction: column;
}

.grade-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 14px;
    border-bottom: 1px solid var(--border, #f1f5f9);
    font-size: 0.85rem;
}

.grade-item:last-child {
    border-bottom: none;
}

.grade-subject {
    color: var(--ink-2, #334155);
    flex: 1;
    min-width: 0;
}

.grade-value {
    font-weight: 700;
    margin-left: 12px;
}

.grade-value.passed {
    color: var(--green, #059669);
}

.grade-value.failed {
    color: var(--red, #dc2626);
}

/* List Container */
.student-profile-list-container {
    display: flex;
    flex-direction: column;
    gap: 8px;
    max-height: 300px;
    overflow-y: auto;
}

.student-profile-list-item {
    padding: 10px 12px;
    background: var(--surface-2, #f8fafc);
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius-sm, 8px);
    font-size: 0.85rem;
}

.list-item-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 4px;
}

.list-item-title {
    font-weight: 700;
    color: var(--ink-2, #334155);
}

.list-item-meta {
    font-size: 0.75rem;
    color: var(--muted, #6b7fa8);
}

/* Qualification chip styles */
.student-progress-chip {
    display: inline-block;
    border-radius: 10px;
    padding: 5px 10px;
    border: 1px solid var(--border-2, #cbd5e1);
    background: var(--surface, #ffffff);
    color: var(--ink-2, #334155);
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.02em;
}

.student-progress-chip--good {
    color: var(--green, #166534);
    background: var(--green-l, #ecfdf3);
    border-color: var(--green-l2, #86efac);
}

.student-progress-chip--warn {
    color: var(--amber, #92400e);
    background: var(--amber-l, #fffbeb);
    border-color: var(--amber-l2, #fcd34d);
}

.student-progress-chip--bad {
    color: var(--red, #9f1239);
    background: var(--red-l, #fff1f2);
    border-color: var(--red-l2, #fda4af);
}

/* Program Progress - Course-based UI */
.program-progress-container {
    display: flex;
    flex-direction: column;
    gap: 10px;
    max-height: 420px;
    overflow-y: auto;
}

.program-year-block {
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius-sm, 8px);
    overflow: hidden;
}

.program-year-block.current-year {
    border-color: var(--accent, #2563eb);
    border-width: 2px;
}

.program-year-header {
    padding: 8px 12px;
    background: var(--surface-2, #f8fafc);
    font-weight: 700;
    font-size: 0.75rem;
    color: var(--ink-2, #334155);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    cursor: pointer;
    user-select: none;
}

.program-year-header:hover {
    background: var(--bg-2, #edf1fb);
}

.program-year-block.current-year .program-year-header {
    background: var(--accent-l, #eff6ff);
    color: var(--accent, #2563eb);
}

.program-year-title {
    display: flex;
    align-items: center;
    gap: 8px;
}

.program-year-badge {
    padding: 2px 8px;
    border-radius: 999px;
    font-size: 0.6rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.program-year-badge.current {
    background: var(--accent, #2563eb);
    color: white;
}

.program-year-stats {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.7rem;
    font-weight: 500;
}

.program-year-progress-bar {
    width: 60px;
    height: 6px;
    background: var(--border, #e2e8f0);
    border-radius: 3px;
    overflow: hidden;
}

.program-year-progress-fill {
    height: 100%;
    background: var(--green, #16a34a);
    border-radius: 3px;
    transition: width 0.3s ease;
}

.program-year-chevron {
    width: 16px;
    height: 16px;
    color: var(--muted, #6b7fa8);
    transition: transform 0.2s ease;
}

.program-year-block.is-expanded .program-year-chevron {
    transform: rotate(180deg);
}

.program-courses-list {
    display: none;
    flex-direction: column;
    gap: 0;
    border-top: 1px solid var(--border, #e2e8f0);
}

.program-year-block.is-expanded .program-courses-list {
    display: flex;
}

.program-course-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 12px;
    font-size: 0.75rem;
    border-bottom: 1px solid var(--border, #e2e8f0);
}

.program-course-item:last-child {
    border-bottom: none;
}

.program-course-status-icon {
    width: 18px;
    height: 18px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.program-course-status-icon.completed {
    background: var(--green, #16a34a);
    color: white;
}

.program-course-status-icon.ongoing {
    background: var(--accent, #2563eb);
    color: white;
    animation: pulse-ongoing 2s infinite;
}

@keyframes pulse-ongoing {
    0%, 100% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.4); }
    50% { box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1); }
}

.program-course-status-icon.not_started {
    background: var(--surface, white);
    border: 2px solid var(--border-2, #c8d5f0);
    color: var(--muted, #6b7fa8);
}

.program-course-status-icon svg {
    width: 10px;
    height: 10px;
}

.program-course-info {
    flex: 1;
    min-width: 0;
}

.program-course-code {
    font-weight: 700;
    color: var(--ink, #0f1f3d);
}

.program-course-title {
    color: var(--ink-2, #3a4f72);
    word-break: break-word;
    overflow-wrap: anywhere;
}

.program-course-meta {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
}

.program-course-units {
    font-size: 0.65rem;
    color: var(--muted, #6b7fa8);
    background: var(--surface-2, #f8fafc);
    padding: 2px 6px;
    border-radius: 4px;
}

.program-course-status-label {
    font-size: 0.6rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    padding: 2px 6px;
    border-radius: 4px;
}

.program-course-status-label.completed {
    background: var(--green-l, #f0fdf4);
    color: var(--green, #16a34a);
}

.program-course-status-label.ongoing {
    background: var(--accent-l, #eff6ff);
    color: var(--accent, #2563eb);
}

.program-course-status-label.not_started {
    background: var(--surface-2, #f8fafc);
    color: var(--muted, #6b7fa8);
}

.program-progress-legend {
    display: flex;
    gap: 12px;
    margin-top: 6px;
    padding-top: 8px;
    border-top: 1px solid var(--border, #e2e8f0);
    flex-wrap: wrap;
}

.program-legend-item {
    display: flex;
    align-items: center;
    gap: 4px;
    font-size: 0.65rem;
    color: var(--muted, #6b7fa8);
}

.program-legend-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    flex-shrink: 0;
}

.program-legend-dot.completed {
    background: var(--green, #16a34a);
}

.program-legend-dot.ongoing {
    background: var(--accent, #2563eb);
}

.program-legend-dot.not_started {
    background: var(--surface, white);
    border: 2px solid var(--border-2, #cbd5e1);
}

.program-no-data {
    text-align: center;
    padding: 20px;
    color: var(--muted, #6b7fa8);
    font-size: 0.8rem;
}

/* Responsive Design */
@media (max-width: 768px) {
    .student-profile-dialog {
        width: 98vw;
    }
    
    .student-profile-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .student-profile-avatar-section {
        width: 100%;
    }
    
    .student-profile-header-badges {
        width: 100%;
        justify-content: space-between;
    }

    .student-profile-grid {
        grid-template-columns: 1fr;
        padding: 16px;
    }

    .student-profile-card-wide,
    .student-profile-card.sp-full,
    .student-profile-card.sp-span-2 {
        grid-column: 1;
    }
    
    .student-profile-metrics {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 480px) {
    .student-profile-avatar {
        width: 48px;
        height: 48px;
        font-size: 1.2rem;
    }
    
    .student-profile-name {
        font-size: 1.1rem;
    }
    
    .student-profile-metrics {
        grid-template-columns: 1fr;
    }

    .student-profile-table {
        font-size: 0.75rem;
    }
    
    .student-profile-table th,
    .student-profile-table td {
        padding: 8px 6px;
    }
}

/* Smooth animations and transitions */
.student-profile-card {
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.student-profile-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.student-profile-badge {
    transition: transform 0.15s ease;
}

.student-profile-badge:hover {
    transform: scale(1.05);
}

.student-profile-list-item {
    transition: background-color 0.15s ease;
}

.student-profile-list-item:hover {
    background: #f1f5f9;
}

.grade-item {
    transition: background-color 0.15s ease;
}

.grade-item:hover {
    background: #f8fafc;
}

/* Loading state placeholder */
.student-profile-loading {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px;
    color: #94a3b8;
}

/* Empty state styling */
.text-muted {
    color: #94a3b8 !important;
    font-style: italic;
}

/* Scrollbar styling for better UX */
.student-profile-grid::-webkit-scrollbar,
.student-profile-table-container::-webkit-scrollbar,
.student-profile-grades-container::-webkit-scrollbar,
.student-profile-list-container::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}

.student-profile-grid::-webkit-scrollbar-track,
.student-profile-table-container::-webkit-scrollbar-track,
.student-profile-grades-container::-webkit-scrollbar-track,
.student-profile-list-container::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 4px;
}

.student-profile-grid::-webkit-scrollbar-thumb,
.student-profile-table-container::-webkit-scrollbar-thumb,
.student-profile-grades-container::-webkit-scrollbar-thumb,
.student-profile-list-container::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 4px;
}

.student-profile-grid::-webkit-scrollbar-thumb:hover,
.student-profile-table-container::-webkit-scrollbar-thumb:hover,
.student-profile-grades-container::-webkit-scrollbar-thumb:hover,
.student-profile-list-container::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}

/* Focus states for accessibility */
.student-profile-card:focus-within {
    outline: 2px solid #3b82f6;
    outline-offset: 2px;
}

/* Print styles */
@media print {
    .student-profile-header-badges button {
        display: none;
    }
    
    .student-profile-dialog {
        width: 100%;
        max-height: none;
    }
    
    .student-profile-card {
        page-break-inside: avoid;
    }
}

.user-management-table tbody tr[data-student-row] {
    cursor: pointer;
}

.user-management-table tbody tr[data-student-row].is-selected {
    background: #f1f5f9;
}

.um-icon-btn {
    min-width: 42px;
    width: 42px;
    height: 38px;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.role-form-modal {
    position: fixed;
    inset: 0;
    z-index: 1300;
    background: rgba(15, 23, 42, 0.42);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
}

.role-form-modal[hidden] {
    display: none !important;
}

.role-checkbox-list {
    display: grid;
    gap: 8px;
}

.role-checkbox-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.95rem;
}

.role-checkbox-item input[type="checkbox"] {
    width: 16px;
    height: 16px;
}

.role-form-dialog {
    width: min(700px, 100%);
    max-height: 90vh;
    overflow: auto;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 14px;
    box-shadow: var(--shadow-lg);
    padding: 14px;
}

.student-progress-modal .role-form-dialog.student-profile-dialog {
    width: min(1120px, 96vw);
    max-height: 92vh;
    padding: 0;
    overflow: hidden;
}

.class-profiles-modal .role-form-dialog {
    width: min(1200px, 98vw);
    max-height: 92vh;
}

@media (max-width: 900px) {
    .tree-school-name {
        font-size: 18px;
    }

    .tree-school-summary,
    .tree-department-summary {
        flex-wrap: wrap;
    }

    .program-plan-modal {
        padding: 10px;
    }

    .program-plan-dialog {
        width: 100%;
        max-height: 94vh;
        border-radius: 12px;
    }

    .program-plan-head,
    .program-plan-list-head {
        flex-direction: column;
        align-items: flex-start;
    }

    .user-management-table {
        min-width: 900px;
    }

    .class-session-table {
        min-width: 980px;
    }
}

/* ─── Admin dashboard: spacing polish (scoped, Moodle-like rhythm) ─── */
.tenant-ui-mock .page-body.admin-dashboard {
    padding: 24px 24px 48px;
}

@media (max-width: 900px) {
    .tenant-ui-mock .page-body.admin-dashboard {
        padding: 20px 16px 40px;
    }
}

.tenant-ui-mock .admin-dashboard {
    --admin-space-xs: 8px;
    --admin-space-sm: 12px;
    --admin-space-md: 16px;
    --admin-space-lg: 24px;
    --admin-space-xl: 28px;
    --admin-section-gap: 24px;
    --admin-card-radius: 12px;
}

.tenant-ui-mock .admin-dashboard .page-header {
    margin-bottom: var(--admin-space-lg);
    padding-bottom: var(--admin-space-md);
    border-bottom: 1px solid rgba(226, 232, 240, 0.95);
}

.tenant-ui-mock .admin-dashboard .page-header h1 {
    margin: 0 0 var(--admin-space-xs);
    letter-spacing: -0.02em;
}

.tenant-ui-mock .admin-dashboard .page-header p {
    margin: 0;
    max-width: 62ch;
    line-height: 1.55;
}

.tenant-ui-mock .admin-dashboard .alert {
    margin-bottom: var(--admin-space-md);
}

.tenant-ui-mock .admin-dashboard [data-tabs="admin-tabs"] {
    display: flex;
    flex-direction: column;
    gap: var(--admin-space-lg);
}

.tenant-ui-mock .admin-dashboard .tabs {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    padding: var(--admin-space-sm);
    margin: 0;
    border: 1px solid #e2e8f0;
    border-radius: var(--admin-card-radius);
    background: #f8fafc;
}

.tenant-ui-mock .admin-dashboard .tab-btn {
    margin-bottom: 0;
    border-bottom: none;
    border-radius: 10px;
    padding: 10px 14px;
    color: #64748b;
}

.tenant-ui-mock .admin-dashboard .tab-btn:hover {
    color: #0f172a;
    background: rgba(255, 255, 255, 0.88);
}

.tenant-ui-mock .admin-dashboard .tab-btn.active {
    color: var(--accent);
    background: #fff;
    border: 1px solid #e2e8f0;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06);
}

.tenant-ui-mock .admin-dashboard .tab-btn svg {
    flex-shrink: 0;
}

.tenant-ui-mock .admin-dashboard .tab-panel.active {
    display: flex;
    flex-direction: column;
    gap: var(--admin-section-gap);
}

.tenant-ui-mock .admin-dashboard .grid {
    gap: var(--admin-space-lg);
}

.tenant-ui-mock .admin-dashboard .mb-20 {
    margin-bottom: var(--admin-space-xl) !important;
}

.tenant-ui-mock .admin-dashboard .mb-16 {
    margin-bottom: var(--admin-space-lg) !important;
}

.tenant-ui-mock .admin-dashboard .card {
    border-radius: var(--admin-card-radius);
}

.tenant-ui-mock .admin-dashboard .card-header {
    gap: var(--admin-space-sm);
    align-items: center;
    margin-bottom: var(--admin-space-md);
    padding-bottom: var(--admin-space-sm);
}

.tenant-ui-mock .admin-dashboard .card .stack {
    gap: 14px;
}

.tenant-ui-mock .admin-dashboard .structure-card-header {
    padding: var(--admin-space-md) var(--admin-space-lg);
    gap: var(--admin-space-sm);
}

.tenant-ui-mock .admin-dashboard .structure-card-title {
    font-size: 1rem;
}

.tenant-ui-mock .admin-dashboard .user-management-toolbar {
    padding: 0 var(--admin-space-lg) var(--admin-space-md);
    gap: var(--admin-space-md) var(--admin-space-lg);
}

.tenant-ui-mock .admin-dashboard .um-cards-wrap {
    padding: 0 var(--admin-space-lg) var(--admin-space-lg);
    gap: var(--admin-space-lg);
}

.tenant-ui-mock .admin-dashboard .classes-hero-card {
    padding: var(--admin-space-md) var(--admin-space-lg);
}

.tenant-ui-mock .admin-dashboard .classes-hero-inner {
    gap: var(--admin-space-md) var(--admin-space-lg);
}

.tenant-ui-mock .admin-dashboard .classes-hero-cta-wrap {
    padding: var(--admin-space-md) var(--admin-space-lg);
}

.tenant-ui-mock .admin-dashboard .classes-hero-cta-hint {
    margin-top: var(--admin-space-sm);
}

.tenant-ui-mock .admin-dashboard .class-filter-form {
    padding: var(--admin-space-sm) var(--admin-space-md);
}

.tenant-ui-mock .admin-dashboard .classes-tab .card-header {
    padding: var(--admin-space-md) var(--admin-space-lg);
}

.tenant-ui-mock .admin-dashboard .admin-structure-panels {
    gap: var(--admin-space-lg);
}

.tenant-ui-mock .admin-dashboard .toolbar {
    margin-bottom: var(--admin-space-md);
    gap: var(--admin-space-sm);
}

.tenant-ui-mock .admin-dashboard .card .role-actions {
    gap: 12px;
}

@media (max-width: 720px) {
    .tenant-ui-mock .admin-dashboard .tabs {
        padding: 10px;
    }

    .tenant-ui-mock .admin-dashboard .tab-btn {
        flex: 1 1 auto;
        justify-content: center;
        min-width: min(100%, 140px);
    }
}
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startPush('scripts'); ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.collapse-toggle').forEach((btn) => {
        const targetId = btn.getAttribute('data-collapse-target');
        const target = targetId ? document.getElementById(targetId) : null;
        if (!target) return;

        const syncLabel = () => {
            const expanded = !target.hasAttribute('hidden');
            btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            btn.textContent = expanded ? 'Collapse' : 'Expand';
        };

        btn.addEventListener('click', () => {
            if (target.hasAttribute('hidden')) {
                target.removeAttribute('hidden');
            } else {
                target.setAttribute('hidden', 'hidden');
            }
            syncLabel();
        });

        syncLabel();
    });

    const bindAutoSubmit = (formId, selectId) => {
        const form = document.getElementById(formId);
        const select = document.getElementById(selectId);
        if (!form || !select) {
            return;
        }

        let submitTimer = null;
        select.addEventListener('change', () => {
            if (submitTimer) {
                window.clearTimeout(submitTimer);
            }
            submitTimer = window.setTimeout(() => form.submit(), 80);
        });
    };

    const modalOpenKey = 'adminProgramPlanOpenModal';
    const removeUrlById = {};
    const modalById = {};
    const toggleByModalId = {};

    const activateProgramPlanTab = (modal, key) => {
        const tabs = modal.querySelectorAll('.program-plan-tab');
        if (!tabs.length) {
            return;
        }

        tabs.forEach((tab) => {
            const tabKey = tab.getAttribute('data-program-plan-tab');
            const selected = tabKey === key;
            tab.setAttribute('aria-selected', selected ? 'true' : 'false');
            tab.setAttribute('tabindex', selected ? '0' : '-1');
        });

        modal.querySelectorAll('[data-program-plan-panel]').forEach((panel) => {
            const panelKey = panel.getAttribute('data-program-plan-panel');
            if (panelKey === key) {
                panel.removeAttribute('hidden');
            } else {
                panel.setAttribute('hidden', '');
            }
        });
    };

    const closeSingleModal = (modalId, options = {}) => {
        const modal = modalById[modalId];
        if (!modal) {
            return true;
        }

        modal.setAttribute('hidden', 'hidden');
        if (toggleByModalId[modalId]) {
            toggleByModalId[modalId].setAttribute('aria-expanded', 'false');
        }
        sessionStorage.removeItem(modalOpenKey);

        const hasVisibleModal = Object.values(modalById).some((panel) => !panel.hasAttribute('hidden'));
        if (!hasVisibleModal) {
            document.body.classList.remove('program-modal-open');
        }

        return true;
    };

    const closeProgramModals = (options = {}) => {
        const openModals = Object.values(modalById).filter((panel) => !panel.hasAttribute('hidden'));
        for (const modal of openModals) {
            if (!closeSingleModal(modal.id, options)) {
                return false;
            }
        }

        return true;
    };

    const openProgramModal = (modalId) => {
        const modal = modalById[modalId];
        if (!modal) {
            return;
        }

        modal.removeAttribute('hidden');
        activateProgramPlanTab(modal, 'build');
        if (toggleByModalId[modalId]) {
            toggleByModalId[modalId].setAttribute('aria-expanded', 'true');
        }
        document.body.classList.add('program-modal-open');
        sessionStorage.setItem(modalOpenKey, modalId);
    };

    document.querySelectorAll('.program-plan-modal').forEach((modal) => {
        const modalId = modal.id;
        modalById[modalId] = modal;

        modal.querySelectorAll('.program-plan-remove-form').forEach((form) => {
            const itemId = form.getAttribute('data-item-id');
            if (itemId) {
                removeUrlById[itemId] = form.getAttribute('action');
            }
        });

        const addForm = modal.querySelector('.program-plan-add-form');
        const addButton = modal.querySelector('.program-plan-add');
        const programIdInput = addForm ? addForm.querySelector('input[name="program_id"]') : null;
        const tokenInput = addForm ? addForm.querySelector('input[name="_token"]') : null;
        const yearSelect = addForm ? addForm.querySelector('select[name="year_level"]') : null;
        const semesterSelect = addForm ? addForm.querySelector('select[name="semester_id"]') : null;
        const subjectSelect = addForm ? addForm.querySelector('select[name="subject_id"]') : null;
        const yearCountSelect = modal.querySelector('.program-plan-year-count-select');
        const saveYearCountInput = modal.querySelector('.program-plan-save-year-count');

        const syncProgramYearCount = () => {
            if (!saveYearCountInput || !yearCountSelect) {
                return;
            }

            saveYearCountInput.value = yearCountSelect.value;
        };

        syncProgramYearCount();

        if (yearCountSelect) {
            yearCountSelect.addEventListener('change', syncProgramYearCount);
        }

        modal.querySelectorAll('.program-plan-persist-open').forEach((form) => {
            form.addEventListener('submit', () => {
                syncProgramYearCount();
                sessionStorage.setItem(modalOpenKey, modalId);
            });
        });

        const sendForm = async (url, payload) => {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                body: new URLSearchParams(payload),
            });

            if (!response.ok) {
                let message = `Request failed (${response.status}).`;
                const contentType = response.headers.get('content-type') || '';
                if (contentType.includes('application/json')) {
                    const data = await response.json();
                    const firstError = data.errors
                        ? Object.values(data.errors).flat()[0]
                        : null;
                    if (typeof firstError === 'string' && firstError.length > 0) {
                        message = firstError;
                    } else if (typeof data.message === 'string' && data.message.length > 0) {
                        message = data.message;
                    }
                }
                throw new Error(message);
            }
        };

        if (addForm) {
            addForm.addEventListener('submit', (event) => {
                event.preventDefault();
            });
        }

        if (addButton && yearSelect && semesterSelect && subjectSelect) {
            addButton.addEventListener('click', async () => {
                if (!yearSelect.value || !semesterSelect.value || !subjectSelect.value) {
                    return;
                }

                addButton.disabled = true;
                addButton.textContent = 'Adding...';

                try {
                    await sendForm(addForm.getAttribute('action'), {
                        _token: tokenInput.value,
                        program_id: programIdInput.value,
                        year_level: yearSelect.value,
                        semester_id: semesterSelect.value,
                        subject_id: subjectSelect.value,
                    });

                    sessionStorage.setItem(modalOpenKey, modalId);
                    window.location.reload();
                } catch (error) {
                    console.error(error);
                    alert(error && error.message ? error.message : 'Failed to add subject. Please try again.');
                    addButton.disabled = false;
                    addButton.textContent = 'Add Subject to Curriculum';
                }
            });
        }

        modal.querySelectorAll('.program-plan-remove').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const itemId = btn.getAttribute('data-item-id');
                const removeUrl = removeUrlById[itemId];
                if (!itemId || !removeUrl) {
                    return;
                }

                if (!confirm('Remove this subject from the curriculum?')) {
                    return;
                }

                btn.disabled = true;
                btn.textContent = 'Removing...';

                try {
                    await sendForm(removeUrl, { _token: tokenInput.value });
                    sessionStorage.setItem(modalOpenKey, modalId);
                    window.location.reload();
                } catch (error) {
                    console.error(error);
                    alert(error && error.message ? error.message : 'Failed to remove subject. Please try again.');
                    btn.disabled = false;
                    btn.textContent = 'Remove';
                }
            });
        });

        modal.querySelectorAll('.program-plan-tab').forEach((tab) => {
            tab.addEventListener('click', () => {
                const key = tab.getAttribute('data-program-plan-tab');
                if (!key) {
                    return;
                }
                activateProgramPlanTab(modal, key);
                tab.focus();
            });
        });
    });

    closeProgramModals({ force: true });

    document.querySelectorAll('.program-plan-toggle').forEach((btn) => {
        const targetId = btn.getAttribute('data-target');
        const target = targetId ? document.getElementById(targetId) : null;
        if (!targetId || !target) {
            return;
        }

        toggleByModalId[targetId] = btn;

        btn.addEventListener('click', () => {
            const isOpen = !target.hasAttribute('hidden');
            if (isOpen) {
                closeSingleModal(targetId);
                return;
            }

            if (!closeProgramModals()) {
                return;
            }

            openProgramModal(targetId);
        });
    });

    document.querySelectorAll('.program-plan-close').forEach((btn) => {
        const targetId = btn.getAttribute('data-close-target');
        if (!targetId) {
            return;
        }

        btn.addEventListener('click', () => {
            closeSingleModal(targetId);
        });
    });

    document.querySelectorAll('.program-plan-modal').forEach((modal) => {
        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeSingleModal(modal.id);
            }
        });
    });

    const aiSetupOverlayEl = document.getElementById('ai-setup-modal-overlay');
    const openAiSetupModalFn = () => {
        if (!aiSetupOverlayEl) {
            return;
        }
        closeProgramModals();
        aiSetupOverlayEl.removeAttribute('hidden');
        aiSetupOverlayEl.setAttribute('aria-hidden', 'false');
        document.body.classList.add('ai-setup-modal-open');
        const dlg = aiSetupOverlayEl.querySelector('.ai-setup-modal-dialog');
        if (dlg && typeof dlg.focus === 'function') {
            dlg.focus();
        }
        const inp = document.getElementById('aiChatInput');
        if (inp && !inp.disabled) {
            window.setTimeout(() => inp.focus(), 50);
        }
    };
    window.__closeAiSetupModal = () => {
        if (!aiSetupOverlayEl) {
            return;
        }
        aiSetupOverlayEl.setAttribute('hidden', '');
        aiSetupOverlayEl.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('ai-setup-modal-open');
    };
    document.querySelectorAll('.js-ai-setup-open').forEach((btn) => {
        btn.addEventListener('click', () => openAiSetupModalFn());
    });
    if (aiSetupOverlayEl) {
        aiSetupOverlayEl.querySelectorAll('.js-ai-setup-modal-close').forEach((closeBtn) => {
            closeBtn.addEventListener('click', () => window.__closeAiSetupModal());
        });
        aiSetupOverlayEl.addEventListener('click', (event) => {
            if (event.target === aiSetupOverlayEl) {
                window.__closeAiSetupModal();
            }
        });
        if (aiSetupOverlayEl.getAttribute('data-ai-setup-auto-open') === '1') {
            openAiSetupModalFn();
            aiSetupOverlayEl.removeAttribute('data-ai-setup-auto-open');
        }
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            const aiSetupOverlay = document.getElementById('ai-setup-modal-overlay');
            if (aiSetupOverlay && !aiSetupOverlay.hasAttribute('hidden')) {
                if (typeof window.__closeAiSetupModal === 'function') {
                    window.__closeAiSetupModal();
                }
                return;
            }
            closeProgramModals();
        }
    });

    const reopenModalId = sessionStorage.getItem(modalOpenKey);
    if (reopenModalId && modalById[reopenModalId]) {
        sessionStorage.removeItem(modalOpenKey);
        openProgramModal(reopenModalId);
    }

    const dept = document.getElementById('planner_department_id');
    const program = document.getElementById('planner_program_id');
    if (dept && program) {
        const options = Array.from(program.options).map(opt => ({
            value: opt.value,
            text: opt.text,
            dept: opt.dataset.departmentId || '',
        }));

        const rebuild = () => {
            const selectedDept = dept.value;
            const currentValue = program.value;
            program.innerHTML = '';

            options.forEach(opt => {
                if (selectedDept !== '' && opt.dept !== selectedDept) return;
                const el = document.createElement('option');
                el.value = opt.value;
                el.textContent = opt.text;
                el.dataset.departmentId = opt.dept;
                program.appendChild(el);
            });

            if (Array.from(program.options).some(o => o.value === currentValue)) {
                program.value = currentValue;
            }
        };

        dept.addEventListener('change', rebuild);
        rebuild();
    }

    let openRoleModal = null;
    const showRoleModal = (modal) => {
        if (!modal) {
            return;
        }
        modal.removeAttribute('hidden');
        document.body.classList.add('program-modal-open');
        openRoleModal = modal;
    };
    const hideRoleModal = (modal) => {
        if (!modal) {
            return;
        }
        modal.setAttribute('hidden', 'hidden');
        if (openRoleModal === modal) {
            openRoleModal = null;
        }
        if (!openRoleModal) {
            document.body.classList.remove('program-modal-open');
        }
    };

    // Some per-user modals are rendered inside hidden table rows.
    // Move all role modals to <body> so they can always be displayed.
    document.querySelectorAll('.role-form-modal').forEach((modal) => {
        if (modal.parentElement !== document.body) {
            document.body.appendChild(modal);
        }
    });

    document.querySelectorAll('[data-role-modal-open]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-role-modal-open');
            const modal = targetId ? document.getElementById(targetId) : null;
            if (!modal) {
                return;
            }
            if (openRoleModal && openRoleModal !== modal) {
                hideRoleModal(openRoleModal);
            }
            showRoleModal(modal);
        });
    });

    document.querySelectorAll('.role-form-modal').forEach((modal) => {
        modal.querySelectorAll('[data-role-modal-close]').forEach((closeBtn) => {
            closeBtn.addEventListener('click', () => hideRoleModal(modal));
        });
        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                hideRoleModal(modal);
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && openRoleModal) {
            hideRoleModal(openRoleModal);
            return;
        }
        if (event.key === 'Escape' && studentPasswordModal && !studentPasswordModal.hasAttribute('hidden')) {
            closeStudentPasswordModal();
            return;
        }
        if (event.key === 'Escape' && studentCredentialModal && !studentCredentialModal.hasAttribute('hidden')) {
            closeStudentCredentialModal();
            return;
        }
        if (event.key === 'Escape' && studentProgressModal && !studentProgressModal.hasAttribute('hidden')) {
            closeStudentProgressModal();
        }
    });

    const userSearchInput = document.getElementById('user-management-search');
    const userRoleFilter = document.getElementById('user-management-role-filter');
    if (userSearchInput) {
        const rows = Array.from(document.querySelectorAll('[data-user-row]'));
        const applyUserManagementFilters = () => {
            const query = (userSearchInput.value || '').trim().toLowerCase();
            const roleCode = (userRoleFilter && userRoleFilter.value ? userRoleFilter.value : '').trim().toLowerCase();
            rows.forEach((row) => {
                const haystack = (row.getAttribute('data-search') || '').toLowerCase();
                const rolesAttr = (row.getAttribute('data-active-roles') || '').toLowerCase();
                const roleTokens = rolesAttr.split(',').map((s) => s.trim()).filter(Boolean);
                const searchOk = query === '' || haystack.includes(query);
                const roleOk = roleCode === '' || roleTokens.includes(roleCode);
                row.hidden = !(searchOk && roleOk);
            });
        };

        userSearchInput.addEventListener('input', applyUserManagementFilters);
        if (userRoleFilter) {
            userRoleFilter.addEventListener('change', applyUserManagementFilters);
        }
        applyUserManagementFilters();
    }

    const studentSearchInput = document.getElementById('student-management-search');
    const studentProgressData = <?php echo json_encode($studentProgressMap ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const canEditStudentPersonal = <?php echo !empty($canEditStudentPersonal) ? 'true' : 'false'; ?>;
    const studentPersonalUpdateUrlTemplate = <?php echo json_encode(url('/tenant/admin/students/__ID__/personal'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const studentPasswordResetUrlTemplate = <?php echo json_encode(url('/tenant/admin/students/__ID__/password'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const studentProgressModal = document.getElementById('student-progress-modal');
    const studentProgressPanel = document.querySelector('#student-progress-modal .student-profile-dialog');
    const studentProgressCloseBtn = document.getElementById('student-progress-close');
    const studentPersonalView = document.getElementById('student-profile-personal-view');
    const studentPersonalForm = document.getElementById('student-profile-personal-form');
    const studentPersonalEditBtn = document.getElementById('student-profile-personal-edit');
    const studentResetPasswordBtn = document.getElementById('student-profile-reset-password');
    const studentPersonalCancelBtn = document.getElementById('student-profile-personal-cancel');
    const studentPasswordModal = document.getElementById('student-profile-password-modal');
    const studentPasswordForm = document.getElementById('student-profile-password-form');
    const studentPasswordCancelBtn = document.getElementById('student-profile-password-cancel');
    const studentPasswordError = document.getElementById('student-profile-password-error');
    const studentNewPasswordInput = document.getElementById('student-profile-new-password');
    const studentNewPasswordConfirmInput = document.getElementById('student-profile-new-password-confirmation');
    const studentPasswordAdminInput = document.getElementById('student-profile-password-admin-password');
    const studentCredentialModal = document.getElementById('student-profile-credential-modal');
    const studentCredentialForm = document.getElementById('student-profile-credential-form');
    const studentCredentialCancelBtn = document.getElementById('student-profile-credential-cancel');
    const studentCredentialError = document.getElementById('student-profile-credential-error');
    const studentAdminPasswordInput = document.getElementById('student-profile-admin-password');
    const studentPersonalCard = document.querySelector('.sp-card-personal');
    let activeStudentIdForEdit = '';

    const formatCurrency = (amount) => {
        return '₱' + parseFloat(amount || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };

    const getInitials = (name) => {
        if (!name) return 'NA';
        const parts = name.trim().split(/\s+/);
        if (parts.length === 1) return parts[0].substring(0, 2).toUpperCase();
        return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
    };

    const setProfileText = (id, value) => {
        const el = document.getElementById(id);
        if (!el) return;
        const text = (value === null || value === undefined || String(value).trim() === '') ? 'N/A' : String(value);
        el.textContent = text;
        if (text !== 'N/A') {
            el.setAttribute('title', text);
        } else {
            el.removeAttribute('title');
        }
    };

    const renderStudentProgress = (row) => {
        if (!row || !studentProgressModal || !studentProgressPanel) {
            return;
        }
        const studentId = (row.getAttribute('data-student-id') || '').trim();
        const data = studentProgressData[studentId] || null;
        if (!data) {
            return;
        }

        // Set the full profile link
        const fullProfileLink = document.getElementById('student-profile-full-link');
        if (fullProfileLink) {
            fullProfileLink.href = '<?php echo e(url('/tenant/students')); ?>/' + studentId + '/profile';
        }

        setProfileText('student-profile-name', data.full_name);
        setProfileText('student-profile-student-no', 'Student ID: ' + (data.student_no || 'N/A'));
        
        const initials = getInitials(data.full_name);
        document.getElementById('student-profile-initials').textContent = initials;

        const statusBadge = document.getElementById('student-profile-status-badge');
        statusBadge.textContent = (data.status || 'unknown').toUpperCase();
        statusBadge.className = 'student-profile-badge status-badge';
        if (data.status === 'active') {
            statusBadge.style.background = 'rgba(16, 185, 129, 0.2)';
            statusBadge.style.color = '#d1fae5';
        } else {
            statusBadge.style.background = 'rgba(239, 68, 68, 0.2)';
            statusBadge.style.color = '#fee2e2';
        }

        const academicBadge = document.getElementById('student-profile-academic-badge');
        academicBadge.textContent = data.enrolled_subjects_count > 0 ? 'ENROLLED' : 'NOT ENROLLED';

        const financialBadge = document.getElementById('student-profile-financial-badge');
        if (data.financial_status === 'has_balance') {
            financialBadge.textContent = 'HAS BALANCE';
            financialBadge.classList.add('has-balance');
        } else {
            financialBadge.textContent = 'CLEARED';
            financialBadge.classList.remove('has-balance');
        }

        setProfileText('student-profile-email', data.email);
        setProfileText('student-profile-phone', data.phone);
        setProfileText('student-profile-birthdate', data.birth_date ? data.birth_date + (data.age ? ' (' + data.age + ' years)' : '') : null);
        setProfileText('student-profile-gender', data.gender);
        setProfileText('student-profile-address', data.address);
        setProfileText('student-profile-last-login', data.last_login_at);

        document.getElementById('student-profile-year-level').textContent = data.year_level || 'N/A';
        document.getElementById('student-profile-passed-count').textContent = data.passed_subjects_count || 0;
        document.getElementById('student-profile-failed-count').textContent = data.failed_subjects_count || 0;
        setProfileText('student-profile-program', data.program_label);
        setProfileText('student-profile-department', data.department_label);

        const qualificationChip = document.getElementById('student-profile-qualification');
        qualificationChip.textContent = (data.qualification_status || 'N/A').toUpperCase();
        qualificationChip.classList.remove('student-progress-chip--good', 'student-progress-chip--warn', 'student-progress-chip--bad');
        const statusText = String(data.qualification_status || '').toLowerCase();
        if (statusText.includes('qualified')) {
            qualificationChip.classList.add('student-progress-chip--good');
        } else if (statusText.includes('pending') || statusText.includes('no current')) {
            qualificationChip.classList.add('student-progress-chip--warn');
        } else {
            qualificationChip.classList.add('student-progress-chip--bad');
        }

        document.getElementById('student-profile-wallet-balance').textContent = formatCurrency(data.wallet_balance);
        document.getElementById('student-profile-total-billed').textContent = formatCurrency(data.total_amount_due);
        document.getElementById('student-profile-total-paid').textContent = formatCurrency(data.total_amount_paid);
        document.getElementById('student-profile-outstanding').textContent = formatCurrency(data.outstanding_balance);

        document.getElementById('student-profile-term').textContent = data.enrollment_label || 'N/A';

        const enrollmentBody = document.getElementById('student-profile-enrollment-body');
        enrollmentBody.innerHTML = '';
        const currentEnrollment = Array.isArray(data.current_enrollment) ? data.current_enrollment : [];
        if (currentEnrollment.length === 0) {
            enrollmentBody.innerHTML = '<tr><td colspan="5" class="text-muted">No current enrollment</td></tr>';
        } else {
            currentEnrollment.forEach((enrollment) => {
                const tr = document.createElement('tr');
                const cells = [
                    enrollment.subject_code || 'N/A',
                    enrollment.subject_title || 'N/A',
                    enrollment.section || 'N/A',
                    String(enrollment.units ?? 0),
                ];
                cells.forEach((text) => {
                    const td = document.createElement('td');
                    td.textContent = text;
                    if (text && text !== 'N/A') {
                        td.title = text;
                    }
                    tr.appendChild(td);
                });
                const statusTd = document.createElement('td');
                const statusLabel = (enrollment.status || 'unknown').toUpperCase();
                statusTd.innerHTML = `<span class="status-pill ${enrollment.status}">${statusLabel}</span>`;
                statusTd.title = statusLabel;
                tr.appendChild(statusTd);
                enrollmentBody.appendChild(tr);
            });
        }

        const gradesContainer = document.getElementById('student-profile-grades-container');
        gradesContainer.innerHTML = '';
        const gradeHistory = Array.isArray(data.grade_history) ? data.grade_history : [];
        if (gradeHistory.length === 0) {
            gradesContainer.innerHTML = '<p class="text-muted">No grade history available</p>';
        } else {
            gradeHistory.forEach((termData) => {
                const termSection = document.createElement('div');
                termSection.className = 'grade-term-section';
                
                const termHeader = document.createElement('div');
                termHeader.className = 'grade-term-header';
                termHeader.textContent = termData.term || 'Unknown Term';
                termSection.appendChild(termHeader);

                const termList = document.createElement('div');
                termList.className = 'grade-term-list';
                
                const grades = Array.isArray(termData.grades) ? termData.grades : [];
                grades.forEach((grade) => {
                    const gradeItem = document.createElement('div');
                    gradeItem.className = 'grade-item';
                    gradeItem.innerHTML = `
                        <span class="grade-subject">${grade.subject_code || 'N/A'} - ${grade.subject_title || 'N/A'}</span>
                        <span class="grade-value ${grade.status}">${grade.grade_value || 'N/A'}</span>
                    `;
                    termList.appendChild(gradeItem);
                });

                termSection.appendChild(termList);
                gradesContainer.appendChild(termSection);
            });
        }

        const documentsContainer = document.getElementById('student-profile-documents-container');
        documentsContainer.innerHTML = '';
        const documents = Array.isArray(data.document_requests) ? data.document_requests : [];
        if (documents.length === 0) {
            documentsContainer.innerHTML = '<div class="student-profile-list-item"><span class="text-muted">No document requests</span></div>';
        } else {
            documents.forEach((doc) => {
                const docItem = document.createElement('div');
                docItem.className = 'student-profile-list-item';
                docItem.innerHTML = `
                    <div class="list-item-header">
                        <span class="list-item-title">${doc.type || 'N/A'}</span>
                        <span class="status-pill ${doc.status}">${(doc.status || 'pending').toUpperCase()}</span>
                    </div>
                    <div class="list-item-meta">Fee: ${formatCurrency(doc.fee)} • ${doc.created_at || 'N/A'}</div>
                `;
                documentsContainer.appendChild(docItem);
            });
        }

        const billingBody = document.getElementById('student-profile-billing-body');
        billingBody.innerHTML = '';
        const billingHistory = Array.isArray(data.billing_history) ? data.billing_history : [];
        if (billingHistory.length === 0) {
            billingBody.innerHTML = '<tr><td colspan="5" class="text-muted">No billing records</td></tr>';
        } else {
            billingHistory.forEach((billing) => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${billing.description || 'N/A'}</td>
                    <td>${formatCurrency(billing.amount_due)}</td>
                    <td>${formatCurrency(billing.amount_paid)}</td>
                    <td><span class="status-pill ${billing.payment_status}">${(billing.payment_status || 'pending').toUpperCase()}</span></td>
                    <td>${billing.due_date || 'N/A'}</td>
                `;
                billingBody.appendChild(tr);
            });
        }

        const clearancesContainer = document.getElementById('student-profile-clearances-container');
        clearancesContainer.innerHTML = '';
        const clearances = Array.isArray(data.clearances) ? data.clearances : [];
        if (clearances.length === 0) {
            clearancesContainer.innerHTML = '<div class="student-profile-list-item"><span class="text-muted">No clearance records</span></div>';
        } else {
            clearances.forEach((clearance) => {
                const clearanceItem = document.createElement('div');
                clearanceItem.className = 'student-profile-list-item';
                clearanceItem.innerHTML = `
                    <div class="list-item-header">
                        <span class="list-item-title">${clearance.requirement || 'N/A'}</span>
                        <span class="status-pill ${clearance.status}">${(clearance.status || 'pending').toUpperCase()}</span>
                    </div>
                    ${clearance.cleared_at ? '<div class="list-item-meta">Cleared on: ' + clearance.cleared_at + '</div>' : ''}
                `;
                clearancesContainer.appendChild(clearanceItem);
            });
        }

        const programProgressContainer = document.getElementById('student-profile-program-progress');
        programProgressContainer.innerHTML = '';
        const programProgress = Array.isArray(data.program_progress) ? data.program_progress : [];
        if (programProgress.length === 0) {
            programProgressContainer.innerHTML = '<div class="program-no-data">No curriculum data available.<br><span style="font-size:0.7rem;">Add subjects to this student\'s program curriculum.</span></div>';
        } else {
            programProgress.forEach((yearData, yearIndex) => {
                const yearBlock = document.createElement('div');
                yearBlock.className = 'program-year-block' + (yearData.is_current ? ' current-year is-expanded' : '');
                
                const courses = Array.isArray(yearData.courses) ? yearData.courses : [];
                const completedCount = yearData.completed_count || 0;
                const totalCount = yearData.total_count || courses.length;
                const progressPercent = yearData.progress_percent || 0;

                const yearHeader = document.createElement('div');
                yearHeader.className = 'program-year-header';
                yearHeader.innerHTML = `
                    <div class="program-year-title">
                        <span>Year ${yearData.year}</span>
                        ${yearData.is_current ? '<span class="program-year-badge current">Current</span>' : ''}
                    </div>
                    <div class="program-year-stats">
                        <span>${completedCount}/${totalCount}</span>
                        <div class="program-year-progress-bar">
                            <div class="program-year-progress-fill" style="width: ${progressPercent}%"></div>
                        </div>
                        <svg class="program-year-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </div>
                `;
                yearHeader.addEventListener('click', () => {
                    yearBlock.classList.toggle('is-expanded');
                });
                yearBlock.appendChild(yearHeader);

                const coursesList = document.createElement('div');
                coursesList.className = 'program-courses-list';
                
                if (courses.length === 0) {
                    coursesList.innerHTML = '<div class="program-course-item"><span class="text-muted">No courses in this year</span></div>';
                } else {
                    courses.forEach((course) => {
                        const statusIcon = course.status === 'completed' 
                            ? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>'
                            : course.status === 'ongoing'
                            ? '<svg viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="4"></circle></svg>'
                            : '';
                        
                        const statusLabel = course.status === 'completed' ? 'Passed'
                            : course.status === 'ongoing' ? 'Ongoing'
                            : 'Not Started';

                        const courseItem = document.createElement('div');
                        courseItem.className = 'program-course-item';
                        courseItem.innerHTML = `
                            <div class="program-course-status-icon ${course.status}">${statusIcon}</div>
                            <div class="program-course-info">
                                <span class="program-course-code">${course.code || 'N/A'}</span>
                                <span class="program-course-title"> - ${course.title || 'N/A'}</span>
                            </div>
                            <div class="program-course-meta">
                                <span class="program-course-units">${course.units || 0} units</span>
                                <span class="program-course-status-label ${course.status}">${statusLabel}</span>
                            </div>
                        `;
                        coursesList.appendChild(courseItem);
                    });
                }

                yearBlock.appendChild(coursesList);
                programProgressContainer.appendChild(yearBlock);
            });

            const legend = document.createElement('div');
            legend.className = 'program-progress-legend';
            legend.innerHTML = `
                <div class="program-legend-item">
                    <span class="program-legend-dot completed"></span>
                    <span>Passed</span>
                </div>
                <div class="program-legend-item">
                    <span class="program-legend-dot ongoing"></span>
                    <span>Ongoing</span>
                </div>
                <div class="program-legend-item">
                    <span class="program-legend-dot not_started"></span>
                    <span>Not Started</span>
                </div>
            `;
            programProgressContainer.appendChild(legend);
        }

        activeStudentIdForEdit = studentId;
        if (canEditStudentPersonal) {
            exitStudentPersonalEditMode();
            if (studentPersonalEditBtn) {
                studentPersonalEditBtn.hidden = false;
            }
            if (studentResetPasswordBtn) {
                studentResetPasswordBtn.hidden = false;
            }
            populateStudentPersonalForm(data);
        }

        document.querySelectorAll('[data-student-row]').forEach((r) => r.classList.remove('is-selected'));
        row.classList.add('is-selected');
        studentProgressModal.removeAttribute('hidden');
        document.body.classList.add('program-modal-open');
    };

    const populateStudentPersonalForm = (data) => {
        if (!studentPersonalForm || !data) {
            return;
        }
        const val = (v) => (v && v !== 'N/A' ? String(v) : '');
        const emailInput = document.getElementById('student-profile-input-email');
        const phoneInput = document.getElementById('student-profile-input-phone');
        const birthInput = document.getElementById('student-profile-input-birthdate');
        const genderInput = document.getElementById('student-profile-input-gender');
        const addressInput = document.getElementById('student-profile-input-address');
        if (emailInput) emailInput.value = val(data.email);
        if (phoneInput) phoneInput.value = val(data.phone);
        if (birthInput) birthInput.value = data.birth_date_value || '';
        if (genderInput) genderInput.value = data.gender_value || '';
        if (addressInput) addressInput.value = val(data.address);
    };

    const exitStudentPersonalEditMode = () => {
        if (studentPersonalCard) {
            studentPersonalCard.classList.remove('is-editing');
        }
        if (studentPersonalView) {
            studentPersonalView.hidden = false;
        }
        if (studentPersonalForm) {
            studentPersonalForm.hidden = true;
        }
        if (studentPersonalEditBtn) {
            studentPersonalEditBtn.hidden = false;
        }
    };

    const enterStudentPersonalEditMode = () => {
        if (studentPersonalCard) {
            studentPersonalCard.classList.add('is-editing');
        }
        if (studentPersonalView) {
            studentPersonalView.hidden = true;
        }
        if (studentPersonalForm) {
            studentPersonalForm.hidden = false;
        }
        if (studentPersonalEditBtn) {
            studentPersonalEditBtn.hidden = true;
        }
    };

    const closeStudentCredentialModal = () => {
        if (!studentCredentialModal) {
            return;
        }
        studentCredentialModal.setAttribute('hidden', 'hidden');
        if (studentAdminPasswordInput) {
            studentAdminPasswordInput.value = '';
        }
        if (studentCredentialError) {
            studentCredentialError.hidden = true;
            studentCredentialError.textContent = '';
        }
    };

    const closeStudentPasswordModal = () => {
        if (!studentPasswordModal) {
            return;
        }
        studentPasswordModal.setAttribute('hidden', 'hidden');
        if (studentPasswordForm) {
            studentPasswordForm.reset();
        }
        if (studentPasswordError) {
            studentPasswordError.hidden = true;
            studentPasswordError.textContent = '';
        }
    };

    const openStudentPasswordModal = () => {
        if (!studentPasswordModal) {
            return;
        }
        closeStudentCredentialModal();
        studentPasswordModal.removeAttribute('hidden');
        if (studentNewPasswordInput) {
            studentNewPasswordInput.focus();
        }
    };

    const applyStudentPersonalData = (student) => {
        if (!activeStudentIdForEdit || !studentProgressData[activeStudentIdForEdit]) {
            return;
        }
        const entry = studentProgressData[activeStudentIdForEdit];
        entry.email = student.email || entry.email;
        entry.phone = student.phone || '';
        entry.birth_date = student.birth_date || null;
        entry.birth_date_value = student.birth_date_value || '';
        entry.gender = student.gender || entry.gender;
        entry.gender_value = student.gender_value || '';
        entry.address = student.address || '';
        setProfileText('student-profile-email', entry.email);
        setProfileText('student-profile-phone', entry.phone || 'N/A');
        setProfileText('student-profile-birthdate', entry.birth_date);
        setProfileText('student-profile-gender', entry.gender);
        setProfileText('student-profile-address', entry.address || 'N/A');
        populateStudentPersonalForm(entry);
    };

    const closeStudentProgressModal = () => {
        if (!studentProgressModal) {
            return;
        }
        exitStudentPersonalEditMode();
        closeStudentCredentialModal();
        closeStudentPasswordModal();
        activeStudentIdForEdit = '';
        studentProgressModal.setAttribute('hidden', 'hidden');
        document.body.classList.remove('program-modal-open');
    };

    if (canEditStudentPersonal && studentPersonalEditBtn) {
        studentPersonalEditBtn.addEventListener('click', () => {
            enterStudentPersonalEditMode();
        });
    }

    if (canEditStudentPersonal && studentResetPasswordBtn) {
        studentResetPasswordBtn.addEventListener('click', () => {
            openStudentPasswordModal();
        });
    }

    if (canEditStudentPersonal && studentPasswordCancelBtn) {
        studentPasswordCancelBtn.addEventListener('click', closeStudentPasswordModal);
    }

    if (canEditStudentPersonal && studentPasswordForm) {
        studentPasswordForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!activeStudentIdForEdit || !studentNewPasswordInput || !studentNewPasswordConfirmInput || !studentPasswordAdminInput) {
                return;
            }

            const submitBtn = document.getElementById('student-profile-password-submit');
            if (submitBtn) submitBtn.disabled = true;
            if (studentPasswordError) {
                studentPasswordError.hidden = true;
                studentPasswordError.textContent = '';
            }

            const url = studentPasswordResetUrlTemplate.replace('__ID__', activeStudentIdForEdit);
            const body = {
                _token: csrfToken,
                _method: 'PATCH',
                password: studentNewPasswordInput.value,
                password_confirmation: studentNewPasswordConfirmInput.value,
                admin_password: studentPasswordAdminInput.value,
            };

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    credentials: 'same-origin',
                    body: new URLSearchParams(body),
                });

                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    const msg = data.errors?.admin_password?.[0]
                        || data.errors?.password?.[0]
                        || data.errors?.password_confirmation?.[0]
                        || data.message
                        || `Request failed (${response.status}).`;
                    if (studentPasswordError) {
                        studentPasswordError.textContent = msg;
                        studentPasswordError.hidden = false;
                    }
                    return;
                }

                closeStudentPasswordModal();
                window.alert(data.message || 'Student password has been reset.');
            } catch (error) {
                if (studentPasswordError) {
                    studentPasswordError.textContent = error.message || 'Could not reset password.';
                    studentPasswordError.hidden = false;
                }
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    if (canEditStudentPersonal && studentPersonalCancelBtn) {
        studentPersonalCancelBtn.addEventListener('click', () => {
            const data = studentProgressData[activeStudentIdForEdit];
            if (data) {
                populateStudentPersonalForm(data);
            }
            exitStudentPersonalEditMode();
        });
    }

    if (canEditStudentPersonal && studentPersonalForm) {
        studentPersonalForm.addEventListener('submit', (event) => {
            event.preventDefault();
            if (studentCredentialModal) {
                studentCredentialModal.removeAttribute('hidden');
            }
            if (studentAdminPasswordInput) {
                studentAdminPasswordInput.focus();
            }
        });
    }

    if (canEditStudentPersonal && studentCredentialCancelBtn) {
        studentCredentialCancelBtn.addEventListener('click', closeStudentCredentialModal);
    }

    if (canEditStudentPersonal && studentCredentialForm) {
        studentCredentialForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!activeStudentIdForEdit) {
                return;
            }
            const confirmBtn = document.getElementById('student-profile-credential-confirm');
            const emailInput = document.getElementById('student-profile-input-email');
            const phoneInput = document.getElementById('student-profile-input-phone');
            const birthInput = document.getElementById('student-profile-input-birthdate');
            const genderInput = document.getElementById('student-profile-input-gender');
            const addressInput = document.getElementById('student-profile-input-address');
            if (!emailInput || !studentAdminPasswordInput) {
                return;
            }

            if (confirmBtn) confirmBtn.disabled = true;
            if (studentCredentialError) {
                studentCredentialError.hidden = true;
                studentCredentialError.textContent = '';
            }

            const url = studentPersonalUpdateUrlTemplate.replace('__ID__', activeStudentIdForEdit);
            const body = {
                _token: csrfToken,
                _method: 'PATCH',
                admin_password: studentAdminPasswordInput.value,
                email: emailInput.value.trim(),
                phone: phoneInput ? phoneInput.value.trim() : '',
                birth_date: birthInput ? birthInput.value : '',
                gender: genderInput ? genderInput.value : '',
                address: addressInput ? addressInput.value.trim() : '',
            };

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    credentials: 'same-origin',
                    body: new URLSearchParams(body),
                });

                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    const msg = data.errors?.admin_password?.[0]
                        || data.errors?.email?.[0]
                        || data.message
                        || `Request failed (${response.status}).`;
                    if (studentCredentialError) {
                        studentCredentialError.textContent = msg;
                        studentCredentialError.hidden = false;
                    }
                    return;
                }

                if (data.student) {
                    applyStudentPersonalData(data.student);
                }
                closeStudentCredentialModal();
                exitStudentPersonalEditMode();
            } catch (error) {
                if (studentCredentialError) {
                    studentCredentialError.textContent = error.message || 'Could not save changes.';
                    studentCredentialError.hidden = false;
                }
            } finally {
                if (confirmBtn) confirmBtn.disabled = false;
            }
        });
    }

    const studentSubtabButtons = Array.from(document.querySelectorAll('[data-student-subtab]'));
    const studentSubpanels = Array.from(document.querySelectorAll('[data-student-subpanel]'));
    const studentRows = Array.from(document.querySelectorAll('[data-student-row]'));

    const activateStudentSubtab = (tabName) => {
        studentSubtabButtons.forEach((btn) => {
            btn.classList.toggle('active', btn.getAttribute('data-student-subtab') === tabName);
        });
        studentSubpanels.forEach((panel) => {
            panel.classList.toggle('active', panel.getAttribute('data-student-subpanel') === tabName);
        });
    };

    const filterStudentRows = () => {
        if (!studentSearchInput) {
            return;
        }
        const query = (studentSearchInput.value || '').trim().toLowerCase();
        const activePanel = document.querySelector('[data-student-subpanel].active');
        const scope = activePanel
            ? Array.from(activePanel.querySelectorAll('[data-student-row]'))
            : studentRows;
        scope.forEach((row) => {
            const haystack = (row.getAttribute('data-search') || '').toLowerCase();
            row.hidden = query !== '' && !haystack.includes(query);
        });
    };

    studentSubtabButtons.forEach((btn) => {
        btn.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            activateStudentSubtab(btn.getAttribute('data-student-subtab'));
            filterStudentRows();
        });
    });

    studentRows.forEach((row) => {
        row.addEventListener('click', (event) => {
            if (event.target.closest('button, a, input, select, textarea, form')) {
                return;
            }
            renderStudentProgress(row);
        });
    });

    if (studentSearchInput) {
        studentSearchInput.addEventListener('input', filterStudentRows);
        filterStudentRows();
    }

    if (studentProgressCloseBtn) {
        studentProgressCloseBtn.addEventListener('click', closeStudentProgressModal);
    }
    if (studentProgressModal) {
        studentProgressModal.addEventListener('click', (event) => {
            if (event.target === studentProgressModal) {
                closeStudentProgressModal();
            }
        });
    }
});
</script>
<?php $__env->stopPush(); ?>

<?php $__env->startPush('scripts'); ?>
<script>
function toggleDeanPopover(id) {
    var popover = document.getElementById(id);
    if (!popover) return;
    var isOpen = popover.style.display !== 'none';
    // Close all other open panels first
    document.querySelectorAll('.dean-popover').forEach(function(el) {
        el.style.display = 'none';
    });
    if (!isOpen) {
        popover.style.display = 'block';
        var sel = popover.querySelector('select');
        if (sel) sel.focus();
    }
}
</script>
<?php $__env->stopPush(); ?>

<?php $__env->stopSection(); ?>




<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\elearn\resources\views\tenant\admin.blade.php ENDPATH**/ ?>
