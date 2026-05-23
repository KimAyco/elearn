@extends('layouts.app')

@section('content')
<div class="app-shell tenant-ui-mock">
    @include('tenant.partials.sidebar')

    <div class="main-content">
        @include('tenant.partials.topbar-user')

        <main class="page-body" style="padding: 1.5rem;">
            <div style="max-width: 1400px; margin: 0 auto;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem;">
                    <div>
                        <h1 style="font-size: 1.75rem; font-weight: 700; color: #0f172a; margin: 0 0 0.25rem 0;">Student Clearances</h1>
                        <p style="color: #64748b; font-size: 0.95rem; margin: 0;">Manage and monitor student clearance status</p>
                    </div>
                    <div style="display: flex; gap: 0.75rem;">
                        <button onclick="initializeAllClearances()" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; font-weight: 500;">
                            <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                            </svg>
                            Initialize Clearances
                        </button>
                        <a href="/tenant/clearances/requirements" class="btn" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: var(--accent); color: white; font-weight: 500; text-decoration: none; border-radius: 8px; transition: all 0.2s;">
                            <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            Manage Requirements
                        </a>
                    </div>
                </div>

                {{-- Stats Summary --}}
                @php
                    $totalStudents = $students->count();
                    $fullyCleared = $students->where('clearance_rate', 100)->count();
                    $partiallyCleared = $students->where('clearance_rate', '>', 0)->where('clearance_rate', '<', 100)->count();
                    $notStarted = $students->where('clearance_rate', 0)->count();
                @endphp

                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; margin-bottom: 1.5rem;">
                    <div class="card" style="padding: 1.25rem; background: #ffffff;">
                        <div style="font-size: 0.875rem; color: #64748b; margin-bottom: 0.5rem; font-weight: 500;">Total Students</div>
                        <div style="font-size: 2rem; font-weight: 700; color: #0f172a;">{{ $totalStudents }}</div>
                    </div>
                    <div class="card" style="padding: 1.25rem; background: linear-gradient(135deg, #dcfce7 0%, #f0fdf4 100%); border-left: 4px solid #22c55e;">
                        <div style="font-size: 0.875rem; color: #166534; margin-bottom: 0.5rem; font-weight: 500;">Fully Cleared</div>
                        <div style="font-size: 2rem; font-weight: 700; color: #22c55e;">{{ $fullyCleared }}</div>
                    </div>
                    <div class="card" style="padding: 1.25rem; background: linear-gradient(135deg, #fef3c7 0%, #fefce8 100%); border-left: 4px solid #f59e0b;">
                        <div style="font-size: 0.875rem; color: #92400e; margin-bottom: 0.5rem; font-weight: 500;">Partially Cleared</div>
                        <div style="font-size: 2rem; font-weight: 700; color: #f59e0b;">{{ $partiallyCleared }}</div>
                    </div>
                    <div class="card" style="padding: 1.25rem; background: linear-gradient(135deg, #fee2e2 0%, #fef2f2 100%); border-left: 4px solid #ef4444;">
                        <div style="font-size: 0.875rem; color: #991b1b; margin-bottom: 0.5rem; font-weight: 500;">Not Started</div>
                        <div style="font-size: 2rem; font-weight: 700; color: #ef4444;">{{ $notStarted }}</div>
                    </div>
                </div>

                {{-- Warning if no requirements --}}
                @if($requirements->count() === 0)
                <div style="background: linear-gradient(135deg, #fef3c7 0%, #fefce8 100%); border-left: 4px solid #f59e0b; padding: 1rem 1.25rem; border-radius: 8px; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem;">
                    <svg style="width: 20px; height: 20px; color: #d97706; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                    <div>
                        <span style="color: #78350f; font-weight: 600;">No clearance requirements configured yet.</span>
                        <span style="color: #a16207;"> Click "Manage Requirements" to set up clearance items for students.</span>
                    </div>
                </div>
                @endif

                {{-- Students List --}}
                <div class="card" style="overflow: hidden;">
                    <div style="padding: 1.25rem; background: linear-gradient(to right, #f8fafc, #ffffff); border-bottom: 1px solid #e2e8f0;">
                        <h2 style="font-size: 1.125rem; font-weight: 600; margin: 0; color: #0f172a;">Students</h2>
                    </div>

                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <thead style="background: #f8fafc;">
                                <tr>
                                    <th style="text-align: left; padding: 0.875rem 1.25rem; font-weight: 600; font-size: 0.875rem; color: #475569; text-transform: uppercase; letter-spacing: 0.5px;">Student</th>
                                    <th style="text-align: left; padding: 0.875rem 1.25rem; font-weight: 600; font-size: 0.875rem; color: #475569; text-transform: uppercase; letter-spacing: 0.5px;">Student Number</th>
                                    <th style="text-align: center; padding: 0.875rem 1.25rem; font-weight: 600; font-size: 0.875rem; color: #475569; text-transform: uppercase; letter-spacing: 0.5px;">Cleared</th>
                                    <th style="text-align: center; padding: 0.875rem 1.25rem; font-weight: 600; font-size: 0.875rem; color: #475569; text-transform: uppercase; letter-spacing: 0.5px;">Pending</th>
                                    <th style="text-align: right; padding: 0.875rem 1.25rem; font-weight: 600; font-size: 0.875rem; color: #475569; text-transform: uppercase; letter-spacing: 0.5px;">Balance</th>
                                    <th style="text-align: left; padding: 0.875rem 1.25rem; font-weight: 600; font-size: 0.875rem; color: #475569; text-transform: uppercase; letter-spacing: 0.5px;">Progress</th>
                                    <th style="text-align: center; padding: 0.875rem 1.25rem; font-weight: 600; font-size: 0.875rem; color: #475569; text-transform: uppercase; letter-spacing: 0.5px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($students as $student)
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="padding: 1rem 1.25rem;">
                                        <div style="font-weight: 600; color: #0f172a; font-size: 0.95rem;">{{ $student->full_name }}</div>
                                    </td>
                                    <td style="padding: 1rem 1.25rem;">
                                        <span style="font-family: 'Courier New', monospace; color: #64748b; font-size: 0.875rem;">{{ $student->student_no ?? 'N/A' }}</span>
                                    </td>
                                    <td style="padding: 1rem 1.25rem; text-align: center;">
                                        @if($student->total_requirements > 0)
                                        <span style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; background: #dcfce7; color: #16a34a; border-radius: 6px; font-size: 0.875rem; font-weight: 600;">
                                            <svg style="width: 14px; height: 14px;" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                            </svg>
                                            {{ $student->cleared_count }} / {{ $student->total_requirements }}
                                        </span>
                                        @else
                                        <span style="color: #94a3b8; font-size: 0.875rem;">—</span>
                                        @endif
                                    </td>
                                    <td style="padding: 1rem 1.25rem; text-align: center;">
                                        @if($student->pending_count > 0)
                                        <span style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; background: #fef3c7; color: #d97706; border-radius: 6px; font-size: 0.875rem; font-weight: 600;">
                                            <svg style="width: 14px; height: 14px;" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"></path>
                                            </svg>
                                            {{ $student->pending_count }}
                                        </span>
                                        @else
                                        <span style="color: #94a3b8; font-size: 0.875rem;">—</span>
                                        @endif
                                    </td>
                                    <td style="padding: 1rem 1.25rem; text-align: right;">
                                        @if($student->billing_balance > 0)
                                        <span style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; background: #fee2e2; color: #dc2626; border-radius: 6px; font-size: 0.875rem; font-weight: 600;">
                                            <svg style="width: 14px; height: 14px;" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M8.433 7.418c.155-.103.346-.196.567-.267v1.698a2.305 2.305 0 01-.567-.267C8.07 8.34 8 8.114 8 8c0-.114.07-.34.433-.582zM11 12.849v-1.698c.22.071.412.164.567.267.364.243.433.468.433.582 0 .114-.07.34-.433.582a2.305 2.305 0 01-.567.267z"></path>
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-13a1 1 0 10-2 0v.092a4.535 4.535 0 00-1.676.662C6.602 6.234 6 7.009 6 8c0 .99.602 1.765 1.324 2.246.48.32 1.054.545 1.676.662v1.941c-.391-.127-.68-.317-.843-.504a1 1 0 10-1.51 1.31c.562.649 1.413 1.076 2.353 1.253V15a1 1 0 102 0v-.092a4.535 4.535 0 001.676-.662C13.398 13.766 14 12.991 14 12c0-.99-.602-1.765-1.324-2.246A4.535 4.535 0 0011 9.092V7.151c.391.127.68.317.843.504a1 1 0 101.511-1.31c-.563-.649-1.413-1.076-2.354-1.253V5z" clip-rule="evenodd"></path>
                                            </svg>
                                            ₱{{ number_format($student->billing_balance, 2) }}
                                        </span>
                                        @else
                                        <span style="color: #22c55e; font-size: 0.875rem; font-weight: 600;">₱0.00</span>
                                        @endif
                                    </td>
                                    <td style="padding: 1rem 1.25rem;">
                                        @if($student->total_requirements > 0)
                                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                                            <div style="flex: 1; height: 10px; background: #e2e8f0; border-radius: 999px; overflow: hidden; box-shadow: inset 0 1px 2px rgba(0,0,0,0.05);">
                                                <div style="height: 100%; background: {{ $student->clearance_rate >= 100 ? 'linear-gradient(90deg, #22c55e 0%, #16a34a 100%)' : ($student->clearance_rate >= 50 ? 'linear-gradient(90deg, #f59e0b 0%, #d97706 100%)' : 'linear-gradient(90deg, #ef4444 0%, #dc2626 100%)') }}; width: {{ $student->clearance_rate }}%; transition: width 0.3s ease; box-shadow: 0 0 8px {{ $student->clearance_rate >= 100 ? 'rgba(34, 197, 94, 0.3)' : ($student->clearance_rate >= 50 ? 'rgba(245, 158, 11, 0.3)' : 'rgba(239, 68, 68, 0.3)') }};"></div>
                                            </div>
                                            <span style="font-size: 0.875rem; font-weight: 600; color: {{ $student->clearance_rate >= 100 ? '#22c55e' : ($student->clearance_rate >= 50 ? '#f59e0b' : '#64748b') }}; min-width: 45px; text-align: right;">{{ $student->clearance_rate }}%</span>
                                        </div>
                                        @else
                                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                                            <div style="flex: 1; height: 10px; background: #f1f5f9; border-radius: 999px; overflow: hidden;">
                                                <div style="height: 100%; background: #cbd5e1; width: 0%;"></div>
                                            </div>
                                            <span style="font-size: 0.875rem; color: #94a3b8; min-width: 45px; text-align: right;">N/A</span>
                                        </div>
                                        @endif
                                    </td>
                                    <td style="padding: 1rem 1.25rem; text-align: center;">
                                        <a href="/tenant/clearances/student/{{ $student->id }}" class="btn btn-sm btn-primary" style="padding: 8px 16px; font-size: 0.875rem; font-weight: 500;">
                                            View Details
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" style="padding: 3rem; text-align: center;">
                                        <div style="color: #94a3b8; font-size: 1rem;">
                                            <svg style="width: 48px; height: 48px; margin: 0 auto 1rem; opacity: 0.5;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                                            </svg>
                                            <div>No students found</div>
                                            <div style="font-size: 0.875rem; margin-top: 0.5rem;">Students will appear here once they are enrolled</div>
                                        </div>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
function initializeAllClearances() {
    if (!confirm('This will create clearance entries for all students. Continue?')) {
        return;
    }

    fetch('/tenant/clearances/initialize', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        }
    })
    .then(r => r.json())
    .then(data => {
        alert('Clearances initialized successfully');
        location.reload();
    })
    .catch(err => {
        console.error(err);
        alert('Failed to initialize clearances');
    });
}
</script>
@endsection
