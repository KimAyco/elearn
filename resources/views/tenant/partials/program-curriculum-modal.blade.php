<?php
    $tabBuildId = $programPanelId . '-tab-build';
    $tabSavedId = $programPanelId . '-tab-saved';
    $tabSettingsId = $programPanelId . '-tab-settings';
    $panelBuildId = $programPanelId . '-panel-build';
    $panelSavedId = $programPanelId . '-panel-saved';
    $panelSettingsId = $programPanelId . '-panel-settings';
?>
<div id="<?php echo e($programPanelId); ?>" class="program-plan-modal" data-program-id="<?php echo e($program->id); ?>" hidden>
    <div class="program-plan-dialog" role="dialog" aria-modal="true" aria-label="Program Curriculum Editor">
        <div class="program-plan-head">
            <div class="program-plan-head-main">
                <span class="program-plan-eyebrow">Curriculum Builder</span>
                <h3 class="program-plan-title"><?php echo e($program->code); ?> — <?php echo e($program->name); ?></h3>
                <p class="program-plan-tagline"><?php echo e(ucfirst($program->degree_level)); ?> · Plan subjects by year and term; manage versions under other tabs.</p>
                <div class="program-plan-stat-chips" aria-label="Curriculum summary">
                    <span class="program-plan-chip"><?php echo e($programYearCount); ?> <?php echo e($programYearCount === 1 ? 'yr' : 'yrs'); ?></span>
                    <span class="program-plan-chip"><?php echo e($programPlannedCount); ?> subjects</span>
                    <span class="program-plan-chip"><?php echo e($prospectusesForProgram->count()); ?> saved</span>
                </div>
            </div>
            <button type="button" class="btn sm ghost program-plan-close" data-close-target="<?php echo e($programPanelId); ?>">Close</button>
        </div>

        <div class="program-plan-tabs-wrap">
            <div class="program-plan-tabs" role="tablist" aria-label="Curriculum editor sections">
                <button
                    type="button"
                    class="program-plan-tab"
                    role="tab"
                    id="<?php echo e($tabBuildId); ?>"
                    aria-controls="<?php echo e($panelBuildId); ?>"
                    aria-selected="true"
                    tabindex="0"
                    data-program-plan-tab="build"
                >Build</button>
                <button
                    type="button"
                    class="program-plan-tab"
                    role="tab"
                    id="<?php echo e($tabSavedId); ?>"
                    aria-controls="<?php echo e($panelSavedId); ?>"
                    aria-selected="false"
                    tabindex="-1"
                    data-program-plan-tab="saved"
                >Saved curricula</button>
                <button
                    type="button"
                    class="program-plan-tab"
                    role="tab"
                    id="<?php echo e($tabSettingsId); ?>"
                    aria-controls="<?php echo e($panelSettingsId); ?>"
                    aria-selected="false"
                    tabindex="-1"
                    data-program-plan-tab="settings"
                >Settings</button>
            </div>

            <div
                class="program-plan-tab-panel"
                role="tabpanel"
                id="<?php echo e($panelBuildId); ?>"
                aria-labelledby="<?php echo e($tabBuildId); ?>"
                data-program-plan-panel="build"
            >
                <div class="program-plan-build-layout">
                    <section class="program-plan-card program-plan-card-add">
                        <div class="program-plan-card-head">
                            <h4>Add subject</h4>
                            <span class="badge blue">Planner</span>
                        </div>
                        <form method="post" action="<?php echo e(url('/tenant/admin/curriculum-items')); ?>" class="stack program-plan-add-form">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="program_id" value="<?php echo e($program->id); ?>">
                            <div class="inline">
                                <div class="form-group">
                                    <label>Year Level</label>
                                    <select name="year_level" required>
                                        <?php for($y = 1; $y <= $programYearCount; $y++): ?>
                                            <option value="<?php echo e($y); ?>">Year <?php echo e($y); ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Semester / Term</label>
                                    <select name="semester_id" required>
                                        <?php if($fixedSemesters->count()): ?>
                                            <?php $__currentLoopData = $fixedSemesters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $fixedSemester): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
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
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        <?php else: ?>
                                            <option value="" disabled selected>No fixed semesters found</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Subject (From Subject Bank)</label>
                                <select name="subject_id" required>
                                    <?php if($programSubjects->count()): ?>
                                        <?php $__currentLoopData = $programSubjects->sortBy('code'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sub): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($sub->id); ?>"><?php echo e($sub->code); ?> - <?php echo e($sub->title); ?></option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    <?php else: ?>
                                        <?php
                                            $bankTotal = (int) ($programActiveSubjectBankCount ?? 0);
                                        ?>
                                        <option value="" disabled selected><?php echo e($bankTotal > 0 ? 'All active subjects are already in this curriculum (remove one to add again)' : 'No subjects found in the subject bank'); ?></option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <button class="btn primary sm program-plan-add" type="button">Add Subject to Curriculum</button>
                        </form>
                    </section>

                    <div class="program-plan-list">
                        <div class="program-plan-list-head">
                            <h4 class="program-plan-subtitle">Current Planned Subjects</h4>
                            <span class="text-muted"><?php echo e($programPlannedCount); ?> total subjects</span>
                        </div>
                        <?php for($year = 1; $year <= $programYearCount; $year++): ?>
                            <?php $yearItems = $programItemsByYear->get($year, collect()); ?>
                            <div class="year-segment">
                                <div class="year-segment-header">
                                    <h5>Year <?php echo e($year); ?></h5>
                                    <span class="badge"><?php echo e($yearItems->count()); ?> subjects</span>
                                </div>
                                <?php if($yearItems->isEmpty()): ?>
                                    <div class="program-plan-empty-state">
                                        <strong>No subjects planned yet.</strong>
                                        <span>Use the form above to add subjects for Year <?php echo e($year); ?>.</span>
                                    </div>
                                <?php else: ?>
                                    <div class="table-wrap">
                                        <table>
                                            <thead>
                                                <tr>
                                                    <th>Course Code</th>
                                                    <th>Course Title</th>
                                                    <th>LEC</th>
                                                    <th>LAB</th>
                                                    <th>Units</th>
                                                    <th>Pre-Req</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                    $previousSemesterLabel = null;
                                                    $semesterLecTotal = 0.0;
                                                    $semesterLabTotal = 0.0;
                                                    $semesterUnitsTotal = 0.0;
                                                ?>
                                                <?php foreach($yearItems as $item): ?>
                                                    <?php
                                                        $semesterLabel = (($item->semester->term_code ?? null) === '1ST')
                                                            ? 'First Semester'
                                                            : ((($item->semester->term_code ?? null) === '2ND')
                                                                ? 'Second Semester'
                                                                : ((($item->semester->term_code ?? null) === '3RD')
                                                                    ? 'Third Term'
                                                                    : ((($item->semester->term_code ?? null) === '4TH')
                                                                        ? 'Fourth Term'
                                                                        : ($item->semester->name ?? 'N/A'))));

                                                        $lec = (float) ($item->subject->weekly_hours ?? 0);
                                                        $lab = 0.0;
                                                        $units = (float) ($item->subject->units ?? 0);
                                                        $prereqCodes = $item->subject->prerequisites->pluck('code')->filter()->values()->all();
                                                    ?>

                                                    <?php if($previousSemesterLabel !== null && $previousSemesterLabel !== $semesterLabel): ?>
                                                        <tr class="semester-total-row">
                                                            <td colspan="7" style="font-weight:800; color:#0f172a;">
                                                                Total for <?php echo e($previousSemesterLabel); ?>: LEC <?php echo e(number_format($semesterLecTotal, 1)); ?>
                                                                · LAB <?php echo e(number_format($semesterLabTotal, 1)); ?>
                                                                · Units <?php echo e(number_format($semesterUnitsTotal, 1)); ?>
                                                            </td>
                                                        </tr>

                                                        <tr class="semester-separator-row">
                                                            <td colspan="7">
                                                                <div class="semester-separator">
                                                                    <span><?php echo e($semesterLabel); ?></span>
                                                                </div>
                                                            </td>
                                                        </tr>

                                                        <?php
                                                            $semesterLecTotal = 0.0;
                                                            $semesterLabTotal = 0.0;
                                                            $semesterUnitsTotal = 0.0;
                                                        ?>
                                                    <?php endif; ?>

                                                    <?php if($previousSemesterLabel === null): ?>
                                                        <tr class="semester-separator-row">
                                                            <td colspan="7">
                                                                <div class="semester-separator">
                                                                    <span><?php echo e($semesterLabel); ?></span>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    <?php endif; ?>

                                                    <?php
                                                        $semesterLecTotal += $lec;
                                                        $semesterLabTotal += $lab;
                                                        $semesterUnitsTotal += $units;
                                                    ?>

                                                    <tr data-existing-item-id="<?php echo e($item->id); ?>">
                                                        <td>
                                                            <span class="badge blue"><?php echo e($item->subject->code ?? 'N/A'); ?></span>
                                                        </td>
                                                        <td><?php echo e($item->subject->title ?? 'N/A'); ?></td>
                                                        <td><?php echo e($lec > 0 ? number_format($lec, 1) : '0'); ?></td>
                                                        <td><?php echo e($lab > 0 ? number_format($lab, 1) : '0'); ?></td>
                                                        <td><?php echo e($units > 0 ? number_format($units, 1) : '0'); ?></td>
                                                        <td><?php echo e(count($prereqCodes) ? implode(', ', $prereqCodes) : 'None'); ?></td>
                                                        <td>
                                                            <form method="post" action="<?php echo e(url('/tenant/admin/curriculum-items/' . $item->id . '/remove')); ?>" class="program-plan-remove-form" data-item-id="<?php echo e($item->id); ?>">
                                                                <?php echo csrf_field(); ?>
                                                                <button class="btn danger sm program-plan-remove" type="button" data-item-id="<?php echo e($item->id); ?>">Remove</button>
                                                            </form>
                                                        </td>
                                                    </tr>
                                                    <?php ($previousSemesterLabel = $semesterLabel); ?>
                                                <?php endforeach; ?>

                                                <?php if($previousSemesterLabel !== null): ?>
                                                    <tr class="semester-total-row">
                                                        <td colspan="7" style="font-weight:800; color:#0f172a;">
                                                            Total for <?php echo e($previousSemesterLabel); ?>: LEC <?php echo e(number_format($semesterLecTotal, 1)); ?>
                                                            · LAB <?php echo e(number_format($semesterLabTotal, 1)); ?>
                                                            · Units <?php echo e(number_format($semesterUnitsTotal, 1)); ?>
                                                        </td>
                                                    </tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>

            <div
                class="program-plan-tab-panel"
                role="tabpanel"
                id="<?php echo e($panelSavedId); ?>"
                aria-labelledby="<?php echo e($tabSavedId); ?>"
                data-program-plan-panel="saved"
                hidden
            >
                <div class="program-plan-saved-layout">
                    <section class="program-plan-card">
                        <div class="program-plan-card-head">
                            <h4>Save Curriculum</h4>
                            <span class="badge success">Snapshot</span>
                        </div>
                        <p class="text-muted">Save the current working curriculum with a name so you can load it again later.</p>
                        <form method="post" action="<?php echo e(url('/tenant/admin/program-prospectuses')); ?>" class="stack program-plan-persist-open">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="program_id" value="<?php echo e($program->id); ?>">
                            <input type="hidden" name="year_count" value="<?php echo e($programYearCount); ?>" class="program-plan-save-year-count">
                            <div class="form-group">
                                <label>Curriculum Name</label>
                                <input
                                    name="prospectus_name"
                                    required
                                    placeholder="e.g. BSIT Curriculum 2026-2027"
                                >
                            </div>
                            <button type="submit" class="btn success sm" onclick="return confirm('Save this current curriculum as a named curriculum snapshot?')">
                                Save Curriculum
                            </button>
                        </form>
                    </section>

                    <section class="program-plan-card">
                        <div class="program-plan-card-head">
                            <h4>Load Saved Curriculum</h4>
                            <span class="badge"><?php echo e($prospectusesForProgram->count()); ?> saved</span>
                        </div>
                        <?php if($prospectusesForProgram->count()): ?>
                            <form method="post" action="<?php echo e(url('/tenant/admin/program-prospectuses/load')); ?>" class="stack program-plan-persist-open">
                                <?php echo csrf_field(); ?>
                                <div class="form-group">
                                    <label>Saved Curriculum</label>
                                    <select name="program_prospectus_id" required>
                                        <?php $__currentLoopData = $prospectusesForProgram; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $prospectus): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($prospectus->id); ?>">
                                                <?php echo e($prospectus->name); ?> · <?php echo e((int) ($prospectus->year_count ?? 4)); ?> yrs · <?php echo e((int) ($prospectus->items_count ?? 0)); ?> subjects · <?php echo e($prospectus->status); ?>
                                            </option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </select>
                                </div>
                                <button
                                    type="submit"
                                    class="btn primary sm"
                                    onclick="return confirm('Load this saved curriculum into the current working curriculum?');"
                                >
                                    Load Curriculum
                                </button>
                            </form>
                        <?php else: ?>
                            <p class="text-muted">No saved curriculum yet for this program.</p>
                        <?php endif; ?>
                    </section>
                </div>
            </div>

            <div
                class="program-plan-tab-panel"
                role="tabpanel"
                id="<?php echo e($panelSettingsId); ?>"
                aria-labelledby="<?php echo e($tabSettingsId); ?>"
                data-program-plan-panel="settings"
                hidden
            >
                <div class="program-plan-settings-layout">
                    <section class="program-plan-card">
                        <div class="program-plan-card-head">
                            <h4>Program length</h4>
                            <span class="badge blue">Persistent</span>
                        </div>
                        <p class="text-muted">Total years controls how many year levels appear in the planner.</p>
                        <form method="post" action="<?php echo e(url('/tenant/admin/programs/' . $program->id . '/curriculum-settings')); ?>" class="stack program-plan-persist-open">
                            <?php echo csrf_field(); ?>
                            <div class="form-group">
                                <label>Total Years</label>
                                <select name="curriculum_year_count" class="program-plan-year-count-select" required>
                                    <?php for($y = 1; $y <= 8; $y++): ?>
                                        <option value="<?php echo e($y); ?>" <?php echo e($programYearCount === $y ? 'selected' : ''); ?>><?php echo e($y); ?> <?php echo e($y === 1 ? 'Year' : 'Years'); ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn primary sm">Save Year Setup</button>
                        </form>
                    </section>

                    <section class="program-plan-card program-plan-card-warning">
                        <div class="program-plan-card-head">
                            <h4>Start Blank</h4>
                            <span class="badge danger">Reset</span>
                        </div>
                        <p class="text-muted">Clear the current working curriculum for this program and start planning from scratch.</p>
                        <form method="post" action="<?php echo e(url('/tenant/admin/programs/' . $program->id . '/curriculum-reset')); ?>" class="stack program-plan-persist-open">
                            <?php echo csrf_field(); ?>
                            <button
                                type="submit"
                                class="btn danger sm"
                                onclick="return confirm('Start a new blank curriculum? This clears the current planned subjects for this program.');"
                            >
                                New Curriculum (Blank)
                            </button>
                        </form>
                    </section>
                </div>
            </div>
        </div>
    </div>
</div>
