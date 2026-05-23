@if (! $aiSetupConfigured)
    <div class="alert error" role="alert">
        <span>AI is not configured. Add <code>GROQ_API_KEY</code> to your <code>.env</code> file. You can use this assistant once configured.</span>
    </div>
@endif

@if ($isBrandNewSchool)
    <div class="ai-setup-hint">
        <strong>Welcome!</strong>
        Your school has no departments, programs, or subjects yet. Use this assistant to bootstrap the basics, or
        <a href="{{ url('/tenant/admin/structure/add') }}">set up manually</a>.
    </div>
@else
    <div class="ai-setup-hint subtle">
        Existing structure: <strong>{{ $aiSetupDepartmentCount }}</strong> departments,
        <strong>{{ $aiSetupProgramCount }}</strong> programs,
        <strong>{{ $aiSetupSubjectCount }}</strong> subjects.
        AI will skip duplicates by code.
    </div>
@endif

<section class="ai-setup-card ai-setup-chat-card" id="aiSetupChat" aria-label="AI setup chat">
    <div class="ai-chat-messages" id="aiChatMessages" role="log" aria-live="polite" aria-relevant="additions"></div>

    <div class="ai-chat-composer">
        <div class="ai-chat-composer-inner">
            <div class="ai-chat-scope-label">Mode</div>
            <div class="ai-chat-scope-pills" role="group" aria-label="Generation mode">
                <button type="button" class="ai-chat-scope-pill is-active" data-scope="auto">Auto</button>
                <button type="button" class="ai-chat-scope-pill" data-scope="departments">Departments</button>
                <button type="button" class="ai-chat-scope-pill" data-scope="programs">Programs</button>
                <button type="button" class="ai-chat-scope-pill" data-scope="subjects">Subjects</button>
                <button type="button" class="ai-chat-scope-pill" data-scope="curriculum">Curriculum</button>
            </div>

            <div class="ai-chat-upload-compact">
                <input id="aiSetupDocInput" type="file" accept=".pdf,.doc,.docx,.txt,.png,.jpg,.jpeg,.webp,.gif,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,text/plain,image/*" hidden>
                <button type="button" class="btn ghost sm ai-chat-attach-btn" id="aiChatAttachBtn" title="Attach document or image" aria-label="Attach file">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                    Attach
                </button>
                <span id="aiChatAttachHint" class="ai-chat-attach-hint">PDF, Word, text, or image · max 25 MB</span>
                <div id="aiSetupDocStatus" class="ai-setup-doc-status ai-chat-doc-status hidden">
                    <img id="aiSetupDocPreview" class="ai-setup-doc-preview hidden" alt="">
                    <div class="ai-setup-doc-info">
                        <strong id="aiSetupDocName">—</strong>
                        <small id="aiSetupDocMeta">—</small>
                    </div>
                    <button type="button" class="btn ghost sm" id="aiSetupDocClear">Remove</button>
                </div>
            </div>
            <div id="aiSetupDocInstructionsWrap" class="ai-setup-doc-instructions ai-chat-doc-instructions hidden">
                <label class="ai-setup-label" for="aiSetupDocInstructions">Instructions for this file (optional)</label>
                <textarea id="aiSetupDocInstructions" class="ai-setup-input" rows="2" maxlength="2000" placeholder="e.g. Only extract the BSIT table; use Course Code as subject code."></textarea>
                <div class="ai-setup-doc-instructions-actions">
                    <button type="button" class="btn ghost sm" id="aiSetupDocReread">Re-read with instructions</button>
                </div>
            </div>
            <div id="aiSetupDocError" class="ai-setup-doc-error hidden"></div>

            <div class="ai-chat-input-row">
                <label for="aiChatInput" class="visually-hidden">Message</label>
                <textarea id="aiChatInput" class="ai-chat-input" rows="2" placeholder="Describe your school, programs, or paste details… (Shift+Enter for new line)" {{ $aiSetupConfigured ? '' : 'disabled' }}></textarea>
                <button type="button" class="btn primary ai-chat-send" id="aiChatSendBtn" {{ $aiSetupConfigured ? '' : 'disabled' }} title="Send">
                    <span class="ai-chat-send-label">Send</span>
                </button>
            </div>
            <div class="ai-chat-composer-footer ai-chat-composer-footer--split">
                <button type="button" class="btn ghost sm" id="aiChatEditLastBtn" disabled>Edit last prompt</button>
                @if ($aiSetupInModal)
                    <button type="button" class="btn ghost sm js-ai-setup-modal-close">Close</button>
                @else
                    <a href="{{ url('/tenant/admin?tab=structure') }}" class="btn ghost sm">Cancel</a>
                @endif
            </div>
        </div>
    </div>
</section>
