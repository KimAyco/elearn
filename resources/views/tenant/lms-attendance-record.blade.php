@extends('layouts.app')

@section('title', 'Attendance Record')

@section('content')
@include('tenant.partials.tenant-mock-ui')
<div class="app-shell tenant-ui-mock">
    @include('tenant.partials.sidebar', ['active' => 'lms', 'sidebarClass' => 'sidebar--edu-mock'])
    <div class="main-content">
        @include('tenant.partials.mock-topbar')
        <main class="page-body lms-attendance-page">
            <div class="att-page-head">
                <div>
                    <div class="att-kicker">Attendance Record</div>
                    <h1>{{ $subject->code ?? 'SUBJ' }} - {{ $classGroup->name ?? 'Class' }}</h1>
                    <p>Total attendance sessions: <strong>{{ (int) ($attendanceSessionCount ?? 0) }}</strong></p>
                </div>
                <a class="att-back" href="{{ url('/tenant/lms/classes/'.$classGroup->id.'/'.$subject->id) }}">Back to class dashboard</a>
            </div>

            <div class="att-grid-wrap">
                <table class="att-grid-table">
                    <thead>
                        <tr>
                            <th class="att-student-col">Student</th>
                            <th class="att-summary-col att-summary-col--present">Present</th>
                            <th class="att-summary-col att-summary-col--absent">Absent</th>
                            @foreach(($attendanceSessionsForGrid ?? collect()) as $sessionRow)
                                <th title="{{ optional($sessionRow->opened_at)->timezone(config('app.timezone'))->format('M j, Y g:i A') }}">
                                    {{ optional($sessionRow->opened_at)->timezone(config('app.timezone'))->format('M j') }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach(($enrolledStudents ?? collect()) as $student)
                            @php
                                $studentAttendance = $attendanceRecordsByStudent[$student->id] ?? ['present_count' => 0, 'absent_count' => 0, 'by_session' => []];
                            @endphp
                            <tr>
                                <td class="att-student-col">
                                    <div class="att-student-name">{{ $student->full_name ?? 'Unknown Student' }}</div>
                                    @if(!empty(data_get($student, 'email')))
                                        <div class="att-student-email">{{ data_get($student, 'email') }}</div>
                                    @endif
                                </td>
                                <td class="att-summary-col att-summary-col--present">{{ (int) ($studentAttendance['present_count'] ?? 0) }}</td>
                                <td class="att-summary-col att-summary-col--absent">{{ (int) ($studentAttendance['absent_count'] ?? 0) }}</td>
                                @foreach(($attendanceSessionsForGrid ?? collect()) as $sessionRow)
                                    @php
                                        $sessionStatus = $studentAttendance['by_session'][$sessionRow->id] ?? ['present' => false];
                                    @endphp
                                    <td class="att-check-col {{ !empty($sessionStatus['present']) ? 'att-check-col--present' : 'att-check-col--absent' }}">
                                        <span class="att-check-indicator">{{ !empty($sessionStatus['present']) ? 'P' : 'A' }}</span>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>
@endsection

@push('styles')
<style>
.tenant-ui-mock .page-body.lms-attendance-page { padding: 20px 24px 32px; }
.att-page-head { display:flex; justify-content:space-between; gap:16px; align-items:flex-start; margin-bottom:14px; }
.att-kicker { font-size:.75rem; font-weight:700; color:#475569; text-transform:uppercase; letter-spacing:.08em; }
.att-page-head h1 { margin:4px 0; font-size:1.3rem; color:#0f172a; }
.att-page-head p { margin:0; color:#64748b; font-size:.88rem; }
.att-back { color:#1d4ed8; font-weight:600; text-decoration:none; }
.att-grid-wrap { max-height:75vh; overflow:auto; border:1px solid #e5e7eb; border-radius:12px; background:#fff; }
.att-grid-table { width:100%; border-collapse:separate; border-spacing:0; min-width:1200px; }
.att-grid-table th,.att-grid-table td { padding:10px 8px; border-bottom:1px solid #e2e8f0; text-align:center; white-space:nowrap; font-size:.78rem; }
.att-grid-table thead th { position:sticky; top:0; z-index:2; background:#f8fafc; color:#334155; font-weight:700; }
.att-student-col { text-align:left !important; position:sticky; left:0; z-index:1; background:#fff; min-width:220px; }
.att-grid-table thead .att-student-col { z-index:3; background:#f8fafc; }
.att-student-name { font-weight:700; color:#0f172a; }
.att-student-email { font-size:.72rem; color:#64748b; margin-top:2px; }
.att-summary-col { min-width:70px; font-weight:700; color:#1e293b; position:sticky; z-index:1; background:#fff; }
.att-grid-table thead .att-summary-col { z-index:3; background:#f8fafc; }
.att-summary-col--present { left:220px; color:#166534; background:#f0fdf4; }
.att-summary-col--absent { left:290px; color:#991b1b; background:#fef2f2; }
.att-grid-table thead .att-summary-col--present { background:#dcfce7; }
.att-grid-table thead .att-summary-col--absent { background:#fee2e2; }
.att-check-col { min-width:56px; }
.att-check-indicator { display:inline-flex; align-items:center; justify-content:center; width:22px; height:22px; border-radius:999px; font-size:.68rem; font-weight:800; }
.att-check-col--present { background:#f0fdf4; color:#166534; }
.att-check-col--present .att-check-indicator { background:#22c55e; color:#fff; }
.att-check-col--absent { background:#fef2f2; color:#991b1b; }
.att-check-col--absent .att-check-indicator { background:#ef4444; color:#fff; }
.att-grid-table tbody tr:hover td { background:#f8fafc; }
.att-grid-table tbody tr:hover .att-student-col,
.att-grid-table tbody tr:hover .att-summary-col--present,
.att-grid-table tbody tr:hover .att-summary-col--absent { background:#f8fafc; }
</style>
@endpush
