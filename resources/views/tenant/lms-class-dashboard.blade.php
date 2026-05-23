    @extends('layouts.app')

    @section('title', 'Class Dashboard - LMS')

    @section('content')
    @include('tenant.partials.tenant-mock-ui')  
    <div class="app-shell tenant-ui-mock">
        @include('tenant.partials.sidebar', ['active' => 'lms', 'sidebarClass' => 'sidebar--edu-mock'])

        <div class="main-content">
            @include('tenant.partials.mock-topbar')

            <main class="page-body lms-class-dashboard">
                <div class="lms-dash-breadcrumb">
                    <a href="{{ url('/tenant/dashboard') }}">Dashboard</a>
                    <span class="lms-bread-sep">›</span>
                    <a href="{{ url('/tenant/lms') }}">LMS</a>
                    <span class="lms-bread-sep">›</span>
                    <span>{{ $classGroup->name ?? 'Class' }}</span>
                    <span class="lms-bread-sep">›</span>
                    <span>{{ $subject->code ?? 'SUBJ' }}</span>
                </div>

                @php
                    $lessonResourceCount = collect($lessons ?? [])->sum(fn ($ls) => collect($ls->modules ?? [])->count());
                    $totalResources = ($modules ?? collect())->count() + $lessonResourceCount;
                    $studentCount = (int) (($enrolledStudents ?? collect())->count());
                    $attendanceSessionCount = (int) ($attendanceSessionCount ?? 0);
                @endphp
                <div class="mdl-course-head">
                    <div class="mdl-course-head-row">
                        <div class="mdl-course-head-main">
                            <div class="mdl-course-kicker">{{ $subject->code ?? 'SUBJ' }}</div>
                            <h1 class="mdl-course-title">{{ $subject->title ?? 'Course' }}</h1>
                            <div class="mdl-course-subtitle">{{ $classGroup->name ?? 'Class' }}</div>
                            @if (($courseTeachers ?? collect())->isNotEmpty())
                                <div class="mdl-course-teacher">
                                    {{ ($courseTeachers->count() === 1) ? 'Teacher' : 'Teachers' }}:
                                    <span class="mdl-course-teacher-names">{{ $courseTeachers->pluck('full_name')->filter()->join(', ') }}</span>
                                </div>
                            @endif
                        </div>
                        <div class="mdl-course-head-actions">
                            <span class="mdl-pill">{{ $studentCount }} students</span>
                            <span class="mdl-pill">{{ $totalResources }} resources</span>
                            <button type="button" class="btn ghost sm" data-fab-target="modal-edit-course">Edit Course</button>
                            <div class="mdl-activity-dropdown" data-activity-dropdown>
                                <button type="button" class="btn primary sm mdl-activity-trigger" data-activity-trigger>
                                    Add Activity
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                                </button>
                                <div class="mdl-activity-menu" data-activity-menu>
                                    <button type="button" data-fab-target="modal-create-lesson">Section</button>
                                    <button type="button" data-fab-target="modal-upload">Resource</button>
                                    <button type="button" data-fab-target="modal-create-quiz">Quiz</button>
                                    <button type="button" data-fab-target="modal-create-assignment">Assignment</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mdl-course-head-meta" aria-label="Course summary and shortcuts">
                        <div class="mdl-course-head-card">
                            <div class="mdl-course-head-card-title">Enrolled Students</div>
                            <div class="mdl-students-card mdl-students-card--compact">
                                <div class="mdl-students-count">{{ $studentCount }} enrolled</div>
                                <div class="mdl-students-actions">
                                    <button type="button" data-fab-target="modal-view-students">View</button>
                                    <button type="button" data-fab-target="modal-message-students">Message</button>
                                    <a href="{{ url('/tenant/lms/classes/'.$classGroup->id.'/'.$subject->id.'/gradebook') }}">Attendance</a>
                                </div>
                            </div>
                        </div>
                        <div class="mdl-course-head-card">
                            <div class="mdl-course-head-card-title">Upcoming deadlines</div>
                            <div class="mdl-side-meta mdl-course-head-card-body">
                                <div><span class="mdl-side-value">No upcoming deadlines</span></div>
                            </div>
                        </div>
                        <div class="mdl-course-head-card">
                            <div class="mdl-course-head-card-title">Student Attendance</div>
                            <div class="mdl-students-card mdl-students-card--compact">
                                <div class="mdl-students-count">{{ $attendanceSessionCount }} attendance sessions</div>
                                <div class="mdl-students-actions">
                                    <button type="button" data-fab-target="modal-student-attendance">View class record</button>
                                </div>
                            </div>
                        </div>
                        <div class="mdl-course-head-card">
                            <div class="mdl-course-head-card-title">Quick actions</div>
                            <div class="mdl-course-head-quick">
                                <button type="button" class="mdl-course-head-quick-btn" data-fab-target="modal-create-quiz">Create quiz</button>
                                <button type="button" class="mdl-course-head-quick-btn" data-fab-target="modal-upload">Upload resource</button>
                                <button type="button" class="mdl-course-head-quick-btn" data-fab-target="modal-create-classroom">Schedule meet</button>
                            </div>
                        </div>
                    </div>
                </div>

                @if (session('status'))
                    <div class="lms-dash-alert lms-dash-alert-success">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif
                @if ($errors->any())
                    <div class="lms-dash-alert lms-dash-alert-error">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <div class="mdl-layout mdl-layout--single">
                    <section class="mdl-main">
                        <div class="mdl-section open" id="section-overview">
                            <button class="mdl-section-head" type="button" data-accordion-btn>
                                <span>Overview</span>
                                <svg class="mdl-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                            </button>
                            <div class="mdl-section-body" data-accordion-panel>
                                <div class="mdl-info">
                                    <div class="mdl-info-title">Teacher tools</div>
                                    <div class="mdl-info-text">Add files and links from each section below—students see them on their course page.</div>
                                </div>

                                <div style="margin-top: 12px;">
                                    @if (!empty($classroomMeeting?->meet_link))
                                        <div class="mdl-info" style="background: #eef2ff;">
                                            <div class="mdl-info-title">Classroom meeting</div>
                                            <div class="mdl-info-text" style="font-weight: 700; color: #1e293b;">
                                                {{ $classroomMeeting->title }}
                                            </div>
                                            @php $meetTzDash = config('app.timezone'); @endphp
                                            @if ($classroomMeeting->scheduled_start || $classroomMeeting->scheduled_end)
                                                <div style="margin-top: 12px; padding: 10px 12px; background: rgba(255,255,255,0.75); border: 1px solid #c7d2fe; border-radius: 10px;">
                                                    <div style="font-size: 0.68rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #4338ca; margin-bottom: 8px;">When the meet runs</div>
                                                    @if ($classroomMeeting->scheduled_start)
                                                        <div style="font-size: 0.85rem; color: #0f172a; margin-bottom: 4px;">
                                                            <span style="color:#64748b; font-weight: 700;">Opens</span>
                                                            {{ $classroomMeeting->scheduled_start->copy()->timezone($meetTzDash)->format('l, M j, Y \a\t g:i A') }}
                                                        </div>
                                                    @endif
                                                    @if ($classroomMeeting->scheduled_end)
                                                        <div style="font-size: 0.85rem; color: #0f172a;">
                                                            <span style="color:#64748b; font-weight: 700;">Ends</span>
                                                            {{ $classroomMeeting->scheduled_end->copy()->timezone($meetTzDash)->format('l, M j, Y \a\t g:i A') }}
                                                        </div>
                                                    @endif
                                                    @if ($classroomMeeting->restrictsLateEntry() && ($dl = $classroomMeeting->studentJoinDeadline()))
                                                        <div style="font-size: 0.8rem; color: #b45309; margin-top: 8px; padding-top: 8px; border-top: 1px dashed #fcd34d;">
                                                            <span style="font-weight: 800;">Student join closes:</span>
                                                            {{ $dl->copy()->timezone($meetTzDash)->format('l, M j, Y \a\t g:i A') }}
                                                            <span style="color:#64748b;"> ({{ (int) $classroomMeeting->late_entry_minutes }} min after start, or at class end if sooner)</span>
                                                        </div>
                                                    @endif
                                                </div>
                                            @else
                                                <div style="margin-top: 10px; font-size: 0.8rem; color: #64748b;">No start/end time on file. Students only see the join link unless you recreate the meeting with Google Calendar (includes schedule).</div>
                                            @endif
                                            <div style="margin-top: 12px; display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
                                                @if ($classroomMeeting->hasScheduledMeetEnded())
                                                    <span class="btn sm primary" style="background:#e2e8f0; color:#64748b; border:none; cursor:not-allowed; pointer-events:none;">
                                                        Meeting ended
                                                    </span>
                                                    <div style="width:100%; font-size: 0.8rem; color: #64748b; line-height: 1.45;">The scheduled end time has passed. This class no longer shows an active Meet link for teachers or students.</div>
                                                @else
                                                    <a href="{{ $classroomMeeting->teacherStartUrl() }}" target="_blank" rel="noopener" class="btn sm primary" style="background:#4F46E5; border:none;">
                                                        Start Google Meet
                                                    </a>
                                                @endif
                                            </div>
                                        </div>
                                    @else
                                        <div class="mdl-info" style="background:#f8fafc;">
                                            <div class="mdl-info-title">Classroom meeting</div>
                                            <div class="mdl-info-text">Use “Create classroom” to schedule a Google Meet for this class.</div>
                                        </div>
                                    @endif

                                    @php
                                        $attendanceOpen = (bool) (($attendanceStatus['is_open'] ?? false) === true);
                                        $attendanceCloseAt = isset($attendanceStatus['effective_close_at']) ? \Illuminate\Support\Carbon::parse((string) $attendanceStatus['effective_close_at']) : null;
                                    @endphp
                                    <div class="mdl-info" style="margin-top:14px; background:#f8fafc; border:1px solid #e2e8f0;">
                                        <div class="mdl-info-title">Attendance</div>
                                        @if ($attendanceOpen)
                                            <div class="mdl-info-text" style="margin-bottom:10px;">
                                                Attendance is open until
                                                <strong>{{ $attendanceCloseAt?->timezone(config('app.timezone'))->format('M j, Y g:i A') }}</strong>.
                                                Marked students: <strong>{{ (int) ($attendanceStatus['marked_count'] ?? 0) }}</strong>
                                            </div>
                                            <form method="POST" action="{{ url('/tenant/lms/classes/'.$classGroup->id.'/'.$subject->id.'/attendance/close') }}">
                                                @csrf
                                                <button type="submit" class="btn sm" style="background:#dc2626; color:#fff; border:none;">Close Attendance</button>
                                            </form>
                                        @else
                                            <div class="mdl-info-text" style="margin-bottom:10px;">
                                                Open attendance manually for a fixed duration (minutes). For testing, this can be opened anytime of day.
                                            </div>
                                            <form method="POST" action="{{ url('/tenant/lms/classes/'.$classGroup->id.'/'.$subject->id.'/attendance/open') }}" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                                                @csrf
                                                <input type="number" name="duration_minutes" min="1" max="300" value="15" style="width:110px; padding:8px; border:1px solid #cbd5e1; border-radius:8px;" />
                                                <button type="submit" class="btn sm primary" style="border:none;">Open Attendance</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mdl-section" id="section-announcements">
                            <button class="mdl-section-head" type="button" data-accordion-btn>
                                <span>Announcements</span>
                                <svg class="mdl-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                            </button>
                            <div class="mdl-section-body" data-accordion-panel>
                                <div class="mdl-info">
                                    <div class="mdl-info-title">No announcements yet</div>
                                    <div class="mdl-info-text">Post weekly reminders and deadlines here for your students.</div>
                                </div>
                            </div>
                        </div>

                        <div id="lms-section-reorder-bar" class="lms-section-reorder-bar" style="display:none;">
                            <div class="lms-section-reorder-bar__text">Sections order changed</div>
                            <button type="button" id="lms-apply-section-order" class="btn primary sm">Apply order</button>
                        </div>

                        <div id="lms-lessons-reorder-container" class="lms-lessons-reorder-container">
                        @foreach (($lessons ?? collect()) as $lesson)
                        <div class="mdl-section lms-section--draggable open" id="lesson-{{ $lesson->id }}" data-draggable-lesson="1" data-lesson-id="{{ $lesson->id }}">
                            <div class="mdl-section-head-bar">
                                <button class="mdl-section-head" type="button" data-accordion-btn>
                                    <span class="mdl-section-head-title">{{ $lesson->title }}</span>
                                    <svg class="mdl-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                                </button>
                                @include('tenant.partials.lms-lesson-teacher-actions', ['lesson' => $lesson])
                            </div>
                            <div class="mdl-section-body" data-accordion-panel>
                                @php
                                    $lessonModules = collect($lesson->modules ?? []);
                                    $lessonQuizzes = collect($lesson->quizzes ?? []);
                                    $lessonItems = $lessonModules
                                        ->map(fn ($m) => ['kind' => 'module', 'id' => (int) $m->id, 'created_at' => $m->created_at, 'data' => $m])
                                        ->concat(
                                            $lessonQuizzes->map(fn ($quiz) => ['kind' => 'quiz', 'id' => (int) $quiz->id, 'created_at' => $quiz->created_at, 'data' => $quiz])
                                        )
                                        ->sort(function (array $a, array $b): int {
                                            $aTs = optional($a['created_at'])->getTimestamp() ?? 0;
                                            $bTs = optional($b['created_at'])->getTimestamp() ?? 0;
                                            return $aTs <=> $bTs ?: ($a['id'] <=> $b['id']);
                                        })
                                        ->values();
                                @endphp
                                @if ($lessonItems->isNotEmpty())
                                    <div class="mdl-resources">
                                        @foreach ($lessonItems as $lessonItem)
                                            @if (($lessonItem['kind'] ?? '') === 'module')
                                            @php
                                                /** @var \App\Models\LmsModule $m */
                                                $m = $lessonItem['data'];
                                            @endphp
                                            @php
                                                $resourceViewUrl = ($m->type === 'file') ? url('/tenant/lms/modules/' . $m->id . '/view') : null;
                                                $resourceLinkUrl = null;
                                                if ($m->type === 'link') {
                                                    $rawLink = trim((string) ($m->content ?? ''));
                                                    if ($rawLink !== '') {
                                                        $resourceLinkUrl = preg_match('#^[a-z][a-z0-9+\-.]*://#i', $rawLink) ? $rawLink : ('https://' . ltrim($rawLink, '/'));
                                                    }
                                                }
                                                $moduleMime = strtolower((string) ($m->mime_type ?? ''));
                                                $isModulePdfFile = $m->type === 'file' && str_contains($moduleMime, 'pdf');
                                                $moduleOrigLower = strtolower((string) ($m->original_name ?? ''));
                                                $isModuleDocxFile = $m->type === 'file' && (
                                                    str_contains($moduleMime, 'wordprocessingml')
                                                    || str_ends_with($moduleOrigLower, '.docx')
                                                );
                                                $isModuleOfficePreviewFile = $m->type === 'file' && (
                                                    str_contains($moduleMime, 'wordprocessingml')
                                                    || str_contains($moduleMime, 'msword')
                                                    || str_contains($moduleMime, 'spreadsheetml')
                                                    || str_contains($moduleMime, 'ms-excel')
                                                    || str_contains($moduleMime, 'excel')
                                                    || str_contains($moduleMime, 'presentationml')
                                                    || str_contains($moduleMime, 'powerpoint')
                                                );
                                                $isModuleOfficeEmbedFile = $isModuleOfficePreviewFile && ! $isModuleDocxFile;
                                            @endphp
                                            <div class="mdl-resource">
                                                <div class="mdl-resource-icon" aria-hidden="true">
                                                    @if($m->type === 'link')
                                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                                                    @elseif($m->type === 'doc')
                                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                                                    @elseif(str_contains($m->mime_type ?? '', 'video'))
                                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                                                    @elseif(str_contains($m->mime_type ?? '', 'image'))
                                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                                    @elseif(str_contains($m->mime_type ?? '', 'pdf'))
                                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                                                    @else
                                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                                    @endif
                                                </div>
                                                <div class="mdl-resource-main">
                                                    <div class="mdl-resource-title">{{ $m->title }}</div>
                                                    @if ($m->description)
                                                        <div class="mdl-resource-desc">{{ Str::limit($m->description, 120) }}</div>
                                                    @endif
                                                    <div class="mdl-resource-meta">
                                                        <span class="mdl-tag">{{ $m->created_at?->format('M d, Y') }}</span>
                                                        @if ($m->uploader?->full_name)
                                                            <span class="mdl-tag">By {{ $m->uploader->full_name }}</span>
                                                        @endif
                                                        @if ($m->type === 'file' && $m->mime_type)
                                                            <span class="mdl-tag">{{ $m->mime_type }}</span>
                                                            @if (($m->file_access_mode ?? 'downloadable') === 'view_only')
                                                                <span class="mdl-tag" style="background:#eef2ff; color:#3730a3;">View-only</span>
                                                            @endif
                                                        @elseif($m->type === 'link')
                                                            <span class="mdl-tag">External Link</span>
                                                        @elseif($m->type === 'doc')
                                                            <span class="mdl-tag">Document</span>
                                                        @endif
                                                    </div>

                                                    @if($m->type === 'file')
                                                        @if(str_contains($m->mime_type ?? '', 'image'))
                                                            <div class="lms-resource-preview image">
                                                                <img src="{{ $resourceViewUrl }}" alt="{{ $m->title }}" loading="lazy">
                                                            </div>
                                                        @elseif(str_contains($m->mime_type ?? '', 'video'))
                                                            <div class="lms-resource-preview video">
                                                                <video controls preload="metadata">
                                                                    <source src="{{ $resourceViewUrl }}" type="{{ $m->mime_type }}">
                                                                </video>
                                                            </div>
                                                        @endif
                                                    @endif
                                                </div>
                                                <div class="mdl-resource-actions">
                                                    @if($m->type === 'link')
                                                        @if($resourceLinkUrl)
                                                            <button type="button" class="btn sm ghost" data-view-embed="{{ $resourceLinkUrl }}" data-embed-title="{{ $m->title }}">Open in LMS</button>
                                                            <a href="{{ $resourceLinkUrl }}" target="_blank" rel="noopener noreferrer" class="btn sm ghost">Visit Link</a>
                                                        @else
                                                            <span class="btn sm ghost" style="opacity:.65; pointer-events:none;">Invalid Link</span>
                                                        @endif
                                                    @elseif($m->type === 'doc')
                                                        <button type="button" class="btn sm ghost" data-view-doc="{{ $m->id }}" data-doc-title="{{ $m->title }}" data-doc-content='@json((string) ($m->content ?? ""))'>View Doc</button>
                                                    @elseif($m->type === 'file')
                                                        @php $lmsCanDl = (($m->file_access_mode ?? 'downloadable') !== 'view_only'); @endphp
                                                        @if($isModulePdfFile)
                                                            <button type="button" class="btn sm ghost" data-lms-file-preview="{{ $resourceViewUrl }}" data-preview-kind="pdf" data-file-label="{{ e($m->title) }}" data-file-name="{{ e($m->original_name ?: basename((string) $m->file_path)) }}" data-can-download="{{ $lmsCanDl ? '1' : '0' }}" data-download-url="{{ url('/tenant/lms/modules/' . $m->id . '/download') }}">View Book</button>
                                                        @elseif($isModuleDocxFile)
                                                            <button type="button" class="btn sm ghost" data-lms-file-preview="{{ $resourceViewUrl }}" data-preview-kind="docx" data-file-label="{{ e($m->title) }}" data-file-name="{{ e($m->original_name ?: basename((string) $m->file_path)) }}" data-can-download="{{ $lmsCanDl ? '1' : '0' }}" data-download-url="{{ url('/tenant/lms/modules/' . $m->id . '/download') }}">View Document</button>
                                                        @elseif($isModuleOfficeEmbedFile)
                                                            <button type="button" class="btn sm ghost" data-lms-file-preview="{{ $resourceViewUrl }}" data-preview-kind="office_embed" data-file-label="{{ e($m->title) }}" data-file-name="{{ e($m->original_name ?: basename((string) $m->file_path)) }}" data-can-download="{{ $lmsCanDl ? '1' : '0' }}" data-download-url="{{ url('/tenant/lms/modules/' . $m->id . '/download') }}">View Document</button>
                                                        @else
                                                            <a href="{{ $resourceViewUrl }}" target="_blank" rel="noopener" class="btn sm ghost">Open File</a>
                                                        @endif
                                                        @if (($m->file_access_mode ?? 'downloadable') !== 'view_only')
                                                            <a href="{{ url('/tenant/lms/modules/' . $m->id . '/download') }}" class="btn sm ghost">Download</a>
                                                        @endif
                                                    @endif
                                                    @include('tenant.partials.lms-module-teacher-actions', ['m' => $m])
                                                </div>
                                            </div>
                                            @else
                                            @php
                                                /** @var \App\Models\LmsQuiz $quiz */
                                                $quiz = $lessonItem['data'];
                                                $quizStripe = $quiz->is_published
                                                    ? ['edge' => '#10B981', 'iconBg' => '#ecfdf5', 'iconFg' => '#10B981']
                                                    : ['edge' => '#dc2626', 'iconBg' => '#fef2f2', 'iconFg' => '#dc2626'];
                                                $pendingAttempts = ($lmsQuizPendingGrading ?? [])[(int) $quiz->id] ?? ['count' => 0, 'attempts' => []];
                                            @endphp
                                            <div class="mdl-resource quiz-type" style="border-left: 4px solid {{ $quizStripe['edge'] }}; flex-wrap: wrap;">
                                                <div class="mdl-resource-icon" style="background: {{ $quizStripe['iconBg'] }}; color: {{ $quizStripe['iconFg'] }};">
                                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                                                </div>
                                                <div class="mdl-resource-main">
                                                    <div class="mdl-resource-title">{{ $quiz->title }}</div>
                                                    <div class="mdl-resource-meta">
                                                        <span class="mdl-tag">{{ $quiz->questions_count }} Qs</span>
                                                        @if($quiz->time_limit_minutes)
                                                            <span class="mdl-tag">{{ $quiz->time_limit_minutes }} mins</span>
                                                        @endif
                                                        @if($quiz->randomize_questions_order)
                                                            <span class="mdl-tag" style="background:#eef2ff; color:#3730a3;">Random order</span>
                                                        @endif
                                                        @if(isset($quiz->show_score_to_students) && !$quiz->show_score_to_students)
                                                            <span class="mdl-tag" style="background:#f1f5f9; color:#475569;">Score hidden</span>
                                                        @endif
                                                        @if($quiz->is_published)
                                                            <span class="mdl-tag" style="background: #dcfce7; color: #166534;">Published</span>
                                                        @else
                                                            <span class="mdl-tag" style="background: #fef9c3; color: #854d0e;">Draft</span>
                                                        @endif
                                                        @if($quiz->closes_at)
                                                            <span class="mdl-tag" title="Quiz closes for students">Closes {{ $quiz->closes_at->timezone(config('app.timezone'))->format('M j g:i A') }}</span>
                                                        @endif
                                                        @if(($pendingAttempts['count'] ?? 0) > 0)
                                                            <span class="mdl-tag" style="background:#fef3c7;color:#92400e;border-color:#fcd34d;font-weight:800;" title="Essay/file uploads awaiting your review">{{ $pendingAttempts['count'] }} awaiting review</span>
                                                        @endif
                                                    </div>
                                                </div>
                                                <div class="mdl-resource-actions">
                                                    <a href="{{ url('/tenant/lms/quizzes/'.$quiz->id.'/results') }}" class="btn sm ghost">Results</a>
                                                    <button
                                                        type="button"
                                                        class="btn sm ghost lms-link-quiz-to-grade-btn"
                                                        title="Connect this quiz to a weighted grade component for Sync LMS in the gradebook"
                                                        data-quiz-id="{{ (int) $quiz->id }}"
                                                        data-quiz-title="{{ e($quiz->title) }}"
                                                    >
                                                        Link to grade
                                                    </button>
                                                    <button
                                                        type="button"
                                                        class="btn sm primary"
                                                        style="background:#0ea5e9; border:none;"
                                                        data-add-question="{{ $quiz->id }}"
                                                        data-quiz-title="{{ $quiz->title }}"
                                                        data-quiz-randomize="{{ $quiz->randomize_questions_order ? '1' : '0' }}"
                                                    >
                                                        Manage Q
                                                    </button>
                                                    <form
                                                        method="POST"
                                                        action="{{ url('/tenant/lms/quizzes/'.$quiz->id) }}"
                                                        style="display:inline;"
                                                        data-confirm-delete
                                                        data-confirm-title="Delete this quiz?"
                                                        data-confirm-message="This will remove the quiz, its questions, and related attempts."
                                                    >
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn sm ghost" style="color:#b91c1c;">Delete</button>
                                                    </form>
                                                    @if(!$quiz->is_published)
                                                        <form method="POST" action="{{ url('/tenant/lms/quizzes/'.$quiz->id.'/publish') }}" style="display:inline;">
                                                            @csrf
                                                            <button type="submit" class="btn sm primary">Publish</button>
                                                        </form>
                                                    @endif
                                                    <button
                                                        type="button"
                                                        class="btn sm ghost"
                                                        title="Opens, closes, and cover image"
                                                        data-schedule-quiz="{{ (int) $quiz->id }}"
                                                        data-opens="{{ $quiz->opens_at ? $quiz->opens_at->format('Y-m-d\TH:i') : '' }}"
                                                        data-closes="{{ $quiz->closes_at ? $quiz->closes_at->format('Y-m-d\TH:i') : '' }}"
                                                        data-cover-url="{{ $quiz->cover_media_url ?? '' }}"
                                                        data-show-score="{{ isset($quiz->show_score_to_students) ? ($quiz->show_score_to_students ? '1' : '0') : '1' }}"
                                                    >Schedule</button>
                                                </div>
                                                @if(($pendingAttempts['count'] ?? 0) > 0)
                                                    <div class="mdl-resource-quiz-pending" role="region" aria-label="Quiz attempts awaiting grading">
                                                        <div class="mdl-resource-quiz-pending__head">
                                                            <span class="mdl-resource-quiz-pending__title">Awaiting your review</span>
                                                            <a href="{{ url('/tenant/lms/quizzes/'.$quiz->id.'/results') }}" class="mdl-resource-quiz-pending__link">Review &amp; grade</a>
                                                        </div>
                                                        <ul class="mdl-resource-quiz-pending__list">
                                                            @foreach($pendingAttempts['attempts'] as $pa)
                                                                <li class="mdl-resource-quiz-pending__row">
                                                                    <span class="mdl-resource-quiz-pending__name">{{ $pa['student_name'] }}</span>
                                                                    <span class="mdl-resource-quiz-pending__time">{{ $pa['submitted_at'] }}</span>
                                                                </li>
                                                            @endforeach
                                                        </ul>
                                                    </div>
                                                @endif
                                            </div>
                                            <div id="quiz-questions-template-{{ $quiz->id }}" class="lms-hidden-template-store" aria-hidden="true">
                                                @if (($quiz->questions ?? collect())->isNotEmpty())
                                                    @foreach ($quiz->questions as $qIdx => $question)
                                                        @php
                                                            $qType = (string) $question->type;
                                                            $qTypeLabel = match ($qType) {
                                                                'essay' => 'Essay',
                                                                'true_false' => 'True/False',
                                                                'fill_blank' => 'Fill blank',
                                                                'matching' => 'Matching',
                                                                'file_response' => 'File upload',
                                                                default => 'Multiple Choice',
                                                            };
                                                            $qPts = (int) ($question->points ?? 1);
                                                        @endphp
                                                        <div class="qm-q-card" data-question-id="{{ $question->id }}" data-qtype="{{ $qType }}">
                                                            <div class="qm-q-card__top">
                                                                <span class="qm-q-card__number">{{ $qIdx + 1 }}</span>
                                                                <span class="qm-q-card__badge {{ $qType === 'essay' ? 'qm-q-card__badge--essay' : '' }}">{{ $qTypeLabel }}</span>
                                                                <span class="qm-q-card__pts">{{ $qPts }} pt{{ $qPts !== 1 ? 's' : '' }}</span>
                                                                <button type="button" class="qm-q-card__edit" data-edit-qid="{{ $question->id }}" title="Edit question">
                                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                                </button>
                                                                <button type="button" class="qm-q-card__delete" data-qid="{{ $question->id }}" title="Delete question">
                                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg>
                                                                </button>
                                                            </div>
                                                            <div class="qm-q-card__text">{{ $question->question_text }}</div>
                                                            @if ($qType === 'matching')
                                                                @php
                                                                    $matchSettings = $question->settings['matching'] ?? [];
                                                                    $mLeft = is_array($matchSettings['left'] ?? null) ? $matchSettings['left'] : [];
                                                                    $mRight = is_array($matchSettings['right'] ?? null) ? $matchSettings['right'] : [];
                                                                    $mMap = is_array($matchSettings['correct_map'] ?? null) ? $matchSettings['correct_map'] : [];
                                                                    if (count($mMap) !== count($mLeft)) {
                                                                        $mMap = range(0, max(0, count($mLeft) - 1));
                                                                    }
                                                                @endphp
                                                                @if (count($mLeft) > 0 && count($mLeft) === count($mRight))
                                                                    <ul class="qm-q-card__matching">
                                                                        @foreach ($mLeft as $mi => $term)
                                                                            @php $rj = isset($mMap[$mi]) ? (int) $mMap[$mi] : (int) $mi; @endphp
                                                                            <li class="qm-q-card__match-pair">
                                                                                <span class="qm-q-card__match-left">{{ $term }}</span>
                                                                                <span class="qm-q-card__match-arrow" aria-hidden="true">→</span>
                                                                                <span class="qm-q-card__match-right">{{ $mRight[$rj] ?? '' }}</span>
                                                                            </li>
                                                                        @endforeach
                                                                    </ul>
                                                                @endif
                                                            @elseif ($qType === 'fill_blank')
                                                                @php $blankDefs = $question->settings['blanks'] ?? []; @endphp
                                                                @if (! empty($blankDefs) && is_array($blankDefs))
                                                                    <div class="qm-q-card__fill-key">
                                                                        <span class="qm-q-card__fill-key-label">Accepted answers (in blank order)</span>
                                                                        <ol class="qm-q-card__fill-list">
                                                                            @foreach ($blankDefs as $def)
                                                                                @php $accept = is_array($def['answers'] ?? null) ? $def['answers'] : []; @endphp
                                                                                <li>{{ implode(', ', array_map('strval', $accept)) }}</li>
                                                                            @endforeach
                                                                        </ol>
                                                                    </div>
                                                                @endif
                                                            @elseif (($question->choices ?? collect())->isNotEmpty())
                                                                <ul class="qm-q-card__choices">
                                                                    @foreach ($question->choices as $choice)
                                                                        <li class="qm-q-card__choice {{ $choice->is_correct ? 'qm-q-card__choice--correct' : '' }}">
                                                                            <span class="qm-q-card__choice-mark"></span>
                                                                            {{ $choice->choice_text }}
                                                                        </li>
                                                                    @endforeach
                                                                </ul>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                @endif
                                            </div>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif

                                <div class="lms-section-add-resource-row lms-section-add-resource-row--compact">
                                    @if (($lesson->modules ?? collect())->isEmpty())
                                        <p class="lms-section-add-resource-lead">No resources in this section yet.</p>
                                    @endif
                                    <button
                                        type="button"
                                        class="btn sm primary lms-add-resource-trigger"
                                        data-fab-target="modal-upload"
                                        data-upload-lesson-id="{{ $lesson->id }}"
                                        title="Add resource to {{ $lesson->title }}"
                                        aria-label="Add resource to {{ $lesson->title }}"
                                    >
                                        + Add resource
                                    </button>
                                    <p class="lms-section-add-resource-hint">Students see uploads in this section.</p>
                                </div>
                            </div>
                        </div>
                        @endforeach
                        </div>

                        <div class="mdl-add-section-wrap">
                            <button type="button" class="btn sm secondary mdl-add-section-btn" data-fab-target="modal-create-lesson">
                                + Add section
                            </button>
                            <p class="mdl-add-section-hint">Adds another module below.</p>
                        </div>

                    </section>
                </div>

                <!-- Modals -->
                <div id="modal-confirm-delete" class="lms-modal lms-modal--confirm" role="dialog" aria-modal="true" aria-labelledby="lms-confirm-dialog-title">
                    <div class="lms-modal-backdrop"></div>
                    <div class="lms-modal-content lms-modal-content--confirm">
                        <div class="lms-modal-header">
                            <h2 id="lms-confirm-dialog-title" class="lms-modal-title">Confirm</h2>
                            <button type="button" class="lms-modal-close" data-modal-close aria-label="Close">&times;</button>
                        </div>
                        <div class="lms-modal-body lms-quiz-modal-body">
                            <p id="lms-confirm-dialog-message" class="lms-confirm-message">Are you sure?</p>
                            <div class="lms-confirm-actions">
                                <button type="button" class="lms-confirm-cancel-btn" data-modal-close>Cancel</button>
                                <button type="button" class="lms-confirm-delete-btn" id="lms-confirm-dialog-confirm">Delete</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="modal-create-lesson" class="lms-modal">
                    <div class="lms-modal-backdrop"></div>
                    <div class="lms-modal-content">
                        <div class="lms-modal-header">
                            <h2 class="lms-modal-title">Add section</h2>
                            <button type="button" class="lms-modal-close" data-modal-close>&times;</button>
                        </div>
                        <div class="lms-modal-body lms-quiz-modal-body">
                            <form method="post" action="{{ url('/tenant/lms/classes/' . $classGroup->id . '/' . $subject->id . '/lessons') }}" class="lms-upload-form">
                                @csrf
                                <div class="lms-form-group">
                                    <label>Section title</label>
                                    <input name="title" type="text" value="" required maxlength="140" placeholder="e.g. Module 1: Introduction or Week 1 — Orientation">
                                </div>
                                <button class="lms-btn-primary" type="submit">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/></svg>
                                    Create section
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <div id="modal-manage-section" class="lms-modal">
                    <div class="lms-modal-backdrop"></div>
                    <div class="lms-modal-content" style="max-width: 520px;">
                        <div class="lms-modal-header">
                            <h2 class="lms-modal-title">Section &amp; resources</h2>
                            <button type="button" class="lms-modal-close" data-modal-close>&times;</button>
                        </div>
                        <div class="lms-modal-body lms-quiz-modal-body">
                            <p class="lms-input-hint" style="margin:0 0 14px; line-height:1.45;">Rename the section or edit/delete uploads that belong to it. Student-facing cards stay simple; only this panel has the extra controls.</p>
                            <form id="form-edit-lesson" method="post" action="" class="lms-upload-form">
                                @csrf
                                @method('PATCH')
                                <div class="lms-form-group">
                                    <label>Section title</label>
                                    <input id="edit-lesson-title" name="title" type="text" required maxlength="140" class="lms-input">
                                </div>
                                <button class="lms-btn-primary" type="submit" style="width:100%; margin-top:4px;">
                                    <span class="lms-btn-text">Save section title</span>
                                </button>
                            </form>
                            <div style="margin: 20px 0 12px; padding-top: 16px; border-top: 1px solid #eef2f7;">
                                <div style="font-size: 0.78rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b;">Uploads in this section</div>
                            </div>
                            <div id="manage-section-resources-body" class="lms-manage-section-resource-list"></div>
                            <p id="manage-section-resources-empty" class="lms-input-hint" style="display:none; margin:8px 0 0;">No uploads in this section yet. Add files or links using the form below the section on the course page.</p>
                        </div>
                    </div>
                </div>

                <div id="manage-section-module-rows-store" class="lms-hidden-template-store" aria-hidden="true">
                    @foreach (($lessons ?? collect()) as $lesson)
                        @foreach (($lesson->modules ?? collect()) as $m)
                            <div class="lms-manage-mod-row" data-lesson-id="{{ $lesson->id }}">
                                <div class="lms-manage-mod-main">
                                    <div class="lms-manage-mod-title">{{ $m->title }}</div>
                                    @if ($m->description)
                                        <div class="lms-manage-mod-desc">{{ Str::limit($m->description, 80) }}</div>
                                    @endif
                                </div>
                                <div class="lms-manage-mod-actions">
                                    <button
                                        type="button"
                                        class="btn sm ghost"
                                        data-edit-module
                                        data-module-id="{{ $m->id }}"
                                        data-module-title="{{ e($m->title) }}"
                                        data-module-description="{{ e($m->description ?? '') }}"
                                        data-module-type="{{ e($m->type) }}"
                                        data-module-content="{{ e($m->content ?? '') }}"
                                        data-module-file-access-mode="{{ e($m->file_access_mode ?? 'downloadable') }}"
                                    >Edit</button>
                                    <form
                                        method="post"
                                        action="{{ url('/tenant/lms/modules/' . $m->id) }}"
                                        class="lms-manage-mod-delete-form"
                                        data-confirm-delete
                                        data-confirm-title="Delete this resource?"
                                        data-confirm-message="This cannot be undone."
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn sm ghost" style="color:#b91c1c;">Delete</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    @endforeach
                </div>

                <div id="modal-upload" class="lms-modal lms-modal--moodle">
                    <div class="lms-modal-backdrop"></div>
                    <div class="lms-modal-content">
                        <div class="lms-modal-header">
                            <h2 class="lms-modal-title">Add Resource</h2>
                            <button type="button" class="lms-modal-close" data-modal-close>&times;</button>
                        </div>
                        <div class="lms-modal-body">
                            <p class="lms-dash-upload-hint">Step 1: choose the resource type. Step 2: upload content, then add title and section.</p>
                            <form id="lms-modal-upload-form" method="post" action="{{ url('/tenant/lms/classes/' . $classGroup->id . '/' . $subject->id . '/modules') }}" enctype="multipart/form-data" class="lms-upload-form" data-doc-editor-url="{{ url('/tenant/lms/classes/' . $classGroup->id . '/' . $subject->id . '/document-editor') }}">
                                @csrf
                                <div class="lms-upload-screen is-active" data-upload-screen="1">
                                    <div class="lms-upload-flow-step">
                                        <div class="lms-upload-flow-step__head">
                                            <span class="lms-upload-flow-step__num" aria-hidden="true">1</span>
                                            <div>
                                                <div class="lms-upload-section-label">Resource type</div>
                                                <p class="lms-upload-flow-step__sub">Choose what you are adding first.</p>
                                            </div>
                                        </div>
                                        <div class="lms-form-group lms-form-group--resource-type lms-form-group--flush">
                                            <div class="lms-type-selector">
                                                <label class="lms-type-option">
                                                    <input type="radio" name="type" value="file" checked data-type-trigger>
                                                    <div class="lms-type-card">
                                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><polyline points="13 2 13 9 20 9"/></svg>
                                                        <span>File / Media</span>
                                                    </div>
                                                </label>
                                                <label class="lms-type-option">
                                                    <input type="radio" name="type" value="link" data-type-trigger>
                                                    <div class="lms-type-card">
                                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                                                        <span>Link</span>
                                                    </div>
                                                </label>
                                                <label class="lms-type-option">
                                                    <input type="radio" name="type" value="doc" data-type-trigger>
                                                    <div class="lms-type-card">
                                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                                                        <span>Document</span>
                                                    </div>
                                                </label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="lms-upload-flow-step lms-upload-flow-step--shortcuts">
                                        <div class="lms-upload-section-label">Shortcuts <span class="lms-optional">(optional)</span></div>
                                        <p class="lms-upload-flow-step__sub lms-upload-flow-step__sub--tight">Use these for quick actions, or click Continue to move to details.</p>
                                        <div class="lms-upload-quick-actions" role="group" aria-label="Optional shortcuts">
                                            <button type="button" class="lms-upload-quick-action" id="lms-upload-quick-image" data-upload-image-quick aria-pressed="false" title="Choose an image file to upload">
                                                <span class="lms-upload-quick-action__icon" aria-hidden="true">
                                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                                </span>
                                                <span class="lms-upload-quick-action__text">Upload image</span>
                                            </button>
                                            <button type="button" class="lms-upload-quick-action" data-upload-action-target="modal-create-quiz">
                                                <span class="lms-upload-quick-action__icon" aria-hidden="true">
                                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                                                </span>
                                                <span class="lms-upload-quick-action__text">Create quiz</span>
                                            </button>
                                            <button type="button" class="lms-upload-quick-action" data-upload-action-target="modal-create-classroom">
                                                <span class="lms-upload-quick-action__icon" aria-hidden="true">
                                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 7l-7 5 7 5V7z"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>
                                                </span>
                                                <span class="lms-upload-quick-action__text">Schedule meet</span>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="lms-upload-screen-actions">
                                        <button type="button" class="lms-btn-primary" id="lms-upload-next-btn" style="width:100%;">
                                            Continue
                                        </button>
                                    </div>
                                </div>

                                <div class="lms-upload-screen" data-upload-screen="2">
                                    <div class="lms-upload-flow-step lms-upload-flow-step--content">
                                        <div class="lms-upload-flow-step__head">
                                            <span class="lms-upload-flow-step__num" aria-hidden="true">2</span>
                                            <div>
                                                <div class="lms-upload-section-label" id="lms-upload-content-step-title">Upload your file</div>
                                                <p class="lms-upload-flow-step__sub" id="lms-upload-content-step-hint">Choose a file from your device (max 100MB).</p>
                                            </div>
                                        </div>
                                        <div id="type-field-file" class="lms-type-field">
                                            <div class="lms-form-group">
                                                <label id="lms-upload-file-label" for="lms-upload-file-input">Upload file (PDF, video, image, etc.)</label>
                                                <input id="lms-upload-file-input" name="file" type="file" class="lms-file-input">
                                                <p class="lms-input-hint" id="lms-upload-file-hint">Max 100MB for media files. Use “Upload image” in Shortcuts to pick images only.</p>
                                            </div>
                                        </div>

                                        <div id="type-field-link" class="lms-type-field" style="display:none;">
                                            <div class="lms-form-group">
                                                <label>URL / Link</label>
                                            <input name="content" type="text" placeholder="Paste any link (e.g. example.com/resource)" class="lms-input">
                                            </div>
                                        </div>

                                        <div id="type-field-doc" class="lms-type-field" style="display:none;">
                                            <div class="lms-form-group">
                                                <label>Document content</label>
                                                <textarea name="content" rows="6" placeholder="Write your document content here..." class="lms-input"></textarea>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="lms-upload-flow-step lms-upload-flow-step--details">
                                        <div class="lms-upload-flow-step__head">
                                            <span class="lms-upload-flow-step__num" aria-hidden="true">3</span>
                                            <div>
                                                <div class="lms-upload-section-label">Title &amp; placement</div>
                                                <p class="lms-upload-flow-step__sub">How it appears in the course.</p>
                                            </div>
                                        </div>
                                        @if (($lessons ?? collect())->isNotEmpty())
                                        <div class="lms-form-group">
                                            <label>Section <span class="lms-optional">(optional)</span></label>
                                            <select id="lms-upload-lesson-select" name="lesson_id" class="lms-input">
                                                <option value="">— Ungrouped —</option>
                                                @foreach ($lessons as $lesson)
                                                    <option value="{{ $lesson->id }}">{{ $lesson->title }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        @endif

                                        <div class="lms-form-group">
                                            <label>Title</label>
                                            <input name="title" type="text" value="{{ old('title') }}" required maxlength="140" placeholder="e.g. Chapter 1 PDF or Video Tutorial" class="lms-input">
                                        </div>

                                        <div class="lms-form-group">
                                            <label>Description <span class="lms-optional">(optional)</span></label>
                                            <textarea name="description" rows="2" maxlength="2000" placeholder="Short notes for students..." class="lms-input"></textarea>
                                        </div>

                                        <div class="lms-form-group" id="lms-upload-file-access-wrap">
                                            <label>File access</label>
                                            <select id="lms-upload-file-access-mode" name="file_access_mode" class="lms-input">
                                                <option value="downloadable">Downloadable</option>
                                                <option value="view_only">View-only</option>
                                            </select>
                                            <p class="lms-input-hint">Controls whether students can download this file or only view it in LMS.</p>
                                        </div>
                                    </div>

                                    <div class="lms-upload-screen-actions lms-upload-screen-actions--split">
                                        <button type="button" class="lms-btn-secondary" id="lms-upload-back-btn">Back</button>
                                        <button class="lms-btn-primary" type="submit">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/></svg>
                                            <span class="lms-btn-text">Add Resource</span>
                                        </button>
                                    </div>
                                </div>

                                <div class="lms-upload-progress-container" style="display:none; margin-top:20px;">
                                    <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:0.8rem; font-weight:700; color:#4C97FF;">
                                        <span>Uploading...</span>
                                        <span class="lms-upload-percentage">0%</span>
                                    </div>
                                    <div class="lms-progress-bg">
                                        <div class="lms-upload-progress-bar lms-progress-fill"></div>
                                    </div>
                                    <p style="font-size:0.7rem; color:#94a3b8; margin-top:6px; text-align:center;">Please don't close this window.</p>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div id="modal-edit-module" class="lms-modal">
                    <div class="lms-modal-backdrop"></div>
                    <div class="lms-modal-content">
                        <div class="lms-modal-header">
                            <h2 class="lms-modal-title">Edit resource</h2>
                            <button type="button" class="lms-modal-close" data-modal-close>&times;</button>
                        </div>
                        <div class="lms-modal-body">
                            <form id="form-edit-module" method="post" action="" enctype="multipart/form-data" class="lms-upload-form">
                                @csrf
                                @method('PATCH')
                                <div class="lms-form-group">
                                    <label>Title</label>
                                    <input id="edit-module-title" name="title" type="text" required maxlength="140" class="lms-input">
                                </div>
                                <div class="lms-form-group">
                                    <label>Description <span class="lms-optional">(optional)</span></label>
                                    <textarea id="edit-module-description" name="description" rows="2" maxlength="2000" class="lms-input" placeholder="Short notes for students..."></textarea>
                                </div>
                                <div id="edit-module-field-link" class="lms-edit-module-type-field" style="display:none;">
                                    <div class="lms-form-group">
                                        <label>URL / Link</label>
                                    <input id="edit-module-content-link" name="content" type="text" class="lms-input" placeholder="Paste any link..." disabled>
                                    </div>
                                </div>
                                <div id="edit-module-field-doc" class="lms-edit-module-type-field" style="display:none;">
                                    <div class="lms-form-group">
                                        <label>Document content</label>
                                        <textarea id="edit-module-content-doc" name="content" rows="8" class="lms-input" placeholder="Document text..." disabled></textarea>
                                    </div>
                                </div>
                                <div id="edit-module-field-file" class="lms-edit-module-type-field" style="display:none;">
                                    <div class="lms-form-group">
                                        <label>Replace file <span class="lms-optional">(optional)</span></label>
                                        <input id="edit-module-file" name="file" type="file" class="lms-file-input" disabled>
                                        <p class="lms-input-hint">Leave empty to keep the current file.</p>
                                    </div>
                                    <div class="lms-form-group">
                                        <label>File access</label>
                                        <select id="edit-module-file-access-mode" name="file_access_mode" class="lms-input" disabled>
                                            <option value="downloadable">Downloadable</option>
                                            <option value="view_only">View-only</option>
                                        </select>
                                        <p class="lms-input-hint">Set to view-only to hide and block downloads.</p>
                                    </div>
                                </div>
                                <button class="lms-btn-primary" type="submit" style="width:100%; margin-top:12px;">
                                    <span class="lms-btn-text">Save changes</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <div id="modal-create-quiz" class="lms-modal lms-modal--moodle">
                    <div class="lms-modal-backdrop"></div>
                    <div class="lms-modal-content">
                        <div class="lms-modal-header lms-modal-header--quiz">
                            <h2 class="lms-modal-title lms-modal-title--quiz">
                                <span class="lms-modal-title-icon" aria-hidden="true">
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3v18"/><path d="M3 12h18"/><path d="m5.64 5.64 12.72 12.72"/><path d="m18.36 5.64-12.72 12.72"/></svg>
                                </span>
                                Create New Quiz
                            </h2>
                            <button type="button" class="lms-modal-close" data-modal-close>&times;</button>
                        </div>
                        <div class="lms-modal-body lms-quiz-modal-body">
                            <div class="lms-quiz-panel is-active" data-quiz-panel="picker">
                                <div class="lms-quiz-group-card">
                                    <div class="lms-quiz-group-title">Start Here</div>
                                    <p class="lms-upload-flow-step__sub lms-upload-flow-step__sub--tight">Pick how you want to create this quiz.</p>
                                    <div class="lms-quiz-mode-picker">
                                        <button type="button" class="lms-quiz-mode-picker__btn" data-quiz-mode-choice="manual">
                                            <span class="lms-quiz-mode-picker__icon" aria-hidden="true">
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                                            </span>
                                            <strong>Manual</strong>
                                            <span>Create quiz details now and add questions yourself.</span>
                                        </button>
                                        <button type="button" class="lms-quiz-mode-picker__btn" data-quiz-mode-choice="ai">
                                            <span class="lms-quiz-mode-picker__icon" aria-hidden="true">
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4"/><path d="M12 18v4"/><path d="m4.93 4.93 2.83 2.83"/><path d="m16.24 16.24 2.83 2.83"/><path d="M2 12h4"/><path d="M18 12h4"/><path d="m4.93 19.07 2.83-2.83"/><path d="m16.24 7.76 2.83-2.83"/></svg>
                                            </span>
                                            <strong>AI Assistant</strong>
                                            <span>Generate questions from a topic or uploaded document.</span>
                                        </button>
                                        <button type="button" class="lms-quiz-mode-picker__btn" data-quiz-mode-choice="bank">
                                            <span class="lms-quiz-mode-picker__icon" aria-hidden="true">
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                                            </span>
                                            <strong>Quiz Bank</strong>
                                            <span>Build from reusable question bank items.</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="lms-quiz-panel" data-quiz-panel="manual">
                                <div class="lms-quiz-tabs" role="tablist" aria-label="Quiz creation mode">
                                    <button type="button" class="lms-quiz-tab" data-quiz-back>Back</button>
                                    <button type="button" class="lms-quiz-tab is-active" data-quiz-mode="manual">Manual</button>
                                    <button type="button" class="lms-quiz-tab" data-quiz-mode="ai">AI Assistant</button>
                                    <button type="button" class="lms-quiz-tab" data-quiz-mode="bank">Quiz Bank</button>
                                </div>
                                <form method="post" action="{{ url('/tenant/lms/classes/' . $classGroup->id . '/' . $subject->id . '/quizzes') }}" class="lms-upload-form lms-quiz-create-manual" enctype="multipart/form-data">
                                    @csrf
                                    <div class="lms-quiz-form-section lms-quiz-form-section--details">
                                        <div class="lms-quiz-form-section__title">Quiz Details</div>
                                        <p class="lms-quiz-form-section__desc">Fill the essentials first, then optionally set schedule and extra options.</p>
                                    @if (($lessons ?? collect())->isNotEmpty())
                                    <div class="lms-form-group">
                                        <label>Section <span class="lms-optional">(optional)</span></label>
                                        <select id="lms-quiz-lesson-select" name="lesson_id" class="lms-input">
                                            <option value="">— Ungrouped —</option>
                                            @foreach ($lessons as $lesson)
                                                <option value="{{ $lesson->id }}">{{ $lesson->title }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @endif
                                    <div class="lms-form-group">
                                        <label>Quiz Title</label>
                                        <input name="title" type="text" required maxlength="200" placeholder="e.g. Midterm Quiz" class="lms-input">
                                    </div>
                                    <details class="lms-quiz-advanced">
                                        <summary>Optional settings</summary>
                                        <div class="lms-quiz-advanced__content">
                                            <div class="lms-form-group">
                                                <label>Description</label>
                                                <textarea name="description" rows="2" placeholder="Instructions for students..." class="lms-input"></textarea>
                                            </div>
                                            <div class="lms-quiz-grid-2">
                                                <div class="lms-form-group">
                                                    <label>Time Limit (mins)</label>
                                                    <input name="time_limit_minutes" type="number" placeholder="No limit" class="lms-input">
                                                </div>
                                            </div>
                                            <div class="lms-quiz-grid-2">
                                                <div class="lms-form-group">
                                                    <label>Opens <span class="lms-optional">(optional)</span></label>
                                                    <input name="opens_at" type="datetime-local" class="lms-input">
                                                </div>
                                                <div class="lms-form-group">
                                                    <label>Closes <span class="lms-optional">(optional)</span></label>
                                                    <input name="closes_at" type="datetime-local" class="lms-input">
                                                </div>
                                            </div>
                                            <div class="lms-form-group">
                                                <label>Cover video URL <span class="lms-optional">(optional)</span></label>
                                                <input name="cover_media_url" type="url" class="lms-input" placeholder="https://www.youtube.com/embed/...">
                                            </div>
                                            <div class="lms-form-group">
                                                <label>Cover image <span class="lms-optional">(optional)</span></label>
                                                <input name="cover_image" type="file" class="lms-input" accept="image/*">
                                            </div>
                                            <div class="lms-form-group lms-quiz-inline-option">
                                                <input type="hidden" name="show_score_to_students" value="0">
                                                <label class="lms-quiz-toggle">
                                                    <input type="checkbox" name="show_score_to_students" value="1" checked>
                                                    <span>Show quiz score to students after submission</span>
                                                </label>
                                            </div>
                                            <div class="lms-form-group lms-quiz-inline-option">
                                                <input type="hidden" name="randomize_questions_order" value="0">
                                                <label class="lms-quiz-toggle">
                                                    <input type="checkbox" name="randomize_questions_order" value="1" checked>
                                                    <span>Randomize question order per student attempt</span>
                                                </label>
                                            </div>
                                        </div>
                                    </details>
                                    </div>
                                    <button class="lms-btn-primary lms-quiz-submit-btn" type="submit">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                                        Create Quiz
                                    </button>
                                </form>
                            </div>

                            <div class="lms-quiz-panel" data-quiz-panel="ai">
                                <div class="lms-quiz-tabs" role="tablist" aria-label="Quiz creation mode">
                                    <button type="button" class="lms-quiz-tab" data-quiz-back>Back</button>
                                    <button type="button" class="lms-quiz-tab" data-quiz-mode="manual">Manual</button>
                                    <button type="button" class="lms-quiz-tab is-active" data-quiz-mode="ai">AI Assistant</button>
                                    <button type="button" class="lms-quiz-tab" data-quiz-mode="bank">Quiz Bank</button>
                                </div>
                                <form id="lms-ai-quiz-form" class="lms-upload-form" onsubmit="return false;">
                                    @csrf
                                    <div class="lms-ai-screen is-active" data-ai-screen="1">
                                    <div class="lms-quiz-form-section lms-quiz-form-section--details">
                                        <div class="lms-quiz-form-section__title">Quiz Details</div>
                                        <p class="lms-quiz-form-section__desc">Set the quiz title, schedule, and optional section.</p>
                                    @if (($lessons ?? collect())->isNotEmpty())
                                    <div class="lms-form-group">
                                        <label>Section <span class="lms-optional">(optional)</span></label>
                                        <select id="lms-ai-quiz-lesson-select" class="lms-input">
                                            <option value="">— Ungrouped —</option>
                                            @foreach ($lessons as $lesson)
                                                <option value="{{ $lesson->id }}">{{ $lesson->title }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @endif
                                    <div class="lms-form-group">
                                        <label>Quiz Title</label>
                                        <input id="lms-ai-quiz-title" type="text" required maxlength="200" placeholder="e.g. Chapter 4 AI Quiz" class="lms-input">
                                    </div>
                                    <div class="lms-form-group">
                                        <label>Description</label>
                                        <textarea id="lms-ai-quiz-description" rows="2" placeholder="Instructions for students..." class="lms-input"></textarea>
                                    </div>
                                    <div class="lms-quiz-grid-2">
                                        <div class="lms-form-group">
                                            <label>Time Limit (mins)</label>
                                            <input id="lms-ai-quiz-time-limit" type="number" placeholder="No limit" class="lms-input">
                                        </div>
                                    </div>
                                    <div class="lms-quiz-grid-2">
                                        <div class="lms-form-group">
                                            <label>Opens <span class="lms-optional">(optional)</span></label>
                                            <input id="lms-ai-quiz-opens-at" type="datetime-local" class="lms-input">
                                        </div>
                                        <div class="lms-form-group">
                                            <label>Closes <span class="lms-optional">(optional)</span></label>
                                            <input id="lms-ai-quiz-closes-at" type="datetime-local" class="lms-input">
                                        </div>
                                    </div>
                                    <div class="lms-form-group lms-quiz-inline-option">
                                        <label class="lms-quiz-toggle">
                                            <input type="checkbox" id="lms-ai-quiz-show-score" value="1" checked>
                                            <span>Show quiz score to students after submission</span>
                                        </label>
                                    </div>
                                    <div class="lms-form-group lms-quiz-inline-option">
                                        <label class="lms-quiz-toggle">
                                            <input type="checkbox" id="lms-ai-quiz-randomize" value="1" checked>
                                            <span>Randomize question order per student attempt</span>
                                        </label>
                                    </div>
                                    </div>
                                    <div class="lms-ai-quiz-actions lms-ai-quiz-actions--split">
                                        <button type="button" class="lms-btn-secondary" data-ai-next="2">Next: Generate Setup</button>
                                    </div>
                                    </div>
                                    <div class="lms-ai-screen" data-ai-screen="2">
                                    <div class="lms-quiz-group-card">
                                        <div class="lms-quiz-group-title">AI Source</div>
                                        <p class="lms-upload-flow-step__sub lms-upload-flow-step__sub--tight">Choose how the AI should generate your quiz questions.</p>
                                        <div class="lms-quiz-mode-picker lms-ai-source-picker">
                                            <button type="button" class="lms-quiz-mode-picker__btn is-active" data-ai-source-choice="topic">
                                                <span class="lms-quiz-mode-picker__icon" aria-hidden="true">
                                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                                </span>
                                                <strong>Generate from Topic / Prompt</strong>
                                                <span>Type a topic or prompt and let AI create questions from it.</span>
                                            </button>
                                            <button type="button" class="lms-quiz-mode-picker__btn" data-ai-source-choice="document">
                                                <span class="lms-quiz-mode-picker__icon" aria-hidden="true">
                                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 3v4a1 1 0 0 0 1 1h4"/><path d="M5 12h14"/><path d="M5 16h14"/><path d="M5 8h4"/><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/></svg>
                                                </span>
                                                <strong>Generate from Uploaded Document</strong>
                                                <span>Upload reference material or a question file and use it for quiz generation.</span>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="lms-ai-quiz-actions lms-ai-quiz-actions--split">
                                        <button type="button" class="lms-btn-secondary" data-ai-back="1">Back: Quiz Details</button>
                                        <button type="button" class="lms-btn-primary" data-ai-next="3">Continue</button>
                                    </div>
                                    </div>
                                    <div class="lms-ai-screen" data-ai-screen="3">
                                    <div class="lms-quiz-form-section lms-quiz-form-section--ai">
                                        <div class="lms-quiz-form-section__title">AI Generate Settings</div>
                                        <p class="lms-quiz-form-section__desc">Set question generation details for the selected AI source.</p>
                                    <div class="lms-form-group" data-ai-source-field="topic">
                                        <label>Topic / Prompt</label>
                                        <input id="lms-ai-topic" type="text" class="lms-input" placeholder="e.g. Algebraic expressions, Grade 8">
                                    </div>
                                    <div class="lms-form-group" data-ai-source-field="document" style="display:none;">
                                        <label>Upload document for context/questions</label>
                                        <input id="lms-ai-doc-file" type="file" class="lms-file-input" accept=".pdf,.doc,.docx,.txt">
                                        <p class="lms-input-hint">Upload a file with reference content or prepared questions (PDF, DOC/DOCX, TXT).</p>
                                    </div>
                                    <div class="lms-quiz-grid-2">
                                        <div class="lms-form-group">
                                            <label>Question Count</label>
                                            <input id="lms-ai-question-count" type="number" min="1" max="20" value="10" class="lms-input">
                                        </div>
                                        <div class="lms-form-group">
                                            <label>Difficulty</label>
                                            <select id="lms-ai-difficulty" class="lms-input">
                                                <option value="easy">Easy</option>
                                                <option value="medium" selected>Medium</option>
                                                <option value="hard">Hard</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="lms-quiz-grid-2 lms-quiz-grid-2--align-start">
                                        <div class="lms-form-group">
                                            <label>Question Types</label>
                                            <div class="lms-ai-quiz-checkboxes">
                                                <label class="lms-ai-quiz-checkboxes__item"><input type="checkbox" value="multiple_choice" checked> Multiple Choice</label>
                                                <label class="lms-ai-quiz-checkboxes__item"><input type="checkbox" value="essay"> Essay</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="lms-form-group">
                                        <label>Additional instructions <span class="lms-optional">(optional)</span></label>
                                        <textarea id="lms-ai-additional-instructions" rows="2" class="lms-input" placeholder="Focus on key concepts, avoid trick questions..."></textarea>
                                    </div>
                                    </div>
                                    <div id="lms-ai-quiz-error" class="lms-ai-quiz-error" style="display:none;"></div>
                                    <div class="lms-ai-quiz-actions lms-ai-quiz-actions--split">
                                        <button type="button" class="lms-btn-secondary" data-ai-back="2">Back: Choose Source</button>
                                        <button type="button" id="lms-ai-generate-btn" class="lms-btn-primary">Generate Questions</button>
                                    </div>
                                    </div>
                                </form>
                                <div id="lms-ai-preview-wrap" class="lms-ai-preview-wrap lms-ai-screen" data-ai-screen="4">
                                    <div class="lms-upload-section-label">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                                        Generated Questions
                                    </div>
                                    <div id="lms-ai-preview-list" class="lms-ai-preview-list"></div>
                                    <div class="lms-ai-quiz-actions lms-ai-quiz-actions--split">
                                        <button type="button" class="lms-btn-secondary" data-ai-back="3">Back: Generate Setup</button>
                                        <button type="button" id="lms-ai-save-btn" class="lms-btn-primary">Create Quiz From AI Questions</button>
                                    </div>
                                </div>
                            </div>

                            <div class="lms-quiz-panel" data-quiz-panel="bank">
                                <div class="lms-quiz-tabs" role="tablist" aria-label="Quiz creation mode">
                                    <button type="button" class="lms-quiz-tab" data-quiz-back>Back</button>
                                    <button type="button" class="lms-quiz-tab" data-quiz-mode="manual">Manual</button>
                                    <button type="button" class="lms-quiz-tab" data-quiz-mode="ai">AI Assistant</button>
                                    <button type="button" class="lms-quiz-tab is-active" data-quiz-mode="bank">Quiz Bank</button>
                                </div>
                                <div class="lms-quiz-group-card">
                                    <div class="lms-quiz-group-title">Quiz Bank</div>
                                    <p class="lms-upload-flow-step__sub">Question bank flow is being prepared. For now, you can continue with Manual or AI Assistant.</p>
                                    <div class="lms-quiz-actions">
                                        <button type="button" class="lms-btn-secondary" data-quiz-mode="manual">Use Manual</button>
                                        <button type="button" class="lms-btn-primary" data-quiz-mode="ai">Use AI Assistant</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="modal-create-classroom" class="lms-modal lms-modal--moodle-meet">
                    <div class="lms-modal-backdrop"></div>
                    <div class="lms-modal-content moodle-meet-modal">
                        <div class="lms-modal-header moodle-meet-modal__header">
                            <h2 class="lms-modal-title moodle-meet-modal__title">Create Google Meet classroom</h2>
                            <button type="button" class="lms-modal-close" data-modal-close>&times;</button>
                        </div>

                        <div class="lms-modal-body moodle-meet-modal__body">
                            <div id="classroom-modal-step-google">
                                <div id="google-connect-section" class="moodle-google-banner moodle-google-banner--notice" style="display:none;">
                                    <div class="moodle-google-banner__inner">
                                        <div class="moodle-google-banner__icon" aria-hidden="true">
                                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
                                                <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                                                <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                                                <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/>
                                                <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
                                            </svg>
                                        </div>
                                        <div class="moodle-google-banner__text">
                                            <div class="moodle-google-banner__heading">Connect Google Calendar</div>
                                            <p class="moodle-google-banner__desc">Connect the Google account you want as Meet <strong>host</strong> (often your school or personal Gmail). Open Meet signed into that same account.</p>
                                            <a id="google-connect-btn" href="{{ url('/tenant/lms/google/auth?class_group_id=' . $classGroup->id . '&subject_id=' . $subject->id) }}" class="moodle-btn moodle-btn--google">
                                                <svg class="moodle-google-icon-btn" width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/><path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/><path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/><path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/></svg>
                                                Continue with Google
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                @php
                                    $googleAuthMeetReauthUrl = url('/tenant/lms/google/auth?' . http_build_query([
                                        'class_group_id' => $classGroup->id,
                                        'subject_id' => $subject->id,
                                        'reauth_for_meet' => '1',
                                    ]));
                                @endphp

                                <div id="google-connected-section" class="moodle-google-banner moodle-google-banner--linked" style="display:none;">
                                    <div class="moodle-google-banner__heading">Calendar linked</div>
                                    <p class="moodle-google-banner__sub">Meet host is still your browser Gmail — use the same account when joining.</p>
                                    <div id="google-connected-email" class="moodle-google-banner__email">
                                        @if (!empty($googleAccountEmail))
                                            Event owner on file: <strong>{{ $googleAccountEmail }}</strong> — in Meet, use <strong>Switch account</strong> and pick this address to be host.
                                        @else
                                            Complete Google sign-in below; the organizer Gmail will appear here when available.
                                        @endif
                                    </div>
                                    <a href="{{ $googleAuthMeetReauthUrl }}" class="moodle-btn moodle-btn--secondary-outline js-classroom-google-reauth">
                                        <svg class="moodle-google-icon-btn" width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/><path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/><path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/><path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/></svg>
                                        Reconnect Google
                                    </a>
                                    <p class="moodle-google-banner__hint">OAuth: choose the account that should own Calendar / Meet, then allow access.</p>
                                    <div class="moodle-meet-modal__actions moodle-meet-modal__actions--proceed">
                                        <button type="button" id="classroom-proceed-btn" class="moodle-btn moodle-btn--primary" style="display: none;">
                                            Proceed to meeting details
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <form id="form-create-classroom-meeting" class="moodle-meet-form" style="display: none;">
                                <div class="moodle-fitem">
                                    <div class="moodle-fitem__label">
                                        <label for="classroom-title-input">Meeting title <abbr class="moodle-req" title="Required">*</abbr></label>
                                    </div>
                                    <div class="moodle-fitem__felement">
                                        <input id="classroom-title-input" type="text" class="moodle-textinput" placeholder="e.g. Week 1 lecture discussion" required>
                                    </div>
                                </div>
                                <div class="moodle-fitem">
                                    <div class="moodle-fitem__label">
                                        <label for="classroom-desc-input">Description</label>
                                    </div>
                                    <div class="moodle-fitem__felement">
                                        <textarea id="classroom-desc-input" class="moodle-textinput" rows="3" placeholder="Optional meeting description…"></textarea>
                                    </div>
                                </div>
                                <div class="moodle-datetime-row">
                                    <div class="moodle-datetime-col">
                                        <label class="moodle-datetime-col__label" for="classroom-start-input">Start <abbr class="moodle-req" title="Required">*</abbr></label>
                                        <input id="classroom-start-input" type="datetime-local" class="moodle-textinput" required>
                                    </div>
                                    <div class="moodle-datetime-col">
                                        <label class="moodle-datetime-col__label" for="classroom-end-input">End <abbr class="moodle-req" title="Required">*</abbr></label>
                                        <input id="classroom-end-input" type="datetime-local" class="moodle-textinput" required>
                                    </div>
                                </div>
                                <div class="moodle-fitem">
                                    <div class="moodle-fitem__label">
                                        <label for="classroom-late-entry-input">Late join window (minutes)</label>
                                    </div>
                                    <div class="moodle-fitem__felement">
                                        <p class="moodle-fitem__statictext">Students may join from the start time until this many minutes later (or until the scheduled end, whichever comes first). Leave blank to allow joins for the whole class.</p>
                                        <input id="classroom-late-entry-input" type="number" class="moodle-textinput moodle-textinput--narrow" min="1" max="300" step="1" placeholder="e.g. 15">
                                    </div>
                                </div>

                                <div id="classroom-error-msg" class="moodle-alert moodle-alert--danger" style="display:none;"></div>
                                <div id="classroom-success-msg" class="moodle-alert moodle-alert--success" style="display:none;"></div>

                                <div class="moodle-meet-modal__actions moodle-meet-modal__actions--two-btns">
                                    <button type="button" id="classroom-back-to-google-btn" class="moodle-btn moodle-btn--back moodle-btn--back-inline">
                                        ← Back
                                    </button>

                                    <button id="create-classroom-btn" type="submit" class="moodle-btn moodle-btn--primary">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M15 10l5 5-5 5"/><path d="M4 4v7a4 4 0 0 0 4 4h12"/></svg>
                                        <span id="create-classroom-btn-text">Create meeting</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div id="modal-add-question" class="lms-modal lms-modal--quiz-manage">
                    <div class="lms-modal-backdrop"></div>
                    <div class="lms-modal-content lms-modal-content--qm" style="max-width: 920px;">
                        <div class="lms-modal-header lms-modal-header--qm">
                            <div>
                                <h2 class="lms-modal-title">Manage questions</h2>
                                <p class="lms-modal-subtitle"><span id="add-q-quiz-title" class="lms-modal-subtitle__name"></span></p>
                            </div>
                            <button type="button" class="lms-modal-close" data-modal-close>&times;</button>
                        </div>
                        <div class="lms-modal-body lms-quiz-modal-body">
                            <p class="qm-manage-lead"><strong>Questions</strong> lists what students will see (order may be shuffled per student). <strong>Editor</strong> is where you add or change a question.</p>

                            <div class="qm-manage-layout">
                                {{-- Sidebar: catalog --}}
                                <aside class="qm-manage-sidebar" aria-labelledby="qm-sidebar-heading">
                                    <div class="qm-manage-sidebar__header">
                                        <div class="qm-manage-sidebar__title-row">
                                            <span class="qm-manage-sidebar__icon" aria-hidden="true">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/></svg>
                                            </span>
                                            <h3 class="qm-manage-sidebar__title" id="qm-sidebar-heading">In this quiz</h3>
                                            <span class="qm-existing-count" id="qm-question-count">0</span>
                                        </div>
                                        <div class="lms-quiz-manage-top">
                                            <div class="lms-quiz-manage-badge" id="add-q-randomize-badge" style="display:none;">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 3 21 3 21 8"/><line x1="4" y1="20" x2="21" y2="3"/><polyline points="21 16 21 21 16 21"/><line x1="15" y1="15" x2="21" y2="21"/><line x1="4" y1="4" x2="9" y2="9"/></svg>
                                                Randomized order
                                            </div>
                                        </div>
                                    </div>
                                    <div id="lms-quiz-existing-list" class="qm-existing-list" role="list"></div>
                                    <div id="lms-quiz-existing-empty" class="qm-empty-state" style="display:none;">
                                        <div class="qm-empty-state__inner">
                                            <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#cbd5e1" stroke-width="1.25"><circle cx="12" cy="12" r="10"/><path d="M12 16v.01"/><path d="M12 8v4"/></svg>
                                            <strong>No questions yet</strong>
                                            <span>Use the editor below to add your first question.</span>
                                        </div>
                                    </div>
                                    <p class="qm-manage-sidebar__hint">Hover a card for edit or delete.</p>
                                </aside>

                                {{-- Editor panel --}}
                                <div class="qm-manage-editor">
                            {{-- Add question form --}}
                            <div class="qm-form-section">
                                <div id="qm-edit-banner" class="qm-edit-banner" style="display:none;">
                                    <span id="qm-edit-banner-text"></span>
                                    <button type="button" id="qm-cancel-edit-btn" class="qm-btn qm-btn--ghost-sm">Cancel edit</button>
                                </div>
                                <div class="qm-form-section-label">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                    <span id="qm-form-heading-text">Add New Question</span>
                                </div>
                                <form id="form-add-question" method="post" action="" enctype="multipart/form-data">
                                    @csrf
                                    <div id="add-q-error" class="lms-ai-quiz-error" style="display:none; margin-bottom:10px;"></div>

                                    <div class="qm-form-row qm-form-row--2col">
                                        <div class="lms-form-group">
                                            <label class="qm-label">Question Type</label>
                                            <select name="type" class="lms-input" id="q-type-selector">
                                                <option value="multiple_choice">Multiple Choice</option>
                                                <option value="essay">Essay (manual grade)</option>
                                                <option value="true_false">True / False</option>
                                                <option value="fill_blank">Fill in the blanks</option>
                                                <option value="matching">Matching</option>
                                                <option value="file_response">File upload (download template)</option>
                                            </select>
                                        </div>
                                        <div class="lms-form-group">
                                            <label class="qm-label">Points</label>
                                            <input name="points" type="number" min="1" value="1" class="lms-input" style="max-width:120px;">
                                        </div>
                                    </div>

                                    <div class="lms-form-group">
                                        <label class="qm-label">Question text</label>
                                        <textarea name="question_text" rows="2" class="lms-input" id="add-q-text" placeholder="Use ___ for each blank (fill-in type). Otherwise type the full prompt." autocomplete="off"></textarea>
                                    </div>

                                    <div class="qm-ai-assist" id="qm-ai-assist">
                                        <button type="button" class="qm-ai-assist__toggle" id="qm-ai-assist-toggle" aria-expanded="false" aria-controls="qm-ai-assist-panel">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 2a4 4 0 0 1 4 4v1h1a2 2 0 0 1 2 2v2a8 8 0 0 1-8 8h-2l-3 3v-4H7a8 8 0 0 1-8-8V9a2 2 0 0 1 2-2h1V6a4 4 0 0 1 4-4z"/><path d="M9 12h6M12 9v6"/></svg>
                                            AI helper (Groq)
                                        </button>
                                        <div class="qm-ai-assist__panel" id="qm-ai-assist-panel" hidden>
                                            <p class="qm-ai-assist__intro">Refine this draft using your quiz title and subject — review before saving.</p>
                                            <textarea id="qm-ai-user-note" class="lms-input" rows="2" placeholder="Optional instructions (e.g. simpler language, harder distractors, align with Chapter 3)"></textarea>
                                            <div class="qm-ai-assist__chips" role="group" aria-label="AI actions">
                                                <button type="button" class="qm-ai-chip" data-qm-ai-action="improve">Improve wording</button>
                                                <button type="button" class="qm-ai-chip" data-qm-ai-action="distractors" data-qm-ai-for="multiple_choice">Better distractors</button>
                                                <button type="button" class="qm-ai-chip" data-qm-ai-action="matching" data-qm-ai-for="matching">Help matching pairs</button>
                                                <button type="button" class="qm-ai-chip" data-qm-ai-action="fill_blank" data-qm-ai-for="fill_blank">Fix blanks</button>
                                                <button type="button" class="qm-ai-chip qm-ai-chip--ghost" data-qm-ai-action="custom">Apply my note</button>
                                            </div>
                                            <div id="qm-ai-assist-status" class="qm-ai-assist__status" style="display:none;"></div>
                                        </div>
                                    </div>

                                    <div id="qm-media-extra" class="qm-extra-block">
                                        <label class="qm-label">Question media <span style="font-weight:400;color:#94a3b8;">(optional)</span></label>
                                        <div class="lms-quiz-grid-2" style="margin-top:8px;">
                                            <div class="lms-form-group">
                                                <label class="qm-label">Image</label>
                                                <input type="file" name="question_media" class="lms-input" accept="image/*">
                                            </div>
                                            <div class="lms-form-group">
                                                <label class="qm-label">Video file</label>
                                                <input type="file" name="media_video_file" class="lms-input" accept="video/mp4,video/webm,video/quicktime">
                                            </div>
                                        </div>
                                        <div class="lms-form-group">
                                            <label class="qm-label">Or embed video URL</label>
                                            <input type="url" name="question_media_url" id="qm-question-media-url" class="lms-input" placeholder="https://www.youtube.com/embed/...">
                                        </div>
                                        <div id="qm-edit-media-extras" class="qm-edit-media-extras" style="display:none;">
                                            <label class="qm-checkbox-row"><input type="checkbox" name="remove_question_media" value="1" id="qm-remove-question-media"> Remove current question media (image, video file, or URL)</label>
                                            <label class="qm-checkbox-row"><input type="checkbox" name="remove_teacher_attachment" value="1" id="qm-remove-teacher-attachment"> Remove current questionnaire template file</label>
                                        </div>
                                    </div>

                                    <div id="mc-options-container" class="qm-extra-block">
                                        <label class="qm-label" style="margin-bottom:8px;">Answer choices</label>
                                        <p class="qm-hint">Select the radio button next to the correct answer.</p>
                                        @for($i = 0; $i < 4; $i++)
                                        <div class="qm-choice-row">
                                            <label class="qm-choice-radio">
                                                <input type="radio" name="correct_choice_index" value="{{ $i }}" {{ $i == 0 ? 'checked' : '' }}>
                                                <span class="qm-choice-radio__mark"></span>
                                            </label>
                                            <input name="choices[{{ $i }}][text]" type="text" placeholder="Option {{ chr(65 + $i) }}" class="lms-input qm-choice-input">
                                        </div>
                                        @endfor
                                    </div>

                                    <div id="tf-options-container" class="qm-extra-block" style="display:none;">
                                        <label class="qm-label">Correct answer</label>
                                        <div style="display:flex; gap:16px; align-items:center;">
                                            <label><input type="radio" name="correct_is_true" value="1" checked> True</label>
                                            <label><input type="radio" name="correct_is_true" value="0"> False</label>
                                        </div>
                                    </div>

                                    <div id="fill-blank-options" class="qm-extra-block" style="display:none;">
                                        <label class="qm-label">Correct answers (one line per blank)</label>
                                        <p class="qm-hint">Must match the number of ___ placeholders in the question.</p>
                                        <textarea name="blank_answers_text" rows="4" class="lms-input" placeholder="Paris&#10;1789"></textarea>
                                    </div>

                                    <div id="matching-options" class="qm-extra-block" style="display:none;">
                                        <div class="qm-matching-builder">
                                            <div class="qm-matching-builder__toolbar">
                                                <span class="qm-matching-builder__title">Matching pairs</span>
                                                <button type="button" class="qm-matching-builder__add" id="matching-add-pair-row" aria-label="Add another pair">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                                    Add pair
                                                </button>
                                            </div>
                                            <div class="qm-matching-builder__legend" aria-hidden="true">
                                                <span>Term / prompt</span>
                                                <span></span>
                                                <span>Correct match</span>
                                                <span></span>
                                            </div>
                                            <div id="matching-pairs-rows" class="qm-matching-builder__rows" role="list"></div>
                                            <p class="qm-hint qm-matching-builder__hint">Each row is one correct pair. Students see shuffled choices on the right. Use at least two pairs.</p>
                                        </div>
                                        <textarea name="matching_left_text" id="matching-left-sync" class="qm-matching-sync" tabindex="-1" aria-hidden="true"></textarea>
                                        <textarea name="matching_right_text" id="matching-right-sync" class="qm-matching-sync" tabindex="-1" aria-hidden="true"></textarea>
                                    </div>

                                    <div id="file-response-options" class="qm-extra-block" style="display:none;">
                                        <label class="qm-label">Questionnaire file for students</label>
                                        <input type="file" name="teacher_attachment" class="lms-input" accept=".pdf,.doc,.docx">
                                        <p class="qm-hint">Students download this file, complete it, and upload their version.</p>
                                    </div>

                                    <div class="qm-form-actions">
                                        <button id="qm-btn-save-add-another" class="qm-btn qm-btn--primary" type="submit" data-add-mode="next">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                            Save &amp; Add Another
                                        </button>
                                        <button id="qm-btn-save-done" class="qm-btn qm-btn--secondary" type="submit" data-add-mode="finish">
                                            Save &amp; Done
                                        </button>
                                    </div>
                                </form>
                            </div>
                                </div>{{-- /.qm-manage-editor --}}
                            </div>{{-- /.qm-manage-layout --}}
                        </div>
                    </div>
                </div>

                <div id="modal-schedule-quiz" class="lms-modal">
                    <div class="lms-modal-backdrop" data-schedule-close></div>
                    <div class="lms-modal-content" style="max-width: 520px;">
                        <div class="lms-modal-header">
                            <h2 class="lms-modal-title">Quiz schedule &amp; cover</h2>
                            <button type="button" class="lms-modal-close" data-schedule-close>&times;</button>
                        </div>
                        <div class="lms-modal-body lms-quiz-modal-body">
                            <form id="form-schedule-quiz" method="POST" action="" enctype="multipart/form-data">
                                @csrf
                                @method('PATCH')
                                <div class="lms-quiz-grid-2">
                                    <div class="lms-form-group">
                                        <label>Opens</label>
                                        <input type="datetime-local" name="opens_at" id="sched-quiz-opens" class="lms-input">
                                    </div>
                                    <div class="lms-form-group">
                                        <label>Closes</label>
                                        <input type="datetime-local" name="closes_at" id="sched-quiz-closes" class="lms-input">
                                    </div>
                                </div>
                                <div class="lms-form-group">
                                    <label>Cover video URL</label>
                                    <input type="url" name="cover_media_url" id="sched-cover-url" class="lms-input" placeholder="https://...">
                                </div>
                                <div class="lms-form-group">
                                    <label>Cover image</label>
                                    <input type="file" name="cover_image" class="lms-input" accept="image/*">
                                </div>
                                <label class="lms-quiz-toggle" style="display:block; margin-bottom:10px;">
                                    <input type="checkbox" name="clear_cover_image" value="1" id="sched-clear-cover-img"> Remove existing cover image
                                </label>
                                <label class="lms-quiz-toggle" style="display:block; margin-bottom:16px;">
                                    <input type="checkbox" name="clear_cover_url" value="1" id="sched-clear-cover-url"> Clear cover video URL
                                </label>
                                <div class="lms-form-group lms-quiz-inline-option" style="margin-bottom:16px;">
                                    <input type="hidden" name="show_score_to_students" value="0">
                                    <label class="lms-quiz-toggle">
                                        <input type="checkbox" name="show_score_to_students" value="1" id="sched-show-score">
                                        <span>Show quiz score to students after submission</span>
                                    </label>
                                </div>
                                <button type="submit" class="lms-btn-primary lms-quiz-submit-btn">Save</button>
                            </form>
                        </div>
                    </div>
                </div>

                <div id="modal-view-pdf" class="lms-modal">
                    <div class="lms-modal-backdrop"></div>
                    <div class="lms-modal-content" style="max-width: 960px; height: 90vh;">
                        <div class="lms-modal-header" style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px; flex-wrap:wrap;">
                            <div style="min-width:0;">
                                <h2 class="lms-modal-title" id="file-preview-modal-title" style="margin:0;">Resource preview</h2>
                                <p id="file-preview-modal-meta" style="margin:4px 0 0; font-size:0.82rem; color:#64748b;"></p>
                            </div>
                            <div style="display:flex; align-items:center; gap:8px; flex-shrink:0;">
                                <a id="lms-file-preview-download-btn" href="#" class="btn sm ghost" style="display:none;">Download file</a>
                                <button type="button" class="lms-modal-close" data-modal-close>&times;</button>
                            </div>
                        </div>
                        <div id="lms-file-preview-body" class="lms-modal-body" style="height: calc(100% - 70px); padding: 12px; background: #525659; overflow: hidden; display: flex; flex-direction: column; min-height: 0;">
                            <iframe id="pdf-viewer-frame" src="" title="File preview" style="flex: 1; width: 100%; min-height: 0; border: none; border-radius: 10px; background: #fff; display: none;"></iframe>
                            <div id="lms-docx-loading" style="display: none; flex: 1; align-items: center; justify-content: center; flex-direction: column; background: var(--surface, #fff); border-radius: 10px; color: #64748b; font-size: 0.9rem;">Loading preview…</div>
                            <div id="lms-docx-preview-container" style="display: none; flex: 1; min-height: 0; overflow: auto; border-radius: 10px; background: #fff;"></div>
                            <div id="lms-file-preview-unsupported" style="display: none; flex: 1; align-items: center; justify-content: center; flex-direction: column; padding: 40px; background: var(--surface, #fff); border-radius: 10px; text-align: center; color: #475569;">
                                <p style="margin:0;">This file type cannot be previewed in the browser.</p>
                                <p style="margin:8px 0 0; font-size:0.9rem;">Use <strong>Download file</strong> if available.</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div id="modal-view-doc" class="lms-modal">
                    <div class="lms-modal-backdrop"></div>
                    <div class="lms-modal-content">
                        <div class="lms-modal-header">
                            <h2 class="lms-modal-title" id="doc-viewer-title">Document View</h2>
                            <button type="button" class="lms-modal-close" data-modal-close>&times;</button>
                        </div>
                        <div class="lms-modal-body" id="doc-viewer-content" style="max-height: 70vh; overflow-y: auto; line-height: 1.6; color: #334155;">
                            <!-- Content injected via JS -->
                        </div>
                    </div>
                </div>

                <div id="modal-view-embed" class="lms-modal">
                    <div class="lms-modal-backdrop"></div>
                    <div class="lms-modal-content" style="max-width: 1000px; height: 88vh;">
                        <div class="lms-modal-header">
                            <h2 class="lms-modal-title" id="embed-viewer-title">External Resource</h2>
                            <button type="button" class="lms-modal-close" data-modal-close>&times;</button>
                        </div>
                        <div class="lms-modal-body" style="height: calc(100% - 70px); padding: 0;">
                            <iframe
                                id="embed-viewer-frame"
                                src=""
                                width="100%"
                                height="100%"
                                style="border: none;"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                allowfullscreen
                                referrerpolicy="strict-origin-when-cross-origin"
                            ></iframe>
                        </div>
                    </div>
                </div>

                <div id="modal-view-students" class="lms-modal">
                    <div class="lms-modal-backdrop"></div>
                    <div class="lms-modal-content" style="max-width: 700px;">
                        <div class="lms-modal-header">
                            <h2 class="lms-modal-title">Enrolled Students</h2>
                            <button type="button" class="lms-modal-close" data-modal-close>&times;</button>
                        </div>
                        <div class="lms-modal-body">
                            <div style="margin-bottom: 16px;">
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                                    <p style="margin: 0; font-size: 0.875rem; color: #64748b;">
                                        {{ ($enrolledStudents ?? collect())->count() }} students enrolled in <strong>{{ $subject->code ?? 'Subject' }}</strong> - {{ $classGroup->name ?? 'Class' }}
                                    </p>
                                </div>
                            </div>

                            @if(($enrolledStudents ?? collect())->isEmpty())
                                <div class="lms-dash-empty" style="padding: 24px;">
                                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin: 0 auto 12px; opacity: 0.3; display: block;">
                                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                    </svg>
                                    <p style="margin: 0;">No students enrolled in this class yet.</p>
                                </div>
                            @else
                                <div style="max-height: 60vh; overflow-y: auto;">
                                    <div style="display: flex; flex-direction: column; gap: 10px;">
                                        @foreach($enrolledStudents as $student)
                                            <div style="display: flex; align-items: center; gap: 14px; padding: 14px; background: #fff; border: 1px solid #e8eef5; border-radius: 12px; transition: box-shadow 0.15s ease, border-color 0.15s ease;">
                                                <div style="width: 44px; height: 44px; border-radius: 50%; background: linear-gradient(145deg, #6366f1 0%, #8b5cf6 100%); color: #fff; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-weight: 700; font-size: 0.9rem; box-shadow: 0 2px 8px rgba(99, 102, 241, 0.3);">
                                                    {{ strtoupper(substr($student->full_name ?? 'U', 0, 1)) }}
                                                </div>
                                                <div style="flex: 1; min-width: 0;">
                                                    <div style="font-weight: 700; font-size: 0.95rem; color: #0f172a;">
                                                        {{ $student->full_name ?? 'Unknown Student' }}
                                                    </div>
                                                    @if($student->email)
                                                        <div style="font-size: 0.8rem; color: #64748b; margin-top: 2px;">
                                                            {{ $student->email }}
                                                        </div>
                                                    @endif
                                                    @if($student->studentProfile?->student_no)
                                                        <div style="font-size: 0.75rem; color: #94a3b8; margin-top: 4px;">
                                                            <span style="font-weight: 600;">ID:</span> {{ $student->studentProfile->student_no }}
                                                        </div>
                                                    @endif
                                                </div>
                                                <div style="flex-shrink: 0;">
                                                    <span style="display: inline-flex; align-items: center; padding: 4px 10px; border-radius: 999px; font-size: 0.7rem; font-weight: 700; background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); color: #1d4ed8; border: 1px solid rgba(59,130,246,0.25);">
                                                        Active
                                                    </span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid #eef2f7; display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem; color: #64748b;">
                                    <span>Total: {{ ($enrolledStudents ?? collect())->count() }} students</span>
                                    <a href="{{ url('/tenant/grades') }}" style="color: #4C97FF; text-decoration: none; font-weight: 600;">
                                        View Grade Management →
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div id="modal-create-assignment" class="lms-modal">
                    <div class="lms-modal-backdrop"></div>
                    <div class="lms-modal-content">
                        <div class="lms-modal-header">
                            <h2 class="lms-modal-title">Create Assignment</h2>
                            <button type="button" class="lms-modal-close" data-modal-close>&times;</button>
                        </div>
                        <div class="lms-modal-body">
                            <div class="mdl-info">
                                <div class="mdl-info-title">Assignment module</div>
                                <div class="mdl-info-text">Assignment workflow can be connected here next. For now, use Quiz or Resource to publish coursework.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="modal-edit-course" class="lms-modal">
                    <div class="lms-modal-backdrop"></div>
                    <div class="lms-modal-content">
                        <div class="lms-modal-header">
                            <h2 class="lms-modal-title">Edit Course</h2>
                            <button type="button" class="lms-modal-close" data-modal-close>&times;</button>
                        </div>
                        <div class="lms-modal-body">
                            <div class="mdl-info">
                                <div class="mdl-info-title">{{ $subject->code ?? 'SUBJ' }} · {{ $classGroup->name ?? 'Class' }}</div>
                                <div class="mdl-info-text">Course edit options can be configured here (title, summary, visibility, and layout settings).</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="modal-message-students" class="lms-modal">
                    <div class="lms-modal-backdrop"></div>
                    <div class="lms-modal-content">
                        <div class="lms-modal-header">
                            <h2 class="lms-modal-title">Message Students</h2>
                            <button type="button" class="lms-modal-close" data-modal-close>&times;</button>
                        </div>
                        <div class="lms-modal-body">
                            <div class="mdl-info">
                                <div class="mdl-info-title">Broadcast message</div>
                                <div class="mdl-info-text">Messaging panel can be integrated here to notify all enrolled students about deadlines and updates.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="modal-student-attendance" class="lms-modal">
                    <div class="lms-modal-backdrop"></div>
                    <div class="lms-modal-content" style="max-width: 900px;">
                        <div class="lms-modal-header">
                            <h2 class="lms-modal-title">Student Attendance Class Record</h2>
                            <button type="button" class="lms-modal-close" data-modal-close>&times;</button>
                        </div>
                        <div class="lms-modal-body">
                            <p style="margin: 0 0 12px; font-size: 0.875rem; color: #64748b;">
                                Monitoring daily attendance for <strong>{{ $subject->code ?? 'Subject' }}</strong> - {{ $classGroup->name ?? 'Class' }}.
                                Total attendance sessions: <strong>{{ (int) ($attendanceSessionCount ?? 0) }}</strong>.
                            </p>
                            @if(($enrolledStudents ?? collect())->isEmpty())
                                <div class="lms-dash-empty" style="padding: 16px;">
                                    <p style="margin: 0;">No students enrolled in this class yet.</p>
                                </div>
                            @else
                                <div style="max-height: 65vh; overflow-y: auto;">
                                    <div style="display: flex; flex-direction: column; gap: 10px;">
                                        @foreach($enrolledStudents as $student)
                                            @php
                                                $studentAttendance = $attendanceRecordsByStudent[$student->id] ?? ['present_count' => 0, 'absent_count' => 0, 'recent' => []];
                                            @endphp
                                            <div style="padding: 12px; border: 1px solid #e5e7eb; border-radius: 10px; background: #fff;">
                                                <div style="display:flex; align-items:center; justify-content:space-between; gap: 10px; flex-wrap: wrap;">
                                                    <div>
                                                        <div style="font-weight:700; color:#0f172a;">{{ $student->full_name ?? 'Unknown Student' }}</div>
                                                        <div style="font-size:0.78rem; color:#64748b;">
                                                            Present: <strong>{{ (int) ($studentAttendance['present_count'] ?? 0) }}</strong>
                                                            |
                                                            Absent: <strong>{{ (int) ($studentAttendance['absent_count'] ?? 0) }}</strong>
                                                        </div>
                                                    </div>
                                                    <span style="font-size:0.72rem; padding: 4px 8px; border-radius: 999px; background:#eef2ff; color:#4338ca; font-weight:700;">
                                                        {{ (int) ($studentAttendance['present_count'] ?? 0) }}/{{ (int) ($attendanceSessionCount ?? 0) }} present
                                                    </span>
                                                </div>
                                                @if(!empty($studentAttendance['recent']))
                                                    <div style="margin-top:8px; display:flex; flex-wrap:wrap; gap:6px;">
                                                        @foreach($studentAttendance['recent'] as $row)
                                                            <span title="{{ optional($row['opened_at'] ?? null)->timezone(config('app.timezone'))->format('M j, Y g:i A') }}"
                                                                  style="font-size:0.68rem; padding:4px 7px; border-radius:999px; border:1px solid {{ !empty($row['present']) ? '#86efac' : '#fecaca' }}; background: {{ !empty($row['present']) ? '#f0fdf4' : '#fef2f2' }}; color: {{ !empty($row['present']) ? '#166534' : '#991b1b' }};">
                                                                {{ !empty($row['present']) ? 'Present' : 'Absent' }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div id="modal-link-quiz-grade" class="lms-modal" role="dialog" aria-modal="true" aria-labelledby="modal-link-quiz-grade-title">
                    <div class="lms-modal-backdrop" data-modal-close></div>
                    <div class="lms-modal-content" style="max-width: 520px;">
                        <div class="lms-modal-header">
                            <h2 id="modal-link-quiz-grade-title" class="lms-modal-title">Link quiz to grade component</h2>
                            <button type="button" class="lms-modal-close" data-modal-close>&times;</button>
                        </div>
                        <div class="lms-modal-body lms-quiz-modal-body">
                            <p class="text-sm text-muted" style="margin: 0 0 10px;">
                                Quiz: <strong id="lms-link-grade-quiz-title"></strong>
                            </p>
                            <p class="text-sm text-muted" style="margin: 0 0 12px;">
                                Choose a component from the <strong>offering grade scheme</strong> for this subject and term. This enables <strong>Sync LMS</strong> on the grade entry screen. If the list is empty, ask an admin to define the scheme under <em>Offering grade schemes</em>.
                            </p>
                            <label class="label" for="lms-link-grade-scheme-select" style="display:block; margin-bottom:6px;">Grade component</label>
                            <select id="lms-link-grade-scheme-select" class="input" style="width:100%; margin-bottom:12px;"></select>
                            <div id="lms-link-grade-message" class="text-sm" style="min-height: 1.25rem; margin-bottom: 10px;"></div>
                            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                                <button type="button" class="btn primary sm" id="lms-link-grade-submit">Link quiz</button>
                                <button type="button" class="btn secondary sm" data-modal-close>Cancel</button>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    @endsection

    @push('styles')
    <style>
    /*
    * ~20% smaller UI: lower the root font size on this screen only so rem-based type scales cleanly.
    * Avoid `zoom:` here — it scales painting vs layout boxes inconsistently, so DevTools/Cursor element
    * highlight rectangles often look “stretched” or misaligned with what you see on screen.
    */
    html:has(main.page-body.lms-class-dashboard) {
        font-size: 80%;
    }

    /* LMS class dashboard: page chrome from tenant-ui-mock; keep LMS-specific tokens below */
    .tenant-ui-mock .page-body.lms-class-dashboard {
        padding: 20px 24px 32px;
    }

    .lms-topbar {
        height: 56px;
        background: linear-gradient(180deg, #ffffff 0%, #fafbff 100%);
        border-bottom: 1px solid #e8eef5;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 20px;
        gap: 16px;
        box-shadow: 0 1px 3px rgba(76,151,255,0.06);
    }
    .lms-topbar-left, .lms-topbar-center, .lms-topbar-right { display: flex; align-items: center; gap: 12px; }
    .lms-topbar-center { flex: 1; max-width: 320px; justify-content: flex-end; margin-left: auto; margin-right: 12px; }
    .lms-topbar-menu {
        width: 40px; height: 40px;
        display: flex; align-items: center; justify-content: center;
        border: none; background: transparent; color: #4C97FF;
        border-radius: 10px;
        cursor: pointer;
    }
    .lms-topbar-menu:hover { background: linear-gradient(135deg, #e8f2ff 0%, #dbeafe 100%); }
    .lms-topbar-brand { display: flex; align-items: center; gap: 10px; }
    .lms-topbar-brand-icon {
        width: 32px; height: 32px;
        background: linear-gradient(145deg, #4C97FF 0%, #6BCFFF 100%);
        color: #fff;
        font-weight: 700; font-size: 0.9rem;
        border-radius: 8px;
        display: flex; align-items: center; justify-content: center;
        box-shadow: 0 2px 8px rgba(76,151,255,0.25);
    }
    .lms-topbar-brand-text { font-weight: 600; font-size: 1rem; }
    .brand-edu { color: #4C97FF; }
    .brand-admin { color: #334155; margin-left: 1px; }
    .lms-topbar-search {
        display: flex; align-items: center; gap: 8px;
        background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 8px 12px;
        min-width: 140px;
    }
    .lms-topbar-search input { border: none; background: none; font-size: 0.875rem; color: #64748b; outline: none; width: 100%; }
    .lms-search-icon { color: #94a3b8; flex-shrink: 0; }
    .lms-topbar-icon {
        width: 40px; height: 40px;
        display: flex; align-items: center; justify-content: center;
        border: none; background: transparent; color: #64748b;
        border-radius: 10px;
        cursor: pointer;
    }
    .lms-topbar-icon:hover { background: #f1f5f9; color: #334155; }
    .lms-topbar-icon-dot { position: relative; }
    .lms-topbar-icon-dot::after {
        content: ''; position: absolute; top: 8px; right: 8px;
        width: 8px; height: 8px; border-radius: 50%;
        background: linear-gradient(135deg, #4C97FF, #6BCFFF);
        box-shadow: 0 0 0 2px #fff;
    }
    .lms-topbar-user { display: flex; align-items: center; gap: 8px; cursor: pointer; }
    .lms-topbar-avatar {
        width: 32px; height: 32px;
        border-radius: 10px;
        background: linear-gradient(145deg, #4C97FF 0%, #6BCFFF 100%);
        color: #fff; font-weight: 600; font-size: 0.8rem;
        display: flex; align-items: center; justify-content: center;
        box-shadow: 0 2px 6px rgba(76,151,255,0.3);
    }
    .lms-topbar-username { font-size: 0.875rem; font-weight: 500; color: #334155; }
    .lms-topbar-chevron { color: #94a3b8; }

    .lms-dash-breadcrumb {
        font-size: 0.8rem; color: #64748b; margin-bottom: 16px;
        display: flex; align-items: center; gap: 6px; flex-wrap: wrap;
    }
    .lms-dash-breadcrumb a { color: #4C97FF; text-decoration: none; }
    .lms-dash-breadcrumb a:hover { text-decoration: underline; }
    .lms-bread-sep { color: #cbd5e1; }

    .lms-dash-alert {
        display: flex; align-items: center; gap: 10px;
        padding: 12px 16px; border-radius: 10px;
        margin-bottom: 16px; font-size: 0.875rem;
    }
    .lms-dash-alert svg { flex-shrink: 0; width: 20px; height: 20px; }
    .lms-dash-alert-success { background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); color: #166534; border: 1px solid #bbf7d0; }
    .lms-dash-alert-error { background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%); color: #b91c1c; border: 1px solid #fecaca; }

    .lms-dash-grid {
        display: grid;
        grid-template-columns: 1.2fr 1fr;
        gap: 20px;
        align-items: start;
    }
    @media (min-width: 1100px) {
        .lms-dash-grid { grid-template-columns: 1.2fr 1fr; }
        .lms-dash-card-course { grid-column: 2; grid-row: 1 / 3; align-self: start; }
    }
    @media (max-width: 900px) {
        .lms-dash-grid { grid-template-columns: 1fr; }
        .lms-dash-card-course { grid-column: auto; grid-row: auto; }
    }

    .lms-dash-card {
        background: #fff;
        border-radius: 16px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05), 0 4px 16px rgba(76,151,255,0.06);
        border: 1px solid rgba(76,151,255,0.08);
        overflow: hidden;
    }
    .lms-dash-card-modules .lms-dash-card-head {
        background: linear-gradient(180deg, #ffffff 0%, #fafcff 100%);
        border-bottom-color: #e8f0fe;
    }
    .lms-dash-card-upload .lms-dash-card-head {
        background: linear-gradient(180deg, #fffbf5 0%, #fff8ee 100%);
        border-bottom: 1px solid #fef3e2;
    }
    .lms-dash-card-upload { border-color: rgba(255,183,77,0.15); box-shadow: 0 1px 3px rgba(0,0,0,0.05), 0 4px 16px rgba(255,210,91,0.08); }
    .lms-dash-card-course {
        background: linear-gradient(180deg, #E0F2FF 0%, #f0f9ff 50%, #ffffff 100%);
        border-color: rgba(76,151,255,0.12);
        box-shadow: 0 1px 3px rgba(0,0,0,0.04), 0 4px 16px rgba(76,151,255,0.08);
    }
    .lms-dash-card-course .lms-dash-card-head {
        background: linear-gradient(180deg, rgba(224,242,255,0.8) 0%, rgba(255,255,255,0.6) 100%);
        border-bottom: 1px solid rgba(76,151,255,0.12);
    }
    .lms-dash-card-head {
        display: flex; align-items: center; justify-content: space-between;
        padding: 16px 20px;
        border-bottom: 1px solid #f1f5f9;
    }
    .lms-dash-card-title {
        margin: 0; font-size: 1rem; font-weight: 700; color: #0f172a;
    }
    .lms-dash-card-head-actions { display: flex; align-items: center; gap: 8px; }
    .lms-dash-badge {
        display: inline-flex; align-items: center; justify-content: center;
        min-width: 24px; height: 24px;
        padding: 0 8px;
        font-size: 0.75rem; font-weight: 600; color: #2563e0;
        background: linear-gradient(135deg, #e0f2ff 0%, #dbeafe 100%);
        border-radius: 999px;
        border: 1px solid rgba(76,151,255,0.2);
    }
    .lms-dash-card-more {
        width: 32px; height: 32px;
        display: flex; align-items: center; justify-content: center;
        border: none; background: transparent; color: #94a3b8;
        font-size: 1.2rem; line-height: 1; cursor: pointer;
        border-radius: 8px;
    }
    .lms-dash-card-more:hover { background: #f1f5f9; color: #64748b; }
    .lms-dash-card-body { padding: 16px 20px 20px; }

    .lms-dash-empty {
        padding: 24px; text-align: center;
        font-size: 0.875rem; color: #64748b;
    }

    .lms-module-list { display: flex; flex-direction: column; gap: 12px; }
    .lms-module-item {
        display: flex; align-items: flex-start; gap: 14px;
        padding: 14px 16px;
        background: #fff;
        border: 1px solid #e8eef5;
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(0,0,0,0.04);
        transition: box-shadow 0.15s ease, border-color 0.15s ease;
    }
    .lms-module-item:hover {
        box-shadow: 0 2px 10px rgba(76,151,255,0.1);
        border-color: rgba(76,151,255,0.15);
    }
    .lms-module-item-icon {
        width: 40px; height: 40px;
        border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
        flex-shrink: 0;
    }
    .lms-module-icon-blue {
        background: linear-gradient(145deg, #4C97FF 0%, #6BCFFF 100%);
        color: #fff;
        box-shadow: 0 2px 8px rgba(76,151,255,0.3);
    }
    .lms-module-icon-orange {
        background: linear-gradient(145deg, #FFDDC1 0%, #FFD4A2 100%);
        color: #e0782e;
        box-shadow: 0 2px 8px rgba(255,183,77,0.25);
    }
    .lms-module-item-content { flex: 1; min-width: 0; }
    .lms-module-item-time { font-size: 0.75rem; font-weight: 600; color: #64748b; margin-bottom: 4px; }
    .lms-module-item-title { font-weight: 700; font-size: 0.95rem; color: #0f172a; }
    .lms-module-item-desc { font-size: 0.8rem; color: #64748b; margin-top: 4px; line-height: 1.4; }
    .lms-module-item-meta { font-size: 0.72rem; color: #94a3b8; margin-top: 8px; display: flex; gap: 8px; flex-wrap: wrap; }
    .lms-module-mime { text-transform: uppercase; }
    .lms-module-item-dl {
        width: 36px; height: 36px;
        display: flex; align-items: center; justify-content: center;
        border-radius: 10px;
        color: #4C97FF;
        background: linear-gradient(135deg, #e0f2ff 0%, #dbeafe 100%);
        flex-shrink: 0;
        transition: background 0.15s, color 0.15s, box-shadow 0.15s;
    }
    .lms-module-item-dl:hover {
        background: linear-gradient(145deg, #4C97FF 0%, #3b82f6 100%);
        color: #fff;
        box-shadow: 0 2px 10px rgba(76,151,255,0.35);
    }

    .lms-dash-upload-hint { font-size: 0.8rem; color: #64748b; margin: 0 0 14px; }
    .lms-upload-form { display: flex; flex-direction: column; gap: 14px; }
    .lms-form-group label {
        display: block; font-size: 0.8rem; font-weight: 600; color: #334155; margin-bottom: 6px;
    }
    .lms-form-group input[type="text"],
    .lms-form-group textarea {
        width: 100%; padding: 10px 12px;
        border: 1px solid color-mix(in srgb, var(--admin-primary, #4C97FF) 14%, #e2e8f0); border-radius: 10px;
        font-size: 0.875rem; color: #0f172a;
        background: #fff;
    }
    .lms-form-group input[type="text"]:focus,
    .lms-form-group textarea:focus {
        outline: none;
        border-color: var(--admin-primary, #4C97FF);
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--admin-primary, #4C97FF) 22%, transparent);
    }
    .lms-optional { font-weight: 400; color: #94a3b8; }
    .lms-file-input { font-size: 0.8rem; }
    .lms-btn-primary {
        display: inline-flex; align-items: center; justify-content: center; gap: 8px;
        padding: 12px 20px;
        font-size: 0.875rem; font-weight: 600; color: #fff;
        background: linear-gradient(
            145deg,
            color-mix(in srgb, var(--admin-primary, #4C97FF) 85%, #ffffff 15%) 0%,
            var(--admin-primary, #4C97FF) 50%,
            color-mix(in srgb, var(--admin-primary, #4C97FF) 85%, #000000 15%) 100%
        );
        border: none; border-radius: 10px;
        cursor: pointer;
        box-shadow: 0 2px 10px color-mix(in srgb, var(--admin-primary, #4C97FF) 35%, transparent);
        transition: box-shadow 0.15s, transform 0.15s;
    }
    .lms-btn-primary:hover {
        box-shadow: 0 4px 16px color-mix(in srgb, var(--admin-primary, #4C97FF) 45%, transparent);
        transform: translateY(-1px);
    }

    .lms-course-block { margin-bottom: 12px; }
    .lms-course-label { font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #4C97FF; margin-bottom: 4px; }
    .lms-course-name { font-size: 1rem; font-weight: 700; color: #0f172a; }
    .lms-course-meta { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
    .lms-course-meta-item { font-size: 0.8rem; color: #64748b; }
    .lms-course-note { font-size: 0.8rem; color: #64748b; margin: 0; line-height: 1.5; }

    /* Moodle-ish layout blocks (shared with student lessons) */
    .mdl-course-head {
        background: linear-gradient(135deg, #ffffff 0%, #eff6ff 100%);
        border: 1px solid rgba(76,151,255,0.18);
        border-radius: 16px;
        padding: 14px 16px;
        display: flex;
        flex-direction: column;
        align-items: stretch;
        gap: 0;
        margin-bottom: 16px;
        box-shadow: 0 1px 3px rgba(15,23,42,0.04);
    }
    .mdl-course-head-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
    }
    .mdl-course-head-meta {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
        margin-top: 12px;
        padding-top: 12px;
        border-top: 1px solid rgba(76, 151, 255, 0.18);
    }
    @media (max-width: 1100px) {
        .mdl-course-head-meta { grid-template-columns: 1fr; }
    }
    .mdl-course-head-card {
        background: rgba(255, 255, 255, 0.65);
        border: 1px solid rgba(76, 151, 255, 0.14);
        border-radius: 12px;
        padding: 10px 12px;
        min-width: 0;
    }
    .mdl-course-head-card-title {
        font-weight: 800;
        color: #0f172a;
        font-size: 0.82rem;
        margin-bottom: 8px;
        letter-spacing: 0.02em;
    }
    .mdl-course-head-card-body { margin: 0; font-size: 0.85rem; }
    .mdl-course-head-quick {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .mdl-course-head-quick-btn {
        display: flex;
        align-items: center;
        width: 100%;
        padding: 7px 10px;
        border-radius: 10px;
        border: 1px solid rgba(148, 163, 184, 0.35);
        background: #fff;
        color: #0f172a;
        font-size: 0.82rem;
        font-weight: 700;
        text-align: left;
        cursor: pointer;
        transition: background 0.15s, border-color 0.15s, color 0.15s;
    }
    .mdl-course-head-quick-btn:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
        color: #1d4ed8;
    }
    .mdl-students-card--compact { padding: 8px 10px; margin: 0; }
    .mdl-students-card--compact .mdl-students-count { margin-bottom: 6px; }
    .mdl-course-kicker { font-size: 0.78rem; font-weight: 800; color: #1d4ed8; text-transform: uppercase; letter-spacing: 0.04em; }
    .mdl-course-title { margin: 3px 0 0; font-size: 1.15rem; font-weight: 900; color: #0f172a; }
    .mdl-course-subtitle { margin-top: 4px; color: #64748b; font-size: 0.92rem; }
    .mdl-course-teacher { margin-top: 6px; font-size: 0.88rem; color: #64748b; line-height: 1.4; }
    .mdl-course-teacher-names { font-weight: 800; color: #0f172a; }
    .mdl-pill {
        display: inline-flex; align-items: center; justify-content: center;
        border-radius: 999px;
        border: 1px solid rgba(76,151,255,0.22);
        background: linear-gradient(135deg, #e0f2ff 0%, #dbeafe 100%);
        color: #1d4ed8;
        font-weight: 800;
        font-size: 0.78rem;
        padding: 3px 10px;
        white-space: nowrap;
    }
    .mdl-layout { display: grid; grid-template-columns: 260px minmax(0,1fr) 260px; gap: 16px; align-items: start; }
    .mdl-layout--single { grid-template-columns: minmax(0, 1fr); }
    .mdl-side { display: flex; flex-direction: column; gap: 12px; }
    .mdl-right { display: flex; flex-direction: column; gap: 12px; }
    .mdl-block {
        background: #fff;
        border: 1px solid rgba(76,151,255,0.12);
        border-radius: 16px;
        padding: 12px;
        box-shadow: 0 1px 3px rgba(15,23,42,0.04);
    }
    .mdl-block-title { font-weight: 900; color: #0f172a; font-size: 0.95rem; margin-bottom: 10px; }
    .mdl-nav { display: flex; flex-direction: column; gap: 6px; }
    .mdl-nav-item {
        display: flex; align-items: center;
        padding: 8px 10px;
        border-radius: 12px;
        border: 1px solid transparent;
        color: #0f172a;
        text-decoration: none;
        font-size: 0.9rem;
        transition: background .15s, border-color .15s, color .15s;
    }
    .mdl-nav-item:hover { background: #f8fafc; border-color: #e2e8f0; }
    .mdl-nav-item.active { background: #eff6ff; border-color: #bfdbfe; color: #1d4ed8; font-weight: 800; }
    .mdl-side-meta { display: flex; flex-direction: column; gap: 8px; font-size: 0.9rem; }
    .mdl-side-label { color: #64748b; font-weight: 700; }
    .mdl-side-value { color: #0f172a; font-weight: 900; }
    .mdl-students-card { border: 1px solid #e8eef5; border-radius: 12px; padding: 10px; background: #fff; }
    .mdl-students-count { font-size: 0.82rem; font-weight: 700; color: #475569; margin-bottom: 8px; }
    .mdl-students-actions { display: flex; flex-wrap: wrap; gap: 6px; }
    .mdl-students-actions button,
    .mdl-students-actions a {
        border: 1px solid #dbe4ef;
        background: #f8fafc;
        color: #334155;
        font-size: 0.75rem;
        font-weight: 700;
        border-radius: 999px;
        padding: 5px 10px;
        text-decoration: none;
        cursor: pointer;
    }
    .mdl-students-actions button:hover,
    .mdl-students-actions a:hover { background: #eef2ff; border-color: #c7d2fe; color: #3730a3; }

    /* Middle column: primary course workspace (lessons, resources, announcements) */
    .page-body.lms-class-dashboard .mdl-layout > .mdl-main {
        display: flex;
        flex-direction: column;
        gap: 12px;
        position: relative;
        padding: 14px 16px 18px 22px;
        background: linear-gradient(165deg, #f8fafc 0%, #eff6ff 42%, #f1f5f9 100%);
        border: 1px solid rgba(37, 99, 235, 0.22);
        border-radius: 18px;
        box-shadow:
            0 0 0 1px rgba(255, 255, 255, 0.85) inset,
            0 10px 36px rgba(15, 23, 42, 0.08),
            0 2px 10px rgba(37, 99, 235, 0.07);
    }
    .page-body.lms-class-dashboard .mdl-layout > .mdl-main::before {
        content: "";
        position: absolute;
        left: 8px;
        top: 16px;
        bottom: 16px;
        width: 4px;
        border-radius: 999px;
        background: linear-gradient(180deg, #93c5fd, #2563eb);
        pointer-events: none;
    }
    .mdl-add-section-wrap {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 6px;
        margin: 12px 0 4px;
        padding: 12px 0 8px;
        border-top: 1px dashed #e2e8f0;
    }
    .mdl-add-section-btn {
        font-weight: 700;
    }
    .mdl-add-section-hint {
        margin: 0;
        max-width: 20rem;
        text-align: center;
        font-size: 0.75rem;
        line-height: 1.4;
        color: #94a3b8;
    }
    .mdl-section {
        background: #fff;
        border: 1px solid rgba(76,151,255,0.12);
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(15,23,42,0.04);
    }
    .mdl-section-head-bar {
        display: flex;
        align-items: stretch;
        gap: 0;
        background: linear-gradient(180deg, #ffffff 0%, #fafbff 100%);
        border-bottom: 1px solid transparent;
    }
    .mdl-section.open .mdl-section-head-bar { border-bottom-color: #eef2f7; }
    .mdl-section-head-bar .mdl-section-head-tools {
        display: flex;
        align-items: center;
        gap: 4px;
        padding: 6px 10px 6px 4px;
        flex-shrink: 0;
        align-self: center;
    }
    .mdl-section-head-title { text-align: left; flex: 1; min-width: 0; }
    .mdl-section-head {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 12px 14px;
        background: linear-gradient(180deg, #ffffff 0%, #fafbff 100%);
        border: none;
        cursor: pointer;
        font-weight: 900;
        color: #0f172a;
    }
    .mdl-section-head:hover { background: #f8fafc; }
    .mdl-section-head-bar .mdl-section-head {
        flex: 1;
        min-width: 0;
        border-radius: 0;
        background: transparent;
    }
    .mdl-section-head-bar .mdl-section-head:hover { background: #f8fafc; }
    .mdl-chevron { color: #64748b; transition: transform .15s ease; }
    .mdl-section.open .mdl-chevron { transform: rotate(180deg); }
    .mdl-section-body { padding: 12px 14px 14px; border-top: 1px solid #eef2f7; display: none; }
    .mdl-section.open .mdl-section-body { display: block; }
    .mdl-info {
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        border-radius: 14px;
        padding: 12px;
    }
    .mdl-info-title { font-weight: 900; color: #0f172a; margin-bottom: 4px; }
    .mdl-info-text { color: #475569; font-size: 0.92rem; }
    .mdl-resources { display: flex; flex-direction: column; gap: 10px; }
    .mdl-resource {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        padding: 12px;
        border-radius: 14px;
        border: 1px solid #e8eef5;
        background: #fff;
    }
    .mdl-resource-quiz-pending {
        flex: 1 1 100%;
        margin-top: 10px;
        padding: 10px 12px;
        border-radius: 10px;
        border: 1px solid #fde68a;
        background: linear-gradient(to bottom, #fffbeb 0%, #fef9c3 100%);
        max-height: 200px;
        overflow: auto;
    }
    .mdl-resource-quiz-pending__head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 8px;
        flex-wrap: wrap;
    }
    .mdl-resource-quiz-pending__title {
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #92400e;
    }
    .mdl-resource-quiz-pending__link {
        font-size: 0.82rem;
        font-weight: 700;
        color: #c2410c;
        text-decoration: underline;
    }
    .mdl-resource-quiz-pending__list {
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .mdl-resource-quiz-pending__row {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 10px;
        font-size: 0.84rem;
        padding: 6px 8px;
        border-radius: 8px;
        background: rgba(255,255,255,0.85);
        border: 1px solid rgba(251,191,36,0.35);
    }
    .mdl-resource-quiz-pending__name {
        font-weight: 700;
        color: #1e293b;
        min-width: 0;
        word-break: break-word;
    }
    .mdl-resource-quiz-pending__time {
        flex-shrink: 0;
        font-size: 0.78rem;
        color: #64748b;
        white-space: nowrap;
    }
    .mdl-resource-icon {
        width: 40px; height: 40px;
        border-radius: 12px;
        background: linear-gradient(145deg, #e0f2ff 0%, #dbeafe 100%);
        border: 1px solid rgba(59,130,246,0.25);
        color: #1d4ed8;
        display: flex; align-items: center; justify-content: center;
        flex-shrink: 0;
    }
    .mdl-resource-main { flex: 1; min-width: 0; }
    .mdl-resource-title { font-weight: 900; color: #0f172a; }
    .mdl-resource-desc { margin-top: 4px; color: #64748b; font-size: 0.9rem; }
    .mdl-resource-meta { margin-top: 8px; display: flex; flex-wrap: wrap; gap: 6px; }
    .mdl-tag {
        font-size: 0.75rem;
        color: #475569;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 999px;
        padding: 2px 8px;
        font-weight: 700;
    }
    .mdl-resource-actions {
        flex-shrink: 0;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        justify-content: flex-end;
    }
    .mdl-resource-manage-icons {
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .mdl-icon-form {
        display: inline-flex;
        margin: 0;
        padding: 0;
    }
    .mdl-icon-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        padding: 0;
        border: 1px solid #e2e8f0;
        background: #fff;
        border-radius: 8px;
        color: #64748b;
        cursor: pointer;
        transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }
    .mdl-icon-btn:hover {
        background: #f8fafc;
        color: #0f172a;
        border-color: #cbd5e1;
    }
    .mdl-icon-btn--drag {
        cursor: grab;
    }
    .mdl-icon-btn--drag:active {
        cursor: grabbing;
    }

    /* Section reorder visuals */
    .lms-lessons-reorder-container .mdl-section.lms-section--dragging {
        opacity: 0.6;
    }
    .lms-lessons-reorder-container .mdl-section.lms-section--drop-target {
        outline: 2px dashed var(--admin-primary, #4C97FF);
        outline-offset: -3px;
    }

    .lms-section-reorder-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 10px 12px;
        border: 1px solid color-mix(in srgb, var(--admin-primary, #4C97FF) 18%, #e2e8f0);
        background: color-mix(in srgb, var(--admin-primary, #4C97FF) 6%, #ffffff);
        border-radius: 12px;
        margin: 10px 0 0;
    }
    .lms-section-reorder-bar__text {
        font-size: 0.85rem;
        font-weight: 800;
        color: #475569;
    }

    #lms-apply-section-order {
        background: var(--admin-primary, #4C97FF) !important;
        border-color: var(--admin-primary, #4C97FF) !important;
        color: #ffffff !important;
    }
    .mdl-icon-btn-danger:hover {
        background: #fef2f2;
        color: #b91c1c;
        border-color: #fecaca;
    }
    .lms-hidden-template-store {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border: 0;
    }
    .lms-manage-section-resource-list {
        display: flex;
        flex-direction: column;
        max-height: 280px;
        overflow-y: auto;
    }
    .lms-manage-mod-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 0;
        border-bottom: 1px solid #eef2f7;
    }
    .lms-manage-mod-row:last-child { border-bottom: none; }
    .lms-manage-mod-main { min-width: 0; flex: 1; }
    .lms-manage-mod-title { font-weight: 700; color: #0f172a; font-size: 0.92rem; }
    .lms-manage-mod-desc { font-size: 0.8rem; color: #64748b; margin-top: 4px; line-height: 1.35; }
    .lms-manage-mod-actions {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-shrink: 0;
    }
    .lms-manage-mod-delete-form { display: inline; margin: 0; padding: 0; }

    .lms-section-add-resource-row {
        margin-top: 12px;
    }
    .lms-section-add-resource-row--compact {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 6px;
        padding-top: 10px;
        border-top: 1px solid #eef2f7;
    }
    .lms-section-add-resource-lead {
        margin: 0;
        font-size: 0.8rem;
        font-weight: 600;
        color: #64748b;
    }
    .lms-add-resource-trigger {
        font-weight: 700;
    }
    .lms-section-add-resource-hint {
        margin: 0;
        max-width: 18rem;
        font-size: 0.72rem;
        line-height: 1.35;
        color: #94a3b8;
    }

    .mdl-course-head-actions { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; justify-content: flex-end; }
    @media (max-width: 720px) {
        .mdl-course-head-row { flex-direction: column; align-items: stretch; }
        .mdl-course-head-actions { justify-content: flex-start; }
    }
    .mdl-activity-dropdown { position: relative; }
    .mdl-activity-trigger { display: inline-flex; align-items: center; gap: 6px; }
    .mdl-activity-menu {
        position: absolute;
        top: calc(100% + 8px);
        right: 0;
        min-width: 170px;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 12px 28px rgba(15,23,42,0.14);
        padding: 6px;
        display: none;
        z-index: 20;
    }
    .mdl-activity-dropdown.open .mdl-activity-menu { display: block; }
    .mdl-activity-menu button {
        width: 100%;
        border: none;
        background: transparent;
        text-align: left;
        padding: 8px 10px;
        border-radius: 8px;
        color: #0f172a;
        font-weight: 600;
        font-size: 0.82rem;
        cursor: pointer;
    }
    .mdl-activity-menu button:hover { background: #f8fafc; }

    /* Modal Styles */
    .lms-modal {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 2000;
        display: none;
        align-items: center;
        justify-content: center;
    }
    .lms-modal.open {
        display: flex;
    }
    .lms-modal--confirm {
        z-index: 2100;
    }
    .lms-modal-content--confirm {
        max-width: 420px;
    }
    .lms-modal--confirm .lms-confirm-message {
        margin: 0;
        line-height: 1.55;
        color: #475569;
        font-size: 0.95rem;
    }
    .lms-modal--confirm .lms-confirm-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 12px;
        width: 100%;
        margin-top: 22px;
        flex-wrap: wrap;
    }
    .lms-modal--confirm .lms-confirm-cancel-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 10px 18px;
        border-radius: 10px;
        font-weight: 700;
        font-size: 0.9rem;
        cursor: pointer;
        border: 1px solid #e2e8f0;
        background: #fff;
        color: #475569;
    }
    .lms-modal--confirm .lms-confirm-cancel-btn:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
        color: #0f172a;
    }
    .lms-modal--confirm .lms-confirm-delete-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 10px 20px;
        border-radius: 10px;
        font-weight: 700;
        font-size: 0.9rem;
        cursor: pointer;
        border: none;
        background: #dc2626;
        color: #fff;
        box-shadow: 0 2px 10px rgba(220, 38, 38, 0.35);
    }
    .lms-modal--confirm .lms-confirm-delete-btn:hover {
        background: #b91c1c;
        box-shadow: 0 4px 14px rgba(185, 28, 28, 0.4);
    }
    .lms-modal-backdrop {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(15, 23, 42, 0.4);
        backdrop-filter: blur(4px);
    }
    .lms-modal-content {
        position: relative;
        background: #fff;
        width: 90%;
        max-width: 500px;
        border-radius: 20px;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        overflow: hidden;
        animation: modal-slide-up 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    }
    @keyframes modal-slide-up {
        from { transform: translateY(20px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
    .lms-modal-header {
        padding: 20px 24px;
        background: linear-gradient(180deg, #ffffff 0%, #fafbff 100%);
        border-bottom: 1px solid #eef2f7;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .lms-modal-title {
        margin: 0;
        font-size: 1.15rem;
        font-weight: 800;
        color: #0f172a;
    }
    .lms-modal-close {
        border: none;
        background: transparent;
        font-size: 1.5rem;
        color: #94a3b8;
        cursor: pointer;
        line-height: 1;
        padding: 4px;
        border-radius: 8px;
        transition: background 0.2s, color 0.2s;
    }
    .lms-modal-close:hover {
        background: #f1f5f9;
        color: #334155;
    }
    .lms-modal-body {
        padding: 24px;
    }

    /* Moodle-style: Google Meet classroom modal */
    .lms-modal--moodle-meet .moodle-meet-modal {
        max-width: 560px;
        border-radius: 4px;
        box-shadow: 0 2px 12px rgba(0, 0, 0, 0.2);
        overflow: hidden;
    }
    .lms-modal--moodle-meet .moodle-meet-modal__header {
        padding: 10px 14px;
        background: #f5f5f5;
        border-bottom: 1px solid #ddd;
    }
    .lms-modal--moodle-meet .moodle-meet-modal__header .lms-modal-title {
        font-size: 1.125rem;
        font-weight: 700;
        color: #333;
    }
    .lms-modal--moodle-meet .moodle-meet-modal__body {
        padding: 16px 18px 18px;
        background: #fff;
        font-size: 0.875rem;
        color: #333;
    }
    .moodle-google-banner {
        padding: 12px 14px;
        margin-bottom: 14px;
        border: 1px solid #ddd;
        border-radius: 4px;
        background: #f8f9fa;
    }
    .moodle-google-banner--notice {
        background: #fffbeb;
        border-color: #e6d9a8;
    }
    .moodle-google-banner--linked {
        background: #f7faf7;
        border-color: #c5d9c5;
    }
    .moodle-google-banner__inner {
        display: flex;
        gap: 12px;
        align-items: flex-start;
    }
    .moodle-google-banner__icon {
        width: 40px;
        height: 40px;
        border: 1px solid #e0e0e0;
        border-radius: 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #fff;
        flex-shrink: 0;
    }
    .moodle-google-banner__heading {
        font-weight: 700;
        font-size: 0.9375rem;
        color: #333;
        margin-bottom: 6px;
    }
    .moodle-google-banner__sub {
        font-size: 0.8125rem;
        color: #555;
        margin: 0 0 8px;
        line-height: 1.45;
    }
    .moodle-google-banner__desc {
        font-size: 0.8125rem;
        color: #555;
        margin: 0 0 10px;
        line-height: 1.45;
    }
    .moodle-google-banner__email {
        font-size: 0.8125rem;
        color: #444;
        line-height: 1.45;
        margin-bottom: 10px;
    }
    .moodle-google-banner__hint {
        font-size: 0.75rem;
        color: #666;
        margin: 8px 0 0;
        line-height: 1.35;
    }
    .moodle-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 0.875rem;
        font-weight: 600;
        border-radius: 4px;
        padding: 7px 14px;
        cursor: pointer;
        text-decoration: none;
        border: 1px solid transparent;
        line-height: 1.3;
        font-family: inherit;
    }
    .moodle-google-icon-btn {
        flex-shrink: 0;
        display: block;
    }
    .moodle-btn--google {
        background: #fff;
        border-color: #dadce0;
        color: #3c4043;
        margin-top: 4px;
    }
    .moodle-btn--google:hover {
        background: #f8f9fa;
        border-color: #d2d3d6;
    }
    .moodle-btn--secondary-outline {
        background: #fff;
        border: 1px solid #aaa;
        color: #333;
    }
    .moodle-btn--secondary-outline:hover {
        background: #f0f0f0;
    }
    .moodle-btn--primary {
        background: var(--admin-primary, #0f6cbf);
        border-color: var(--admin-primary, #0f6cbf);
        color: #fff;
    }
    .moodle-btn--primary:hover {
        filter: brightness(0.95);
    }
    .moodle-btn--back {
        width: 100%;
        justify-content: flex-start;
        margin-bottom: 14px;
        background: #f5f5f5;
        border: 1px solid #bbb;
        color: #333;
    }
    .moodle-btn--back-inline {
        width: auto;
        margin-bottom: 0;
    }
    .moodle-meet-modal__actions {
        display: flex;
        justify-content: flex-end;
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid #ddd;
        gap: 8px;
        flex-wrap: wrap;
    }
    .moodle-meet-modal__actions--two-btns {
        justify-content: space-between;
        flex-wrap: nowrap;
    }
    .moodle-meet-modal__actions--proceed {
        border-top: none;
        padding-top: 0;
        margin-top: 12px;
        justify-content: flex-end;
    }
    .moodle-meet-form .moodle-fitem {
        display: flex;
        flex-wrap: wrap;
        gap: 8px 16px;
        margin-bottom: 0;
        align-items: flex-start;
        padding: 10px 0;
        border-bottom: 1px solid #eee;
    }
    .moodle-meet-form .moodle-fitem:last-of-type {
        border-bottom: none;
    }
    .moodle-fitem__label {
        flex: 0 0 150px;
        max-width: 100%;
        padding-top: 6px;
    }
    .moodle-fitem__label label {
        font-weight: 600;
        font-size: 0.875rem;
        color: #333;
    }
    .moodle-req {
        color: #ca3120;
        text-decoration: none;
        font-weight: 700;
        border: 0;
    }
    .moodle-fitem__felement {
        flex: 1 1 200px;
        min-width: 0;
    }
    .moodle-textinput {
        width: 100%;
        box-sizing: border-box;
        border: 1px solid color-mix(in srgb, var(--admin-primary, #0f6cbf) 18%, #8f959f);
        border-radius: 4px;
        padding: 6px 8px;
        font-size: 0.875rem;
        color: #333;
        background: #fff;
        font-family: inherit;
    }
    .moodle-textinput:focus {
        border-color: var(--admin-primary, #0f6cbf);
        outline: none;
        box-shadow: 0 0 0 1px color-mix(in srgb, var(--admin-primary, #0f6cbf) 55%, transparent);
    }
    .moodle-textinput--narrow {
        max-width: 160px;
    }
    .moodle-fitem__statictext {
        font-size: 0.8125rem;
        color: #555;
        margin: 0 0 8px;
        line-height: 1.45;
    }
    .moodle-datetime-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px 16px;
        padding: 10px 0 12px;
        border-bottom: 1px solid #eee;
        margin-bottom: 0;
    }
    .moodle-datetime-col__label {
        display: block;
        font-weight: 600;
        font-size: 0.875rem;
        color: #333;
        margin-bottom: 6px;
    }
    @media (max-width: 520px) {
        .moodle-datetime-row {
            grid-template-columns: 1fr;
        }
        .moodle-fitem__label {
            flex-basis: 100%;
        }
    }
    .moodle-alert {
        margin-top: 12px;
        padding: 10px 12px;
        border-radius: 4px;
        font-size: 0.8125rem;
        line-height: 1.45;
        border: 1px solid;
    }
    .moodle-alert--danger {
        background: #f8d7da;
        border-color: #f1aeb5;
        color: #58151c;
    }
    .moodle-alert--success {
        background: #d4edda;
        border-color: #b8dabd;
        color: #155724;
    }

    /* Moodle-style: generic form modals (Quiz / Resource) */
    .lms-modal--moodle .lms-modal-content {
        max-width: 560px;
        border-radius: 12px;
        box-shadow: 0 6px 24px rgba(0, 0, 0, 0.18);
    }
    .lms-modal--moodle .lms-modal-header {
        padding: 14px 18px;
        background: #f5f5f5;
        border-bottom: 1px solid #ddd;
    }
    .lms-modal--moodle .lms-modal-title {
        font-size: 1.125rem;
        font-weight: 700;
        color: #333;
    }
    .lms-modal--moodle .lms-modal-body {
        padding: 16px 18px 18px;
        color: #333;
    }
    .lms-modal--moodle .lms-form-group label {
        font-size: 0.875rem;
        font-weight: 700;
        color: #333;
    }
    .lms-modal--moodle .lms-input,
    .lms-modal--moodle .lms-form-group textarea,
    .lms-modal--moodle .lms-form-group select,
    .lms-modal--moodle .lms-form-group input[type="text"],
    .lms-modal--moodle .lms-form-group input[type="number"],
    .lms-modal--moodle .lms-form-group input[type="datetime-local"] {
        border-radius: 6px;
        padding: 8px 10px;
        border: 1px solid color-mix(in srgb, var(--admin-primary, #0f6cbf) 18%, #8f959f);
    }
    .lms-modal--moodle .lms-input:focus {
        border-color: var(--admin-primary, #0f6cbf);
        box-shadow: 0 0 0 1px color-mix(in srgb, var(--admin-primary, #0f6cbf) 45%, transparent);
    }
    .lms-modal--moodle .lms-btn-primary {
        background: var(--admin-primary, #0f6cbf) !important;
        background-image: none !important;
        border: none !important;
        box-shadow: none !important;
        border-radius: 8px;
        padding: 12px 20px;
    }
    .lms-modal--moodle .lms-btn-primary:hover {
        transform: none !important;
        box-shadow: none !important;
    }
    .lms-modal--moodle .lms-btn-primary svg {
        color: #fff;
    }
    .lms-modal--moodle .lms-type-card {
        border-radius: 10px;
        background: #fff;
        border: 2px solid #e5e7eb;
    }
    .lms-modal--moodle .lms-type-option input:checked + .lms-type-card {
        border-color: var(--admin-primary, #0f6cbf);
        background: color-mix(in srgb, var(--admin-primary, #0f6cbf) 18%, #ffffff);
    }
    .lms-modal--moodle .lms-type-card svg {
        color: #6b7280;
    }
    .lms-modal--moodle .lms-type-option input:checked + .lms-type-card svg {
        color: var(--admin-primary, #0f6cbf);
    }
    .lms-modal--moodle .lms-type-card span {
        color: #374151;
    }
    .lms-modal--moodle .lms-type-option input:checked + .lms-type-card span {
        color: var(--admin-primary, #0f6cbf);
    }

    /* Prevent the "Document" textarea from pushing the submit button off-screen */
    #modal-upload #type-field-doc textarea[name="content"]{
        min-height: 160px;
        max-height: 220px;
        overflow: auto;
        resize: vertical;
    }

    /* Ensure the Add Resource modal remains usable on shorter screens.
    lms-modal-content has `overflow: hidden`, so we make the body scrollable. */
    #modal-upload .lms-modal-content{
        max-height: calc(100vh - 140px);
        display: flex;
        flex-direction: column;
    }
    #modal-upload .lms-modal-body{
        overflow: auto;
        flex: 1 1 auto;
    }
    #modal-create-quiz .lms-modal-content{
        max-width: 620px;
        max-height: calc(100vh - 56px);
        display: flex;
        flex-direction: column;
        transform: translateY(10px) scale(0.985);
        opacity: 0;
        transition: transform .26s cubic-bezier(.2,.8,.2,1), opacity .22s ease;
    }
    #modal-create-quiz.open .lms-modal-content{
        transform: translateY(0) scale(1);
        opacity: 1;
    }
    #modal-create-quiz .lms-modal-header{
        flex: 0 0 auto;
        position: relative;
        z-index: 3;
    }
    .lms-modal-header--quiz{
        background: linear-gradient(135deg, color-mix(in srgb, var(--admin-primary, #0f6cbf) 12%, #f8fbff) 0%, #ffffff 100%);
        border-bottom: 1px solid #dbe7fb;
    }
    .lms-modal-title--quiz{
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .lms-modal-title-icon{
        display: inline-flex;
        width: 26px;
        height: 26px;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        color: var(--admin-primary, #0f6cbf);
        background: color-mix(in srgb, var(--admin-primary, #0f6cbf) 14%, #ffffff);
        box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--admin-primary, #0f6cbf) 20%, #dbe7fb);
        animation: lmsQuizIconPulse 2.8s ease-in-out infinite;
    }
    #modal-create-quiz .lms-quiz-modal-body{
        flex: 1 1 auto;
        overflow-y: auto;
        scrollbar-gutter: stable;
    }
    #modal-create-quiz .lms-modal-close{
        position: relative;
        z-index: 4;
        pointer-events: auto;
    }
    .lms-quiz-tabs{
        display: grid;
        grid-template-columns: 88px repeat(3, minmax(0, 1fr));
        gap: 6px;
        background: #f8fafc;
        border: 1px solid #dbe3f2;
        border-radius: 10px;
        padding: 4px;
        margin-bottom: 12px;
        position: static;
        z-index: 2;
    }
    .lms-quiz-tab{
        border: none;
        border-radius: 8px;
        background: transparent;
        color: #475569;
        font-size: 0.84rem;
        font-weight: 800;
        padding: 8px 10px;
        cursor: pointer;
        transition: background .15s ease, color .15s ease;
    }
    .lms-quiz-tab[data-quiz-back]{
        border: 1px solid #d7e0ef;
        background: #ffffff;
    }
    .lms-quiz-tab:hover{
        background: #eef2ff;
        color: #1e293b;
    }
    .lms-quiz-tab.is-active{
        background: #ffffff;
        color: var(--admin-primary, #0f6cbf);
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
    }
    .lms-quiz-mode-picker{
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
    }
    .lms-quiz-mode-picker__btn{
        display: flex;
        flex-direction: column;
        text-align: left;
        gap: 6px;
        border: 1px solid #dbe3f2;
        border-radius: 12px;
        background: #ffffff;
        color: #1e293b;
        padding: 12px;
        min-height: 110px;
        cursor: pointer;
        transition: border-color .15s ease, box-shadow .15s ease, background .15s ease;
    }
    .lms-quiz-mode-picker__icon{
        display: inline-flex;
        width: 34px;
        height: 34px;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        background: #eff6ff;
        color: #2563eb;
        margin-bottom: 2px;
    }
    .lms-quiz-mode-picker__btn strong{
        font-size: 0.88rem;
    }
    .lms-quiz-mode-picker__btn span{
        font-size: 0.79rem;
        color: #64748b;
        line-height: 1.35;
    }
    .lms-quiz-mode-picker__btn:hover{
        border-color: #93c5fd;
        box-shadow: 0 2px 8px rgba(37, 99, 235, 0.12);
        background: #f8fbff;
    }
    .lms-quiz-panel{ display: none; }
    .lms-quiz-panel.is-active{
        display: block;
        animation: lmsQuizPanelIn .24s ease;
    }
    .lms-quiz-group-card{
        border: 1px solid #e2e8f0;
        background: #fafcff;
        border-radius: 10px;
        padding: 12px;
        margin-bottom: 12px;
    }
    .lms-quiz-group-title{
        display: block;
        font-size: 0.74rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #475569;
        margin-bottom: 10px;
    }
    .lms-quiz-grid-3{
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
    }
    .lms-quiz-chip-row{
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .lms-quiz-chip{
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: 1px solid #d7e0ef;
        border-radius: 999px;
        padding: 6px 10px;
        font-size: 0.8rem;
        font-weight: 600;
        color: #334155;
        background: #f8fbff;
    }
    .lms-quiz-actions{
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 8px;
    }
    .lms-quiz-actions .lms-btn-secondary{
        min-width: 150px;
    }
    .lms-quiz-actions .lms-btn-primary{
        min-width: 164px;
    }
    .lms-quiz-grid-2 {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
    }
    .lms-quiz-grid-2--align-start {
        align-items: start;
    }
    .lms-quiz-form-section {
        border: 1px solid #e2e8f0;
        background: linear-gradient(180deg, #fcfdff 0%, #f8fbff 100%);
        border-radius: 12px;
        padding: 14px;
        margin-bottom: 14px;
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.9);
    }
    .lms-quiz-form-section__title {
        display: block;
        align-items: center;
        font-size: 0.74rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #475569;
        margin-bottom: 10px;
    }
    .lms-quiz-form-section .lms-form-group{
        transition: transform .16s ease, box-shadow .16s ease, background .16s ease;
        border-radius: 10px;
        padding: 6px 8px;
        margin-inline: -8px;
    }
    .lms-quiz-form-section .lms-form-group:focus-within{
        background: #f8fbff;
        box-shadow: 0 0 0 1px color-mix(in srgb, var(--admin-primary, #0f6cbf) 25%, #dbeafe);
        transform: translateY(-1px);
    }
    .lms-quiz-form-section__desc {
        margin: -4px 0 12px;
        font-size: 0.78rem;
        color: #64748b;
        line-height: 1.4;
    }
    .lms-quiz-inline-option {
        margin-top: 2px;
    }
    .lms-quiz-advanced {
        margin-top: 8px;
        border: 1px dashed #cbd5e1;
        border-radius: 10px;
        background: #fff;
    }
    .lms-quiz-advanced > summary {
        list-style: none;
        cursor: pointer;
        font-size: 0.8rem;
        font-weight: 800;
        color: #334155;
        padding: 10px 12px;
    }
    .lms-quiz-advanced > summary::-webkit-details-marker {
        display: none;
    }
    .lms-quiz-advanced__content {
        border-top: 1px solid #e2e8f0;
        padding: 10px 12px 12px;
    }
    .lms-quiz-toggle {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        font-size: 0.8rem;
        color: #334155;
        font-weight: 600;
    }
    .lms-quiz-toggle input[type="checkbox"] {
        width: 15px;
        height: 15px;
        margin: 0;
    }
    .lms-quiz-form-section .lms-form-group {
        margin-bottom: 12px;
    }
    .lms-quiz-form-section .lms-form-group:last-child {
        margin-bottom: 0;
    }
    .lms-quiz-form-section--details {
        border-color: #dbe7fb;
    }
    .lms-quiz-form-section--ai {
        border-color: #d7e9f7;
        background: linear-gradient(180deg, #fafdff 0%, #f5faff 100%);
    }
    .lms-quiz-submit-btn {
        width: 100%;
        margin-top: 4px;
        transition: transform .16s ease, box-shadow .16s ease;
    }
    .lms-quiz-submit-btn:hover{
        transform: translateY(-1px);
        box-shadow: 0 10px 20px color-mix(in srgb, var(--admin-primary, #0f6cbf) 30%, transparent);
    }
    @keyframes lmsQuizPanelIn{
        from { opacity: 0; transform: translateY(8px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes lmsQuizIconPulse{
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.06); }
    }
    @media (prefers-reduced-motion: reduce){
        #modal-create-quiz .lms-modal-content,
        .lms-quiz-panel.is-active,
        .lms-modal-title-icon,
        .lms-quiz-submit-btn,
        .lms-quiz-form-section .lms-form-group{
            animation: none !important;
            transition: none !important;
            transform: none !important;
        }
    }
    @media (max-width: 780px){
        #modal-create-quiz .lms-modal-content{
            max-height: calc(100vh - 36px);
        }
        .lms-quiz-grid-2,
        .lms-quiz-grid-3{
            grid-template-columns: 1fr;
        }
        .lms-quiz-mode-picker{
            grid-template-columns: 1fr;
        }
        .lms-quiz-tabs{
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .lms-quiz-actions{
            flex-direction: column;
        }
        .lms-quiz-actions .lms-btn-secondary,
        .lms-quiz-actions .lms-btn-primary{
            width: 100%;
            min-width: 0;
        }
    }
    .lms-form-group--resource-type {
        margin-bottom: 4px;
    }
    .lms-form-group--flush {
        margin-bottom: 0;
    }
    #modal-upload .lms-upload-screen {
        display: none;
    }
    #modal-upload .lms-upload-screen.is-active {
        display: block;
    }
    #modal-upload .lms-upload-form > .lms-upload-flow-step + .lms-upload-flow-step {
        margin-top: 18px;
        padding-top: 16px;
        border-top: 1px solid #e8eef7;
    }
    .lms-upload-screen-actions {
        margin-top: 16px;
    }
    .lms-upload-screen-actions--split {
        display: flex;
        gap: 10px;
    }
    .lms-upload-screen-actions--split .lms-btn-secondary {
        flex: 0 0 auto;
        min-width: 96px;
    }
    .lms-upload-screen-actions--split .lms-btn-primary {
        flex: 1 1 auto;
    }
    .lms-btn-secondary {
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        border-radius: 8px;
        padding: 12px 14px;
        font-size: 0.82rem;
        font-weight: 700;
        cursor: pointer;
    }
    .lms-btn-secondary:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }
    .lms-quiz-create-mode-switch {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        margin-bottom: 14px;
    }
    .lms-quiz-create-mode-btn {
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        border-radius: 10px;
        padding: 9px 12px;
        font-size: 0.8rem;
        font-weight: 700;
        cursor: pointer;
    }
    .lms-quiz-create-mode-btn.is-active {
        border-color: var(--admin-primary, #4C97FF);
        background: color-mix(in srgb, var(--admin-primary, #4C97FF) 10%, #f8fafc);
        color: var(--admin-primary, #2563eb);
    }
    .lms-quiz-create-panel { display: none; }
    .lms-quiz-create-panel.is-active { display: block; }
    .lms-ai-quiz-checkboxes {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 6px;
        font-size: 0.82rem;
        color: #334155;
    }
    .lms-ai-quiz-checkboxes__item {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border: 1px solid #dbe5f3;
        border-radius: 10px;
        padding: 8px 10px;
        background: #fff;
        font-weight: 600;
    }
    .lms-ai-quiz-checkboxes input { margin: 0; }
    .lms-ai-quiz-actions {
        display: flex;
        gap: 8px;
        margin-top: 10px;
    }
    .lms-ai-quiz-actions--split .lms-btn-secondary {
        flex: 0 0 auto;
    }
    .lms-ai-quiz-actions .lms-btn-primary {
        width: 100%;
        flex: 1 1 auto;
    }
    .lms-ai-source-picker .lms-quiz-mode-picker__btn.is-active{
        border-color: var(--admin-primary, #0f6cbf);
        box-shadow: 0 0 0 2px color-mix(in srgb, var(--admin-primary, #0f6cbf) 16%, #ffffff);
        background: color-mix(in srgb, var(--admin-primary, #0f6cbf) 7%, #ffffff);
    }
    .lms-ai-screen {
        display: none;
    }
    .lms-ai-screen.is-active {
        display: block;
    }
    .lms-ai-preview-wrap {
        margin-top: 14px;
        border-top: 1px solid #d7e3f4;
        padding-top: 14px;
    }
    .lms-ai-preview-wrap .lms-upload-section-label {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #0369a1;
    }
    .lms-ai-preview-list {
        max-height: 260px;
        overflow: auto;
        border: 1px solid #dbe7f6;
        border-radius: 10px;
        padding: 10px;
        background: #f8fbff;
    }
    .lms-ai-preview-item {
        padding: 10px 12px;
        border-radius: 8px;
        background: #fff;
        border: 1px solid #dde8f8;
        margin-bottom: 10px;
    }
    .lms-ai-preview-item:last-child { margin-bottom: 0; }
    .lms-ai-preview-item__meta {
        font-size: 0.72rem;
        color: #64748b;
        margin-bottom: 4px;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        font-weight: 700;
    }
    .lms-ai-preview-item__text {
        font-size: 0.82rem;
        color: #0f172a;
        margin-bottom: 8px;
    }
    .lms-ai-preview-item__choices {
        margin: 0;
        padding: 0;
        list-style: none;
        display: grid;
        gap: 6px;
    }
    .lms-ai-preview-item__choices li {
        padding: 6px 8px;
        border-radius: 8px;
        background: #f8fafc;
        font-size: 0.78rem;
        color: #334155;
        border: 1px solid #e2e8f0;
    }
    .lms-ai-preview-item__choices li.is-correct {
        border-color: #86efac;
        background: #f0fdf4;
        color: #166534;
    }
    .lms-ai-preview-item__answer {
        margin-top: 6px;
        font-size: 0.76rem;
        color: #065f46;
        font-weight: 700;
    }
    .lms-modal--quiz-manage .lms-modal-content {
        max-height: calc(100vh - 48px);
        display: flex;
        flex-direction: column;
        width: 100%;
    }
    .lms-modal--quiz-manage .lms-modal-body {
        flex: 1 1 auto;
        overflow-y: auto;
        padding-top: 4px;
    }
    .lms-modal-header--qm {
        align-items: flex-start;
    }
    .lms-modal-header--qm .lms-modal-title {
        margin-bottom: 0;
        font-size: 1.15rem;
        letter-spacing: -0.02em;
    }
    .lms-modal-subtitle {
        margin: 6px 0 0;
        font-size: 0.86rem;
        font-weight: 500;
        color: #64748b;
        line-height: 1.35;
    }
    .lms-modal-subtitle__name {
        font-weight: 700;
        color: #0f172a;
    }
    .qm-manage-lead {
        margin: 0 0 18px;
        padding: 10px 14px;
        border-radius: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        font-size: 0.8rem;
        color: #475569;
        line-height: 1.45;
    }
    .qm-manage-layout {
        display: grid;
        grid-template-columns: minmax(268px, 340px) minmax(0, 1fr);
        gap: 20px;
        align-items: stretch;
    }
    @media (max-width: 880px) {
        .qm-manage-layout {
            grid-template-columns: 1fr;
        }
        .qm-manage-sidebar {
            max-height: 280px !important;
        }
    }
    .qm-manage-sidebar {
        display: flex;
        flex-direction: column;
        background: linear-gradient(165deg, #fafbfc 0%, #f1f5f9 100%);
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 14px 14px 12px;
        max-height: min(440px, 54vh);
        min-height: 220px;
        box-shadow: inset 0 1px 0 rgba(255,255,255,.8);
    }
    .qm-manage-sidebar__header {
        flex-shrink: 0;
        margin-bottom: 10px;
    }
    .qm-manage-sidebar__title-row {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .qm-manage-sidebar__icon {
        display: flex;
        color: #64748b;
        flex-shrink: 0;
    }
    .qm-manage-sidebar__title {
        margin: 0;
        flex: 1;
        min-width: 0;
        font-size: 0.82rem;
        font-weight: 800;
        letter-spacing: -0.01em;
        color: #0f172a;
    }
    .qm-manage-sidebar .qm-existing-count {
        flex-shrink: 0;
    }
    .qm-manage-sidebar .lms-quiz-manage-top {
        margin: 10px 0 0;
        justify-content: flex-start;
        margin-bottom: 0;
    }
    .qm-manage-sidebar__hint {
        margin: 10px 0 0;
        font-size: 0.68rem;
        color: #94a3b8;
        line-height: 1.4;
    }
    .qm-manage-editor {
        min-width: 0;
        display: flex;
        flex-direction: column;
    }
    .lms-quiz-manage-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 10px;
    }
    .lms-quiz-manage-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border-radius: 999px;
        border: 1px solid #c7d2fe;
        background: #eef2ff;
        color: #3730a3;
        font-size: 0.68rem;
        font-weight: 800;
        padding: 5px 10px;
    }
    .qm-existing-count {
        background: #fff;
        border: 1px solid #e2e8f0;
        color: #334155;
        font-size: 0.72rem;
        font-weight: 800;
        padding: 3px 10px;
        border-radius: 99px;
        min-width: 26px;
        text-align: center;
        box-shadow: 0 1px 0 rgba(0,0,0,.04);
    }
    .qm-existing-list {
        flex: 1 1 auto;
        overflow-y: auto;
        overflow-x: hidden;
        display: flex;
        flex-direction: column;
        gap: 8px;
        padding-right: 4px;
        scrollbar-gutter: stable;
    }
    .qm-existing-list::-webkit-scrollbar {
        width: 6px;
    }
    .qm-existing-list::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 99px;
    }
    .qm-empty-state {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 8px 4px 4px;
        min-height: 140px;
    }
    .qm-empty-state__inner {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 6px;
        max-width: 220px;
    }
    .qm-empty-state__inner strong {
        font-size: 0.82rem;
        font-weight: 700;
        color: #475569;
    }
    .qm-empty-state__inner span {
        font-size: 0.75rem;
        color: #94a3b8;
        line-height: 1.4;
    }

    /* ── Question card ── */
    .qm-q-card {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #fff;
        padding: 12px 12px 12px 14px;
        position: relative;
        transition: box-shadow 0.18s ease, border-color 0.18s ease, transform 0.15s ease;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }
    .qm-q-card::before {
        content: '';
        position: absolute;
        left: 0;
        top: 12px;
        bottom: 12px;
        width: 4px;
        border-radius: 0 6px 6px 0;
        background: #cbd5e1;
    }
    .qm-q-card[data-qtype="multiple_choice"]::before { background: linear-gradient(180deg, #3b82f6, #2563eb); }
    .qm-q-card[data-qtype="essay"]::before { background: linear-gradient(180deg, #a855f7, #7c3aed); }
    .qm-q-card[data-qtype="true_false"]::before { background: linear-gradient(180deg, #f59e0b, #d97706); }
    .qm-q-card[data-qtype="fill_blank"]::before { background: linear-gradient(180deg, #14b8a6, #0d9488); }
    .qm-q-card[data-qtype="matching"]::before { background: linear-gradient(180deg, #6366f1, #4f46e5); }
    .qm-q-card[data-qtype="file_response"]::before { background: linear-gradient(180deg, #64748b, #475569); }
    .qm-q-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.08);
    }
    .qm-q-card__top {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 6px;
    }
    .qm-q-card__number {
        background: #f1f5f9;
        color: #475569;
        font-size: 0.68rem;
        font-weight: 800;
        min-width: 22px;
        height: 22px;
        border-radius: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .qm-q-card__badge {
        font-size: 0.62rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        padding: 3px 8px;
        border-radius: 6px;
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
    }
    .qm-q-card__badge--essay {
        background: #faf5ff;
        color: #7c3aed;
        border-color: #e9d5ff;
    }
    .qm-q-card[data-qtype="true_false"] .qm-q-card__badge:not(.qm-q-card__badge--essay) {
        background: #fffbeb;
        color: #b45309;
        border-color: #fcd34d;
    }
    .qm-q-card[data-qtype="matching"] .qm-q-card__badge:not(.qm-q-card__badge--essay) {
        background: #eef2ff;
        color: #4338ca;
        border-color: #c7d2fe;
    }
    .qm-q-card[data-qtype="fill_blank"] .qm-q-card__badge:not(.qm-q-card__badge--essay) {
        background: #f0fdfa;
        color: #0f766e;
        border-color: #99f6e4;
    }
    .qm-q-card[data-qtype="file_response"] .qm-q-card__badge:not(.qm-q-card__badge--essay) {
        background: #f8fafc;
        color: #475569;
        border-color: #e2e8f0;
    }
    .qm-q-card__pts {
        font-size: 0.68rem;
        color: #64748b;
        font-weight: 600;
        margin-left: auto;
    }
    .qm-q-card__edit {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        cursor: pointer;
        padding: 7px;
        color: #4f46e5;
        display: flex;
        align-items: center;
        flex-shrink: 0;
        transition: background 0.15s, border-color 0.15s, box-shadow 0.15s;
    }
    .qm-q-card__edit:hover {
        background: #eef2ff;
        border-color: #a5b4fc;
        color: #4338ca;
        box-shadow: 0 1px 3px rgba(79, 70, 229, 0.12);
    }
    .qm-q-card__delete {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        cursor: pointer;
        padding: 7px;
        color: #94a3b8;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.15s;
        flex-shrink: 0;
    }
    .qm-q-card__delete:hover {
        color: #dc2626;
        background: #fef2f2;
        border-color: #fecaca;
    }
    .qm-q-card__text {
        font-size: 0.84rem;
        color: #1e293b;
        line-height: 1.48;
        margin-bottom: 6px;
        font-weight: 500;
    }
    .qm-q-card__choices {
        list-style: none;
        margin: 6px 0 0;
        padding: 0;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 4px;
    }
    .qm-q-card__choice {
        display: flex;
        align-items: center;
        gap: 6px;
        border: 1px solid #e2e8f0;
        border-radius: 7px;
        background: #f8fafc;
        padding: 4px 8px;
        font-size: 0.75rem;
        color: #334155;
    }
    .qm-q-card__choice--correct {
        border-color: #86efac;
        background: #f0fdf4;
        color: #166534;
    }
    .qm-q-card__choice-mark {
        width: 14px;
        height: 14px;
        border-radius: 50%;
        border: 2px solid #cbd5e1;
        flex-shrink: 0;
    }
    .qm-q-card__choice--correct .qm-q-card__choice-mark {
        border-color: #22c55e;
        background: #22c55e;
        box-shadow: inset 0 0 0 2px #fff;
    }
    .qm-q-card__matching {
        list-style: none;
        margin: 8px 0 0;
        padding: 0;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .qm-q-card__match-pair {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px 10px;
        font-size: 0.74rem;
        color: #334155;
        padding: 6px 10px;
        border-radius: 8px;
        border: 1px solid #dbeafe;
        background: #f8fafc;
    }
    .qm-q-card__match-left {
        font-weight: 600;
        color: #0f172a;
        max-width: 46%;
    }
    .qm-q-card__match-arrow {
        color: #94a3b8;
        flex-shrink: 0;
    }
    .qm-q-card__match-right {
        color: #166534;
        font-weight: 600;
        border-left: 2px solid #86efac;
        padding-left: 8px;
        flex: 1;
        min-width: 120px;
    }
    .qm-q-card__fill-key {
        margin-top: 8px;
        padding: 8px 10px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #fafafa;
    }
    .qm-q-card__fill-key-label {
        display: block;
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: #64748b;
        margin-bottom: 6px;
    }
    .qm-q-card__fill-list {
        margin: 0;
        padding-left: 1.1rem;
        font-size: 0.74rem;
        color: #334155;
        line-height: 1.4;
    }

    .qm-edit-banner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        padding: 11px 14px;
        margin-bottom: 14px;
        border-radius: 11px;
        border: 1px solid #c7d2fe;
        background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%);
        font-size: 0.78rem;
        font-weight: 700;
        color: #3730a3;
    }
    .qm-btn--ghost-sm {
        padding: 6px 12px;
        border-radius: 8px;
        border: 1px solid #a5b4fc;
        background: #fff;
        color: #4338ca;
        font-size: 0.76rem;
        font-weight: 700;
        cursor: pointer;
    }
    .qm-btn--ghost-sm:hover {
        background: #fafafa;
    }
    .qm-edit-media-extras {
        margin-top: 10px;
        padding-top: 8px;
        border-top: 1px dashed #e2e8f0;
    }
    .qm-checkbox-row {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        font-size: 0.76rem;
        color: #475569;
        margin-bottom: 6px;
        cursor: pointer;
    }
    .qm-checkbox-row input { margin-top: 2px; }

    /* ── Add question form ── */
    .qm-form-section {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background: #fff;
        padding: 16px 18px 18px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
    }
    .qm-form-section-label {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.88rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        color: #0f172a;
        margin: 0 0 14px;
        padding-bottom: 12px;
        border-bottom: 1px solid #f1f5f9;
    }
    .qm-form-section-label svg {
        flex-shrink: 0;
        color: #64748b;
        opacity: 0.9;
    }
    .qm-label {
        display: block;
        font-size: 0.78rem;
        font-weight: 600;
        color: #334155;
        margin-bottom: 4px;
    }
    .qm-hint {
        font-size: 0.72rem;
        color: #94a3b8;
        margin: 0 0 8px;
    }
    .qm-form-row--2col {
        display: grid;
        grid-template-columns: 1fr auto;
        gap: 12px;
        align-items: end;
    }
    .qm-choice-row {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 8px;
    }
    .qm-choice-radio {
        position: relative;
        display: flex;
        align-items: center;
        cursor: pointer;
    }
    .qm-choice-radio input[type="radio"] {
        position: absolute;
        opacity: 0;
        width: 0;
        height: 0;
    }
    .qm-choice-radio__mark {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        border: 2px solid #cbd5e1;
        transition: all 0.15s;
        flex-shrink: 0;
    }
    .qm-choice-radio input[type="radio"]:checked + .qm-choice-radio__mark {
        border-color: #22c55e;
        background: #22c55e;
        box-shadow: inset 0 0 0 3px #fff;
    }
    .qm-choice-input {
        flex: 1;
    }

    .qm-ai-assist {
        margin: 10px 0 14px;
        padding: 10px 12px;
        border-radius: 12px;
        border: 1px dashed #c7d2fe;
        background: linear-gradient(135deg, #f8fafc 0%, #eef2ff 100%);
    }
    .qm-ai-assist__toggle {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 12px;
        border-radius: 10px;
        border: 1px solid #a5b4fc;
        background: #fff;
        color: #3730a3;
        font-size: 0.78rem;
        font-weight: 700;
        cursor: pointer;
        transition: background 0.15s, border-color 0.15s;
    }
    .qm-ai-assist__toggle:hover {
        background: #eef2ff;
        border-color: #818cf8;
    }
    .qm-ai-assist__panel {
        margin-top: 12px;
        padding-top: 4px;
    }
    .qm-ai-assist__intro {
        font-size: 0.72rem;
        color: #64748b;
        margin: 0 0 8px;
        line-height: 1.45;
    }
    .qm-ai-assist__chips {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 10px;
    }
    .qm-ai-chip {
        padding: 6px 12px;
        border-radius: 999px;
        border: 1px solid #818cf8;
        background: #fff;
        color: #4338ca;
        font-size: 0.72rem;
        font-weight: 600;
        cursor: pointer;
        transition: opacity 0.15s, background 0.15s;
    }
    .qm-ai-chip:hover:not(:disabled) {
        background: #eef2ff;
    }
    .qm-ai-chip:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }
    .qm-ai-chip--ghost {
        border-style: dashed;
        color: #475569;
        border-color: #94a3b8;
    }
    .qm-ai-assist__status {
        margin-top: 10px;
        font-size: 0.72rem;
        color: #475569;
        line-height: 1.45;
        padding: 8px 10px;
        border-radius: 8px;
        background: #fff;
        border: 1px solid #e2e8f0;
    }

    /* Matching pair builder */
    .qm-matching-builder {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: linear-gradient(180deg, #fafbff 0%, #ffffff 48px);
        padding: 12px 12px 10px;
    }
    .qm-matching-builder__toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 10px;
    }
    .qm-matching-builder__title {
        font-size: 0.78rem;
        font-weight: 700;
        color: #0f172a;
    }
    .qm-matching-builder__add {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 8px;
        border: 1px solid #c7d8f0;
        background: #fff;
        color: #1d4ed8;
        font-size: 0.76rem;
        font-weight: 700;
        cursor: pointer;
        transition: background 0.15s, border-color 0.15s;
    }
    .qm-matching-builder__add:hover {
        background: #eff6ff;
        border-color: #93c5fd;
    }
    .qm-matching-builder__legend {
        display: grid;
        grid-template-columns: 1fr 28px 1fr 40px;
        gap: 8px;
        align-items: center;
        padding: 4px 4px 6px;
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #94a3b8;
    }
    .qm-matching-builder__rows {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .qm-matching-row {
        display: grid;
        grid-template-columns: 1fr 28px 1fr 40px;
        gap: 8px;
        align-items: center;
        padding: 8px 10px;
        border-radius: 10px;
        border: 1px solid #e8eef5;
        background: #fff;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }
    .qm-matching-row:focus-within {
        border-color: #bfdbfe;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.12);
    }
    .qm-matching-row__left,
    .qm-matching-row__right {
        font-size: 0.84rem;
        padding: 10px 12px;
        border-radius: 8px;
        margin: 0;
    }
    .qm-matching-row__arrow {
        text-align: center;
        color: #cbd5e1;
        font-size: 1rem;
        font-weight: 700;
        user-select: none;
    }
    .qm-matching-row__remove {
        width: 36px;
        height: 36px;
        margin: 0 auto;
        border-radius: 8px;
        border: 1px solid #fecaca;
        background: #fff;
        color: #dc2626;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: background 0.15s;
    }
    .qm-matching-row__remove:hover:not(:disabled) {
        background: #fef2f2;
    }
    .qm-matching-row__remove:disabled {
        opacity: 0.35;
        cursor: not-allowed;
    }
    .qm-matching-builder__hint {
        margin-top: 10px;
        margin-bottom: 0;
    }
    .qm-matching-sync {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border: 0;
    }

    .qm-form-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 18px;
        padding-top: 16px;
        border-top: 1px solid #f1f5f9;
        justify-content: flex-end;
    }
    .qm-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 18px;
        border-radius: 10px;
        font-size: 0.82rem;
        font-weight: 700;
        border: none;
        cursor: pointer;
        transition: background 0.15s, transform 0.12s ease, box-shadow 0.15s;
    }
    .qm-btn--primary {
        background: #10b981;
        color: #fff;
    }
    .qm-btn--primary:hover {
        background: #059669;
    }
    .qm-btn--secondary {
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #e2e8f0;
    }
    .qm-btn--secondary:hover {
        background: #e2e8f0;
    }
    .lms-ai-quiz-error {
        margin-top: 8px;
        border: 1px solid #fecaca;
        background: #fef2f2;
        color: #b91c1c;
        border-radius: 8px;
        padding: 8px 10px;
        font-size: 0.78rem;
    }
    @media (max-width: 680px) {
        #modal-create-quiz .lms-modal-content {
            width: 94%;
            max-height: calc(100vh - 24px);
        }
        .lms-quiz-grid-2 {
            grid-template-columns: 1fr;
        }
        .lms-ai-quiz-checkboxes {
            grid-template-columns: 1fr;
        }
        .lms-ai-quiz-actions--split {
            flex-direction: column;
        }
        .lms-ai-quiz-actions--split .lms-btn-secondary,
        .lms-ai-quiz-actions--split .lms-btn-primary {
            width: 100%;
        }
    }
    .lms-upload-flow-step__head {
        display: flex;
        gap: 12px;
        align-items: flex-start;
        margin-bottom: 12px;
    }
    .lms-upload-flow-step__num {
        flex-shrink: 0;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        font-weight: 800;
        background: color-mix(in srgb, var(--admin-primary, #4C97FF) 14%, #f1f5f9);
        color: var(--admin-primary, #2563eb);
    }
    .lms-modal--moodle .lms-upload-flow-step__num {
        background: color-mix(in srgb, var(--admin-primary, #0f6cbf) 16%, #f1f5f9);
        color: var(--admin-primary, #0f6cbf);
    }
    .lms-upload-flow-step__sub {
        margin: 4px 0 0;
        font-size: 0.82rem;
        color: #64748b;
        line-height: 1.35;
    }
    .lms-upload-flow-step__sub--tight {
        margin-bottom: 10px;
    }
    .lms-upload-flow-step--shortcuts .lms-upload-section-label {
        margin-bottom: 4px;
    }
    .lms-upload-flow-step--content .lms-type-field {
        margin-top: 0;
    }
    .lms-upload-section-label {
        display: block;
        font-size: 0.78rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #64748b;
        margin-bottom: 8px;
    }
    .lms-upload-quick-actions {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
        margin: 0;
    }
    .lms-upload-quick-action {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 10px 8px;
        border: 1px solid #d9e2f5;
        background: #f8fbff;
        color: #1e293b;
        border-radius: 12px;
        min-height: 72px;
        font-size: 0.78rem;
        font-weight: 700;
        line-height: 1.2;
        text-align: center;
        cursor: pointer;
        transition: border-color 0.18s ease, background 0.18s ease, color 0.18s ease, box-shadow 0.18s ease;
    }
    .lms-upload-quick-action__icon {
        display: flex;
        align-items: center;
        justify-content: center;
        color: #64748b;
        flex-shrink: 0;
    }
    .lms-upload-quick-action__text {
        display: block;
        max-width: 100%;
    }
    .lms-upload-quick-action:hover {
        border-color: #93c5fd;
        background: #eff6ff;
    }
    .lms-upload-quick-action:hover .lms-upload-quick-action__icon {
        color: #2563eb;
    }
    /* Image-only file picker: secondary to Resource Type — dashed border, not a second “selected” tile */
    .lms-upload-quick-action--image-mode {
        border-style: dashed;
        border-color: color-mix(in srgb, var(--admin-primary, #4C97FF) 52%, #93c5fd);
        background: color-mix(in srgb, var(--admin-primary, #4C97FF) 9%, #f8fbff);
        color: #0f172a;
        box-shadow: 0 0 0 1px color-mix(in srgb, var(--admin-primary, #4C97FF) 18%, transparent);
    }
    .lms-upload-quick-action--image-mode .lms-upload-quick-action__icon {
        color: var(--admin-primary, #2563eb);
    }
    .lms-modal--moodle .lms-upload-quick-action--image-mode {
        border-color: color-mix(in srgb, var(--admin-primary, #0f6cbf) 50%, #93c5fd);
        background: color-mix(in srgb, var(--admin-primary, #0f6cbf) 11%, #ffffff);
        box-shadow: 0 0 0 1px color-mix(in srgb, var(--admin-primary, #0f6cbf) 22%, transparent);
    }
    .lms-modal--moodle .lms-upload-quick-action--image-mode .lms-upload-quick-action__icon {
        color: var(--admin-primary, #0f6cbf);
    }
    .lms-upload-quick-action--image-mode:hover {
        border-style: dashed;
        border-color: color-mix(in srgb, var(--admin-primary, #4C97FF) 62%, #93c5fd);
        background: color-mix(in srgb, var(--admin-primary, #4C97FF) 14%, #eff6ff);
    }
    .lms-modal--moodle .lms-upload-quick-action--image-mode:hover {
        border-style: dashed;
        border-color: color-mix(in srgb, var(--admin-primary, #0f6cbf) 58%, #93c5fd);
        background: color-mix(in srgb, var(--admin-primary, #0f6cbf) 16%, #ffffff);
    }
    @media (max-width: 700px) {
        .lms-upload-quick-actions {
            grid-template-columns: 1fr;
        }
    }

    .lms-input {
        width: 100%; padding: 10px 12px;
        border: 1px solid color-mix(in srgb, var(--admin-primary, #4C97FF) 14%, #e2e8f0); border-radius: 10px;
        font-size: 0.875rem; color: #0f172a;
        background: #fff;
        outline: none;
    }
    .lms-input:focus {
        border-color: var(--admin-primary, #4C97FF);
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--admin-primary, #4C97FF) 22%, transparent);
    }
    .lms-input-hint { font-size: 0.75rem; color: #94a3b8; margin-top: 4px; }

    .lms-type-selector {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
        margin-bottom: 8px;
    }
    .lms-type-option { cursor: pointer; }
    .lms-type-option input { display: none; }
    .lms-type-card {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 12px;
        border: 2px solid #f1f5f9;
        border-radius: 12px;
        background: #f8fafc;
        transition: all 0.2s;
        text-align: center;
    }
    .lms-type-card svg { color: #94a3b8; }
    .lms-type-card span { font-size: 0.75rem; font-weight: 700; color: #64748b; }

    .lms-type-option input:checked + .lms-type-card {
        border-color: #4C97FF;
        background: #eff6ff;
    }
    .lms-type-option input:checked + .lms-type-card svg { color: #4C97FF; }
    .lms-type-option input:checked + .lms-type-card span { color: #1d4ed8; }

    .lms-resource-preview {
        margin-top: 12px;
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
    }
    .lms-resource-preview.image img {
        display: block;
        max-width: 100%;
        height: auto;
        max-height: 300px;
        margin: 0 auto;
    }
    .lms-resource-preview.video video {
        display: block;
        width: 100%;
        max-height: 300px;
        background: #000;
    }
    .lms-resource-preview.doc {
        padding: 16px;
        font-size: 0.95rem;
        line-height: 1.6;
        color: #334155;
        background: #fff;
        max-height: 300px;
        overflow-y: auto;
    }
    .lms-resource-preview.pdf iframe {
        display: block;
        border: none;
    }

    /* Progress Bar */
    .lms-progress-bg {
        width: 100%;
        height: 10px;
        background: #f1f5f9;
        border-radius: 5px;
        overflow: hidden;
    }
    .lms-progress-fill {
        width: 0%;
        height: 100%;
        background: linear-gradient(90deg, #4C97FF 0%, #2563eb 100%);
        border-radius: 5px;
        transition: width 0.2s ease;
    }
    #lms-docx-preview-container .docx-wrapper {
        background: #525659 !important;
        padding: 20px !important;
    }
    #lms-docx-preview-container .docx-wrapper > section.docx {
        background: #fff !important;
        box-shadow: 0 4px 20px rgba(0,0,0,0.3) !important;
        margin: 0 auto 20px auto !important;
        padding: 60px 50px !important;
        max-width: 816px !important;
    }
    </style>
    @endpush

    @push('scripts')
    <script src="https://unpkg.com/jszip@3.10.1/dist/jszip.min.js"></script>
    <script src="https://unpkg.com/docx-preview@0.3.3/dist/docx-preview.min.js"></script>
    <script>
        (function () {
            let pendingConfirmForm = null;

            const sections = document.querySelectorAll('.mdl-section');
            sections.forEach((s) => {
                const btn = s.querySelector('[data-accordion-btn]');
                if (!btn) return;
                btn.addEventListener('click', () => {
                    s.classList.toggle('open');
                });
            });

            // ── Section reorder (drag & drop) ─────────────────────────────────────
            const lessonsReorderContainer = document.getElementById('lms-lessons-reorder-container');
            const reorderBar = document.getElementById('lms-section-reorder-bar');
            const applyOrderBtn = document.getElementById('lms-apply-section-order');
            const reorderEndpoint = "{{ url('/tenant/lms/classes/' . $classGroup->id . '/' . $subject->id . '/lessons/reorder') }}";
            const lmsReorderCsrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

            if (lessonsReorderContainer && reorderBar && applyOrderBtn && reorderEndpoint) {
                let draggedSection = null;
                let dirty = false;

                const getLessonIdsInDomOrder = () => (
                    Array.from(lessonsReorderContainer.querySelectorAll('[data-draggable-lesson="1"]'))
                        .map(el => parseInt(el.getAttribute('data-lesson-id') || '0', 10))
                        .filter(Boolean)
                );

                const sectionEls = Array.from(lessonsReorderContainer.querySelectorAll('[data-draggable-lesson="1"]'));

                const clearDropTargets = () => {
                    sectionEls.forEach((el) => el.classList.remove('lms-section--drop-target'));
                };

                // Add drag listeners to handles
                lessonsReorderContainer.querySelectorAll('[data-drag-lesson-handle]').forEach((handle) => {
                    handle.addEventListener('dragstart', (e) => {
                        draggedSection = handle.closest('[data-draggable-lesson="1"]');
                        if (!draggedSection) return;
                        draggedSection.classList.add('lms-section--dragging');
                        clearDropTargets();
                        dirty = true;
                        reorderBar.style.display = 'flex';
                        e.dataTransfer.effectAllowed = 'move';
                        e.dataTransfer.setData('text/plain', String(draggedSection.dataset.lessonId || ''));
                    });

                    handle.addEventListener('dragend', () => {
                        if (draggedSection) draggedSection.classList.remove('lms-section--dragging');
                        draggedSection = null;
                        clearDropTargets();
                    });
                });

                // Dragover + drop on each section
                sectionEls.forEach((targetSection) => {
                    targetSection.addEventListener('dragover', (e) => {
                        if (!draggedSection) return;
                        if (targetSection === draggedSection) return;
                        e.preventDefault();
                        clearDropTargets();
                        targetSection.classList.add('lms-section--drop-target');
                    });

                    targetSection.addEventListener('drop', (e) => {
                        if (!draggedSection) return;
                        e.preventDefault();
                        clearDropTargets();

                        if (targetSection === draggedSection) return;

                        const rect = targetSection.getBoundingClientRect();
                        const moveAfter = (e.clientY - rect.top) > (rect.height / 2);

                        if (moveAfter && targetSection.nextSibling) {
                            lessonsReorderContainer.insertBefore(draggedSection, targetSection.nextSibling);
                        } else {
                            lessonsReorderContainer.insertBefore(draggedSection, targetSection);
                        }

                        dirty = true;
                        reorderBar.style.display = 'flex';
                    });
                });

                applyOrderBtn.addEventListener('click', async () => {
                    if (!dirty) return;
                    const lessonIds = getLessonIdsInDomOrder();
                    if (lessonIds.length < 1) return;

                    applyOrderBtn.disabled = true;
                    const originalText = applyOrderBtn.textContent;
                    applyOrderBtn.textContent = 'Applying...';

                    try {
                        const res = await fetch(reorderEndpoint, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': lmsReorderCsrfToken,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({ lesson_ids: lessonIds }),
                        });

                        window.location.reload();
                        // If reload doesn't happen (cached), fall back to original endpoint
                        if (!res) {
                            window.location.href = reorderEndpoint;
                        }
                    } catch (err) {
                        console.error(err);
                        alert('Failed to save section order.');
                    } finally {
                        applyOrderBtn.disabled = false;
                        applyOrderBtn.textContent = originalText;
                    }
                });
            }

            const activityDropdown = document.querySelector('[data-activity-dropdown]');
            const activityTrigger = document.querySelector('[data-activity-trigger]');
            if (activityDropdown && activityTrigger) {
                activityTrigger.addEventListener('click', (e) => {
                    e.stopPropagation();
                    activityDropdown.classList.toggle('open');
                });
                document.addEventListener('click', (e) => {
                    if (!activityDropdown.contains(e.target)) {
                        activityDropdown.classList.remove('open');
                    }
                });
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape') {
                        activityDropdown.classList.remove('open');
                    }
                });
            }

            const lmsUploadFormEl = document.getElementById('lms-modal-upload-form');
            const lmsUploadFileInputEl = document.getElementById('lms-upload-file-input');
            const lmsUploadFileLabelEl = document.getElementById('lms-upload-file-label');
            const lmsUploadFileHintEl = document.getElementById('lms-upload-file-hint');
            const lmsUploadQuickImageBtnEl = document.getElementById('lms-upload-quick-image');
            const lmsUploadNextBtnEl = document.getElementById('lms-upload-next-btn');
            const lmsUploadBackBtnEl = document.getElementById('lms-upload-back-btn');
            const lmsUploadFileAccessWrapEl = document.getElementById('lms-upload-file-access-wrap');
            const lmsUploadFileAccessModeEl = document.getElementById('lms-upload-file-access-mode');
            const LMS_UPLOAD_FILE_LABEL_DEFAULT = 'Upload file (PDF, video, image, etc.)';
            const LMS_UPLOAD_FILE_HINT_DEFAULT = 'Max 100MB for media files. Use “Upload image” in Shortcuts to pick images only.';
            const LMS_UPLOAD_FILE_LABEL_IMAGE = 'Choose image';
            const LMS_UPLOAD_FILE_HINT_IMAGE = 'PNG, JPG, GIF, WebP, SVG — max 100MB.';

            const setLmsUploadScreen = (screen) => {
                const target = String(screen || '1');
                if (!lmsUploadFormEl) return;
                lmsUploadFormEl.querySelectorAll('[data-upload-screen]').forEach((panel) => {
                    const isTarget = panel.getAttribute('data-upload-screen') === target;
                    panel.classList.toggle('is-active', isTarget);
                });
            };

            const syncLmsFileAccessVisibility = (selectedType) => {
                const show = selectedType === 'file';
                if (lmsUploadFileAccessWrapEl) {
                    lmsUploadFileAccessWrapEl.style.display = show ? '' : 'none';
                }
                if (lmsUploadFileAccessModeEl) {
                    lmsUploadFileAccessModeEl.disabled = !show;
                    if (show && !lmsUploadFileAccessModeEl.value) {
                        lmsUploadFileAccessModeEl.value = 'downloadable';
                    }
                }
            };

            const setLmsUploadFileAcceptAll = () => {
                if (!lmsUploadFileInputEl) return;
                lmsUploadFileInputEl.removeAttribute('accept');
                if (lmsUploadFileLabelEl) lmsUploadFileLabelEl.textContent = LMS_UPLOAD_FILE_LABEL_DEFAULT;
                if (lmsUploadFileHintEl) lmsUploadFileHintEl.textContent = LMS_UPLOAD_FILE_HINT_DEFAULT;
                if (lmsUploadQuickImageBtnEl) {
                    lmsUploadQuickImageBtnEl.classList.remove('lms-upload-quick-action--image-mode');
                    lmsUploadQuickImageBtnEl.setAttribute('aria-pressed', 'false');
                }
            };

            const setLmsUploadFileAcceptImage = () => {
                if (!lmsUploadFileInputEl) return;
                lmsUploadFileInputEl.setAttribute('accept', 'image/*');
                if (lmsUploadFileLabelEl) lmsUploadFileLabelEl.textContent = LMS_UPLOAD_FILE_LABEL_IMAGE;
                if (lmsUploadFileHintEl) lmsUploadFileHintEl.textContent = LMS_UPLOAD_FILE_HINT_IMAGE;
                if (lmsUploadQuickImageBtnEl) {
                    lmsUploadQuickImageBtnEl.classList.add('lms-upload-quick-action--image-mode');
                    lmsUploadQuickImageBtnEl.setAttribute('aria-pressed', 'true');
                }
            };

            let lmsSyncingFromQuickImage = false;

            const resetModalUploadForm = () => {
                const modal = document.getElementById('modal-upload');
                if (!modal) return;
                const form = modal.querySelector('form#lms-modal-upload-form') || modal.querySelector('form.lms-upload-form');
                if (!form) return;
                form.querySelectorAll('input[type="text"], input[type="url"], textarea').forEach((el) => {
                    el.value = '';
                });
                form.querySelectorAll('input[type="file"]').forEach((el) => {
                    el.value = '';
                });
                setLmsUploadScreen('1');
                setLmsUploadFileAcceptAll();
                const fileRadio = form.querySelector('input[name="type"][value="file"]');
                if (fileRadio) {
                    fileRadio.checked = true;
                    fileRadio.dispatchEvent(new Event('change', { bubbles: true }));
                }
                const progress = form.querySelector('.lms-upload-progress-container');
                if (progress) progress.style.display = 'none';
                if (lmsUploadFileAccessModeEl) {
                    lmsUploadFileAccessModeEl.value = 'downloadable';
                }
            };

            const closeAllOpenModals = () => {
                document.querySelectorAll('.lms-modal.open').forEach((modalEl) => {
                    modalEl.classList.remove('open');
                });
            };

            // FAB behavior (Open Modals) - handle any element with data-fab-target
            const fabTriggers = document.querySelectorAll('[data-fab-target]');
            fabTriggers.forEach(trigger => {
                trigger.addEventListener('click', () => {
                    if (activityDropdown) activityDropdown.classList.remove('open');
                    const targetId = trigger.getAttribute('data-fab-target');
                    const targetModal = document.getElementById(targetId);
                    if (targetModal) {
                        if (targetId === 'modal-upload') {
                            resetModalUploadForm();
                            const ls = document.getElementById('lms-upload-lesson-select');
                            if (ls) {
                                const lid = trigger.getAttribute('data-upload-lesson-id');
                                ls.value = (lid !== null && lid !== '') ? lid : '';
                            }
                        }
                        if (targetId === 'modal-create-quiz') {
                            setQuizMode('picker');
                            hideAiQuizError();
                        }
                        targetModal.classList.add('open');
                        document.body.style.overflow = 'hidden'; // Prevent scrolling
                    }
                });
            });

            const uploadActionTriggers = document.querySelectorAll('[data-upload-action-target]');
            uploadActionTriggers.forEach((trigger) => {
                trigger.addEventListener('click', () => {
                    const targetId = trigger.getAttribute('data-upload-action-target');
                    const targetModal = document.getElementById(targetId);
                    if (!targetModal) return;

                    const uploadLessonSelect = document.getElementById('lms-upload-lesson-select');
                    const selectedLessonId = uploadLessonSelect ? uploadLessonSelect.value : '';

                    closeAllOpenModals();
                    targetModal.classList.add('open');
                    document.body.style.overflow = 'hidden';

                    if (targetId === 'modal-create-quiz') {
                        const quizLessonSelect = document.getElementById('lms-quiz-lesson-select');
                        if (quizLessonSelect) {
                            quizLessonSelect.value = selectedLessonId || '';
                        }
                        const aiQuizLessonSelect = document.getElementById('lms-ai-quiz-lesson-select');
                        if (aiQuizLessonSelect) {
                            aiQuizLessonSelect.value = selectedLessonId || '';
                        }
                        setQuizMode('picker');
                        hideAiQuizError();
                    }
                });
            });

            const editModuleModal = document.getElementById('modal-edit-module');
            const editModuleForm = document.getElementById('form-edit-module');
            const editModuleTitleInput = document.getElementById('edit-module-title');
            const editModuleDescInput = document.getElementById('edit-module-description');
            const editModuleContentLink = document.getElementById('edit-module-content-link');
            const editModuleContentDoc = document.getElementById('edit-module-content-doc');
            const editModuleLinkWrap = document.getElementById('edit-module-field-link');
            const editModuleDocWrap = document.getElementById('edit-module-field-doc');
            const editModuleFileWrap = document.getElementById('edit-module-field-file');
            const editModuleFileInput = document.getElementById('edit-module-file');

            const setEditModuleFieldsEnabled = (type) => {
                if (editModuleContentLink) {
                    editModuleContentLink.disabled = type !== 'link';
                }
                if (editModuleContentDoc) {
                    editModuleContentDoc.disabled = type !== 'doc';
                }
                if (editModuleFileInput) {
                    editModuleFileInput.disabled = type !== 'file';
                }
                const editModuleFileAccessMode = document.getElementById('edit-module-file-access-mode');
                if (editModuleFileAccessMode) {
                    editModuleFileAccessMode.disabled = type !== 'file';
                }
            };

            const manageSectionModalEl = document.getElementById('modal-manage-section');

            const openEditModuleFromButton = (btn) => {
                const { moduleId, moduleTitle, moduleDescription, moduleType, moduleContent, moduleFileAccessMode } = btn.dataset;
                if (!editModuleForm || !editModuleModal) return;
                if (manageSectionModalEl) manageSectionModalEl.classList.remove('open');
                editModuleForm.action = `{{ url('/tenant/lms/modules') }}/${moduleId}`;
                if (editModuleTitleInput) editModuleTitleInput.value = moduleTitle || '';
                if (editModuleDescInput) editModuleDescInput.value = moduleDescription || '';
                if (editModuleContentLink) editModuleContentLink.value = '';
                if (editModuleContentDoc) editModuleContentDoc.value = '';
                if (editModuleFileInput) editModuleFileInput.value = '';
                const editModuleFileAccessMode = document.getElementById('edit-module-file-access-mode');
                if (editModuleFileAccessMode) {
                    editModuleFileAccessMode.value = moduleFileAccessMode || 'downloadable';
                }
                if (editModuleLinkWrap) editModuleLinkWrap.style.display = 'none';
                if (editModuleDocWrap) editModuleDocWrap.style.display = 'none';
                if (editModuleFileWrap) editModuleFileWrap.style.display = 'none';
                const mt = moduleType || 'file';
                if (mt === 'link' && editModuleLinkWrap) {
                    editModuleLinkWrap.style.display = 'block';
                    if (editModuleContentLink) editModuleContentLink.value = moduleContent || '';
                } else if (mt === 'doc' && editModuleDocWrap) {
                    editModuleDocWrap.style.display = 'block';
                    if (editModuleContentDoc) editModuleContentDoc.value = moduleContent || '';
                } else if (mt === 'file' && editModuleFileWrap) {
                    editModuleFileWrap.style.display = 'block';
                }
                setEditModuleFieldsEnabled(mt);
                if (activityDropdown) activityDropdown.classList.remove('open');
                editModuleModal.classList.add('open');
                document.body.style.overflow = 'hidden';
            };

            document.addEventListener('click', (e) => {
                const modBtn = e.target.closest('[data-edit-module]');
                if (modBtn) {
                    e.preventDefault();
                    openEditModuleFromButton(modBtn);
                }
            });

            const manageSectionBody = document.getElementById('manage-section-resources-body');
            const manageSectionEmpty = document.getElementById('manage-section-resources-empty');
            const editLessonForm = document.getElementById('form-edit-lesson');
            const editLessonTitleInput = document.getElementById('edit-lesson-title');
            const moduleRowsStore = document.getElementById('manage-section-module-rows-store');

            document.querySelectorAll('[data-manage-section]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const lessonId = btn.getAttribute('data-lesson-id');
                    const lessonTitle = btn.getAttribute('data-lesson-title') || '';
                    if (!manageSectionModalEl || !manageSectionBody || !editLessonForm || !moduleRowsStore) return;
                    editLessonForm.action = `{{ url('/tenant/lms/lessons') }}/${lessonId}`;
                    if (editLessonTitleInput) editLessonTitleInput.value = lessonTitle;
                    manageSectionBody.innerHTML = '';
                    const rows = moduleRowsStore.querySelectorAll(`.lms-manage-mod-row[data-lesson-id="${lessonId}"]`);
                    rows.forEach((row) => {
                        manageSectionBody.appendChild(row.cloneNode(true));
                    });
                    if (manageSectionEmpty) {
                        manageSectionEmpty.style.display = rows.length === 0 ? 'block' : 'none';
                    }
                    if (activityDropdown) activityDropdown.classList.remove('open');
                    manageSectionModalEl.classList.add('open');
                    document.body.style.overflow = 'hidden';
                });
            });

            // Classroom meeting (Google Meet) - OAuth-based creation
            const classroomFabTrigger = document.querySelector('[data-fab-target="modal-create-classroom"]');
            const modalCreateClassroom = document.getElementById('modal-create-classroom');
            const classroomStepGoogle = document.getElementById('classroom-modal-step-google');
            const classroomProceedBtn = document.getElementById('classroom-proceed-btn');
            const classroomBackToGoogleBtn = document.getElementById('classroom-back-to-google-btn');
            const googleConnectSection = document.getElementById('google-connect-section');
            const googleConnectedSection = document.getElementById('google-connected-section');
            const classroomForm = document.getElementById('form-create-classroom-meeting');
            const classroomTitleInput = document.getElementById('classroom-title-input');
            const classroomDescInput = document.getElementById('classroom-desc-input');
            const classroomStartInput = document.getElementById('classroom-start-input');
            const classroomEndInput = document.getElementById('classroom-end-input');
            const classroomLateEntryInput = document.getElementById('classroom-late-entry-input');
            const classroomErrorMsg = document.getElementById('classroom-error-msg');
            const classroomSuccessMsg = document.getElementById('classroom-success-msg');
            const createClassroomBtn = document.getElementById('create-classroom-btn');
            const createClassroomBtnText = document.getElementById('create-classroom-btn-text');
            const classroomGoogleEndpoint = "{{ url('/tenant/lms/classes/' . $classGroup->id . '/' . $subject->id . '/classroom-meetings/google') }}";
            const googleCheckEndpoint = "{{ url('/tenant/lms/google/check') }}";
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

            const setDefaultDateTimes = () => {
                const now = new Date();
                const start = new Date(now.getTime() + 60 * 60 * 1000);
                const end = new Date(start.getTime() + 60 * 60 * 1000);

                const toLocalIso = (d) => {
                    const offset = d.getTimezoneOffset();
                    const local = new Date(d.getTime() - offset * 60 * 1000);
                    return local.toISOString().slice(0, 16);
                };

                if (classroomStartInput && !classroomStartInput.value) {
                    classroomStartInput.value = toLocalIso(start);
                }
                if (classroomEndInput && !classroomEndInput.value) {
                    classroomEndInput.value = toLocalIso(end);
                }
            };

            const checkGoogleConnection = async () => {
                try {
                    const res = await fetch(googleCheckEndpoint, {
                        headers: { 'Accept': 'application/json' },
                    });
                    const data = await res.json();
                    return {
                        connected: data.connected === true,
                        google_account_email: data.google_account_email || null,
                    };
                } catch {
                    return { connected: false, google_account_email: null };
                }
            };

            const resetClassroomCreationWizard = () => {
                if (classroomStepGoogle) classroomStepGoogle.style.display = 'block';
                if (classroomForm) classroomForm.style.display = 'none';
                if (classroomProceedBtn) classroomProceedBtn.style.display = 'none';
                if (classroomErrorMsg) classroomErrorMsg.style.display = 'none';
                if (classroomSuccessMsg) classroomSuccessMsg.style.display = 'none';
            };

            const showClassroomMeetingFormStep = () => {
                if (classroomStepGoogle) classroomStepGoogle.style.display = 'none';
                if (classroomForm) classroomForm.style.display = 'block';
            };

            const updateGoogleConnectionUI = (connected, googleAccountEmail) => {
                const emailEl = document.getElementById('google-connected-email');
                if (classroomProceedBtn) {
                    classroomProceedBtn.style.display = 'none';
                }
                if (connected) {
                    if (googleConnectSection) googleConnectSection.style.display = 'none';
                    if (googleConnectedSection) googleConnectedSection.style.display = 'block';
                    if (classroomProceedBtn) {
                        classroomProceedBtn.style.display = 'inline-flex';
                    }
                    if (emailEl) {
                        if (googleAccountEmail) {
                            emailEl.textContent = '';
                            emailEl.append(
                                document.createTextNode('Event owner on file: '),
                                Object.assign(document.createElement('strong'), { textContent: googleAccountEmail }),
                                document.createTextNode(' — open Meet with '),
                                Object.assign(document.createElement('strong'), { textContent: 'Switch account' }),
                                document.createTextNode(' and pick this address to be host.')
                            );
                        } else {
                            emailEl.textContent = 'We couldn’t read the organizer Gmail yet. Tap “Continue with Google” above, then open Meet again.';
                        }
                    }
                } else {
                    if (googleConnectSection) googleConnectSection.style.display = 'block';
                    if (googleConnectedSection) googleConnectedSection.style.display = 'none';
                    if (emailEl) emailEl.textContent = '';
                }
            };

            classroomFabTrigger?.addEventListener('click', async () => {
                resetClassroomCreationWizard();
                setDefaultDateTimes();
                const { connected, google_account_email: gEmail } = await checkGoogleConnection();
                updateGoogleConnectionUI(connected, gEmail);
            });

            classroomProceedBtn?.addEventListener('click', () => {
                showClassroomMeetingFormStep();
            });

            classroomBackToGoogleBtn?.addEventListener('click', async () => {
                resetClassroomCreationWizard();
                const { connected, google_account_email: gEmail } = await checkGoogleConnection();
                updateGoogleConnectionUI(connected, gEmail);
            });

            classroomForm?.addEventListener('submit', async (e) => {
                e.preventDefault();

                const title = classroomTitleInput?.value?.trim() || '';
                const description = classroomDescInput?.value?.trim() || '';
                const startTime = classroomStartInput?.value || '';
                const endTime = classroomEndInput?.value || '';

                if (!title || !startTime || !endTime) {
                    if (classroomErrorMsg) {
                        classroomErrorMsg.textContent = 'Please fill in all required fields.';
                        classroomErrorMsg.style.display = 'block';
                    }
                    return;
                }

                if (classroomErrorMsg) classroomErrorMsg.style.display = 'none';
                if (classroomSuccessMsg) classroomSuccessMsg.style.display = 'none';

                if (createClassroomBtn) createClassroomBtn.disabled = true;
                if (createClassroomBtnText) createClassroomBtnText.textContent = 'Creating...';

                const lateRaw = classroomLateEntryInput?.value?.trim() ?? '';
                let lateEntryMinutes = null;
                if (lateRaw !== '') {
                    const n = parseInt(lateRaw, 10);
                    if (!Number.isNaN(n) && n >= 1) {
                        lateEntryMinutes = n;
                    }
                }

                try {
                    const res = await fetch(classroomGoogleEndpoint, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            title,
                            description,
                            start_time: startTime,
                            end_time: endTime,
                            late_entry_minutes: lateEntryMinutes,
                        }),
                    });

                    const data = await res.json().catch(() => ({}));

                    if (data.needs_auth && data.auth_url) {
                        window.location.href = data.auth_url;
                        return;
                    }

                    if (!res.ok || !data.ok) {
                        throw new Error(data?.message || 'Failed to create meeting.');
                    }

                    if (classroomSuccessMsg) {
                        const escAttr = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
                        classroomSuccessMsg.innerHTML = 'Meeting created successfully! <a href="' + escAttr(data.meet_link) + '" target="_blank" rel="noopener" style="color:#15803d; font-weight:700;">Open Google Meet</a>';
                        classroomSuccessMsg.style.display = 'block';
                    }

                    setTimeout(() => window.location.reload(), 1500);
                } catch (e) {
                    if (classroomErrorMsg) {
                        classroomErrorMsg.textContent = e?.message || 'Failed to create meeting.';
                        classroomErrorMsg.style.display = 'block';
                    }
                } finally {
                    if (createClassroomBtn) createClassroomBtn.disabled = false;
                    if (createClassroomBtnText) createClassroomBtnText.textContent = 'Create Meeting';
                }
            });

            const buildEmbedUrl = (rawUrl) => {
                if (!rawUrl) return null;
                let parsed;
                try {
                    parsed = new URL(rawUrl, window.location.origin);
                } catch (error) {
                    return null;
                }

                const host = parsed.hostname.toLowerCase();
                const path = parsed.pathname;
                const isYouTube = host === 'youtu.be' || host.endsWith('.youtube.com') || host === 'youtube.com';
                if (isYouTube) {
                    let videoId = '';
                    if (host === 'youtu.be') {
                        videoId = path.split('/').filter(Boolean)[0] || '';
                    } else if (path.includes('/watch')) {
                        videoId = parsed.searchParams.get('v') || '';
                    } else if (path.includes('/embed/')) {
                        videoId = path.split('/embed/')[1]?.split('/')[0] || '';
                    } else if (path.includes('/shorts/')) {
                        videoId = path.split('/shorts/')[1]?.split('/')[0] || '';
                    }

                    if (!videoId) return null;
                    return `https://www.youtube.com/embed/${videoId}`;
                }

                if (host === 'drive.google.com') {
                    const fileMatch = path.match(/\/file\/d\/([^/]+)/);
                    const idFromPath = fileMatch?.[1] || '';
                    const idFromQuery = parsed.searchParams.get('id') || '';
                    const fileId = idFromPath || idFromQuery;
                    if (!fileId) return null;
                    return `https://drive.google.com/file/d/${fileId}/preview`;
                }

                if (host === 'www.canva.com' || host.endsWith('.canva.com')) {
                    const canvaUrl = new URL(parsed.toString());
                    canvaUrl.searchParams.set('embed', '');
                    return canvaUrl.toString();
                }

                return null;
            };

            const openExternalInPopup = (rawUrl) => {
                if (!rawUrl) return;
                const popupWidth = Math.min(1100, Math.max(900, Math.floor(window.innerWidth * 0.85)));
                const popupHeight = Math.min(800, Math.max(650, Math.floor(window.innerHeight * 0.85)));
                const left = Math.max(0, Math.floor((window.screen.width - popupWidth) / 2));
                const top = Math.max(0, Math.floor((window.screen.height - popupHeight) / 2));
                const features = [
                    `width=${popupWidth}`,
                    `height=${popupHeight}`,
                    `left=${left}`,
                    `top=${top}`,
                    'noopener',
                    'noreferrer',
                    'resizable=yes',
                    'scrollbars=yes'
                ].join(',');
                window.open(rawUrl, '_blank', features);
            };

            const resetLmsFilePreviewPanels = () => {
                const iframeEl = document.getElementById('pdf-viewer-frame');
                const loadingEl = document.getElementById('lms-docx-loading');
                const docxWrapEl = document.getElementById('lms-docx-preview-container');
                const unsupEl = document.getElementById('lms-file-preview-unsupported');
                if (iframeEl) {
                    iframeEl.src = '';
                    iframeEl.style.display = 'none';
                }
                if (loadingEl) loadingEl.style.display = 'none';
                if (docxWrapEl) {
                    docxWrapEl.innerHTML = '';
                    docxWrapEl.style.display = 'none';
                }
                if (unsupEl) unsupEl.style.display = 'none';
            };

            // Close Modals
            const closeModals = () => {
                pendingConfirmForm = null;
                const classroomWasOpen = modalCreateClassroom?.classList.contains('open');
                document.querySelectorAll('.lms-modal').forEach(modal => {
                    modal.classList.remove('open');
                });
                document.body.style.overflow = '';
                if (classroomWasOpen) {
                    resetClassroomCreationWizard();
                }
                resetLmsFilePreviewPanels();
                const embedFrame = document.getElementById('embed-viewer-frame');
                if (embedFrame) embedFrame.src = '';
            };

            const confirmDeleteModal = document.getElementById('modal-confirm-delete');
            const confirmTitleEl = document.getElementById('lms-confirm-dialog-title');
            const confirmMessageEl = document.getElementById('lms-confirm-dialog-message');
            const confirmDoBtn = document.getElementById('lms-confirm-dialog-confirm');

            document.addEventListener('submit', (e) => {
                const form = e.target;
                if (!form || !form.hasAttribute('data-confirm-delete')) return;
                e.preventDefault();
                pendingConfirmForm = form;
                const title = form.getAttribute('data-confirm-title') || 'Confirm';
                const message = form.getAttribute('data-confirm-message') || 'Are you sure?';
                if (confirmTitleEl) confirmTitleEl.textContent = title;
                if (confirmMessageEl) confirmMessageEl.textContent = message;
                if (confirmDeleteModal) {
                    confirmDeleteModal.classList.add('open');
                    document.body.style.overflow = 'hidden';
                }
            }, true);

            confirmDoBtn?.addEventListener('click', () => {
                if (!pendingConfirmForm) return;
                const f = pendingConfirmForm;
                pendingConfirmForm = null;
                if (confirmDeleteModal) confirmDeleteModal.classList.remove('open');
                document.body.style.overflow = '';
                f.submit();
            });

            // LMS file preview: PDF iframe, DOCX via docx-preview (same as enrollment uploads), Office embed fallback
            const pdfViewerModal = document.getElementById('modal-view-pdf');
            const pdfViewerFrame = document.getElementById('pdf-viewer-frame');
            const filePreviewModalTitle = document.getElementById('file-preview-modal-title');
            const filePreviewModalMeta = document.getElementById('file-preview-modal-meta');
            const filePreviewDlBtn = document.getElementById('lms-file-preview-download-btn');
            document.querySelectorAll('[data-lms-file-preview]').forEach(btn => {
                btn.addEventListener('click', () => {
                    const previewUrl = btn.getAttribute('data-lms-file-preview');
                    const kind = btn.getAttribute('data-preview-kind') || 'pdf';
                    const fileLabel = btn.getAttribute('data-file-label') || '';
                    const fileName = btn.getAttribute('data-file-name') || '';
                    const canDl = btn.getAttribute('data-can-download') === '1';
                    const dlUrl = btn.getAttribute('data-download-url') || '#';
                    if (!pdfViewerModal || !previewUrl) return;

                    resetLmsFilePreviewPanels();

                    const metaBits = [fileLabel, fileName].filter(Boolean);
                    if (filePreviewModalMeta) filePreviewModalMeta.textContent = metaBits.join(' · ');
                    if (filePreviewDlBtn) {
                        filePreviewDlBtn.href = dlUrl;
                        filePreviewDlBtn.style.display = canDl ? 'inline-flex' : 'none';
                    }

                    const openModalShell = () => {
                        pdfViewerModal.classList.add('open');
                        document.body.style.overflow = 'hidden';
                    };

                    if (kind === 'pdf') {
                        if (filePreviewModalTitle) filePreviewModalTitle.textContent = 'View Book';
                        if (!pdfViewerFrame) return;
                        pdfViewerFrame.style.display = '';
                        pdfViewerFrame.src = previewUrl + '#toolbar=0';
                        openModalShell();
                        return;
                    }

                    if (kind === 'office_embed') {
                        if (filePreviewModalTitle) filePreviewModalTitle.textContent = 'Resource preview';
                        if (!pdfViewerFrame) return;
                        pdfViewerFrame.style.display = '';
                        pdfViewerFrame.src = 'https://view.officeapps.live.com/op/embed.aspx?src=' + encodeURIComponent(previewUrl);
                        openModalShell();
                        return;
                    }

                    if (kind === 'docx') {
                        if (filePreviewModalTitle) filePreviewModalTitle.textContent = 'Resource preview';
                        const loadingEl = document.getElementById('lms-docx-loading');
                        const docxWrapEl = document.getElementById('lms-docx-preview-container');
                        const unsupEl = document.getElementById('lms-file-preview-unsupported');
                        if (!loadingEl || !docxWrapEl || !unsupEl) return;
                        openModalShell();
                        loadingEl.style.display = 'flex';
                        fetch(previewUrl, { credentials: 'same-origin' })
                            .then((response) => {
                                if (!response.ok) throw new Error('Preview fetch failed');
                                return response.blob();
                            })
                            .then((blob) => {
                                loadingEl.style.display = 'none';
                                const docxApi = typeof docx !== 'undefined' ? docx : (typeof window.docx !== 'undefined' ? window.docx : null);
                                if (docxApi && typeof docxApi.renderAsync === 'function') {
                                    docxWrapEl.style.display = 'block';
                                    return docxApi.renderAsync(blob, docxWrapEl, null, {
                                        className: 'docx',
                                        inWrapper: true,
                                        ignoreWidth: false,
                                        ignoreHeight: false,
                                        ignoreFonts: false,
                                        breakPages: true,
                                        ignoreLastRenderedPageBreak: true,
                                        experimental: false,
                                        trimXmlDeclaration: true,
                                    });
                                }
                                unsupEl.style.display = 'flex';
                                return null;
                            })
                            .catch(() => {
                                loadingEl.style.display = 'none';
                                unsupEl.style.display = 'flex';
                            });
                        return;
                    }

                    if (filePreviewModalTitle) filePreviewModalTitle.textContent = 'Resource preview';
                    if (!pdfViewerFrame) return;
                    pdfViewerFrame.style.display = '';
                    pdfViewerFrame.src = previewUrl;
                    openModalShell();
                });
            });

            // Doc Viewer logic
            const docViewerModal = document.getElementById('modal-view-doc');
            const docViewerTitle = document.getElementById('doc-viewer-title');
            const docViewerContent = document.getElementById('doc-viewer-content');
            document.querySelectorAll('[data-view-doc]').forEach(btn => {
                btn.addEventListener('click', () => {
                    const title = btn.getAttribute('data-doc-title');
                    const content = btn.getAttribute('data-doc-content');
                    if (docViewerModal && docViewerTitle && docViewerContent) {
                        docViewerTitle.textContent = title;
                        let parsedContent = '';
                        try {
                            parsedContent = content ? JSON.parse(content) : '';
                        } catch (error) {
                            parsedContent = content || '';
                        }
                        docViewerContent.textContent = parsedContent;
                        docViewerContent.style.whiteSpace = 'pre-wrap';
                        docViewerModal.classList.add('open');
                        document.body.style.overflow = 'hidden';
                    }
                });
            });

            const embedViewerModal = document.getElementById('modal-view-embed');
            const embedViewerFrame = document.getElementById('embed-viewer-frame');
            const embedViewerTitle = document.getElementById('embed-viewer-title');
            document.querySelectorAll('[data-view-embed]').forEach(btn => {
                btn.addEventListener('click', () => {
                    const rawUrl = btn.getAttribute('data-view-embed') || '';
                    const embedUrl = buildEmbedUrl(rawUrl);
                    if (!embedUrl) {
                        openExternalInPopup(rawUrl);
                        return;
                    }

                    if (embedViewerFrame && embedViewerModal) {
                        if (embedViewerTitle) {
                            embedViewerTitle.textContent = btn.getAttribute('data-embed-title') || 'External Resource';
                        }
                        embedViewerFrame.src = embedUrl;
                        embedViewerModal.classList.add('open');
                        document.body.style.overflow = 'hidden';
                    }
                });
            });

            document.querySelectorAll('[data-modal-close], .lms-modal-backdrop').forEach(el => {
                el.addEventListener('click', closeModals);
            });

            // Close on ESC key
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closeModals();
            });

            const syncLmsUploadContentStepLabels = (selectedType) => {
                const titleEl = document.getElementById('lms-upload-content-step-title');
                const hintEl = document.getElementById('lms-upload-content-step-hint');
                if (!titleEl || !hintEl) return;
                const map = {
                    file: { title: 'Upload your file', hint: 'Choose a file from your device (max 100MB).' },
                    link: { title: 'Add a link', hint: 'Paste any link format (with or without https://).' },
                    doc: { title: 'Write a document', hint: 'Students see this text in the course.' },
                };
                const m = map[selectedType] || map.file;
                titleEl.textContent = m.title;
                hintEl.textContent = m.hint;
            };

            // Type selector logic
            const typeTriggers = document.querySelectorAll('[data-type-trigger]');
            typeTriggers.forEach(trigger => {
                trigger.addEventListener('change', () => {
                    const selectedType = trigger.value;
                    syncLmsUploadContentStepLabels(selectedType);
                    syncLmsFileAccessVisibility(selectedType);
                    document.querySelectorAll('.lms-type-field').forEach(field => {
                        field.style.display = 'none';
                        // Disable inputs in hidden fields so only the active type is submitted.
                        field.querySelectorAll('input, textarea').forEach(input => {
                            input.required = false;
                            input.disabled = true;
                        });
                    });

                    const targetField = document.getElementById(`type-field-${selectedType}`);
                    if (targetField) {
                        targetField.style.display = 'block';
                        targetField.querySelectorAll('input, textarea').forEach(input => {
                            input.disabled = false;
                        });
                        // Enable required for the visible field if it was file
                        if (selectedType === 'file') {
                            targetField.querySelector('input').required = true;
                        } else if (selectedType === 'link' || selectedType === 'doc') {
                            targetField.querySelector('input, textarea').required = true;
                        }
                    }

                    if (selectedType === 'link' || selectedType === 'doc') {
                        setLmsUploadFileAcceptAll();
                    } else if (selectedType === 'file' && !lmsSyncingFromQuickImage) {
                        setLmsUploadFileAcceptAll();
                    }
                });
            });
            const lmsUploadTypeChecked = document.querySelector('#lms-modal-upload-form input[name="type"][data-type-trigger]:checked');
            syncLmsUploadContentStepLabels(lmsUploadTypeChecked ? lmsUploadTypeChecked.value : 'file');
            syncLmsFileAccessVisibility(lmsUploadTypeChecked ? lmsUploadTypeChecked.value : 'file');

            if (lmsUploadNextBtnEl) {
                lmsUploadNextBtnEl.addEventListener('click', () => {
                    const selectedType = lmsUploadFormEl?.querySelector('input[name="type"][data-type-trigger]:checked')?.value || 'file';
                    if (selectedType === 'doc') {
                        const lessonId = document.getElementById('lms-upload-lesson-select')?.value || '';
                        const baseUrl = lmsUploadFormEl?.getAttribute('data-doc-editor-url') || '';
                        if (baseUrl) {
                            const targetUrl = lessonId ? `${baseUrl}?lesson_id=${encodeURIComponent(lessonId)}` : baseUrl;
                            window.location.href = targetUrl;
                            return;
                        }
                    }
                    setLmsUploadScreen('2');
                });
            }
            if (lmsUploadBackBtnEl) {
                lmsUploadBackBtnEl.addEventListener('click', () => {
                    setLmsUploadScreen('1');
                });
            }

            if (lmsUploadQuickImageBtnEl && lmsUploadFormEl && lmsUploadFileInputEl) {
                lmsUploadQuickImageBtnEl.addEventListener('click', (e) => {
                    e.preventDefault();
                    const fileRadio = lmsUploadFormEl.querySelector('input[name="type"][value="file"]');
                    if (!fileRadio) return;
                    lmsSyncingFromQuickImage = true;
                    fileRadio.checked = true;
                    fileRadio.dispatchEvent(new Event('change', { bubbles: true }));
                    lmsSyncingFromQuickImage = false;
                    setLmsUploadFileAcceptImage();
                    setLmsUploadScreen('2');
                    document.getElementById('type-field-file')?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
                    lmsUploadFileInputEl.focus();
                    requestAnimationFrame(() => {
                        lmsUploadFileInputEl.click();
                    });
                });
            }

            const quizModeButtons = document.querySelectorAll('[data-quiz-mode]');
            const quizModeChoiceButtons = document.querySelectorAll('[data-quiz-mode-choice]');
            const quizBackButtons = document.querySelectorAll('[data-quiz-back]');
            const quizModePanels = document.querySelectorAll('[data-quiz-panel]');
            const aiQuizForm = document.getElementById('lms-ai-quiz-form');
            const aiGenerateBtn = document.getElementById('lms-ai-generate-btn');
            const aiSaveBtn = document.getElementById('lms-ai-save-btn');
            const aiPreviewWrap = document.getElementById('lms-ai-preview-wrap');
            const aiPreviewList = document.getElementById('lms-ai-preview-list');
            const aiScreens = document.querySelectorAll('[data-ai-screen]');
            const aiNextButtons = document.querySelectorAll('[data-ai-next]');
            const aiBackButtons = document.querySelectorAll('[data-ai-back]');
            const aiQuizError = document.getElementById('lms-ai-quiz-error');
            const aiSourceChoiceButtons = document.querySelectorAll('[data-ai-source-choice]');
            const aiSourceTopicField = document.querySelector('[data-ai-source-field="topic"]');
            const aiSourceDocumentField = document.querySelector('[data-ai-source-field="document"]');
            const aiDocFileInput = document.getElementById('lms-ai-doc-file');
            const aiTopicInput = document.getElementById('lms-ai-topic');
            const aiQuestionCountInput = document.getElementById('lms-ai-question-count');
            const aiDifficultySelect = document.getElementById('lms-ai-difficulty');
            const aiInstructionsInput = document.getElementById('lms-ai-additional-instructions');
            const aiTitleInput = document.getElementById('lms-ai-quiz-title');
            const aiDescriptionInput = document.getElementById('lms-ai-quiz-description');
            const aiTimeLimitInput = document.getElementById('lms-ai-quiz-time-limit');
            const aiOpensInput = document.getElementById('lms-ai-quiz-opens-at');
            const aiClosesInput = document.getElementById('lms-ai-quiz-closes-at');
            const aiLessonSelect = document.getElementById('lms-ai-quiz-lesson-select');
            const aiRandomizeInput = document.getElementById('lms-ai-quiz-randomize');
            const aiShowScoreInput = document.getElementById('lms-ai-quiz-show-score');
            const aiCsrfTokenInput = document.querySelector('#lms-modal-upload-form input[name="_token"], #lms-ai-quiz-form input[name="_token"], input[name="_token"]');
            const aiCsrfToken = aiCsrfTokenInput ? aiCsrfTokenInput.value : '';
            const aiGenerateEndpoint = `{{ url('/tenant/lms/classes/' . $classGroup->id . '/' . $subject->id . '/quizzes/ai-generate') }}`;
            const aiUploadEndpoint = `{{ url('/tenant/lms/classes/' . $classGroup->id . '/' . $subject->id . '/quizzes/ai-upload') }}`;
            const aiGenerateFromDocEndpoint = `{{ url('/tenant/lms/classes/' . $classGroup->id . '/' . $subject->id . '/quizzes/ai-generate-from-doc') }}`;
            const aiSaveEndpoint = `{{ url('/tenant/lms/classes/' . $classGroup->id . '/' . $subject->id . '/quizzes/ai-save') }}`;
            let aiGeneratedQuestions = [];
            let currentAiScreen = '1';
            let aiSourceMode = 'topic';

            const setAiScreen = (screen) => {
                currentAiScreen = String(screen || '1');
                aiScreens.forEach((screenEl) => {
                    screenEl.classList.toggle('is-active', screenEl.getAttribute('data-ai-screen') === currentAiScreen);
                });
            };

            const setQuizMode = (mode) => {
                quizModeButtons.forEach((btn) => {
                    btn.classList.toggle('is-active', btn.getAttribute('data-quiz-mode') === mode);
                });
                quizModeChoiceButtons.forEach((btn) => {
                    btn.classList.toggle('is-active', btn.getAttribute('data-quiz-mode-choice') === mode);
                });
                quizModePanels.forEach((panel) => {
                    panel.classList.toggle('is-active', panel.getAttribute('data-quiz-panel') === mode);
                });
                if (mode === 'ai') {
                    setAiScreen('1');
                    syncAiSourceMode('topic');
                }
                if (mode !== 'ai') {
                    hideAiQuizError();
                }
            };

            const showAiQuizError = (message) => {
                if (!aiQuizError) return;
                aiQuizError.textContent = message || 'Something went wrong.';
                aiQuizError.style.display = 'block';
            };
            const hideAiQuizError = () => {
                if (!aiQuizError) return;
                aiQuizError.textContent = '';
                aiQuizError.style.display = 'none';
            };

            const syncAiSourceMode = (mode) => {
                aiSourceMode = mode === 'document' ? 'document' : 'topic';
                aiSourceChoiceButtons.forEach((btn) => {
                    btn.classList.toggle('is-active', btn.getAttribute('data-ai-source-choice') === aiSourceMode);
                });
                if (aiSourceTopicField) {
                    aiSourceTopicField.style.display = aiSourceMode === 'topic' ? '' : 'none';
                }
                if (aiSourceDocumentField) {
                    aiSourceDocumentField.style.display = aiSourceMode === 'document' ? '' : 'none';
                }
            };

            const getSelectedAiQuestionTypes = () => {
                return Array.from(document.querySelectorAll('.lms-ai-quiz-checkboxes input[type="checkbox"]:checked'))
                    .map((el) => el.value);
            };

            const renderAiPreview = () => {
                if (!aiPreviewList || !aiPreviewWrap) return;
                aiPreviewList.innerHTML = '';
                if (!aiGeneratedQuestions.length) {
                    setAiScreen('3');
                    return;
                }
                aiGeneratedQuestions.forEach((q, idx) => {
                    const row = document.createElement('div');
                    row.className = 'lms-ai-preview-item';
                    const meta = document.createElement('div');
                    meta.className = 'lms-ai-preview-item__meta';
                    meta.textContent = `Q${idx + 1} - ${String(q.type || 'multiple_choice').replace('_', ' ')} - ${q.points || 1} pt(s)`;
                    const txt = document.createElement('div');
                    txt.className = 'lms-ai-preview-item__text';
                    txt.textContent = q.question_text || '(No question text)';
                    row.appendChild(txt);
                    const choicesRaw = Array.isArray(q.options) ? q.options : (Array.isArray(q.choices) ? q.choices : []);
                    const normalizedChoices = choicesRaw.map((choice) => {
                        if (typeof choice === 'string') return { text: choice, is_correct: false };
                        return {
                            text: choice?.choice_text || choice?.text || String(choice ?? ''),
                            is_correct: !!choice?.is_correct,
                        };
                    }).filter((choice) => choice.text);
                    if (normalizedChoices.length) {
                        const list = document.createElement('ul');
                        list.className = 'lms-ai-preview-item__choices';
                        normalizedChoices.forEach((choice) => {
                            const li = document.createElement('li');
                            li.className = choice.is_correct ? 'is-correct' : '';
                            li.textContent = choice.text;
                            list.appendChild(li);
                        });
                        row.appendChild(list);
                    }
                    const correctAnswer = q.correct_answer ?? q.answer ?? null;
                    if (correctAnswer) {
                        const answerEl = document.createElement('div');
                        answerEl.className = 'lms-ai-preview-item__answer';
                        answerEl.textContent = `Correct answer: ${String(correctAnswer)}`;
                        row.appendChild(answerEl);
                    }
                    row.prepend(meta);
                    aiPreviewList.appendChild(row);
                });
                setAiScreen('4');
                aiPreviewWrap.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            };

            quizModeButtons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    setQuizMode(btn.getAttribute('data-quiz-mode') || 'manual');
                });
            });
            quizModeChoiceButtons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    setQuizMode(btn.getAttribute('data-quiz-mode-choice') || 'manual');
                });
            });
            quizBackButtons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    setQuizMode('picker');
                });
            });
            aiNextButtons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    setAiScreen(btn.getAttribute('data-ai-next') || '2');
                });
            });
            aiBackButtons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    setAiScreen(btn.getAttribute('data-ai-back') || '1');
                });
            });
            aiSourceChoiceButtons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    syncAiSourceMode(btn.getAttribute('data-ai-source-choice') || 'topic');
                });
            });
            syncAiSourceMode('topic');

            if (aiGenerateBtn) {
                aiGenerateBtn.addEventListener('click', async () => {
                    hideAiQuizError();
                    const questionTypes = getSelectedAiQuestionTypes();
                    if (!questionTypes.length) {
                        showAiQuizError('Select at least one question type.');
                        return;
                    }
                    const topic = (aiTopicInput?.value || '').trim();
                    const hasDocument = !!(aiDocFileInput?.files?.length);
                    const sourceMode = aiSourceMode;
                    if (sourceMode === 'topic' && !topic) {
                        showAiQuizError('Provide a topic/prompt.');
                        return;
                    }
                    if (sourceMode === 'document' && !hasDocument) {
                        showAiQuizError('Upload a document to generate from file content.');
                        return;
                    }

                    const originalBtn = aiGenerateBtn.textContent;
                    aiGenerateBtn.disabled = true;
                    aiGenerateBtn.textContent = 'Generating...';

                    try {
                        let documentContent = '';
                        if (sourceMode === 'document' && aiDocFileInput?.files?.length) {
                            const fd = new FormData();
                            if (aiCsrfToken) fd.append('_token', aiCsrfToken);
                            fd.append('document', aiDocFileInput.files[0]);
                            const uploadRes = await fetch(aiUploadEndpoint, { method: 'POST', body: fd });
                            const uploadData = await uploadRes.json().catch(() => ({}));
                            if (!uploadRes.ok || !uploadData?.success) {
                                throw new Error(uploadData?.message || uploadData?.error || 'Document upload failed.');
                            }
                            documentContent = uploadData.document_content || '';
                        }

                        const payload = {
                            question_count: Number(aiQuestionCountInput?.value || 10),
                            difficulty: aiDifficultySelect?.value || 'medium',
                            question_types: questionTypes,
                            additional_instructions: aiInstructionsInput?.value || '',
                            subject_context: `{{ $subject->code ?? '' }} {{ $subject->name ?? '' }}`.trim(),
                        };

                        let response;
                        if (sourceMode === 'document') {
                            payload.document_content = documentContent;
                            payload.mode = 'context';
                            response = await fetch(aiGenerateFromDocEndpoint, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': aiCsrfToken, 'Accept': 'application/json' },
                                body: JSON.stringify(payload),
                            });
                        } else {
                            payload.topic = topic;
                            response = await fetch(aiGenerateEndpoint, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': aiCsrfToken, 'Accept': 'application/json' },
                                body: JSON.stringify(payload),
                            });
                        }

                        const data = await response.json().catch(() => ({}));
                        if (!response.ok || !data?.success) {
                            throw new Error(data?.message || data?.error || 'AI generation failed.');
                        }
                        aiGeneratedQuestions = Array.isArray(data.questions) ? data.questions : [];
                        if (!aiGeneratedQuestions.length) {
                            throw new Error('No questions were generated. Try another prompt.');
                        }
                        renderAiPreview();
                    } catch (err) {
                        showAiQuizError(err?.message || 'AI generation failed.');
                    } finally {
                        aiGenerateBtn.disabled = false;
                        aiGenerateBtn.textContent = originalBtn;
                    }
                });
            }

            if (aiSaveBtn) {
                aiSaveBtn.addEventListener('click', async () => {
                    hideAiQuizError();
                    if (!aiGeneratedQuestions.length) {
                        showAiQuizError('Generate questions first.');
                        return;
                    }
                    const quizTitle = (aiTitleInput?.value || '').trim();
                    if (!quizTitle) {
                        showAiQuizError('Quiz title is required.');
                        return;
                    }

                    const originalBtn = aiSaveBtn.textContent;
                    aiSaveBtn.disabled = true;
                    aiSaveBtn.textContent = 'Saving...';

                    try {
                        const payload = {
                            title: quizTitle,
                            description: aiDescriptionInput?.value || '',
                            time_limit_minutes: aiTimeLimitInput?.value || null,
                            opens_at: aiOpensInput?.value || null,
                            closes_at: aiClosesInput?.value || null,
                            lesson_id: aiLessonSelect?.value || null,
                            randomize_questions_order: aiRandomizeInput?.checked ? 1 : 0,
                            show_score_to_students: aiShowScoreInput?.checked ? 1 : 0,
                            questions: aiGeneratedQuestions,
                        };
                        const response = await fetch(aiSaveEndpoint, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': aiCsrfToken, 'Accept': 'application/json' },
                            body: JSON.stringify(payload),
                        });
                        const data = await response.json().catch(() => ({}));
                        if (!response.ok || !data?.success) {
                            throw new Error(data?.message || data?.error || 'Failed to save AI quiz.');
                        }
                        window.location.href = data.redirect_url || window.location.href;
                    } catch (err) {
                        showAiQuizError(err?.message || 'Failed to save AI quiz.');
                    } finally {
                        aiSaveBtn.disabled = false;
                        aiSaveBtn.textContent = originalBtn;
                    }
                });
            }

            if (aiQuizForm) {
                aiQuizForm.addEventListener('reset', () => {
                    hideAiQuizError();
                    aiGeneratedQuestions = [];
                    setAiScreen('1');
                    syncAiSourceMode('topic');
                    if (aiPreviewList) aiPreviewList.innerHTML = '';
                });
            }

            // Quiz Question Modal logic
            const addQModal = document.getElementById('modal-add-question');
            const addQForm = document.getElementById('form-add-question');
            const addQTitle = document.getElementById('add-q-quiz-title');
            const addQExistingList = document.getElementById('lms-quiz-existing-list');
            const addQExistingEmpty = document.getElementById('lms-quiz-existing-empty');
            const addQRandomizeBadge = document.getElementById('add-q-randomize-badge');
            const addQError = document.getElementById('add-q-error');
            const qTypeSelector = document.getElementById('q-type-selector');
            const mcOptionsContainer = document.getElementById('mc-options-container');

            const qmQuestionsEditBase = @json(url('/tenant/lms/quizzes/questions'));
            const qmEditBanner = document.getElementById('qm-edit-banner');
            const qmEditBannerText = document.getElementById('qm-edit-banner-text');
            const qmCancelEditBtn = document.getElementById('qm-cancel-edit-btn');
            const qmFormHeadingText = document.getElementById('qm-form-heading-text');
            const qmBtnSaveAnother = document.getElementById('qm-btn-save-add-another');
            const qmBtnSaveDone = document.getElementById('qm-btn-save-done');
            const qmEditMediaExtras = document.getElementById('qm-edit-media-extras');
            let editingQuizQuestionId = null;
            const qmBtnSaveDoneDefaultLabel = qmBtnSaveDone ? qmBtnSaveDone.textContent : 'Save & Done';

            document.querySelectorAll('[data-add-question]').forEach(btn => {
                btn.addEventListener('click', () => {
                    const quizId = btn.getAttribute('data-add-question');
                    const quizTitle = btn.getAttribute('data-quiz-title');
                    const quizRandomize = btn.getAttribute('data-quiz-randomize') === '1';
                    if (addQModal && addQForm && addQTitle) {
                        editingQuizQuestionId = null;
                        if (qmEditBanner) qmEditBanner.style.display = 'none';
                        if (qmFormHeadingText) qmFormHeadingText.textContent = 'Add New Question';
                        if (qmBtnSaveAnother) qmBtnSaveAnother.style.display = '';
                        if (qmBtnSaveDone) qmBtnSaveDone.textContent = qmBtnSaveDoneDefaultLabel;
                        if (qmEditMediaExtras) {
                            qmEditMediaExtras.style.display = 'none';
                            const rmu = document.getElementById('qm-remove-question-media');
                            const rtpl = document.getElementById('qm-remove-teacher-attachment');
                            if (rmu) { rmu.checked = false; rmu.style.display = ''; }
                            if (rtpl) { rtpl.checked = false; rtpl.style.display = ''; }
                        }
                        addQForm.reset();
                        resetMatchingBuilder();
                        if (qTypeSelector) {
                            qTypeSelector.value = 'multiple_choice';
                            qTypeSelector.dispatchEvent(new Event('change'));
                        }
                        addQForm.action = `/tenant/lms/quizzes/${quizId}/questions`;
                        addQTitle.textContent = quizTitle;
                        if (addQRandomizeBadge) {
                            addQRandomizeBadge.style.display = quizRandomize ? 'inline-flex' : 'none';
                        }
                        if (addQExistingList && addQExistingEmpty) {
                            const template = document.getElementById(`quiz-questions-template-${quizId}`);
                            addQExistingList.innerHTML = template ? template.innerHTML.trim() : '';
                            addQExistingEmpty.style.display = addQExistingList.innerHTML ? 'none' : 'flex';
                            updateQuestionCount();
                        }
                        if (addQError) {
                            addQError.style.display = 'none';
                            addQError.textContent = '';
                        }
                        addQModal.classList.add('open');
                        document.body.style.overflow = 'hidden';
                    }
                });
            });

            if (addQExistingList) {
                addQExistingList.addEventListener('click', (e) => {
                    const delBtn = e.target.closest('.qm-q-card__delete[data-qid]');
                    if (delBtn) {
                        e.preventDefault();
                        handleDeleteQuestion(delBtn.getAttribute('data-qid'), delBtn.closest('.qm-q-card'));
                        return;
                    }
                    const editBtn = e.target.closest('.qm-q-card__edit[data-edit-qid]');
                    if (editBtn) {
                        e.preventDefault();
                        beginEditQuizQuestion(editBtn.getAttribute('data-edit-qid'));
                    }
                });
            }

            // If redirected after creating a quiz manually, auto-open Manage Questions for that quiz.
            (() => {
                const params = new URLSearchParams(window.location.search);
                const targetQuizId = params.get('open_add_question_quiz');
                if (!targetQuizId) return;
                const trigger = document.querySelector(`[data-add-question="${CSS.escape(targetQuizId)}"]`);
                if (trigger instanceof HTMLElement) {
                    trigger.click();
                }
                params.delete('open_add_question_quiz');
                const cleaned = `${window.location.pathname}${params.toString() ? `?${params.toString()}` : ''}${window.location.hash || ''}`;
                window.history.replaceState({}, '', cleaned);
            })();

            const tfOpts = document.getElementById('tf-options-container');
            const fillOpts = document.getElementById('fill-blank-options');
            const matchOpts = document.getElementById('matching-options');
            const matchingRowsEl = document.getElementById('matching-pairs-rows');
            const matchingLeftSync = document.getElementById('matching-left-sync');
            const matchingRightSync = document.getElementById('matching-right-sync');
            const matchingAddRowBtn = document.getElementById('matching-add-pair-row');
            const fileOpts = document.getElementById('file-response-options');

            const MATCHING_MIN_ROWS = 2;

            const createMatchingRow = (leftVal = '', rightVal = '') => {
                const row = document.createElement('div');
                row.className = 'qm-matching-row';
                row.setAttribute('role', 'listitem');

                const inpL = document.createElement('input');
                inpL.type = 'text';
                inpL.className = 'lms-input qm-matching-row__left';
                inpL.placeholder = 'Term or prompt';
                inpL.value = leftVal;
                inpL.autocomplete = 'off';

                const arrow = document.createElement('span');
                arrow.className = 'qm-matching-row__arrow';
                arrow.setAttribute('aria-hidden', 'true');
                arrow.textContent = '↔';

                const inpR = document.createElement('input');
                inpR.type = 'text';
                inpR.className = 'lms-input qm-matching-row__right';
                inpR.placeholder = 'Matching answer';
                inpR.value = rightVal;
                inpR.autocomplete = 'off';

                const rm = document.createElement('button');
                rm.type = 'button';
                rm.className = 'qm-matching-row__remove';
                rm.setAttribute('aria-label', 'Remove this pair');
                rm.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg>';
                rm.addEventListener('click', () => {
                    const rows = matchingRowsEl?.querySelectorAll('.qm-matching-row') || [];
                    if (rows.length <= MATCHING_MIN_ROWS) return;
                    row.remove();
                    updateMatchingRemoveButtons();
                });

                row.appendChild(inpL);
                row.appendChild(arrow);
                row.appendChild(inpR);
                row.appendChild(rm);
                return row;
            };

            const updateMatchingRemoveButtons = () => {
                if (!matchingRowsEl) return;
                const rows = matchingRowsEl.querySelectorAll('.qm-matching-row');
                const atMin = rows.length <= MATCHING_MIN_ROWS;
                rows.forEach((r) => {
                    const btn = r.querySelector('.qm-matching-row__remove');
                    if (btn) {
                        btn.disabled = atMin;
                    }
                });
            };

            const seedMatchingRowsIfEmpty = () => {
                if (!matchingRowsEl) return;
                if (matchingRowsEl.querySelector('.qm-matching-row')) return;
                matchingRowsEl.appendChild(createMatchingRow());
                matchingRowsEl.appendChild(createMatchingRow());
                updateMatchingRemoveButtons();
            };

            const resetMatchingBuilder = () => {
                if (!matchingRowsEl || !matchingLeftSync || !matchingRightSync) return;
                matchingRowsEl.innerHTML = '';
                matchingLeftSync.value = '';
                matchingRightSync.value = '';
                matchingRowsEl.appendChild(createMatchingRow());
                matchingRowsEl.appendChild(createMatchingRow());
                updateMatchingRemoveButtons();
            };

            /**
             * @returns {boolean} false if validation failed (caller should abort submit)
             */
            const syncMatchingPairsToHidden = () => {
                if (!matchingRowsEl || !matchingLeftSync || !matchingRightSync) return true;
                const rows = matchingRowsEl.querySelectorAll('.qm-matching-row');
                const leftLines = [];
                const rightLines = [];
                for (const row of rows) {
                    const L = row.querySelector('.qm-matching-row__left')?.value?.trim() ?? '';
                    const R = row.querySelector('.qm-matching-row__right')?.value?.trim() ?? '';
                    if (!L && !R) continue;
                    if ((L && !R) || (!L && R)) {
                        if (addQError) {
                            addQError.textContent = 'Each matching row needs both a term and a match, or leave the row empty.';
                            addQError.style.display = 'block';
                        }
                        return false;
                    }
                    leftLines.push(L);
                    rightLines.push(R);
                }
                if (leftLines.length < MATCHING_MIN_ROWS) {
                    if (addQError) {
                        addQError.textContent = 'Add at least two complete matching pairs.';
                        addQError.style.display = 'block';
                    }
                    return false;
                }
                matchingLeftSync.value = leftLines.join('\n');
                matchingRightSync.value = rightLines.join('\n');
                return true;
            };

            if (matchingAddRowBtn && matchingRowsEl) {
                matchingAddRowBtn.addEventListener('click', () => {
                    matchingRowsEl.appendChild(createMatchingRow());
                    updateMatchingRemoveButtons();
                });
            }

            const qmQuizAiBaseUrl = @json(url('/tenant/lms/quizzes'));

            const syncQmAiAssistUi = () => {
                const t = qTypeSelector?.value || '';
                document.querySelectorAll('#qm-ai-assist [data-qm-ai-for]').forEach((btn) => {
                    const forType = btn.getAttribute('data-qm-ai-for');
                    btn.disabled = !!(forType && forType !== t);
                });
            };

            const collectQmAssistPayload = (action) => {
                const qt = qTypeSelector?.value || 'multiple_choice';
                const noteEl = document.getElementById('qm-ai-user-note');
                const userNote = noteEl?.value?.trim() || '';
                const payload = {
                    action,
                    question_type: qt,
                    question_text: addQForm?.querySelector('textarea[name="question_text"]')?.value || '',
                };
                if (userNote) {
                    payload.user_note = userNote;
                }
                if (action === 'custom' && !userNote) {
                    throw new Error('Add an instruction in the note box, or choose “Improve wording”.');
                }
                if (qt === 'multiple_choice') {
                    let idx = 0;
                    addQForm?.querySelectorAll('input[name="correct_choice_index"]').forEach((r) => {
                        if (r.checked) idx = parseInt(r.value, 10) || 0;
                    });
                    payload.correct_choice_index = idx;
                    payload.choices = [];
                    for (let i = 0; i < 4; i++) {
                        const inp = addQForm?.querySelector(`input[name="choices[${i}][text]"]`);
                        payload.choices.push({
                            text: inp?.value || '',
                            is_correct: i === idx,
                        });
                    }
                }
                if (qt === 'true_false') {
                    const tVal = addQForm?.querySelector('input[name="correct_is_true"]:checked')?.value;
                    payload.correct_is_true = tVal === '1' || tVal === 'true';
                }
                if (qt === 'fill_blank') {
                    payload.blank_answers_text = addQForm?.querySelector('textarea[name="blank_answers_text"]')?.value || '';
                }
                if (qt === 'matching' && matchingRowsEl) {
                    const rows = matchingRowsEl.querySelectorAll('.qm-matching-row');
                    const left = [];
                    const right = [];
                    rows.forEach((row) => {
                        const L = row.querySelector('.qm-matching-row__left')?.value?.trim() ?? '';
                        const R = row.querySelector('.qm-matching-row__right')?.value?.trim() ?? '';
                        if (!L && !R) return;
                        left.push(L);
                        right.push(R);
                    });
                    payload.matching_left = left;
                    payload.matching_right = right;
                }
                return payload;
            };

            const applyQmAssistDraft = (draft) => {
                if (!addQForm || !draft) return;
                const qt = qTypeSelector?.value || '';
                const qta = addQForm.querySelector('textarea[name="question_text"]');
                if (qta && draft.question_text != null && String(draft.question_text) !== '') {
                    qta.value = draft.question_text;
                }
                if (qt === 'multiple_choice' && Array.isArray(draft.choices)) {
                    draft.choices.forEach((c, i) => {
                        if (i > 3) return;
                        const inp = addQForm.querySelector(`input[name="choices[${i}][text]"]`);
                        if (inp && c.text != null) inp.value = c.text;
                    });
                    const idx = typeof draft.correct_choice_index === 'number' ? draft.correct_choice_index : 0;
                    const clamped = Math.min(3, Math.max(0, idx));
                    const radio = addQForm.querySelector(`input[name="correct_choice_index"][value="${clamped}"]`);
                    if (radio) radio.checked = true;
                }
                if (qt === 'true_false' && typeof draft.correct_is_true === 'boolean') {
                    const v = draft.correct_is_true ? '1' : '0';
                    const r = addQForm.querySelector(`input[name="correct_is_true"][value="${v}"]`);
                    if (r) r.checked = true;
                }
                if (qt === 'fill_blank' && draft.blank_answers_text != null) {
                    const ta = addQForm.querySelector('textarea[name="blank_answers_text"]');
                    if (ta) ta.value = draft.blank_answers_text;
                }
                if (qt === 'matching' && matchingRowsEl && Array.isArray(draft.matching_left) && Array.isArray(draft.matching_right)) {
                    matchingRowsEl.innerHTML = '';
                    const left = draft.matching_left;
                    const right = draft.matching_right;
                    const n = Math.max(left.length, right.length, 2);
                    for (let i = 0; i < n; i++) {
                        matchingRowsEl.appendChild(createMatchingRow(left[i] || '', right[i] || ''));
                    }
                    updateMatchingRemoveButtons();
                    syncMatchingPairsToHidden();
                }
                const st = document.getElementById('qm-ai-assist-status');
                if (st) {
                    if (draft.hint_for_teacher) {
                        st.textContent = draft.hint_for_teacher;
                        st.style.display = 'block';
                    } else {
                        st.style.display = 'none';
                        st.textContent = '';
                    }
                }
            };

            const runQmAssist = async (action) => {
                const statusEl = document.getElementById('qm-ai-assist-status');
                const m = addQForm?.action?.match(/\/quizzes\/(\d+)\/questions/);
                const quizId = m ? m[1] : null;
                if (!quizId) {
                    if (statusEl) {
                        statusEl.textContent = 'Open this form from a quiz’s “Add question” first.';
                        statusEl.style.display = 'block';
                    }
                    return;
                }
                let payload;
                try {
                    payload = collectQmAssistPayload(action);
                } catch (err) {
                    if (addQError) {
                        addQError.textContent = err?.message || String(err);
                        addQError.style.display = 'block';
                    }
                    return;
                }
                const chips = document.querySelectorAll('#qm-ai-assist [data-qm-ai-action]');
                const csrfQm = document.querySelector('meta[name="csrf-token"]')?.content
                    || document.querySelector('input[name="_token"]')?.value || '';
                chips.forEach((c) => { c.disabled = true; });
                try {
                    if (statusEl) {
                        statusEl.style.display = 'block';
                        statusEl.textContent = 'Working with AI…';
                    }
                    const res = await fetch(`${qmQuizAiBaseUrl}/${quizId}/questions/ai-assist`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfQm,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify(payload),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.success) {
                        throw new Error(data.error || data.message || 'AI request failed.');
                    }
                    applyQmAssistDraft(data.draft);
                    if (statusEl) {
                        statusEl.style.display = 'block';
                        statusEl.textContent = data.draft?.hint_for_teacher
                            ? data.draft.hint_for_teacher
                            : 'Updated — review fields and save when ready.';
                    }
                    if (addQError) {
                        addQError.style.display = 'none';
                        addQError.textContent = '';
                    }
                } catch (e) {
                    if (statusEl) {
                        statusEl.style.display = 'block';
                        statusEl.textContent = e?.message || 'Request failed.';
                    }
                } finally {
                    chips.forEach((c) => { c.disabled = false; });
                    syncQmAiAssistUi();
                }
            };

            const qmAiToggle = document.getElementById('qm-ai-assist-toggle');
            const qmAiPanel = document.getElementById('qm-ai-assist-panel');
            if (qmAiToggle && qmAiPanel) {
                qmAiToggle.addEventListener('click', () => {
                    const open = qmAiPanel.hidden;
                    qmAiPanel.hidden = !open;
                    qmAiToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                });
            }

            document.querySelectorAll('#qm-ai-assist [data-qm-ai-action]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (btn.disabled) return;
                    runQmAssist(btn.getAttribute('data-qm-ai-action'));
                });
            });

            const syncQuestionTypeUI = () => {
                const t = qTypeSelector?.value || 'multiple_choice';
                const isMC = t === 'multiple_choice';
                const isTF = t === 'true_false';
                const isFill = t === 'fill_blank';
                const isMatch = t === 'matching';
                const isFile = t === 'file_response';

                if (mcOptionsContainer) {
                    mcOptionsContainer.style.display = isMC ? 'block' : 'none';
                    mcOptionsContainer.querySelectorAll('input').forEach(input => {
                        input.disabled = !isMC;
                        input.required = false;
                    });
                }
                if (tfOpts) {
                    tfOpts.style.display = isTF ? 'block' : 'none';
                    tfOpts.querySelectorAll('input').forEach(input => { input.disabled = !isTF; });
                }
                if (fillOpts) {
                    fillOpts.style.display = isFill ? 'block' : 'none';
                    const ta = fillOpts.querySelector('textarea[name="blank_answers_text"]');
                    if (ta) ta.required = false;
                }
                if (matchOpts) {
                    matchOpts.style.display = isMatch ? 'block' : 'none';
                    if (isMatch) {
                        seedMatchingRowsIfEmpty();
                        updateMatchingRemoveButtons();
                    }
                }
                if (fileOpts) {
                    fileOpts.style.display = isFile ? 'block' : 'none';
                }

                syncQmAiAssistUi();
            };

            if (qTypeSelector) {
                qTypeSelector.addEventListener('change', syncQuestionTypeUI);
                syncQuestionTypeUI();
            }

            const updateQuestionCount = () => {
                const counter = document.getElementById('qm-question-count');
                if (counter && addQExistingList) {
                    counter.textContent = addQExistingList.querySelectorAll('.qm-q-card').length;
                }
            };

            /** True when the bottom draft has nothing to save (stem empty, no files/URL chosen). Save & Done closes without POST. */
            const isQuestionDraftDiscardable = () => {
                if (!addQForm) return false;
                const qtext = addQForm.querySelector('textarea[name="question_text"]')?.value?.trim() ?? '';
                if (qtext !== '') return false;
                const embedUrl = addQForm.querySelector('#qm-question-media-url')?.value?.trim() ?? '';
                if (embedUrl !== '') return false;
                const fileInputs = addQForm.querySelectorAll('input[type="file"]');
                for (let i = 0; i < fileInputs.length; i++) {
                    if (fileInputs[i].files && fileInputs[i].files.length > 0) return false;
                }
                return true;
            };

            const handleDeleteQuestion = async (questionId, cardEl) => {
                if (!confirm('Delete this question?')) return;
                const csrfToken = document.querySelector('input[name="_token"]')?.value || '';
                try {
                    const res = await fetch(`/tenant/lms/quizzes/questions/${questionId}`, {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    const data = await res.json().catch(() => ({}));
                    if (res.ok && data?.success) {
                        if (String(editingQuizQuestionId) === String(questionId)) {
                            editingQuizQuestionId = null;
                            if (qmEditBanner) qmEditBanner.style.display = 'none';
                            if (qmFormHeadingText) qmFormHeadingText.textContent = 'Add New Question';
                            if (qmBtnSaveAnother) qmBtnSaveAnother.style.display = '';
                            if (qmBtnSaveDone) qmBtnSaveDone.textContent = qmBtnSaveDoneDefaultLabel;
                            if (qmEditMediaExtras) qmEditMediaExtras.style.display = 'none';
                        }
                        cardEl.style.transition = 'opacity 0.2s, transform 0.2s';
                        cardEl.style.opacity = '0';
                        cardEl.style.transform = 'translateX(10px)';
                        setTimeout(() => {
                            cardEl.remove();
                            updateQuestionCount();
                            if (addQExistingList && !addQExistingList.children.length && addQExistingEmpty) {
                                addQExistingEmpty.style.display = 'flex';
                            }
                        }, 200);
                    } else {
                        alert(data?.error || 'Failed to delete question.');
                    }
                } catch (e) {
                    alert('Failed to delete question.');
                }
            };

            const applyQuestionPayloadToForm = (q) => {
                if (!addQForm || !q) return;
                qTypeSelector.value = q.type || 'multiple_choice';
                qTypeSelector.dispatchEvent(new Event('change'));
                const ptsEl = addQForm.querySelector('[name="points"]');
                if (ptsEl) ptsEl.value = q.points ?? 1;
                const ta = addQForm.querySelector('textarea[name="question_text"]');
                if (ta) ta.value = q.question_text || '';
                const urlInput = document.getElementById('qm-question-media-url');
                if (urlInput) urlInput.value = q.media_url || '';

                if (q.type === 'multiple_choice') {
                    const choices = Array.isArray(q.choices) ? q.choices : [];
                    let correctIdx = 0;
                    choices.forEach((c, i) => {
                        if (i > 3) return;
                        const inp = addQForm.querySelector(`input[name="choices[${i}][text]"]`);
                        if (inp) inp.value = c.choice_text ?? c.text ?? '';
                        if (c.is_correct) correctIdx = i;
                    });
                    const radio = addQForm.querySelector(`input[name="correct_choice_index"][value="${correctIdx}"]`);
                    if (radio) radio.checked = true;
                }
                if (q.type === 'true_false') {
                    const trueChoice = (q.choices || []).find((c) => String(c.choice_text || c.text || '').toLowerCase() === 'true');
                    const isTrue = !!trueChoice?.is_correct;
                    const r = addQForm.querySelector(`input[name="correct_is_true"][value="${isTrue ? '1' : '0'}"]`);
                    if (r) r.checked = true;
                }
                if (q.type === 'fill_blank') {
                    const blanks = q.settings?.blanks || [];
                    const lines = blanks.map((b) => (Array.isArray(b?.answers) && b.answers[0] !== undefined) ? String(b.answers[0]) : '').join('\n');
                    const bta = addQForm.querySelector('textarea[name="blank_answers_text"]');
                    if (bta) bta.value = lines;
                }
                if (q.type === 'matching' && matchingRowsEl) {
                    const m = q.settings?.matching || {};
                    const left = Array.isArray(m.left) ? m.left : [];
                    const right = Array.isArray(m.right) ? m.right : [];
                    matchingRowsEl.innerHTML = '';
                    const n = Math.max(left.length, right.length, 2);
                    for (let i = 0; i < n; i++) {
                        matchingRowsEl.appendChild(createMatchingRow(left[i] || '', right[i] || ''));
                    }
                    updateMatchingRemoveButtons();
                    syncMatchingPairsToHidden();
                }
            };

            const beginEditQuizQuestion = async (questionId) => {
                if (!addQForm || !questionId) return;
                const csrfToken = document.querySelector('input[name="_token"]')?.value || '';
                try {
                    const res = await fetch(`${qmQuestionsEditBase}/${questionId}/edit-data`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        credentials: 'same-origin',
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.success) {
                        throw new Error(data.error || 'Could not load question.');
                    }
                    applyQuestionPayloadToForm(data.question);
                    editingQuizQuestionId = questionId;
                    const card = addQExistingList?.querySelector(`[data-question-id="${CSS.escape(String(questionId))}"]`);
                    const num = card ? [...addQExistingList.children].indexOf(card) + 1 : '';
                    if (qmEditBanner) {
                        qmEditBanner.style.display = '';
                        if (qmEditBannerText) qmEditBannerText.textContent = num ? `Editing question ${num}` : 'Editing question';
                    }
                    if (qmFormHeadingText) qmFormHeadingText.textContent = 'Edit question';
                    if (qmBtnSaveAnother) qmBtnSaveAnother.style.display = 'none';
                    if (qmBtnSaveDone) qmBtnSaveDone.textContent = 'Save changes';
                    const qq = data.question;
                    const showMediaRow = qq.has_media_file || (qq.media_url && String(qq.media_url).trim() !== '');
                    const showTpl = qq.has_teacher_attachment;
                    if (qmEditMediaExtras) {
                        qmEditMediaExtras.style.display = (showMediaRow || showTpl) ? 'block' : 'none';
                        const rmu = document.getElementById('qm-remove-question-media');
                        const rtpl = document.getElementById('qm-remove-teacher-attachment');
                        if (rmu) {
                            rmu.checked = false;
                            rmu.style.display = showMediaRow ? '' : 'none';
                        }
                        if (rtpl) {
                            rtpl.checked = false;
                            rtpl.style.display = showTpl ? '' : 'none';
                        }
                    }
                    addQForm.querySelector('textarea[name="question_text"]')?.focus();
                } catch (err) {
                    alert(err?.message || 'Failed to load question.');
                }
            };

            const renderExistingQuizQuestion = (question, index) => {
                const card = document.createElement('div');
                card.className = 'qm-q-card';
                card.setAttribute('data-question-id', question?.id || '');

                const type = String(question?.type || 'multiple_choice');
                card.setAttribute('data-qtype', type);
                const typeLabels = {
                    essay: 'Essay',
                    true_false: 'True/False',
                    fill_blank: 'Fill blank',
                    matching: 'Matching',
                    file_response: 'File upload',
                    multiple_choice: 'Multiple Choice',
                };
                const typeLabel = typeLabels[type] || typeLabels.multiple_choice;
                const pts = Number(question?.points || 1);
                const qId = question?.id;

                const top = document.createElement('div');
                top.className = 'qm-q-card__top';
                top.innerHTML = `<span class="qm-q-card__number">${index + 1}</span>`
                    + `<span class="qm-q-card__badge ${type === 'essay' ? 'qm-q-card__badge--essay' : ''}">${typeLabel}</span>`
                    + `<span class="qm-q-card__pts">${pts} pt${pts !== 1 ? 's' : ''}</span>`;

                if (qId) {
                    const editBtn = document.createElement('button');
                    editBtn.type = 'button';
                    editBtn.className = 'qm-q-card__edit';
                    editBtn.title = 'Edit question';
                    editBtn.setAttribute('data-edit-qid', String(qId));
                    editBtn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>';
                    top.appendChild(editBtn);
                    const delBtn = document.createElement('button');
                    delBtn.type = 'button';
                    delBtn.className = 'qm-q-card__delete';
                    delBtn.title = 'Delete question';
                    delBtn.setAttribute('data-qid', String(qId));
                    delBtn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg>';
                    top.appendChild(delBtn);
                }

                const text = document.createElement('div');
                text.className = 'qm-q-card__text';
                text.textContent = question?.question_text || '(No question text)';

                card.appendChild(top);
                card.appendChild(text);

                const settings = question?.settings && typeof question.settings === 'object' ? question.settings : {};

                if (type === 'matching') {
                    const m = settings.matching || {};
                    const left = Array.isArray(m.left) ? m.left : [];
                    const right = Array.isArray(m.right) ? m.right : [];
                    let map = Array.isArray(m.correct_map) ? m.correct_map : [];
                    if (left.length > 0 && left.length === right.length) {
                        if (map.length !== left.length) {
                            map = left.map((_, i) => i);
                        }
                        const list = document.createElement('ul');
                        list.className = 'qm-q-card__matching';
                        left.forEach((term, i) => {
                            const rj = typeof map[i] === 'number' ? map[i] : i;
                            const pair = document.createElement('li');
                            pair.className = 'qm-q-card__match-pair';
                            const spanL = document.createElement('span');
                            spanL.className = 'qm-q-card__match-left';
                            spanL.textContent = String(term ?? '');
                            const arrow = document.createElement('span');
                            arrow.className = 'qm-q-card__match-arrow';
                            arrow.setAttribute('aria-hidden', 'true');
                            arrow.textContent = '→';
                            const spanR = document.createElement('span');
                            spanR.className = 'qm-q-card__match-right';
                            spanR.textContent = String(right[rj] ?? '');
                            pair.appendChild(spanL);
                            pair.appendChild(arrow);
                            pair.appendChild(spanR);
                            list.appendChild(pair);
                        });
                        card.appendChild(list);
                    }
                } else if (type === 'fill_blank') {
                    const blanks = Array.isArray(settings.blanks) ? settings.blanks : [];
                    if (blanks.length > 0) {
                        const wrap = document.createElement('div');
                        wrap.className = 'qm-q-card__fill-key';
                        const lbl = document.createElement('span');
                        lbl.className = 'qm-q-card__fill-key-label';
                        lbl.textContent = 'Accepted answers (in blank order)';
                        const ol = document.createElement('ol');
                        ol.className = 'qm-q-card__fill-list';
                        blanks.forEach((def) => {
                            const ans = Array.isArray(def?.answers) ? def.answers : [];
                            const li = document.createElement('li');
                            li.textContent = ans.map((a) => String(a)).join(', ');
                            ol.appendChild(li);
                        });
                        wrap.appendChild(lbl);
                        wrap.appendChild(ol);
                        card.appendChild(wrap);
                    }
                } else {
                    const choices = Array.isArray(question?.choices) ? question.choices : [];
                    if (choices.length) {
                        const list = document.createElement('ul');
                        list.className = 'qm-q-card__choices';
                        choices.forEach(choice => {
                            const li = document.createElement('li');
                            const isCorrect = !!choice?.is_correct;
                            li.className = 'qm-q-card__choice' + (isCorrect ? ' qm-q-card__choice--correct' : '');
                            const mark = document.createElement('span');
                            mark.className = 'qm-q-card__choice-mark';
                            li.appendChild(mark);
                            li.appendChild(document.createTextNode(choice?.choice_text || ''));
                            list.appendChild(li);
                        });
                        card.appendChild(list);
                    }
                }

                return card;
            };

            const replaceQuestionCard = (updated) => {
                if (!addQExistingList || !updated?.id) return;
                const card = addQExistingList.querySelector(`[data-question-id="${CSS.escape(String(updated.id))}"]`);
                if (!card) return;
                const idx = [...addQExistingList.children].indexOf(card);
                const neu = renderExistingQuizQuestion(updated, idx >= 0 ? idx : 0);
                card.replaceWith(neu);
            };

            qmCancelEditBtn?.addEventListener('click', () => {
                editingQuizQuestionId = null;
                if (qmEditBanner) qmEditBanner.style.display = 'none';
                if (qmFormHeadingText) qmFormHeadingText.textContent = 'Add New Question';
                if (qmBtnSaveAnother) qmBtnSaveAnother.style.display = '';
                if (qmBtnSaveDone) qmBtnSaveDone.textContent = qmBtnSaveDoneDefaultLabel;
                if (qmEditMediaExtras) {
                    qmEditMediaExtras.style.display = 'none';
                    const rmu = document.getElementById('qm-remove-question-media');
                    const rtpl = document.getElementById('qm-remove-teacher-attachment');
                    if (rmu) { rmu.checked = false; rmu.style.display = ''; }
                    if (rtpl) { rtpl.checked = false; rtpl.style.display = ''; }
                }
                addQForm.reset();
                resetMatchingBuilder();
                if (qTypeSelector) {
                    qTypeSelector.value = 'multiple_choice';
                    qTypeSelector.dispatchEvent(new Event('change'));
                }
                if (addQError) {
                    addQError.style.display = 'none';
                    addQError.textContent = '';
                }
            });

            if (addQForm) {
                addQForm.addEventListener('submit', async (e) => {
                    const submitter = e.submitter;
                    const mode = submitter?.getAttribute('data-add-mode') || 'finish';
                    if (!submitter) return;
                    e.preventDefault();

                    if (addQError) {
                        addQError.style.display = 'none';
                        addQError.textContent = '';
                    }

                    const isEditing = !!editingQuizQuestionId;
                    if (isEditing && mode === 'next') {
                        return;
                    }

                    // Finish without saving an empty draft at the bottom (not editing)
                    if (!isEditing && mode === 'finish' && isQuestionDraftDiscardable()) {
                        closeModals();
                        return;
                    }

                    if (!isEditing && mode === 'next') {
                        const stem = addQForm.querySelector('textarea[name="question_text"]')?.value?.trim() ?? '';
                        if (!stem) {
                            if (addQError) {
                                addQError.textContent = 'Enter question text before saving, or use Save & Done to close without adding this draft.';
                                addQError.style.display = 'block';
                            }
                            return;
                        }
                    }

                    const qt = qTypeSelector?.value || '';
                    if (qt === 'matching') {
                        if (!syncMatchingPairsToHidden()) {
                            return;
                        }
                    } else if (matchingLeftSync && matchingRightSync) {
                        matchingLeftSync.value = '';
                        matchingRightSync.value = '';
                    }

                    const fd = new FormData(addQForm);
                    const csrfToken = document.querySelector('input[name="_token"]')?.value || '';
                    const originalText = submitter.textContent;
                    submitter.disabled = true;
                    submitter.textContent = isEditing ? 'Saving…' : (mode === 'next' ? 'Saving next...' : 'Saving...');

                    let fetchUrl = addQForm.action;
                    let fetchMethod = 'POST';
                    if (isEditing) {
                        fetchUrl = `${qmQuestionsEditBase}/${editingQuizQuestionId}`;
                        fetchMethod = 'PATCH';
                    }

                    try {
                        const response = await fetch(fetchUrl, {
                            method: fetchMethod,
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: fd,
                        });
                        const data = await response.json().catch(() => ({}));
                        if (!response.ok || !data?.success) {
                            const message = data?.message || data?.error || (isEditing ? 'Failed to save question.' : 'Failed to add question.');
                            throw new Error(message);
                        }

                        if (isEditing && data?.question) {
                            replaceQuestionCard(data.question);
                            editingQuizQuestionId = null;
                            if (qmEditBanner) qmEditBanner.style.display = 'none';
                            if (qmFormHeadingText) qmFormHeadingText.textContent = 'Add New Question';
                            if (qmBtnSaveAnother) qmBtnSaveAnother.style.display = '';
                            if (qmBtnSaveDone) qmBtnSaveDone.textContent = qmBtnSaveDoneDefaultLabel;
                            if (qmEditMediaExtras) {
                                qmEditMediaExtras.style.display = 'none';
                                const rmu = document.getElementById('qm-remove-question-media');
                                const rtpl = document.getElementById('qm-remove-teacher-attachment');
                                if (rmu) { rmu.checked = false; rmu.style.display = ''; }
                                if (rtpl) { rtpl.checked = false; rtpl.style.display = ''; }
                            }
                            addQForm.reset();
                            resetMatchingBuilder();
                            if (qTypeSelector) {
                                qTypeSelector.value = 'multiple_choice';
                                qTypeSelector.dispatchEvent(new Event('change'));
                            }
                            const qTextInput = addQForm.querySelector('textarea[name="question_text"]');
                            if (qTextInput instanceof HTMLElement) qTextInput.focus();
                            return;
                        }

                        if (addQExistingList && data?.question) {
                            const idx = addQExistingList.querySelectorAll('.qm-q-card').length;
                            addQExistingList.appendChild(renderExistingQuizQuestion(data.question, idx));
                            updateQuestionCount();
                        }
                        if (addQExistingEmpty) addQExistingEmpty.style.display = 'none';

                        if (mode === 'next') {
                            addQForm.reset();
                            resetMatchingBuilder();
                            if (qTypeSelector) qTypeSelector.value = 'multiple_choice';
                            qTypeSelector?.dispatchEvent(new Event('change'));
                            const qTextInput = addQForm.querySelector('textarea[name="question_text"]');
                            if (qTextInput instanceof HTMLElement) qTextInput.focus();
                            return;
                        }

                        closeModals();
                        window.location.reload();
                    } catch (err) {
                        if (addQError) {
                            addQError.textContent = err?.message || 'Failed to save question.';
                            addQError.style.display = 'block';
                        }
                    } finally {
                        submitter.disabled = false;
                        submitter.textContent = originalText;
                    }
                });
            }

            const scheduleModalEl = document.getElementById('modal-schedule-quiz');
            const scheduleFormEl = document.getElementById('form-schedule-quiz');
            const closeScheduleModal = () => {
                scheduleModalEl?.classList.remove('open');
                document.body.style.overflow = '';
            };
            scheduleModalEl?.querySelectorAll('[data-schedule-close]').forEach((el) => {
                el.addEventListener('click', closeScheduleModal);
            });
            document.querySelectorAll('[data-schedule-quiz]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!scheduleModalEl || !scheduleFormEl) return;
                    const id = btn.getAttribute('data-schedule-quiz');
                    scheduleFormEl.action = `/tenant/lms/quizzes/${id}`;
                    const co = document.getElementById('sched-quiz-opens');
                    const cc = document.getElementById('sched-quiz-closes');
                    const cu = document.getElementById('sched-cover-url');
                    const cs = document.getElementById('sched-show-score');
                    if (co) co.value = btn.getAttribute('data-opens') || '';
                    if (cc) cc.value = btn.getAttribute('data-closes') || '';
                    if (cu) cu.value = btn.getAttribute('data-cover-url') || '';
                    if (cs) cs.checked = (btn.getAttribute('data-show-score') || '1') === '1';
                    scheduleModalEl.classList.add('open');
                    document.body.style.overflow = 'hidden';
                });
            });

            // AJAX Form Submission with Progress
            document.querySelectorAll('.lms-upload-form').forEach(form => {
                if (form.classList.contains('lms-quiz-create-manual')) return;
                // Only apply to forms that have a file input
                if (!form.querySelector('input[type="file"]')) return;

                form.addEventListener('submit', (e) => {
                    const fileInput = form.querySelector('input[type="file"]');
                    // Only use AJAX if a file is actually selected
                    if (!fileInput || !fileInput.files.length) return;

                    e.preventDefault();

                    const formData = new FormData(form);
                    const xhr = new XMLHttpRequest();
                    const progressContainer = form.querySelector('.lms-upload-progress-container');
                    const progressBar = form.querySelector('.lms-upload-progress-bar');
                    const progressText = form.querySelector('.lms-upload-percentage');
                    const submitBtn = form.querySelector('button[type="submit"]');
                    const btnText = form.querySelector('.lms-btn-text');

                    // If this is an inline form without the progress container, we might want to add it or just let it submit normally.
                    // For now, let's focus on the main modal form which I've already updated.
                    if (!progressContainer) {
                        form.submit();
                        return;
                    }

                    xhr.upload.addEventListener('progress', (event) => {
                        if (event.lengthComputable) {
                            const percent = Math.round((event.loaded / event.total) * 100);
                            progressBar.style.width = percent + '%';
                            progressText.textContent = percent + '%';
                        }
                    });

                    xhr.addEventListener('load', () => {
                        if (xhr.status >= 200 && xhr.status < 300) {
                            // Success - reload the page to show new resource
                            window.location.reload();
                        } else {
                            // Error handling
                            alert('Upload failed. Please try again.');
                            progressContainer.style.display = 'none';
                            submitBtn.disabled = false;
                            if (btnText) btnText.textContent = 'Add Resource';
                        }
                    });

                    xhr.addEventListener('error', () => {
                        alert('An error occurred during upload.');
                        progressContainer.style.display = 'none';
                        submitBtn.disabled = false;
                    });

                    xhr.open('POST', form.action);
                    // Important for Laravel CSRF
                    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                    
                    // Show progress UI
                    progressContainer.style.display = 'block';
                    submitBtn.disabled = true;
                    if (btnText) btnText.textContent = 'Uploading...';                xhr.send(formData);
                });
            });
        })();
    </script>
    <script>
        (function () {
            const gradeLinkOptsUrl = @json(url('/api/tenant/lms/classes/' . $classGroup->id . '/' . $subject->id . '/grade-scheme-link-options'));
            const gradeLinkPostUrl = @json(url('/api/tenant/grade-scheme-items/link-lms-quiz'));
            const classGroupId = {{ (int) $classGroup->id }};
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

            const modal = document.getElementById('modal-link-quiz-grade');
            const select = document.getElementById('lms-link-grade-scheme-select');
            const titleEl = document.getElementById('lms-link-grade-quiz-title');
            const msgEl = document.getElementById('lms-link-grade-message');
            const submitBtn = document.getElementById('lms-link-grade-submit');
            let currentQuizId = null;

            function closeLinkModal() {
                if (!modal) return;
                modal.classList.remove('open');
                document.body.style.overflow = '';
                currentQuizId = null;
            }

            modal?.querySelectorAll('[data-modal-close]').forEach((el) => {
                el.addEventListener('click', closeLinkModal);
            });

            document.querySelectorAll('.lms-link-quiz-to-grade-btn').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    if (!modal || !select || !titleEl || !msgEl) return;
                    currentQuizId = btn.getAttribute('data-quiz-id');
                    titleEl.textContent = btn.getAttribute('data-quiz-title') || ('Quiz #' + currentQuizId);
                    msgEl.textContent = '';
                    msgEl.style.color = '';
                    select.innerHTML = '<option value="">Loading…</option>';

                    modal.classList.add('open');
                    document.body.style.overflow = 'hidden';

                    try {
                        const res = await fetch(gradeLinkOptsUrl, {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            credentials: 'same-origin',
                        });
                        const json = await res.json();
                        select.innerHTML = '';
                        const rows = json.data || [];
                        if (!res.ok) {
                            select.innerHTML = '<option value="">—</option>';
                            msgEl.textContent = json.message || 'Could not load grade components.';
                            msgEl.style.color = '#b91c1c';
                            return;
                        }
                        if (rows.length === 0) {
                            select.innerHTML = '<option value="">No components — configure Offering grade schemes (same term)</option>';
                            msgEl.textContent = 'An admin must define weighted components for this subject offering first.';
                            return;
                        }
                        rows.forEach((opt) => {
                            const o = document.createElement('option');
                            o.value = String(opt.scheme_item_id);
                            let t = opt.label + ' (' + opt.weight_percent + '%)';
                            if (opt.section_label) {
                                t = opt.section_label + ' — ' + t;
                            }
                            if (opt.semester_name) t += ' · ' + opt.semester_name;
                            if (opt.lms_quiz_id) {
                                t += ' → currently: ' + (opt.linked_quiz_title || ('Quiz #' + opt.lms_quiz_id));
                            }
                            o.textContent = t;
                            select.appendChild(o);
                        });
                    } catch (e) {
                        select.innerHTML = '<option value="">—</option>';
                        msgEl.textContent = 'Network error loading options.';
                        msgEl.style.color = '#b91c1c';
                    }
                });
            });

            submitBtn?.addEventListener('click', async () => {
                if (!currentQuizId || !select || !msgEl) return;
                const schemeItemId = select.value;
                if (!schemeItemId) {
                    msgEl.textContent = 'Select a grade component.';
                    msgEl.style.color = '#b91c1c';
                    return;
                }
                msgEl.textContent = '';
                submitBtn.disabled = true;
                try {
                    const res = await fetch(gradeLinkPostUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({
                            class_group_id: classGroupId,
                            scheme_item_id: parseInt(schemeItemId, 10),
                            lms_quiz_id: parseInt(currentQuizId, 10),
                        }),
                    });
                    const json = await res.json();
                    if (res.ok) {
                        msgEl.style.color = '#166534';
                        msgEl.textContent = json.message || 'Linked.';
                        setTimeout(() => {
                            closeLinkModal();
                            window.location.reload();
                        }, 600);
                    } else {
                        msgEl.style.color = '#b91c1c';
                        msgEl.textContent = json.message || 'Could not link.';
                    }
                } catch (e) {
                    msgEl.style.color = '#b91c1c';
                    msgEl.textContent = 'Network error.';
                } finally {
                    submitBtn.disabled = false;
                }
            });
        })();
    </script>
    @endpush