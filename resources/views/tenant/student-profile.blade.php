@extends('layouts.app')

@section('title', ($user->full_name ?? 'Student') . ' - Profile')

@section('content')
@include('tenant.partials.tenant-mock-ui')
<div class="app-shell tenant-ui-mock">
    @include('tenant.partials.sidebar', ['active' => 'enrollments', 'sidebarClass' => 'sidebar--edu-mock'])

    <div class="main-content">
        @include('tenant.partials.mock-topbar')

        <main class="page-body" style="padding: 20px 24px;">
            @if(session('status'))
                <div class="alert success" style="margin-bottom: 14px;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                    <span>{{ session('status') }}</span>
                </div>
            @endif
            @if($errors->any())
                <div class="alert error" style="margin-bottom: 14px;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            {{-- Back Button --}}
            <a href="{{ url('/tenant/admin#tab=students') }}" class="btn sm" style="margin-bottom: 16px; background: transparent; border: 1px solid var(--border);">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px; height:16px; margin-right:6px;">
                    <polyline points="15 18 9 12 15 6"></polyline>
                </svg>
                Back to Students
            </a>

            {{-- Profile Header --}}
            <div class="sp-header">
                <div class="sp-avatar">
                    @if($user->profile_photo_path)
                        <img src="{{ asset('storage/' . $user->profile_photo_path) }}" alt="{{ $user->full_name }}">
                    @else
                        <span class="sp-avatar-initials">{{ strtoupper(substr($user->first_name ?? 'S', 0, 1) . substr($user->last_name ?? '', 0, 1)) }}</span>
                    @endif
                </div>
                <div class="sp-header-info">
                    <h1 class="sp-name">{{ $user->full_name ?? 'Student' }}</h1>
                    <p class="sp-student-id">Student ID: {{ $profile?->student_no ?? 'N/A' }}</p>
                    @if(!empty($firstEnrolledSchoolYear))
                        <p class="sp-student-id">First Enrolled: S.Y. {{ $firstEnrolledSchoolYear }}</p>
                    @endif
                    <div class="sp-badges">
                        <span class="sp-badge sp-badge--{{ $user->status === 'active' ? 'green' : 'amber' }}">{{ ucfirst($user->status ?? 'unknown') }}</span>
                        @if(($studentApplicantType ?? '') === 'transferee')
                            <span class="sp-badge sp-badge--purple">Transferee</span>
                        @endif
                        @if($currentEnrollments->isNotEmpty())
                            <span class="sp-badge sp-badge--blue">Enrolled</span>
                        @endif
                        @if($outstandingBalance > 0)
                            <span class="sp-badge sp-badge--red">Has Balance</span>
                        @else
                            <span class="sp-badge sp-badge--green">Cleared</span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Main Grid --}}
            <div class="sp-grid">
                {{-- Personal Information --}}
                @php
                    $genderDisplay = ($user->gender === 'other') ? "I'd rather not say" : ucfirst($user->gender ?? 'N/A');
                    $birthDisplay = $user->birth_date
                        ? $user->birth_date->format('M d, Y') . ($user->age ? ' (' . $user->age . ' years)' : '')
                        : 'N/A';
                @endphp
                <div class="sp-card sp-card-personal" id="sp-personal-card">
                    <div class="sp-card-head">
                        <h2 class="sp-card-title">Personal Information</h2>
                        @if(!empty($canEditStudentPersonal))
                            <button type="button" class="sp-personal-edit-btn" id="sp-personal-edit-btn">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>
                                </svg>
                                Edit
                            </button>
                        @endif
                    </div>

                    <div id="sp-personal-view" class="sp-info-list">
                        <div class="sp-info-row">
                            <span class="sp-info-label">Email</span>
                            <span class="sp-info-value" id="sp-display-email">{{ $user->email ?? 'N/A' }}</span>
                        </div>
                        <div class="sp-info-row">
                            <span class="sp-info-label">Phone</span>
                            <span class="sp-info-value" id="sp-display-phone">{{ $user->phone ?? 'N/A' }}</span>
                        </div>
                        <div class="sp-info-row">
                            <span class="sp-info-label">Birth Date</span>
                            <span class="sp-info-value" id="sp-display-birth">{{ $birthDisplay }}</span>
                        </div>
                        <div class="sp-info-row">
                            <span class="sp-info-label">Gender</span>
                            <span class="sp-info-value" id="sp-display-gender">{{ $genderDisplay }}</span>
                        </div>
                        <div class="sp-info-row">
                            <span class="sp-info-label">Address</span>
                            <span class="sp-info-value" id="sp-display-address">{{ $user->address ?? 'N/A' }}</span>
                        </div>
                        <div class="sp-info-row sp-info-row--readonly">
                            <span class="sp-info-label">Last Login</span>
                            <span class="sp-info-value">{{ $user->last_login_at ? $user->last_login_at->format('M d, Y H:i') : 'Never' }}</span>
                        </div>
                    </div>

                    @if(!empty($canEditStudentPersonal))
                    <form id="sp-personal-form" class="sp-personal-form" hidden>
                        <div class="sp-personal-field">
                            <label for="sp-input-email">Email</label>
                            <input type="email" id="sp-input-email" name="email" required maxlength="190" value="{{ $user->email }}" autocomplete="off">
                        </div>
                        <div class="sp-personal-field">
                            <label for="sp-input-phone">Phone</label>
                            <input type="text" id="sp-input-phone" name="phone" maxlength="40" value="{{ $user->phone }}" autocomplete="off">
                        </div>
                        <div class="sp-personal-field">
                            <label for="sp-input-birthdate">Birth Date</label>
                            <input type="date" id="sp-input-birthdate" name="birth_date" value="{{ $user->birth_date?->format('Y-m-d') }}">
                        </div>
                        <div class="sp-personal-field">
                            <label for="sp-input-gender">Gender</label>
                            <select id="sp-input-gender" name="gender">
                                <option value="" @selected(blank($user->gender))>—</option>
                                <option value="male" @selected($user->gender === 'male')>Male</option>
                                <option value="female" @selected($user->gender === 'female')>Female</option>
                                <option value="other" @selected($user->gender === 'other')>I'd rather not say</option>
                            </select>
                        </div>
                        <div class="sp-personal-field">
                            <label for="sp-input-address">Address</label>
                            <textarea id="sp-input-address" name="address" rows="3" maxlength="255">{{ $user->address }}</textarea>
                        </div>
                        <div class="sp-personal-form-actions">
                            <button type="button" class="btn sm ghost" id="sp-personal-cancel-btn">Cancel</button>
                            <button type="submit" class="btn sm primary" id="sp-personal-save-btn">Save changes</button>
                        </div>
                    </form>
                    @endif
                </div>

                {{-- Academic Summary --}}
                <div class="sp-card">
                    <h2 class="sp-card-title">Academic Summary</h2>
                    <div class="sp-metrics">
                        <div class="sp-metric">
                            <span class="sp-metric-value">{{ $profile?->year_level ?? 'N/A' }}</span>
                            <span class="sp-metric-label">Year Level</span>
                        </div>
                        <div class="sp-metric">
                            <span class="sp-metric-value sp-metric-value--green">{{ $passedSubjects->count() }}</span>
                            <span class="sp-metric-label">Passed</span>
                        </div>
                        <div class="sp-metric">
                            <span class="sp-metric-value sp-metric-value--red">{{ $failedCount }}</span>
                            <span class="sp-metric-label">Failed</span>
                        </div>
                        <div class="sp-metric">
                            <span class="sp-metric-value">{{ $currentEnrollments->count() }}</span>
                            <span class="sp-metric-label">Enrolled</span>
                        </div>
                    </div>
                    <div class="sp-info-list" style="margin-top: 16px;">
                        <div class="sp-info-row">
                            <span class="sp-info-label">Program</span>
                            <span class="sp-info-value">{{ ($profile?->program?->code ?? '') . ' ' . ($profile?->program?->name ?? 'N/A') }}</span>
                        </div>
                        <div class="sp-info-row">
                            <span class="sp-info-label">Department</span>
                            <span class="sp-info-value">{{ $profile?->program?->department?->name ?? 'N/A' }}</span>
                        </div>
                    </div>
                </div>

                {{-- Financial Summary --}}
                <div class="sp-card">
                    <h2 class="sp-card-title">Financial Summary</h2>
                    <div class="sp-financial-highlight">
                        <span class="sp-financial-label">Wallet Balance</span>
                        <span class="sp-financial-amount">₱{{ number_format((float) ($wallet?->balance ?? 0), 2) }}</span>
                    </div>
                    <div class="sp-info-list" style="margin-top: 16px;">
                        <div class="sp-info-row">
                            <span class="sp-info-label">Total Billed</span>
                            <span class="sp-info-value">₱{{ number_format($totalAmountDue, 2) }}</span>
                        </div>
                        <div class="sp-info-row">
                            <span class="sp-info-label">Total Paid</span>
                            <span class="sp-info-value sp-info-value--green">₱{{ number_format($totalAmountPaid, 2) }}</span>
                        </div>
                        <div class="sp-info-row">
                            <span class="sp-info-label">Outstanding</span>
                            <span class="sp-info-value {{ $outstandingBalance > 0 ? 'sp-info-value--red' : '' }}">₱{{ number_format($outstandingBalance, 2) }}</span>
                        </div>
                    </div>
                </div>

                {{-- Program Progress - Full Width --}}
                @if(($isTransfereeStudentProfile ?? false) && ($profile?->transferee_manual_enrollment_completed_at ?? null) === null)
                <div class="sp-card sp-card--wide">
                    <h2 class="sp-card-title">Transferee Manual Enrollment (Registrar)</h2>
                    <p class="sp-text-muted" style="margin:0 0 12px;">
                        Select the student’s program, mark subjects to credit as passed, then click Manually Enroll Student.
                        Remaining courses are <strong>not</strong> auto-assigned to a class group—the student adds them under <strong>Enrollments</strong> and chooses a class group for each subject.
                        The manual enrollment transaction fee is set under Finance → Billing.
                    </p>
                    @if($errors->has('transferee'))
                        <div class="alert error" style="margin-bottom: 12px;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                            </svg>
                            <span>{{ $errors->first('transferee') }}</span>
                        </div>
                    @endif
                    <form method="post" action="{{ url('/tenant/students/' . $user->id . '/manual-enroll-transferee') }}" style="display:grid; gap:12px;">
                        @csrf
                        <div style="max-width:460px;">
                            <label class="sp-info-label" for="transferee_program_id">Program</label>
                            <select id="transferee_program_id" name="program_id" class="input" required>
                                <option value="">Select program</option>
                                @foreach(($transfereeProgramOptions ?? collect()) as $programRow)
                                    <option value="{{ (int) $programRow->id }}" @selected((int) ($transfereeSelectedProgramId ?? 0) === (int) $programRow->id)>
                                        {{ $programRow->code }} - {{ $programRow->name }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="sp-text-muted" style="font-size:0.75rem; margin-top:4px;">Registrar sets the transferee's official program before enrollment.</div>
                        </div>
                        <div style="max-width:460px;">
                            <label class="sp-info-label" for="placement_year_level">Program standing (year)</label>
                            <select id="placement_year_level" name="placement_year_level" class="input">
                                <option value="">Infer from credited subjects</option>
                                @for($py = 1; $py <= 8; $py++)
                                    <option value="{{ $py }}" @selected((int) old('placement_year_level', 0) === $py)>Year {{ $py }}</option>
                                @endfor
                            </select>
                            <div class="sp-text-muted" style="font-size:0.75rem; margin-top:4px;">Optional. Official program year for curriculum standing (e.g. Year 3 entry). If omitted, the year after the highest credited curriculum year is used.</div>
                        </div>
                        <div style="max-width:420px;">
                            <label class="sp-info-label" for="transferee-curriculum-search">Search courses</label>
                            <input id="transferee-curriculum-search" class="input" type="search" autocomplete="off" placeholder="Filter by code, title, or year…" aria-describedby="transferee-curriculum-search-hint">
                            <div id="transferee-curriculum-search-hint" class="sp-text-muted" style="font-size:0.75rem; margin-top:4px;">Narrows the curriculum list below. Hidden rows stay in the form if already checked.</div>
                        </div>
                        <div class="sp-table-wrap">
                            <table class="sp-table sp-table--compact">
                                <thead>
                                    <tr>
                                        <th>Credit</th>
                                        <th>Year</th>
                                        <th>Subject</th>
                                    </tr>
                                </thead>
                                <tbody id="transferee-curriculum-tbody"></tbody>
                            </table>
                        </div>
                        @php
                            $transfereeCurriculumJson = json_encode($transfereeCurriculumByProgramId ?? [], JSON_THROW_ON_ERROR);
                            $transfereeCreditedOldJson = json_encode(array_values(array_map(static fn ($id): int => (int) $id, (array) old('credited_subject_ids', []))), JSON_THROW_ON_ERROR);
                        @endphp
                        <script>
                            (function () {
                                const byProgram = {!! $transfereeCurriculumJson !!};
                                const creditedOld = new Set({!! $transfereeCreditedOldJson !!});
                                const select = document.getElementById('transferee_program_id');
                                const tbody = document.getElementById('transferee-curriculum-tbody');
                                const searchInput = document.getElementById('transferee-curriculum-search');
                                if (!select || !tbody) {
                                    return;
                                }
                                function rowMessage(text) {
                                    tbody.replaceChildren();
                                    const tr = document.createElement('tr');
                                    tr.className = 'transferee-curr-msg';
                                    const td = document.createElement('td');
                                    td.colSpan = 3;
                                    td.className = 'text-muted';
                                    td.textContent = text;
                                    tr.appendChild(td);
                                    tbody.appendChild(tr);
                                }
                                function removeFilterMessageRows() {
                                    tbody.querySelectorAll('tr.transferee-curr-filter-empty').forEach((el) => el.remove());
                                }
                                function applyCourseSearch() {
                                    removeFilterMessageRows();
                                    const q = (searchInput && searchInput.value) ? searchInput.value.trim().toLowerCase() : '';
                                    const dataRows = tbody.querySelectorAll('tr.transferee-curr-row');
                                    if (!dataRows.length) {
                                        return;
                                    }
                                    let visible = 0;
                                    dataRows.forEach((tr) => {
                                        const hay = (tr.dataset.search || '').toLowerCase();
                                        const show = !q || hay.includes(q);
                                        tr.style.display = show ? '' : 'none';
                                        if (show) {
                                            visible += 1;
                                        }
                                    });
                                    if (q && visible === 0) {
                                        const tr = document.createElement('tr');
                                        tr.className = 'transferee-curr-filter-empty';
                                        const td = document.createElement('td');
                                        td.colSpan = 3;
                                        td.className = 'text-muted';
                                        td.textContent = 'No courses match your search.';
                                        tr.appendChild(td);
                                        tbody.appendChild(tr);
                                    }
                                }
                                function render() {
                                    if (searchInput) {
                                        searchInput.value = '';
                                    }
                                    const id = select.value;
                                    if (!id) {
                                        rowMessage('Select a program to list subjects you may mark as credited.');
                                        return;
                                    }
                                    const rows = byProgram[id] || [];
                                    if (!rows.length) {
                                        rowMessage('No curriculum subjects found for this program.');
                                        return;
                                    }
                                    tbody.replaceChildren();
                                    for (const row of rows) {
                                        const sid = parseInt(String(row.subject_id), 10);
                                        if (!sid) {
                                            continue;
                                        }
                                        const tr = document.createElement('tr');
                                        tr.className = 'transferee-curr-row';
                                        const y = parseInt(String(row.year_level), 10) || 0;
                                        const code = String(row.subject_code || 'N/A');
                                        const title = String(row.subject_title || 'N/A');
                                        tr.dataset.search = ('year ' + y + ' ' + code + ' ' + title).toLowerCase();
                                        const tdCredit = document.createElement('td');
                                        const label = document.createElement('label');
                                        label.style.display = 'flex';
                                        label.style.alignItems = 'center';
                                        label.style.gap = '6px';
                                        const cb = document.createElement('input');
                                        cb.type = 'checkbox';
                                        cb.name = 'credited_subject_ids[]';
                                        cb.value = String(sid);
                                        if (creditedOld.has(sid)) {
                                            cb.checked = true;
                                        }
                                        const span = document.createElement('span');
                                        span.className = 'text-sm';
                                        span.textContent = 'Mark as credited/passed';
                                        label.appendChild(cb);
                                        label.appendChild(span);
                                        tdCredit.appendChild(label);
                                        const tdYear = document.createElement('td');
                                        tdYear.textContent = 'Year ' + String(y);
                                        const tdSubj = document.createElement('td');
                                        tdSubj.textContent = code + ' - ' + title;
                                        tr.appendChild(tdCredit);
                                        tr.appendChild(tdYear);
                                        tr.appendChild(tdSubj);
                                        tbody.appendChild(tr);
                                    }
                                    applyCourseSearch();
                                }
                                select.addEventListener('change', render);
                                if (searchInput) {
                                    searchInput.addEventListener('input', applyCourseSearch);
                                }
                                render();
                            })();
                        </script>
                        <div>
                            <button type="submit" class="btn primary">Manually Enroll Student</button>
                        </div>
                    </form>
                </div>
                @endif

                {{-- Program Progress - Full Width --}}
                <div class="sp-card sp-card--wide">
                    <h2 class="sp-card-title">Program Progress</h2>
                    @error('transcript_grade')
                        <div class="sp-form-error" style="margin:8px 0 0;">{{ $message }}</div>
                    @enderror
                    @if(empty($programProgress))
                        <div class="sp-empty">No curriculum data available for this program.</div>
                    @else
                        <div class="sp-curriculum-container">
                            @foreach($programProgress as $yearData)
                                @php
                                    $terms = $yearData['courses_by_term'] ?? [];
                                    $termKeys = array_keys($terms);
                                    $maxRows = collect($terms)
                                        ->map(fn ($termData) => count($termData['courses'] ?? []))
                                        ->max() ?? 0;
                                    $maxRows = max(1, (int) $maxRows);
                                    $isCurrentYear = $yearData['is_current'] ?? false;
                                    $yearCurrentTermCode = strtoupper(trim((string) ($yearData['current_term_code'] ?? '')));
                                @endphp
                                <div class="sp-curriculum-year {{ $isCurrentYear ? 'sp-curriculum-year--current' : '' }}">
                                    <div class="sp-curriculum-year-header">
                                        <span class="sp-curriculum-year-label">Year {{ $yearData['year'] }}</span>
                                        @if($isCurrentYear)
                                            <span class="sp-year-badge">Current</span>
                                        @endif
                                        <span class="sp-curriculum-year-progress">{{ $yearData['completed_count'] }}/{{ $yearData['total_count'] }} ({{ $yearData['progress_percent'] }}%)</span>
                                    </div>
                                    <table class="sp-curriculum-table">
                                        <thead>
                                            <tr>
                                                @foreach($termKeys as $termKey)
                                                    <th class="{{ $isCurrentYear && strtoupper($termKey) === $yearCurrentTermCode ? 'sp-term--current' : '' }}">{{ strtoupper((string) ($terms[$termKey]['label'] ?? $termKey)) }}</th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @for($i = 0; $i < $maxRows; $i++)
                                                <tr>
                                                    @foreach($termKeys as $termKey)
                                                        @php $course = $terms[$termKey]['courses'][$i] ?? null; @endphp
                                                        <td class="{{ $isCurrentYear && strtoupper($termKey) === $yearCurrentTermCode ? 'sp-term--current' : '' }}">
                                                            @if($course)
                                                                @php
                                                                    $courseStatusLabel = match ((string) ($course['status'] ?? 'not_started')) {
                                                                        'completed' => 'Passed',
                                                                        'ongoing' => 'Ongoing',
                                                                        'dropped' => 'Dropped',
                                                                        'failed' => 'INC',
                                                                        default => 'Not Started',
                                                                    };
                                                                @endphp
                                                                <div class="sp-curriculum-course sp-curriculum-course--{{ $course['status'] }}">
                                                                    <div class="sp-curriculum-course-main">
                                                                        <span class="sp-curriculum-code">{{ $course['code'] }}</span>
                                                                        <span class="sp-curriculum-title">{{ $course['title'] }}</span>
                                                                    </div>
                                                                    <div class="sp-curriculum-meta">
                                                                        <span class="sp-curriculum-units">{{ $course['units'] }} units</span>
                                                                        <span class="sp-curriculum-status sp-curriculum-status--{{ $course['status'] }}">{{ $courseStatusLabel }}</span>
                                                                        @if(! empty(trim((string) ($course['transcript_grade'] ?? ''))))
                                                                            <span class="sp-curriculum-transcript" title="Grade from transferee transcript">Transcript: {{ trim((string) $course['transcript_grade']) }}</span>
                                                                        @endif
                                                                    </div>
                                                                    @if(! empty($course['prerequisites'] ?? []))
                                                                        <div class="sp-curriculum-prereqs">
                                                                            <span class="sp-prereq-label">Pre-req:</span>
                                                                            @foreach($course['prerequisites'] as $prereqCode)
                                                                                <span class="sp-prereq-code">{{ $prereqCode }}</span>
                                                                            @endforeach
                                                                        </div>
                                                                    @endif
                                                                    @php
                                                                        $tuitionPay = $course['tuition_payment'] ?? ['state' => 'na', 'label' => ''];
                                                                    @endphp
                                                                    @if(trim((string) ($tuitionPay['label'] ?? '')) !== '')
                                                                        <div class="sp-tuition-pay-row">
                                                                            <span class="sp-tuition-pay-label">Tuition</span>
                                                                            <span class="sp-tuition-pay sp-tuition-pay--{{ $tuitionPay['state'] ?? 'na' }}" title="Per-subject billing where available; otherwise term tuition for this semester slot.">{{ $tuitionPay['label'] }}</span>
                                                                        </div>
                                                                    @endif
                                                                    @if(! empty($course['is_trc_credit'] ?? false) && ($course['subject_id'] ?? 0) > 0)
                                                                        <form method="post" action="{{ url('/tenant/students/' . $user->id . '/courses/' . (int) $course['subject_id'] . '/transcript-grade') }}" class="sp-transcript-grade-form">
                                                                            @csrf
                                                                            <label class="sp-transcript-grade-label" for="transcript-grade-{{ $user->id }}-{{ (int) $course['subject_id'] }}">Transcript grade (previous school)</label>
                                                                            <div class="sp-transcript-grade-controls">
                                                                                <input id="transcript-grade-{{ $user->id }}-{{ (int) $course['subject_id'] }}" type="text" name="transcript_grade" value="{{ old('transcript_grade', trim((string) ($course['transcript_grade'] ?? ''))) }}" maxlength="32" class="sp-transcript-grade-input" placeholder="e.g. 1.75, B+">
                                                                                <button type="submit" class="btn sm">Save</button>
                                                                            </div>
                                                                        </form>
                                                                    @endif
                                                                    @if(($course['subject_id'] ?? 0) > 0)
                                                                        <form method="post" action="{{ url('/tenant/students/' . $user->id . '/courses/' . $course['subject_id'] . '/status') }}" class="sp-course-status-form">
                                                                            @csrf
                                                                            <label class="sp-course-status-form-label" for="course-status-{{ $user->id }}-{{ $course['subject_id'] }}">Registrar status</label>
                                                                            <div class="sp-course-status-form-controls">
                                                                                <select id="course-status-{{ $user->id }}-{{ $course['subject_id'] }}" name="status" class="sp-course-status-select">
                                                                                    <option value="not_started" @selected($course['status'] === 'not_started')>Not Started</option>
                                                                                    <option value="ongoing" @selected($course['status'] === 'ongoing')>Ongoing</option>
                                                                                    <option value="completed" @selected($course['status'] === 'completed')>Passed</option>
                                                                                    <option value="failed" @selected($course['status'] === 'failed')>INC</option>
                                                                                    <option value="dropped" @selected($course['status'] === 'dropped')>Dropped</option>
                                                                                </select>
                                                                                <button type="submit" class="btn sm">Update</button>
                                                                            </div>
                                                                        </form>
                                                                    @endif
                                                                </div>
                                                            @else
                                                                <span class="sp-curriculum-empty">--</span>
                                                            @endif
                                                        </td>
                                                    @endforeach
                                                </tr>
                                            @endfor
                                        </tbody>
                                    </table>
                                </div>
                            @endforeach
                        </div>
                        <div class="sp-legend">
                            <div class="sp-legend-item"><span class="sp-legend-dot sp-legend-dot--completed"></span> Passed</div>
                            <div class="sp-legend-item"><span class="sp-legend-dot sp-legend-dot--ongoing"></span> Ongoing</div>
                            <div class="sp-legend-item"><span class="sp-legend-dot sp-legend-dot--not_started"></span> Not Started</div>
                            <div class="sp-legend-item"><span class="sp-legend-dot sp-legend-dot--failed"></span> INC</div>
                            <div class="sp-legend-item"><span class="sp-legend-dot sp-legend-dot--dropped"></span> Dropped</div>
                        </div>
                    @endif
                </div>

                {{-- Current Enrollment --}}
                <div class="sp-card sp-card--wide">
                    <h2 class="sp-card-title">Current Enrollment <span class="sp-card-subtitle">{{ $currentSemester?->name ?? 'N/A' }}</span></h2>
                    @if($currentEnrollments->isEmpty())
                        <div class="sp-empty">No current enrollment</div>
                    @else
                        <div class="sp-table-wrap">
                            <table class="sp-table">
                                <thead>
                                    <tr>
                                        <th>Subject Code</th>
                                        <th>Subject Title</th>
                                        <th>Section</th>
                                        <th>Units</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($currentEnrollments as $enrollment)
                                        <tr>
                                            <td>{{ $enrollment->offering?->subject?->code ?? 'N/A' }}</td>
                                            <td>{{ $enrollment->offering?->subject?->title ?? 'N/A' }}</td>
                                            <td>{{ $enrollment->section?->identifier ?? 'N/A' }}</td>
                                            <td>{{ $enrollment->offering?->subject?->units ?? 0 }}</td>
                                            <td><span class="sp-status-pill sp-status-pill--{{ $enrollment->status }}">{{ strtoupper($enrollment->status ?? 'unknown') }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                {{-- Grade History --}}
                <div class="sp-card sp-card--wide">
                    <h2 class="sp-card-title">Grade History</h2>
                    @if(empty($gradeHistory))
                        <div class="sp-empty">No grade history available</div>
                    @else
                        <div class="sp-grades-grid">
                            @foreach($gradeHistory as $termData)
                                <div class="sp-term-section">
                                    <h3 class="sp-term-header">{{ $termData['term'] }}</h3>
                                    <div class="sp-table-wrap">
                                        <table class="sp-table sp-table--compact">
                                            <thead>
                                                <tr>
                                                    <th>Subject</th>
                                                    <th>Grade</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($termData['grades'] as $grade)
                                                    <tr>
                                                        <td>{{ $grade['subject_code'] }} - {{ $grade['subject_title'] }}</td>
                                                        <td>
                                                            <span class="sp-grade sp-grade--{{ $grade['status'] }}">{{ $grade['grade_value'] }}</span>
                                                            @if(! empty($grade['transcript_grade'] ?? null))
                                                                <div class="sp-grade-transcript-note">Transcript: {{ $grade['transcript_grade'] }}</div>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Billing History --}}
                <div class="sp-card sp-card--wide">
                    <h2 class="sp-card-title">Billing History</h2>
                    @if($billings->isEmpty())
                        <div class="sp-empty">No billing records</div>
                    @else
                        <div class="sp-table-wrap">
                            <table class="sp-table">
                                <thead>
                                    <tr>
                                        <th>Description</th>
                                        <th>Amount Due</th>
                                        <th>Amount Paid</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($billings->take(15) as $billing)
                                        <tr>
                                            <td>{{ $billing->description ?? 'N/A' }}</td>
                                            <td>₱{{ number_format((float) $billing->amount_due, 2) }}</td>
                                            <td>₱{{ number_format((float) $billing->amount_paid, 2) }}</td>
                                            <td><span class="sp-status-pill sp-status-pill--{{ $billing->payment_status }}">{{ \App\Support\PlatformEnums::billingPaymentStatusLabel((string) ($billing->payment_status ?? 'unpaid')) }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                {{-- Document Requests --}}
                <div class="sp-card">
                    <h2 class="sp-card-title">Document Requests</h2>
                    @if($documentRequests->isEmpty())
                        <div class="sp-empty">No document requests</div>
                    @else
                        <div class="sp-list">
                            @foreach($documentRequests->take(10) as $doc)
                                <div class="sp-list-item">
                                    <div class="sp-list-main">
                                        <span class="sp-list-title">{{ $doc->displayDocumentLabel() }}</span>
                                        <span class="sp-list-meta">{{ $doc->created_at?->format('M d, Y') }}</span>
                                    </div>
                                    <span class="sp-status-pill sp-status-pill--{{ $doc->status }}">{{ strtoupper(str_replace('_', ' ', $doc->status ?? 'pending')) }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Clearances --}}
                <div class="sp-card">
                    <h2 class="sp-card-title">Clearances</h2>
                    @if($clearances->isEmpty())
                        <div class="sp-empty">No clearance records</div>
                    @else
                        <div class="sp-list">
                            @foreach($clearances->take(10) as $clearance)
                                <div class="sp-list-item">
                                    <div class="sp-list-main">
                                        <span class="sp-list-title">{{ $clearance->requirement?->name ?? 'N/A' }}</span>
                                        @if($clearance->cleared_at)
                                            <span class="sp-list-meta">Cleared: {{ $clearance->cleared_at->format('M d, Y') }}</span>
                                        @endif
                                    </div>
                                    <span class="sp-status-pill sp-status-pill--{{ $clearance->status }}">{{ strtoupper($clearance->status ?? 'pending') }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </main>
    </div>
</div>

<style>
/* Student Profile Full Page Styles */
.sp-header {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 24px;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    margin-bottom: 20px;
}

.sp-avatar {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--accent), var(--accent-h));
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    overflow: hidden;
}

.sp-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.sp-avatar-initials {
    font-size: 1.5rem;
    font-weight: 700;
    color: white;
    letter-spacing: 0.05em;
}

.sp-header-info {
    flex: 1;
}

.sp-name {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--ink);
    margin: 0 0 4px;
}

.sp-student-id {
    font-size: 0.9rem;
    color: var(--muted);
    margin: 0 0 10px;
}

.sp-badges {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.sp-badge {
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
}

.sp-badge--green { background: var(--green-l); color: var(--green); }
.sp-badge--blue { background: var(--accent-l); color: var(--accent); }
.sp-badge--amber { background: var(--amber-l); color: var(--amber); }
.sp-badge--red { background: var(--red-l); color: var(--red); }
.sp-badge--purple { background: #ede9fe; color: #6d28d9; }

.sp-text-muted {
    color: var(--muted);
}

.sp-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

.sp-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 20px;
}

.sp-card--wide {
    grid-column: span 3;
}

.sp-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 14px;
}

.sp-card-head .sp-card-title {
    margin: 0;
}

.sp-personal-edit-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    flex-shrink: 0;
    padding: 8px 14px;
    font-size: 0.82rem;
    font-weight: 700;
    line-height: 1;
    color: #1d4ed8;
    background: linear-gradient(180deg, #eff6ff 0%, #dbeafe 100%);
    border: 1.5px solid #60a5fa;
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(37, 99, 235, 0.15);
    cursor: pointer;
    transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease, box-shadow 0.15s ease, transform 0.1s ease;
}

.sp-personal-edit-btn svg {
    width: 15px;
    height: 15px;
    flex-shrink: 0;
}

.sp-personal-edit-btn:hover {
    color: #1e3a8a;
    background: linear-gradient(180deg, #dbeafe 0%, #bfdbfe 100%);
    border-color: #3b82f6;
    box-shadow: 0 3px 10px rgba(37, 99, 235, 0.22);
    transform: translateY(-1px);
}

.sp-personal-edit-btn:focus-visible {
    outline: none;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.35);
}

.sp-card-personal.is-editing .sp-card-head .sp-personal-edit-btn {
    display: none;
}

.sp-card-personal.is-editing #sp-personal-view {
    display: none;
}

.sp-card-personal.is-editing .sp-personal-form {
    display: flex;
}

.sp-personal-form {
    flex-direction: column;
    gap: 12px;
}

.sp-personal-form[hidden] {
    display: none !important;
}

.sp-personal-field label {
    display: block;
    font-size: 0.72rem;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 0.04em;
    margin-bottom: 4px;
}

.sp-personal-field input,
.sp-personal-field select,
.sp-personal-field textarea {
    width: 100%;
    box-sizing: border-box;
    padding: 8px 10px;
    border: 1px solid var(--border);
    border-radius: 8px;
    font-size: 0.88rem;
    color: var(--ink);
    background: #fff;
}

.sp-personal-field textarea {
    resize: vertical;
    min-height: 72px;
}

.sp-personal-form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    padding-top: 4px;
}

.sp-credential-modal {
    position: fixed;
    inset: 0;
    z-index: 1300;
    background: rgba(15, 23, 42, 0.45);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
}

.sp-credential-modal[hidden] {
    display: none !important;
}

.sp-credential-dialog {
    width: min(420px, 92vw);
    background: #fff;
    border-radius: 12px;
    border: 1px solid var(--border);
    box-shadow: 0 20px 48px rgba(15, 23, 42, 0.18);
    padding: 20px;
}

.sp-credential-dialog h3 {
    margin: 0 0 6px;
    font-size: 1.05rem;
    font-weight: 700;
    color: var(--ink);
}

.sp-credential-dialog p {
    margin: 0 0 14px;
    font-size: 0.85rem;
    color: var(--muted);
    line-height: 1.45;
}

.sp-credential-form label {
    display: block;
    font-size: 0.82rem;
    font-weight: 600;
    color: var(--ink-2);
    margin-bottom: 6px;
}

.sp-credential-form .input-wrap {
    position: relative;
}

.sp-credential-form .input-wrap input {
    width: 100%;
    box-sizing: border-box;
    padding-right: 40px;
}

.sp-credential-error {
    margin: 8px 0 0;
    font-size: 0.82rem;
    color: #b91c1c;
}

.sp-credential-error[hidden] {
    display: none !important;
}

.sp-credential-actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 14px;
}

.sp-card-title {
    font-size: 0.8rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--muted);
    margin: 0 0 16px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.sp-card-subtitle {
    font-weight: 500;
    text-transform: none;
    color: var(--ink-2);
    font-size: 0.75rem;
}

.sp-info-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.sp-info-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 10px;
}

.sp-info-label {
    font-size: 0.8rem;
    color: var(--muted);
    flex-shrink: 0;
}

.sp-info-value {
    font-size: 0.85rem;
    color: var(--ink);
    text-align: right;
    word-break: break-word;
}

.sp-info-value--green { color: var(--green); }
.sp-info-value--red { color: var(--red); font-weight: 600; }

.sp-metrics {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
}

.sp-metric {
    text-align: center;
    padding: 12px 8px;
    background: var(--surface-2);
    border-radius: var(--radius-sm);
}

.sp-metric-value {
    display: block;
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--ink);
}

.sp-metric-value--green { color: var(--green); }
.sp-metric-value--red { color: var(--red); }

.sp-metric-label {
    font-size: 0.7rem;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 0.03em;
}

.sp-financial-highlight {
    background: var(--accent-l);
    border-radius: var(--radius-sm);
    padding: 16px;
    text-align: center;
}

.sp-financial-label {
    display: block;
    font-size: 0.75rem;
    color: var(--accent);
    text-transform: uppercase;
    letter-spacing: 0.03em;
    margin-bottom: 4px;
}

.sp-financial-amount {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--accent);
}

/* Program Progress - Curriculum Table Layout */
.sp-curriculum-container {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.sp-curriculum-year {
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    overflow: hidden;
}

.sp-curriculum-year--current {
    border-color: var(--accent);
    border-width: 2px;
}

.sp-curriculum-table th.sp-term--current {
    background: var(--accent);
    color: #fff;
}

.sp-curriculum-table td.sp-term--current {
    background: var(--accent-l);
}

.sp-curriculum-year-header {
    padding: 12px 16px;
    background: var(--surface-2);
    display: flex;
    align-items: center;
    gap: 10px;
}

.sp-curriculum-year--current .sp-curriculum-year-header {
    background: var(--accent-l);
}

.sp-curriculum-year-label {
    font-weight: 700;
    font-size: 0.95rem;
    color: var(--ink);
}

.sp-year-badge {
    background: var(--accent);
    color: white;
    padding: 2px 8px;
    border-radius: 999px;
    font-size: 0.6rem;
    font-weight: 700;
    text-transform: uppercase;
}

.sp-curriculum-year-progress {
    margin-left: auto;
    font-size: 0.75rem;
    color: var(--muted);
}

.sp-curriculum-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
}

.sp-curriculum-table th {
    padding: 10px 16px;
    text-align: left;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    color: var(--muted);
    background: var(--surface-2);
    border-bottom: 1px solid var(--border);
}

.sp-curriculum-table td {
    padding: 8px 16px;
    border-bottom: 1px solid var(--border);
    vertical-align: top;
}

.sp-curriculum-table th:not(:first-child),
.sp-curriculum-table td:not(:first-child) {
    border-left: 1px solid var(--border);
}

.sp-curriculum-table tr:last-child td {
    border-bottom: none;
}

.sp-curriculum-course {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 10px 12px;
    border-radius: 10px;
    border: 1px solid var(--border);
    border-left-width: 5px;
    background: #fff;
}

.sp-curriculum-code {
    font-size: 0.85rem;
    font-weight: 500;
    color: var(--ink);
}

.sp-curriculum-title {
    display: block;
    margin-top: 2px;
    font-size: 0.75rem;
    color: var(--ink-2);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.sp-tuition-pay-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-top: 8px;
    padding-top: 8px;
    border-top: 1px solid var(--border);
    font-size: 0.7rem;
}
.sp-tuition-pay-label {
    color: var(--muted);
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    flex-shrink: 0;
}
.sp-tuition-pay {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 999px;
    font-size: 0.62rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    text-align: right;
}
.sp-tuition-pay--paid { background: var(--green-l); color: var(--green); }
.sp-tuition-pay--partial { background: var(--amber-l); color: var(--amber); }
.sp-tuition-pay--unpaid { background: var(--red-l); color: var(--red); }
.sp-tuition-pay--pending { background: var(--surface-2); color: var(--muted); }
.sp-tuition-pay--pending_verify { background: var(--amber-l); color: var(--amber); }
.sp-tuition-pay--na { background: var(--surface-2); color: var(--muted); }

.sp-curriculum-meta {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

.sp-curriculum-transcript {
    font-size: 0.68rem;
    font-weight: 600;
    color: var(--ink-2);
    background: var(--surface-2);
    border-radius: 6px;
    padding: 2px 8px;
}

.sp-curriculum-prereqs {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 4px;
    margin-top: 5px;
}

.sp-prereq-label {
    font-size: 0.66rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--muted);
    font-weight: 600;
    flex-shrink: 0;
}

.sp-prereq-code {
    font-size: 0.66rem;
    font-weight: 600;
    color: #92400e;
    background: #fef3c7;
    border: 1px solid #fde68a;
    border-radius: 4px;
    padding: 1px 6px;
    line-height: 1.4;
}

.sp-curriculum-units,
.sp-curriculum-status {
    font-size: 0.68rem;
    text-transform: uppercase;
    letter-spacing: 0.02em;
    color: var(--muted);
}

.sp-curriculum-course--completed .sp-curriculum-status {
    color: var(--green);
}

.sp-curriculum-course--ongoing .sp-curriculum-status {
    color: var(--accent);
}

.sp-curriculum-course--not_started .sp-curriculum-status {
    color: var(--muted);
}

.sp-curriculum-course--failed .sp-curriculum-status {
    color: #c2410c;
}

.sp-curriculum-course--dropped .sp-curriculum-status {
    color: var(--red);
}

.sp-curriculum-course--completed .sp-curriculum-code {
    color: var(--green);
}

.sp-curriculum-course--ongoing .sp-curriculum-code {
    color: var(--accent);
    font-weight: 600;
}

.sp-curriculum-course--not_started .sp-curriculum-code {
    color: var(--muted);
}

.sp-curriculum-course--failed .sp-curriculum-code {
    color: #c2410c;
    font-weight: 600;
}

.sp-curriculum-course--dropped .sp-curriculum-code {
    color: var(--red);
    font-weight: 600;
}

.sp-curriculum-course--completed {
    background: rgba(22, 163, 74, 0.08);
    border-color: rgba(22, 163, 74, 0.25);
    border-left-color: var(--green);
}

.sp-curriculum-course--ongoing {
    background: rgba(37, 99, 235, 0.08);
    border-color: rgba(37, 99, 235, 0.25);
    border-left-color: var(--accent);
}

.sp-curriculum-course--not_started {
    background: rgba(148, 163, 184, 0.12);
    border-color: rgba(148, 163, 184, 0.3);
    border-left-color: var(--muted);
}

.sp-curriculum-course--failed {
    background: rgba(194, 65, 12, 0.08);
    border-color: rgba(194, 65, 12, 0.28);
    border-left-color: #c2410c;
}

.sp-curriculum-course--dropped {
    background: rgba(220, 38, 38, 0.08);
    border-color: rgba(220, 38, 38, 0.25);
    border-left-color: var(--red);
}

.sp-curriculum-status {
    border-radius: 999px;
    padding: 2px 8px;
    font-weight: 700;
}

.sp-curriculum-status--completed {
    background: var(--green-l);
}

.sp-curriculum-status--ongoing {
    background: var(--accent-l);
}

.sp-curriculum-status--not_started {
    background: var(--surface-2);
}

.sp-curriculum-status--failed {
    background: rgba(194, 65, 12, 0.18);
}

.sp-curriculum-status--dropped {
    background: var(--red-l);
}

.sp-course-status-form {
    display: grid;
    gap: 6px;
    margin-top: 2px;
}

.sp-course-status-form-label {
    font-size: 0.68rem;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

.sp-course-status-form-controls {
    display: flex;
    gap: 8px;
    align-items: center;
}

.sp-course-status-select {
    min-width: 130px;
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 5px 8px;
    font-size: 0.75rem;
    color: var(--ink);
    background: #fff;
}

.sp-transcript-grade-form {
    display: grid;
    gap: 4px;
    margin-top: 4px;
    padding-top: 8px;
    border-top: 1px dashed var(--border);
}

.sp-transcript-grade-label {
    font-size: 0.68rem;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

.sp-transcript-grade-controls {
    display: flex;
    gap: 8px;
    align-items: center;
    flex-wrap: wrap;
}

.sp-transcript-grade-input {
    flex: 1;
    min-width: 100px;
    max-width: 160px;
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 5px 8px;
    font-size: 0.75rem;
}

.sp-form-error {
    font-size: 0.72rem;
    color: var(--red, #b91c1c);
    margin: 0;
}

.sp-grade-transcript-note {
    font-size: 0.72rem;
    color: var(--muted);
    margin-top: 4px;
}

.sp-curriculum-empty {
    color: var(--border-2);
    font-size: 0.85rem;
}

.sp-legend {
    display: flex;
    gap: 16px;
    margin-top: 16px;
    padding-top: 12px;
    border-top: 1px solid var(--border);
}

.sp-legend-item {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 0.75rem;
    color: var(--muted);
}

.sp-legend-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
}

.sp-legend-dot--completed { background: var(--green); }
.sp-legend-dot--ongoing { background: var(--accent); }
.sp-legend-dot--not_started { background: var(--surface); border: 2px solid var(--border-2); }
.sp-legend-dot--failed { background: #c2410c; }
.sp-legend-dot--dropped { background: var(--red); }

/* Tables */
.sp-table-wrap {
    overflow-x: auto;
}

.sp-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.85rem;
}

.sp-table th,
.sp-table td {
    padding: 10px 12px;
    text-align: left;
    border-bottom: 1px solid var(--border);
}

.sp-table th {
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    color: var(--muted);
    background: var(--surface-2);
}

.sp-table--compact th,
.sp-table--compact td {
    padding: 8px 10px;
}

.sp-status-pill {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 999px;
    font-size: 0.65rem;
    font-weight: 700;
    text-transform: uppercase;
}

.sp-status-pill--enrolled,
.sp-status-pill--verified,
.sp-status-pill--cleared { background: var(--green-l); color: var(--green); }
.sp-status-pill--pending,
.sp-status-pill--submitted { background: var(--amber-l); color: var(--amber); }
.sp-status-pill--selected,
.sp-status-pill--validated { background: var(--accent-l); color: var(--accent); }
.sp-status-pill--unpaid { background: var(--red-l); color: var(--red); }

.sp-grade {
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 4px;
}

.sp-grade--passed { background: var(--green-l); color: var(--green); }
.sp-grade--failed { background: var(--red-l); color: var(--red); }

/* Grades grid */
.sp-grades-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 16px;
}

.sp-term-section {
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    overflow: hidden;
}

.sp-term-header {
    padding: 10px 14px;
    background: var(--surface-2);
    font-size: 0.85rem;
    font-weight: 700;
    color: var(--ink);
    margin: 0;
}

/* Lists */
.sp-list {
    display: flex;
    flex-direction: column;
}

.sp-list-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 10px 0;
    border-bottom: 1px solid var(--border);
}

.sp-list-item:last-child {
    border-bottom: none;
}

.sp-list-main {
    flex: 1;
    min-width: 0;
}

.sp-list-title {
    display: block;
    font-size: 0.85rem;
    color: var(--ink);
    font-weight: 500;
}

.sp-list-meta {
    font-size: 0.75rem;
    color: var(--muted);
}

.sp-empty {
    text-align: center;
    padding: 24px;
    color: var(--muted);
    font-size: 0.85rem;
}

@media (max-width: 1200px) {
    .sp-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    .sp-card--wide {
        grid-column: span 2;
    }
    .sp-progress-grid {
        grid-template-columns: 1fr;
    }
    .sp-grades-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .sp-grid {
        grid-template-columns: 1fr;
    }
    .sp-card--wide {
        grid-column: span 1;
    }
    .sp-metrics {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>

@if(!empty($canEditStudentPersonal))
<div id="sp-credential-modal" class="sp-credential-modal" hidden>
    <div class="sp-credential-dialog" role="dialog" aria-modal="true" aria-labelledby="sp-credential-title">
        <h3 id="sp-credential-title">Confirm your password</h3>
        <p>Enter your account password to save changes to this student's personal information.</p>
        <form id="sp-credential-form" class="sp-credential-form">
            @csrf
            <label for="sp-admin-password">Your password</label>
            <div class="input-wrap">
                <input type="password" id="sp-admin-password" name="admin_password" required autocomplete="current-password" class="input">
                @include('partials.password-visibility-toggle')
            </div>
            <p id="sp-credential-error" class="sp-credential-error" role="alert" hidden></p>
            <div class="sp-credential-actions">
                <button type="button" class="btn sm ghost" id="sp-credential-cancel">Cancel</button>
                <button type="submit" class="btn sm primary" id="sp-credential-confirm">Confirm &amp; save</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@if(!empty($canEditStudentPersonal))
@push('scripts')
<script>
(function () {
    const updateUrl = @json(url('/tenant/students/' . $user->id . '/personal'));
    const csrfToken = @json(csrf_token());

    const personalCard = document.getElementById('sp-personal-card');
    const personalView = document.getElementById('sp-personal-view');
    const personalForm = document.getElementById('sp-personal-form');
    const editBtn = document.getElementById('sp-personal-edit-btn');
    const cancelBtn = document.getElementById('sp-personal-cancel-btn');
    const credentialModal = document.getElementById('sp-credential-modal');
    const credentialForm = document.getElementById('sp-credential-form');
    const credentialCancel = document.getElementById('sp-credential-cancel');
    const credentialError = document.getElementById('sp-credential-error');
    const adminPasswordInput = document.getElementById('sp-admin-password');

    const initialValues = {
        email: @json($user->email ?? ''),
        phone: @json($user->phone ?? ''),
        birth_date: @json($user->birth_date?->format('Y-m-d') ?? ''),
        gender: @json($user->gender ?? ''),
        address: @json($user->address ?? ''),
    };

    const displayEls = {
        email: document.getElementById('sp-display-email'),
        phone: document.getElementById('sp-display-phone'),
        birth: document.getElementById('sp-display-birth'),
        gender: document.getElementById('sp-display-gender'),
        address: document.getElementById('sp-display-address'),
    };

    const inputEls = {
        email: document.getElementById('sp-input-email'),
        phone: document.getElementById('sp-input-phone'),
        birth_date: document.getElementById('sp-input-birthdate'),
        gender: document.getElementById('sp-input-gender'),
        address: document.getElementById('sp-input-address'),
    };

    const enterEditMode = () => {
        if (!personalCard || !personalForm) return;
        personalCard.classList.add('is-editing');
        personalForm.removeAttribute('hidden');
        if (personalView) personalView.setAttribute('hidden', '');
    };

    const exitEditMode = () => {
        if (!personalCard || !personalForm) return;
        personalCard.classList.remove('is-editing');
        personalForm.setAttribute('hidden', '');
        if (personalView) personalView.removeAttribute('hidden');
    };

    const resetForm = () => {
        if (inputEls.email) inputEls.email.value = initialValues.email;
        if (inputEls.phone) inputEls.phone.value = initialValues.phone;
        if (inputEls.birth_date) inputEls.birth_date.value = initialValues.birth_date;
        if (inputEls.gender) inputEls.gender.value = initialValues.gender;
        if (inputEls.address) inputEls.address.value = initialValues.address;
    };

    const applyDisplay = (student) => {
        if (displayEls.email) displayEls.email.textContent = student.email || 'N/A';
        if (displayEls.phone) displayEls.phone.textContent = student.phone || 'N/A';
        if (displayEls.birth) displayEls.birth.textContent = student.birth_date || 'N/A';
        if (displayEls.gender) displayEls.gender.textContent = student.gender || 'N/A';
        if (displayEls.address) displayEls.address.textContent = student.address || 'N/A';

        initialValues.email = student.email || '';
        initialValues.phone = student.phone || '';
        initialValues.birth_date = student.birth_date_value || '';
        initialValues.gender = student.gender_value || '';
        initialValues.address = student.address || '';
        resetForm();
    };

    const closeCredentialModal = () => {
        if (!credentialModal) return;
        credentialModal.setAttribute('hidden', '');
        if (adminPasswordInput) adminPasswordInput.value = '';
        if (credentialError) {
            credentialError.hidden = true;
            credentialError.textContent = '';
        }
    };

    const openCredentialModal = () => {
        if (!credentialModal) return;
        credentialModal.removeAttribute('hidden');
        if (adminPasswordInput) {
            window.setTimeout(() => adminPasswordInput.focus(), 50);
        }
    };

    if (editBtn) {
        editBtn.addEventListener('click', enterEditMode);
    }

    if (cancelBtn) {
        cancelBtn.addEventListener('click', () => {
            resetForm();
            exitEditMode();
        });
    }

    if (personalForm) {
        personalForm.addEventListener('submit', (event) => {
            event.preventDefault();
            openCredentialModal();
        });
    }

    if (credentialCancel) {
        credentialCancel.addEventListener('click', closeCredentialModal);
    }

    if (credentialModal) {
        credentialModal.addEventListener('click', (event) => {
            if (event.target === credentialModal) {
                closeCredentialModal();
            }
        });
    }

    if (credentialForm) {
        credentialForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const confirmBtn = document.getElementById('sp-credential-confirm');
            if (!adminPasswordInput || !inputEls.email) return;

            if (confirmBtn) confirmBtn.disabled = true;
            if (credentialError) {
                credentialError.hidden = true;
                credentialError.textContent = '';
            }

            const body = {
                _token: csrfToken,
                _method: 'PATCH',
                admin_password: adminPasswordInput.value,
                email: inputEls.email.value.trim(),
                phone: inputEls.phone ? inputEls.phone.value.trim() : '',
                birth_date: inputEls.birth_date ? inputEls.birth_date.value : '',
                gender: inputEls.gender ? inputEls.gender.value : '',
                address: inputEls.address ? inputEls.address.value.trim() : '',
            };

            try {
                const response = await fetch(updateUrl, {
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
                    if (credentialError) {
                        credentialError.textContent = msg;
                        credentialError.hidden = false;
                    }
                    return;
                }

                if (data.student) {
                    applyDisplay(data.student);
                }
                closeCredentialModal();
                exitEditMode();
            } catch (error) {
                if (credentialError) {
                    credentialError.textContent = error.message || 'Could not save changes.';
                    credentialError.hidden = false;
                }
            } finally {
                if (confirmBtn) confirmBtn.disabled = false;
            }
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && credentialModal && !credentialModal.hasAttribute('hidden')) {
            closeCredentialModal();
        }
    });
})();
</script>
@endpush
@endif
