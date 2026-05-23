@extends('layouts.app')

@section('title', 'Lessons - School Portal')

@section('content')
@include('tenant.partials.tenant-mock-ui')
<div class="app-shell tenant-ui-mock">
    @include('tenant.partials.sidebar', ['active' => 'class', 'sidebarClass' => 'sidebar--edu-mock'])

    <div class="main-content">
        @include('tenant.partials.mock-topbar')

        <main class="page-body">
            @php
                $modulesList = ($modules ?? collect())->values();
                $lessonsList = ($lessons ?? collect())->values();
                $lessonResourceCount = $lessonsList->sum(fn($ls) => collect($ls->modules ?? [])->count());
                $totalResources = $modulesList->count() + $lessonResourceCount;
            @endphp

            <div class="mdl-breadcrumb">
                <a href="{{ url('/tenant/dashboard') }}">Dashboard</a>
                <span class="mdl-bread-sep">›</span>
                <a href="{{ url('/tenant/class') }}">Classes</a>
                <span class="mdl-bread-sep">›</span>
                <span>{{ $classGroup->name ?? 'Class' }}</span>
                <span class="mdl-bread-sep">›</span>
                <span>{{ $subject->code ?? 'SUBJ' }}</span>
            </div>

            <div class="mdl-course-head">
                <div class="mdl-course-head-main">
                    <div class="mdl-course-head-badges">
                        <span class="mdl-course-kicker">{{ $subject->code ?? 'SUBJ' }}</span>
                        <span class="mdl-course-chip">{{ $classGroup->name ?? 'Class' }}</span>
                    </div>
                    <h1 class="mdl-course-title">{{ $subject->title ?? 'Lessons' }}</h1>
                    @if (($courseTeachers ?? collect())->isNotEmpty())
                        <div class="mdl-course-teacher">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            {{ ($courseTeachers->count() === 1) ? 'Teacher' : 'Teachers' }}:
                            <span class="mdl-course-teacher-names">{{ $courseTeachers->pluck('full_name')->filter()->join(', ') }}</span>
                        </div>
                    @endif
                </div>
                <div class="mdl-course-head-meta">
                    <span class="mdl-pill">{{ $totalResources }} resources</span>
                </div>
            </div>

            @if (session('status'))
                <div class="alert success">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            <div class="mdl-layout">
                <aside class="mdl-side">
                    <div class="mdl-block">
                        <div class="mdl-block-title">Course index</div>
                        <div class="mdl-nav">
                            @if($showStudentReleasedGradesPanel ?? false)
                                <div class="mdl-nav-group-label">Grades</div>
                                <a class="mdl-nav-item" href="#section-my-scores">My scores</a>
                            @endif
                            <div class="mdl-nav-group-label">General</div>
                            <a class="mdl-nav-item active" href="#section-general">General</a>
                            <div class="mdl-nav-group-label">Modules</div>
                            @forelse ($lessonsList as $lesson)
                                <a class="mdl-nav-item" href="#lesson-{{$lesson->id}}">{{ $lesson->title }}</a>
                            @empty
                                <span class="mdl-nav-empty">No modules yet</span>
                            @endforelse
                            @if ($modulesList->isNotEmpty())
                                <a class="mdl-nav-item" href="#section-resources">Resources</a>
                            @endif
                        </div>
                    </div>
                    <div class="mdl-block">
                        <div class="mdl-block-title">Course</div>
                        <div class="mdl-side-meta">
                            <div><span class="mdl-side-label">Class</span> <span class="mdl-side-value">{{ $classGroup->name ?? '—' }}</span></div>
                            <div><span class="mdl-side-label">Subject</span> <span class="mdl-side-value">{{ $subject->code ?? '—' }}</span></div>
                        </div>
                    </div>
                    @if($showStudentReleasedGradesPanel ?? false)
                    <div class="mdl-side-scores-wrap">
                    <div class="mdl-section" id="section-my-scores">
                        <button class="mdl-section-head" type="button" data-accordion-btn>
                            <span>My scores</span>
                            <svg class="mdl-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                        </button>
                        <div class="mdl-section-body" data-accordion-panel>
                            @php
                                $bd = $studentGradeBreakdown ?? null;
                                $fmtW = static function ($v): string {
                                    if ($v === null) {
                                        return '';
                                    }
                                    $f = (float) $v;
                                    if (abs($f) < 0.0000001) {
                                        return '0';
                                    }

                                    return rtrim(rtrim(number_format($f, 2, '.', ''), '0'), '.');
                                };
                            @endphp
                            @if(($bd !== null && (!empty($bd['sections']) || !empty($bd['flat_components']) || $bd['overall_value'] !== null)) || !empty($studentQuizAttemptsByQuizId))
                                @if($bd !== null && $bd['overall_value'] !== null)
                                    <div style="margin-bottom: 14px; padding: 14px 16px; background: linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 100%); border: 1px solid #bbf7d0; border-radius: 12px;">
                                        <div style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; color: #166534;">Course grade (computed)</div>
                                        <div style="font-size: 1.5rem; font-weight: 800; color: #15803d; margin-top: 4px;">{{ $bd['overall_value'] }}</div>
                                    </div>
                                @endif

                                @if($bd !== null && !empty($bd['sections']))
                                    @foreach($bd['sections'] as $sec)
                                        <div style="margin-bottom: 16px; padding: 14px 16px; border: 1px solid #e2e8f0; border-radius: 12px; background: #fff;">
                                            <div style="display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 8px;">
                                                <div style="font-weight: 800; color: #0f172a;">{{ $sec['label'] }}</div>
                                                <div style="font-size: 0.82rem; color: #64748b;">
                                                    <span>Of course: <strong>{{ $fmtW($sec['course_weight_percent'] ?? 0) }}%</strong></span>
                                                    @if(($sec['section_average_percent'] ?? null) !== null)
                                                        <span style="margin-left: 10px;">Section avg: <strong>{{ $fmtW($sec['section_average_percent']) }}%</strong></span>
                                                    @endif
                                                </div>
                                            </div>
                                            @if(!empty($sec['items']))
                                                <table style="width:100%; border-collapse: collapse; margin-top: 12px; font-size: 0.88rem;">
                                                    <thead>
                                                        <tr style="text-align:left; color:#64748b; font-size:0.72rem; text-transform:uppercase;">
                                                            <th style="padding:8px 6px; border-bottom:1px solid #f1f5f9;">Component</th>
                                                            <th style="padding:8px 6px; border-bottom:1px solid #f1f5f9;">Weight</th>
                                                            <th style="padding:8px 6px; border-bottom:1px solid #f1f5f9;">Score</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($sec['items'] as $it)
                                                            <tr>
                                                                <td style="padding:10px 6px; border-bottom:1px solid #f8fafc;">{{ $it['label'] }}</td>
                                                                <td style="padding:10px 6px; border-bottom:1px solid #f8fafc;">{{ $fmtW($it['item_weight_percent'] ?? 0) }}%</td>
                                                                <td style="padding:10px 6px; border-bottom:1px solid #f8fafc;">
                                                                    @if(($it['score'] ?? null) !== null || ($it['max'] ?? null) !== null)
                                                                        <strong>{{ $it['score'] ?? '—' }}</strong>
                                                                        @if(($it['max'] ?? null) !== null)
                                                                            <span style="color:#64748b;"> / {{ $it['max'] }}</span>
                                                                        @endif
                                                                    @else
                                                                        <span style="color:#94a3b8;">—</span>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            @endif
                                        </div>
                                    @endforeach
                                @elseif($bd !== null && !empty($bd['flat_components']))
                                    <div style="padding: 14px 16px; border: 1px solid #e2e8f0; border-radius: 12px; margin-bottom: 16px;">
                                        <div style="font-weight: 800; margin-bottom: 10px; color: #0f172a;">Grade components</div>
                                        <table style="width:100%; border-collapse: collapse; font-size: 0.88rem;">
                                            <thead>
                                                <tr style="text-align:left; color:#64748b; font-size:0.72rem; text-transform:uppercase;">
                                                    <th style="padding:8px 6px; border-bottom:1px solid #f1f5f9;">Component</th>
                                                    <th style="padding:8px 6px; border-bottom:1px solid #f1f5f9;">Weight</th>
                                                    <th style="padding:8px 6px; border-bottom:1px solid #f1f5f9;">Score</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($bd['flat_components'] as $it)
                                                    <tr>
                                                        <td style="padding:10px 6px; border-bottom:1px solid #f8fafc;">{{ $it['label'] }}</td>
                                                        <td style="padding:10px 6px; border-bottom:1px solid #f8fafc;">{{ $fmtW($it['item_weight_percent'] ?? 0) }}%</td>
                                                        <td style="padding:10px 6px; border-bottom:1px solid #f8fafc;">
                                                            @if(($it['score'] ?? null) !== null || ($it['max'] ?? null) !== null)
                                                                <strong>{{ $it['score'] ?? '—' }}</strong>
                                                                @if(($it['max'] ?? null) !== null)
                                                                    <span style="color:#64748b;"> / {{ $it['max'] }}</span>
                                                                @endif
                                                            @else
                                                                <span style="color:#94a3b8;">—</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @elseif($bd === null)
                                    <p class="text-muted" style="margin: 0 0 12px; font-size: 0.9rem;">No formal grade sheet is available for this class yet. Quiz results below still apply.</p>
                                @endif

                                @if(!empty($studentQuizAttemptsByQuizId))
                                    <div style="font-weight: 800; font-size: 0.85rem; color: #334155; margin: 12px 0 8px;">Quiz attempts</div>
                                    <ul style="margin: 0; padding-left: 1.15rem; font-size: 0.88rem; color: #475569;">
                                        @foreach($studentQuizAttemptsByQuizId as $qid => $att)
                                            @php
                                                $quizTitle = $att->quiz?->title ?? ('Quiz #'.$qid);
                                                $showNums = (bool) ($att->quiz?->show_score_to_students ?? true);
                                            @endphp
                                            <li style="margin-bottom: 6px;">
                                                <strong>{{ $quizTitle }}</strong>
                                                —
                                                @if($att->status === 'graded')
                                                    @if($showNums && $att->max_score !== null)
                                                        {{ $att->score }}/{{ $att->max_score }}
                                                    @else
                                                        Graded
                                                    @endif
                                                @elseif($att->status === 'submitted')
                                                    Awaiting grade
                                                @elseif($att->status === 'in_progress')
                                                    In progress
                                                @else
                                                    {{ $att->status }}
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            @else
                                <div class="empty-state" style="padding:12px 0;">
                                    <p class="text-muted" style="margin:0;">No scores recorded yet. Complete quizzes or wait for your teacher to enter grades.</p>
                                </div>
                            @endif
                        </div>
                    </div>
                    </div>
                    @endif
                </aside>

                <section class="mdl-main">
                    <div class="mdl-section" id="section-general">
                        <button class="mdl-section-head" type="button" data-accordion-btn>
                            <span>General</span>
                            <svg class="mdl-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                        </button>
                        <div class="mdl-section-body" data-accordion-panel>
                            <div class="mdl-info mdl-info--item">
                                <div class="mdl-info-icon" aria-hidden="true">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 10.5L12 3l9 7.5"/><path d="M5 9.5V20h14V9.5"/></svg>
                                </div>
                                <div>
                                <div class="mdl-info-title">Welcome</div>
                                <div class="mdl-info-text">All course materials from your teacher will appear under Resources.</div>
                                </div>
                            </div>

                            <div style="margin-top: 12px;">
                                @if (!empty($classroomMeeting?->meet_link))
                                    @php
                                        $meetTz = config('app.timezone');
                                        $meetJoinUrl = url("/tenant/classes/{$classGroup->id}/{$subject->id}/meet-join");
                                        $hasMeetSchedule = $classroomMeeting->scheduled_start && $classroomMeeting->scheduled_end;
                                        $meetJoinAllowed = $classroomMeeting->isOpenForStudentJoin();
                                        $studentJoinDeadline = $hasMeetSchedule ? $classroomMeeting->studentJoinDeadline() : null;
                                        $lateEntryClosed = $hasMeetSchedule
                                            && $classroomMeeting->restrictsLateEntry()
                                            && $studentJoinDeadline
                                            && now()->gt($studentJoinDeadline)
                                            && $classroomMeeting->scheduled_end
                                            && now()->lte($classroomMeeting->scheduled_end);
                                    @endphp
                                    <div class="mdl-info" style="background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%); border: 1px solid #c7d2fe; padding: 20px;">
                                        <div style="display: flex; align-items: flex-start; gap: 14px;">
                                            <div style="width: 48px; height: 48px; background: linear-gradient(135deg, #4F46E5 0%, #7c3aed 100%); border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2">
                                                    <path d="M15 10l5 5-5 5"/>
                                                    <path d="M4 4v7a4 4 0 0 0 4 4h12"/>
                                                </svg>
                                            </div>
                                            <div style="flex: 1; min-width: 0;">
                                                <div style="font-weight: 800; font-size: 1rem; color: #1e293b;">{{ $classroomMeeting->title }}</div>
                                                @if ($classroomMeeting->description)
                                                    <div style="margin-top: 6px; font-size: 0.85rem; color: #4b5563; line-height: 1.5;">{{ Str::limit($classroomMeeting->description, 120) }}</div>
                                                @endif
                                                @if ($classroomMeeting->scheduled_start || $classroomMeeting->scheduled_end)
                                                    <div style="margin-top: 12px; padding: 12px 14px; background: rgba(255,255,255,0.85); border: 1px solid #a5b4fc; border-radius: 10px;">
                                                        <div style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #4338ca; margin-bottom: 10px;">When the meet runs</div>
                                                        <div style="font-size: 0.68rem; color: #94a3b8; margin-bottom: 8px; line-height: 1.35;">Times use the school’s configured timezone: <strong style="color:#64748b;">{{ config('app.timezone') }}</strong></div>
                                                        @if ($classroomMeeting->scheduled_start)
                                                            <div style="font-size: 0.9rem; color: #0f172a; margin-bottom: 6px; line-height: 1.45;">
                                                                <span style="color:#64748b; font-weight: 700; display: inline-block; min-width: 3.25rem;">Opens</span>
                                                                {{ $classroomMeeting->scheduled_start->copy()->timezone($meetTz)->format('l, M j, Y \a\t g:i A') }}
                                                            </div>
                                                        @endif
                                                        @if ($classroomMeeting->scheduled_end)
                                                            <div style="font-size: 0.9rem; color: #0f172a; line-height: 1.45;">
                                                                <span style="color:#64748b; font-weight: 700; display: inline-block; min-width: 3.25rem;">Ends</span>
                                                                {{ $classroomMeeting->scheduled_end->copy()->timezone($meetTz)->format('l, M j, Y \a\t g:i A') }}
                                                            </div>
                                                        @endif
                                                        @if ($classroomMeeting->restrictsLateEntry() && $studentJoinDeadline)
                                                            <div style="font-size: 0.82rem; color: #b45309; margin-top: 10px; padding-top: 10px; border-top: 1px dashed #fcd34d; line-height: 1.45;">
                                                                <span style="font-weight: 800;">Last time to join (students):</span>
                                                                {{ $studentJoinDeadline->copy()->timezone($meetTz)->format('l, M j, Y \a\t g:i A') }}
                                                            </div>
                                                        @endif
                                                    </div>
                                                @else
                                                    <div style="margin-top: 12px; padding: 10px 12px; background: rgba(255,255,255,0.55); border: 1px dashed #c7d2fe; border-radius: 10px; font-size: 0.82rem; color: #64748b; line-height: 1.45;">
                                                        Your teacher must set both a start and end time before you can join. The Meet link is hidden until the scheduled window opens.
                                                    </div>
                                                @endif
                                                <div style="margin-top: 16px;">
                                                    @if ($meetJoinAllowed)
                                                        <a href="{{ $meetJoinUrl }}" target="_blank" rel="noopener noreferrer" style="background: linear-gradient(135deg, #4F46E5 0%, #7c3aed 100%); color: #fff; border: none; display: inline-flex; align-items: center; gap: 8px; padding: 12px 22px; font-weight: 700; text-decoration: none; border-radius: 10px; font-size: 0.9rem;">
                                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                                                            Join Google Meet
                                                        </a>
                                                        <div style="margin-top: 10px; font-size: 0.78rem; color: #64748b; line-height: 1.45; max-width: 36rem;">
                                                            If Google Meet shows <strong style="color:#475569;">Ask to join</strong>, wait on that screen—your teacher (the meeting host) can admit you from their Meet window.
                                                        </div>
                                                    @elseif ($hasMeetSchedule)
                                                        @if (now()->lt($classroomMeeting->scheduled_start))
                                                            <span style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 22px; font-weight: 700; border-radius: 10px; font-size: 0.9rem; background: #e2e8f0; color: #475569; cursor: not-allowed; user-select: none;">
                                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                                                Join opens when the meeting starts
                                                            </span>
                                                            <div style="margin-top: 8px; font-size: 0.8rem; color: #64748b;">The Meet link is not available yet.</div>
                                                        @elseif ($classroomMeeting->hasScheduledMeetEnded())
                                                            <span style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 22px; font-weight: 700; border-radius: 10px; font-size: 0.9rem; background: #e2e8f0; color: #64748b; cursor: not-allowed; user-select: none;">
                                                                Meeting ended
                                                            </span>
                                                            <div style="margin-top: 8px; font-size: 0.8rem; color: #64748b;">The join link is no longer available.</div>
                                                        @elseif ($lateEntryClosed)
                                                            <span style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 22px; font-weight: 700; border-radius: 10px; font-size: 0.9rem; background: #e2e8f0; color: #92400e; cursor: not-allowed; user-select: none;">
                                                                Late entry closed
                                                            </span>
                                                            <div style="margin-top: 8px; font-size: 0.8rem; color: #64748b;">Your teacher only allowed joining within {{ (int) $classroomMeeting->late_entry_minutes }} minutes after the class started. Ask your teacher if you still need access.</div>
                                                        @else
                                                            <span style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 22px; font-weight: 700; border-radius: 10px; font-size: 0.9rem; background: #e2e8f0; color: #64748b;">Join unavailable</span>
                                                        @endif
                                                    @else
                                                        <span style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 22px; font-weight: 700; border-radius: 10px; font-size: 0.9rem; background: #e2e8f0; color: #64748b; cursor: not-allowed; user-select: none;">
                                                            Join unavailable
                                                        </span>
                                                        <div style="margin-top: 8px; font-size: 0.8rem; color: #64748b;">Set both start and end times on this meeting to enable student access during that window.</div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div class="mdl-info mdl-info--item" style="background:#f8fafc;">
                                        <div class="mdl-info-icon" aria-hidden="true">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 18v3"/></svg>
                                        </div>
                                        <div>
                                            <div class="mdl-info-title">Classroom meeting</div>
                                            <div class="mdl-info-text">Your teacher will post a Google Meet link for this class.</div>
                                        </div>
                                    </div>
                                @endif

                                @php
                                    $attendanceOpen = (bool) (($attendanceStatus['is_open'] ?? false) === true);
                                    $attendanceCloseAt = isset($attendanceStatus['effective_close_at']) ? \Illuminate\Support\Carbon::parse((string) $attendanceStatus['effective_close_at']) : null;
                                    $alreadyMarked = (bool) (($attendanceStatus['student_marked'] ?? false) === true);
                                @endphp
                                <div class="mdl-info mdl-info--item" style="margin-top:12px; background:#f8fafc; border:1px solid #e2e8f0;">
                                    <div class="mdl-info-icon" aria-hidden="true">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg>
                                    </div>
                                    <div style="flex:1;">
                                        <div class="mdl-info-title">Attendance</div>
                                        @if ($attendanceOpen && ! $alreadyMarked)
                                            <div class="mdl-info-text" style="margin-bottom:8px;">Attendance is open until <strong>{{ $attendanceCloseAt?->timezone(config('app.timezone'))->format('M j, Y g:i A') }}</strong>.</div>
                                            <form method="POST" action="{{ url('/tenant/classes/'.$classGroup->id.'/'.$subject->id.'/attendance/mark') }}">
                                                @csrf
                                                <button type="submit" class="btn sm primary" style="border:none;">Mark Present</button>
                                            </form>
                                        @elseif ($alreadyMarked)
                                            <div class="mdl-info-text">You are marked present for this attendance window.</div>
                                        @elseif (!empty($attendanceStatus))
                                            <div class="mdl-info-text">Attendance is closed. Wait for your teacher to open the next attendance window.</div>
                                        @else
                                            <div class="mdl-info-text">Attendance has not been opened yet.</div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    @foreach ($lessonsList as $lesson)
                        <div class="mdl-section" id="lesson-{{$lesson->id}}">
                            <button class="mdl-section-head" type="button" data-accordion-btn>
                                <span>{{ $lesson->title }}</span>
                                <svg class="mdl-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                            </button>
                            <div class="mdl-section-body" data-accordion-panel>
                                @if (collect($lesson->modules)->isEmpty())
                                    <div class="empty-state" style="padding:18px;">
                                        <p class="text-muted" style="margin:0;">No resources in this lesson yet.</p>
                                    </div>
                                @else
                                    <div class="mdl-resources">
                                        @foreach ($lesson->modules as $m)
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
                                                            <div class="mdl-resource-preview image">
                                                                <img src="{{ Storage::url($m->file_path) }}" alt="{{ $m->title }}" loading="lazy">
                                                            </div>
                                                        @elseif(str_contains($m->mime_type ?? '', 'video'))
                                                        <div class="mdl-resource-preview video">
                                                            <video controls preload="metadata">
                                                                <source src="{{ Storage::url($m->file_path) }}" type="{{ $m->mime_type }}">
                                                                Your browser does not support the video tag.
                                                            </video>
                                                        </div>
                                                    @endif
                                                @endif
                                            </div>
                                            <div class="mdl-resource-actions">
                                                @if($m->type === 'link')
                                                    <button type="button" class="btn sm ghost" data-view-embed="{{ $m->content }}" data-embed-title="{{ $m->title }}">Open in LMS</button>
                                                    <a href="{{ $m->content }}" target="_blank" rel="noopener noreferrer" class="btn sm ghost">Visit Link</a>
                                                @elseif($m->type === 'doc')
                                                    <button type="button" class="btn sm ghost" data-view-doc="{{ $m->id }}" data-doc-title="{{ $m->title }}" data-doc-content='@json((string) ($m->content ?? ""))'>View Doc</button>
                                                @elseif($m->type === 'file')
                                                    @php
                                                        $resourceViewUrl = url('/tenant/lms/modules/' . $m->id . '/view');
                                                        $fileMime = strtolower((string) ($m->mime_type ?? ''));
                                                        $lessonOrigLower = strtolower((string) ($m->original_name ?? ''));
                                                        $isLessonPdfFile = str_contains($fileMime, 'pdf');
                                                        $isLessonOfficeFile = (
                                                            str_contains($fileMime, 'wordprocessingml')
                                                            || str_contains($fileMime, 'msword')
                                                            || str_contains($fileMime, 'spreadsheetml')
                                                            || str_contains($fileMime, 'ms-excel')
                                                            || str_contains($fileMime, 'excel')
                                                            || str_contains($fileMime, 'presentationml')
                                                            || str_contains($fileMime, 'powerpoint')
                                                        );
                                                        $isLessonDocxFile = (
                                                            str_contains($fileMime, 'wordprocessingml')
                                                            || str_ends_with($lessonOrigLower, '.docx')
                                                        );
                                                        $isLessonOfficeEmbedFile = $isLessonOfficeFile && ! $isLessonDocxFile;
                                                        $lessonCanDl = (($m->file_access_mode ?? 'downloadable') !== 'view_only');
                                                    @endphp
                                                    @if($isLessonPdfFile)
                                                        <button type="button" class="btn sm ghost" data-lms-file-preview="{{ $resourceViewUrl }}" data-preview-kind="pdf" data-file-label="{{ e($m->title) }}" data-file-name="{{ e($m->original_name ?: basename((string) $m->file_path)) }}" data-can-download="{{ $lessonCanDl ? '1' : '0' }}" data-download-url="{{ url('/tenant/lms/modules/' . $m->id . '/download') }}">View Book</button>
                                                    @elseif($isLessonDocxFile)
                                                        <button type="button" class="btn sm ghost" data-lms-file-preview="{{ $resourceViewUrl }}" data-preview-kind="docx" data-file-label="{{ e($m->title) }}" data-file-name="{{ e($m->original_name ?: basename((string) $m->file_path)) }}" data-can-download="{{ $lessonCanDl ? '1' : '0' }}" data-download-url="{{ url('/tenant/lms/modules/' . $m->id . '/download') }}">View Document</button>
                                                    @elseif($isLessonOfficeEmbedFile)
                                                        <button type="button" class="btn sm ghost" data-lms-file-preview="{{ $resourceViewUrl }}" data-preview-kind="office_embed" data-file-label="{{ e($m->title) }}" data-file-name="{{ e($m->original_name ?: basename((string) $m->file_path)) }}" data-can-download="{{ $lessonCanDl ? '1' : '0' }}" data-download-url="{{ url('/tenant/lms/modules/' . $m->id . '/download') }}">View Document</button>
                                                    @else
                                                        <a href="{{ $resourceViewUrl }}" target="_blank" rel="noopener" class="btn sm ghost">Open File</a>
                                                    @endif
                                                    @if (($m->file_access_mode ?? 'downloadable') !== 'view_only')
                                                        <a href="{{ url('/tenant/lms/modules/' . $m->id . '/download') }}" class="btn sm ghost">Download</a>
                                                    @endif
                                                @endif
                                            </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                @if (isset($lesson->quizzes) && $lesson->quizzes->isNotEmpty())
                                    <div class="lms-quiz-list" style="margin-top: 12px; border-top: 1px solid #eef2f7; padding-top: 12px;">
                                        @foreach ($lesson->quizzes as $quiz)
                                            @php
                                                $quizOpen = $quiz->isAccessibleByStudentNow();
                                            @endphp
                                            <div class="mdl-resource quiz-type" style="border-left: 4px solid #10B981;">
                                                <div class="mdl-resource-icon" style="background: #ecfdf5; color: #10B981;">
                                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                                                </div>
                                                <div class="mdl-resource-main">
                                                    <div class="mdl-resource-title">{{ $quiz->title }}</div>
                                                    <div class="mdl-resource-meta">
                                                        <span class="mdl-tag">{{ $quiz->questions_count }} Questions</span>
                                                        @if($quiz->time_limit_minutes)
                                                            <span class="mdl-tag">{{ $quiz->time_limit_minutes }} mins</span>
                                                        @endif
                                                        @if($quiz->opens_at)
                                                            <span class="mdl-tag">Opens {{ $quiz->opens_at->timezone(config('app.timezone'))->format('M j, g:i A') }}</span>
                                                        @endif
                                                        @if($quiz->closes_at)
                                                            <span class="mdl-tag">Closes {{ $quiz->closes_at->timezone(config('app.timezone'))->format('M j, g:i A') }}</span>
                                                        @endif
                                                        @include('tenant.partials.student-lms-quiz-score-badges', ['quiz' => $quiz, 'studentQuizAttemptsByQuizId' => $studentQuizAttemptsByQuizId ?? []])
                                                    </div>
                                                </div>
                                                <div class="mdl-resource-actions">
                                                    @if($quizOpen)
                                                        <a href="{{ url('/tenant/lms/quizzes/'.$quiz->id) }}" class="btn sm primary" style="background: #10B981; border: none;">Start Quiz</a>
                                                    @else
                                                        <a href="{{ url('/tenant/lms/quizzes/'.$quiz->id) }}" class="btn sm ghost">Open</a>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach

                    @if ($modulesList->isNotEmpty() || (isset($ungroupedQuizzes) && $ungroupedQuizzes->isNotEmpty()))
                    <div class="mdl-section" id="section-resources">
                        <button class="mdl-section-head" type="button" data-accordion-btn>
                            <span>Resources</span>
                            <svg class="mdl-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                        </button>
                        <div class="mdl-section-body" data-accordion-panel>
                            @if ($modulesList->isEmpty() && (!isset($ungroupedQuizzes) || $ungroupedQuizzes->isEmpty()))
                                <div class="empty-state" style="padding:18px;">
                                    <p class="text-muted" style="margin:0;">No resources yet. Check back later for lessons from your teacher.</p>
                                </div>
                            @else
                                @if($modulesList->isNotEmpty())
                                    <div class="mdl-resources">
                                        @foreach ($modulesList as $m)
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
                                                            <div class="mdl-resource-preview image">
                                                                <img src="{{ Storage::url($m->file_path) }}" alt="{{ $m->title }}" loading="lazy">
                                                            </div>
                                                        @elseif(str_contains($m->mime_type ?? '', 'video'))
                                                        <div class="mdl-resource-preview video">
                                                            <video controls preload="metadata">
                                                                <source src="{{ Storage::url($m->file_path) }}" type="{{ $m->mime_type }}">
                                                                Your browser does not support the video tag.
                                                            </video>
                                                        </div>
                                                    @endif
                                                @endif
                                            </div>
                                            <div class="mdl-resource-actions">
                                                @if($m->type === 'link')
                                                    <button type="button" class="btn sm ghost" data-view-embed="{{ $m->content }}" data-embed-title="{{ $m->title }}">Open in LMS</button>
                                                    <a href="{{ $m->content }}" target="_blank" rel="noopener noreferrer" class="btn sm ghost">Visit Link</a>
                                                @elseif($m->type === 'doc')
                                                    <button type="button" class="btn sm ghost" data-view-doc="{{ $m->id }}" data-doc-title="{{ $m->title }}" data-doc-content='@json((string) ($m->content ?? ""))'>View Doc</button>
                                                @elseif($m->type === 'file')
                                                    @php
                                                        $resourceViewUrl = url('/tenant/lms/modules/' . $m->id . '/view');
                                                        $fileMimeUngrouped = strtolower((string) ($m->mime_type ?? ''));
                                                        $ungroupedOrigLower = strtolower((string) ($m->original_name ?? ''));
                                                        $isUngroupedPdfFile = str_contains($fileMimeUngrouped, 'pdf');
                                                        $isUngroupedOfficeFile = (
                                                            str_contains($fileMimeUngrouped, 'wordprocessingml')
                                                            || str_contains($fileMimeUngrouped, 'msword')
                                                            || str_contains($fileMimeUngrouped, 'spreadsheetml')
                                                            || str_contains($fileMimeUngrouped, 'ms-excel')
                                                            || str_contains($fileMimeUngrouped, 'excel')
                                                            || str_contains($fileMimeUngrouped, 'presentationml')
                                                            || str_contains($fileMimeUngrouped, 'powerpoint')
                                                        );
                                                        $isUngroupedDocxFile = (
                                                            str_contains($fileMimeUngrouped, 'wordprocessingml')
                                                            || str_ends_with($ungroupedOrigLower, '.docx')
                                                        );
                                                        $isUngroupedOfficeEmbedFile = $isUngroupedOfficeFile && ! $isUngroupedDocxFile;
                                                        $ungroupedCanDl = (($m->file_access_mode ?? 'downloadable') !== 'view_only');
                                                    @endphp
                                                    @if($isUngroupedPdfFile)
                                                        <button type="button" class="btn sm ghost" data-lms-file-preview="{{ $resourceViewUrl }}" data-preview-kind="pdf" data-file-label="{{ e($m->title) }}" data-file-name="{{ e($m->original_name ?: basename((string) $m->file_path)) }}" data-can-download="{{ $ungroupedCanDl ? '1' : '0' }}" data-download-url="{{ url('/tenant/lms/modules/' . $m->id . '/download') }}">View Book</button>
                                                    @elseif($isUngroupedDocxFile)
                                                        <button type="button" class="btn sm ghost" data-lms-file-preview="{{ $resourceViewUrl }}" data-preview-kind="docx" data-file-label="{{ e($m->title) }}" data-file-name="{{ e($m->original_name ?: basename((string) $m->file_path)) }}" data-can-download="{{ $ungroupedCanDl ? '1' : '0' }}" data-download-url="{{ url('/tenant/lms/modules/' . $m->id . '/download') }}">View Document</button>
                                                    @elseif($isUngroupedOfficeEmbedFile)
                                                        <button type="button" class="btn sm ghost" data-lms-file-preview="{{ $resourceViewUrl }}" data-preview-kind="office_embed" data-file-label="{{ e($m->title) }}" data-file-name="{{ e($m->original_name ?: basename((string) $m->file_path)) }}" data-can-download="{{ $ungroupedCanDl ? '1' : '0' }}" data-download-url="{{ url('/tenant/lms/modules/' . $m->id . '/download') }}">View Document</button>
                                                    @else
                                                        <a href="{{ $resourceViewUrl }}" target="_blank" rel="noopener" class="btn sm ghost">Open File</a>
                                                    @endif
                                                    @if (($m->file_access_mode ?? 'downloadable') !== 'view_only')
                                                        <a href="{{ url('/tenant/lms/modules/' . $m->id . '/download') }}" class="btn sm ghost">Download</a>
                                                    @endif
                                                @endif
                                            </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                @if(isset($ungroupedQuizzes) && $ungroupedQuizzes->isNotEmpty())
                                    <div class="lms-quiz-list" style="{{ $modulesList->isNotEmpty() ? 'margin-top: 12px; border-top: 1px solid #eef2f7; padding-top: 12px;' : '' }}">
                                        @foreach ($ungroupedQuizzes as $quiz)
                                            @php
                                                $quizOpenUg = $quiz->isAccessibleByStudentNow();
                                            @endphp
                                            <div class="mdl-resource quiz-type" style="border-left: 4px solid #10B981;">
                                                <div class="mdl-resource-icon" style="background: #ecfdf5; color: #10B981;">
                                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                                                </div>
                                                <div class="mdl-resource-main">
                                                    <div class="mdl-resource-title">{{ $quiz->title }}</div>
                                                    <div class="mdl-resource-meta">
                                                        <span class="mdl-tag">{{ $quiz->questions_count }} Questions</span>
                                                        @if($quiz->time_limit_minutes)
                                                            <span class="mdl-tag">{{ $quiz->time_limit_minutes }} mins</span>
                                                        @endif
                                                        @if($quiz->opens_at)
                                                            <span class="mdl-tag">Opens {{ $quiz->opens_at->timezone(config('app.timezone'))->format('M j, g:i A') }}</span>
                                                        @endif
                                                        @if($quiz->closes_at)
                                                            <span class="mdl-tag">Closes {{ $quiz->closes_at->timezone(config('app.timezone'))->format('M j, g:i A') }}</span>
                                                        @endif
                                                        @include('tenant.partials.student-lms-quiz-score-badges', ['quiz' => $quiz, 'studentQuizAttemptsByQuizId' => $studentQuizAttemptsByQuizId ?? []])
                                                    </div>
                                                </div>
                                                <div class="mdl-resource-actions">
                                                    @if($quizOpenUg)
                                                        <a href="{{ url('/tenant/lms/quizzes/'.$quiz->id) }}" class="btn sm primary" style="background: #10B981; border: none;">Start Quiz</a>
                                                    @else
                                                        <a href="{{ url('/tenant/lms/quizzes/'.$quiz->id) }}" class="btn sm ghost">Open</a>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            @endif
                        </div>
                    </div>
                    @endif
                </section>
            </div>

            <!-- Modals -->
            <div id="modal-view-pdf" class="mdl-modal">
                <div class="mdl-modal-backdrop"></div>
                <div class="mdl-modal-content" style="max-width: 960px; height: 90vh;">
                    <div class="mdl-modal-header" style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px; flex-wrap:wrap;">
                        <div style="min-width:0;">
                            <h2 class="mdl-modal-title" id="file-preview-modal-title" style="margin:0;">Resource preview</h2>
                            <p id="file-preview-modal-meta" style="margin:4px 0 0; font-size:0.82rem; color:#64748b;"></p>
                        </div>
                        <div style="display:flex; align-items:center; gap:8px; flex-shrink:0;">
                            <a id="lms-file-preview-download-btn" href="#" class="btn sm ghost" style="display:none;">Download file</a>
                            <button type="button" class="mdl-modal-close" data-modal-close>&times;</button>
                        </div>
                    </div>
                    <div id="lms-file-preview-body" class="mdl-modal-body" style="height: calc(100% - 80px); padding: 12px; background: #525659; overflow: hidden; display: flex; flex-direction: column; min-height: 0;">
                        <iframe id="pdf-viewer-frame" src="" title="File preview" style="flex: 1; width: 100%; min-height: 0; border: none; border-radius: 10px; background: #fff; display: none;"></iframe>
                        <div id="lms-docx-loading" style="display: none; flex: 1; align-items: center; justify-content: center; flex-direction: column; background: #fff; border-radius: 10px; color: #64748b; font-size: 0.9rem;">Loading preview…</div>
                        <div id="lms-docx-preview-container" style="display: none; flex: 1; min-height: 0; overflow: auto; border-radius: 10px; background: #fff;"></div>
                        <div id="lms-file-preview-unsupported" style="display: none; flex: 1; align-items: center; justify-content: center; flex-direction: column; padding: 40px; background: #fff; border-radius: 10px; text-align: center; color: #475569;">
                            <p style="margin:0;">This file type cannot be previewed in the browser.</p>
                            <p style="margin:8px 0 0; font-size:0.9rem;">Use <strong>Download file</strong> if available.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div id="modal-view-doc" class="mdl-modal">
                <div class="mdl-modal-backdrop"></div>
                <div class="mdl-modal-content">
                    <div class="mdl-modal-header">
                        <h2 class="mdl-modal-title" id="doc-viewer-title">Document View</h2>
                        <button type="button" class="mdl-modal-close" data-modal-close>&times;</button>
                    </div>
                    <div class="mdl-modal-body" id="doc-viewer-content" style="max-height: 70vh; overflow-y: auto; line-height: 1.6; color: #334155; padding: 24px;">
                        <!-- Content injected via JS -->
                    </div>
                </div>
            </div>

            <div id="modal-view-embed" class="mdl-modal">
                <div class="mdl-modal-backdrop"></div>
                <div class="mdl-modal-content" style="max-width: 1000px; height: 88vh;">
                    <div class="mdl-modal-header">
                        <h2 class="mdl-modal-title" id="embed-viewer-title">External Resource</h2>
                        <button type="button" class="mdl-modal-close" data-modal-close>&times;</button>
                    </div>
                    <div class="mdl-modal-body" style="height: calc(100% - 70px); padding: 0;">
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
        </main>
    </div>
</div>
@endsection

@push('styles')
<style>
    .mdl-breadcrumb {
        font-size: 0.82rem;
        color: var(--muted);
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 14px;
    }
    .mdl-breadcrumb a { color: #2563eb; text-decoration: none; }
    .mdl-breadcrumb a:hover { text-decoration: underline; }
    .mdl-bread-sep { color: #cbd5e1; }

    .mdl-course-head {
        background: #ffffff;
        border: 1px solid color-mix(in srgb, var(--admin-primary, #334155) 12%, #e5e7eb);
        border-radius: 18px;
        padding: 20px 22px;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 18px;
        box-shadow: 0 6px 18px rgba(15,23,42,0.06);
    }
    .mdl-course-head-badges {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 4px;
    }
    .mdl-course-kicker { font-size: 0.78rem; font-weight: 700; color: #1d4ed8; text-transform: uppercase; letter-spacing: 0.04em; }
    .mdl-course-chip {
        font-size: 0.72rem;
        font-weight: 700;
        color: #475569;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 999px;
        padding: 2px 8px;
    }
    .mdl-course-title { margin: 6px 0 0; font-size: 1.6rem; font-weight: 800; color: var(--ink); letter-spacing: -0.01em; }
    .mdl-course-subtitle { margin-top: 4px; color: var(--muted); font-size: 0.9rem; }
    .mdl-course-teacher { margin-top: 8px; font-size: 0.88rem; color: var(--muted); line-height: 1.4; display:flex; align-items:center; gap:6px; }
    .mdl-course-teacher-names { font-weight: 700; color: var(--ink); }
    .mdl-pill {
        display: inline-flex; align-items: center; justify-content: center;
        border-radius: 999px;
        border: 1px solid #bfdbfe;
        background: #eff6ff;
        color: #1d4ed8;
        font-weight: 700;
        font-size: 0.78rem;
        padding: 2px 10px;
        white-space: nowrap;
    }

    .mdl-layout { display: grid; grid-template-columns: 300px 1fr; gap: 18px; align-items: start; }
    @media (max-width: 980px) { .mdl-layout { grid-template-columns: 1fr; } }

    .mdl-side { display: flex; flex-direction: column; gap: 12px; min-width: 0; }
    .mdl-side-scores-wrap {
        min-width: 0;
    }
    .mdl-side-scores-wrap .mdl-section-body {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    .mdl-side-scores-wrap table {
        font-size: 0.78rem;
    }
    .mdl-side-scores-wrap .mdl-section-head {
        padding: 12px 14px;
        font-size: 0.92rem;
    }
    .mdl-block {
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 16px;
        padding: 14px;
        box-shadow: 0 4px 14px rgba(15,23,42,0.05);
    }
    .mdl-block-title { font-weight: 800; color: var(--ink); font-size: 0.95rem; margin-bottom: 10px; }
    .mdl-nav { display: flex; flex-direction: column; gap: 6px; }
    .mdl-nav-group-label {
        margin: 2px 0 2px;
        font-size: 0.66rem;
        font-weight: 800;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: #94a3b8;
        padding: 0 2px;
    }
    .mdl-nav-empty {
        font-size: 0.82rem;
        color: #94a3b8;
        padding: 4px 8px;
    }
    .mdl-nav-item {
        display: flex; align-items: center;
        padding: 10px 11px;
        border-radius: 10px;
        border: 1px solid transparent;
        color: #0f172a;
        text-decoration: none;
        font-size: 0.9rem;
    }
    .mdl-nav-item:hover { background: #f8fafc; border-color: #e2e8f0; }
    .mdl-nav-item.active { background: color-mix(in srgb, var(--admin-primary, #334155) 12%, #ffffff); border-color: color-mix(in srgb, var(--admin-primary, #334155) 36%, #bfdbfe); color: var(--admin-primary, #334155); font-weight: 700; }
    .mdl-side-meta { display: flex; flex-direction: column; gap: 8px; font-size: 0.9rem; }
    .mdl-side-label { color: var(--muted); font-weight: 600; }
    .mdl-side-value { color: var(--ink); font-weight: 700; }

    .mdl-main { display: flex; flex-direction: column; gap: 12px; }
    .mdl-section {
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 5px 16px rgba(15,23,42,0.05);
    }
    .mdl-section-head {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 14px 16px;
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        border: none;
        cursor: pointer;
        font-weight: 800;
        font-size: 0.98rem;
        color: #0f172a;
    }
    .mdl-section-head:hover { background: #f8fafc; }
    .mdl-chevron { color: #64748b; transition: transform .15s ease; }
    .mdl-section.open .mdl-chevron { transform: rotate(180deg); }
    .mdl-section-body { padding: 14px 16px 16px; border-top: 1px solid #eef2f7; display: none; }
    .mdl-section.open .mdl-section-body { display: block; }

    .mdl-info {
        border: 1px solid #e2e8f0;
        background: #fbfdff;
        border-radius: 14px;
        padding: 14px;
        transition: border-color .15s ease, box-shadow .15s ease, transform .15s ease;
    }
    .mdl-info:hover {
        border-color: color-mix(in srgb, var(--admin-primary, #334155) 28%, #dbe3ee);
        box-shadow: 0 10px 20px rgba(15,23,42,0.07);
        transform: translateY(-1px);
    }
    .mdl-info--item {
        display: flex;
        align-items: flex-start;
        gap: 10px;
    }
    .mdl-info-icon {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        border: 1px solid #dbe3ee;
        background: #ffffff;
        color: #64748b;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .mdl-info-title { font-weight: 800; color: #0f172a; margin-bottom: 5px; font-size: 0.95rem; }
    .mdl-info-text { color: #475569; font-size: 0.94rem; line-height: 1.55; }

    .mdl-resources { display: flex; flex-direction: column; gap: 10px; }
    .mdl-resource {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        padding: 12px;
        border-radius: 12px;
        border: 1px solid var(--border);
        background: #fff;
        transition: border-color .15s ease, box-shadow .15s ease, transform .15s ease;
    }
    .mdl-resource:hover {
        border-color: color-mix(in srgb, var(--admin-primary, #334155) 28%, #dbe3ee);
        box-shadow: 0 8px 20px rgba(15,23,42,0.08);
        transform: translateY(-1px);
    }
    .mdl-resource-icon {
        width: 40px; height: 40px;
        border-radius: 10px;
        background: linear-gradient(145deg, #e0f2ff 0%, #dbeafe 100%);
        border: 1px solid rgba(59,130,246,0.25);
        color: #1d4ed8;
        display: flex; align-items: center; justify-content: center;
        flex-shrink: 0;
    }
    .mdl-resource-main { flex: 1; min-width: 0; }
    .mdl-resource-title { font-weight: 800; color: #0f172a; }
    .mdl-resource-desc { margin-top: 4px; color: var(--muted); font-size: 0.9rem; }
    .mdl-resource-meta { margin-top: 8px; display: flex; flex-wrap: wrap; gap: 6px; }
    .mdl-tag {
        font-size: 0.75rem;
        color: #475569;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 999px;
        padding: 2px 8px;
    }
    .mdl-resource-actions { flex-shrink: 0; }

    /* Resource Previews */
    .mdl-resource-preview {
        margin-top: 12px;
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
    }
    .mdl-resource-preview.image img {
        display: block;
        max-width: 100%;
        height: auto;
        max-height: 500px;
        margin: 0 auto;
    }
    .mdl-resource-preview.video video {
        display: block;
        width: 100%;
        max-height: 500px;
        background: #000;
    }
    .mdl-resource-preview.doc {
        padding: 16px;
        font-size: 0.95rem;
        line-height: 1.6;
        color: #334155;
        background: #fff;
        max-height: 400px;
        overflow-y: auto;
    }
    .mdl-resource-preview.pdf iframe {
        display: block;
        border: none;
    }

    /* Modal Styles */
    .mdl-modal {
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
    .mdl-modal.open {
        display: flex;
    }
    .mdl-modal-backdrop {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(15, 23, 42, 0.4);
        backdrop-filter: blur(4px);
    }
    .mdl-modal-content {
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
    .mdl-modal-header {
        padding: 20px 24px;
        background: linear-gradient(180deg, #ffffff 0%, #fafbff 100%);
        border-bottom: 1px solid #eef2f7;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .mdl-modal-title {
        margin: 0;
        font-size: 1.15rem;
        font-weight: 800;
        color: #0f172a;
    }
    .mdl-modal-close {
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
    .mdl-modal-close:hover {
        background: #f1f5f9;
        color: #334155;
    }
    .mdl-modal-body {
        padding: 24px;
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
        const sections = document.querySelectorAll('.mdl-section');
        sections.forEach((s) => {
            if (s.id !== 'section-my-scores') {
                s.classList.add('open');
            }
            const btn = s.querySelector('[data-accordion-btn]');
            if (!btn) return;
            btn.addEventListener('click', () => {
                s.classList.toggle('open');
            });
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

        // Modal Close logic
        const closeModals = () => {
            document.querySelectorAll('.mdl-modal').forEach(modal => {
                modal.classList.remove('open');
            });
            document.body.style.overflow = '';
            resetLmsFilePreviewPanels();
            const embedFrame = document.getElementById('embed-viewer-frame');
            if (embedFrame) embedFrame.src = '';
        };

        document.querySelectorAll('[data-modal-close], .mdl-modal-backdrop').forEach(el => {
            el.addEventListener('click', closeModals);
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeModals();
        });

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
    })();
</script>
@endpush
