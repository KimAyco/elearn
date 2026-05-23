@push('styles')
<style>
.ai-setup-modal-overlay {
    position: fixed;
    inset: 0;
    z-index: 1450;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
    background: rgba(15, 23, 42, 0.45);
}
.ai-setup-modal-overlay[hidden] {
    display: none !important;
}
.ai-setup-modal-dialog {
    width: min(960px, 100%);
    max-height: min(92vh, 900px);
    display: flex;
    flex-direction: column;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    box-shadow: 0 24px 50px rgba(15, 23, 42, 0.22);
    overflow: hidden;
}
.ai-setup-modal-header {
    flex: 0 0 auto;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 18px;
    background: #fff;
    border-bottom: 1px solid #e2e8f0;
}
.ai-setup-modal-header h2 {
    margin: 0;
    font-size: 1.05rem;
    font-weight: 700;
    color: #0f172a;
}
.ai-setup-modal-body {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto;
    padding: 14px 16px 18px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}
body.ai-setup-modal-open {
    overflow: hidden;
}

.visually-hidden {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    margin: -1px;
    overflow: hidden;
    clip: rect(0,0,0,0);
    white-space: nowrap;
    border: 0;
}
.ai-setup-page .page-header { margin-bottom: 20px; }
.ai-setup-page .breadcrumb a { color: var(--accent); }
.ai-setup-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    margin-bottom: 18px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.04);
}
.ai-setup-modal-body .ai-setup-card {
    margin-bottom: 0;
}
.ai-setup-chat-card {
    display: flex;
    flex-direction: column;
    min-height: min(58vh, 520px);
    max-height: min(70vh, 640px);
    padding: 0;
    overflow: hidden;
}
.ai-setup-hint {
    background: #f0f9ff;
    border: 1px solid #bae6fd;
    color: #075985;
    padding: 10px 14px;
    border-radius: 10px;
    margin-bottom: 0;
    font-size: 0.9rem;
}
.ai-setup-hint.subtle {
    background: #f8fafc;
    border-color: #e2e8f0;
    color: #475569;
}
.ai-chat-messages {
    flex: 1 1 auto;
    overflow-y: auto;
    padding: 18px 20px;
    display: flex;
    flex-direction: column;
    gap: 12px;
    background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
}
.ai-chat-bubble {
    max-width: min(92%, 720px);
    padding: 12px 16px;
    border-radius: 14px;
    font-size: 0.92rem;
    line-height: 1.5;
    color: #1e293b;
}
.ai-chat-bubble--assistant {
    align-self: flex-start;
    background: #fff;
    border: 1px solid #e2e8f0;
    box-shadow: 0 1px 2px rgba(0,0,0,0.04);
}
.ai-chat-bubble--assistant .ai-chat-bubble-meta {
    font-size: 0.72rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #6366f1;
    margin-bottom: 6px;
}
.ai-chat-bubble--user {
    align-self: flex-end;
    background: #e0e7ff;
    border: 1px solid #c7d2fe;
    color: #1e1b4b;
    white-space: pre-wrap;
}
.ai-chat-bubble--typing {
    align-self: flex-start;
    background: #fff;
    border: 1px dashed #cbd5e1;
    color: #64748b;
    font-style: italic;
}
.ai-chat-bubble--error {
    align-self: stretch;
    max-width: none;
    background: #fef2f2;
    border-color: #fecaca;
    color: #991b1b;
}
.ai-chat-review-wrap {
    align-self: stretch;
    max-width: none;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 16px 18px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}
.ai-chat-review-wrap h3 {
    margin: 0 0 6px;
    font-size: 1rem;
    font-weight: 700;
    color: #0f172a;
}
.ai-chat-review-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 14px;
}
.ai-chat-composer {
    flex: 0 0 auto;
    border-top: 1px solid #e2e8f0;
    background: #fff;
    padding: 14px 16px 16px;
}
.ai-chat-composer-inner {
    max-width: 900px;
    margin: 0 auto;
}
.ai-chat-scope-label {
    font-size: 0.72rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #64748b;
    margin-bottom: 8px;
}
.ai-chat-scope-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 12px;
}
.ai-chat-scope-pill {
    appearance: none;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    color: #475569;
    font-size: 0.82rem;
    font-weight: 600;
    padding: 8px 14px;
    border-radius: 999px;
    cursor: pointer;
    transition: background .15s, border-color .15s, color .15s;
}
.ai-chat-scope-pill:hover { border-color: #94a3b8; color: #0f172a; }
.ai-chat-scope-pill.is-active {
    background: #eef2ff;
    border-color: #6366f1;
    color: #3730a3;
}
.ai-chat-phase {
    margin-bottom: 20px;
}
.ai-chat-phase:last-of-type { margin-bottom: 0; }
.ai-chat-phase-title {
    font-size: 0.88rem;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 8px;
}
.ai-chat-upload-compact {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
    margin-bottom: 10px;
}
.ai-chat-attach-hint { font-size: 0.78rem; color: #94a3b8; }
.ai-chat-doc-status { flex: 1 1 100%; }
.ai-chat-doc-instructions { margin-bottom: 10px; }
.ai-chat-input-row {
    display: flex;
    gap: 10px;
    align-items: flex-end;
}
.ai-chat-input {
    flex: 1 1 auto;
    min-height: 44px;
    max-height: 160px;
    padding: 10px 14px;
    font-size: 0.92rem;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #f8fafc;
    resize: vertical;
    font-family: inherit;
}
.ai-chat-input:focus {
    outline: none;
    border-color: #6366f1;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
}
.ai-chat-send {
    flex: 0 0 auto;
    align-self: stretch;
    min-width: 88px;
    border-radius: 12px;
}
.ai-chat-composer-footer { margin-top: 10px; }
.ai-chat-composer-footer--split {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}
.ai-setup-label {
    font-size: 0.78rem;
    font-weight: 600;
    color: #64748b;
}
.ai-setup-input {
    padding: 8px 12px;
    font-size: 0.9rem;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background: #fff;
    width: 100%;
}
.ai-setup-input:focus { outline: none; border-color: #94a3b8; box-shadow: 0 0 0 2px rgba(148, 163, 184, 0.2); }
textarea.ai-setup-input { resize: vertical; min-height: 60px; }
.ai-setup-table-wrap { overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 10px; margin-bottom: 14px; }
.ai-setup-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.88rem;
}
.ai-setup-table th, .ai-setup-table td {
    padding: 8px 10px;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
    vertical-align: middle;
}
.ai-setup-table thead th {
    background: #f8fafc;
    font-size: 0.78rem;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.ai-setup-table input.ai-row-input,
.ai-setup-table select.ai-row-input {
    width: 100%;
    padding: 6px 8px;
    font-size: 0.85rem;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    background: #fff;
}
.ai-setup-table input.ai-row-input--code { text-transform: uppercase; }
.ai-setup-table tr.is-disabled td { opacity: 0.45; }
.ai-setup-result-message {
    background: #fef3c7;
    border: 1px solid #fcd34d;
    color: #92400e;
    padding: 10px 14px;
    border-radius: 8px;
    margin-bottom: 12px;
    font-size: 0.88rem;
}
.ai-setup-result-message.hidden { display: none; }
.ai-setup-result-message.error { background: #fee2e2; border-color: #fca5a5; color: #991b1b; }
.ai-setup-commit-summary {
    margin-top: 14px;
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    color: #14532d;
    padding: 10px 14px;
    border-radius: 8px;
    font-size: 0.88rem;
}
.ai-setup-commit-summary.error { background: #fee2e2; border-color: #fca5a5; color: #991b1b; }
.ai-setup-commit-summary.hidden { display: none; }
.ai-setup-commit-summary ul { margin: 6px 0 0 18px; padding: 0; }
.ai-setup-subtle { color: #64748b; font-size: 0.85rem; margin: -6px 0 12px; }

.ai-setup-upload { display: flex; flex-direction: column; gap: 8px; }
.ai-setup-upload-drop {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 16px;
    border: 1px dashed #94a3b8;
    border-radius: 12px;
    background: #f8fafc;
    cursor: pointer;
    transition: border-color .15s, background .15s;
}
.ai-setup-upload-drop:hover { border-color: #6366f1; background: #eef2ff; }
.ai-setup-upload-drop svg { flex: 0 0 auto; color: #6366f1; }
.ai-setup-upload-text { display: flex; flex-direction: column; gap: 2px; }
.ai-setup-upload-text strong { font-size: 0.92rem; color: #0f172a; }
.ai-setup-upload-text small { font-size: 0.78rem; color: #64748b; }
.ai-setup-doc-status {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 14px;
    border: 1px solid #bbf7d0;
    background: #f0fdf4;
    color: #166534;
    border-radius: 10px;
    font-size: 0.88rem;
}
.ai-setup-doc-status.hidden { display: none; }
.ai-setup-doc-info { display: flex; flex-direction: column; gap: 2px; min-width: 0; flex: 1 1 auto; }
.ai-setup-doc-info strong { color: #14532d; }
.ai-setup-doc-info small { color: #166534; }
.ai-setup-doc-preview {
    width: 56px;
    height: 56px;
    object-fit: cover;
    border-radius: 8px;
    border: 1px solid #bbf7d0;
    background: #fff;
    flex: 0 0 auto;
}
.ai-setup-doc-preview.hidden { display: none; }
.ai-setup-doc-instructions {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 12px 14px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    border-radius: 10px;
}
.ai-setup-doc-instructions.hidden { display: none; }
.ai-setup-doc-instructions-actions {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}
.ai-setup-doc-instructions-hint { color: #64748b; font-size: 0.78rem; }
.ai-setup-doc-error {
    padding: 8px 12px;
    border-radius: 8px;
    background: #fee2e2;
    border: 1px solid #fca5a5;
    color: #991b1b;
    font-size: 0.85rem;
}
.ai-setup-doc-error.hidden { display: none; }

@media (max-width: 640px) {
    .ai-chat-input-row { flex-direction: column; align-items: stretch; }
    .ai-chat-send { width: 100%; }
}
</style>
@endpush
