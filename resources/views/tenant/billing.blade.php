@extends('layouts.app')

@section('title', 'Billing - School Portal')

@section('content')
@include('tenant.partials.tenant-mock-ui')
<div class="app-shell tenant-ui-mock">
    @include('tenant.partials.sidebar', ['active' => 'billing', 'sidebarClass' => 'sidebar--edu-mock'])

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

            {{-- ── Finance User: Billing Rules Management ─────────────────── --}}
            @if($isFinanceUser ?? false)

            <div class="billing-page">

                {{-- Header Bar --}}
                <div class="billing-header">
                    <div class="billing-title-block">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/>
                        </svg>
                        <h1 class="billing-title">Billing List</h1>
                    </div>
                    <div class="billing-actions">
                        <button class="btn-billing-action secondary" onclick="openModal('modal-category')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            Create Billing Category
                    </button>
                        <button class="btn-billing-action primary" onclick="openModal('modal-create')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            Create Billing
                    </button>
                        <button class="btn-billing-action teal" onclick="openModal('modal-group')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            Group Billing
                    </button>
                    </div>
                </div>

                {{-- Template actions (semester context follows Admin → Classes; no page-level term switcher) --}}
                @if(($billingSemesters ?? collect())->isNotEmpty())
                <div class="billing-semester-bar">
                    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px; width:100%;">
                        <div style="display:flex; gap:8px; flex-wrap:wrap;">
                            <button type="button" class="btn secondary sm" onclick="openModal('modal-save-template')" title="Save this semester's billing setup as a reusable named template">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                Save as template
                            </button>
                            <button type="button" class="btn teal sm" onclick="openModal('modal-templates')" title="Search templates and apply to the current billing term">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                Templates ({{ ($billingTemplates ?? collect())->count() }})
                            </button>
                        </div>
                    </div>
                    <p style="margin:8px 0 0; width:100%; font-size:0.76rem; line-height:1.45; color:var(--muted);">
                        Group billings shown here follow <strong>Admin → Classes</strong> (active school year + current term after you click Save there).
                        Use <strong>Save as template</strong> to snapshot this term’s setup. Open <strong>Templates</strong> and <strong>Apply to current term</strong> to load a snapshot onto the billing term that matches <strong>Admin → Classes</strong> (change the term there first if you need a different target).
                    </p>
                </div>
                @endif

                {{-- Enrollment Fee Settings (school-wide; placed under term / template actions) --}}
                <div class="billing-enrollment-fee-block" style="margin:14px 0 18px;">
                    <div class="section-divider">
                        <span>Enrollment Fee Settings</span>
                    </div>
                    <div class="card">
                        <form method="post" action="{{ url('/tenant/billing/fee-settings/enrollment/general') }}">
                            @csrf
                            <div style="display:grid; grid-template-columns: 1fr 1fr 1fr auto; gap:12px; align-items:end;">
                                <div>
                                    <label class="form-label">Enrollment Fee (General)</label>
                                    <input name="enrollment_fee" type="number" step="0.01" min="0"
                                           value="{{ number_format((float)($generalEnrollmentFeeSetting->enrollment_fee ?? 0), 2, '.', '') }}"
                                           placeholder="0.00" required>
                                </div>
                                <div>
                                    <label class="form-label">Price Per Course Unit</label>
                                    <input name="price_per_course_unit" type="number" step="0.01" min="0"
                                           value="{{ $generalEnrollmentFeeSetting?->price_per_course_unit !== null ? number_format((float)$generalEnrollmentFeeSetting->price_per_course_unit, 2, '.', '') : '' }}"
                                           placeholder="0.00">
                                </div>
                                <div>
                                    <label class="form-label">Manual enrollment transaction fee</label>
                                    <input name="manual_enrollment_transaction_fee" type="number" step="0.01" min="0"
                                           value="{{ old('manual_enrollment_transaction_fee', number_format((float)($generalEnrollmentFeeSetting?->manual_enrollment_transaction_fee ?? 0), 2, '.', '')) }}"
                                           placeholder="0.00">
                                </div>
                                <button class="btn primary" type="submit" style="height:40px;">Save</button>
                            </div>
                            <p style="margin-top:8px; color:var(--muted); font-size:0.78rem;">School-wide enrollment fee. Formula: <strong>price per unit × course units</strong>. The manual enrollment fee is charged once when the registrar completes transferee manual enrollment; if greater than zero it is queued for cashier billing (default 0).</p>
                        </form>
                    </div>
                </div>

                {{-- Other transactions catalog (Cashier → Other transactions dropdown source) --}}
                <div class="billing-enrollment-fee-block" style="margin:14px 0 18px;">
                    <div class="section-divider">
                        <span>Other transactions catalog</span>
                    </div>
                    <div class="card" style="padding:14px 16px;">
                        <p style="margin:0 0 10px; font-size:0.8rem; color:var(--muted); max-width:64rem;">
                            These products/services are the only options cashiers can record under <strong>Cashier → Other transactions</strong>.
                            Prices are fixed and cannot be edited at the cashier window.
                        </p>

                        <form method="post" action="{{ url('/tenant/billing/other-catalog') }}" style="display:grid; grid-template-columns: 1.2fr 2fr 180px 160px 140px auto; gap:10px; align-items:end;">
                            @csrf
                            <div>
                                <label class="form-label">Name <span class="req">*</span></label>
                                <input name="catalog_name" maxlength="120" required placeholder="e.g. Gym rental">
                            </div>
                            <div>
                                <label class="form-label">Description (optional)</label>
                                <input name="catalog_description" maxlength="255" placeholder="e.g. Court A (per hour)">
                            </div>
                            <div>
                                <label class="form-label">Amount (₱) <span class="req">*</span></label>
                                <input name="catalog_amount" type="number" step="0.01" min="0.01" required placeholder="0.00">
                            </div>
                            <div>
                                <label class="form-label">Status</label>
                                <select name="catalog_status">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Sort</label>
                                <input name="catalog_sort_order" type="number" step="1" min="0" value="0">
                            </div>
                            <button class="btn primary" type="submit" style="height:40px; white-space:nowrap;">Add item</button>
                        </form>

                        <div style="margin-top:12px; overflow:auto;">
                            <table style="min-width:860px;">
                                <thead>
                                    <tr>
                                        <th style="width:260px;">Name</th>
                                        <th>Description</th>
                                        <th style="width:140px; text-align:right;">Amount</th>
                                        <th style="width:120px;">Status</th>
                                        <th style="width:90px;">Sort</th>
                                        <th style="width:260px;"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse(($cashierCatalogItems ?? collect()) as $item)
                                        <tr>
                                            <td style="font-weight:700;">{{ $item->name }}</td>
                                            <td style="color:var(--muted); font-size:0.85rem;">{{ $item->description ?? '—' }}</td>
                                            <td style="text-align:right; font-weight:700;">₱ {{ number_format((float) $item->amount, 2) }}</td>
                                            <td>
                                                <span class="badge {{ (string) $item->status === 'active' ? 'green' : '' }}">{{ ucfirst((string) $item->status) }}</span>
                                            </td>
                                            <td>{{ (int) ($item->sort_order ?? 0) }}</td>
                                            <td style="text-align:right;">
                                                <button type="button" class="btn secondary sm"
                                                        onclick="openOtherCatalogEditModal({{ (int) $item->id }}, '{{ addslashes($item->name) }}', '{{ addslashes($item->description ?? '') }}', '{{ number_format((float) $item->amount, 2, '.', '') }}', '{{ addslashes((string) $item->status) }}', '{{ (int) ($item->sort_order ?? 0) }}')">
                                                    Edit
                                                </button>
                                                <form method="post" action="{{ url('/tenant/billing/other-catalog/' . (int) $item->id . '/delete') }}" style="display:inline;"
                                                      onsubmit="return confirm('Delete catalog item {{ addslashes($item->name) }}?');">
                                                    @csrf
                                                    <button type="submit" class="btn-delete-rule" style="padding:6px 10px; font-size:0.75rem;">Delete</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" style="color:var(--muted); padding:10px 8px;">No catalog items yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Search Bar + button --}}
                <div class="billing-search-row">
                    <div class="billing-search-bar">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                        <input type="search" id="finance-billing-search" placeholder="Search Billing by ID or Name..." autocomplete="off">
                    </div>
                    <button type="button" class="btn secondary sm billing-search-btn" id="finance-billing-search-btn" aria-label="Search billing list">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        Search
                    </button>
                </div>

                {{-- Group billings — current semester only (no legacy “all terms” groups) --}}
                <div class="billing-groups-inline" style="margin: 18px 0 22px;">
                    <div class="section-divider">
                        <span>Group billings</span>
                        @if($selectedBillingSemesterId && isset($semesterNameMap[$selectedBillingSemesterId]))
                            <span class="badge blue" style="font-size:0.72rem; margin-left:8px; vertical-align:middle;">{{ $semesterNameMap[$selectedBillingSemesterId] }}</span>
                        @endif
                    </div>
                    <p style="margin:0 0 10px; font-size:0.78rem; color:var(--muted);">Showing group templates for <strong>{{ $selectedBillingSemesterId && isset($semesterNameMap[$selectedBillingSemesterId]) ? $semesterNameMap[$selectedBillingSemesterId] : 'the current term' }}</strong> only — previous semesters are hidden. Use <strong>Group Billing → Create Group</strong> or <strong>Templates → Apply to current term</strong> to set up this semester.</p>
                    <div class="card" style="padding:0; overflow:hidden;">
                        <div class="table-wrap" style="margin:0;">
                            <table id="finance-group-billing-table">
                                <thead>
                                    <tr>
                                        <th style="width:70px;">ID</th>
                                        <th>Group name</th>
                                        <th>Semester</th>
                                        <th>Scope</th>
                                        <th>Student type</th>
                                        <th style="width:90px;">Lines</th>
                                        <th style="width:170px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse(($billingGroupsCurrentTermOnly ?? collect()) as $g)
                                        <tr>
                                            <td><span class="badge" style="font-size:0.72rem;">{{ $g->id }}</span></td>
                                            <td style="font-weight:600;">{{ $g->name }}</td>
                                            <td style="font-size:0.75rem; color:var(--muted);">
                                                @if($g->semester_id && $g->semester)
                                                    <span class="badge blue" style="font-size:0.7rem;">{{ $g->semester->name }}</span>
                                                @else
                                                    <span class="badge" style="font-size:0.7rem;">All terms (legacy)</span>
                                                @endif
                                            </td>
                                            <td style="font-size:0.78rem;">
                                                @if(($g->scope_type ?? 'all') === 'program' && $g->program)
                                                    {{ trim(($g->program->code ?? '') . ' — ' . $g->program->name, ' —') }}
                                                @else
                                                    All students
                                                @endif
                                            </td>
                                            <td style="font-size:0.78rem;">{{ ucfirst((string) ($g->applicant_type_scope ?? 'all')) }}</td>
                                            <td><span class="badge blue" style="font-size:0.72rem;">{{ $g->items->count() }}</span></td>
                                            <td>
                                                <div style="display:flex; gap:6px; align-items:center; justify-content:flex-end;">
                                                    <button type="button" class="btn-edit-rule"
                                                            onclick="openEditGroupModal({{ $g->id }})">
                                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                                        </svg>
                                                        Edit
                                                    </button>
                                                    <form method="post" action="{{ url('/tenant/billing/groups/' . $g->id . '/delete') }}"
                                                          style="display:inline;"
                                                          onsubmit="return confirm('Delete this billing group template? This cannot be undone.');">
                                                        @csrf
                                                        <button type="submit" class="btn-delete-rule">
                                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                                <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                                                <line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/>
                                                            </svg>
                                                            Delete
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7">
                                                <div class="empty-state">
                                                    <p>No group billing for this term. Use <strong>Group Billing</strong> → <strong>Create Group</strong> or open <strong>Templates</strong> and choose <strong>Apply to current term</strong>.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Billing Rules Table --}}
                @if($selectedBillingSemesterId && isset($semesterNameMap[$selectedBillingSemesterId]))
                <div style="margin-bottom:8px; display:flex; align-items:center; gap:8px;">
                    <span style="font-size:0.78rem; color:var(--muted);">Billing rules for term:</span>
                    <span class="badge blue" style="font-size:0.76rem;">{{ $semesterNameMap[$selectedBillingSemesterId] }}</span>
                    <span style="font-size:0.76rem; color:var(--muted);">&#8212; rules from other semesters are not shown.</span>
                </div>
                @endif
                <div class="card" style="padding:0; overflow:hidden;">
                    <div class="table-wrap" style="margin:0;">
                        <table id="finance-billing-table">
                                <thead>
                                    <tr>
                                    <th style="width:70px;">
                                        <span class="th-sort" onclick="sortTable(0)">ID <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg></span>
                                    </th>
                                    <th>
                                        <span class="th-sort" onclick="sortTable(1)">Name <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg></span>
                                    </th>
                                    <th>Category</th>
                                    <th>Amount</th>
                                    <th>Template</th>
                                    <th>Status</th>
                                    <th style="width:140px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                @forelse($billingRules as $rule)
                                    <tr class="billing-row">
                                        <td><span class="badge" style="font-size:0.72rem;">{{ $rule->id }}</span></td>
                                        <td class="billing-name-cell">{{ $rule->description }}</td>
                                        <td>
                                            @if($rule->category)
                                                <span class="badge blue" style="font-size:0.72rem;">{{ $rule->category->name }}</span>
                                                @else
                                                <span class="badge" style="font-size:0.72rem;">Uncategorized</span>
                                                @endif
                                            </td>
                                        <td style="font-weight:600; color:var(--ink);">
                                            ₱ {{ number_format((float) $rule->amount, 2) }}
                                        </td>
                                        <td style="font-size:0.78rem; color:var(--muted);">
                                            @if($rule->semester_id)
                                                @if($rule->scope_type === 'all')
                                                    <span class="badge green" style="font-size:0.7rem;">All Students</span>
                                                @elseif($rule->scope_type === 'program')
                                                    <span class="badge amber" style="font-size:0.7rem;">{{ $programNameMap[$rule->program_id] ?? 'Program #'.$rule->program_id }}</span>
                                                @elseif($rule->scope_type === 'department')
                                                    <span class="badge" style="font-size:0.7rem;">Department</span>
                                                @else
                                                    <span class="badge" style="font-size:0.7rem;">{{ ucfirst($rule->scope_type) }}</span>
                                                @endif
                                            @else
                                                <span class="badge purple" style="font-size:0.7rem;">Use group billing</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge {{ $rule->status === 'active' ? 'green' : '' }}" style="font-size:0.72rem;">
                                                {{ ucfirst($rule->status ?? 'active') }}
                                            </span>
                                        </td>
                                        <td>
                                            <div style="display:flex; gap:6px; align-items:center;">
                                                <button class="btn-edit-rule"
                                                    onclick="openEditModal({{ $rule->id }}, '{{ addslashes($rule->description) }}', '{{ $rule->charge_type }}', '{{ $rule->amount }}', '{{ $rule->status ?? 'active' }}')">
                                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                                    </svg>
                                                    Edit
                                                </button>
                                                <form method="post" action="{{ url('/tenant/billing/rules/' . $rule->id . '/delete') }}" style="display:inline;" onsubmit="return confirm('Delete this billing rule? This cannot be undone.');">
                                                    @csrf
                                                    <button type="submit" class="btn-delete-rule" title="Delete">
                                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                            <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                                            <line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/>
                                                        </svg>
                                                        Delete
                                                    </button>
                                                </form>
                                            </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                        <td colspan="7">
                                            <div class="empty-state">
                                                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="color:var(--border-2); margin-bottom:8px;">
                                                    <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/>
                                                </svg>
                                                <p>No billing rules for <strong>{{ $selectedBillingSemesterId && isset($semesterNameMap[$selectedBillingSemesterId]) ? $semesterNameMap[$selectedBillingSemesterId] : 'this term' }}</strong> yet. Use <strong>Create Billing</strong> to add individual rules, or open <strong>Templates</strong> and click <strong>Apply to current term</strong> to load a saved setup from a previous semester.</p>
                                            </div>
                                        </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                {{-- Summary row --}}
                <div class="billing-summary">
                    <span>{{ $billingRules->count() }} billing {{ Str::plural('rule', $billingRules->count()) }}</span>
                    @if($billingRules->count())
                        <span>Total configured: <strong>₱ {{ number_format($billingRules->sum('amount'), 2) }}</strong></span>
                    @endif
                </div>

            </div>{{-- /.billing-page --}}

            {{-- ══════════ MODALS ══════════ --}}

            {{-- Modal: Billing Categories (list + create) --}}
            <div class="modal-backdrop" id="modal-category" onclick="closeModalOnBackdrop(event, 'modal-category')">
                <div class="modal-box" style="max-width:720px;">
                    <div class="modal-header">
                        <h3>Billing Categories</h3>
                        <button class="modal-close" onclick="closeModal('modal-category')">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                        </div>
                    <div class="modal-body">
                        <div class="card" style="padding:0; overflow:hidden; margin-bottom:14px;">
                            <div class="table-wrap" style="margin:0;">
                            <table>
                                <thead>
                                    <tr>
                                            <th style="width:70px;">ID</th>
                                            <th>Category</th>
                                            <th style="width:120px;">Status</th>
                                            <th style="width:100px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                        @forelse(($billingCategories ?? collect()) as $cat)
                                            <tr>
                                                <td><span class="badge" style="font-size:0.72rem;">{{ $cat->id }}</span></td>
                                                <td style="font-weight:600;">{{ $cat->name }}</td>
                                                <td><span class="badge {{ $cat->status === 'active' ? 'green' : '' }}" style="font-size:0.72rem;">{{ ucfirst($cat->status) }}</span></td>
                                                <td>
                                                    <button type="button" class="btn ghost" style="font-size:0.78rem;padding:4px 10px;height:auto;" onclick="openEditBillingCategory({{ $cat->id }}, @js($cat->name), @js($cat->status))">Edit</button>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="4"><div class="empty-state"><p>No categories yet.</p></div></td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <form method="post" action="{{ url('/tenant/billing/categories') }}">
                            @csrf
                            <div class="form-row" style="grid-template-columns: 1fr auto;">
                                <div class="form-group" style="margin-bottom:0;">
                                    <label class="form-label">Create Billing Category <span class="req">*</span></label>
                                    <input name="name" type="text" placeholder="e.g. Laboratory, Parking Fee, Electric Bill" required>
                                </div>
                                <div class="form-group" style="margin-bottom:0; align-self:end;">
                                    <button type="submit" class="btn primary" style="height:40px;">Add</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Modal: Edit Billing Category --}}
            <div class="modal-backdrop" id="modal-edit-category" onclick="closeModalOnBackdrop(event, 'modal-edit-category')">
                <div class="modal-box" style="max-width:520px;">
                    <div class="modal-header">
                        <h3>Edit Billing Category</h3>
                        <button class="modal-close" onclick="closeModal('modal-edit-category'); openModal('modal-category');">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form method="post" id="edit-category-form" action="">
                            @csrf
                            <div class="form-group">
                                <label class="form-label">Category name <span class="req">*</span></label>
                                <input id="edit-category-name" name="edit_category_name" type="text" maxlength="120" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Status</label>
                                <select id="edit-category-status" name="edit_category_status">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn ghost" onclick="closeModal('modal-edit-category'); openModal('modal-category');">Cancel</button>
                                <button type="submit" class="btn primary">Save changes</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Modal: Create Billing --}}
            <div class="modal-backdrop" id="modal-create" onclick="closeModalOnBackdrop(event, 'modal-create')">
                <div class="modal-box">
                    <div class="modal-header">
                        <h3>Create Billing</h3>
                        <button class="modal-close" onclick="closeModal('modal-create')">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form method="post" action="{{ url('/tenant/billing/rules') }}">
                            @csrf
                            @if(!empty($selectedBillingSemesterId))
                                <input type="hidden" name="semester_id" value="{{ (int) $selectedBillingSemesterId }}">
                            @endif
                            <div class="form-group">
                                <label class="form-label">Billing Name / Description <span class="req">*</span></label>
                                <input name="description" type="text" placeholder="e.g. Student Parking, Employee Parking" required>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Category <span class="req">*</span></label>
                                    <select name="billing_category_id" required>
                                        <option value="">Select Category...</option>
                                        @foreach(($billingCategories ?? collect()) as $cat)
                                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Amount (₱) <span class="req">*</span></label>
                                    <input type="hidden" name="amount" id="create-billing-amount-value" value="">
                                    <input type="text" id="create-billing-amount-display" inputmode="decimal" autocomplete="off" placeholder="0.00" required>
                                </div>
                            </div>
                            <input type="hidden" name="charge_type" value="other">
                            <p style="margin:0; font-size:0.8rem; color:var(--muted); line-height:1.45;">
                                This only saves the billing <strong>name</strong>, <strong>category</strong>, and <strong>amount</strong>.
                                To charge students, add this item to <strong>Group Billing</strong> and set audience (all students or program), student type, billing frequency (once vs every year), and optional year level there.
                            </p>
                            <div class="modal-footer">
                                <button type="button" class="btn ghost" onclick="closeModal('modal-create')">Cancel</button>
                                <button type="submit" class="btn primary">Create Billing</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Modal: Group Billing --}}
            <div class="modal-backdrop" id="modal-group" onclick="closeModalOnBackdrop(event, 'modal-group')">
                <div class="modal-box" style="max-width:760px;">
                    <div class="modal-header">
                        <h3>Group Billing</h3>
                        <button class="modal-close" onclick="closeModal('modal-group')">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div style="display:flex; justify-content:space-between; gap:12px; align-items:center; margin-bottom:12px;">
                            <div style="color:var(--muted); font-size:0.82rem;">Group templates: audience, billing frequency (once vs every year), then linked fee lines.</div>
                            <button class="btn primary" type="button" onclick="openModal('modal-create-group')">Create Group</button>
                        </div>

                        <div class="card" style="padding:0; overflow:hidden;">
                            <div class="table-wrap" style="margin:0;">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Group name</th>
                                            <th>Semester</th>
                                            <th>Scope</th>
                                            <th>Student type</th>
                                            <th>Year</th>
                                            <th style="width:100px;">Billings</th>
                                            <th style="width:170px;">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse(($billingGroups ?? collect()) as $g)
                                            <tr>
                                                <td style="font-weight:600;">{{ $g->name }}</td>
                                                <td style="font-size:0.75rem; color:var(--muted);">
                                                    @if($g->semester_id && $g->semester)
                                                        <span class="badge blue" style="font-size:0.7rem;">{{ $g->semester->name }}</span>
                                                    @else
                                                        <span class="badge" style="font-size:0.7rem;">All terms (legacy)</span>
                                                    @endif
                                                </td>
                                                <td style="font-size:0.78rem;">
                                                    @if(($g->scope_type ?? 'all') === 'program' && $g->program)
                                                        {{ trim(($g->program->code ?? '') . ' — ' . $g->program->name, ' —') }}
                                                    @else
                                                        All students
                                                    @endif
                                                </td>
                                                <td style="font-size:0.78rem;">{{ ucfirst((string) ($g->applicant_type_scope ?? 'all')) }}</td>
                                                <td style="font-size:0.78rem;">{{ $g->year_level ?? '—' }}</td>
                                                <td><span class="badge blue" style="font-size:0.72rem;">{{ $g->items->count() }}</span></td>
                                                <td>
                                                    <div style="display:flex; gap:6px; align-items:center; justify-content:flex-end;">
                                                        <button type="button" class="btn-edit-rule"
                                                                onclick="openEditGroupModal({{ $g->id }})">
                                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                                            </svg>
                                                            Edit
                                                        </button>
                                                        <form method="post" action="{{ url('/tenant/billing/groups/' . $g->id . '/delete') }}"
                                                              onsubmit="return confirm('Delete this billing group template? This cannot be undone.');">
                                                            @csrf
                                                            <button type="submit" class="btn-delete-rule">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                                    <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                                                    <line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/>
                                                                </svg>
                                                                Delete
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="7"><div class="empty-state"><p>No group billing for this term. Use <strong>Create Group</strong> or open <strong>Templates</strong> and choose <strong>Apply to current term</strong>.</p></div></td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Modal: Create Group (select multiple billings) --}}
            <div class="modal-backdrop" id="modal-create-group" onclick="closeModalOnBackdrop(event, 'modal-create-group')">
                <div class="modal-box" style="max-width:760px;">
                    <div class="modal-header">
                        <h3>Create Group</h3>
                        <button class="modal-close" onclick="closeModal('modal-create-group')">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form method="post" action="{{ url('/tenant/billing/groups') }}">
                            @csrf
                            {{-- Semester for new groups: same as Admin → Classes current term (server-resolved) --}}
                            <input type="hidden" name="semester_id" value="{{ $selectedBillingSemesterId ?? '' }}">
                            <div class="form-group">
                                <label class="form-label">Group Name <span class="req">*</span></label>
                                <input name="name" type="text" placeholder="e.g. BSIT standard fees" required>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Scope <span class="req">*</span></label>
                                    <select name="scope_type" id="group-create-scope-type" onchange="toggleScopeField('group-create')" required>
                                        <option value="all">All Students</option>
                                        <option value="program">By Program</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Year level</label>
                                    <select name="year_level">
                                        <option value="">Any</option>
                                        <option value="1st Year">1st Year</option>
                                        <option value="2nd Year">2nd Year</option>
                                        <option value="3rd Year">3rd Year</option>
                                        <option value="4th Year">4th Year</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group" id="group-create-scope-id-group" style="display:none;">
                                <label class="form-label">Program <span class="req">*</span></label>
                                <select name="program_id" id="group-create-scope-id">
                                    <option value="">Select program...</option>
                                    @foreach($billingPrograms as $prog)
                                        <option value="{{ $prog->id }}">{{ trim(($prog->code ?? '') . ' - ' . $prog->name, ' -') }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Student type <span class="req">*</span></label>
                                <select name="applicant_type_scope" required>
                                    <option value="all" selected>All</option>
                                    <option value="regular">Regular</option>
                                    <option value="transferee">Transferee</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Select Billings (you can pick many) <span class="req">*</span></label>
                                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:8px; max-height:260px; overflow:auto; padding:10px; border:1px solid var(--border); border-radius: var(--radius); background: var(--surface-2);">
                                    @foreach($billingRules as $rule)
                                        <label style="display:flex; gap:8px; align-items:flex-start; padding:6px 8px; border-radius:8px; background:#fff; border:1px solid var(--border);">
                                            <input type="checkbox" name="billing_rule_ids[]" value="{{ $rule->id }}" style="margin-top:3px;">
                                            <span style="display:flex; flex-direction:column; gap:2px;">
                                                <span style="font-weight:600; font-size:0.85rem;">{{ $rule->description }}</span>
                                                <span style="font-size:0.75rem; color:var(--muted);">
                                                    {{ $rule->category?->name ?? 'Uncategorized' }} • ₱ {{ number_format((float)$rule->amount, 2) }}
                                                </span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div class="modal-footer">
                                <button type="button" class="btn ghost" onclick="closeModal('modal-create-group')">Cancel</button>
                                <button type="submit" class="btn primary">Create Group</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Modal: Edit Group --}}
            <div class="modal-backdrop" id="modal-edit-group" onclick="closeModalOnBackdrop(event, 'modal-edit-group')">
                <div class="modal-box" style="max-width:760px;">
                    <div class="modal-header">
                        <h3>Edit Group</h3>
                        <button class="modal-close" onclick="closeModal('modal-edit-group')">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form method="post" id="edit-group-form" action="">
                            @csrf
                            <input type="hidden" id="edit-group-semester-id" name="semester_id" value="">
                            <div class="form-group">
                                <label class="form-label">Group Name <span class="req">*</span></label>
                                <input id="edit-group-name" name="name" type="text" required>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Scope <span class="req">*</span></label>
                                    <select name="scope_type" id="edit-group-scope-type" onchange="toggleScopeField('edit-group')" required>
                                        <option value="all">All Students</option>
                                        <option value="program">By Program</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Year level</label>
                                    <select id="edit-group-year" name="year_level">
                                        <option value="">Any</option>
                                        <option value="1st Year">1st Year</option>
                                        <option value="2nd Year">2nd Year</option>
                                        <option value="3rd Year">3rd Year</option>
                                        <option value="4th Year">4th Year</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group" id="edit-group-scope-id-group" style="display:none;">
                                <label class="form-label">Program <span class="req">*</span></label>
                                <select name="program_id" id="edit-group-scope-id">
                                    <option value="">Select program...</option>
                                    @foreach($billingPrograms as $prog)
                                        <option value="{{ $prog->id }}">{{ trim(($prog->code ?? '') . ' - ' . $prog->name, ' -') }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Student type <span class="req">*</span></label>
                                <select id="edit-group-applicant" name="applicant_type_scope" required>
                                    <option value="all">All</option>
                                    <option value="regular">Regular</option>
                                    <option value="transferee">Transferee</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Select Billings (you can pick many) <span class="req">*</span></label>
                                <div id="edit-group-billings"
                                     style="display:grid; grid-template-columns: 1fr 1fr; gap:8px; max-height:260px; overflow:auto; padding:10px; border:1px solid var(--border); border-radius: var(--radius); background: var(--surface-2);">
                                    @foreach($billingRules as $rule)
                                        <label style="display:flex; gap:8px; align-items:flex-start; padding:6px 8px; border-radius:8px; background:#fff; border:1px solid var(--border);">
                                            <input class="edit-group-rule" type="checkbox" name="billing_rule_ids[]" value="{{ $rule->id }}" style="margin-top:3px;">
                                            <span style="display:flex; flex-direction:column; gap:2px;">
                                                <span style="font-weight:600; font-size:0.85rem;">{{ $rule->description }}</span>
                                                <span style="font-size:0.75rem; color:var(--muted);">
                                                    {{ $rule->category?->name ?? 'Uncategorized' }} • ₱ {{ number_format((float)$rule->amount, 2) }}
                                                </span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div class="modal-footer">
                                <button type="button" class="btn ghost" onclick="closeModal('modal-edit-group')">Cancel</button>
                                <button type="submit" class="btn primary">Save Changes</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Modal: Edit Billing Rule --}}
            <div class="modal-backdrop" id="modal-edit" onclick="closeModalOnBackdrop(event, 'modal-edit')">
                <div class="modal-box">
                    <div class="modal-header">
                        <h3>Edit Billing Rule</h3>
                        <button class="modal-close" onclick="closeModal('modal-edit')">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form method="post" id="edit-rule-form" action="">
                            @csrf
                            <div class="form-group">
                                <label class="form-label">Billing Name / Description <span class="req">*</span></label>
                                <input id="edit-description" name="description" type="text" required>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Charge Type <span class="req">*</span></label>
                                    <select id="edit-charge-type" name="charge_type" required>
                                        <option value="tuition">Tuition Fee</option>
                                        <option value="misc_fee">Miscellaneous Fee</option>
                                        <option value="lab_fee">Laboratory Fee</option>
                                        <option value="penalty">Penalty</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Amount (₱) <span class="req">*</span></label>
                                    <input id="edit-amount" name="amount" type="number" step="0.01" min="0.01" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Status</label>
                                <select id="edit-status" name="status">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn ghost" onclick="closeModal('modal-edit')">Cancel</button>
                                <button type="submit" class="btn primary">Save Changes</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- ══════ Modal: Save current semester as named template ══════ --}}
            <div class="modal-backdrop" id="modal-save-template" onclick="closeModalOnBackdrop(event, 'modal-save-template')">
                <div class="modal-box" style="max-width:500px;">
                    <div class="modal-header">
                        <h3>Save Semester as Named Template</h3>
                        <button class="modal-close" onclick="closeModal('modal-save-template')">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form method="post" action="{{ url('/tenant/billing/setup/save-template') }}">
                            @csrf
                            <input type="hidden" name="semester_id" value="{{ $selectedBillingSemesterId ?? '' }}">
                            <p style="margin:0 0 14px; font-size:0.83rem; color:var(--muted);">
                                Saves a snapshot of <strong>{{ ($billingSemesters ?? collect())->firstWhere('id', $selectedBillingSemesterId)?->name ?? 'the current semester' }}</strong>'s group billing setup as a reusable template.
                                Updating the live semester later does not change the saved snapshot.
                            </p>
                            <div class="form-group">
                                <label class="form-label">Template Name <span class="req">*</span></label>
                                <input name="template_name" type="text" placeholder="e.g. Standard undergrad fees AY 2025–26" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Description (optional)</label>
                                <textarea name="description" rows="2" placeholder="Short description of this billing template…" style="resize:vertical;"></textarea>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn ghost" onclick="closeModal('modal-save-template')">Cancel</button>
                                <button type="submit" class="btn primary">Save Template</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- ══════ Modal: Named Templates list ══════ --}}
            <div class="modal-backdrop" id="modal-templates" onclick="closeModalOnBackdrop(event, 'modal-templates')">
                <div class="modal-box" style="max-width:820px;">
                    <div class="modal-header">
                        <h3>Billing Templates</h3>
                        <button class="modal-close" onclick="closeModal('modal-templates')">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p style="font-size:0.82rem; color:var(--muted); margin:0 0 10px;">
                            Named templates are snapshots of a semester's group billing setup. Use <strong>Apply to current term</strong> to materialize a template into the same billing term shown on this page (Admin → Classes current term).
                        </p>
                        <div class="form-group" style="margin-bottom:14px;">
                            <label class="form-label" for="billing-template-search">Search templates</label>
                            <input type="search" id="billing-template-search" class="billing-template-search-input" placeholder="Type to filter by name or description…" autocomplete="off">
                        </div>
                        @forelse(($billingTemplates ?? collect()) as $tpl)
                            <div class="billing-template-card" data-template-search="{{ \Illuminate\Support\Str::lower(trim($tpl->name.' '.($tpl->description ?? ''))) }}">
                                <div class="billing-template-card__head">
                                    <div>
                                        <strong style="font-size:0.9rem;">{{ $tpl->name }}</strong>
                                        @if($tpl->description)
                                            <p style="margin:2px 0 0; font-size:0.78rem; color:var(--muted);">{{ $tpl->description }}</p>
                                        @endif
                                        <p style="margin:4px 0 0; font-size:0.74rem; color:var(--muted);">{{ $tpl->groups->count() }} {{ Str::plural('group', $tpl->groups->count()) }} · {{ $tpl->groups->sum(fn($g) => $g->lines->count()) }} billing {{ Str::plural('item', $tpl->groups->sum(fn($g) => $g->lines->count())) }}</p>
                                    </div>
                                    <div style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                                        @if(!empty($selectedBillingSemesterId))
                                            <form method="post" action="{{ url('/tenant/billing/templates/' . $tpl->id . '/apply') }}" style="display:inline;"
                                                  onsubmit="return confirm('Apply template &quot;{{ addslashes($tpl->name) }}&quot; to the current billing term?');">
                                                @csrf
                                                <input type="hidden" name="to_semester_id" value="{{ (int) $selectedBillingSemesterId }}">
                                                <button type="submit" class="btn secondary sm">Apply to current term</button>
                                            </form>
                                        @else
                                            <button type="button" class="btn secondary sm" disabled title="No billing term is resolved for this page">Apply to current term</button>
                                        @endif
                                        <button type="button" class="btn secondary sm"
                                                onclick="openRenameTemplateModal({{ $tpl->id }}, '{{ addslashes($tpl->name) }}', '{{ addslashes($tpl->description ?? '') }}')">
                                            Rename
                                        </button>
                                        <form method="post" action="{{ url('/tenant/billing/templates/' . $tpl->id . '/delete') }}" style="display:inline;"
                                              onsubmit="return confirm('Delete template \'{{ addslashes($tpl->name) }}\'? This cannot be undone.')">
                                            @csrf
                                            <button type="submit" class="btn-delete-rule" style="padding:4px 8px; font-size:0.75rem;">Delete</button>
                                        </form>
                                    </div>
                                </div>
                                {{-- Inline preview of groups --}}
                                <details style="margin-top:8px;">
                                    <summary style="font-size:0.78rem; color:var(--muted); cursor:pointer;">Preview groups</summary>
                                    <div style="margin-top:6px; display:flex; flex-direction:column; gap:6px;">
                                        @foreach($tpl->groups as $tg)
                                            <div style="background:var(--surface-2); border:1px solid var(--border); border-radius:6px; padding:8px 12px; font-size:0.78rem;">
                                                <strong>{{ $tg->name }}</strong>
                                                <span class="badge" style="font-size:0.68rem; margin-left:6px;">{{ $tg->scope_type === 'program' && $tg->program ? ($tg->program->code ?? $tg->program->name) : 'All' }}</span>
                                                <span class="badge" style="font-size:0.68rem;">{{ $tg->billing_frequency === 'once' ? 'Once' : 'Yearly' }}</span>
                                                <div style="margin-top:4px; color:var(--muted);">
                                                    @foreach($tg->lines as $ln)
                                                        <span style="display:inline-block; background:#fff; border:1px solid var(--border); border-radius:4px; padding:1px 6px; margin:2px 2px 0 0; font-size:0.72rem;">
                                                            {{ $ln->description }} — ₱ {{ number_format((float)$ln->amount, 2) }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </details>
                            </div>
                        @empty
                            <div class="empty-state" style="padding:24px 0;">
                                <p>No saved templates yet. Use <strong>Save as template</strong> from the billing setup of any semester.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Modal: Edit other transactions catalog item --}}
            <div class="modal-backdrop" id="modal-other-catalog-edit" onclick="closeModalOnBackdrop(event, 'modal-other-catalog-edit')">
                <div class="modal-box" style="max-width:560px;">
                    <div class="modal-header">
                        <h3>Edit catalog item</h3>
                        <button class="modal-close" onclick="closeModal('modal-other-catalog-edit')">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form method="post" action="" id="other-catalog-edit-form">
                            @csrf
                            <div class="form-group">
                                <label class="form-label">Name <span class="req">*</span></label>
                                <input id="edit-catalog-name" name="edit_catalog_name" maxlength="120" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Description (optional)</label>
                                <input id="edit-catalog-description" name="edit_catalog_description" maxlength="255">
                            </div>
                            <div class="inline">
                                <div class="form-group">
                                    <label class="form-label">Amount (₱) <span class="req">*</span></label>
                                    <input id="edit-catalog-amount" name="edit_catalog_amount" type="number" step="0.01" min="0.01" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Status</label>
                                    <select id="edit-catalog-status" name="edit_catalog_status">
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Sort</label>
                                    <input id="edit-catalog-sort" name="edit_catalog_sort_order" type="number" step="1" min="0">
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn ghost" onclick="closeModal('modal-other-catalog-edit')">Cancel</button>
                                <button type="submit" class="btn primary">Save</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- ══════ Modal: Rename template ══════ --}}
            <div class="modal-backdrop" id="modal-rename-template" onclick="closeModalOnBackdrop(event, 'modal-rename-template')">
                <div class="modal-box" style="max-width:440px;">
                    <div class="modal-header">
                        <h3>Rename Template</h3>
                        <button class="modal-close" onclick="closeModal('modal-rename-template')">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form method="post" id="rename-template-form" action="">
                            @csrf
                            <div class="form-group">
                                <label class="form-label">Name <span class="req">*</span></label>
                                <input id="rename-template-name" name="name" type="text" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Description</label>
                                <textarea id="rename-template-desc-input" name="description" rows="2" style="resize:vertical;"></textarea>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn ghost" onclick="closeModal('modal-rename-template')">Cancel</button>
                                <button type="submit" class="btn primary">Save</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            @else
            {{-- ══════════ STUDENT VIEW ══════════ --}}
            <div class="billing-page">
                <div class="billing-header">
                    <div class="billing-title-block">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/>
                        </svg>
                        <h1 class="billing-title">My Billing</h1>
                    </div>
                    <div style="color:var(--muted); font-size:0.82rem;">{{ ($myBilling ?? collect())->count() }} {{ Str::plural('record', ($myBilling ?? collect())->count()) }}</div>
                </div>

                <div class="billing-search-bar">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                    </svg>
                    <input type="text" id="student-billing-search" placeholder="Search billing..." oninput="filterStudentBillingTable(this.value)">
                </div>

                <div class="card" style="padding:0; overflow:hidden;">
                    <div class="table-wrap" style="margin:0;">
                        <table id="student-billing-table">
                            <thead>
                                <tr>
                                    <th>Billing #</th>
                                    <th>Description</th>
                                    <th>Amount Due</th>
                                    <th>Amount Paid</th>
                                    <th>Status</th>
                                    <th>Submit Payment</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse(($myBilling ?? collect()) as $row)
                                    @php $remaining = max((float) $row->amount_due - (float) $row->amount_paid, 0); @endphp
                                    <tr class="billing-row">
                                        <td><span class="badge">#{{ $row->id }}</span></td>
                                        <td class="billing-name-cell">{{ $row->description ?? '-' }}</td>
                                        <td style="font-weight:600;">₱ {{ number_format((float) $row->amount_due, 2) }}</td>
                                        <td>₱ {{ number_format((float) $row->amount_paid, 2) }}</td>
                                        <td>
                                            <span class="badge {{ in_array($row->payment_status, ['verified','paid_unverified','waived'], true) ? 'green' : '' }}"
                                                  style="font-size:0.72rem;">
                                                {{ \App\Support\PlatformEnums::billingPaymentStatusLabel((string) $row->payment_status) }}
                                            </span>
                                        </td>
                                        <td>
                                            @if(in_array((string) $row->payment_status, ['verified', 'waived', 'void'], true) || $remaining <= 0)
                                                <span style="color:var(--muted); font-size:0.8rem;">Settled</span>
                                                @else
                                                <form method="post" action="{{ url('/tenant/billing/' . $row->id . '/payments') }}">
                                                    @csrf
                                                    <div style="display:flex; gap:6px; align-items:center;">
                                                        <input name="amount" type="number" step="0.01" min="1"
                                                               max="{{ number_format($remaining, 2, '.', '') }}"
                                                               value="{{ number_format($remaining, 2, '.', '') }}"
                                                               style="width:100px; padding:5px 8px; font-size:0.8rem;" required>
                                                        <input name="reference_no" placeholder="Reference no."
                                                               style="width:130px; padding:5px 8px; font-size:0.8rem;" required>
                                                        <button class="btn primary sm" type="submit">Submit</button>
                                                    </div>
                                                </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                        <td colspan="6">
                                            <div class="empty-state">
                                                <p>No billing records found.</p>
                                            </div>
                                        </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                @endif

        </main>
    </div>
</div>
@endsection

@push('scripts')
<style>
    /* ── Billing Page Layout ──────────────────────────────────── */
    .billing-page { display:flex; flex-direction:column; gap:16px; }

    /* ── Semester selector bar ─────────────────────────────────── */
    .billing-semester-bar {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        background: var(--surface);
        border: 1.5px solid var(--border-2);
        border-radius: var(--radius);
        padding: 10px 14px;
    }
    .billing-semester-bar select {
        padding: 6px 10px;
        border: 1px solid var(--border-2);
        border-radius: var(--radius);
        font-size: 0.85rem;
        background: var(--bg);
    }

    .btn.teal { background: #0d9488; color: #fff; border-color: #0d9488; }
    .btn.teal:hover { background: #0f766e; border-color: #0f766e; }

    /* ── Template card ──────────────────────────────────────────── */
    .billing-template-card {
        border: 1.5px solid var(--border-2);
        border-radius: var(--radius);
        padding: 12px 14px;
        background: var(--surface);
        margin-bottom: 10px;
    }
    .billing-template-card__head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
    }

    .billing-template-search-input {
        width: 100%;
        max-width: 420px;
        padding: 8px 12px;
        border: 1px solid var(--border-2);
        border-radius: var(--radius);
        font-size: 0.88rem;
        background: var(--bg);
    }

    .billing-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }

    .billing-title-block {
        display: flex;
        align-items: stretch;
        gap: 10px;
        color: var(--ink);
    }

    .billing-title {
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--ink);
        margin: 0;
    }

    .billing-actions {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .btn-billing-action {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        border-radius: var(--radius);
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
        border: 1.5px solid transparent;
        transition: all .15s;
        white-space: nowrap;
    }

    .btn-billing-action.primary {
        background: var(--accent);
        color: #fff;
        border-color: var(--accent);
    }
    .btn-billing-action.primary:hover { background: var(--accent-h); border-color: var(--accent-h); }

    .btn-billing-action.secondary {
        background: var(--surface);
        color: var(--ink-2);
        border-color: var(--border-2);
    }
    .btn-billing-action.secondary:hover { background: var(--bg-2); color: var(--ink); }

    .btn-billing-action.teal {
        background: #0d9488;
        color: #fff;
        border-color: #0d9488;
    }
    .btn-billing-action.teal:hover { background: #0f766e; border-color: #0f766e; }

    /* ── Search Bar ───────────────────────────────────────────── */
    .billing-search-row {
        display: flex;
        flex-wrap: wrap;
        align-items: stretch;
        gap: 10px;
        margin-bottom: 2px;
    }
    .billing-search-row .billing-search-bar {
        flex: 1 1 220px;
        max-width: 380px;
    }
    .billing-search-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: auto;
        min-height: 44px;
        padding: 9px 14px;
        white-space: nowrap;
    }
    .billing-search-btn svg {
        flex-shrink: 0;
    }
    .billing-search-bar {
        display: flex;
        align-items: center;
        gap: 8px;
        background: var(--surface);
        border: 1.5px solid var(--border);
        border-radius: var(--radius);
        padding: 8px 12px;
        min-height: 44px;
        max-width: 380px;
        color: var(--muted);
        transition: border-color .15s;
    }
    .billing-search-bar:focus-within { border-color: var(--accent); color: var(--ink); }
    .billing-search-bar input {
        border: none;
        outline: none;
        background: none;
        font-size: 0.875rem;
        color: var(--ink);
        width: 100%;
    }
    .billing-search-bar input::placeholder { color: var(--muted); }

    /* ── Table tweaks ─────────────────────────────────────────── */
    .th-sort {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        cursor: pointer;
        user-select: none;
    }
    .th-sort:hover { color: var(--accent); }

    .billing-name-cell { font-weight: 500; color: var(--ink); }

    .btn-edit-rule {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 10px;
        background: var(--accent-l);
        color: var(--accent);
        border: 1px solid var(--accent-l2);
        border-radius: var(--radius-sm);
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        transition: all .15s;
    }
    .btn-edit-rule:hover { background: var(--accent-l2); }

    .btn-delete-rule {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 10px;
        background: var(--red-l);
        color: var(--red);
        border: 1px solid var(--red-l2);
        border-radius: var(--radius-sm);
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        transition: all .15s;
    }
    .btn-delete-rule:hover { background: var(--red-l2); }

    /* ── Summary / Divider ────────────────────────────────────── */
    .billing-summary {
        display: flex;
        gap: 16px;
        color: var(--muted);
        font-size: 0.8rem;
        padding: 4px 0;
    }

    .section-divider {
        display: flex;
        align-items: stretch;
        gap: 10px;
        margin-bottom: 12px;
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .06em;
        color: var(--muted);
    }
    .section-divider::after {
        content: '';
        flex: 1;
        height: 1px;
        background: var(--border);
    }

    /* ── Modals ───────────────────────────────────────────────── */
    .modal-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(15,31,61,.45);
        z-index: 200;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }
    .modal-backdrop.open { display: flex; }

    .modal-box {
        background: var(--surface);
        border-radius: var(--radius-lg);
        width: 100%;
        max-width: 520px;
        max-height: calc(100vh - 32px);
        box-shadow: var(--shadow-lg);
        overflow: hidden;
        display: flex;
        flex-direction: column;
        animation: modal-in .18s ease;
    }
    @keyframes modal-in {
        from { opacity:0; transform:translateY(-12px) scale(.97); }
        to   { opacity:1; transform:none; }
    }

    .modal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 18px 20px 14px;
        border-bottom: 1px solid var(--border);
    }
    .modal-header h3 { font-size: 1rem; font-weight: 700; color: var(--ink); }
    .modal-close {
        background: none;
        border: none;
        color: var(--muted);
        cursor: pointer;
        padding: 4px;
        border-radius: var(--radius-sm);
        transition: color .15s, background .15s;
    }
    .modal-close:hover { background: var(--bg-2); color: var(--ink); }

    .modal-body {
        padding: 20px;
        overflow-y: auto;
        overscroll-behavior: contain;
    }

    .modal-footer {
        display: flex;
        justify-content: flex-end;
        gap: 8px;
        margin-top: 20px;
        padding-top: 16px;
        border-top: 1px solid var(--border);
    }

    /* ── Form helpers ─────────────────────────────────────────── */
    .form-group { display: flex; flex-direction: column; gap: 5px; margin-bottom: 12px; }
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .form-label { font-size: 0.78rem; font-weight: 600; color: var(--ink-2); }
    .req { color: var(--red); }

    /* ── Visual refinements: badges + table ─────────────────────────── */
    .billing-header {
        padding: 14px 16px;
        border-radius: var(--radius-lg);
        background: rgba(255,255,255,0.9);
        border: 1px solid var(--border);
        box-shadow: var(--shadow-sm);
    }

    #billing-table {
        border-collapse: separate;
        border-spacing: 0;
    }

    #billing-table thead th {
        background: linear-gradient(180deg, rgba(248,250,252,1) 0%, rgba(241,245,249,1) 100%);
        border-bottom: 1px solid var(--border);
        color: var(--muted);
        font-weight: 800;
        font-size: 0.72rem;
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }

    #billing-table tbody tr {
        transition: background .15s ease;
    }

    #billing-table tbody tr:hover {
        background: rgba(79,70,229,0.04);
    }

    /* Softer badge colors on the billing page */
    .billing-page .badge {
        text-transform: none;
        font-weight: 800;
        border-color: rgba(226,232,240,0.95) !important;
    }

    .billing-page .badge.green  { background: rgba(22,163,74,0.10); color: #15803d; }
    .billing-page .badge.amber  { background: rgba(180,83,9,0.10); color: #b45309; }
    .billing-page .badge.blue   { background: rgba(37,99,235,0.10); color: #2563eb; }
    .billing-page .badge.purple { background: rgba(109,40,217,0.10); color: #6d28d9; }

</style>

@php
    $billingGroupsPayload = ($billingGroups ?? collect())
        ->map(function ($g) {
            return [
                'id' => (int) $g->id,
                'name' => (string) $g->name,
                'semester_id' => $g->semester_id ? (int) $g->semester_id : null,
                'scope_type' => (string) ($g->scope_type ?? 'all'),
                'program_id' => $g->program_id ? (int) $g->program_id : null,
                'year_level' => $g->year_level,
                'applicant_type_scope' => (string) ($g->applicant_type_scope ?? 'all'),
                'billing_rule_ids' => $g->items->pluck('billing_rule_id')->map(fn ($id) => (int) $id)->all(),
            ];
        })
        ->values()
        ->all();
@endphp
<script>
    window.__billingGroups = {!! json_encode($billingGroupsPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!};

    // ── Modal helpers ─────────────────────────────────────────
    function openModal(id) {
        document.getElementById(id).classList.add('open');
        document.body.style.overflow = 'hidden';
    }
    function closeModal(id) {
        document.getElementById(id).classList.remove('open');
        document.body.style.overflow = '';
    }
    function closeModalOnBackdrop(e, id) {
        if (e.target === e.currentTarget) closeModal(id);
    }
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-backdrop.open').forEach(m => {
                m.classList.remove('open');
                document.body.style.overflow = '';
            });
        }
    });

    // ── Create Billing: amount display with thousands commas (stored value has no commas) ──
    (function initCreateBillingAmountDisplay() {
        const modal = document.getElementById('modal-create');
        if (!modal) return;
        const form = modal.querySelector('form');
        const hidden = document.getElementById('create-billing-amount-value');
        const display = document.getElementById('create-billing-amount-display');
        if (!form || !hidden || !display) return;

        function sanitizeMoneyInput(val) {
            let v = String(val).replace(/,/g, '').replace(/[^\d.]/g, '');
            const d = v.indexOf('.');
            if (d !== -1) {
                v = v.slice(0, d + 1) + v.slice(d + 1).replace(/\./g, '').slice(0, 2);
            }
            return v;
        }

        function formatMoneyDisplay(sanitized) {
            if (sanitized === '' || sanitized === '.') {
                return sanitized;
            }
            const v = sanitized.startsWith('.') ? ('0' + sanitized) : sanitized;
            const d = v.indexOf('.');
            const intRaw = d === -1 ? v : v.slice(0, d);
            const decRaw = d === -1 ? '' : v.slice(d + 1);
            const intNorm = intRaw.replace(/^0+/, '') || '0';
            const intWith = intNorm.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            if (d === -1) {
                return intWith;
            }
            return intWith + '.' + decRaw;
        }

        function toSubmitAmountString(sanitized) {
            const n = parseFloat(sanitized);
            if (!isFinite(n)) {
                return '';
            }
            return String(Math.round(n * 100) / 100);
        }

        display.addEventListener('input', function () {
            const s = sanitizeMoneyInput(display.value);
            display.value = formatMoneyDisplay(s);
            hidden.value = (s !== '' && s !== '.' && isFinite(parseFloat(s))) ? toSubmitAmountString(s) : '';
            const len = display.value.length;
            if (document.activeElement === display) {
                try {
                    display.setSelectionRange(len, len);
                } catch (err) { /* noop */ }
            }
        });

        display.addEventListener('blur', function () {
            const s = sanitizeMoneyInput(display.value);
            if (s === '' || s === '.') {
                display.value = '';
                hidden.value = '';
                return;
            }
            const n = parseFloat(s);
            if (!isFinite(n)) {
                display.value = '';
                hidden.value = '';
                return;
            }
            const fixed = toSubmitAmountString(sanitizeMoneyInput(n.toFixed(2)));
            display.value = formatMoneyDisplay(sanitizeMoneyInput(fixed));
            hidden.value = fixed;
        });

        form.addEventListener('submit', function (e) {
            const s = sanitizeMoneyInput(display.value);
            const n = parseFloat(s);
            if (!isFinite(n) || n < 0.01) {
                e.preventDefault();
                display.setCustomValidity('Enter a valid amount (minimum ₱0.01).');
                display.reportValidity();
                return;
            }
            display.setCustomValidity('');
            hidden.value = toSubmitAmountString(s);
        });
    })();

    // ── Edit modal ────────────────────────────────────────────
    function openEditModal(id, description, chargeType, amount, status) {
        document.getElementById('edit-rule-form').action = '/tenant/billing/rules/' + id + '/update';
        document.getElementById('edit-description').value = description;
        document.getElementById('edit-amount').value = amount;
        document.getElementById('edit-status').value = status;
        const ct = document.getElementById('edit-charge-type');
        if (ct) ct.value = chargeType;
        openModal('modal-edit');
    }

    function openEditBillingCategory(id, name, status) {
        closeModal('modal-category');
        document.getElementById('edit-category-form').action = '/tenant/billing/categories/' + id + '/update';
        document.getElementById('edit-category-name').value = name;
        document.getElementById('edit-category-status').value = status;
        openModal('modal-edit-category');
    }

    function openEditGroupModal(groupId) {
        const groups = window.__billingGroups || [];
        const g = groups.find(x => x.id === groupId);
        if (!g) return;

        document.getElementById('edit-group-form').action = '/tenant/billing/groups/' + groupId + '/update';

        // Propagate semester_id so the group keeps its semester association on save.
        const semInput = document.getElementById('edit-group-semester-id');
        if (semInput) semInput.value = g.semester_id != null ? g.semester_id : '';
        document.getElementById('edit-group-name').value = g.name || '';

        const scopeSel = document.getElementById('edit-group-scope-type');
        if (scopeSel) scopeSel.value = (g.scope_type === 'program') ? 'program' : 'all';

        const appSel = document.getElementById('edit-group-applicant');
        if (appSel) appSel.value = g.applicant_type_scope || 'all';

        const yearSel = document.getElementById('edit-group-year');
        if (yearSel) {
            yearSel.querySelectorAll('option[data-legacy-year]').forEach(o => o.remove());
            const yv = (g.year_level ?? '').trim();
            if (yv && !Array.from(yearSel.options).some(o => o.value === yv)) {
                const opt = document.createElement('option');
                opt.value = yv;
                opt.textContent = yv;
                opt.setAttribute('data-legacy-year', '1');
                yearSel.appendChild(opt);
            }
            yearSel.value = yv;
        }

        toggleScopeField('edit-group');

        const programSel = document.getElementById('edit-group-scope-id');
        if (programSel) programSel.value = g.program_id ? String(g.program_id) : '';

        // Reset then apply checkbox selections
        document.querySelectorAll('.edit-group-rule').forEach(cb => { cb.checked = false; });
        (g.billing_rule_ids || []).forEach(id => {
            const el = document.querySelector('.edit-group-rule[value=\"' + id + '\"]');
            if (el) el.checked = true;
        });

        openModal('modal-edit-group');
    }

    // ── Scope toggle (group create / edit) ────────────────────
    function toggleScopeField(prefix) {
        const type = document.getElementById(prefix + '-scope-type')?.value;
        const group = document.getElementById(prefix + '-scope-id-group');
        if (group) group.style.display = type === 'program' ? 'block' : 'none';
    }

    // ── Search / filter ───────────────────────────────────────
    function filterFinanceBillingTable(query) {
        const q = (query || '').trim().toLowerCase();
        document.querySelectorAll('#finance-billing-table .billing-row').forEach((row) => {
            const idCell = row.querySelector('td:first-child');
            const nameCell = row.querySelector('.billing-name-cell');
            const idText = (idCell?.textContent || '').replace(/[^0-9a-z]/gi, '').toLowerCase();
            const nameText = (nameCell?.textContent || '').toLowerCase().trim();
            const visible = q === '' || idText.includes(q) || nameText.includes(q);
            row.style.display = visible ? '' : 'none';
        });
    }

    function filterStudentBillingTable(query) {
        const q = (query || '').trim().toLowerCase();
        document.querySelectorAll('#student-billing-table .billing-row').forEach((row) => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(q) ? '' : 'none';
        });
    }

    // ── Sort ──────────────────────────────────────────────────
    let sortDir = [1, 1];
    function sortTable(col) {
        const tbody = document.querySelector('#finance-billing-table tbody');
        if (!tbody) return;
        const rows = Array.from(tbody.querySelectorAll('tr.billing-row'));
        sortDir[col] *= -1;
        rows.sort((a, b) => {
            const av = a.cells[col]?.textContent.trim() ?? '';
            const bv = b.cells[col]?.textContent.trim() ?? '';
            const an = parseFloat(av.replace(/[^\d.]/g, ''));
            const bn = parseFloat(bv.replace(/[^\d.]/g, ''));
            if (!isNaN(an) && !isNaN(bn)) return (an - bn) * sortDir[col];
            return av.localeCompare(bv) * sortDir[col];
        });
        rows.forEach(r => tbody.appendChild(r));
    }

    (function () {
        const input = document.getElementById('finance-billing-search');
        const btn = document.getElementById('finance-billing-search-btn');
        if (!input) return;
        let timer = null;
        const run = () => filterFinanceBillingTable(input.value);
        input.addEventListener('input', () => {
            if (timer) window.clearTimeout(timer);
            timer = window.setTimeout(run, 250);
        });
        input.addEventListener('search', run);
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                if (timer) window.clearTimeout(timer);
                run();
            }
        });
        if (btn) btn.addEventListener('click', () => {
            if (timer) window.clearTimeout(timer);
            run();
        });
    })();

    (function () {
        const inp = document.getElementById('billing-template-search');
        if (!inp) return;
        const run = () => {
            const q = (inp.value || '').trim().toLowerCase();
            document.querySelectorAll('.billing-template-card[data-template-search]').forEach((el) => {
                const hay = el.getAttribute('data-template-search') || '';
                el.style.display = (!q || hay.includes(q)) ? '' : 'none';
            });
        };
        inp.addEventListener('input', run);
        inp.addEventListener('search', run);
    })();

    function openRenameTemplateModal(templateId, templateName, templateDesc) {
        const form = document.getElementById('rename-template-form');
        if (form) form.action = '/tenant/billing/templates/' + templateId + '/update';
        const nameInput = document.getElementById('rename-template-name');
        if (nameInput) nameInput.value = templateName;
        const descInput = document.getElementById('rename-template-desc-input');
        if (descInput) descInput.value = templateDesc;
        closeModal('modal-templates');
        openModal('modal-rename-template');
    }

    function openOtherCatalogEditModal(itemId, name, description, amount, status, sortOrder) {
        const form = document.getElementById('other-catalog-edit-form');
        if (form) form.action = '/tenant/billing/other-catalog/' + itemId + '/update';
        const nameInput = document.getElementById('edit-catalog-name');
        if (nameInput) nameInput.value = name || '';
        const descInput = document.getElementById('edit-catalog-description');
        if (descInput) descInput.value = description || '';
        const amountInput = document.getElementById('edit-catalog-amount');
        if (amountInput) amountInput.value = amount || '';
        const statusSel = document.getElementById('edit-catalog-status');
        if (statusSel) statusSel.value = status || 'active';
        const sortInput = document.getElementById('edit-catalog-sort');
        if (sortInput) sortInput.value = sortOrder || 0;
        openModal('modal-other-catalog-edit');
    }

    document.addEventListener('DOMContentLoaded', () => toggleScopeField('group-create'));
</script>
@endpush


