<div class="card mb-20">
    <div class="card-header">
        <h2>
            <div class="card-icon blue">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.5L19 9.5V19a2 2 0 0 1-2 2z"/>
                </svg>
            </div>
            Grade Submissions (Registrar)
        </h2>
        @php
            $gradeSubmissionTotal = method_exists($gradeSubmissionsForRegistrar, 'total')
                ? (int) $gradeSubmissionsForRegistrar->total()
                : (int) collect($gradeSubmissionsForRegistrar)->count();
        @endphp
        <span class="badge blue">{{ $gradeSubmissionTotal }} in registrar queue</span>
    </div>

    <div class="enroll-verified-search-row">
        <form id="registrar-grade-submissions-search-form" method="get" action="{{ url('/tenant/enrollments') }}" autocomplete="off">
            <input
                type="text"
                id="registrar-grade-submissions-search"
                name="registrar_grade_submissions_q"
                value="{{ $registrarGradeSubmissionsSearch ?? '' }}"
                class="enroll-verified-search-input"
                placeholder="Search by student, email, subject, or ID"
            >
            <button type="submit" class="enroll-verified-search-btn">Search</button>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Student</th>
                    <th>Grades in queue</th>
                    <th>Latest Submission</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                @forelse($gradeSubmissionsForRegistrar as $entry)
                    @php
                        $entryOutstandingBalance = (float) ($entry['outstanding_balance'] ?? 0);
                    @endphp
                    <tr>
                        <td style="color:var(--muted); font-size:0.8rem;">{{ (int) ($entry['student_user_id'] ?? 0) }}</td>
                        <td>
                            <div style="font-weight:600; color:var(--ink);">{{ $entry['student_name'] ?? 'N/A' }}</div>
                            <div style="font-size:0.8rem; color:var(--muted);">{{ $entry['student_email'] ?? 'N/A' }}</div>
                            @if($entryOutstandingBalance > 0)
                                <div style="margin-top:6px;">
                                    <span class="badge amber">Outstanding balance: ₱ {{ number_format($entryOutstandingBalance, 2) }}</span>
                                </div>
                            @endif
                        </td>
                        <td><span class="badge blue">{{ (int) ($entry['submitted_count'] ?? 0) }} grade(s)</span></td>
                        <td class="text-sm">{{ ($entry['latest_submitted_at'] ?? null)?->format('M j, Y g:i A') ?? 'N/A' }}</td>
                        <td>
                            <details>
                                <summary style="cursor:pointer; color:var(--accent); font-weight:600;">View grades in queue</summary>
                                <div style="margin-top:10px; border:1px solid var(--border); border-radius:10px; overflow:hidden;">
                                    <table style="width:100%; border-collapse:collapse;">
                                        <thead>
                                            <tr style="background:var(--surface-2);">
                                                <th style="padding:8px; text-align:left; font-size:0.72rem;">Subject</th>
                                                <th style="padding:8px; text-align:left; font-size:0.72rem;">{{ $entry['section_period_header_1'] ?? 'Midterm' }}</th>
                                                <th style="padding:8px; text-align:left; font-size:0.72rem;">{{ $entry['section_period_header_2'] ?? 'Finals' }}</th>
                                                <th style="padding:8px; text-align:left; font-size:0.72rem;">Overall</th>
                                                <th style="padding:8px; text-align:left; font-size:0.72rem;">Teacher</th>
                                                <th style="padding:8px; text-align:left; font-size:0.72rem;">Status</th>
                                                <th style="padding:8px; text-align:left; font-size:0.72rem;">Submitted At</th>
                                                <th style="padding:8px; text-align:left; font-size:0.72rem;">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach(($entry['grades'] ?? collect()) as $wrap)
                                                @php
                                                    $grade = $wrap['grade'] ?? $wrap;
                                                    $p1 = $wrap['period1_display'] ?? null;
                                                    $p2 = $wrap['period2_display'] ?? null;
                                                    $gradeOutstandingBalance = (float) ($wrap['outstanding_balance'] ?? $entryOutstandingBalance ?? 0);
                                                @endphp
                                                <tr>
                                                    <td style="padding:8px;">
                                                        @if($grade->offering?->subject)
                                                            <span class="badge blue">{{ $grade->offering->subject->code }}</span>
                                                            {{ $grade->offering->subject->title ?? '' }}
                                                        @else
                                                            <span class="text-muted text-sm">-</span>
                                                        @endif
                                                    </td>
                                                    <td style="padding:8px;">{{ $p1 !== null ? $p1 : '—' }}</td>
                                                    <td style="padding:8px;">{{ $p2 !== null ? $p2 : '—' }}</td>
                                                    <td style="padding:8px;"><strong>{{ $grade->grade_value ?? '—' }}</strong></td>
                                                    <td style="padding:8px;">#{{ (int) $grade->teacher_user_id }}</td>
                                                    <td style="padding:8px;" class="text-sm"><span class="badge neutral">{{ ucfirst(str_replace('_', ' ', (string) $grade->status)) }}</span></td>
                                                    <td style="padding:8px;" class="text-sm">{{ $grade->submitted_at?->format('M j, Y g:i A') ?? 'N/A' }}</td>
                                                    <td style="padding:8px;">
                                                        @if($gradeOutstandingBalance > 0)
                                                            <div class="text-xs" style="color: #b45309; font-weight: 600; margin-bottom: 6px;">
                                                                Warning: student has ₱ {{ number_format($gradeOutstandingBalance, 2) }} outstanding balance.
                                                            </div>
                                                        @endif
                                                        <form method="post" action="{{ url('/tenant/grades/' . $grade->id . '/release') }}">
                                                            @csrf
                                                            <button
                                                                type="submit"
                                                                class="btn sm success"
                                                                @if($gradeOutstandingBalance > 0)
                                                                    onclick="return confirm('Warning: this student has an outstanding balance of ₱ {{ number_format($gradeOutstandingBalance, 2) }}. Continue releasing grade?');"
                                                                @endif
                                                            >
                                                                Release
                                                            </button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="empty-state" style="padding:24px;">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.5L19 9.5V19a2 2 0 0 1-2 2z"/>
                                </svg>
                                <p>No grades awaiting registrar action (submitted, dean-approved, or finalized).</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if(method_exists($gradeSubmissionsForRegistrar, 'hasPages') && $gradeSubmissionsForRegistrar->hasPages())
        <div class="cashier-pagination">
            {{ $gradeSubmissionsForRegistrar->onEachSide(2)->appends(request()->except('partial'))->links('vendor.pagination.cashier') }}
        </div>
    @endif
</div>
