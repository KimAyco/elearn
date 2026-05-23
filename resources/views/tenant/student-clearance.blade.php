@extends('layouts.app')

@section('content')
<div class="app-shell tenant-ui-mock">
    @include('tenant.partials.sidebar')

    <div class="main-content">
        @include('tenant.partials.topbar-user')

        <main class="page-body" style="padding: 1.5rem;">
            <div style="max-width: 1200px; margin: 0 auto;">
                {{-- Back Button --}}
                <a href="/tenant/clearances" style="display: inline-flex; align-items: center; gap: 0.5rem; color: #64748b; text-decoration: none; margin-bottom: 1rem; font-size: 0.95rem;">
                    <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    Back to Clearances
                </a>

                {{-- Student Header --}}
                <div class="card" style="padding: 2rem; margin-bottom: 1.5rem; background: linear-gradient(135deg, #f8fafc 0%, #ffffff 100%); border: 1px solid #e2e8f0;">
                    <div style="display: flex; align-items: start; justify-content: space-between;">
                        <div style="flex: 1;">
                            <h1 style="font-size: 1.875rem; font-weight: 700; color: #0f172a; margin: 0 0 0.75rem 0;">{{ $student->full_name }}</h1>
                            <div style="display: flex; gap: 2rem; color: #64748b; font-size: 0.95rem;">
                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                    <svg style="width: 16px; height: 16px; color: #94a3b8;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"></path>
                                    </svg>
                                    <span style="font-weight: 500;">Student Number:</span>
                                    <span style="font-family: 'Courier New', monospace; font-weight: 600; color: #475569;">{{ $student->student_no ?? 'N/A' }}</span>
                                </div>
                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                    <svg style="width: 16px; height: 16px; color: #94a3b8;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                                    </svg>
                                    <span style="font-weight: 500;">Email:</span>
                                    <span style="color: #475569;">{{ $student->email }}</span>
                                </div>
                            </div>
                        </div>
                        @php
                            $totalReqs = $requirements->count();
                            $clearedReqs = $requirements->filter(fn($r) => $r->clearance?->status === 'cleared')->count();
                            $clearanceRate = $totalReqs > 0 ? round(($clearedReqs / $totalReqs) * 100) : 0;
                        @endphp
                        <div style="text-align: center; padding: 1.5rem; background: {{ $clearanceRate >= 100 ? 'linear-gradient(135deg, #dcfce7 0%, #f0fdf4 100%)' : ($clearanceRate >= 50 ? 'linear-gradient(135deg, #fef3c7 0%, #fefce8 100%)' : 'linear-gradient(135deg, #fee2e2 0%, #fef2f2 100%)') }}; border-radius: 12px; min-width: 160px;">
                            <div style="font-size: 3.5rem; font-weight: 700; line-height: 1; color: {{ $clearanceRate >= 100 ? '#22c55e' : ($clearanceRate >= 50 ? '#f59e0b' : '#ef4444') }};">
                                {{ $clearanceRate }}%
                            </div>
                            <div style="font-size: 0.875rem; color: #64748b; font-weight: 500; margin-top: 0.5rem;">Clearance Progress</div>
                            <div style="font-size: 0.75rem; color: #94a3b8; margin-top: 0.25rem;">{{ $clearedReqs }} of {{ $totalReqs }} cleared</div>
                        </div>
                    </div>
                </div>

                {{-- Clearance Status Legend --}}
                <div style="display: inline-flex; gap: 1.5rem; padding: 1rem 1.5rem; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 1.5rem; font-size: 0.875rem; font-weight: 500;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <div style="width: 14px; height: 14px; background: #22c55e; border-radius: 3px; box-shadow: 0 0 0 2px #dcfce7;"></div>
                        <span style="color: #475569;">Cleared</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <div style="width: 14px; height: 14px; background: #f59e0b; border-radius: 3px; box-shadow: 0 0 0 2px #fef3c7;"></div>
                        <span style="color: #475569;">Conditional</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <div style="width: 14px; height: 14px; background: #94a3b8; border-radius: 3px; box-shadow: 0 0 0 2px #f1f5f9;"></div>
                        <span style="color: #475569;">Pending</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <div style="width: 14px; height: 14px; background: #ef4444; border-radius: 3px; box-shadow: 0 0 0 2px #fee2e2;"></div>
                        <span style="color: #475569;">Denied</span>
                    </div>
                </div>

                {{-- Pending Billings Section --}}
                <div class="card" style="padding: 1.5rem; margin-bottom: 1.5rem; background: {{ ($pendingBillings ?? collect())->count() > 0 ? 'linear-gradient(135deg, #fef9c3 0%, #fefce8 100%)' : 'linear-gradient(135deg, #dcfce7 0%, #f0fdf4 100%)' }}; border-left: 4px solid {{ ($pendingBillings ?? collect())->count() > 0 ? '#f59e0b' : '#22c55e' }};">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;">
                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                            <svg style="width: 24px; height: 24px; color: {{ ($pendingBillings ?? collect())->count() > 0 ? '#d97706' : '#16a34a' }};" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                @if(($pendingBillings ?? collect())->count() > 0)
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                @else
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                @endif
                            </svg>
                            <div>
                                <h3 style="font-size: 1.125rem; font-weight: 600; color: {{ ($pendingBillings ?? collect())->count() > 0 ? '#78350f' : '#166534' }}; margin: 0;">
                                    {{ ($pendingBillings ?? collect())->count() > 0 ? 'Pending Billings' : 'Financial Status' }}
                                </h3>
                                <p style="font-size: 0.875rem; color: {{ ($pendingBillings ?? collect())->count() > 0 ? '#a16207' : '#16a34a' }}; margin: 0;">
                                    {{ ($pendingBillings ?? collect())->count() > 0 ? 'Outstanding balance must be settled for full clearance' : 'No outstanding balance - financially cleared' }}
                                </p>
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-size: 0.75rem; color: {{ ($pendingBillings ?? collect())->count() > 0 ? '#a16207' : '#16a34a' }}; font-weight: 500; text-transform: uppercase; letter-spacing: 0.05em;">Total Balance</div>
                            <div style="font-size: 1.875rem; font-weight: 700; color: {{ ($pendingBillings ?? collect())->count() > 0 ? '#d97706' : '#22c55e' }};">₱{{ number_format($totalBalance ?? 0, 2) }}</div>
                        </div>
                    </div>

                    @if(($pendingBillings ?? collect())->count() > 0)
                    <div style="background: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid #fde68a;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr style="background: #fffbeb; border-bottom: 2px solid #fde68a;">
                                    <th style="padding: 0.75rem 1rem; text-align: left; font-size: 0.75rem; font-weight: 600; color: #78350f; text-transform: uppercase; letter-spacing: 0.05em;">Description</th>
                                    <th style="padding: 0.75rem 1rem; text-align: left; font-size: 0.75rem; font-weight: 600; color: #78350f; text-transform: uppercase; letter-spacing: 0.05em;">Type</th>
                                    <th style="padding: 0.75rem 1rem; text-align: right; font-size: 0.75rem; font-weight: 600; color: #78350f; text-transform: uppercase; letter-spacing: 0.05em;">Amount Due</th>
                                    <th style="padding: 0.75rem 1rem; text-align: right; font-size: 0.75rem; font-weight: 600; color: #78350f; text-transform: uppercase; letter-spacing: 0.05em;">Paid</th>
                                    <th style="padding: 0.75rem 1rem; text-align: right; font-size: 0.75rem; font-weight: 600; color: #78350f; text-transform: uppercase; letter-spacing: 0.05em;">Balance</th>
                                    <th style="padding: 0.75rem 1rem; text-align: center; font-size: 0.75rem; font-weight: 600; color: #78350f; text-transform: uppercase; letter-spacing: 0.05em;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($pendingBillings as $billing)
                                <tr style="border-bottom: 1px solid #fef3c7;">
                                    <td style="padding: 0.875rem 1rem; font-size: 0.875rem; color: #0f172a;">{{ $billing->description ?? 'Billing Item' }}</td>
                                    <td style="padding: 0.875rem 1rem; font-size: 0.875rem;">
                                        <span style="padding: 3px 8px; background: #f1f5f9; color: #475569; border-radius: 4px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase;">
                                            {{ $billing->charge_type ?? 'Fee' }}
                                        </span>
                                    </td>
                                    <td style="padding: 0.875rem 1rem; text-align: right; font-size: 0.875rem; color: #0f172a; font-weight: 600;">₱{{ number_format($billing->amount_due, 2) }}</td>
                                    <td style="padding: 0.875rem 1rem; text-align: right; font-size: 0.875rem; color: #16a34a;">₱{{ number_format($billing->amount_paid, 2) }}</td>
                                    <td style="padding: 0.875rem 1rem; text-align: right; font-size: 0.875rem; font-weight: 700; color: #dc2626;">₱{{ number_format($billing->balance, 2) }}</td>
                                    <td style="padding: 0.875rem 1rem; text-align: center;">
                                        <span style="padding: 4px 10px; background: {{ $billing->payment_status === 'verified' ? '#dcfce7' : '#fee2e2' }}; color: {{ $billing->payment_status === 'verified' ? '#166534' : '#991b1b' }}; border-radius: 4px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase;">
                                            {{ $billing->payment_status ?? 'Unpaid' }}
                                        </span>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div style="text-align: center; padding: 2rem; background: #ffffff; border-radius: 8px; border: 1px solid #d1fae5;">
                        <svg style="width: 48px; height: 48px; margin: 0 auto 0.75rem; color: #22c55e;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <div style="font-size: 1rem; color: #166534; font-weight: 600;">All billings settled</div>
                        <div style="font-size: 0.875rem; color: #16a34a; margin-top: 0.25rem;">This student has no outstanding financial obligations</div>
                    </div>
                    @endif
                </div>

                {{-- Clearance Requirements List --}}
                <div style="display: grid; gap: 1rem;">
                    @foreach($requirements as $requirement)
                    @php
                        $clearance = $requirement->clearance;
                        $statusColors = [
                            'cleared' => ['bg' => '#dcfce7', 'text' => '#16a34a', 'border' => '#22c55e'],
                            'conditional' => ['bg' => '#fef3c7', 'text' => '#d97706', 'border' => '#f59e0b'],
                            'pending' => ['bg' => '#f1f5f9', 'text' => '#64748b', 'border' => '#94a3b8'],
                            'denied' => ['bg' => '#fee2e2', 'text' => '#dc2626', 'border' => '#ef4444'],
                        ];
                        $colors = $statusColors[$clearance->status] ?? $statusColors['pending'];
                    @endphp
                    <div class="card" style="padding: 1.5rem; border-left: 4px solid {{ $colors['border'] }}; transition: all 0.2s; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                        <div style="display: flex; align-items: start; justify-content: space-between; gap: 1.5rem;">
                            <div style="flex: 1;">
                                <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.75rem; flex-wrap: wrap;">
                                    <h3 style="font-size: 1.125rem; font-weight: 600; color: #0f172a; margin: 0;">{{ $requirement->name }}</h3>
                                    <span style="padding: 5px 10px; background: {{ $colors['bg'] }}; color: {{ $colors['text'] }}; border-radius: 6px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">
                                        {{ $clearance->status }}
                                    </span>
                                    @if($requirement->blocks_exam)
                                    <span style="padding: 5px 10px; background: #fef2f2; color: #dc2626; border-radius: 6px; font-size: 0.75rem; font-weight: 600; border: 1px solid #fecaca;">
                                        🚫 Blocks Exam
                                    </span>
                                    @endif
                                    @if($requirement->blocks_laboratory)
                                    <span style="padding: 5px 10px; background: #fff7ed; color: #ea580c; border-radius: 6px; font-size: 0.75rem; font-weight: 600; border: 1px solid #fed7aa;">
                                        🔬 Blocks Lab
                                    </span>
                                    @endif
                                    @if($requirement->blocks_enrollment)
                                    <span style="padding: 5px 10px; background: #fef9c3; color: #ca8a04; border-radius: 6px; font-size: 0.75rem; font-weight: 600; border: 1px solid #fef08a;">
                                        📋 Blocks Enrollment
                                    </span>
                                    @endif
                                </div>

                                @if($requirement->description)
                                <p style="color: #64748b; font-size: 0.95rem; line-height: 1.5; margin: 0 0 0.75rem 0;">{{ $requirement->description }}</p>
                                @endif

                                <div style="display: flex; gap: 2rem; font-size: 0.875rem; color: #64748b;">
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <span style="padding: 3px 8px; background: #f1f5f9; border-radius: 4px; font-weight: 600; color: #475569; text-transform: capitalize;">{{ $requirement->requirement_type }}</span>
                                    </div>
                                    @if($requirement->responsible_office)
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <svg style="width: 14px; height: 14px; color: #94a3b8;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                        </svg>
                                        <span style="font-weight: 500; color: #475569;">{{ $requirement->responsible_office }}</span>
                                    </div>
                                    @endif
                                    @if($clearance->cleared_at)
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <svg style="width: 14px; height: 14px; color: #22c55e;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        <span style="font-weight: 500; color: #16a34a;">Cleared: {{ $clearance->cleared_at->format('M d, Y') }}</span>
                                    </div>
                                    @endif
                                </div>

                                @if($clearance->notes)
                                <div style="margin-top: 0.75rem; padding: 0.75rem; background: #f8fafc; border-radius: 6px; font-size: 0.875rem;">
                                    <div style="font-weight: 500; color: #64748b; margin-bottom: 0.25rem;">Notes:</div>
                                    <div style="color: #475569;">{{ $clearance->notes }}</div>
                                </div>
                                @endif
                            </div>

                            <div style="display: flex; gap: 0.75rem; flex-shrink: 0;">
                                <button 
                                    onclick="updateClearance({{ $clearance->id }}, 'cleared')" 
                                    class="btn btn-sm"
                                    style="background: {{ $clearance->status === 'cleared' ? '#94a3b8' : 'var(--accent)' }}; color: white; padding: 8px 16px; font-weight: 500; border-radius: 6px; display: inline-flex; align-items: center; gap: 6px; border: none; cursor: {{ $clearance->status === 'cleared' ? 'not-allowed' : 'pointer' }}; opacity: {{ $clearance->status === 'cleared' ? '0.6' : '1' }};"
                                    {{ $clearance->status === 'cleared' ? 'disabled' : '' }}>
                                    <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                    {{ $clearance->status === 'cleared' ? 'Cleared' : 'Mark as Cleared' }}
                                </button>
                                <button 
                                    onclick="updateClearance({{ $clearance->id }}, 'pending')" 
                                    class="btn btn-sm"
                                    style="background: {{ $clearance->status === 'pending' ? '#94a3b8' : '#64748b' }}; color: white; padding: 8px 16px; font-weight: 500; border-radius: 6px; cursor: {{ $clearance->status === 'pending' ? 'not-allowed' : 'pointer' }}; opacity: {{ $clearance->status === 'pending' ? '0.6' : '1' }};"
                                    {{ $clearance->status === 'pending' ? 'disabled' : '' }}>
                                    {{ $clearance->status === 'pending' ? 'Pending' : 'Set Pending' }}
                                </button>
                                <button 
                                    onclick="openNotesModal({{ $clearance->id }}, '{{ addslashes($clearance->notes ?? '') }}')" 
                                    class="btn btn-sm"
                                    style="background: #f1f5f9; color: #475569; padding: 8px 16px; font-weight: 500; border-radius: 6px; display: inline-flex; align-items: center; gap: 6px; border: 1px solid #e2e8f0;">
                                    <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                    </svg>
                                    Notes
                                </button>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </main>
    </div>
</div>

{{-- Notes Modal --}}
<div id="notesModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
    <div class="card" style="width: 500px; max-width: 90%; padding: 1.5rem;">
        <h3 style="font-size: 1.25rem; font-weight: 600; margin: 0 0 1rem 0;">Add Notes</h3>
        <textarea id="notesInput" class="input" style="width: 100%; min-height: 100px; margin-bottom: 1rem;" placeholder="Enter notes..."></textarea>
        <div style="display: flex; gap: 0.75rem; justify-content: flex-end;">
            <button onclick="closeNotesModal()" class="btn btn-secondary">Cancel</button>
            <button onclick="saveNotes()" class="btn btn-primary">Save Notes</button>
        </div>
    </div>
</div>

<script>
let currentClearanceId = null;

function updateClearance(clearanceId, status, notes = null) {
    fetch('/tenant/clearances/update', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({
            clearance_id: clearanceId,
            status: status,
            notes: notes
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Failed to update clearance');
        }
    })
    .catch(err => {
        console.error(err);
        alert('Failed to update clearance');
    });
}

function openNotesModal(clearanceId, currentNotes) {
    currentClearanceId = clearanceId;
    document.getElementById('notesInput').value = currentNotes;
    document.getElementById('notesModal').style.display = 'flex';
}

function closeNotesModal() {
    document.getElementById('notesModal').style.display = 'none';
    currentClearanceId = null;
}

function saveNotes() {
    const notes = document.getElementById('notesInput').value;
    if (currentClearanceId) {
        fetch('/tenant/clearances/update', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                clearance_id: currentClearanceId,
                status: 'pending',
                notes: notes
            })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                closeNotesModal();
                location.reload();
            } else {
                alert('Failed to save notes');
            }
        })
        .catch(err => {
            console.error(err);
            alert('Failed to save notes');
        });
    }
}
</script>
@endsection
