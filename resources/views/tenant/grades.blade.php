@extends('layouts.app')

@section('title', 'Grades — School Portal')

@section('content')
@include('tenant.partials.tenant-mock-ui')
<div class="app-shell tenant-ui-mock">
    @include('tenant.partials.sidebar', ['active' => 'grades', 'sidebarClass' => 'sidebar--edu-mock'])

    <div class="main-content">
        @include('tenant.partials.mock-topbar')

        <main class="page-body">
            @if($isStudentGradesView)
                {{-- Student View: My Grades --}}
                <div class="card">
                    <div class="card-header">
                        <h2>My Released Grades</h2>
                        @if(!empty($studentGradesSemesterHeading))
                            <p class="text-muted" style="margin:6px 0 0; font-size:0.9rem; font-weight:500;">{{ $studentGradesSemesterHeading }}</p>
                        @endif
                    </div>

                    @if($studentGradeRows->isEmpty())
                        <div class="empty-state">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <p>No grades available yet.</p>
                            <p class="text-muted" style="margin-top:8px; font-size:0.9rem; max-width:36rem;">Subjects appear here after your enrollment is fully confirmed (same as when your classes are available).</p>
                        </div>
                    @else
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Subject Code</th>
                                        <th>Subject Title</th>
                                        <th>Section</th>
                                        <th>Semester</th>
                                        <th>
                                            {{ $studentGradePeriodHeader1 ?? 'Midterm' }}
                                            @if(isset($studentGradePeriodWeight1))
                                                <span class="text-muted" style="font-weight: 500; font-size: 0.85em;">({{ $studentGradePeriodWeight1 }}%)</span>
                                            @endif
                                        </th>
                                        <th>
                                            {{ $studentGradePeriodHeader2 ?? 'Finals' }}
                                            @if(isset($studentGradePeriodWeight2))
                                                <span class="text-muted" style="font-weight: 500; font-size: 0.85em;">({{ $studentGradePeriodWeight2 }}%)</span>
                                            @endif
                                        </th>
                                        <th>Overall</th>
                                        <th>Status</th>
                                        <th>Released</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($studentGradeRows as $row)
                                        <tr>
                                            <td><strong>{{ $row['subject_code'] }}</strong></td>
                                            <td>{{ $row['subject_title'] }}</td>
                                            <td>{{ $row['section_name'] }}</td>
                                            <td>{{ $row['semester_name'] }}</td>
                                            <td>
                                                @if($row['is_released'] && ($row['grade_period_1'] ?? null) !== null)
                                                    <strong class="fw-600">{{ $row['grade_period_1'] }}</strong>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($row['is_released'] && ($row['grade_period_2'] ?? null) !== null)
                                                    <strong class="fw-600">{{ $row['grade_period_2'] }}</strong>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if(!empty($row['overall_display']))
                                                    <strong class="fw-600">{{ $row['overall_display'] }}</strong>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="text-sm fw-600" style="letter-spacing: 0.02em;">{{ strtoupper($row['status_label_for_student'] ?? 'PENDING RELEASE') }}</span>
                                            </td>
                                            <td class="text-sm text-muted">
                                                @if($row['released_at'])
                                                    {{ $row['released_at']->format('M j, Y') }}
                                                @else
                                                    —
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @else
                {{-- Teacher/Staff View: Grade Management --}}
                <div id="grade-alert-container"></div>

                @if(($pendingCustomChainGrades ?? collect())->isNotEmpty())
                    <div class="card mt-20" style="border-left: 4px solid var(--accent, #6366f1);">
                        <div class="card-header" style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                            <div>
                                <h2 style="margin: 0;">Custom chain — your approvals</h2>
                                <p class="text-sm text-muted" style="margin: 6px 0 0;">{{ $pendingCustomChainGrades->count() }} grade(s) need your approval before they continue in the workflow.</p>
                            </div>
                            <a href="{{ url('/tenant/grades/pending-chain') }}" class="btn primary sm">Open approval list</a>
                        </div>
                    </div>
                @endif

                <div class="card">
                    <div class="card-header">
                        <h2>
                            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            Grade Entry - My Assigned Subjects
                        </h2>
                    </div>

                    @if(($teacherSubjectClasses ?? collect())->isEmpty())
                        <div class="empty-state">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                            <p>You have no assigned subject offerings with enrolled students.</p>
                            @if(config('app.debug'))
                                <div style="margin-top: 20px; padding: 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 0.75rem; text-align: left;">
                                    <strong>Debug Info:</strong><br>
                                    Teacher Enrollments Count: {{ $teacherEnrollments->count() }}<br>
                                    Subject Classes Count: {{ ($teacherSubjectClasses ?? collect())->count() }}<br>
                                    @if($teacherEnrollments->count() > 0)
                                        <br><strong>Sample Enrollment:</strong><br>
                                        Subject ID: {{ $teacherEnrollments->first()->offering?->subject_id ?? 'N/A' }}<br>
                                        Section ID: {{ $teacherEnrollments->first()->section_id ?? 'N/A' }}<br>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="grid cols-3" style="padding: 20px;">
                            @foreach($teacherSubjectClasses as $subjectClass)
                                @php
                                    $subject = $subjectClass['subject'];
                                    $classGroup = $subjectClass['class_group'];
                                    $studentCount = $subjectClass['student_count'];
                                    $enrollments = $subjectClass['enrollments'];
                                    
                                    // Count grade statuses
                                    $draftCount = 0;
                                    $submittedCount = 0;
                                    $completedCount = 0;
                                    
                                    foreach ($enrollments as $enr) {
                                        $grade = $teacherGradesByEnrollmentId->get($enr->id);
                                        $status = $grade?->status ?? 'none';
                                        if (in_array($status, ['none', 'draft', 'dean_rejected', 'chain_rejected'], true)) {
                                            $draftCount++;
                                        } elseif (in_array($status, ['submitted', 'pending_custom_approval'], true)) {
                                            $submittedCount++;
                                        } elseif (in_array($status, ['dean_approved', 'registrar_finalized', 'released'], true)) {
                                            $completedCount++;
                                        }
                                    }
                                @endphp
                                
                                <div
                                    class="card"
                                    style="
                                        cursor: pointer;
                                        display: flex;
                                        flex-direction: column;
                                        box-sizing: border-box;
                                        transition: transform 0.2s, box-shadow 0.2s;
                                        min-height: 270px;
                                        @if($studentCount === 0) opacity: 0.75; @endif
                                    "
                                    onclick="openSubjectGradeModal({{ $subject?->id ?? 0 }}, {{ $classGroup?->id ?? 0 }}, '{{ $subject?->code ?? 'N/A' }}', '{{ $classGroup?->name ?? 'N/A' }}')"
                                >
                                    <div class="card-header">
                                        <div style="display:flex; align-items:flex-start; gap: 12px; min-width: 0;">
                                            <div class="card-icon purple" aria-hidden="true" style="margin-top: 2px;">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M22 7.5V19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V7.5"></path>
                                                    <path d="M2 7.5l10-5 10 5"></path>
                                                    <path d="M6 12h4"></path>
                                                    <path d="M6 16h8"></path>
                                                </svg>
                                            </div>
                                            <div style="min-width: 0;">
                                                <div style="font-size: 0.75rem; font-weight: 800; color: var(--accent); text-transform: uppercase; letter-spacing: 0.06em;">
                                                    {{ $subject?->code ?? 'N/A' }}
                                                </div>
                                                <h3 style="margin: 6px 0 0; font-size: 1.05rem; line-height: 1.25;">
                                                    {{ $subject?->title ?? 'Untitled' }}
                                                </h3>
                                            </div>
                                        </div>
                                    </div>

                                    <div style="display:flex; align-items:center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 14px;">
                                        <div style="font-size: 0.875rem; color: var(--muted);">
                                            <strong>Class:</strong> {{ $classGroup?->name ?? 'N/A' }}
                                        </div>
                                        <span class="badge blue" title="Total enrolled students">{{ $studentCount }} STUDENTS</span>
                                    </div>

                                    <div style="display:flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px;">
                                        <span class="badge amber" title="Grades still in draft/pending">{{ $draftCount }} PENDING</span>
                                        @if($submittedCount > 0)
                                            <span class="badge blue" title="Submitted for review">{{ $submittedCount }} SUBMITTED</span>
                                        @endif
                                        @if($completedCount > 0)
                                            <span class="badge green" title="Approved/finalized/released">{{ $completedCount }} COMPLETED</span>
                                        @endif
                                    </div>

                                    <div style="margin-top: auto; padding-top: 14px; border-top: 1px solid var(--border); display:flex; align-items:center; justify-content: space-between; gap: 12px;">
                                        <div class="btn secondary sm" style="pointer-events:none; background: var(--bg-2); border-color: var(--border);">
                                            Manage grades →
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Grade Entry Modal --}}
                <div id="modal-subject-grades" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
                    <div style="background: white; border-radius: var(--radius-lg); max-width: min(96vw, 1320px); width: 94%; max-height: 90vh; overflow: hidden; display: flex; flex-direction: column;">
                        <div style="display: flex; align-items: center; justify-content: space-between; padding: 20px 24px; border-bottom: 1px solid var(--border);">
                            <div>
                                <h2 style="margin: 0; font-size: 1.2rem;">Grade Entry</h2>
                                <p style="margin: 4px 0 0; font-size: 0.875rem; color: var(--muted);">
                                    <span id="modal-subject-title"></span> - <span id="modal-section-title"></span>
                                </p>
                            </div>
                            <button onclick="closeSubjectGradeModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; padding: 4px 8px; color: var(--muted);">&times;</button>
                        </div>
                        
                        <div id="modal-grade-content" style="flex: 1; overflow-y: auto; padding: 24px;">
                            <!-- Content will be loaded here -->
                        </div>
                    </div>
                </div>

                @if((in_array('registrar', $roleCodes ?? [], true) || in_array('registrar_staff', $roleCodes ?? [], true)) && $registrarQueue->isNotEmpty())
                    <div class="card mt-20">
                        <div class="card-header">
                            <h2>
                                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>
                                </svg>
                                Registrar Queue
                            </h2>
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Subject</th>
                                        <th>Grade</th>
                                        <th>Status</th>
                                        <th>Submitted At</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($registrarQueue as $grade)
                                        <tr>
                                            <td>{{ $grade->student?->full_name ?? 'N/A' }}</td>
                                            <td>{{ $grade->offering?->subject?->code ?? 'N/A' }}</td>
                                            <td><strong>{{ $grade->grade_value }}</strong></td>
                                            <td>
                                                <span class="badge {{ $grade->status === 'registrar_finalized' ? 'purple' : 'green' }}">
                                                    {{ ucfirst(str_replace('_', ' ', $grade->status)) }}
                                                </span>
                                            </td>
                                            <td class="text-sm">{{ $grade->submitted_at?->format('M j, Y g:i A') ?? 'N/A' }}</td>
                                            <td>
                                                @if($grade->status === 'submitted')
                                                    <form method="post" action="{{ url('/tenant/grades/' . $grade->id . '/release') }}" style="display:inline;">
                                                        @csrf
                                                        <button type="submit" class="btn sm success">Release to Student</button>
                                                    </form>
                                                @elseif($grade->status === 'dean_approved')
                                                    <form method="post" action="{{ url('/tenant/grades/' . $grade->id . '/release') }}" style="display:inline;">
                                                        @csrf
                                                        <button type="submit" class="btn sm success">Release to Student</button>
                                                    </form>
                                                @elseif($grade->status === 'registrar_finalized')
                                                    <form method="post" action="{{ url('/tenant/grades/' . $grade->id . '/release') }}" style="display:inline;">
                                                        @csrf
                                                        <button type="submit" class="btn sm success">Release to Student</button>
                                                    </form>
                                                @elseif($grade->status === 'released')
                                                    <span class="badge green">Released</span>
                                                @else
                                                    <span class="text-xs text-muted">No actions</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            @endif
        </main>
    </div>
</div>
@endsection

@push('styles')
<style>
    /* Grade scheme modal: keep component inputs visible (table + flex was collapsing cells) */
    #grades-table.grades-table--scheme {
        width: 100%;
        table-layout: auto;
    }
    #grades-table.grades-table--scheme .grade-scheme-comp-cell {
        min-width: 172px;
        width: 172px;
        padding: 10px 10px;
        box-sizing: border-box;
    }
    #grades-table.grades-table--scheme .grade-scheme-score-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
        align-items: end;
    }
    #grades-table.grades-table--scheme .grade-scheme-field-label {
        display: block;
        font-size: 0.65rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--muted, #64748b);
        margin-bottom: 4px;
    }
    #grades-table.grades-table--scheme .grade-scheme-num-input {
        width: 100%;
        box-sizing: border-box;
        min-height: 38px;
        min-width: 0;
    }
    #grades-table.grades-table--scheme .grade-scheme-sync-wrap {
        margin-top: 10px;
    }
    #grades-table.grades-table--scheme .grade-scheme-sync-wrap .btn-sync-scheme-lms {
        width: 100%;
        box-sizing: border-box;
    }
    #modal-subject-grades .table-wrap--grades-scheme {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        margin: 0 -4px;
        padding: 4px;
    }
</style>
@endpush

@push('scripts')
@php
    $ogrSchema = isset($offeringGradeSchemes) && ($offeringGradeSchemes instanceof \Illuminate\Support\Collection) && $offeringGradeSchemes->isNotEmpty()
        ? $offeringGradeSchemes->mapWithKeys(function ($scheme, $oid) {
            $itemRow = fn ($it) => [
                'id' => (int) $it->id,
                'label' => (string) $it->label,
                'kind' => (string) $it->kind,
                'weight_percent' => (float) $it->weight_percent,
                'lms_quiz_id' => $it->lms_quiz_id !== null ? (int) $it->lms_quiz_id : null,
            ];
            if ($scheme->relationLoaded('sections') && $scheme->sections->isNotEmpty()) {
                return [(int) $oid => [
                    'sections' => $scheme->sections->map(fn ($s) => [
                        'label' => (string) $s->label,
                        'weight_percent' => (float) $s->weight_percent,
                        'items' => $s->items->map($itemRow)->values()->all(),
                    ])->values()->all(),
                ]];
            }

            return [(int) $oid => [
                'sections' => [[
                    'label' => 'Grade components',
                    'weight_percent' => 100.0,
                    'items' => $scheme->items->map($itemRow)->values()->all(),
                ]],
            ]];
        })->all()
        : [];
@endphp
<script>
    // CSRF token for AJAX requests
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    // Subject grades modal data
    const teacherEnrollments = @json($teacherEnrollments ?? []);
    let teacherGradesByEnrollmentId = @json($teacherGradesByEnrollmentId ?? []);
    const offeringGradeSchemes = @json($ogrSchema);

    /** @type {{ sections: Array<{label:string,weight_percent:number,items:Array<{id:number,label:string,kind:string,weight_percent:number,lms_quiz_id:number|null}>}> } | null} */
    let activeModalScheme = null;

    function getSchemeForOffering(offeringId) {
        if (offeringId == null) return null;
        const raw = offeringGradeSchemes[String(offeringId)] ?? offeringGradeSchemes[offeringId];
        if (!raw || !Array.isArray(raw.sections) || raw.sections.length === 0) return null;
        let n = 0;
        for (const s of raw.sections) {
            n += (s.items && s.items.length) ? s.items.length : 0;
        }
        if (n === 0) return null;
        return raw;
    }

    function buildScoreMap(grade) {
        const map = {};
        const list = grade?.scheme_item_scores || grade?.schemeItemScores || [];
        if (!Array.isArray(list)) return map;
        for (const r of list) {
            const id = r.scheme_item_id;
            if (id == null) continue;
            map[Number(id)] = { score: r.score, max_score: r.max_score };
        }
        return map;
    }

    // Open subject grade modal
    function openSubjectGradeModal(subjectId, classGroupId, subjectCode, className) {
        const modal = document.getElementById('modal-subject-grades');
        const content = document.getElementById('modal-grade-content');
        const titleEl = document.getElementById('modal-subject-title');
        const sectionEl = document.getElementById('modal-section-title');
        
        if (!modal || !content) return;
        
        titleEl.textContent = subjectCode;
        sectionEl.textContent = className;
        
        // Filter enrollments for this subject and class group (via section identifier CG-{id})
        const enrollments = teacherEnrollments.filter(e => {
            const sectionIdentifier = e.section?.identifier || '';
            return e.offering?.subject_id === subjectId && 
                   sectionIdentifier === `CG-${classGroupId}`;
        });

        const offeringIds = [...new Set(enrollments.map(e => e.subject_offering_id).filter((id) => id != null))];
        activeModalScheme = offeringIds.length === 1 ? getSchemeForOffering(offeringIds[0]) : null;
        
        if (enrollments.length === 0) {
            content.innerHTML = '<p style="text-align: center; color: var(--muted); padding: 40px;">No students enrolled.</p>';
        } else {
            if (offeringIds.length > 1) {
                activeModalScheme = null;
            }
            content.innerHTML = generateGradeTable(enrollments);
            content.querySelectorAll('tr[data-enrollment-id]').forEach((row) => {
                if (row.dataset.schemeMode === '1' && activeModalScheme) {
                    updateSchemeOverallForRow(row, activeModalScheme);
                } else {
                    updateOverallForRow(row);
                }
            });
        }
        
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    
    // Close subject grade modal
    function closeSubjectGradeModal() {
        const modal = document.getElementById('modal-subject-grades');
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = '';
        }
    }
    
    function generateGradeTable(enrollments) {
        if (activeModalScheme) {
            return generateSchemeGradeTable(enrollments, activeModalScheme);
        }
        return generateLegacyGradeTable(enrollments);
    }

    function generateLegacyGradeTable(enrollments) {
        let html = `
            <div class="table-wrap">
                <table id="grades-table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th style="width: 120px;">Midterm</th>
                            <th style="width: 120px;">Finals</th>
                            <th style="width: 120px;">Overall</th>
                            <th style="width: 200px;">Remarks</th>
                            <th style="width: 120px;">Status</th>
                            <th style="width: 180px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
        `;

        enrollments.forEach(enrollment => {
            const grade = teacherGradesByEnrollmentId[enrollment.id] ?? teacherGradesByEnrollmentId[String(enrollment.id)];
            const student = enrollment.student;
            const status = grade?.status || 'none';
            const canEdit = ['none', 'draft', 'dean_rejected', 'chain_rejected'].includes(status);
            const canSubmit = grade && ['draft', 'dean_rejected', 'chain_rejected'].includes(status);
            const midtermValue = grade?.midterm_grade ?? '';
            const finalsValue = grade?.finals_grade ?? '';
            const overallValue = grade?.grade_value || '';
            const remarksValue = grade?.submitted_remarks || '';

            const statusMap = {
                'none': {label: 'Not Started', color: ''},
                'draft': {label: 'In progress', color: 'amber'},
                'submitted': {label: 'Submitted', color: 'blue'},
                'dean_approved': {label: 'Dean Approved', color: 'green'},
                'dean_rejected': {label: 'Dean Rejected', color: 'red'},
                'registrar_finalized': {label: 'Finalized', color: 'purple'},
                'released': {label: 'Released', color: 'green'},
                'pending_custom_approval': {label: 'Chain approval', color: 'blue'},
                'chain_rejected': {label: 'Chain rejected', color: 'red'},
            };
            const statusDisplay = statusMap[status] || {label: status, color: ''};

            html += `
                <tr data-enrollment-id="${enrollment.id}"
                    data-grade-id="${grade?.id || ''}"
                    data-scheme-mode="0"
                    data-can-edit="${canEdit ? '1' : '0'}"
                    data-can-submit="${canSubmit ? '1' : '0'}">
                    <td>
                        <strong>${student?.full_name || 'N/A'}</strong><br>
                        <span class="text-xs text-muted">${student?.email || ''}</span>
                    </td>
                    <td>
                        <input type="text"
                               class="grade-midterm-input"
                               value="${midtermValue}"
                               placeholder="e.g. 1.0"
                               maxlength="10"
                               style="width: 100%; padding: 6px 8px; font-size: 0.875rem;"
                               ${canEdit ? '' : 'readonly disabled'}>
                    </td>
                    <td>
                        <input type="text"
                               class="grade-finals-input"
                               value="${finalsValue}"
                               placeholder="e.g. 1.0"
                               maxlength="10"
                               style="width: 100%; padding: 6px 8px; font-size: 0.875rem;"
                               ${canEdit ? '' : 'readonly disabled'}>
                    </td>
                    <td>
                        <input type="text"
                               class="grade-value-input"
                               value="${overallValue}"
                               placeholder="Auto"
                               maxlength="10"
                               style="width: 100%; padding: 6px 8px; font-size: 0.875rem; background: #f8fafc;"
                               readonly>
                    </td>
                    <td>
                        <input type="text"
                               class="grade-remarks-input"
                               value="${remarksValue}"
                               placeholder="Optional"
                               maxlength="255"
                               style="width: 100%; padding: 6px 8px; font-size: 0.875rem;"
                               ${canEdit ? '' : 'readonly disabled'}>
                    </td>
                    <td>
                        <span class="badge ${statusDisplay.color} grade-status-badge">
                            ${statusDisplay.label}
                        </span>
                    </td>
                    <td>
                        ${canEdit ? `
                            <button type="button" class="btn btn-save-draft sm secondary" style="margin-right: 4px;">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                                </svg>
                                Save
                            </button>
                        ` : ''}
                        ${canSubmit ? `
                            <button type="button" class="btn btn-submit-grade sm success">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                Submit
                            </button>
                        ` : ''}
                    </td>
                </tr>
            `;
        });

        html += `
                    </tbody>
                </table>
            </div>
        `;

        return html;
    }

    function schemeSectionsList(scheme) {
        const raw = scheme && scheme.sections ? scheme.sections : [];
        return Array.isArray(raw) ? raw : [];
    }

    function schemeItemsFlat(scheme) {
        if (!scheme || !scheme.sections) return [];
        return scheme.sections.flatMap((s) => s.items || []);
    }

    function generateSchemeGradeTable(enrollments, scheme) {
        const sections = schemeSectionsList(scheme);

        let headerRow1 = '<th rowspan="2">Student</th>';
        let headerRow2 = '';
        sections.forEach((sec) => {
            const items = sec.items || [];
            const ncol = Math.max(items.length, 1);
            const wl = escapeHtml(String(sec.weight_percent ?? ''));
            headerRow1 += `<th colspan="${ncol}" style="background:var(--bg-2,#f1f5f9);vertical-align:middle;"><div style="font-weight:700;">${escapeHtml(sec.label || 'Section')}</div><div class="text-xs text-muted" style="font-weight:400;">${wl}% of course grade</div></th>`;
            items.forEach((item) => {
                const iw = escapeHtml(String(item.weight_percent ?? ''));
                headerRow2 += `<th class="grade-scheme-th" style="min-width: 152px;"><div style="font-weight:700;">${escapeHtml(item.label)}</div><div class="text-xs text-muted" style="font-weight:400;">${iw}% within section</div></th>`;
            });
            if (items.length === 0) {
                headerRow2 += `<th class="text-muted">—</th>`;
            }
        });
        headerRow1 += '<th rowspan="2" style="width: 100px;">Overall</th><th rowspan="2" style="width: 200px;">Remarks</th><th rowspan="2" style="width: 120px;">Status</th><th rowspan="2" style="width: 200px;">Actions</th>';

        let html = `
            <p class="text-sm text-muted" style="margin: 0 0 12px;">Enter <strong>Score</strong> and <strong>Out of</strong> for each component; <strong>overall</strong> uses section weights and within-section weights. Use <strong>Sync LMS</strong> when linked to a quiz.</p>
            <div class="table-wrap table-wrap--grades-scheme">
                <table id="grades-table" class="grades-table--scheme">
                    <thead>
                        <tr>${headerRow1}</tr>
                        <tr>${headerRow2}</tr>
                    </thead>
                    <tbody>
        `;

        enrollments.forEach((enrollment) => {
            const grade = teacherGradesByEnrollmentId[enrollment.id] ?? teacherGradesByEnrollmentId[String(enrollment.id)];
            const student = enrollment.student;
            const status = grade?.status || 'none';
            const canEdit = ['none', 'draft', 'dean_rejected', 'chain_rejected'].includes(status);
            const canSubmit = grade && ['draft', 'dean_rejected', 'chain_rejected'].includes(status);
            const scoreMap = buildScoreMap(grade);
            const overallValue = grade?.grade_value || '';
            const remarksValue = grade?.submitted_remarks || '';

            const statusMap = {
                'none': {label: 'Not Started', color: ''},
                'draft': {label: 'In progress', color: 'amber'},
                'submitted': {label: 'Submitted', color: 'blue'},
                'dean_approved': {label: 'Dean Approved', color: 'green'},
                'dean_rejected': {label: 'Dean Rejected', color: 'red'},
                'registrar_finalized': {label: 'Finalized', color: 'purple'},
                'released': {label: 'Released', color: 'green'},
                'pending_custom_approval': {label: 'Chain approval', color: 'blue'},
                'chain_rejected': {label: 'Chain rejected', color: 'red'},
            };
            const statusDisplay = statusMap[status] || {label: status, color: ''};

            let itemCells = '';
            sections.forEach((sec) => {
                const items = sec.items || [];
                items.forEach((item) => {
                    const s = scoreMap[item.id];
                    const sVal = s?.score != null && s.score !== '' ? String(s.score) : '';
                    const mVal = s?.max_score != null && s.max_score !== '' ? String(s.max_score) : '';
                    const syncBtn = item.lms_quiz_id
                        ? `<div class="grade-scheme-sync-wrap"><button type="button" class="btn sm secondary btn-sync-scheme-lms" data-scheme-item-id="${item.id}" ${canEdit ? '' : 'disabled'}>Sync LMS</button></div>`
                        : '';
                    itemCells += `
                        <td class="grade-scheme-comp-cell">
                            <div class="grade-scheme-comp-stack">
                                <div class="grade-scheme-score-row">
                                    <div>
                                        <span class="grade-scheme-field-label">Score</span>
                                        <input type="number" step="any" class="input scheme-score-inp grade-scheme-num-input" data-scheme-item-score="${item.id}" value="${sVal}" placeholder="0" ${canEdit ? '' : 'readonly disabled'}>
                                    </div>
                                    <div>
                                        <span class="grade-scheme-field-label">Out of</span>
                                        <input type="number" step="any" class="input scheme-max-inp grade-scheme-num-input" data-scheme-item-max="${item.id}" value="${mVal}" placeholder="100" ${canEdit ? '' : 'readonly disabled'}>
                                    </div>
                                </div>
                                ${syncBtn}
                            </div>
                        </td>
                    `;
                });
                if (items.length === 0) {
                    itemCells += '<td class="text-muted">—</td>';
                }
            });

            html += `
                <tr data-enrollment-id="${enrollment.id}"
                    data-grade-id="${grade?.id || ''}"
                    data-scheme-mode="1"
                    data-can-edit="${canEdit ? '1' : '0'}"
                    data-can-submit="${canSubmit ? '1' : '0'}">
                    <td>
                        <strong>${escapeHtml(student?.full_name || 'N/A')}</strong><br>
                        <span class="text-xs text-muted">${escapeHtml(student?.email || '')}</span>
                    </td>
                    ${itemCells}
                    <td>
                        <input type="text"
                               class="grade-value-input"
                               value="${overallValue}"
                               placeholder="Auto"
                               maxlength="12"
                               style="width: 100%; padding: 6px 8px; font-size: 0.875rem; background: #f8fafc;"
                               readonly>
                    </td>
                    <td>
                        <input type="text"
                               class="grade-remarks-input"
                               value="${escapeHtml(remarksValue)}"
                               placeholder="Optional"
                               maxlength="255"
                               style="width: 100%; padding: 6px 8px; font-size: 0.875rem;"
                               ${canEdit ? '' : 'readonly disabled'}>
                    </td>
                    <td>
                        <span class="badge ${statusDisplay.color} grade-status-badge">
                            ${statusDisplay.label}
                        </span>
                    </td>
                    <td>
                        ${canEdit ? `
                            <button type="button" class="btn btn-save-draft sm secondary" style="margin-right: 4px;">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                                </svg>
                                Save scores
                            </button>
                        ` : ''}
                        ${canSubmit ? `
                            <button type="button" class="btn btn-submit-grade sm success">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                Submit
                            </button>
                        ` : ''}
                    </td>
                </tr>
            `;
        });

        html += `
                    </tbody>
                </table>
            </div>
        `;

        return html;
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function parseGradeNumber(raw) {
        const cleaned = String(raw ?? '').trim();
        if (cleaned === '') return null;
        const value = Number(cleaned);
        if (!Number.isFinite(value)) return null;
        return value;
    }

    function normalizedPercentFromInputs(scoreRaw, maxRaw) {
        const score = parseGradeNumber(scoreRaw);
        if (score === null) return null;
        const maxS = parseGradeNumber(maxRaw);
        if (maxS !== null && maxS > 0) {
            return (score / maxS) * 100;
        }
        return score;
    }

    function computeOverall(midtermRaw, finalsRaw) {
        const midterm = parseGradeNumber(midtermRaw);
        const finals = parseGradeNumber(finalsRaw);
        if (midterm === null || finals === null) return '';
        const overall = (midterm + finals) / 2;
        return overall.toFixed(2);
    }

    function updateOverallForRow(row) {
        if (!row) return;
        const midtermInput = row.querySelector('.grade-midterm-input');
        const finalsInput = row.querySelector('.grade-finals-input');
        const overallInput = row.querySelector('.grade-value-input');
        if (!midtermInput || !finalsInput || !overallInput) return;
        overallInput.value = computeOverall(midtermInput.value, finalsInput.value);
    }

    function updateSchemeOverallForRow(row, scheme) {
        if (!row || !scheme || !Array.isArray(scheme.sections)) return;
        const overallInput = row.querySelector('.grade-value-input');
        if (!overallInput) return;
        let total = 0;
        for (const sec of scheme.sections) {
            const items = sec.items || [];
            let sectionAvg = 0;
            for (const item of items) {
                const sEl = row.querySelector(`[data-scheme-item-score="${item.id}"]`);
                const mEl = row.querySelector(`[data-scheme-item-max="${item.id}"]`);
                const pct = normalizedPercentFromInputs(sEl?.value, mEl?.value);
                if (pct === null) {
                    overallInput.value = '';
                    return;
                }
                sectionAvg += pct * (Number(item.weight_percent) / 100);
            }
            total += sectionAvg * (Number(sec.weight_percent) / 100);
        }
        overallInput.value = total.toFixed(2);
    }

    function applySchemeScoresFromGrade(row, grade, scheme) {
        if (!row || !grade || !scheme) return;
        const map = buildScoreMap(grade);
        const flatItems = scheme.sections ? scheme.sections.flatMap((s) => s.items || []) : [];
        for (const item of flatItems) {
            const s = map[item.id];
            const sEl = row.querySelector(`[data-scheme-item-score="${item.id}"]`);
            const mEl = row.querySelector(`[data-scheme-item-max="${item.id}"]`);
            if (sEl) sEl.value = s?.score != null && s.score !== '' ? String(s.score) : '';
            if (mEl) mEl.value = s?.max_score != null && s.max_score !== '' ? String(s.max_score) : '';
        }
        const ov = row.querySelector('.grade-value-input');
        if (ov && grade.grade_value != null) ov.value = String(grade.grade_value);
    }
    
    // Close modal on escape key or backdrop click
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeSubjectGradeModal();
    });
    
    document.getElementById('modal-subject-grades')?.addEventListener('click', (e) => {
        if (e.target.id === 'modal-subject-grades') {
            closeSubjectGradeModal();
        }
    });

    // Show alert message
    function showAlert(message, type = 'success') {
        const container = document.getElementById('grade-alert-container');
        if (!container) return;

        const alert = document.createElement('div');
        alert.className = `alert ${type}`;
        alert.innerHTML = `
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                ${type === 'success' ? 
                    '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>' :
                    '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>'}
            </svg>
            <span>${message}</span>
        `;
        container.appendChild(alert);

        setTimeout(() => {
            alert.style.transition = 'opacity .5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    }

    // Update row status badge
    function updateRowStatus(row, status, gradeId) {
        const statusMap = {
            'none': {label: 'Not Started', color: ''},
            'draft': {label: 'In progress', color: 'amber'},
            'submitted': {label: 'Submitted', color: 'blue'},
            'dean_approved': {label: 'Dean Approved', color: 'green'},
            'dean_rejected': {label: 'Dean Rejected', color: 'red'},
            'registrar_finalized': {label: 'Finalized', color: 'purple'},
            'released': {label: 'Released', color: 'green'},
            'pending_custom_approval': {label: 'Chain approval', color: 'blue'},
            'chain_rejected': {label: 'Chain rejected', color: 'red'},
        };

        const statusInfo = statusMap[status] || {label: status, color: ''};
        const badge = row.querySelector('.grade-status-badge');
        if (badge) {
            badge.className = `badge ${statusInfo.color} grade-status-badge`;
            badge.textContent = statusInfo.label;
        }

        // Update row attributes
        if (gradeId) {
            row.dataset.gradeId = gradeId;
        }

        // Update edit/submit capabilities
        const canEdit = ['none', 'draft', 'dean_rejected', 'chain_rejected'].includes(status);
        const canSubmit = gradeId && ['draft', 'dean_rejected', 'chain_rejected'].includes(status);
        
        row.dataset.canEdit = canEdit ? '1' : '0';
        row.dataset.canSubmit = canSubmit ? '1' : '0';

        // Update input readonly state
        const midtermInput = row.querySelector('.grade-midterm-input');
        const finalsInput = row.querySelector('.grade-finals-input');
        const gradeInput = row.querySelector('.grade-value-input');
        const remarksInput = row.querySelector('.grade-remarks-input');
        if (row.dataset.schemeMode === '1') {
            row.querySelectorAll('[data-scheme-item-score], [data-scheme-item-max]').forEach((el) => {
                el.readOnly = !canEdit;
                el.disabled = !canEdit;
            });
            row.querySelectorAll('.btn-sync-scheme-lms').forEach((btn) => {
                btn.disabled = !canEdit;
            });
        } else {
            if (midtermInput) {
                midtermInput.readOnly = !canEdit;
                midtermInput.disabled = !canEdit;
            }
            if (finalsInput) {
                finalsInput.readOnly = !canEdit;
                finalsInput.disabled = !canEdit;
            }
        }
        if (gradeInput) gradeInput.readOnly = true;
        if (remarksInput) {
            remarksInput.readOnly = !canEdit;
            remarksInput.disabled = !canEdit;
        }

        // Update buttons
        updateRowButtons(row, canEdit, canSubmit);

        if (row.dataset.schemeMode === '1' && activeModalScheme) {
            updateSchemeOverallForRow(row, activeModalScheme);
        }
    }

    // Update row buttons based on permissions
    function updateRowButtons(row, canEdit, canSubmit) {
        const actionsCell = row.querySelector('td:last-child');
        if (!actionsCell) return;

        let buttonsHtml = '';
        
        if (canEdit) {
            buttonsHtml += `
                <button type="button" class="btn btn-save-draft sm secondary" style="margin-right: 4px;">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                    </svg>
                    Save
                </button>
            `;
        }
        
        if (canSubmit) {
            buttonsHtml += `
                <button type="button" class="btn btn-submit-grade sm success">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Submit
                </button>
            `;
        }

        actionsCell.innerHTML = buttonsHtml || '<span class="text-xs text-muted">No actions</span>';
    }

    // Save draft grade
    async function saveDraftGrade(row) {
        const enrollmentId = row.dataset.enrollmentId;
        const gradeValue = row.querySelector('.grade-value-input')?.value.trim() || '';
        const remarks = row.querySelector('.grade-remarks-input')?.value.trim() || '';
        const schemeMode = row.dataset.schemeMode === '1';

        const payload = {
            enrollment_id: parseInt(enrollmentId, 10),
            grade_value: gradeValue || null,
            submitted_remarks: remarks || null,
        };

        if (schemeMode && activeModalScheme) {
            const component_scores = {};
            for (const item of schemeItemsFlat(activeModalScheme)) {
                const sEl = row.querySelector(`[data-scheme-item-score="${item.id}"]`);
                const mEl = row.querySelector(`[data-scheme-item-max="${item.id}"]`);
                const sRaw = sEl?.value?.trim() ?? '';
                const mRaw = mEl?.value?.trim() ?? '';
                component_scores[item.id] = {
                    score: sRaw === '' ? null : Number(sRaw),
                    max_score: mRaw === '' ? null : Number(mRaw),
                };
            }
            payload.component_scores = component_scores;
            payload.midterm_grade = null;
            payload.finals_grade = null;
        } else {
            const midtermValue = row.querySelector('.grade-midterm-input')?.value.trim() || '';
            const finalsValue = row.querySelector('.grade-finals-input')?.value.trim() || '';
            payload.midterm_grade = midtermValue === '' ? null : Number(midtermValue);
            payload.finals_grade = finalsValue === '' ? null : Number(finalsValue);
        }

        const saveBtn = row.querySelector('.btn-save-draft');
        if (saveBtn) {
            saveBtn.disabled = true;
            saveBtn.innerHTML = '<span>Saving...</span>';
        }

        try {
            const response = await fetch('/api/tenant/grades/draft', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify(payload),
            });

            const data = await response.json();

            if (response.ok) {
                showAlert(data.message || 'Saved.', 'success');
                if (data?.data && enrollmentId) {
                    const idNum = Number(enrollmentId);
                    teacherGradesByEnrollmentId[idNum] = data.data;
                    teacherGradesByEnrollmentId[String(idNum)] = data.data;
                }
                updateRowStatus(row, 'draft', data.data?.id);
                if (schemeMode && activeModalScheme && data?.data) {
                    applySchemeScoresFromGrade(row, data.data, activeModalScheme);
                }
            } else {
                showAlert(data.message || 'Could not save.', 'error');
            }
        } catch (error) {
            console.error('Save draft error:', error);
            showAlert('An error occurred while saving.', 'error');
        } finally {
            if (saveBtn && row.dataset.canEdit === '1') {
                saveBtn.disabled = false;
                saveBtn.innerHTML = `
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                    </svg>
                    Save
                `;
            }
        }
    }

    // Submit grade
    async function submitGrade(row) {
        const gradeId = row.dataset.gradeId;
        const gradeValue = row.querySelector('.grade-value-input')?.value.trim() || '';
        const schemeMode = row.dataset.schemeMode === '1';

        if (!gradeId) {
            showAlert('Save scores or use Sync LMS for at least one component before submitting.', 'warning');
            return;
        }

        if (schemeMode && activeModalScheme) {
            if (!gradeValue) {
                showAlert('Enter all weighted components (score and max where needed) before submitting.', 'warning');
                return;
            }
            for (const item of schemeItemsFlat(activeModalScheme)) {
                const sEl = row.querySelector(`[data-scheme-item-score="${item.id}"]`);
                const mEl = row.querySelector(`[data-scheme-item-max="${item.id}"]`);
                const sRaw = sEl?.value?.trim() ?? '';
                if (sRaw === '') {
                    showAlert(`Missing score for “${item.label}”. Save all components before submitting.`, 'warning');
                    return;
                }
                const mRaw = mEl?.value?.trim() ?? '';
                const pct = normalizedPercentFromInputs(sRaw, mRaw);
                if (pct === null) {
                    showAlert(`Invalid score for “${item.label}”.`, 'warning');
                    return;
                }
            }
        } else {
            const midtermValue = row.querySelector('.grade-midterm-input')?.value.trim() || '';
            const finalsValue = row.querySelector('.grade-finals-input')?.value.trim() || '';
            if (!gradeValue) {
                showAlert('Please fill in both midterm and finals before submitting.', 'warning');
                return;
            }
            if (midtermValue === '' || finalsValue === '') {
                showAlert('Please fill in both midterm and finals before submitting.', 'warning');
                return;
            }
        }

        if (!confirm('Are you sure you want to submit this grade? It will be sent for dean review.')) {
            return;
        }

        const submitBtn = row.querySelector('.btn-submit-grade');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span>Submitting...</span>';
        }

        try {
            const response = await fetch(`/api/tenant/grades/${gradeId}/submit`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
            });

            const data = await response.json();

            if (response.ok) {
                const nextStatus = data?.data?.status || 'submitted';
                showAlert(
                    nextStatus === 'pending_custom_approval'
                        ? 'Grade submitted for custom-chain approval.'
                        : 'Grade submitted successfully for review.',
                    'success'
                );
                if (data?.data && row.dataset.enrollmentId) {
                    const eid = Number(row.dataset.enrollmentId);
                    teacherGradesByEnrollmentId[eid] = data.data;
                    teacherGradesByEnrollmentId[String(eid)] = data.data;
                }
                updateRowStatus(row, nextStatus, gradeId);
            } else {
                showAlert(data.message || 'Failed to submit grade.', 'error');
            }
        } catch (error) {
            console.error('Submit grade error:', error);
            showAlert('An error occurred while submitting the grade.', 'error');
        } finally {
            if (submitBtn && row.dataset.canSubmit === '1') {
                submitBtn.disabled = false;
                submitBtn.innerHTML = `
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Submit
                `;
            }
        }
    }

    async function syncSchemeLms(row, schemeItemId) {
        const enrollmentId = row.dataset.enrollmentId;
        if (!enrollmentId) {
            return;
        }
        const btn = row.querySelector(`.btn-sync-scheme-lms[data-scheme-item-id="${schemeItemId}"]`);
        if (btn) {
            btn.disabled = true;
            btn.textContent = '…';
        }
        try {
            const response = await fetch('/api/tenant/grades/sync-scheme-item', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    enrollment_id: parseInt(enrollmentId, 10),
                    scheme_item_id: parseInt(schemeItemId, 10),
                }),
            });
            const data = await response.json();
            if (response.ok) {
                showAlert(data.message || 'LMS score synced.', 'success');
                if (data?.data && row.dataset.enrollmentId) {
                    const eid = Number(row.dataset.enrollmentId);
                    teacherGradesByEnrollmentId[eid] = data.data;
                    teacherGradesByEnrollmentId[String(eid)] = data.data;
                }
                if (data?.data && activeModalScheme) {
                    applySchemeScoresFromGrade(row, data.data, activeModalScheme);
                    updateSchemeOverallForRow(row, activeModalScheme);
                    updateRowStatus(row, data.data.status || 'draft', data.data.id);
                }
            } else {
                showAlert(data.message || 'Sync failed.', 'error');
            }
        } catch (err) {
            console.error(err);
            showAlert('An error occurred while syncing.', 'error');
        } finally {
            if (btn) {
                btn.disabled = row.dataset.canEdit !== '1';
                btn.textContent = 'Sync LMS';
            }
        }
    }

    // Event delegation for grade actions (works with dynamically loaded content)
    document.addEventListener('DOMContentLoaded', () => {
        document.addEventListener('click', (e) => {
            const syncLmsBtn = e.target.closest('.btn-sync-scheme-lms');
            if (syncLmsBtn) {
                e.preventDefault();
                const row = syncLmsBtn.closest('tr');
                const sid = syncLmsBtn.getAttribute('data-scheme-item-id');
                if (row && sid) syncSchemeLms(row, sid);
                return;
            }

            const saveBtn = e.target.closest('.btn-save-draft');
            const submitBtn = e.target.closest('.btn-submit-grade');

            if (saveBtn) {
                e.preventDefault();
                const row = saveBtn.closest('tr');
                if (row) saveDraftGrade(row);
            } else if (submitBtn) {
                e.preventDefault();
                const row = submitBtn.closest('tr');
                if (row) submitGrade(row);
            }
        });

        document.addEventListener('input', (e) => {
            const row = e.target.closest('tr');
            if (e.target.closest('.grade-midterm-input, .grade-finals-input')) {
                if (row) updateOverallForRow(row);
                return;
            }
            if (e.target.closest('[data-scheme-item-score], [data-scheme-item-max]')) {
                if (row && activeModalScheme && row.dataset.schemeMode === '1') {
                    updateSchemeOverallForRow(row, activeModalScheme);
                }
            }
        });
    });
</script>
@endpush

