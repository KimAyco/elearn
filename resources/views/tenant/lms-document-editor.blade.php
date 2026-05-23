@extends('layouts.app')

@section('title', 'LMS Document Editor')

@section('content')
@include('tenant.partials.tenant-mock-ui')
<div class="app-shell tenant-ui-mock">
    @include('tenant.partials.sidebar', ['active' => 'lms', 'sidebarClass' => 'sidebar--edu-mock'])

    <div class="main-content">
        @include('tenant.partials.mock-topbar')

        <main class="page-body lms-class-dashboard">
            <div class="lms-dash-breadcrumb">
                <a href="{{ url('/tenant/dashboard') }}">Dashboard</a>
                <span class="lms-bread-sep">›</span>
                <a href="{{ url('/tenant/lms') }}">LMS</a>
                <span class="lms-bread-sep">›</span>
                <a href="{{ url('/tenant/lms/classes/'.$classGroup->id.'/'.$subject->id) }}">{{ $classGroup->name ?? 'Class' }}</a>
                <span class="lms-bread-sep">›</span>
                <span>Document Editor</span>
            </div>

            @if (session('status'))
                <div class="lms-dash-alert lms-dash-alert-success">
                    <span>{{ session('status') }}</span>
                </div>
            @endif
            @if ($errors->any())
                <div class="lms-dash-alert lms-dash-alert-error">
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <div class="lms-doc-editor-wrap">
                <div class="lms-doc-editor-head">
                    <div>
                        <h1 class="lms-doc-editor-title">Create Document Resource</h1>
                        <p class="lms-doc-editor-sub">Write full content, format it, and publish directly to this course.</p>
                    </div>
                    <a href="{{ url('/tenant/lms/classes/'.$classGroup->id.'/'.$subject->id) }}" class="btn sm ghost">Back to Class</a>
                </div>

                <form method="post" action="{{ url('/tenant/lms/classes/' . $classGroup->id . '/' . $subject->id . '/modules') }}" id="lms-document-editor-form">
                    @csrf
                    <input type="hidden" name="type" value="doc">
                    <input type="hidden" name="doc_content" id="lms-doc-content-hidden" value="{{ old('doc_content', old('content', '')) }}">

                    <div class="lms-doc-editor-grid">
                        <div class="lms-doc-editor-main">
                            <div class="lms-doc-toolbar" role="toolbar" aria-label="Document formatting">
                                <select class="lms-doc-tool-select" data-select-action="format-block" aria-label="Block type">
                                    <option value="">Paragraph</option>
                                    <option value="h1">Heading 1</option>
                                    <option value="h2">Heading 2</option>
                                    <option value="h3">Heading 3</option>
                                    <option value="h4">Heading 4</option>
                                    <option value="blockquote">Quote</option>
                                    <option value="pre">Code block</option>
                                </select>
                                <select class="lms-doc-tool-select" data-select-action="font-size" aria-label="Font size">
                                    <option value="">Size</option>
                                    <option value="2">Small</option>
                                    <option value="3">Normal</option>
                                    <option value="4">Large</option>
                                    <option value="5">XL</option>
                                </select>
                                <button type="button" class="lms-doc-tool-btn" data-cmd="bold"><strong>B</strong></button>
                                <button type="button" class="lms-doc-tool-btn" data-cmd="italic"><em>I</em></button>
                                <button type="button" class="lms-doc-tool-btn" data-cmd="underline"><u>U</u></button>
                                <button type="button" class="lms-doc-tool-btn" data-cmd="strikeThrough"><s>S</s></button>
                                <button type="button" class="lms-doc-tool-btn" data-cmd="subscript">Sub</button>
                                <button type="button" class="lms-doc-tool-btn" data-cmd="superscript">Sup</button>
                                <button type="button" class="lms-doc-tool-btn" data-cmd="justifyLeft">Left</button>
                                <button type="button" class="lms-doc-tool-btn" data-cmd="justifyCenter">Center</button>
                                <button type="button" class="lms-doc-tool-btn" data-cmd="justifyRight">Right</button>
                                <button type="button" class="lms-doc-tool-btn" data-cmd="insertUnorderedList">Bullets</button>
                                <button type="button" class="lms-doc-tool-btn" data-cmd="insertOrderedList">Numbered</button>
                                <button type="button" class="lms-doc-tool-btn" data-cmd="outdent">Outdent</button>
                                <button type="button" class="lms-doc-tool-btn" data-cmd="indent">Indent</button>
                                <label class="lms-doc-color">
                                    A
                                    <input type="color" data-color-action="foreColor" value="#0f172a" aria-label="Text color">
                                </label>
                                <label class="lms-doc-color">
                                    BG
                                    <input type="color" data-color-action="hiliteColor" value="#fff59d" aria-label="Highlight color">
                                </label>
                                <button type="button" class="lms-doc-tool-btn" data-action="link">Link</button>
                                <button type="button" class="lms-doc-tool-btn" data-cmd="unlink">Unlink</button>
                                <button type="button" class="lms-doc-tool-btn" data-action="image">Image URL</button>
                                <button type="button" class="lms-doc-tool-btn" data-action="table">Table</button>
                                <button type="button" class="lms-doc-tool-btn" data-cmd="insertHorizontalRule">Divider</button>
                                <button type="button" class="lms-doc-tool-btn" data-cmd="removeFormat">Clear format</button>
                                <button type="button" class="lms-doc-tool-btn" data-cmd="undo">Undo</button>
                                <button type="button" class="lms-doc-tool-btn" data-cmd="redo">Redo</button>
                                <button type="button" class="lms-doc-tool-btn" data-action="source">HTML</button>
                            </div>
                            <div id="lms-doc-editor" class="lms-doc-editor-surface" contenteditable="true" aria-label="Document editor">{!! old('doc_content', old('content', '')) !!}</div>
                        </div>

                        <div class="lms-doc-editor-side">
                            <div class="lms-form-group">
                                <label>Title</label>
                                <input name="title" type="text" value="{{ old('title') }}" required maxlength="140" class="lms-input" placeholder="e.g. Week 1 Reading Notes">
                            </div>
                            <div class="lms-form-group">
                                <label>Description <span class="lms-optional">(optional)</span></label>
                                <textarea name="description" rows="3" maxlength="2000" class="lms-input" placeholder="Short notes for students...">{{ old('description') }}</textarea>
                            </div>
                            @if (($lessons ?? collect())->isNotEmpty())
                                <div class="lms-form-group">
                                    <label>Section <span class="lms-optional">(optional)</span></label>
                                    <select name="lesson_id" class="lms-input">
                                        <option value="">— Ungrouped —</option>
                                        @foreach ($lessons as $lesson)
                                            <option value="{{ $lesson->id }}" @selected((string) old('lesson_id', $selectedLessonId ?? '') === (string) $lesson->id)>{{ $lesson->title }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            <button type="submit" class="lms-btn-primary" style="width:100%;">Save Document Resource</button>
                        </div>
                    </div>
                </form>
            </div>
        </main>
    </div>
</div>
@endsection

@push('styles')
<style>
    .lms-doc-editor-wrap{ background:#fff; border:1px solid #dbe6ff; border-radius:18px; padding:20px; }
    .lms-doc-editor-head{ display:flex; justify-content:space-between; align-items:flex-start; gap:12px; margin-bottom:14px; }
    .lms-doc-editor-title{ margin:0; font-size:1.2rem; color:#0f172a; }
    .lms-doc-editor-sub{ margin:4px 0 0; color:#64748b; font-size:.86rem; }
    .lms-doc-editor-grid{ display:grid; grid-template-columns:minmax(0, 1fr) 280px; gap:16px; }
    .lms-doc-editor-main{ border:1px solid #dbe6ff; border-radius:12px; background:#fff; overflow:hidden; min-height:70vh; }
    .lms-doc-toolbar{ display:flex; flex-wrap:wrap; gap:8px; padding:10px; border-bottom:1px solid #dbe6ff; background:#f8fbff; }
    .lms-doc-tool-btn{ border:1px solid #cddffb; background:#fff; color:#1f2937; border-radius:8px; padding:6px 10px; font-size:.78rem; font-weight:700; cursor:pointer; }
    .lms-doc-tool-btn:hover{ background:#ecf4ff; }
    .lms-doc-tool-select{ border:1px solid #cddffb; background:#fff; color:#0f172a; border-radius:8px; padding:6px 8px; font-size:.78rem; font-weight:700; }
    .lms-doc-color{ display:inline-flex; align-items:center; gap:6px; border:1px solid #cddffb; background:#fff; color:#0f172a; border-radius:8px; padding:4px 8px; font-size:.72rem; font-weight:800; }
    .lms-doc-color input{ width:24px; height:24px; padding:0; border:0; background:none; cursor:pointer; }
    .lms-doc-editor-surface{ min-height:calc(70vh - 56px); padding:16px; outline:none; line-height:1.6; color:#0f172a; }
    .lms-doc-editor-surface.is-source-mode{ font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace; white-space: pre; }
    .lms-doc-editor-surface:empty:before{ content:'Start writing your document here...'; color:#94a3b8; }
    .lms-doc-editor-side{ border:1px solid #dbe6ff; border-radius:12px; background:#f8fbff; padding:14px; height:fit-content; }
    @media (max-width: 1100px){
        .lms-doc-editor-grid{ grid-template-columns:1fr; }
    }
</style>
@endpush

@push('scripts')
<script>
    (function () {
        const editor = document.getElementById('lms-doc-editor');
        const hiddenInput = document.getElementById('lms-doc-content-hidden');
        const form = document.getElementById('lms-document-editor-form');
        if (!editor || !hiddenInput || !form) return;
        let sourceMode = false;

        const applyCommand = (cmd, value) => {
            if (sourceMode) return;
            editor.focus();
            document.execCommand(cmd, false, value || null);
        };

        document.querySelectorAll('.lms-doc-tool-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const action = btn.getAttribute('data-action');
                if (action === 'link') {
                    const raw = window.prompt('Enter link URL');
                    const url = (raw || '').trim();
                    if (url) applyCommand('createLink', url);
                    return;
                }
                if (action === 'image') {
                    const raw = window.prompt('Enter image URL');
                    const url = (raw || '').trim();
                    if (url) applyCommand('insertImage', url);
                    return;
                }
                if (action === 'table') {
                    if (sourceMode) return;
                    const rows = Math.max(1, parseInt(window.prompt('Rows?', '2') || '2', 10));
                    const cols = Math.max(1, parseInt(window.prompt('Columns?', '2') || '2', 10));
                    let html = '<table style="border-collapse:collapse; width:100%;"><tbody>';
                    for (let r = 0; r < rows; r += 1) {
                        html += '<tr>';
                        for (let c = 0; c < cols; c += 1) {
                            html += '<td style="border:1px solid #cbd5e1; padding:6px;">&nbsp;</td>';
                        }
                        html += '</tr>';
                    }
                    html += '</tbody></table><p></p>';
                    applyCommand('insertHTML', html);
                    return;
                }
                if (action === 'source') {
                    sourceMode = !sourceMode;
                    if (sourceMode) {
                        editor.textContent = editor.innerHTML;
                        editor.classList.add('is-source-mode');
                    } else {
                        editor.innerHTML = editor.textContent || '';
                        editor.classList.remove('is-source-mode');
                    }
                    return;
                }
                const cmd = btn.getAttribute('data-cmd');
                const value = btn.getAttribute('data-value');
                if (cmd) applyCommand(cmd, value);
            });
        });

        document.querySelectorAll('[data-select-action]').forEach((selectEl) => {
            selectEl.addEventListener('change', () => {
                const action = selectEl.getAttribute('data-select-action');
                const value = selectEl.value;
                if (!value) return;
                if (action === 'format-block') {
                    applyCommand('formatBlock', value);
                } else if (action === 'font-size') {
                    applyCommand('fontSize', value);
                }
                selectEl.value = '';
            });
        });

        document.querySelectorAll('[data-color-action]').forEach((inputEl) => {
            inputEl.addEventListener('input', () => {
                const cmd = inputEl.getAttribute('data-color-action');
                const value = inputEl.value;
                if (cmd && value) applyCommand(cmd, value);
            });
        });

        form.addEventListener('submit', (event) => {
            const html = sourceMode ? (editor.textContent || '').trim() : editor.innerHTML.trim();
            const text = sourceMode ? (editor.textContent || '').replace(/<[^>]+>/g, '').trim() : editor.textContent.trim();
            if (!text) {
                event.preventDefault();
                window.alert('Document content is required.');
                return;
            }
            hiddenInput.value = html;
        });
    })();
</script>
@endpush
