@push('scripts')
<script>
(function () {
    const inModal = @json($aiSetupInModal ?? false);
    const aiConfigured = @json($aiSetupConfigured);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const generateUrl = @json(url('/tenant/admin/ai-setup/generate'));
    const extractUrl = @json(url('/tenant/admin/ai-setup/extract'));
    const commitBatchUrl = @json(url('/tenant/admin/ai-setup/commit-batch'));
    const adminStructureUrl = @json(url('/tenant/admin?tab=structure'));

    const messagesEl = document.getElementById('aiChatMessages');
    const chatInput = document.getElementById('aiChatInput');
    const sendBtn = document.getElementById('aiChatSendBtn');
    const attachBtn = document.getElementById('aiChatAttachBtn');
    const editLastBtn = document.getElementById('aiChatEditLastBtn');
    if (!messagesEl || !sendBtn || !chatInput) {
        return;
    }

    if (attachBtn) attachBtn.disabled = !aiConfigured;
    const scopePills = document.querySelectorAll('.ai-chat-scope-pill');

    let messageEl = null;
    let commitSummary = null;
    let currentReviewWrap = null;

    const docInput = document.getElementById('aiSetupDocInput');
    const docStatus = document.getElementById('aiSetupDocStatus');
    const docNameEl = document.getElementById('aiSetupDocName');
    const docMetaEl = document.getElementById('aiSetupDocMeta');
    const docClearBtn = document.getElementById('aiSetupDocClear');
    const docErrorEl = document.getElementById('aiSetupDocError');
    const docPreviewEl = document.getElementById('aiSetupDocPreview');
    const docInstructionsWrap = document.getElementById('aiSetupDocInstructionsWrap');
    const docInstructionsEl = document.getElementById('aiSetupDocInstructions');
    const docRereadBtn = document.getElementById('aiSetupDocReread');
    let docPreviewObjectUrl = null;
    let lastUploadedFile = null;

    let currentScope = 'auto';
    let documentPayload = null;
    const userMessageHistory = [];

    const SCOPE_LABELS = {
        auto: 'structure (auto)',
        departments: 'departments',
        programs: 'programs',
        subjects: 'subjects',
        curriculum: 'curriculum mapping',
    };

    function humanScopeTitle(scope) {
        const m = {
            departments: 'Departments',
            programs: 'Programs',
            subjects: 'Subjects',
            curriculum: 'Curriculum mapping',
        };
        return m[scope] || scope;
    }

    function scrollChatToBottom() {
        if (!messagesEl) return;
        messagesEl.scrollTop = messagesEl.scrollHeight;
    }

    function appendBubble(kind, contentHtml) {
        const div = document.createElement('div');
        if (kind === 'user') {
            div.className = 'ai-chat-bubble ai-chat-bubble--user';
            div.textContent = contentHtml;
        } else if (kind === 'typing') {
            div.className = 'ai-chat-bubble ai-chat-bubble--typing';
            div.textContent = contentHtml;
            div.setAttribute('data-typing', '1');
        } else if (kind === 'error') {
            div.className = 'ai-chat-bubble ai-chat-bubble--error';
            div.textContent = contentHtml;
        } else {
            div.className = 'ai-chat-bubble ai-chat-bubble--assistant';
            div.innerHTML = '<div class="ai-chat-bubble-meta">Assistant</div>' + contentHtml;
        }
        messagesEl.appendChild(div);
        scrollChatToBottom();
        return div;
    }

    function removeTypingBubbles() {
        messagesEl.querySelectorAll('[data-typing="1"]').forEach(function (el) { el.remove(); });
    }

    function discardReview() {
        if (currentReviewWrap && currentReviewWrap.parentNode) {
            currentReviewWrap.parentNode.removeChild(currentReviewWrap);
        }
        currentReviewWrap = null;
        messageEl = null;
        commitSummary = null;
        appendBubble('assistant', '<p>Draft discarded. Send another message when you are ready.</p>');
        scrollChatToBottom();
        updateEditLastPromptButton();
    }

    function buildReviewSection() {
        if (currentReviewWrap && currentReviewWrap.parentNode) {
            currentReviewWrap.parentNode.removeChild(currentReviewWrap);
        }
        const wrap = document.createElement('div');
        wrap.className = 'ai-chat-review-wrap';
        wrap.innerHTML = '' +
            '<h3>Review &amp; edit</h3>' +
            '<p class="ai-setup-subtle">Uncheck rows you do not want. Edit fields inline, then save. You can send more messages below to add rows to this same draft before <strong>Create all</strong>.</p>' +
            '<div id="aiSetupResultMessage" class="ai-setup-result-message hidden"></div>' +
            '<div id="aiSetupPhasesRoot" class="ai-setup-phases-root"></div>' +
            '<div class="ai-chat-review-actions">' +
            '<button type="button" class="btn primary" id="aiSetupCommitBtn">Create selected</button>' +
            '<button type="button" class="btn ghost" id="aiSetupBackBtn">Discard draft</button>' +
            '</div>' +
            '<div id="aiSetupCommitSummary" class="ai-setup-commit-summary hidden"></div>';
        messagesEl.appendChild(wrap);
        currentReviewWrap = wrap;
        messageEl = wrap.querySelector('#aiSetupResultMessage');
        commitSummary = wrap.querySelector('#aiSetupCommitSummary');

        wrap.querySelector('#aiSetupBackBtn').addEventListener('click', discardReview);
        wrap.querySelector('#aiSetupCommitBtn').addEventListener('click', onCommitClick);
        return wrap;
    }

    function fillReviewPhases(phases) {
        const root = currentReviewWrap && currentReviewWrap.querySelector('#aiSetupPhasesRoot');
        if (!root) return;
        root.innerHTML = '';
        phases.forEach(function (phase) {
            const scope = phase.scope;
            const items = Array.isArray(phase.items) ? phase.items : [];
            const phaseWrap = document.createElement('div');
            phaseWrap.className = 'ai-chat-phase';
            phaseWrap.setAttribute('data-phase-scope', scope);

            const h4 = document.createElement('h4');
            h4.className = 'ai-chat-phase-title';
            h4.textContent = humanScopeTitle(scope);

            const tw = document.createElement('div');
            tw.className = 'ai-setup-table-wrap';

            const table = document.createElement('table');
            table.className = 'ai-setup-table';
            table.appendChild(document.createElement('thead'));
            table.appendChild(document.createElement('tbody'));

            phaseWrap.appendChild(h4);
            tw.appendChild(table);
            phaseWrap.appendChild(tw);
            root.appendChild(phaseWrap);

            renderReviewIntoTable(table, scope, items);
        });

        refreshCommitBtnLabelFromPhasesRoot();
    }

    function refreshCommitBtnLabelFromPhasesRoot() {
        if (!currentReviewWrap) return;
        const root = currentReviewWrap.querySelector('#aiSetupPhasesRoot');
        const commitBtn = currentReviewWrap.querySelector('#aiSetupCommitBtn');
        if (!root || !commitBtn) return;
        const n = root.querySelectorAll('.ai-chat-phase').length;
        commitBtn.textContent = n > 1 ? 'Create all' : 'Create selected';
    }

    function dedupeKeyFromItem(scope, item) {
        if (scope === 'departments') {
            return String(item.code || '').toUpperCase().trim();
        }
        if (scope === 'programs') {
            return String(item.code || '').toUpperCase().trim();
        }
        if (scope === 'subjects') {
            return String(item.code || '').toUpperCase().trim() + '\u0001' + String(item.title || '').trim().toLowerCase();
        }
        if (scope === 'curriculum') {
            return [
                String(item.program_code || '').toUpperCase().trim(),
                String(item.subject_code || '').toUpperCase().trim(),
                String(item.year_level != null ? item.year_level : ''),
                String(item.term_index != null ? item.term_index : ''),
            ].join('|');
        }
        return '';
    }

    function readRowToItem(tr, scope) {
        const cols = SCOPE_COLUMNS[scope] || [];
        const item = {};
        cols.forEach(function (c) {
            const input = tr.querySelector('[data-key="' + c.key + '"]');
            if (!input) return;
            let v = input.value;
            if (c.uppercase && typeof v === 'string') v = v.toUpperCase().trim();
            if (c.list) {
                v = String(v || '')
                    .split(/[,\s]+/)
                    .map(function (s) { return s.toUpperCase().trim(); })
                    .filter(Boolean);
            } else if (c.type === 'number') {
                v = v === '' ? null : Number(v);
            }
            item[c.key] = v;
        });
        return item;
    }

    function collectExistingDedupeKeys(tbody, scope) {
        const map = {};
        if (!tbody) return map;
        Array.from(tbody.querySelectorAll('tr')).forEach(function (tr) {
            const item = readRowToItem(tr, scope);
            const k = dedupeKeyFromItem(scope, item);
            if (k) map[k] = true;
        });
        return map;
    }

    function addTableRowForItem(tbody, scope, item) {
        const cols = SCOPE_COLUMNS[scope] || [];
        const tr = document.createElement('tr');

        const cbTd = document.createElement('td');
        const cb = document.createElement('input');
        cb.type = 'checkbox';
        cb.className = 'ai-row-toggle';
        cb.checked = true;
        cb.addEventListener('change', function () {
            tr.classList.toggle('is-disabled', !cb.checked);
        });
        cbTd.appendChild(cb);
        tr.appendChild(cbTd);

        cols.forEach(function (c) {
            const td = document.createElement('td');
            const input = buildInput(c, item[c.key]);
            td.appendChild(input);
            tr.appendChild(td);
        });

        tbody.appendChild(tr);
    }

    function mergeReviewPhases(phases) {
        const root = currentReviewWrap && currentReviewWrap.querySelector('#aiSetupPhasesRoot');
        if (!root) return;

        phases.forEach(function (phase) {
            const scope = phase.scope;
            const items = Array.isArray(phase.items) ? phase.items : [];
            let phaseWrap = root.querySelector('.ai-chat-phase[data-phase-scope="' + scope + '"]');
            let table;

            if (!phaseWrap) {
                phaseWrap = document.createElement('div');
                phaseWrap.className = 'ai-chat-phase';
                phaseWrap.setAttribute('data-phase-scope', scope);

                const h4 = document.createElement('h4');
                h4.className = 'ai-chat-phase-title';
                h4.textContent = humanScopeTitle(scope);

                const tw = document.createElement('div');
                tw.className = 'ai-setup-table-wrap';

                table = document.createElement('table');
                table.className = 'ai-setup-table';
                table.appendChild(document.createElement('thead'));
                table.appendChild(document.createElement('tbody'));

                phaseWrap.appendChild(h4);
                tw.appendChild(table);
                phaseWrap.appendChild(tw);
                root.appendChild(phaseWrap);

                renderReviewIntoTable(table, scope, items);
            } else {
                table = phaseWrap.querySelector('table.ai-setup-table');
                const tbody = table && table.querySelector('tbody');
                if (!table || !tbody) return;

                const existing = collectExistingDedupeKeys(tbody, scope);
                let added = 0;
                items.forEach(function (item) {
                    const k = dedupeKeyFromItem(scope, item);
                    if (!k || existing[k]) return;
                    addTableRowForItem(tbody, scope, item);
                    existing[k] = true;
                    added++;
                });
                if (added > 0) {
                    const selAll = table.querySelector('thead input[type="checkbox"]');
                    if (selAll) {
                        selAll.checked = true;
                    }
                }
            }
        });

        refreshCommitBtnLabelFromPhasesRoot();
    }

    function updateEditLastPromptButton() {
        if (!editLastBtn) return;
        editLastBtn.disabled = userMessageHistory.length === 0 || sendBtn.disabled;
    }

    function editLastUserTurn() {
        if (userMessageHistory.length === 0) return;
        const lastText = userMessageHistory.pop();
        const users = messagesEl.querySelectorAll('.ai-chat-bubble--user');
        if (users.length === 0) {
            userMessageHistory.push(lastText);
            return;
        }
        const lastUser = users[users.length - 1];
        let n = lastUser;
        while (n) {
            const nx = n.nextSibling;
            messagesEl.removeChild(n);
            n = nx;
        }
        chatInput.value = lastText;
        currentReviewWrap = null;
        messageEl = null;
        commitSummary = null;
        scrollChatToBottom();
        updateEditLastPromptButton();
        chatInput.focus();
    }

    scopePills.forEach(function (pill) {
        pill.addEventListener('click', function () {
            const sc = pill.getAttribute('data-scope');
            if (!sc) return;
            currentScope = sc;
            scopePills.forEach(function (p) { p.classList.toggle('is-active', p === pill); });
        });
    });

    if (attachBtn) {
        attachBtn.addEventListener('click', function () {
            docInput.click();
        });
    }

    chatInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            onSend();
        }
    });

    sendBtn.addEventListener('click', onSend);

    if (editLastBtn) {
        editLastBtn.addEventListener('click', function () {
            editLastUserTurn();
        });
    }

    const SCOPE_COLUMNS = {
        departments: [
            { key: 'code', label: 'Code', type: 'text', uppercase: true, width: 90 },
            { key: 'name', label: 'Name', type: 'text', width: 240 },
            { key: 'description', label: 'Description', type: 'text' },
        ],
        programs: [
            { key: 'department_code', label: 'Dept code', type: 'text', uppercase: true, width: 90 },
            { key: 'code', label: 'Program code', type: 'text', uppercase: true, width: 110 },
            { key: 'name', label: 'Name', type: 'text', width: 240 },
            { key: 'degree_level', label: 'Degree', type: 'select', options: ['certificate','diploma','bachelor','master','doctorate'], width: 130 },
        ],
        subjects: [
            { key: 'code', label: 'Code', type: 'text', uppercase: true, width: 100 },
            { key: 'title', label: 'Title', type: 'text', width: 240 },
            { key: 'units', label: 'Units', type: 'number', step: '0.5', min: 0.5, max: 9, width: 80 },
            { key: 'weekly_hours', label: 'Hrs/wk', type: 'number', step: '0.5', min: 0.5, max: 12, width: 80 },
            { key: 'duration_weeks', label: 'Weeks', type: 'number', step: '1', min: 1, max: 26, width: 80 },
            { key: 'program_codes', label: 'Programs', type: 'text', uppercase: true, width: 140, list: true },
            { key: 'year_level', label: 'Year', type: 'number', step: '1', min: 1, max: 8, width: 70 },
            { key: 'term_index', label: 'Term', type: 'number', step: '1', min: 1, max: 4, width: 70 },
        ],
        curriculum: [
            { key: 'program_code', label: 'Program', type: 'text', uppercase: true, width: 110 },
            { key: 'subject_code', label: 'Subject', type: 'text', uppercase: true, width: 110 },
            { key: 'year_level', label: 'Year', type: 'number', step: '1', min: 1, max: 8, width: 80 },
            { key: 'term_index', label: 'Term', type: 'number', step: '1', min: 1, max: 4, width: 80 },
        ],
    };

    if (docInput) {
        docInput.addEventListener('change', function () {
            const file = docInput.files && docInput.files[0];
            if (!file) return;
            uploadDocument(file);
        });
    }

    if (docRereadBtn) {
        docRereadBtn.addEventListener('click', function () {
            if (!lastUploadedFile) {
                showDocError('No file is selected. Pick a file first.');
                return;
            }
            uploadDocument(lastUploadedFile);
        });
    }

    if (docClearBtn) {
        docClearBtn.addEventListener('click', function () {
            clearDocument();
        });
    }

    async function uploadDocument(file) {
        showDocError('');
        lastUploadedFile = file;

        const sizeMb = (file.size / (1024 * 1024)).toFixed(2);
        const isImage = (file.type || '').startsWith('image/');

        if (docPreviewObjectUrl) {
            URL.revokeObjectURL(docPreviewObjectUrl);
            docPreviewObjectUrl = null;
        }
        if (isImage) {
            docPreviewObjectUrl = URL.createObjectURL(file);
            docPreviewEl.src = docPreviewObjectUrl;
            docPreviewEl.classList.remove('hidden');
        } else {
            docPreviewEl.removeAttribute('src');
            docPreviewEl.classList.add('hidden');
        }

        docNameEl.textContent = file.name;
        docMetaEl.textContent = isImage ? 'Reading image with AI vision…' : 'Reading…';
        docStatus.classList.remove('hidden');
        docInstructionsWrap.classList.remove('hidden');
        docRereadBtn.disabled = true;
        docRereadBtn.textContent = 'Reading…';

        const fd = new FormData();
        fd.append('document', file);
        const instructions = (docInstructionsEl.value || '').trim();
        if (instructions) {
            fd.append('instructions', instructions);
        }

        try {
            const res = await fetch(extractUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: fd,
            });

            const data = await res.json().catch(function () { return {}; });

            if (!res.ok || data.ok === false) {
                resetRereadButton();
                showDocError(data.message || 'Failed to read this file.');
                return;
            }

            documentPayload = {
                document_text: data.document_text || '',
                document_name: data.document_name || file.name,
            };

            const chars = (data.character_count || (data.document_text || '').length).toLocaleString();
            const sourceLabel = isImage ? 'image' : 'document';
            const withInstr = data.instructions_applied ? ' · with instructions' : '';
            docMetaEl.textContent = sizeMb + ' MB · ' + chars + ' characters extracted from ' + sourceLabel + withInstr;
        } catch (err) {
            showDocError('Network error while uploading: ' + (err && err.message ? err.message : 'Unknown'));
        } finally {
            resetRereadButton();
        }
    }

    function resetRereadButton() {
        if (!docRereadBtn) return;
        docRereadBtn.disabled = false;
        docRereadBtn.textContent = 'Re-read with instructions';
    }

    function clearDocument() {
        documentPayload = null;
        lastUploadedFile = null;
        if (docInput) docInput.value = '';
        if (docInstructionsEl) docInstructionsEl.value = '';
        docStatus.classList.add('hidden');
        docInstructionsWrap.classList.add('hidden');
        docNameEl.textContent = '—';
        docMetaEl.textContent = '—';
        if (docPreviewObjectUrl) {
            URL.revokeObjectURL(docPreviewObjectUrl);
            docPreviewObjectUrl = null;
        }
        docPreviewEl.removeAttribute('src');
        docPreviewEl.classList.add('hidden');
        resetRereadButton();
    }

    function showDocError(msg) {
        if (!msg) {
            docErrorEl.classList.add('hidden');
            docErrorEl.textContent = '';
            return;
        }
        docErrorEl.classList.remove('hidden');
        docErrorEl.textContent = msg;
    }

    async function onSend() {
        if (sendBtn.disabled) return;

        const text = (chatInput.value || '').trim();
        const hasDoc = documentPayload && documentPayload.document_text;

        if (!text && !hasDoc) {
            appendBubble('error', 'Type a message or attach a document/image first.');
            return;
        }

        let lastUserBubbleEl = null;
        if (text) {
            lastUserBubbleEl = appendBubble('user', text);
            userMessageHistory.push(text);
            chatInput.value = '';
        } else {
            appendBubble('user', '(Using attached file only)');
        }

        const hadOpenReview = !!(currentReviewWrap && currentReviewWrap.parentNode && messagesEl.contains(currentReviewWrap));

        const notes = userMessageHistory.join('\n\n');
        const activePill = document.querySelector('.ai-chat-scope-pill.is-active');
        const scopeFromUi = activePill && activePill.getAttribute('data-scope')
            ? activePill.getAttribute('data-scope')
            : currentScope;
        currentScope = scopeFromUi;

        const payload = {
            scope: currentScope,
            school_type: '',
            level: '',
            focus_areas: '',
            desired_count: '',
            notes: notes,
        };

        if (hasDoc) {
            payload.document_text = documentPayload.document_text;
            payload.document_name = documentPayload.document_name;
        }

        setLoading(true);
        const typingMsg = currentScope === 'auto'
            ? 'Working on your request…'
            : ('Working on your ' + (SCOPE_LABELS[currentScope] || currentScope) + '…');
        appendBubble('typing', typingMsg);

        try {
            const res = await fetch(generateUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(payload),
            });

            const data = await res.json().catch(function () { return {}; });
            removeTypingBubbles();

            if (! res.ok || data.ok === false) {
                appendBubble('error', data.message || 'AI request failed.');
                if (text && userMessageHistory.length > 0) {
                    userMessageHistory.pop();
                    if (lastUserBubbleEl && lastUserBubbleEl.parentNode) {
                        lastUserBubbleEl.parentNode.removeChild(lastUserBubbleEl);
                    }
                }
                updateEditLastPromptButton();
                return;
            }

            const phases = Array.isArray(data.phases) ? data.phases : [];
            if (phases.length === 0) {
                appendBubble('error', data.message || 'AI returned no items. Try adding more detail or a different scope.');
                if (text && userMessageHistory.length > 0) {
                    userMessageHistory.pop();
                    if (lastUserBubbleEl && lastUserBubbleEl.parentNode) {
                        lastUserBubbleEl.parentNode.removeChild(lastUserBubbleEl);
                    }
                }
                updateEditLastPromptButton();
                return;
            }

            currentScope = phases[0].scope || data.scope || payload.scope;

            let intro = '';
            if (hadOpenReview) {
                intro = '<p>Added the new rows to your open draft below (duplicate codes were skipped). Edit or uncheck, then save when ready.</p>';
            } else if (phases.length > 1) {
                intro = '<p>Here is a multi-part draft. Review each section, uncheck or edit rows, then <strong>Create all</strong> to save in order (programs before subjects, etc.).</p>';
            } else {
                const scopeLabel = SCOPE_LABELS[currentScope] || currentScope;
                intro = '<p>Here is a draft for <strong>' + escapeHtml(scopeLabel) + '</strong>. Review the table below, uncheck anything you do not want, edit cells if needed, then <strong>Create selected</strong>.</p>';
            }
            if (payload.scope === 'auto' && Array.isArray(data.inferred_scopes) && data.inferred_scopes.length > 0) {
                intro += '<p class="ai-setup-subtle">Detected steps: <strong>' + escapeHtml(data.inferred_scopes.join(' → ')) + '</strong></p>';
            }
            appendBubble('assistant', intro);

            if (hadOpenReview) {
                if (commitSummary) {
                    commitSummary.classList.add('hidden');
                    commitSummary.innerHTML = '';
                }
                showReviewMessage('', '');
                mergeReviewPhases(phases);
            } else {
                buildReviewSection();
                if (commitSummary) {
                    commitSummary.classList.add('hidden');
                    commitSummary.innerHTML = '';
                }
                showReviewMessage('', '');
                fillReviewPhases(phases);
            }
            scrollChatToBottom();
            updateEditLastPromptButton();
        } catch (err) {
            removeTypingBubbles();
            appendBubble('error', 'Network error: ' + (err && err.message ? err.message : 'Unknown'));
            if (text && userMessageHistory.length > 0) {
                userMessageHistory.pop();
                if (lastUserBubbleEl && lastUserBubbleEl.parentNode) {
                    lastUserBubbleEl.parentNode.removeChild(lastUserBubbleEl);
                }
            }
            updateEditLastPromptButton();
        } finally {
            setLoading(false);
        }
    }

    async function onCommitClick() {
        const commitBtn = currentReviewWrap && currentReviewWrap.querySelector('#aiSetupCommitBtn');
        if (!commitBtn) return;

        const phases = collectCommitPhases();
        if (phases.length === 0) {
            showReviewMessage('Select at least one item to create.', 'error');
            return;
        }

        const defaultBtnLabel = phases.length > 1 ? 'Create all' : 'Create selected';

        commitBtn.disabled = true;
        commitBtn.textContent = 'Saving…';

        try {
            const res = await fetch(commitBatchUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ phases: phases }),
            });

            const data = await res.json().catch(function () { return {}; });

            if (! res.ok || data.ok === false) {
                renderCommitSummary({
                    ok: false,
                    message: data.message || 'Save failed.',
                    results: data.results || null,
                });
                return;
            }

            renderCommitSummary({
                ok: true,
                message: data.message || 'Saved.',
                results: data.results || null,
            });
        } catch (err) {
            renderCommitSummary({
                ok: false,
                message: 'Network error: ' + (err && err.message ? err.message : 'Unknown'),
                results: null,
            });
        } finally {
            commitBtn.disabled = false;
            commitBtn.textContent = defaultBtnLabel;
        }
    }

    function setLoading(on) {
        const busy = !aiConfigured || on;
        sendBtn.disabled = busy;
        chatInput.disabled = busy;
        if (attachBtn) attachBtn.disabled = busy;
        sendBtn.querySelector('.ai-chat-send-label').textContent = on ? '…' : 'Send';
        updateEditLastPromptButton();
    }

    function showReviewMessage(text, kind) {
        if (!messageEl) return;
        if (!text) {
            messageEl.classList.add('hidden');
            messageEl.classList.remove('error');
            messageEl.textContent = '';
            return;
        }
        messageEl.textContent = text;
        messageEl.classList.remove('hidden');
        messageEl.classList.toggle('error', kind === 'error');
    }

    function renderReviewIntoTable(tableEl, scope, items) {
        if (!tableEl) return;
        const cols = SCOPE_COLUMNS[scope] || [];
        const thead = tableEl.querySelector('thead');
        const tbody = tableEl.querySelector('tbody');

        thead.innerHTML = '';
        const headRow = document.createElement('tr');
        const selectTh = document.createElement('th');
        selectTh.style.width = '36px';
        const selAll = document.createElement('input');
        selAll.type = 'checkbox';
        selAll.checked = true;
        selAll.title = 'Select all';
        selAll.addEventListener('change', function () {
            tbody.querySelectorAll('input.ai-row-toggle').forEach(function (cb) {
                cb.checked = selAll.checked;
                cb.dispatchEvent(new Event('change'));
            });
        });
        selectTh.appendChild(selAll);
        headRow.appendChild(selectTh);

        cols.forEach(function (c) {
            const th = document.createElement('th');
            th.textContent = c.label;
            if (c.width) th.style.width = c.width + 'px';
            headRow.appendChild(th);
        });
        thead.appendChild(headRow);

        tbody.innerHTML = '';
        (items || []).forEach(function (item) {
            addTableRowForItem(tbody, scope, item);
        });
    }

    function buildInput(col, value) {
        if (col.type === 'select') {
            const sel = document.createElement('select');
            sel.className = 'ai-row-input';
            sel.dataset.key = col.key;
            (col.options || []).forEach(function (opt) {
                const o = document.createElement('option');
                o.value = opt;
                o.textContent = opt;
                if (String(value || '').toLowerCase() === opt) o.selected = true;
                sel.appendChild(o);
            });
            return sel;
        }
        const input = document.createElement('input');
        input.className = 'ai-row-input';
        if (col.uppercase) input.classList.add('ai-row-input--code');
        input.dataset.key = col.key;
        if (col.type === 'number') {
            input.type = 'number';
            if (col.step) input.step = col.step;
            if (typeof col.min !== 'undefined') input.min = col.min;
            if (typeof col.max !== 'undefined') input.max = col.max;
        } else {
            input.type = 'text';
        }
        if (col.list && Array.isArray(value)) {
            input.value = value.join(', ');
        } else {
            input.value = value === null || typeof value === 'undefined' ? '' : String(value);
        }
        return input;
    }

    function collectSelectedItemsFromTable(tableEl, scope) {
        if (!tableEl) return [];
        const cols = SCOPE_COLUMNS[scope] || [];
        const tbody = tableEl.querySelector('tbody');
        if (!tbody) return [];
        const rows = Array.from(tbody.querySelectorAll('tr'));
        const out = [];

        rows.forEach(function (tr) {
            const toggle = tr.querySelector('input.ai-row-toggle');
            if (!toggle || !toggle.checked) return;

            const item = {};
            cols.forEach(function (c) {
                const input = tr.querySelector('[data-key="' + c.key + '"]');
                if (!input) return;
                let v = input.value;
                if (c.uppercase && typeof v === 'string') v = v.toUpperCase().trim();
                if (c.list) {
                    v = String(v || '')
                        .split(/[,\s]+/)
                        .map(function (s) { return s.toUpperCase().trim(); })
                        .filter(Boolean);
                } else if (c.type === 'number') {
                    v = v === '' ? null : Number(v);
                }
                item[c.key] = v;
            });
            out.push(item);
        });

        return out;
    }

    function collectCommitPhases() {
        if (!currentReviewWrap) return [];
        const root = currentReviewWrap.querySelector('#aiSetupPhasesRoot');
        if (!root) return [];
        const phases = [];
        root.querySelectorAll('.ai-chat-phase').forEach(function (phaseWrap) {
            const scope = phaseWrap.getAttribute('data-phase-scope');
            if (!scope) return;
            const table = phaseWrap.querySelector('table.ai-setup-table');
            if (!table) return;
            const items = collectSelectedItemsFromTable(table, scope);
            if (items.length > 0) {
                phases.push({ scope: scope, items: items });
            }
        });
        return phases;
    }

    function renderCommitSummary(payload) {
        if (!commitSummary) return;
        commitSummary.classList.remove('hidden');
        commitSummary.classList.toggle('error', !payload.ok);

        let html = '<strong>' + escapeHtml(payload.message || (payload.ok ? 'Done.' : 'Error.')) + '</strong>';

        if (payload.results && Array.isArray(payload.results.rows) && payload.results.rows.length > 0) {
            const failed = payload.results.rows.filter(function (r) { return r.status === 'failed'; });
            const skipped = payload.results.rows.filter(function (r) { return r.status === 'skipped'; });
            if (failed.length > 0) {
                html += '<div style="margin-top:6px"><em>Failed:</em><ul>' +
                    failed.slice(0, 10).map(function (r) {
                        return '<li>' + escapeHtml(JSON.stringify(r.data || {})) + ' — ' + escapeHtml(r.reason || '') + '</li>';
                    }).join('') + '</ul></div>';
            }
            if (skipped.length > 0) {
                html += '<div style="margin-top:6px"><em>Skipped:</em> ' + skipped.length + ' (existing or duplicates).</div>';
            }
        }

        if (payload.ok) {
            if (inModal) {
                html += '<div style="margin-top:8px"><button type="button" class="btn primary sm js-ai-setup-reload">Close and refresh</button></div>';
            } else {
                html += '<div style="margin-top:8px"><a href="' + adminStructureUrl + '" class="btn primary sm">Back to Structure</a></div>';
            }
        }

        commitSummary.innerHTML = html;
        if (payload.ok && inModal) {
            const reloadBtn = commitSummary.querySelector('.js-ai-setup-reload');
            if (reloadBtn) {
                reloadBtn.addEventListener('click', function () {
                    window.location.reload();
                });
            }
        }
        scrollChatToBottom();
    }

    function escapeHtml(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    appendBubble('assistant', '<p>Hi! <strong>Auto</strong> figures out what to generate from your message (programs, subjects, departments, etc.). Use the other chips only if you want to force a single step.</p><p>After a draft appears, you can send more messages to <strong>add</strong> rows to the same draft before saving. Use <strong>Edit last prompt</strong> to pull your last message back into the box and resend.</p><p>Attach a PDF, Word file, or an image of a prospectus if that helps.</p>');
    updateEditLastPromptButton();
})();
</script>
@endpush
