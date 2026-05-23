@extends('layouts.app')

@section('title', 'Pending grade chain approvals')

@section('content')
@include('tenant.partials.tenant-mock-ui')
<div class="app-shell tenant-ui-mock">
    @include('tenant.partials.sidebar', ['active' => 'grades', 'sidebarClass' => 'sidebar--edu-mock'])

    <div class="main-content">
        @include('tenant.partials.mock-topbar')

        <main class="page-body">
            <div class="page-header">
                <div class="breadcrumb">
                    <a href="{{ url('/tenant/grades') }}">Grades</a>
                    <span class="breadcrumb-sep">&gt;</span>
                    <span>Custom chain approvals</span>
                </div>
                <h1>Pending grade chain approvals</h1>
                <p class="text-muted" style="margin-top: 0.25rem;">You are listed as the next approver for these grade submissions.</p>
            </div>

            @if(session('status'))
                <div class="alert success">{{ session('status') }}</div>
            @endif
            @if($errors->any())
                <div class="alert error">{{ $errors->first() }}</div>
            @endif

            <div class="card">
                @if($pendingGrades->isEmpty())
                    <div class="empty-state" style="padding: 2rem;">
                        <p class="text-muted">No grades are waiting for your approval in the custom chain.</p>
                    </div>
                @else
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Subject</th>
                                    <th>Section</th>
                                    <th>Grades</th>
                                    <th>Step</th>
                                    <th>Submitted</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($pendingGrades as $grade)
                                    <tr>
                                        <td><strong>{{ $grade->student?->full_name ?? 'N/A' }}</strong></td>
                                        <td>{{ $grade->offering?->subject?->code ?? 'N/A' }}</td>
                                        <td class="text-sm text-muted">{{ $grade->enrollment?->section?->identifier ?? '—' }}</td>
                                        <td>
                                            <span class="text-sm">M: {{ $grade->midterm_grade ?? '—' }} / F: {{ $grade->finals_grade ?? '—' }}</span><br>
                                            <span class="text-sm text-muted">Overall: {{ $grade->grade_value ?? '—' }}</span>
                                        </td>
                                        <td><span class="badge blue">{{ (int) ($grade->current_chain_step ?? 0) }}</span></td>
                                        <td class="text-sm">{{ $grade->submitted_at?->format('M j, Y g:i A') ?? '—' }}</td>
                                        <td>
                                            <form method="post" action="{{ url('/tenant/grades/' . $grade->id . '/chain-decision') }}" style="display: flex; flex-direction: column; gap: 6px; align-items: flex-start;">
                                                @csrf
                                                <input type="hidden" name="decision" value="approve">
                                                <button type="submit" class="btn sm success">Approve</button>
                                            </form>
                                            <form method="post" action="{{ url('/tenant/grades/' . $grade->id . '/chain-decision') }}" style="display: flex; flex-wrap: wrap; gap: 6px; align-items: center; margin-top: 8px;">
                                                @csrf
                                                <input type="hidden" name="decision" value="reject">
                                                <input type="text" name="remarks" class="input" placeholder="Reject remarks" style="min-width: 140px; font-size: 0.85rem;" maxlength="255">
                                                <button type="submit" class="btn sm secondary">Reject</button>
                                            </form>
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
