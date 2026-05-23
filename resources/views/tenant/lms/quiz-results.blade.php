@extends('layouts.app')

@section('title', $quiz->title . ' - Results')

@section('content')
@include('tenant.partials.tenant-mock-ui')
<div class="app-shell tenant-ui-mock">
    @include('tenant.partials.sidebar', ['active' => 'lms', 'sidebarClass' => 'sidebar--edu-mock'])

    <div class="main-content">
        @include('tenant.partials.mock-topbar')

        <div class="page-body">
            <div class="lms-topbar">
                <div class="lms-topbar-left">
                    <a href="{{ url('/tenant/lms/classes/'.$quiz->class_group_id.'/'.$quiz->subject_id) }}" class="lms-topbar-menu" title="Back to course (teacher)">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
                    </a>
                    <h1 style="font-size: 1.1rem; font-weight: 800; color: #0f172a; margin: 0;">{{ $quiz->title }} - Results</h1>
                </div>
            </div>
            <div class="mdl-layout">
                <main class="mdl-main">
                    <div class="mdl-block">
                        <div class="mdl-block-title">Student Submissions</div>
                        <div style="padding: 0;">
                            @if($attempts->isEmpty())
                                <div style="padding: 40px; text-align: center; color: #94a3b8;">
                                    <p>No students have submitted this quiz yet.</p>
                                </div>
                            @else
                                <div class="lms-table-container">
                                    <table class="lms-table">
                                        <thead>
                                            <tr>
                                                <th>Student</th>
                                                <th>Submitted At</th>
                                                <th>Score</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($attempts as $attempt)
                                            <tr>
                                                <td style="font-weight: 700; color: #1e293b;">{{ $attempt->student->full_name }}</td>
                                                <td style="color: #64748b;">{{ $attempt->submitted_at?->format('M d, Y h:i A') }}</td>
                                                <td>
                                                    <span style="font-weight: 800; color: #10B981;">{{ $attempt->score }}</span>
                                                    <span style="color: #94a3b8;"> / {{ $attempt->max_score }}</span>
                                                </td>
                                                <td>
                                                    @if($attempt->status === 'graded')
                                                        <span class="lms-status-pill graded">Graded</span>
                                                    @else
                                                        <span class="lms-status-pill pending">Needs Grading</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <button type="button" class="btn sm primary" style="background: #10B981;" onclick="openGradingModal({{ $attempt->id }})">Review & Grade</button>
                                                </td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>
                </main>
            </div>
        </div>
    </div>
</div>

<!-- Modal for grading attempts -->
@foreach($attempts as $attempt)
<div id="modal-grade-{{ $attempt->id }}" class="lms-modal">
    <div class="lms-modal-backdrop" onclick="closeGradingModal({{ $attempt->id }})"></div>
    <div class="lms-modal-content" style="max-width: 700px;">
        <div class="lms-modal-header">
            <h2 class="lms-modal-title">Grading: {{ $attempt->student->full_name }}</h2>
            <button type="button" class="lms-modal-close" onclick="closeGradingModal({{ $attempt->id }})">&times;</button>
        </div>
        <div class="lms-modal-body" style="max-height: 70vh; overflow-y: auto; padding: 24px;">
            <form action="{{ url('/tenant/lms/attempts/'.$attempt->id.'/grade') }}" method="POST">
                @csrf
                @foreach($attempt->answers as $answerIndex => $answer)
                    @php $q = $answer->question; $qt = (string) $q->type; @endphp
                    <div class="lms-grade-question-card">
                        <div class="lms-grade-question-head">
                            Question {{ $answerIndex + 1 }}: {{ \Illuminate\Support\Str::limit($q->question_text, 200) }} ({{ $q->points }} Points)
                        </div>

                        @if(in_array($qt, ['multiple_choice', 'true_false'], true))
                            <div style="margin-bottom: 12px; font-weight: 600;">
                                Student's Answer:
                                <span style="{{ $answer->choice?->is_correct ? 'color: #10B981;' : 'color: #ef4444;' }}">
                                    {{ $answer->choice?->choice_text ?? 'No answer' }}
                                </span>
                            </div>
                            @php $corr = $q->choices->where('is_correct', true)->first(); @endphp
                            @if($corr)
                                <div style="font-size: 0.85rem; color: #94a3b8;">
                                    Correct Answer: {{ $corr->choice_text }}
                                </div>
                            @endif
                            <input type="hidden" name="grades[{{ $answer->id }}][answer_id]" value="{{ $answer->id }}">
                            <input type="hidden" name="grades[{{ $answer->id }}][points]" value="{{ $answer->points_awarded }}">
                        @elseif($qt === 'fill_blank')
                            @php
                                $blankDefs = is_array($q->settings['blanks'] ?? null) ? array_values($q->settings['blanks']) : [];
                                $responses = is_array($answer->response_payload['blanks'] ?? null) ? array_values($answer->response_payload['blanks']) : [];
                                $segments = explode('___', (string) ($q->question_text ?? ''));
                            @endphp
                            <div style="font-size: 0.92rem; color: #334155; margin-bottom: 8px; line-height: 1.75; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:10px 12px;">
                                @if(count($segments) > 1)
                                    @foreach($segments as $segIdx => $segText)
                                        {{ $segText }}
                                        @if($segIdx < count($segments) - 1)
                                            @php
                                                $studentVal = trim((string) ($responses[$segIdx] ?? ''));
                                                $def = $blankDefs[$segIdx] ?? [];
                                                $accepted = is_array($def['answers'] ?? null) ? $def['answers'] : [];
                                                $caseInsensitive = (bool) ($def['case_insensitive'] ?? true);
                                                $ok = false;
                                                foreach ($accepted as $acc) {
                                                    $accNorm = trim((string) $acc);
                                                    if ($caseInsensitive ? (strcasecmp($studentVal, $accNorm) === 0) : ($studentVal === $accNorm)) {
                                                        $ok = true;
                                                        break;
                                                    }
                                                }
                                            @endphp
                                            <span
                                                class="lms-blank-answer-chip {{ $ok ? 'is-correct' : 'is-wrong' }}"
                                                @if(!$ok)
                                                    data-reveal-correct="{{ implode(' / ', array_map('strval', $accepted)) }}"
                                                    data-reveal-state="hidden"
                                                    title="Hover for 1s or click to reveal correct answer"
                                                @endif
                                            >
                                                {{ $studentVal !== '' ? $studentVal : '∅' }}
                                                @if(!$ok)
                                                    <span class="lms-blank-correct-answer">→ {{ implode(' / ', array_map('strval', $accepted)) }}</span>
                                                @endif
                                            </span>
                                        @endif
                                    @endforeach
                                @else
                                    <div>Responses: {{ json_encode($responses) }}</div>
                                @endif
                            </div>
                            <div style="font-size: 0.85rem; color: #64748b;">Auto-scored: <strong>{{ $answer->points_awarded }}</strong> / {{ $q->points }}</div>
                            <input type="hidden" name="grades[{{ $answer->id }}][answer_id]" value="{{ $answer->id }}">
                            <input type="hidden" name="grades[{{ $answer->id }}][points]" value="{{ $answer->points_awarded }}">
                        @elseif($qt === 'matching')
                            @php
                                $matchingSettings = is_array($q->settings['matching'] ?? null) ? $q->settings['matching'] : [];
                                $leftItems = is_array($matchingSettings['left'] ?? null) ? array_values($matchingSettings['left']) : [];
                                $rightItems = is_array($matchingSettings['right'] ?? null) ? array_values($matchingSettings['right']) : [];
                                $correctMap = is_array($matchingSettings['correct_map'] ?? null) ? array_values($matchingSettings['correct_map']) : [];
                                if (count($correctMap) !== count($leftItems)) {
                                    $correctMap = range(0, max(0, count($leftItems) - 1));
                                }
                                $studentMapRaw = $answer->response_payload['matching'] ?? [];
                                $studentMap = is_array($studentMapRaw) ? array_values($studentMapRaw) : [];
                            @endphp
                            @if(count($leftItems) > 0 && count($rightItems) > 0)
                                <div style="margin-bottom:10px; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden;">
                                    <div style="display:grid; grid-template-columns: 1fr 1fr 1fr 80px; background:#f8fafc; font-size:0.72rem; font-weight:800; text-transform:uppercase; color:#64748b; border-bottom:1px solid #e2e8f0;">
                                        <div style="padding:8px 10px;">Prompt</div>
                                        <div style="padding:8px 10px;">Student</div>
                                        <div style="padding:8px 10px;">Correct</div>
                                        <div style="padding:8px 10px; text-align:center;">Result</div>
                                    </div>
                                    @foreach($leftItems as $mIdx => $leftText)
                                        @php
                                            $studentRightIdx = isset($studentMap[$mIdx]) ? (int) $studentMap[$mIdx] : -1;
                                            $correctRightIdx = isset($correctMap[$mIdx]) ? (int) $correctMap[$mIdx] : -1;
                                            $studentRightText = ($studentRightIdx >= 0 && isset($rightItems[$studentRightIdx])) ? (string) $rightItems[$studentRightIdx] : 'No answer';
                                            $correctRightText = ($correctRightIdx >= 0 && isset($rightItems[$correctRightIdx])) ? (string) $rightItems[$correctRightIdx] : '—';
                                            $isCorrectPair = $studentRightIdx === $correctRightIdx;
                                        @endphp
                                        <div style="display:grid; grid-template-columns: 1fr 1fr 1fr 80px; border-top:1px solid #f1f5f9; font-size:0.88rem;">
                                            <div style="padding:9px 10px; color:#334155;">{{ $leftText }}</div>
                                            <div style="padding:9px 10px; color:{{ $isCorrectPair ? '#166534' : '#b91c1c' }}; font-weight:700;">{{ $studentRightText }}</div>
                                            <div style="padding:9px 10px; color:#334155;">{{ $correctRightText }}</div>
                                            <div style="padding:9px 10px; text-align:center;">
                                                <span style="display:inline-block; padding:2px 8px; border-radius:999px; font-size:0.72rem; font-weight:800; {{ $isCorrectPair ? 'background:#dcfce7; color:#166534;' : 'background:#fee2e2; color:#b91c1c;' }}">
                                                    {{ $isCorrectPair ? 'Correct' : 'Wrong' }}
                                                </span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div style="font-size:0.9rem; color:#334155; margin-bottom:8px;">
                                    Mapping data unavailable.
                                </div>
                            @endif
                            <div style="font-size: 0.85rem; color: #64748b;">Auto-scored: <strong>{{ $answer->points_awarded }}</strong> / {{ $q->points }}</div>
                            <input type="hidden" name="grades[{{ $answer->id }}][answer_id]" value="{{ $answer->id }}">
                            <input type="hidden" name="grades[{{ $answer->id }}][points]" value="{{ $answer->points_awarded }}">
                        @elseif($qt === 'file_response')
                            @if($answer->student_attachment_path)
                                @php
                                    $studentUploadViewUrl = url('/tenant/lms/quiz-answers/'.$answer->id.'/view');
                                    $studentUploadDownloadUrl = url('/tenant/lms/quiz-answers/'.$answer->id.'/attachment');
                                    $studentUploadFileName = basename((string) $answer->student_attachment_path);
                                    $studentUploadExt = strtolower((string) pathinfo((string) $answer->student_attachment_path, PATHINFO_EXTENSION));
                                    $studentUploadPreviewKind = match ($studentUploadExt) {
                                        'pdf' => 'pdf',
                                        'docx' => 'docx',
                                        'doc', 'ppt', 'pptx', 'xls', 'xlsx' => 'office_embed',
                                        default => 'file',
                                    };
                                @endphp
                                <p style="margin-bottom: 12px; display:flex; gap:10px; flex-wrap:wrap;">
                                    <button
                                        type="button"
                                        class="lms-input"
                                        data-lms-file-preview="{{ $studentUploadViewUrl }}"
                                        data-preview-kind="{{ $studentUploadPreviewKind }}"
                                        data-file-label="Student upload"
                                        data-file-name="{{ e($studentUploadFileName) }}"
                                        data-can-download="1"
                                        data-download-url="{{ $studentUploadDownloadUrl }}"
                                        style="display:inline-block; width:auto; padding:10px 16px; text-decoration:none; color:#0369a1; font-weight:700; cursor:pointer;"
                                    >View uploaded file</button>
                                    <a href="{{ $studentUploadDownloadUrl }}" class="lms-input" style="display:inline-block; width:auto; padding:10px 16px; text-decoration:none; color:#0ea5e9; font-weight:700;">Download student file</a>
                                </p>
                            @else
                                <p style="color:#94a3b8;">No file uploaded.</p>
                            @endif
                            <div class="lms-form-group">
                                <label>Award Points (Max {{ $q->points }})</label>
                                <input type="hidden" name="grades[{{ $answer->id }}][answer_id]" value="{{ $answer->id }}">
                                <input name="grades[{{ $answer->id }}][points]" type="number" step="0.5" max="{{ $q->points }}" min="0" value="{{ $answer->points_awarded ?? 0 }}" class="lms-input">
                            </div>
                        @else
                            <div style="background: #f8fafc; padding: 16px; border-radius: 12px; margin-bottom: 12px; color: #334155; line-height: 1.6; border-left: 4px solid #4C97FF;">
                                {!! nl2br(e($answer->essay_answer)) !!}
                            </div>
                            <div class="lms-form-group">
                                <label>Award Points (Max {{ $q->points }})</label>
                                <input type="hidden" name="grades[{{ $answer->id }}][answer_id]" value="{{ $answer->id }}">
                                <input name="grades[{{ $answer->id }}][points]" type="number" step="0.5" max="{{ $q->points }}" min="0" value="{{ $answer->points_awarded ?? 0 }}" class="lms-input">
                            </div>
                        @endif
                    </div>
                @endforeach

                <div class="lms-form-group">
                    <label>Overall Feedback (optional)</label>
                    <textarea name="feedback" rows="3" class="lms-input">{{ $attempt->teacher_feedback }}</textarea>
                </div>

                <button type="submit" class="lms-btn-primary" style="width: 100%; padding: 14px; background: #10B981;">
                    Save Grades
                </button>
            </form>
        </div>
    </div>
</div>
@endforeach

<div id="modal-view-student-upload" class="lms-modal">
    <div class="lms-modal-backdrop"></div>
    <div class="lms-modal-content" style="max-width: 960px; height: 90vh;">
        <div class="lms-modal-header" style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px; flex-wrap:wrap;">
            <div style="min-width:0;">
                <h2 class="lms-modal-title" id="student-upload-preview-title" style="margin:0;">Uploaded file preview</h2>
                <p id="student-upload-preview-meta" style="margin:4px 0 0; font-size:0.82rem; color:#64748b;"></p>
            </div>
            <div style="display:flex; align-items:center; gap:8px; flex-shrink:0;">
                <a id="student-upload-preview-download-btn" href="#" class="btn sm ghost">Download file</a>
                <button type="button" class="lms-modal-close" data-student-upload-preview-close>&times;</button>
            </div>
        </div>
        <div id="student-upload-preview-body" class="lms-modal-body" style="height: calc(100% - 70px); padding: 12px; background: #525659; overflow: hidden; display: flex; flex-direction: column; min-height: 0;">
            <iframe id="student-upload-preview-frame" src="" title="Student uploaded file preview" style="flex: 1; width: 100%; min-height: 0; border: none; border-radius: 10px; background: #fff; display: none;"></iframe>
            <div id="student-upload-docx-loading" style="display: none; flex: 1; align-items: center; justify-content: center; flex-direction: column; background: #fff; border-radius: 10px; color: #64748b; font-size: 0.9rem;">Loading preview…</div>
            <div id="student-upload-docx-container" style="display: none; flex: 1; min-height: 0; overflow: auto; border-radius: 10px; background: #fff;"></div>
            <div id="student-upload-preview-unsupported" style="display: none; flex: 1; align-items: center; justify-content: center; flex-direction: column; padding: 40px; background: #fff; border-radius: 10px; text-align: center; color: #475569;">
                <p style="margin:0;">This file type cannot be previewed in-page.</p>
                <p style="margin:8px 0 0; font-size:0.9rem;">Use <strong>Download file</strong>.</p>
            </div>
        </div>
    </div>
</div>

<style>
/* Reusing common styles */
.tenant-ui-mock .page-body .lms-topbar { position: relative; top: auto; margin: 0 0 20px 0; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.04); }
.lms-topbar { background: #fff; height: 60px; display: flex; align-items: center; padding: 0 24px; }
.lms-topbar-menu { width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; border-radius: 10px; background: #f1f5f9; color: #64748b; margin-right: 16px; }
.mdl-block { background: #fff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05); overflow: hidden; }
.mdl-block-title { padding: 12px 24px; background: #fafbff; border-bottom: 1px solid #eef2f7; font-size: 0.75rem; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em; }

.lms-table-container { width: 100%; overflow-x: auto; }
.lms-table { width: 100%; border-collapse: collapse; }
.lms-table th { text-align: left; padding: 16px 24px; font-size: 0.75rem; font-weight: 800; color: #94a3b8; text-transform: uppercase; border-bottom: 1px solid #f1f5f9; }
.lms-table td { padding: 16px 24px; border-bottom: 1px solid #f1f5f9; font-size: 0.9rem; }

.lms-status-pill { padding: 4px 12px; border-radius: 99px; font-size: 0.75rem; font-weight: 700; }
.lms-status-pill.graded { background: #dcfce7; color: #166534; }
.lms-status-pill.pending { background: #fef9c3; color: #854d0e; }
.lms-grade-question-card {
    margin-bottom: 18px;
    padding: 14px 14px 16px;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #fff;
    box-shadow: inset 0 0 0 1px #f8fafc;
}
.lms-grade-question-head {
    font-size: 0.75rem;
    font-weight: 800;
    color: #64748b;
    text-transform: uppercase;
    margin-bottom: 10px;
    padding-bottom: 8px;
    border-bottom: 1px dashed #e2e8f0;
}
.lms-blank-answer-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-weight: 800;
    padding: 2px 8px;
    border-radius: 6px;
    position: relative;
}
.lms-blank-answer-chip.is-correct {
    background: #dcfce7;
    color: #166534;
}
.lms-blank-answer-chip.is-wrong {
    background: #fee2e2;
    color: #b91c1c;
    cursor: pointer;
}
.lms-blank-correct-answer {
    display: none;
    font-weight: 700;
    color: #0f766e;
}
.lms-blank-answer-chip.revealed .lms-blank-correct-answer {
    display: inline;
}

.lms-modal { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 2000; display: none; align-items: center; justify-content: center; }
.lms-modal.open { display: flex; }
.lms-modal-backdrop { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.4); backdrop-filter: blur(4px); }
.lms-modal-content { position: relative; background: #fff; width: 95%; border-radius: 20px; overflow: hidden; animation: modal-slide-up 0.3s cubic-bezier(0.34, 1.56, 0.64, 1); }
@keyframes modal-slide-up { from { transform: translateY(20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
.lms-modal-header { padding: 20px 24px; background: #fafbff; border-bottom: 1px solid #eef2f7; display: flex; align-items: center; justify-content: space-between; }
.lms-modal-title { margin: 0; font-size: 1.15rem; font-weight: 800; color: #0f172a; }
.lms-modal-close { border: none; background: transparent; font-size: 1.5rem; color: #94a3b8; cursor: pointer; }
.lms-input { width: 100%; padding: 12px; border: 1px solid #e2e8f0; border-radius: 12px; margin-top: 8px; }
.lms-btn-primary { border: none; border-radius: 12px; color: #fff; font-weight: 700; cursor: pointer; }
#student-upload-docx-container .docx-wrapper {
    background: #eef2f7;
    padding: 16px 0;
    min-height: 100%;
}
#student-upload-docx-container .docx-wrapper > section.docx {
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.18);
    margin: 0 auto 16px;
}
</style>

<script src="https://unpkg.com/jszip@3.10.1/dist/jszip.min.js"></script>
<script src="https://unpkg.com/docx-preview@0.3.3/dist/docx-preview.min.js"></script>
<script>
function openGradingModal(id) {
    document.getElementById('modal-grade-' + id).classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closeGradingModal(id) {
    document.getElementById('modal-grade-' + id).classList.remove('open');
    document.body.style.overflow = '';
}

function resetStudentUploadPreviewPanels() {
    const iframe = document.getElementById('student-upload-preview-frame');
    const loading = document.getElementById('student-upload-docx-loading');
    const docxWrap = document.getElementById('student-upload-docx-container');
    const unsup = document.getElementById('student-upload-preview-unsupported');
    if (iframe) {
        iframe.style.display = 'none';
        iframe.src = '';
    }
    if (loading) loading.style.display = 'none';
    if (docxWrap) {
        docxWrap.style.display = 'none';
        docxWrap.innerHTML = '';
    }
    if (unsup) unsup.style.display = 'none';
}

function closeStudentUploadPreviewModal() {
    const modal = document.getElementById('modal-view-student-upload');
    if (!modal) return;
    modal.classList.remove('open');
    resetStudentUploadPreviewPanels();
    document.body.style.overflow = '';
}

document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('modal-view-student-upload');
    const iframe = document.getElementById('student-upload-preview-frame');
    const titleEl = document.getElementById('student-upload-preview-title');
    const metaEl = document.getElementById('student-upload-preview-meta');
    const dlBtn = document.getElementById('student-upload-preview-download-btn');

    document.querySelectorAll('[data-lms-file-preview]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const previewUrl = btn.getAttribute('data-lms-file-preview');
            const kind = btn.getAttribute('data-preview-kind') || 'file';
            const fileLabel = btn.getAttribute('data-file-label') || '';
            const fileName = btn.getAttribute('data-file-name') || '';
            const dlUrl = btn.getAttribute('data-download-url') || '#';

            if (!modal || !previewUrl || !iframe) return;

            resetStudentUploadPreviewPanels();
            if (titleEl) titleEl.textContent = 'Uploaded file preview';
            if (metaEl) metaEl.textContent = [fileLabel, fileName].filter(Boolean).join(' · ');
            if (dlBtn) dlBtn.href = dlUrl;

            const openShell = () => {
                modal.classList.add('open');
                document.body.style.overflow = 'hidden';
            };

            if (kind === 'pdf') {
                iframe.style.display = '';
                iframe.src = previewUrl + '#toolbar=0';
                openShell();
                return;
            }

            if (kind === 'office_embed') {
                iframe.style.display = '';
                iframe.src = 'https://view.officeapps.live.com/op/embed.aspx?src=' + encodeURIComponent(previewUrl);
                openShell();
                return;
            }

            if (kind === 'docx') {
                const loadingEl = document.getElementById('student-upload-docx-loading');
                const docxWrapEl = document.getElementById('student-upload-docx-container');
                const unsupEl = document.getElementById('student-upload-preview-unsupported');
                if (!loadingEl || !docxWrapEl || !unsupEl) return;

                openShell();
                loadingEl.style.display = 'flex';
                fetch(previewUrl, { credentials: 'same-origin' })
                    .then((response) => {
                        if (!response.ok) throw new Error('Preview fetch failed');
                        return response.blob();
                    })
                    .then((blob) => {
                        loadingEl.style.display = 'none';
                        const docxApi = typeof docx !== 'undefined' ? docx : (typeof window.docx !== 'undefined' ? window.docx : null);
                        if (docxApi && typeof docxApi.renderAsync === 'function') {
                            docxWrapEl.style.display = 'block';
                            return docxApi.renderAsync(blob, docxWrapEl, null, {
                                className: 'docx',
                                inWrapper: true,
                                ignoreWidth: false,
                                ignoreHeight: false,
                                breakPages: true,
                            });
                        }
                        unsupEl.style.display = 'flex';
                        return null;
                    })
                    .catch(() => {
                        loadingEl.style.display = 'none';
                        unsupEl.style.display = 'flex';
                    });
                return;
            }

            iframe.style.display = '';
            iframe.src = previewUrl;
            openShell();
        });
    });

    modal?.querySelector('.lms-modal-backdrop')?.addEventListener('click', closeStudentUploadPreviewModal);
    modal?.querySelector('[data-student-upload-preview-close]')?.addEventListener('click', closeStudentUploadPreviewModal);

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal?.classList.contains('open')) {
            closeStudentUploadPreviewModal();
        }
    });

    const revealTimers = new WeakMap();
    document.querySelectorAll('.lms-blank-answer-chip.is-wrong[data-reveal-correct]').forEach((chip) => {
        chip.addEventListener('mouseenter', () => {
            const t = setTimeout(() => {
                chip.classList.add('revealed');
                chip.setAttribute('data-reveal-state', 'shown');
            }, 1000);
            revealTimers.set(chip, t);
        });
        chip.addEventListener('mouseleave', () => {
            const t = revealTimers.get(chip);
            if (t) clearTimeout(t);
            if (chip.getAttribute('data-reveal-state') !== 'pinned') {
                chip.classList.remove('revealed');
                chip.setAttribute('data-reveal-state', 'hidden');
            }
        });
        chip.addEventListener('click', () => {
            const pinned = chip.getAttribute('data-reveal-state') === 'pinned';
            if (pinned) {
                chip.classList.remove('revealed');
                chip.setAttribute('data-reveal-state', 'hidden');
            } else {
                chip.classList.add('revealed');
                chip.setAttribute('data-reveal-state', 'pinned');
            }
        });
    });
});
</script>
@endsection
