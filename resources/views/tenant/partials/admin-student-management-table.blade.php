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
            @forelse($studentList as $entry)
                @php
                    $u = $entry['user'];
                    $currentEnrollmentLabel = $studentCurrentEnrollmentLabelByUserId[$u->id] ?? 'Not enrolled';
                @endphp
                <tr
                    data-student-row
                    data-student-id="{{ (int) ($u->id ?? 0) }}"
                    data-search="{{ strtolower(($u->full_name ?? '') . ' ' . ($u->email ?? '') . ' #' . ($u->id ?? '') . ' ' . ($u->phone ?? '')) }}"
                >
                    <td class="um-user-cell">
                        <div class="um-user-name">{{ $u->full_name }}</div>
                        <div class="um-user-id">#{{ $u->id }}</div>
                    </td>
                    <td class="um-contact-cell">
                        <div class="um-contact-primary">{{ $u->email }}</div>
                        <div class="um-contact-secondary">{{ $u->phone ?? 'No phone' }}</div>
                    </td>
                    <td class="um-term-cell">
                        <span class="um-term-pill {{ $currentEnrollmentLabel === 'Not enrolled' ? 'um-term-pill--empty' : 'um-term-pill--active' }}">
                            {{ $currentEnrollmentLabel }}
                        </span>
                    </td>
                    <td class="um-roles-cell">
                        <span class="um-status-pill {{ ($u->status ?? '') === 'active' ? 'um-status-pill--active' : 'um-status-pill--inactive' }}">
                            {{ ($u->status ?? '') === 'active' ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td class="um-actions-cell">
                        <a
                            href="{{ url('/tenant/students/' . $u->id . '/profile') }}"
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
                        <form method="post" action="{{ url('/tenant/admin/users/' . $u->id . '/status') }}" class="inline">
                            @csrf
                            <input type="hidden" name="status" value="{{ $u->status === 'active' ? 'disabled' : 'active' }}">
                            <button
                                class="btn sm um-icon-btn {{ $u->status === 'active' ? 'danger' : 'success' }}"
                                type="submit"
                                title="{{ $u->status === 'active' ? 'Disable student' : 'Enable student' }}"
                                aria-label="{{ $u->status === 'active' ? 'Disable student' : 'Enable student' }}"
                            >
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9"></circle>
                                    <line x1="7.5" y1="16.5" x2="16.5" y2="7.5"></line>
                                </svg>
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-muted">{{ $emptyMessage ?? 'No students found.' }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
