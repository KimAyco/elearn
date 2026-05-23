@extends('layouts.app')

@section('title', 'Document requests - School Portal')

@section('content')
@include('tenant.partials.tenant-mock-ui')
<div class="app-shell tenant-ui-mock">
    @include('tenant.partials.sidebar', ['active' => 'document-requests', 'sidebarClass' => 'sidebar--edu-mock'])
    @php
        $defaultSemesterRow = collect($semestersForSchool ?? [])->firstWhere('id', (int) ($defaultSemesterId ?? 0));
        $defaultAcademicYearId = (int) ($defaultSemesterRow->academic_year_id ?? 0);
        $defaultSchoolYear = (string) (($academicYearNameMap[$defaultAcademicYearId] ?? ''));
        $defaultTermCode = strtoupper((string) ($defaultSemesterRow->term_code ?? ''));
    @endphp

    <div class="main-content">
        @include('tenant.partials.mock-topbar')

        <main class="page-body">
            @if(session('status'))
                <div class="alert success">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="alert error">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <div class="card" style="margin-bottom: 1.25rem; padding: 1rem 1.25rem;">
                <p style="margin:0; font-size:0.92rem; color: var(--muted); line-height: 1.5;">
                    <strong style="color: var(--text);">How it works:</strong>
                    Students submit a request. The registrar uploads the prepared file and sets the fee, then forwards to the cashier.
                    The cashier creates a bill. After the student pays (verified on the bill), the download unlocks.
                </p>
            </div>

            @if($isStudent)
                <h2 style="font-size:1.1rem; margin-bottom:0.75rem;">Request a document</h2>
                <div class="card" style="margin-bottom: 1.5rem; padding: 1.25rem;">
                    <form method="post" action="{{ url('/tenant/document-requests') }}" style="display:grid; gap: 12px;">
                        @csrf
                        <div>
                            <label class="text-sm" for="doc_type">Document type</label>
                            <select name="document_type" id="doc_type" class="input" required>
                                <option value="">Select…</option>
                                @foreach($documentTypes as $code => $label)
                                    <option value="{{ $code }}" @selected(old('document_type') === $code)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div id="doc_other_wrap" style="display: none;">
                            <label class="text-sm" for="doc_other_label">Specify document</label>
                            <input type="text" name="document_type_label" id="doc_other_label" class="input" value="{{ old('document_type_label') }}" maxlength="120" placeholder="e.g. Certificate of ranking">
                        </div>
                        <div>
                            <label class="text-sm" for="doc_ay">School Year (for billing)</label>
                            <input
                                type="text"
                                name="school_year"
                                id="doc_ay"
                                class="input"
                                value="{{ old('school_year', $defaultSchoolYear) }}"
                                placeholder="e.g. 2026-2027"
                                pattern="\d{4}\s*-\s*\d{4}"
                                required
                            >
                        </div>
                        <div>
                            <label class="text-sm" for="doc_sem">Semester / Term</label>
                            <select name="term_code" id="doc_sem" class="input" required>
                                <option value="">Select term…</option>
                                @foreach(($termOptions ?? []) as $code => $label)
                                    <option value="{{ $code }}" @selected(strtoupper((string) old('term_code', $defaultTermCode)) === (string) $code)>
                                        {{ $label }} ({{ $code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-sm" for="doc_notes">Notes for the registrar (optional)</label>
                            <textarea name="student_notes" id="doc_notes" class="input" rows="3" maxlength="2000" placeholder="Purpose, copies, delivery notes…">{{ old('student_notes') }}</textarea>
                        </div>
                        <div>
                            <button type="submit" class="btn primary sm">Submit request</button>
                        </div>
                    </form>
                </div>

                <h2 style="font-size:1.1rem; margin-bottom:0.75rem;">My requests</h2>
                <div class="card" style="padding:0; overflow:hidden;">
                    <div class="table-wrap" style="margin:0;">
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Document</th>
                                    <th>Status</th>
                                    <th>Fee</th>
                                    <th>Billing</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($studentRequests as $row)
                                    @php
                                        $paid = $row->isPaid();
                                        $bill = $row->billing;
                                        $remaining = $bill ? max((float) $bill->amount_due - (float) $bill->amount_paid, 0) : 0;
                                    @endphp
                                    <tr>
                                        <td><span class="badge">#{{ $row->id }}</span></td>
                                        <td>{{ $row->displayDocumentLabel() }}</td>
                                        <td><span class="badge">{{ str_replace('_', ' ', $row->status) }}</span></td>
                                        <td>@if($row->fee_amount !== null) ₱ {{ number_format((float) $row->fee_amount, 2) }} @else — @endif</td>
                                        <td>
                                            @if($row->billing_id && $bill)
                                                <span class="badge">#{{ $row->billing_id }}</span>
                                                <span class="badge {{ in_array((string) $bill->payment_status, ['verified','waived'], true) ? 'green' : '' }}">{{ \App\Support\PlatformEnums::billingPaymentStatusLabel((string) $bill->payment_status) }}</span>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td style="white-space: nowrap;">
                                            @if($row->status === 'submitted')
                                                <form method="post" action="{{ url('/tenant/document-requests/' . $row->id . '/cancel') }}" style="display:inline;" onsubmit="return confirm('Cancel this request?');">
                                                    @csrf
                                                    <button type="submit" class="btn sm" style="background:transparent; border:1px solid var(--border);">Cancel</button>
                                                </form>
                                            @endif
                                            @if($row->billing_id && $bill && $remaining > 0 && ! in_array((string) $bill->payment_status, ['verified','waived'], true))
                                                <a href="{{ url('/tenant/payments') }}" class="btn success sm">Pay</a>
                                            @endif
                                            @if($paid)
                                                <a href="{{ url('/tenant/document-requests/' . $row->id . '/download') }}" class="btn primary sm">Download</a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6"><div class="empty-state"><p>No requests yet.</p></div></td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if($showRegistrarPanel ?? $isRegistrar)
                <h2 style="font-size:1.1rem; margin: 1.5rem 0 0.75rem;">Registrar queue</h2>
                <form method="get" action="{{ url('/tenant/document-requests') }}" style="display:flex; gap:8px; flex-wrap:wrap; margin:0 0 0.75rem;">
                    <input type="hidden" name="view" value="registrar">
                    <input type="hidden" name="queue" value="{{ $registrarQueue ?? 'regular' }}">
                    @if(($registrarQueue ?? 'all') === 'enrollment')
                        <input type="hidden" name="enrollment_applicant" value="{{ $enrollmentApplicantFilter ?? 'all' }}">
                    @endif
                    <input
                        type="text"
                        name="registrar_q"
                        value="{{ $registrarSearchQuery ?? '' }}"
                        class="input"
                        placeholder="Search by student, document, status, or ID"
                        style="min-width:300px; max-width:520px; flex:1;"
                    >
                    <button type="submit" class="btn sm primary">Search</button>
                    @if(($registrarSearchQuery ?? '') !== '')
                        <a href="{{ url('/tenant/document-requests?view=registrar&queue=' . ($registrarQueue ?? 'regular') . (($registrarQueue ?? '') === 'enrollment' ? '&enrollment_applicant=' . ($enrollmentApplicantFilter ?? 'all') : '')) }}" class="btn sm" style="background:transparent; border:1px solid var(--border);">Clear</a>
                    @endif
                </form>
                <div style="display:flex; gap:8px; flex-wrap:wrap; margin:0 0 0.75rem;">
                    <a href="{{ url('/tenant/document-requests?view=registrar&queue=regular' . (($registrarSearchQuery ?? '') !== '' ? '&registrar_q=' . urlencode((string) $registrarSearchQuery) : '')) }}" class="btn sm {{ ($registrarQueue ?? 'all') === 'regular' ? 'primary' : '' }}" style="{{ ($registrarQueue ?? 'all') === 'regular' ? '' : 'background:transparent; border:1px solid var(--border);' }}">Document requests</a>
                    <a href="{{ url('/tenant/document-requests?view=registrar&queue=enrollment&enrollment_applicant=all' . (($registrarSearchQuery ?? '') !== '' ? '&registrar_q=' . urlencode((string) $registrarSearchQuery) : '')) }}" class="btn sm {{ ($registrarQueue ?? 'all') === 'enrollment' ? 'primary' : '' }}" style="{{ ($registrarQueue ?? 'all') === 'enrollment' ? '' : 'background:transparent; border:1px solid var(--border);' }}">Enrollment uploads</a>
                </div>
                @if(($registrarQueue ?? 'all') === 'enrollment')
                    <div style="display:flex; gap:8px; flex-wrap:wrap; margin:0 0 0.75rem;">
                        <a href="{{ url('/tenant/document-requests?view=registrar&queue=enrollment&enrollment_applicant=all' . (($registrarSearchQuery ?? '') !== '' ? '&registrar_q=' . urlencode((string) $registrarSearchQuery) : '')) }}" class="btn sm {{ ($enrollmentApplicantFilter ?? 'all') === 'all' ? 'primary' : '' }}" style="{{ ($enrollmentApplicantFilter ?? 'all') === 'all' ? '' : 'background:transparent; border:1px solid var(--border);' }}">All applicants</a>
                        <a href="{{ url('/tenant/document-requests?view=registrar&queue=enrollment&enrollment_applicant=regular' . (($registrarSearchQuery ?? '') !== '' ? '&registrar_q=' . urlencode((string) $registrarSearchQuery) : '')) }}" class="btn sm {{ ($enrollmentApplicantFilter ?? 'all') === 'regular' ? 'primary' : '' }}" style="{{ ($enrollmentApplicantFilter ?? 'all') === 'regular' ? '' : 'background:transparent; border:1px solid var(--border);' }}">Regular students</a>
                        <a href="{{ url('/tenant/document-requests?view=registrar&queue=enrollment&enrollment_applicant=transferee' . (($registrarSearchQuery ?? '') !== '' ? '&registrar_q=' . urlencode((string) $registrarSearchQuery) : '')) }}" class="btn sm {{ ($enrollmentApplicantFilter ?? 'all') === 'transferee' ? 'primary' : '' }}" style="{{ ($enrollmentApplicantFilter ?? 'all') === 'transferee' ? '' : 'background:transparent; border:1px solid var(--border);' }}">Transferee</a>
                    </div>
                @endif
                <div class="text-sm text-muted" style="margin:0 0 0.75rem;">
                    @if(($registrarQueue ?? 'all') === 'enrollment')
                        Enrollment uploads are student-submitted requirements for regular or transferee applicants.
                    @else
                        Document requests are registrar-prepared documents that proceed to finance billing after upload.
                    @endif
                </div>
                <div class="card" style="padding:0; overflow:hidden;">
                    <div class="table-wrap" style="margin:0;">
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Student</th>
                                    <th>Document</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($registrarRequests as $row)
                                    @php
                                        $isEnrollmentRequirement = (bool) ($row->is_enrollment_requirement ?? in_array((string) $row->document_type, (array) ($enrollmentRequirementCodes ?? []), true));
                                        $previewName = strtolower((string) ($row->document_original_name ?: ($row->document_path ?? '')));
                                        $canInlinePreview = str_ends_with($previewName, '.pdf')
                                            || str_ends_with($previewName, '.png')
                                            || str_ends_with($previewName, '.jpg')
                                            || str_ends_with($previewName, '.jpeg')
                                            || str_ends_with($previewName, '.gif')
                                            || str_ends_with($previewName, '.webp')
                                            || str_ends_with($previewName, '.txt');
                                    @endphp
                                    <tr>
                                        <td><span class="badge">#{{ $row->id }}</span></td>
                                        <td>{{ $row->student->full_name ?? $row->student->name ?? 'User #' . $row->student_user_id }}</td>
                                        <td>{{ $row->displayDocumentLabel() }}</td>
                                        <td><span class="badge">{{ str_replace('_', ' ', $row->status) }}</span></td>
                                        <td>
                                            @if($isEnrollmentRequirement)
                                                <div style="display:grid; gap:6px; max-width:320px;">
                                                    <button
                                                        type="button"
                                                        class="btn sm js-open-requirement-preview"
                                                        style="background:transparent; border:1px solid var(--border);"
                                                        data-preview-url="{{ url('/tenant/document-requests/' . $row->id . '/staff-view/content') }}"
                                                        data-download-url="{{ url('/tenant/document-requests/' . $row->id . '/staff-download') }}"
                                                        data-file-label="{{ $row->displayDocumentLabel() }}"
                                                        data-file-name="{{ $row->document_original_name ?: ($row->displayDocumentLabel() . '.file') }}"
                                                        data-can-preview="{{ $canInlinePreview ? '1' : '0' }}"
                                                    >
                                                        View
                                                    </button>
                                                    <a href="{{ url('/tenant/document-requests/' . $row->id . '/staff-download') }}" class="btn sm" style="background:transparent; border:1px solid var(--border);">Download file</a>
                                                    @if($row->status === 'submitted')
                                                        <form method="post" action="{{ url('/tenant/document-requests/' . $row->id . '/confirm-enrollment-requirement') }}" style="display:inline;">
                                                            @csrf
                                                            <button type="submit" class="btn primary sm">Confirm requirement</button>
                                                        </form>
                                                    @else
                                                        <span class="text-muted text-sm">Already confirmed by school.</span>
                                                    @endif
                                                </div>
                                            @elseif($row->status === 'submitted' && ! $row->billing_id)
                                                <form method="post" action="{{ url('/tenant/document-requests/' . $row->id . '/registrar-prepare') }}" enctype="multipart/form-data" style="display:grid; gap:6px; max-width: 320px;">
                                                    @csrf
                                                    <input type="number" name="fee_amount" step="0.01" min="0.01" class="input" placeholder="Fee (PHP)" value="{{ old('fee_amount', $row->fee_amount) }}" required>
                                                    <input type="file" name="document" class="input" @if(! $row->document_path) required @endif accept=".pdf,.doc,.docx,image/*">
                                                    @if($row->document_path)
                                                        <span class="text-sm" style="color:var(--muted);">Replace file optional</span>
                                                    @endif
                                                    <button type="submit" class="btn primary sm">Upload &amp; send to cashier</button>
                                                </form>
                                            @elseif($row->status === 'ready_for_billing' && ! $row->billing_id)
                                                <span class="text-muted text-sm">Already sent to cashier. Waiting for billing issuance.</span>
                                            @else
                                                <span class="text-muted text-sm">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5"><div class="empty-state"><p>No document requests.</p></div></td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if($showCashierPanel ?? $isCashier)
                <h2 style="font-size:1.1rem; margin: 1.5rem 0 0.75rem;">Cashier — issue billing</h2>
                <div class="card" style="padding:0; overflow:hidden;">
                    <div class="table-wrap" style="margin:0;">
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Student</th>
                                    <th>Document</th>
                                    <th>Fee</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($cashierRequests as $row)
                                    <tr>
                                        <td><span class="badge">#{{ $row->id }}</span></td>
                                        <td>{{ $row->student->full_name ?? $row->student->name ?? 'User #' . $row->student_user_id }}</td>
                                        <td>{{ $row->displayDocumentLabel() }}</td>
                                        <td>₱ {{ $row->fee_amount !== null ? number_format((float) $row->fee_amount, 2) : '—' }}</td>
                                        <td>
                                            <span class="badge">{{ str_replace('_', ' ', $row->status) }}</span>
                                            @if($row->billing_id)
                                                <span class="badge">Bill #{{ $row->billing_id }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if(in_array((string) $row->status, ['ready_for_billing', 'billing_issued'], true) && ! $row->billing_id)
                                                <form method="post" action="{{ url('/tenant/document-requests/' . $row->id . '/cashier-issue-billing') }}" style="display:inline;">
                                                    @csrf
                                                    <button type="submit" class="btn success sm">Create bill</button>
                                                </form>
                                            @elseif($row->billing_id && $row->billing && ! in_array((string) $row->billing->payment_status, ['verified','waived'], true))
                                                <a href="{{ url('/tenant/cashier') }}" class="btn sm">Cashier</a>
                                            @else
                                                <span class="text-muted text-sm">Done</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6"><div class="empty-state"><p>Nothing queued for billing.</p></div></td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if($showAdminPanel ?? false)
                <h2 style="font-size:1.1rem; margin: 0 0 0.75rem;">Document types catalog</h2>
                <p class="text-muted text-sm" style="margin: 0 0 1rem;">
                    Define the documents your students may request from the registrar. Inactive types are hidden from the student request form
                    but still display correctly on existing requests.
                </p>

                <div class="card" style="margin-bottom:1.5rem; padding: 1.25rem;">
                    <h3 style="font-size:1rem; margin:0 0 0.75rem;">Add a document type</h3>
                    <form method="post" action="{{ url('/tenant/document-requests/types') }}" style="display:grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        @csrf
                        <div style="grid-column: 1 / -1;">
                            <label class="text-sm" for="dt_label">Label</label>
                            <input type="text" name="label" id="dt_label" class="input" maxlength="160" placeholder="e.g. Certificate of Enrollment" value="{{ old('label') }}" required>
                        </div>
                        <div>
                            <label class="text-sm" for="dt_fee">Default fee (PHP, optional)</label>
                            <input type="number" name="default_fee_amount" id="dt_fee" class="input" step="0.01" min="0" placeholder="e.g. 150.00" value="{{ old('default_fee_amount') }}">
                            <p class="text-sm text-muted" style="margin:4px 0 0;">Shown to the registrar as a hint when preparing the document.</p>
                        </div>
                        <div>
                            <label class="text-sm" for="dt_active">Status</label>
                            <select name="is_active" id="dt_active" class="input">
                                <option value="1" selected>Active (visible to students)</option>
                                <option value="0">Inactive (hidden from students)</option>
                            </select>
                        </div>
                        <div style="grid-column: 1 / -1;">
                            <label class="text-sm" for="dt_desc">Internal description (optional)</label>
                            <textarea name="description" id="dt_desc" class="input" rows="2" maxlength="1000" placeholder="Notes for staff about this document type…">{{ old('description') }}</textarea>
                        </div>
                        <div style="grid-column: 1 / -1;">
                            <button type="submit" class="btn primary sm">Add document type</button>
                        </div>
                    </form>
                </div>

                <div style="display:grid; gap: 0.75rem;">
                    @forelse(($manageableDocumentTypes ?? []) as $type)
                        <div class="card" style="padding: 1rem 1.25rem;">
                            <form method="post" action="{{ url('/tenant/document-requests/types/' . $type->id . '/update') }}" style="display:grid; grid-template-columns: 2fr 1fr 1fr; gap: 12px; align-items: end;">
                                @csrf
                                <div>
                                    <label class="text-sm">Label</label>
                                    <input type="text" name="label" class="input" value="{{ $type->label }}" maxlength="160" required>
                                    <p class="text-sm text-muted" style="margin:6px 0 0;">Code: <span class="badge">{{ $type->code }}</span></p>
                                </div>
                                <div>
                                    <label class="text-sm">Default fee (PHP)</label>
                                    <input type="number" name="default_fee_amount" class="input" step="0.01" min="0" value="{{ $type->default_fee_amount !== null ? number_format((float) $type->default_fee_amount, 2, '.', '') : '' }}" placeholder="—">
                                </div>
                                <div>
                                    <label class="text-sm">Status</label>
                                    <select name="is_active" class="input">
                                        <option value="1" @selected((bool) $type->is_active)>Active</option>
                                        <option value="0" @selected(! (bool) $type->is_active)>Inactive</option>
                                    </select>
                                </div>
                                <div style="grid-column: 1 / -1;">
                                    <label class="text-sm">Internal description</label>
                                    <textarea name="description" class="input" rows="2" maxlength="1000" placeholder="Optional notes for staff…">{{ $type->description }}</textarea>
                                </div>
                                <div style="grid-column: 1 / -1; display:flex; gap:8px; justify-content:flex-end;">
                                    <button type="submit" class="btn primary sm">Save changes</button>
                                </div>
                            </form>
                            <form method="post" action="{{ url('/tenant/document-requests/types/' . $type->id . '/delete') }}" style="display:flex; justify-content:flex-end; margin-top:8px;" onsubmit="return confirm('Delete this document type? Existing requests will keep their original label.');">
                                @csrf
                                <button type="submit" class="btn sm" style="background:transparent; border:1px solid var(--border); color: var(--muted);">Delete</button>
                            </form>
                        </div>
                    @empty
                        <div class="card"><div class="empty-state"><p>No document types yet. Add one above.</p></div></div>
                    @endforelse
                </div>
            @endif

            @if(! $isStudent && ! ($showRegistrarPanel ?? false) && ! ($showCashierPanel ?? false) && ! ($showAdminPanel ?? false))
                <div class="card"><p class="text-muted">You do not have access to this module.</p></div>
            @endif
        </main>
    </div>
</div>

<div id="requirementPreviewModal" style="position:fixed; inset:0; background:rgba(15,31,61,0.45); z-index:9999; display:none; align-items:center; justify-content:center; padding:20px;">
    <div style="width:min(960px, 95vw); max-height:90vh; background:var(--surface); border:1px solid var(--border); border-radius:14px; box-shadow:var(--shadow-lg); display:flex; flex-direction:column; overflow:hidden;">
        <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; padding:12px 14px; border-bottom:1px solid var(--border);">
            <div>
                <h3 id="requirementPreviewTitle" style="font-size:1rem; margin:0;">Requirement preview</h3>
                <p id="requirementPreviewMeta" class="text-muted text-sm" style="margin:2px 0 0;"></p>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <a id="requirementPreviewDownloadBtn" href="#" class="btn sm" style="background:transparent; border:1px solid var(--border);">Download file</a>
                <button type="button" id="requirementPreviewCloseBtn" class="btn sm" style="background:transparent; border:1px solid var(--border);">Close</button>
            </div>
        </div>
        <div id="requirementPreviewBody" style="padding:12px; background:#525659; overflow:auto; flex:1; min-height:0;">
            <iframe id="requirementPreviewFrame" src="about:blank" title="Requirement preview" style="width:100%; min-height:72vh; border:none; border-radius:10px; background:#fff;"></iframe>
            <div id="requirementPreviewDocxContainer" style="display:none; width:100%; min-height:72vh; border-radius:10px; background:#fff; overflow:auto;"></div>
            <div id="requirementPreviewImageContainer" style="display:none; width:100%; min-height:72vh; border-radius:10px; background:#525659; overflow:auto; text-align:center; padding:20px;">
                <img id="requirementPreviewImage" src="" alt="Preview" style="max-width:100%; max-height:68vh; border-radius:6px; box-shadow:0 4px 20px rgba(0,0,0,0.3);">
            </div>
            <div id="requirementPreviewUnsupported" class="empty-state" style="display:none; min-height:280px; background:var(--surface); border-radius:10px;">
                <p>This file type cannot be previewed inside the browser.</p>
                <p style="margin-top:6px;">Use <strong>Download file</strong> to open it locally.</p>
            </div>
            <div id="requirementPreviewLoading" style="display:none; min-height:280px; text-align:center; padding:60px 20px; background:var(--surface); border-radius:10px;">
                <p style="color:var(--muted);">Loading preview...</p>
            </div>
        </div>
    </div>
</div>

<style>
#requirementPreviewDocxContainer .docx-wrapper {
    background: #525659 !important;
    padding: 20px !important;
}
#requirementPreviewDocxContainer .docx-wrapper > section.docx {
    background: #fff !important;
    box-shadow: 0 4px 20px rgba(0,0,0,0.3) !important;
    margin: 0 auto 20px auto !important;
    padding: 60px 50px !important;
    max-width: 816px !important;
}
</style>

@push('scripts')
<script src="https://unpkg.com/jszip@3.10.1/dist/jszip.min.js"></script>
<script src="https://unpkg.com/docx-preview@0.3.3/dist/docx-preview.min.js"></script>
<script>
(function () {
    var sel = document.getElementById('doc_type');
    var wrap = document.getElementById('doc_other_wrap');
    if (!sel || !wrap) return;
    function sync() {
        wrap.style.display = sel.value === 'other' ? 'block' : 'none';
    }
    sel.addEventListener('change', sync);
    sync();
})();

(function () {
    var modal = document.getElementById('requirementPreviewModal');
    var frame = document.getElementById('requirementPreviewFrame');
    var meta = document.getElementById('requirementPreviewMeta');
    var downloadBtn = document.getElementById('requirementPreviewDownloadBtn');
    var closeBtn = document.getElementById('requirementPreviewCloseBtn');
    var docxContainer = document.getElementById('requirementPreviewDocxContainer');
    var imageContainer = document.getElementById('requirementPreviewImageContainer');
    var previewImage = document.getElementById('requirementPreviewImage');
    var unsupported = document.getElementById('requirementPreviewUnsupported');
    var loading = document.getElementById('requirementPreviewLoading');
    if (!modal || !frame || !meta || !downloadBtn || !closeBtn || !docxContainer || !imageContainer || !previewImage || !unsupported || !loading) return;

    function hideAllPreviews() {
        frame.style.display = 'none';
        frame.src = 'about:blank';
        docxContainer.style.display = 'none';
        docxContainer.innerHTML = '';
        imageContainer.style.display = 'none';
        previewImage.src = '';
        unsupported.style.display = 'none';
        loading.style.display = 'none';
    }

    function closeModal() {
        modal.style.display = 'none';
        hideAllPreviews();
        document.body.style.overflow = '';
    }

    function getFileExtension(name) {
        var ext = (name || '').split('.').pop() || '';
        return ext.toLowerCase();
    }

    function openModal(previewUrl, downloadUrl, label, name) {
        downloadBtn.href = downloadUrl || '#';
        meta.textContent = [label || 'Requirement', name || ''].filter(Boolean).join(' - ');
        hideAllPreviews();
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';

        var ext = getFileExtension(name);

        if (ext === 'pdf') {
            frame.style.display = '';
            frame.src = previewUrl || 'about:blank';
        } else if (['png', 'jpg', 'jpeg', 'gif', 'webp'].indexOf(ext) !== -1) {
            imageContainer.style.display = 'block';
            previewImage.src = previewUrl || '';
        } else if (ext === 'docx') {
            loading.style.display = 'block';
            fetch(downloadUrl, { credentials: 'same-origin' })
                .then(function(response) {
                    if (!response.ok) throw new Error('Failed to fetch');
                    return response.blob();
                })
                .then(function(blob) {
                    loading.style.display = 'none';
                    if (typeof docx !== 'undefined' && docx.renderAsync) {
                        docxContainer.style.display = 'block';
                        return docx.renderAsync(blob, docxContainer, null, {
                            className: 'docx',
                            inWrapper: true,
                            ignoreWidth: false,
                            ignoreHeight: false,
                            ignoreFonts: false,
                            breakPages: true,
                            ignoreLastRenderedPageBreak: true,
                            experimental: false,
                            trimXmlDeclaration: true
                        });
                    } else {
                        unsupported.style.display = 'flex';
                    }
                })
                .catch(function(err) {
                    console.error('DOCX preview error:', err);
                    loading.style.display = 'none';
                    unsupported.style.display = 'flex';
                });
        } else if (ext === 'txt') {
            frame.style.display = '';
            frame.src = previewUrl || 'about:blank';
        } else {
            unsupported.style.display = 'flex';
        }
    }

    document.addEventListener('click', function (event) {
        var trigger = event.target.closest('.js-open-requirement-preview');
        if (trigger) {
            event.preventDefault();
            openModal(
                trigger.getAttribute('data-preview-url'),
                trigger.getAttribute('data-download-url'),
                trigger.getAttribute('data-file-label'),
                trigger.getAttribute('data-file-name')
            );
            return;
        }

        if (event.target === modal) {
            closeModal();
        }
    });

    closeBtn.addEventListener('click', closeModal);
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modal.style.display !== 'none') {
            closeModal();
        }
    });
})();
</script>
@endpush
@endsection
