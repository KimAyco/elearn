@extends('layouts.app')

@section('title', 'Offering grade schemes')

@section('content')
@include('tenant.partials.tenant-mock-ui')
<div class="app-shell tenant-ui-mock">
    @include('tenant.partials.sidebar', ['active' => 'offering-grade-schemes', 'sidebarClass' => 'sidebar--edu-mock'])

    <div class="main-content">
        @include('tenant.partials.mock-topbar')

        <main class="page-body">
            <div class="page-header">
                <div class="breadcrumb">
                    <a href="{{ url('/tenant/dashboard') }}">Dashboard</a>
                    <span class="breadcrumb-sep">&gt;</span>
                    <span>Offering grade schemes</span>
                </div>
                <h1>Weighted grade components</h1>
                <p class="text-muted" style="margin-top: 0.25rem;">Group components into sections (e.g. midterms, finals). <strong>Section</strong> weights must total 100%. Within each section, <strong>component</strong> weights must total 100% (the section’s average is the weighted mean of those components). New sections default to an even split; you can adjust.</p>
            </div>

            @if(session('status'))
                <div class="alert success">{{ session('status') }}</div>
            @endif
            @if($errors->any())
                <div class="alert error">{{ $errors->first() }}</div>
            @endif

            @if($offerings->isEmpty())
                <div class="card"><p class="text-muted">No subject offerings found. Create offerings under Academic Management.</p></div>
            @else
                <div class="card" style="padding: 0; overflow: hidden;">
                    <div style="padding: 1rem 1.25rem; border-bottom: 1px solid var(--border, #e2e8f0); display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                        <h2 style="margin: 0; font-size: 1rem; font-weight: 700;">Course offerings</h2>
                        <span class="text-sm text-muted">{{ $offerings->count() }} offering(s)</span>
                    </div>
                    <ul class="offering-scheme-list" style="list-style: none; margin: 0; padding: 0;">
                        @foreach($offerings as $offering)
                            @php
                                $scheme = $schemes->get($offering->id);
                                $n = $scheme?->items?->count() ?? 0;
                            @endphp
                            <li>
                                <button type="button"
                                        class="offering-scheme-list__row"
                                        data-open-scheme="{{ (int) $offering->id }}"
                                        style="width: 100%; display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 14px 1.25rem; border: 0; border-bottom: 1px solid var(--border, #e2e8f0); background: var(--bg, #fff); cursor: pointer; text-align: left; font: inherit; transition: background 0.15s;">
                                    <div style="min-width: 0; flex: 1;">
                                        <div style="font-weight: 700; color: var(--text, #0f172a);">
                                            <span style="color: var(--accent, #6366f1);">{{ $offering->subject?->code ?? '—' }}</span>
                                            <span style="font-weight: 600;"> — {{ $offering->subject?->title ?? '' }}</span>
                                        </div>
                                        <div class="text-sm text-muted" style="margin-top: 4px;">
                                            {{ $offering->semester?->name ?? 'Semester' }} · Offering #{{ $offering->id }}
                                        </div>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 10px; flex-shrink: 0;">
                                        @if($n > 0)
                                            <span class="badge green" style="font-size: 0.7rem;">{{ $n }} component{{ $n === 1 ? '' : 's' }}</span>
                                        @else
                                            <span class="badge" style="font-size: 0.7rem; background: var(--bg-2, #f1f5f9); color: var(--muted, #64748b);">No scheme</span>
                                        @endif
                                        <span class="text-muted" aria-hidden="true" style="font-size: 1.25rem; line-height: 1;">›</span>
                                    </div>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </main>
    </div>
</div>

{{-- Edit scheme modal --}}
<div id="modal-offering-scheme" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45); z-index: 1000; align-items: center; justify-content: center; padding: 24px;" aria-hidden="true">
    <div class="card" style="max-width: 920px; width: 100%; max-height: 90vh; overflow: hidden; display: flex; flex-direction: column; margin: 0; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); border-radius: var(--radius-lg, 12px);">
        <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border, #e2e8f0); flex-shrink: 0;">
            <div style="min-width: 0;">
                <h2 id="modal-scheme-title" style="margin: 0; font-size: 1.15rem; line-height: 1.3;">Edit grade scheme</h2>
                <p id="modal-scheme-subtitle" class="text-sm text-muted" style="margin: 6px 0 0;"></p>
            </div>
            <button type="button" id="modal-scheme-close" style="background: none; border: none; font-size: 1.5rem; line-height: 1; cursor: pointer; padding: 4px 8px; color: var(--muted, #64748b); flex-shrink: 0;" aria-label="Close">&times;</button>
        </div>
        <div style="padding: 1.25rem 1.5rem; overflow-y: auto; flex: 1;">
            <form method="post" action="{{ url('/tenant/admin/offering-grade-schemes') }}" id="modal-scheme-form" data-subject-id="">
                @csrf
                <input type="hidden" name="subject_offering_id" id="modal-scheme-offering-id" value="">

                <label class="label" style="display:flex; align-items:center; gap:8px; margin-bottom:12px;">
                    <input type="checkbox" name="remove_scheme" value="1" id="modal-scheme-remove">
                    Remove entire scheme for this offering
                </label>

                <div id="scheme-sections-root" style="display: flex; flex-direction: column; gap: 16px;"></div>

                <button type="button" class="btn sm secondary btn-add-scheme-section" style="margin-top:12px;">Add section</button>

                <p class="text-xs text-muted" style="margin: 12px 0 0;">
                    Totals required: all <strong>section</strong> weights = 100%, and within each section all <strong>component</strong> weights = 100%.
                </p>
                <div style="margin-top:1.25rem; display: flex; gap: 10px; flex-wrap: wrap;">
                    <button type="submit" class="btn primary">Save scheme</button>
                    <button type="button" class="btn secondary" id="modal-scheme-cancel">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<template id="scheme-section-template">
    <div class="scheme-section-block" style="border: 1px solid var(--border, #e2e8f0); border-radius: var(--radius-md, 10px); overflow: hidden; background: var(--bg-2, #f8fafc);">
        <div style="display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px; padding: 12px 14px; border-bottom: 1px solid var(--border, #e2e8f0); background: linear-gradient(to bottom, #fff, var(--bg-2, #f8fafc));">
            <div style="flex: 1; min-width: 160px;">
                <label class="label text-xs text-muted" style="margin-bottom: 4px;">Section name</label>
                <input type="text" name="sections[__S__][label]" class="input scheme-section-label" required style="width:100%;" placeholder="e.g. Midterms">
            </div>
            <div style="width: 120px;">
                <label class="label text-xs text-muted" style="margin-bottom: 4px;">Section weight %</label>
                <input type="number" name="sections[__S__][weight_percent]" class="input scheme-section-weight" step="0.01" min="0" max="100" value="100" required style="width:100%;">
            </div>
            <button type="button" class="btn sm secondary btn-remove-scheme-section" title="Remove section">Remove section</button>
        </div>
        <div style="padding: 12px 14px;">
            <div class="table-wrap">
                <table class="scheme-items-table" style="width:100%;">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Label</th>
                            <th>Kind</th>
                            <th>Weight %</th>
                            <th>LMS quiz (optional)</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody class="scheme-items-tbody"></tbody>
                </table>
            </div>
            <button type="button" class="btn sm secondary btn-add-scheme-row" style="margin-top:10px;">Add component</button>
            <p class="scheme-section-sum text-xs text-muted" style="margin: 8px 0 0;">Components in this section: <strong class="scheme-section-sum-val">0</strong>%</p>
        </div>
    </div>
</template>

<template id="scheme-item-row-template">
    <tr class="scheme-item-row">
        <td class="row-num">1</td>
        <td><input type="text" name="sections[__S__][items][__I__][label]" class="input" required style="width:100%;" placeholder="e.g. Quiz 1"></td>
        <td>
            <select name="sections[__S__][items][__I__][kind]" class="input" style="width:100%;">
                <option value="quiz">Quiz</option>
                <option value="activity">Activity</option>
                <option value="exam">Exam</option>
                <option value="midterm">Midterm</option>
                <option value="finals">Finals</option>
                <option value="custom">Custom</option>
            </select>
        </td>
        <td><input type="number" name="sections[__S__][items][__I__][weight_percent]" class="input scheme-item-weight" step="0.01" min="0" max="100" value="0" required style="width:100px;"></td>
        <td>
            <select name="sections[__S__][items][__I__][lms_quiz_id]" class="input scheme-quiz-select" style="width:100%;">
                <option value="">— None —</option>
            </select>
        </td>
        <td><button type="button" class="btn sm secondary btn-remove-scheme-row">×</button></td>
    </tr>
</template>

@push('scripts')
<script>
(function () {
    const offerings = @json($offeringsJson ?? []);
    const quizOptionsBySubject = @json($quizzesBySubjectJson ?? []);
    const modal = document.getElementById('modal-offering-scheme');
    const form = document.getElementById('modal-scheme-form');
    const sectionsRoot = document.getElementById('scheme-sections-root');
    const sectionTpl = document.getElementById('scheme-section-template');
    const rowTpl = document.getElementById('scheme-item-row-template');
    const titleEl = document.getElementById('modal-scheme-title');
    const subtitleEl = document.getElementById('modal-scheme-subtitle');
    const offeringInput = document.getElementById('modal-scheme-offering-id');
    const removeCb = document.getElementById('modal-scheme-remove');

    function fillQuizSelect(selectEl, subjectId) {
        const key = subjectId != null ? String(subjectId) : '';
        const opts = quizOptionsBySubject[key] || quizOptionsBySubject[subjectId] || [];
        selectEl.innerHTML = '<option value="">— None —</option>';
        opts.forEach((q) => {
            const o = document.createElement('option');
            o.value = String(q.id);
            o.textContent = q.title + ' (#' + q.id + ')';
            selectEl.appendChild(o);
        });
    }

    function evenWeights(n) {
        if (n <= 0) return [];
        const raw = 100 / n;
        const arr = [];
        let sum = 0;
        for (let i = 0; i < n - 1; i++) {
            const v = Math.round(raw * 100) / 100;
            arr.push(v);
            sum += v;
        }
        arr.push(Math.round((100 - sum) * 100) / 100);
        return arr;
    }

    function renumberSchemeForm() {
        if (!sectionsRoot) return;
        const blocks = sectionsRoot.querySelectorAll('.scheme-section-block');
        blocks.forEach((block, sIdx) => {
            const wInp = block.querySelector('.scheme-section-weight');
            const lInp = block.querySelector('.scheme-section-label');
            if (lInp) lInp.setAttribute('name', 'sections[' + sIdx + '][label]');
            if (wInp) wInp.setAttribute('name', 'sections[' + sIdx + '][weight_percent]');
            const rows = block.querySelectorAll('.scheme-item-row');
            rows.forEach((row, rIdx) => {
                const num = row.querySelector('.row-num');
                if (num) num.textContent = String(rIdx + 1);
                row.querySelectorAll('input, select').forEach((el) => {
                    const n = el.getAttribute('name');
                    if (n) el.setAttribute('name', n.replace(/sections\[\d+]/, 'sections[' + sIdx + ']').replace(/\[items\]\[\d+]/, '[items][' + rIdx + ']'));
                });
            });
            updateSectionSum(block);
        });
        updateSectionWeightsEvenHint();
    }

    function parseNum(el) {
        const v = parseFloat(String(el.value || '').replace(',', '.'));
        return Number.isFinite(v) ? v : 0;
    }

    function updateSectionSum(block) {
        const sumEl = block.querySelector('.scheme-section-sum-val');
        if (!sumEl) return;
        let sum = 0;
        block.querySelectorAll('.scheme-item-weight').forEach((inp) => {
            sum += parseNum(inp);
        });
        sumEl.textContent = sum.toFixed(2);
        sumEl.style.color = Math.abs(sum - 100) < 0.03 ? 'inherit' : 'var(--danger, #b91c1c)';
    }

    function updateSectionWeightsEvenHint() {
        if (!sectionsRoot) return;
        const blocks = sectionsRoot.querySelectorAll('.scheme-section-block');
        const n = blocks.length;
        const weights = evenWeights(n);
        blocks.forEach((block, i) => {
            const w = block.querySelector('.scheme-section-weight');
            if (w && document.activeElement !== w) {
                w.placeholder = n > 1 ? 'Even: ' + weights[i].toFixed(2) + '%' : '';
            }
        });
    }

    function bindSectionBlock(block, subjectId) {
        block.querySelectorAll('.scheme-item-weight').forEach((inp) => {
            inp.addEventListener('input', () => updateSectionSum(block));
        });
        block.querySelector('.scheme-section-weight')?.addEventListener('input', updateSectionWeightsEvenHint);
        block.querySelector('.btn-add-scheme-row')?.addEventListener('click', () => {
            const tbody = block.querySelector('.scheme-items-tbody');
            const sid = form.getAttribute('data-subject-id');
            const count = tbody.querySelectorAll('.scheme-item-row').length;
            appendItemRow(block, tbody, sid, count, null);
            const weights = evenWeights(count + 1);
            tbody.querySelectorAll('.scheme-item-row').forEach((row, j) => {
                const wi = row.querySelector('.scheme-item-weight');
                if (wi) wi.value = String(weights[j].toFixed(2));
            });
            renumberSchemeForm();
        });
        block.querySelector('.btn-remove-scheme-section')?.addEventListener('click', () => {
            const blocks = sectionsRoot.querySelectorAll('.scheme-section-block');
            if (blocks.length <= 1) {
                alert('Keep at least one section, or use “Remove entire scheme”.');
                return;
            }
            block.remove();
            rebalanceSectionWeightsEven();
            renumberSchemeForm();
        });
        block.querySelector('.scheme-items-tbody')?.addEventListener('click', (e) => {
            if (e.target.classList.contains('btn-remove-scheme-row')) {
                const row = e.target.closest('tr');
                const tbody = block.querySelector('.scheme-items-tbody');
                if (row && tbody) {
                    if (tbody.querySelectorAll('.scheme-item-row').length <= 1) {
                        alert('Each section needs at least one component.');
                        return;
                    }
                    row.remove();
                    const m = tbody.querySelectorAll('.scheme-item-row').length;
                    const weights = evenWeights(m);
                    tbody.querySelectorAll('.scheme-item-row').forEach((row2, j) => {
                        const wi = row2.querySelector('.scheme-item-weight');
                        if (wi) wi.value = String(weights[j].toFixed(2));
                    });
                    renumberSchemeForm();
                }
            }
        });
        const tbody0 = block.querySelector('.scheme-items-tbody');
        if (tbody0) {
            tbody0.querySelectorAll('.scheme-item-weight').forEach((inp) => {
                inp.addEventListener('input', () => updateSectionSum(block));
            });
        }
    }

    function appendItemRow(block, tbody, subjectId, rowIndex, data) {
        let html = rowTpl.innerHTML.replace(/__S__/g, '0').replace(/__I__/g, String(rowIndex));
        const wrap = document.createElement('tbody');
        wrap.innerHTML = html.trim();
        const row = wrap.querySelector('tr');
        const sel = row.querySelector('.scheme-quiz-select');
        if (sel && subjectId) fillQuizSelect(sel, subjectId);
        if (data) {
            const labelInp = row.querySelector('input[name*="[label]"]');
            const kindSel = row.querySelector('select[name*="[kind]"]');
            const wInp = row.querySelector('.scheme-item-weight');
            if (labelInp) labelInp.value = data.label || '';
            if (kindSel) kindSel.value = data.kind || 'quiz';
            if (wInp) wInp.value = String(data.weight_percent ?? 0);
            if (sel && data.lms_quiz_id) sel.value = String(data.lms_quiz_id);
        }
        tbody.appendChild(row);
    }

    function appendSection(subjectId, sectionData) {
        const html = sectionTpl.innerHTML.replace(/__S__/g, '0');
        const wrap = document.createElement('div');
        wrap.innerHTML = html.trim();
        const block = wrap.firstElementChild;
        const tbody = block.querySelector('.scheme-items-tbody');
        const labelInp = block.querySelector('.scheme-section-label');
        const weightInp = block.querySelector('.scheme-section-weight');
        if (sectionData) {
            if (labelInp) labelInp.value = sectionData.label || '';
            if (weightInp) weightInp.value = String(sectionData.weight_percent ?? 0);
            const items = Array.isArray(sectionData.items) && sectionData.items.length > 0
                ? sectionData.items
                : [{ label: '', kind: 'quiz', weight_percent: 100, lms_quiz_id: null }];
            items.forEach((it, idx) => appendItemRow(block, tbody, subjectId, idx, it));
        } else {
            appendItemRow(block, tbody, subjectId, 0, null);
            const wi = tbody.querySelector('.scheme-item-weight');
            if (wi) wi.value = '100';
        }
        sectionsRoot.appendChild(block);
        bindSectionBlock(block, subjectId);
        updateSectionSum(block);
    }

    function rebalanceSectionWeightsEven() {
        const blocks = sectionsRoot.querySelectorAll('.scheme-section-block');
        const n = blocks.length;
        if (n === 0) return;
        const weights = evenWeights(n);
        blocks.forEach((block, i) => {
            const w = block.querySelector('.scheme-section-weight');
            if (w) w.value = String(weights[i].toFixed(2));
        });
    }

    function openModal(offeringId) {
        const o = offerings.find((x) => Number(x.id) === Number(offeringId));
        if (!o || !modal || !form || !sectionsRoot) return;

        titleEl.textContent = (o.code || '—') + ' — ' + (o.title || '');
        subtitleEl.textContent = (o.semester || '') + ' · Offering #' + o.id;
        offeringInput.value = String(o.id);
        form.setAttribute('data-subject-id', String(o.subject_id));
        removeCb.checked = false;

        sectionsRoot.innerHTML = '';
        const sections = o.sections && o.sections.length ? o.sections : [];
        if (sections.length === 0) {
            appendSection(o.subject_id, null);
            rebalanceSectionWeightsEven();
        } else {
            sections.forEach((sec) => appendSection(o.subject_id, sec));
        }
        renumberSchemeForm();

        modal.style.display = 'flex';
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        if (!modal) return;
        modal.style.display = 'none';
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    document.querySelectorAll('[data-open-scheme]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const id = btn.getAttribute('data-open-scheme');
            if (id) openModal(id);
        });
    });

    document.getElementById('modal-scheme-close')?.addEventListener('click', closeModal);
    document.getElementById('modal-scheme-cancel')?.addEventListener('click', closeModal);
    modal?.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal && modal.style.display === 'flex') closeModal();
    });

    form?.querySelector('.btn-add-scheme-section')?.addEventListener('click', () => {
        const sid = form.getAttribute('data-subject-id');
        const n = sectionsRoot.querySelectorAll('.scheme-section-block').length;
        appendSection(sid, { label: 'Section ' + (n + 1), weight_percent: 0, items: [] });
        rebalanceSectionWeightsEven();
        renumberSchemeForm();
    });

    const listStyle = document.createElement('style');
    listStyle.textContent = `
        .offering-scheme-list__row:hover { background: var(--bg-2, #f8fafc) !important; }
        .offering-scheme-list__row:focus { outline: 2px solid var(--accent, #6366f1); outline-offset: -2px; }
        .scheme-section-block .scheme-items-table th { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.03em; color: var(--muted, #64748b); }
    `;
    document.head.appendChild(listStyle);
})();
</script>
@endpush
@endsection
