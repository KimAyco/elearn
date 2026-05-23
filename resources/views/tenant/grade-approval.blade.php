@extends('layouts.app')

@section('title', 'Grade approval — School Portal')

@section('content')
@include('tenant.partials.tenant-mock-ui')
<div class="app-shell tenant-ui-mock">
    @include('tenant.partials.sidebar', ['active' => 'grade-approval', 'sidebarClass' => 'sidebar--edu-mock'])

    <div class="main-content">
        @include('tenant.partials.mock-topbar')

        <main class="page-body">
            @if (session('status'))
                <div class="alert success" style="margin-bottom: 16px;">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert error" style="margin-bottom: 16px;">{{ $errors->first() }}</div>
            @endif

            <div class="card" id="dean-review-queue">
                <div class="card-header">
                    <div>
                        <h1 style="margin: 0; font-size: 1.25rem;">
                            <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="vertical-align: -0.25em;">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                            Dean review queue
                        </h1>
                        <p class="text-sm text-muted" style="margin: 8px 0 0;">Grades submitted by teachers for your school. Approve to send forward to the registrar (per your grade approval routes), or reject to return them to the teacher.</p>
                    </div>
                </div>

                @if($deanQueue->isEmpty())
                    <div class="empty-state" style="padding: 32px 20px;">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="48" height="48" style="opacity: 0.4;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <p style="margin: 12px 0 0;">No grades are waiting for dean approval.</p>
                    </div>
                @else
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Subject</th>
                                    <th>Department</th>
                                    <th>Grade</th>
                                    <th>Dean approvals</th>
                                    <th>Teacher remarks</th>
                                    <th>Submitted by</th>
                                    <th>Submitted</th>
                                    <th style="min-width: 220px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($deanQueue as $grade)
                                    @php
                                        $myApproval = $grade->deanApprovals->firstWhere('dean_user_id', (int) ($currentUserId ?? 0));
                                        $approvedDeanCount = $grade->deanApprovals->where('decision', 'approved')->count();
                                    @endphp
                                    <tr>
                                        <td>{{ $grade->student?->full_name ?? 'N/A' }}</td>
                                        <td>
                                            <strong>{{ $grade->offering?->subject?->code ?? 'N/A' }}</strong>
                                            @if($grade->offering?->subject?->title)
                                                <div class="text-xs text-muted" style="max-width: 14rem;">{{ $grade->offering->subject->title }}</div>
                                            @endif
                                        </td>
                                        <td class="text-sm">
                                            {{ $grade->offering?->subject?->department?->name ?? 'Unassigned' }}
                                        </td>
                                        <td>
                                            <strong>{{ $grade->grade_value ?? '—' }}</strong>
                                            @if($grade->schemeItemScores->isNotEmpty())
                                                <div class="text-xs text-muted" style="margin-top: 4px; max-width: 14rem;">
                                                    @foreach($grade->schemeItemScores->sortBy(fn ($s) => (int) ($s->schemeItem?->sort_order ?? 0)) as $sis)
                                                        @php $lbl = $sis->schemeItem?->label ?? 'Component'; @endphp
                                                        {{ $lbl }}:
                                                        @if($sis->score !== null && $sis->max_score !== null)
                                                            {{ $sis->score }}/{{ $sis->max_score }}
                                                        @elseif($sis->score !== null)
                                                            {{ $sis->score }}
                                                        @else
                                                            —
                                                        @endif
                                                        @if(!$loop->last)<br>@endif
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                        <td class="text-sm" style="max-width: 14rem;">
                                            <div>{{ $approvedDeanCount }} dean approval(s) recorded</div>
                                            @if($myApproval)
                                                <div class="text-xs text-muted" style="margin-top: 4px;">
                                                    You already {{ $myApproval->decision }} this on {{ optional($myApproval->decided_at)->format('M j, Y g:i A') ?? 'N/A' }}.
                                                </div>
                                            @endif
                                        </td>
                                        <td class="text-sm" style="max-width: 12rem;">
                                            @if($grade->submitted_remarks)
                                                <span title="{{ $grade->submitted_remarks }}">{{ \Illuminate\Support\Str::limit($grade->submitted_remarks, 80) }}</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="text-sm">{{ $grade->teacher?->full_name ?? '—' }}</td>
                                        <td class="text-sm">{{ $grade->submitted_at?->format('M j, Y g:i A') ?? 'N/A' }}</td>
                                        <td>
                                            <div style="display: flex; flex-wrap: wrap; gap: 8px; align-items: flex-end;">
                                                <form method="post" action="{{ url('/tenant/grades/' . $grade->id . '/dean-decision') }}" style="display: inline;">
                                                    @csrf
                                                    <input type="hidden" name="decision" value="approve">
                                                    <button type="submit" class="btn sm success" @disabled($myApproval && $myApproval->decision === 'approved')>
                                                        {{ $myApproval && $myApproval->decision === 'approved' ? 'Approved by you' : 'Approve' }}
                                                    </button>
                                                </form>
                                                <form method="post" action="{{ url('/tenant/grades/' . $grade->id . '/dean-decision') }}" style="display: inline-flex; flex-direction: column; align-items: stretch; gap: 4px; min-width: 0;">
                                                    @csrf
                                                    <input type="hidden" name="decision" value="reject">
                                                    <label class="text-xs text-muted" for="dean-reject-{{ $grade->id }}" style="margin: 0;">Reject (optional note)</label>
                                                    <textarea id="dean-reject-{{ $grade->id }}" name="remarks" rows="2" maxlength="255" class="input" style="font-size: 0.8125rem; min-width: 140px; max-width: 220px;" placeholder="Reason for rejection"></textarea>
                                                    <button type="submit" class="btn sm danger">Reject</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </main>
    </div>
</div>
@endsection
