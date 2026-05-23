<div class="card user-management-card mb-20">
    <div class="card-header">
        <h2>Students</h2>
        @php
            $studentsTotal = method_exists($allStudentsForRegistrar, 'total')
                ? (int) $allStudentsForRegistrar->total()
                : (int) collect($allStudentsForRegistrar)->count();
        @endphp
        <span class="badge blue">{{ $studentsTotal }} students</span>
    </div>

    @if((int) ($registrarPendingTransfereeManualEnrollmentCount ?? 0) > 0)
        <div style="padding: 12px 16px; background: #fff1f2; border-bottom: 1px solid #fecdd3; font-size: 0.84rem; color: #9f1239; line-height: 1.45;">
            <strong>{{ (int) $registrarPendingTransfereeManualEnrollmentCount }}</strong> active transferee(s) are enrolled in the system but still need <strong>manual program and credited-course setup</strong> before they can finish subjects online. They are highlighted in the table below—open the profile to complete transferee enrollment.
        </div>
    @endif

    <div class="user-management-toolbar">
        <form id="registrar-all-students-search-form" method="get" action="{{ url('/tenant/enrollments') }}" autocomplete="off">
            <input
                type="text"
                id="registrar-all-students-search"
                name="registrar_all_students_q"
                value="{{ $registrarAllStudentsSearch ?? '' }}"
                class="enroll-all-students-search-input"
                placeholder="Search by name, email, or user id..."
            >
            <button type="submit" class="btn sm">Search</button>
        </form>
    </div>

    <div class="table-wrap">
        <table class="user-management-table user-management-table--students">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Contact</th>
                    <th>Year / Term</th>
                    <th>Role</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $pendingTransfereeManualIds = array_fill_keys(array_map('intval', $registrarTransfereePendingManualEnrollmentUserIds ?? []), true);
                @endphp
                @forelse($allStudentsForRegistrar as $student)
                    @php
                        $currentEnrollmentLabel = $studentCurrentEnrollmentLabelByUserIdForRegistrar[$student->id] ?? 'Not enrolled';
                        $isPendingTransfereeManual = isset($pendingTransfereeManualIds[(int) $student->id]);
                    @endphp
                    <tr class="{{ $isPendingTransfereeManual ? 'um-student-row--transferee-pending' : '' }}">
                        <td class="um-user-cell">
                            <div class="um-user-name">{{ $student->full_name }}</div>
                            <div class="um-user-id">#{{ $student->id }}</div>
                        </td>
                        <td class="um-contact-cell">
                            <div class="um-contact-primary">{{ $student->email }}</div>
                            <div class="um-contact-secondary">{{ $student->phone ?? 'No phone' }}</div>
                        </td>
                        <td class="um-term-cell">
                            <span class="um-term-pill {{ $currentEnrollmentLabel === 'Not enrolled' ? 'um-term-pill--empty' : 'um-term-pill--active' }}">
                                {{ $currentEnrollmentLabel }}
                            </span>
                            @if($isPendingTransfereeManual)
                                <div style="margin-top:6px; font-size:0.72rem; font-weight:700; color:#be123c;">Transferee — needs registrar setup</div>
                            @endif
                        </td>
                        <td class="um-roles-cell">
                            <span class="um-status-pill {{ ($student->status ?? '') === 'active' ? 'um-status-pill--active' : 'um-status-pill--inactive' }}">
                                {{ ($student->status ?? '') === 'active' ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="um-actions-cell">
                            <a
                                href="{{ url('/tenant/students/' . $student->id . '/profile') }}"
                                class="btn sm um-icon-btn"
                                title="View Full Profile"
                                aria-label="View Full Profile"
                                style="background: var(--accent); color: white;"
                            >
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </a>
                            @if(($student->status ?? '') !== 'active')
                                <form method="post" action="{{ url('/tenant/enrollments/students/' . $student->id . '/activate') }}" class="inline">
                                    @csrf
                                    <button class="btn sm success" type="submit" title="Activate student account" aria-label="Activate student account">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <circle cx="12" cy="12" r="9"></circle>
                                            <path d="m9 12 2 2 4-4"></path>
                                        </svg>
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="empty-state" style="padding:24px;">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                                </svg>
                                <p>No students found.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if(method_exists($allStudentsForRegistrar, 'hasPages') && $allStudentsForRegistrar->hasPages())
        <div class="cashier-pagination">
            {{ $allStudentsForRegistrar->onEachSide(2)->appends(request()->except('partial'))->links('vendor.pagination.cashier') }}
        </div>
    @endif
</div>
