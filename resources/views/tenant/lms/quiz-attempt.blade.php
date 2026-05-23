@extends('layouts.app')

@php
    $matchingShuffle = $matchingShuffle ?? [];
@endphp

@section('title', $quiz->title . ' - Quiz')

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
                @if($quiz->time_limit_minutes && $attempt)
                <div style="margin-left:auto; display:flex; align-items:center; gap:10px;">
                    <span style="font-size:0.8rem; color:#64748b; font-weight:700;">Time Remaining</span>
                    <div id="quiz-timer" style="min-width:110px; text-align:center; padding:8px 12px; border-radius:10px; background:#0f172a; color:#fff; font-weight:800;">00:00:00</div>
                </div>
                @endif
            </div>
            <div class="mdl-layout">
                <main class="mdl-main">
                    @if(!$attempt)
                        {{-- START QUIZ STATE --}}
                        <div class="mdl-block">
                            <div class="mdl-block-title">Quiz Instructions</div>
                            <div style="padding: 32px; color: #475569; line-height: 1.6; text-align: center;">
                                @if($quiz->cover_media_type === 'image' && $quiz->cover_media_path)
                                    <div style="margin-bottom: 20px;">
                                        <img src="{{ asset('storage/'.$quiz->cover_media_path) }}" alt="" style="max-width:100%; max-height:280px; border-radius:12px; object-fit:cover;">
                                    </div>
                                @elseif($quiz->cover_media_type === 'video_url' && $quiz->cover_media_url)
                                    <div style="margin-bottom: 20px; aspect-ratio:16/9; max-height: 320px;">
                                        <iframe src="{{ $quiz->cover_media_url }}" style="width:100%; height:100%; min-height:200px; border:none; border-radius:12px;" allowfullscreen loading="lazy"></iframe>
                                    </div>
                                @endif
                                <div style="margin-bottom: 24px; font-size: 1.1rem;">
                                    {!! nl2br(e($quiz->description)) !!}
                                </div>
                                @if($quiz->opens_at || $quiz->closes_at)
                                    <div style="font-size: 0.88rem; color: #64748b; margin-bottom: 16px;">
                                        @if($quiz->opens_at)
                                            <div><strong>Opens:</strong> {{ $quiz->opens_at->timezone(config('app.timezone'))->format('M j, Y g:i A') }}</div>
                                        @endif
                                        @if($quiz->closes_at)
                                            <div><strong>Closes:</strong> {{ $quiz->closes_at->timezone(config('app.timezone'))->format('M j, Y g:i A') }}</div>
                                        @endif
                                    </div>
                                @endif
                                <div style="display: flex; justify-content: center; gap: 24px; margin-bottom: 40px;">
                                    <div style="background: #f8fafc; padding: 20px; border-radius: 16px; border: 1px solid #e2e8f0; min-width: 140px;">
                                        <div style="font-size: 0.75rem; font-weight: 700; color: #94a3b8; text-transform: uppercase;">Questions</div>
                                        <div style="font-size: 1.5rem; font-weight: 800; color: #0f172a;">{{ $questions->count() }}</div>
                                    </div>
                                    @if($quiz->time_limit_minutes)
                                    <div style="background: #f8fafc; padding: 20px; border-radius: 16px; border: 1px solid #e2e8f0; min-width: 140px;">
                                        <div style="font-size: 0.75rem; font-weight: 700; color: #94a3b8; text-transform: uppercase;">Time Limit</div>
                                        <div style="font-size: 1.5rem; font-weight: 800; color: #0f172a;">{{ $quiz->time_limit_minutes }}m</div>
                                    </div>
                                    @endif
                                </div>

                                <form action="{{ url('/tenant/lms/quizzes/'.$quiz->id.'/start') }}" method="POST" id="start-quiz-form">
                                    @csrf
                                    <button type="button" class="lms-btn-primary" style="padding: 16px 60px; font-size: 1.1rem; background: #10B981;" onclick="confirmStart()">
                                        Start Quiz
                                    </button>
                                </form>
                                <p style="margin-top: 16px; font-size: 0.85rem; color: #94a3b8;">Once you start, the timer cannot be paused.</p>
                            </div>
                        </div>
                    @else
                        {{-- IN PROGRESS STATE --}}
                        <form action="{{ url('/tenant/lms/quizzes/'.$quiz->id.'/submit') }}" method="POST" id="quiz-form" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="answers[__seed]" value="">
                            @foreach($questions as $index => $q)
                            <div class="mdl-block qblock" style="margin-top: 24px;">
                                <div class="mdl-block-title" style="display: flex; justify-content: space-between;">
                                    <span>Question {{ $index + 1 }}</span>
                                    <span style="font-size: 0.75rem; color: #94a3b8;">{{ $q->points }} Points</span>
                                </div>
                                <div style="padding: 24px;">
                                    @if($q->media_type === 'image' && $q->media_path)
                                        <div style="margin-bottom: 16px;">
                                            <img src="{{ asset('storage/'.$q->media_path) }}" alt="" style="max-width:100%; max-height:260px; border-radius:12px;">
                                        </div>
                                    @elseif($q->media_type === 'video_url' && $q->media_url)
                                        <div style="margin-bottom: 16px; aspect-ratio:16/9; max-height: 280px;">
                                            <iframe src="{{ $q->media_url }}" style="width:100%; height:100%; min-height:180px; border:none; border-radius:12px;" allowfullscreen loading="lazy"></iframe>
                                        </div>
                                    @elseif($q->media_type === 'video_file' && $q->media_path)
                                        <div style="margin-bottom: 16px;">
                                            <video src="{{ asset('storage/'.$q->media_path) }}" controls style="max-width:100%; border-radius:12px; max-height:280px;"></video>
                                        </div>
                                    @endif

                                    @if($q->type === 'fill_blank')
                                        @php
                                            $parts = explode('___', (string) $q->question_text);
                                        @endphp
                                        <div class="quiz-stem-text" style="font-size: 1rem; font-weight: 600; color: #1e293b; margin-bottom: 20px; line-height: 1.7;">
                                            @foreach($parts as $pi => $segment)
                                                <span>{{ $segment }}</span>
                                                @if(!$loop->last)
                                                    <input type="text" name="answers[{{ $q->id }}][blanks][]" class="lms-input quiz-inline-blank" style="display:inline-block; width: min(200px, 40%); vertical-align: middle; margin: 0 4px;" placeholder="...">
                                                @endif
                                            @endforeach
                                        </div>
                                    @else
                                        <p style="font-size: 1rem; font-weight: 600; color: #1e293b; margin-bottom: 20px; white-space: pre-wrap;">{{ $q->question_text }}</p>
                                    @endif

                                    @if($q->type === 'multiple_choice' || $q->type === 'true_false')
                                        <div style="display: flex; flex-direction: column; gap: 12px;">
                                            @foreach($q->choices as $choice)
                                            <label class="quiz-option">
                                                <input type="radio" name="answers[{{ $q->id }}]" value="{{ $choice->id }}">
                                                <div class="quiz-option-card">
                                                    <div class="quiz-option-radio"></div>
                                                    <span>{{ $choice->choice_text }}</span>
                                                </div>
                                            </label>
                                            @endforeach
                                        </div>
                                    @elseif($q->type === 'essay')
                                        <textarea name="answers[{{ $q->id }}]" rows="6" class="lms-input" placeholder="Type your answer here..."></textarea>
                                    @elseif($q->type === 'matching')
                                        @php
                                            $mset = $q->settings['matching'] ?? [];
                                            $leftCol = $mset['left'] ?? [];
                                            $rightCol = $mset['right'] ?? [];
                                            $order = $matchingShuffle[$q->id] ?? range(0, max(0, count($rightCol) - 1));
                                        @endphp
                                        <div class="qm-connect" id="qm-connect-{{ $q->id }}" data-qid="{{ $q->id }}">
                                            <p class="qm-connect__help">Tap a dot on the <strong>left</strong>, then the matching dot on the <strong>right</strong> to draw a line. Tap <strong>Clear lines</strong> to start over.</p>
                                            <div class="qm-connect__toolbar">
                                                <button type="button" class="qm-connect__clear" aria-label="Clear all match lines for this question">Clear lines</button>
                                            </div>
                                            <div class="qm-connect__canvas-wrap">
                                                <svg class="qm-connect__svg" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"></svg>
                                                <div class="qm-connect__cols">
                                                    <div class="qm-connect__col qm-connect__col--left">
                                                        <div class="qm-connect__col-head">Terms</div>
                                                        @foreach($leftCol as $li => $leftLabel)
                                                            <div class="qm-connect__row" data-left-index="{{ $li }}">
                                                                <span class="qm-connect__label">{{ $leftLabel }}</span>
                                                                <button type="button" class="qm-connect__port qm-connect__port--left" data-left-index="{{ $li }}" title="Connect from this term" aria-label="Connect from term {{ $loop->iteration }}"></button>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                    <div class="qm-connect__col qm-connect__col--right">
                                                        <div class="qm-connect__col-head">Matches</div>
                                                        @foreach($order as $slot => $origIdx)
                                                            <div class="qm-connect__row" data-right-slot="{{ $slot }}" data-right-orig="{{ $origIdx }}">
                                                                <button type="button" class="qm-connect__port qm-connect__port--right" data-right-orig="{{ $origIdx }}" title="Connect to this match" aria-label="Connect to match {{ $loop->iteration }}"></button>
                                                                <span class="qm-connect__label">{{ $rightCol[$origIdx] ?? '' }}</span>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="qm-connect__hidden" aria-hidden="true">
                                                @foreach($leftCol as $li => $leftLabel)
                                                    <input type="hidden" name="answers[{{ $q->id }}][matching][]" value="" class="qm-connect__hidden-input" data-left-index="{{ $li }}" autocomplete="off">
                                                @endforeach
                                            </div>
                                        </div>
                                    @elseif($q->type === 'file_response')
                                        @if($q->teacher_attachment_path)
                                            <p style="margin-bottom: 12px; font-size: 0.9rem; color: #475569;">
                                                <a href="{{ url('/tenant/lms/quiz-questions/'.$q->id.'/template') }}" class="lms-link-dl" target="_blank" rel="noopener">Download questionnaire / template</a>
                                            </p>
                                        @endif
                                        <input type="file" name="answer_files[{{ $q->id }}]" class="lms-input" accept=".pdf,.doc,.docx,image/png,image/jpeg">
                                        <p style="margin-top:8px; font-size:0.8rem; color:#94a3b8;">Upload your completed file (PDF, Word, or image).</p>
                                    @endif
                                </div>
                            </div>
                            @endforeach

                            <div style="margin-top: 32px; display: flex; justify-content: flex-end;">
                                <button type="button" class="lms-btn-primary" style="padding: 14px 40px; font-size: 1rem; background: #10B981;" onclick="confirmSubmit()">
                                    Finish Quiz
                                </button>
                            </div>
                        </form>
                    @endif
                </main>
            </div>
        </div>
    </div>
</div>

<div id="quiz-modal" class="lms-modal">
    <div class="lms-modal-backdrop" onclick="closeModal()"></div>
    <div class="lms-modal-content" style="max-width: 600px;">
        <div class="lms-modal-header">
            <h2 class="lms-modal-title" id="modal-title">Review Answers</h2>
            <button type="button" class="lms-modal-close" onclick="closeModal()">&times;</button>
        </div>
        <div class="lms-modal-body" id="modal-body" style="padding: 24px; max-height: 70vh; overflow-y: auto;"></div>
        <div class="lms-modal-footer" style="padding: 16px 24px; border-top: 1px solid #eef2f7; display: flex; gap: 12px; justify-content: flex-end;">
            <button type="button" class="lms-btn-ghost" onclick="closeModal()" style="padding: 10px 20px; border: 1.5px solid #e2e8f0; background: #fff; color: #64748b; border-radius: 10px; font-weight: 700; cursor: pointer;">Cancel</button>
            <button type="button" id="modal-confirm-btn" class="lms-btn-primary" style="padding: 10px 24px; background: #10B981;">Confirm</button>
        </div>
    </div>
</div>

<style>
.tenant-ui-mock .page-body .lms-topbar { position: relative; top: auto; margin: 0 0 20px 0; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.04); }
.lms-topbar { background: #fff; height: 60px; display: flex; align-items: center; padding: 0 24px; }
.lms-topbar-menu { width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; border-radius: 10px; background: #f1f5f9; color: #64748b; margin-right: 16px; }
.mdl-block { background: #fff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05); overflow: hidden; }
.mdl-block-title { padding: 12px 24px; background: #fafbff; border-bottom: 1px solid #eef2f7; font-size: 0.75rem; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em; }
.lms-input { width: 100%; padding: 16px; border: 1px solid #e2e8f0; border-radius: 12px; font-size: 0.95rem; resize: vertical; }

.quiz-option { cursor: pointer; }
.quiz-option input { display: none; }
.quiz-option-card { display: flex; align-items: center; gap: 16px; padding: 16px 20px; border: 2px solid #f1f5f9; border-radius: 12px; transition: all 0.2s; }
.quiz-option-radio { width: 20px; height: 20px; border: 2px solid #cbd5e1; border-radius: 50%; position: relative; }
.quiz-option input:checked + .quiz-option-card { border-color: #10B981; background: #f0fdf4; }
.quiz-option input:checked + .quiz-option-card .quiz-option-radio { border-color: #10B981; }
.quiz-option input:checked + .quiz-option-card .quiz-option-radio::after { content: ''; position: absolute; top: 3px; left: 3px; width: 10px; height: 10px; background: #10B981; border-radius: 50%; }
.quiz-option-card span { font-size: 0.95rem; color: #475569; font-weight: 500; }

.lms-btn-primary { border: none; border-radius: 12px; color: #fff; font-weight: 700; cursor: pointer; transition: transform 0.2s; }
.lms-btn-primary:hover { transform: translateY(-2px); filter: brightness(1.05); }

.lms-modal { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 1000; display: none; align-items: center; justify-content: center; padding: 20px; }
.lms-modal.open { display: flex; }
.lms-modal-backdrop { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); }
.lms-modal-content { background: #fff; width: 100%; border-radius: 20px; position: relative; z-index: 1; overflow: hidden; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); }
.lms-modal-header { padding: 16px 24px; border-bottom: 1px solid #eef2f7; display: flex; justify-content: space-between; align-items: center; }
.lms-modal-title { font-size: 1rem; font-weight: 800; color: #0f172a; margin: 0; }
.lms-modal-close { background: none; border: none; font-size: 1.5rem; color: #94a3b8; cursor: pointer; }
.lms-link-dl { color: #0ea5e9; font-weight: 700; text-decoration: underline; }

/* Matching: connect-the-dots line UI */
.qm-connect { margin-top: 4px; position: relative; }
.qm-connect__help {
    font-size: 0.88rem;
    color: #64748b;
    line-height: 1.5;
    margin: 0 0 12px;
}
.qm-connect__toolbar { margin-bottom: 10px; }
.qm-connect__clear {
    font-size: 0.78rem;
    font-weight: 700;
    padding: 8px 14px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    background: #fff;
    color: #475569;
    cursor: pointer;
}
.qm-connect__clear:hover { background: #f8fafc; border-color: #cbd5e1; }
.qm-connect__canvas-wrap {
    position: relative;
    border: 1px solid #dbeafe;
    border-radius: 14px;
    background: linear-gradient(180deg, #f8fbff 0%, #f5f3ff 100%);
    overflow: hidden;
}
.qm-connect__svg {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
    z-index: 1;
}
.qm-connect__cols {
    position: relative;
    z-index: 2;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0;
    min-height: 120px;
}
@media (max-width: 640px) {
    .qm-connect__cols { grid-template-columns: 1fr; }
    .qm-connect__col--right { border-top: 1px dashed #e2e8f0; }
}
.qm-connect__col {
    padding: 12px 14px 16px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.qm-connect__col--left {
    border-right: 1px dashed #dbeafe;
    background: rgba(239, 246, 255, 0.45);
}
.qm-connect__col--right { background: rgba(245, 243, 255, 0.45); }
@media (max-width: 640px) {
    .qm-connect__col--left { border-right: none; }
}
.qm-connect__col-head {
    font-size: 0.65rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: #7c8db5;
    margin-bottom: 2px;
}
.qm-connect__row {
    display: flex;
    align-items: center;
    gap: 10px;
    min-height: 52px;
    background: #ffffff;
    border: 1px solid #e8ecff;
    border-radius: 12px;
    padding: 10px 12px;
    box-shadow: 0 2px 6px rgba(99, 102, 241, 0.06);
}
.qm-connect__col--left .qm-connect__row { justify-content: space-between; flex-direction: row; }
.qm-connect__col--right .qm-connect__row { flex-direction: row; }
.qm-connect__label {
    font-size: 0.9rem;
    font-weight: 600;
    color: #334155;
    line-height: 1.35;
    flex: 1;
    min-width: 0;
}
.qm-connect__port {
    flex-shrink: 0;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    border: 3px solid #bfdbfe;
    background: #f8fbff;
    cursor: pointer;
    padding: 0;
    transition: border-color 0.15s, box-shadow 0.15s, transform 0.12s;
}
.qm-connect__port:hover {
    border-color: #34d399;
    box-shadow: 0 0 0 4px rgba(52, 211, 153, 0.18);
    transform: scale(1.06);
}
.qm-connect__port--left.is-pending {
    border-color: #0ea5e9;
    box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.25);
    background: #f0f9ff;
}
.qm-connect__port--left.is-linked {
    border-color: #10b981;
    background: #ecfdf5;
}
.qm-connect__port--right.is-linked {
    border-color: #10b981;
    background: #ecfdf5;
}
.qm-connect__row:has(.qm-connect__port.is-linked) {
    border-color: #86efac;
    background: #f0fdf4;
}
.qm-connect__row:has(.qm-connect__port--left.is-pending) {
    border-color: #7dd3fc;
    background: #f0f9ff;
}
.qm-connect__hidden { position: absolute; width: 0; height: 0; overflow: hidden; }
</style>

<script>
var quizForm = document.getElementById('quiz-form');
var startForm = document.getElementById('start-quiz-form');
var modal = document.getElementById('quiz-modal');
var modalTitle = document.getElementById('modal-title');
var modalBody = document.getElementById('modal-body');
var modalConfirmBtn = document.getElementById('modal-confirm-btn');

function openModal(title, body, confirmText, onConfirm) {
    modalTitle.textContent = title;
    modalBody.innerHTML = body;
    modalConfirmBtn.textContent = confirmText;
    modalConfirmBtn.onclick = onConfirm;
    modal.classList.add('open');
}

function closeModal() {
    modal.classList.remove('open');
}

function confirmStart() {
    openModal(
        'Start Quiz?',
        '<p style="color: #475569; font-size: 1rem;">Are you ready to begin? The timer will start immediately and you cannot pause it.</p>',
        'Yes, Start Now',
        function() {
            startForm.submit();
        }
    );
}

function confirmSubmit() {
    var summary = '<div style="text-align: left;">';
    var unansweredCount = 0;

    @if($attempt)
    var questionBlocks = document.querySelectorAll('.qblock');
    questionBlocks.forEach(function(block) {
        var qTitle = block.querySelector('.mdl-block-title span') ? block.querySelector('.mdl-block-title span').textContent : '';
        var qTextEl = block.querySelector('.quiz-stem-text') || block.querySelector('p');
        var qText = qTextEl ? qTextEl.textContent.trim().substring(0, 120) : '';
        var answerText = '<span style="color: #dc2626; font-weight: 600;">Not Answered</span>';

        var selectedRadio = block.querySelector('input[type="radio"]:checked');
        if (selectedRadio) {
            answerText = '<span style="color: #10B981; font-weight: 600;">' +
                selectedRadio.closest('.quiz-option').querySelector('span').textContent +
                '</span>';
        } else {
            var textarea = block.querySelector('textarea');
            var blanks = block.querySelectorAll('.quiz-inline-blank');
            var selects = block.querySelectorAll('select');
            var fileInput = block.querySelector('input[type="file"]');

            if (textarea && textarea.value.trim()) {
                var preview = textarea.value.trim();
                if (preview.length > 60) preview = preview.substring(0, 57) + '...';
                answerText = '<span style="color: #10B981; font-weight: 600;">' + preview + '</span>';
            } else if (blanks.length) {
                var filled = true;
                blanks.forEach(function(b) { if (!b.value.trim()) filled = false; });
                answerText = filled ? '<span style="color: #10B981;">Blanks filled</span>' : answerText;
                if (!filled) unansweredCount++;
            } else if (block.querySelector('.qm-connect')) {
                var ok = true;
                block.querySelectorAll('.qm-connect__hidden-input').forEach(function(inp) {
                    if (inp.value === '' || inp.value === null) ok = false;
                });
                answerText = ok ? '<span style="color: #10B981;">Matching complete</span>' : answerText;
                if (!ok) unansweredCount++;
            } else if (selects.length) {
                var ok = true;
                selects.forEach(function(s) { if (!s.value) ok = false; });
                answerText = ok ? '<span style="color: #10B981;">Matching complete</span>' : answerText;
                if (!ok) unansweredCount++;
            } else if (fileInput) {
                if (fileInput.files && fileInput.files.length) {
                    answerText = '<span style="color: #10B981;">File selected</span>';
                } else {
                    unansweredCount++;
                }
            } else if (textarea) {
                unansweredCount++;
            } else if (!selectedRadio && block.querySelector('input[type="radio"]')) {
                unansweredCount++;
            }
        }

        summary += '<div style="margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9;">' +
                   '<div style="font-size: 0.75rem; color: #94a3b8; font-weight: 700; text-transform: uppercase;">' + qTitle + '</div>' +
                   '<div style="font-size: 0.9rem; color: #1e293b; margin: 4px 0;">' + qText + '</div>' +
                   '<div style="font-size: 0.95rem;">' + answerText + '</div>' +
                   '</div>';
    });
    @endif

    summary += '</div>';

    var warning = unansweredCount > 0
        ? '<div style="background: #fff7ed; padding: 16px; border-radius: 12px; border: 1px solid #fed7aa; color: #9a3412; font-size: 0.95rem; margin-bottom: 24px; text-align: center;">' +
          '<strong>Warning:</strong> You have ' + unansweredCount + ' unanswered item(s). ' +
          'Are you sure you want to submit now?</div>'
        : '<div style="background: #f0fdf4; padding: 16px; border-radius: 12px; border: 1px solid #bbf7d0; color: #166534; font-size: 0.95rem; margin-bottom: 24px; text-align: center;">' +
          'Review your responses below.</div>';

    openModal(
        'Review Your Answers',
        warning + summary + '<p style="color: #475569; font-size: 1rem; margin-top: 24px; text-align: center;">Once submitted, your answers cannot be changed.</p>',
        'Submit and Exit Quiz',
        function() {
            finalSubmit();
        }
    );
}

function finalSubmit() {
    if (quizForm) {
        window.removeEventListener('beforeunload', handleAutoSubmit);
        modalConfirmBtn.disabled = true;
        modalConfirmBtn.textContent = 'Submitting...';
        quizForm.dataset.submitted = 'true';
        quizForm.submit();
    }
}

function handleAutoSubmit(e) {
    if (quizForm && quizForm.dataset.submitted !== 'true') {
        quizForm.submit();
    }
}

function qmConnectPortCenter(port, wrapRect) {
    var r = port.getBoundingClientRect();
    return {
        x: r.left + r.width / 2 - wrapRect.left,
        y: r.top + r.height / 2 - wrapRect.top
    };
}

function qmConnectRedraw(el) {
    var wrap = el.querySelector('.qm-connect__canvas-wrap');
    var svg = el.querySelector('.qm-connect__svg');
    if (!wrap || !svg) return;
    var w = wrap.clientWidth;
    var h = wrap.clientHeight;
    if (w < 1 || h < 1) return;
    svg.setAttribute('width', String(w));
    svg.setAttribute('height', String(h));
    svg.setAttribute('viewBox', '0 0 ' + w + ' ' + h);
    while (svg.firstChild) svg.removeChild(svg.firstChild);
    var wrapRect = wrap.getBoundingClientRect();
    el.querySelectorAll('.qm-connect__hidden-input').forEach(function (inp) {
        var v = inp.value;
        if (v === '' || v === null) return;
        var li = inp.getAttribute('data-left-index');
        var leftPort = el.querySelector('.qm-connect__port--left[data-left-index="' + li + '"]');
        var rightPort = el.querySelector('.qm-connect__port--right[data-right-orig="' + v + '"]');
        if (!leftPort || !rightPort) return;
        var a = qmConnectPortCenter(leftPort, wrapRect);
        var b = qmConnectPortCenter(rightPort, wrapRect);
        var line = document.createElementNS('http://www.w3.org/2000/svg', 'line');
        line.setAttribute('x1', String(a.x));
        line.setAttribute('y1', String(a.y));
        line.setAttribute('x2', String(b.x));
        line.setAttribute('y2', String(b.y));
        line.setAttribute('stroke', '#10b981');
        line.setAttribute('stroke-width', '3');
        line.setAttribute('stroke-linecap', 'round');
        line.setAttribute('opacity', '0.85');
        svg.appendChild(line);
    });
}

function qmConnectUpdateLinkedClasses(el) {
    el.querySelectorAll('.qm-connect__port').forEach(function (p) {
        p.classList.remove('is-linked');
    });
    el.querySelectorAll('.qm-connect__hidden-input').forEach(function (inp) {
        var v = inp.value;
        if (v === '' || v === null) return;
        var li = inp.getAttribute('data-left-index');
        var lp = el.querySelector('.qm-connect__port--left[data-left-index="' + li + '"]');
        var rp = el.querySelector('.qm-connect__port--right[data-right-orig="' + v + '"]');
        if (lp) lp.classList.add('is-linked');
        if (rp) rp.classList.add('is-linked');
    });
}

function initQuizMatchingConnect(el) {
    var wrap = el.querySelector('.qm-connect__canvas-wrap');
    var pendingLeft = null;

    function clearPending() {
        pendingLeft = null;
        el.querySelectorAll('.qm-connect__port--left').forEach(function (b) {
            b.classList.remove('is-pending');
        });
    }

    function setHidden(leftIdx, rightOrig) {
        el.querySelectorAll('.qm-connect__hidden-input').forEach(function (inp) {
            if (inp.getAttribute('data-left-index') === String(leftIdx)) {
                inp.value = rightOrig === null || rightOrig === '' ? '' : String(rightOrig);
            }
        });
    }

    function clearAnyLeftUsingRight(rightOrig) {
        var rs = String(rightOrig);
        el.querySelectorAll('.qm-connect__hidden-input').forEach(function (inp) {
            if (inp.value === rs) inp.value = '';
        });
    }

    function refresh() {
        qmConnectUpdateLinkedClasses(el);
        requestAnimationFrame(function () { qmConnectRedraw(el); });
    }

    el.querySelectorAll('.qm-connect__port--left').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var li = btn.getAttribute('data-left-index');
            if (pendingLeft === li) {
                clearPending();
                return;
            }
            pendingLeft = li;
            el.querySelectorAll('.qm-connect__port--left').forEach(function (b) {
                b.classList.remove('is-pending');
            });
            btn.classList.add('is-pending');
        });
    });

    el.querySelectorAll('.qm-connect__port--right').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (pendingLeft === null) return;
            var row = btn.closest('.qm-connect__row');
            if (!row) return;
            var ro = row.getAttribute('data-right-orig');
            if (ro === null) return;
            clearAnyLeftUsingRight(ro);
            setHidden(pendingLeft, ro);
            clearPending();
            refresh();
        });
    });

    var clearBtn = el.querySelector('.qm-connect__clear');
    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            el.querySelectorAll('.qm-connect__hidden-input').forEach(function (inp) {
                inp.value = '';
            });
            clearPending();
            refresh();
        });
    }

    if (wrap && typeof ResizeObserver !== 'undefined') {
        var ro = new ResizeObserver(function () {
            qmConnectRedraw(el);
        });
        ro.observe(wrap);
    }
    window.addEventListener('resize', function () {
        qmConnectRedraw(el);
    });
    refresh();
}

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.qm-connect').forEach(initQuizMatchingConnect);

    @if($attempt)
        window.addEventListener('beforeunload', handleAutoSubmit);

        var startedAt = new Date("{{ $attempt->started_at->toIso8601String() }}").getTime();
        var limitMins = {{ (int)($quiz->time_limit_minutes ?? 0) }};

        if (limitMins > 0) {
            var timerEl = document.getElementById('quiz-timer');
            var format = function (s) {
                var h = Math.floor(s / 3600);
                var m = Math.floor((s % 3600) / 60);
                var sec = s % 60;
                var pad = function (v) { return v < 10 ? '0' + v : '' + v; };
                return pad(h) + ':' + pad(m) + ':' + pad(sec);
            };

            var updateTimer = function() {
                var now = new Date().getTime();
                var elapsedSec = Math.floor((now - startedAt) / 1000);
                var totalLimitSec = limitMins * 60;
                var remaining = totalLimitSec - elapsedSec;

                if (remaining <= 0) {
                    clearInterval(timerIv);
                    if (timerEl) timerEl.textContent = '00:00:00';
                    finalSubmit();
                    return;
                }

                if (timerEl) {
                    timerEl.textContent = format(remaining);
                    if (remaining <= 60) {
                        timerEl.style.background = '#dc2626';
                    }
                }
            };

            updateTimer();
            var timerIv = setInterval(updateTimer, 1000);
        }
    @endif
});
</script>
@endsection
