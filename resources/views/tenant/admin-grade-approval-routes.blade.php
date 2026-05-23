@extends('layouts.app')

@section('title', 'Grade approval routes')

@section('content')
@include('tenant.partials.tenant-mock-ui')
<div class="app-shell tenant-ui-mock">
    @include('tenant.partials.sidebar', ['active' => 'grade-approval-routes', 'sidebarClass' => 'sidebar--edu-mock'])

    <div class="main-content">
        @include('tenant.partials.mock-topbar')

        <main class="page-body">
            <div class="page-header">
                <div class="breadcrumb">
                    <a href="{{ url('/tenant/dashboard') }}">Dashboard</a>
                    <span class="breadcrumb-sep">&gt;</span>
                    <span>Grade approval routes</span>
                </div>
                <h1>Grade approval routes</h1>
                <p class="text-muted" style="margin-top: 0.25rem;">Per subject: use the standard dean/registrar path or a custom approver chain before the dean or registrar step.</p>
            </div>

            @if(session('status'))
                <div class="alert success">{{ session('status') }}</div>
            @endif
            @if($errors->any())
                <div class="alert error">{{ $errors->first() }}</div>
            @endif

            @if($subjects->isEmpty())
                <div class="card">
                    <p class="text-muted">No subjects yet. Add subjects under Academic Management first.</p>
                </div>
            @else
                <div class="card" style="margin-top: 1rem;">
                    <div style="padding: 1rem 1.25rem;">
                        <label for="grade-route-course-search" class="label">Search course</label>
                        <input
                            id="grade-route-course-search"
                            type="search"
                            class="input"
                            placeholder="Search by course code or title..."
                            style="width: 100%;"
                        >
                    </div>
                </div>
                @foreach($subjects as $subject)
                    @php
                        $setting = $settings->get($subject->id);
                        $mode = $setting?->mode ?? 'standard';
                        $afterChain = $setting?->after_chain ?? 'require_dean';
                        $deanApprovalMode = $setting?->dean_approval_mode ?? 'one_dean';
                        $stepRows = ($stepsBySubject[$subject->id] ?? collect())->sortBy([
                            fn ($r) => $r->teacher_user_id === null ? 0 : (1000000 + (int) $r->teacher_user_id),
                            fn ($r) => (int) $r->step_order,
                        ])->values();
                    @endphp
                    <div
                        class="card mt-20 grade-route-subject-card"
                        style="margin-top: 1.25rem;"
                        data-course-search="{{ strtolower(trim(($subject->code ?? '') . ' ' . ($subject->title ?? ''))) }}"
                    >
                        <div class="card-header">
                            <h2 style="margin: 0; font-size: 1.1rem;">
                                <span class="text-muted" style="font-weight: 600;">{{ $subject->code }}</span>
                                — {{ $subject->title }}
                            </h2>
                        </div>
                        <div style="padding: 1.25rem;">
                            <form method="post" action="{{ url('/tenant/admin/grade-approval-routes') }}" class="grade-route-form" data-subject-id="{{ $subject->id }}">
                                @csrf
                                <input type="hidden" name="subject_id" value="{{ $subject->id }}">

                                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                                    <div>
                                        <label class="label">Workflow mode</label>
                                        <select name="mode" class="input mode-select" style="width: 100%;">
                                            <option value="standard" @selected($mode === 'standard')>Standard (teacher → dean → registrar)</option>
                                            <option value="custom_chain" @selected($mode === 'custom_chain')>Custom linear chain</option>
                                        </select>
                                    </div>
                                    <div class="after-chain-wrap" style="{{ $mode === 'custom_chain' ? '' : 'opacity: 0.5; pointer-events: none;' }}">
                                        <label class="label">After the chain completes</label>
                                        <select name="after_chain" class="input" style="width: 100%;">
                                            <option value="require_dean" @selected($afterChain === 'require_dean')>Require dean, then registrar</option>
                                            <option value="skip_dean_to_registrar" @selected($afterChain === 'skip_dean_to_registrar')>Skip dean — go to registrar</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="label">Dean approval requirement</label>
                                        <select name="dean_approval_mode" class="input" style="width: 100%;">
                                            <option value="one_dean" @selected($deanApprovalMode === 'one_dean')>Approve by one dean</option>
                                            <option value="multiple_deans" @selected($deanApprovalMode === 'multiple_deans')>Approved by multiple deans (department-specific)</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="chain-steps-wrap" style="{{ $mode === 'custom_chain' ? '' : 'display: none;' }}">
                                    <p class="text-sm text-muted" style="margin: 0 0 0.75rem;">
                                        Order matters: step 1 is the first approver after the teacher. Leave &ldquo;Scope teacher&rdquo; empty for a default chain for all teachers in this subject, or pick a teacher for a dedicated chain (falls back to default if none is configured for that teacher).
                                    </p>
                                    <div class="table-wrap">
                                        <table class="chain-steps-table" style="width: 100%;">
                                            <thead>
                                                <tr>
                                                    <th style="width: 48px;">#</th>
                                                    <th>Approver</th>
                                                    <th>Scope teacher (optional)</th>
                                                    <th style="width: 72px;"></th>
                                                </tr>
                                            </thead>
                                            <tbody class="chain-steps-tbody">
                                                @forelse($stepRows as $idx => $row)
                                                    <tr class="chain-step-row">
                                                        <td class="step-num">{{ $idx + 1 }}</td>
                                                        <td>
                                                            <select name="steps[{{ $idx }}][approver_user_id]" class="input" required style="width: 100%;">
                                                                <option value="">— Select user —</option>
                                                                @foreach($approverUsers as $u)
                                                                    <option value="{{ $u->id }}" @selected((int) $row->approver_user_id === (int) $u->id)>{{ $u->full_name }} ({{ $u->email }})</option>
                                                                @endforeach
                                                            </select>
                                                        </td>
                                                        <td>
                                                            <select name="steps[{{ $idx }}][teacher_user_id]" class="input" style="width: 100%;">
                                                                <option value="">— Default for all teachers —</option>
                                                                @foreach($teacherUsers as $u)
                                                                    <option value="{{ $u->id }}" @selected($row->teacher_user_id !== null && (int) $row->teacher_user_id === (int) $u->id)>{{ $u->full_name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </td>
                                                        <td>
                                                            <button type="button" class="btn sm secondary btn-remove-step" title="Remove">×</button>
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr class="chain-step-row">
                                                        <td class="step-num">1</td>
                                                        <td>
                                                            <select name="steps[0][approver_user_id]" class="input" style="width: 100%;">
                                                                <option value="">— Select user —</option>
                                                                @foreach($approverUsers as $u)
                                                                    <option value="{{ $u->id }}">{{ $u->full_name }} ({{ $u->email }})</option>
                                                                @endforeach
                                                            </select>
                                                        </td>
                                                        <td>
                                                            <select name="steps[0][teacher_user_id]" class="input" style="width: 100%;">
                                                                <option value="">— Default for all teachers —</option>
                                                                @foreach($teacherUsers as $u)
                                                                    <option value="{{ $u->id }}">{{ $u->full_name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </td>
                                                        <td>
                                                            <button type="button" class="btn sm secondary btn-remove-step" title="Remove">×</button>
                                                        </td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                    <button type="button" class="btn sm secondary mt-10 btn-add-step" style="margin-top: 0.75rem;">Add approver step</button>
                                </div>

                                <div style="margin-top: 1.25rem;">
                                    <button type="submit" class="btn primary">Save for {{ $subject->code }}</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endforeach

                <template id="chain-step-row-template">
                    <tr class="chain-step-row">
                        <td class="step-num">1</td>
                        <td>
                            <select name="steps[__I__][approver_user_id]" class="input" required style="width: 100%;">
                                <option value="">— Select user —</option>
                                @foreach($approverUsers as $u)
                                    <option value="{{ $u->id }}">{{ $u->full_name }} ({{ $u->email }})</option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <select name="steps[__I__][teacher_user_id]" class="input" style="width: 100%;">
                                <option value="">— Default for all teachers —</option>
                                @foreach($teacherUsers as $u)
                                    <option value="{{ $u->id }}">{{ $u->full_name }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <button type="button" class="btn sm secondary btn-remove-step" title="Remove">×</button>
                        </td>
                    </tr>
                </template>
            @endif
        </main>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const tpl = document.getElementById('chain-step-row-template');
    const courseSearchInput = document.getElementById('grade-route-course-search');
    const subjectCards = Array.from(document.querySelectorAll('.grade-route-subject-card'));

    if (courseSearchInput && subjectCards.length) {
        const filterCards = () => {
            const query = String(courseSearchInput.value || '').trim().toLowerCase();
            subjectCards.forEach((card) => {
                const haystack = String(card.getAttribute('data-course-search') || '');
                card.hidden = query !== '' && !haystack.includes(query);
            });
        };

        courseSearchInput.addEventListener('input', filterCards);
        filterCards();
    }

    document.querySelectorAll('.grade-route-form').forEach((form) => {
        const modeSelect = form.querySelector('.mode-select');
        const chainWrap = form.querySelector('.chain-steps-wrap');
        const afterWrap = form.querySelector('.after-chain-wrap');

        function syncMode() {
            const custom = modeSelect && modeSelect.value === 'custom_chain';
            if (chainWrap) chainWrap.style.display = custom ? '' : 'none';
            if (afterWrap) {
                afterWrap.style.opacity = custom ? '' : '0.5';
                afterWrap.style.pointerEvents = custom ? '' : 'none';
            }
        }
        if (modeSelect) {
            modeSelect.addEventListener('change', syncMode);
            syncMode();
        }

        form.querySelectorAll('.btn-add-step').forEach((btn) => {
            btn.addEventListener('click', () => {
                const tbody = form.querySelector('.chain-steps-tbody');
                if (!tbody || !tpl) return;
                const idx = tbody.querySelectorAll('.chain-step-row').length;
                const html = tpl.innerHTML.replace(/__I__/g, String(idx));
                const wrap = document.createElement('tbody');
                wrap.innerHTML = html.trim();
                const row = wrap.querySelector('tr');
                tbody.appendChild(row);
                renumber(form);
            });
        });

        form.addEventListener('click', (e) => {
            const t = e.target;
            if (t && t.classList && t.classList.contains('btn-remove-step')) {
                const row = t.closest('tr');
                const tbody = form.querySelector('.chain-steps-tbody');
                if (row && tbody && tbody.querySelectorAll('.chain-step-row').length > 1) {
                    row.remove();
                    renumber(form);
                }
            }
        });

        function renumber(formEl) {
            const rows = formEl.querySelectorAll('.chain-steps-tbody .chain-step-row');
            rows.forEach((row, i) => {
                const num = row.querySelector('.step-num');
                if (num) num.textContent = String(i + 1);
                row.querySelectorAll('select').forEach((sel) => {
                    const name = sel.getAttribute('name');
                    if (!name) return;
                    sel.setAttribute('name', name.replace(/steps\[\d+]/, 'steps[' + i + ']'));
                });
            });
        }
    });
})();
</script>
@endpush
@endsection
