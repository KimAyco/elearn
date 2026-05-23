@extends('layouts.app')

@section('title', ($quiz->title ?? 'Quiz') . ' — Unavailable')

@section('content')
@include('tenant.partials.tenant-mock-ui')
<div class="app-shell tenant-ui-mock">
    @include('tenant.partials.sidebar', ['active' => 'class', 'sidebarClass' => 'sidebar--edu-mock'])

    <div class="main-content">
        @include('tenant.partials.mock-topbar')

        <div class="page-body">
            <div class="lms-topbar">
                <div class="lms-topbar-left">
                    <a href="{{ url('/tenant/classes/'.$quiz->class_group_id.'/'.$quiz->subject_id) }}" class="lms-topbar-menu">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
                    </a>
                    <h1 style="font-size: 1.1rem; font-weight: 800; color: #0f172a; margin: 0;">{{ $quiz->title }}</h1>
                </div>
            </div>
            <div class="mdl-layout">
                <main class="mdl-main">
                    <div class="mdl-block">
                        <div class="mdl-block-title">Quiz not available</div>
                        <div style="padding: 32px; color: #475569; text-align: center;">
                            @php
                                $now = now();
                            @endphp
                            @if($quiz->opens_at && $now->lt($quiz->opens_at))
                                <p>This quiz opens on <strong>{{ $quiz->opens_at->timezone(config('app.timezone'))->format('M j, Y g:i A') }}</strong>.</p>
                            @elseif($quiz->closes_at && $now->gt($quiz->closes_at))
                                <p>This quiz closed on <strong>{{ $quiz->closes_at->timezone(config('app.timezone'))->format('M j, Y g:i A') }}</strong>.</p>
                            @else
                                <p>You cannot access this quiz right now.</p>
                            @endif
                            <p style="margin-top: 20px;">
                                <a href="{{ url('/tenant/classes/'.$quiz->class_group_id.'/'.$quiz->subject_id) }}" class="lms-btn-primary" style="display:inline-block;padding:12px 28px;text-decoration:none;background:#64748b;border-radius:12px;color:#fff;font-weight:700;">
                                    Back to class
                                </a>
                            </p>
                        </div>
                    </div>
                </main>
            </div>
        </div>
    </div>
</div>
@endsection
