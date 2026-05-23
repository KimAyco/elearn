<div style="margin-bottom:18px;">
    <div class="section-divider" style="margin-bottom:12px;">
        <span>Billing to issue (registrar)</span>
        <span class="badge amber">{{ ($pendingBillingQueueItems ?? collect())->count() }}</span>
    </div>
    <p class="text-muted text-sm" style="margin:-6px 0 12px;">
        Same flow as document requests: registrar sets the fee during transferee manual enrollment; cashier creates the bill here so the student can pay.
    </p>
    <div class="card" style="padding:0; overflow:hidden; margin-bottom:18px;">
        <div class="table-wrap" style="margin:0;">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student</th>
                        <th>Description</th>
                        <th>Amount</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse(($pendingBillingQueueItems ?? collect()) as $queueRow)
                        <tr>
                            <td style="color:var(--muted); font-size:0.8rem;">{{ $queueRow->id }}</td>
                            <td style="font-weight:600; color:var(--ink-2);">{{ $queueRow->student->full_name ?? ('User #' . $queueRow->student_user_id) }}</td>
                            <td style="font-size:0.88rem;">{{ $queueRow->description }}</td>
                            <td style="font-weight:600;">₱ {{ number_format((float) $queueRow->amount, 2) }}</td>
                            <td>
                                <form method="post" action="{{ url('/tenant/cashier/billing-queue/' . $queueRow->id . '/issue') }}" style="display:inline;">
                                    @csrf
                                    <button type="submit" class="btn success sm">Create bill</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty-state"><p>No registrar-queued fees. Transferee processing fees appear here after manual enrollment.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="section-divider" style="margin-bottom:12px;">
        <span>Pending Payment Verifications</span>
        <span class="badge amber">{{ ($pendingPayments ?? collect())->total() }}</span>
    </div>
    <form id="pending-toolbar" method="get" action="{{ url('/tenant/cashier') }}" class="cashier-toolbar" style="margin-top:-4px;">
        <div class="form-group">
            <label for="pending-search">Search</label>
            <input
                id="pending-search"
                name="pending_q"
                type="search"
                placeholder="Search billing ID, student, or reference…"
                value="{{ $pendingSearch ?? '' }}"
            >
        </div>
        <div class="form-group">
            <label for="pending-type">Type</label>
            <select id="pending-type" name="pending_type">
                <option value="all" {{ ($pendingTypeFilter ?? 'all') === 'all' ? 'selected' : '' }}>All types</option>
                <option value="tuition" {{ ($pendingTypeFilter ?? 'all') === 'tuition' ? 'selected' : '' }}>Tuition</option>
                <option value="enrollment" {{ ($pendingTypeFilter ?? 'all') === 'enrollment' ? 'selected' : '' }}>Enrollment</option>
                <option value="other" {{ ($pendingTypeFilter ?? 'all') === 'other' ? 'selected' : '' }}>Other</option>
            </select>
        </div>
        <div class="form-group">
            <label for="pending-sort">Sort</label>
            <select id="pending-sort" name="pending_sort">
                <option value="latest" {{ ($pendingSort ?? 'latest') === 'latest' ? 'selected' : '' }}>Latest first</option>
                <option value="oldest" {{ ($pendingSort ?? 'latest') === 'oldest' ? 'selected' : '' }}>Oldest first</option>
                <option value="amount_high" {{ ($pendingSort ?? 'latest') === 'amount_high' ? 'selected' : '' }}>Amount: high to low</option>
                <option value="amount_low" {{ ($pendingSort ?? 'latest') === 'amount_low' ? 'selected' : '' }}>Amount: low to high</option>
            </select>
        </div>
        <div class="form-group cashier-toolbar-actions" style="display:flex; gap:6px; align-items:end;">
            <button type="submit" class="btn secondary sm cashier-search-btn" aria-label="Search pending payments">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                Search
            </button>
        </div>
    </form>

    <p class="text-muted text-sm" style="margin:8px 0 0; text-align:right;">
        Click <strong>Apply</strong> to approve or reject. When approving, you will be prompted to enter the OR number.
    </p>

    <style>
        #cashier-pending-payments-wrap .cashier-ref-cell,
        #cashier-pending-payments-wrap .cashier-or-cell {
            max-width: 11rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 0.78rem;
        }
        #cashier-pending-payments-wrap .cashier-ref-cell { color: var(--muted); }
        #cashier-pending-payments-wrap .cashier-or-cell {
            color: var(--muted);
        }
        #cashier-pending-payments-wrap .cashier-txn-panel-inner {
            padding: 8px 12px 10px 38px;
            background: var(--surface-1, #f8fafc);
            border-top: 1px solid rgba(0,0,0,.06);
        }
        #cashier-pending-payments-wrap .cashier-line-row {
            display: grid;
            grid-template-columns: 4.5rem 1fr 5.5rem minmax(160px, 1fr);
            gap: 8px 12px;
            align-items: center;
            padding: 6px 0;
            border-bottom: 1px solid rgba(0,0,0,.05);
            font-size: 0.82rem;
        }
        #cashier-pending-payments-wrap .cashier-line-row:last-child { border-bottom: 0; }
        #cashier-pending-payments-wrap .cashier-line-desc {
            color: var(--ink-2);
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        #cashier-pending-payments-wrap .cashier-line-amt {
            font-weight: 600;
            text-align: right;
            white-space: nowrap;
        }
        #cashier-pending-payments-wrap .cashier-line-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
            align-items: center;
            justify-content: flex-end;
        }
        #cashier-pending-payments-wrap .cashier-line-actions select,
        #cashier-pending-payments-wrap .cashier-line-actions input {
            padding: 4px 6px;
            font-size: 0.75rem;
        }
        #cashier-pending-payments-wrap .cashier-line-actions select { width: 92px; }
        #cashier-pending-payments-wrap .cashier-line-actions input[name="remarks"] { min-width: 0; flex: 1; max-width: 100px; }
        #cashier-pending-payments-wrap .cashier-summary-cell {
            font-size: 0.82rem;
            min-width: 0;
        }
        #cashier-pending-payments-wrap .cashier-summary-cell .badge { margin: 0 3px 2px 0; vertical-align: middle; }
        #cashier-pending-payments-wrap .cashier-method-cell { font-size: 0.78rem; line-height: 1.25; }
        #cashier-pending-payments-wrap .cashier-actions-cell {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            align-items: center;
            justify-content: flex-end;
        }
        @media (max-width: 1100px) {
            #cashier-pending-payments-wrap .cashier-line-row {
                grid-template-columns: 4rem 1fr;
                grid-template-rows: auto auto;
            }
            #cashier-pending-payments-wrap .cashier-line-amt { text-align: left; grid-column: 2; }
            #cashier-pending-payments-wrap .cashier-line-actions { grid-column: 1 / -1; justify-content: flex-start; }
        }
    </style>

    <div id="cashier-pending-payments-wrap" class="card" style="padding:0; overflow:hidden;">
        <div class="table-wrap" style="margin:0;">
            <table>
                <thead>
                    <tr>
                        <th style="width:28px;" aria-hidden="true"></th>
                        <th style="width:3.5rem;">#</th>
                        <th>Applicant / Student</th>
                        <th>Billings</th>
                        <th style="width:7rem;">Amount</th>
                        <th style="width:6.5rem;">Method</th>
                        <th style="width:11rem;">Gateway ref</th>
                        <th style="width:11rem;">OR No.</th>
                        <th style="width:4rem;">Receipt</th>
                        <th style="width:12rem; text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @php
                    $truncateRef = function (?string $ref, int $front = 10, int $tail = 6): string {
                        $ref = trim((string) ($ref ?? ''));
                        if ($ref === '') {
                            return '—';
                        }
                        $len = strlen($ref);
                        if ($len <= $front + $tail + 3) {
                            return $ref;
                        }

                        return substr($ref, 0, $front).'…'.substr($ref, -$tail);
                    };

                    // Group payments by student + reference_no.
                    // Payments with an empty/null reference_no are treated as solo (ungrouped).
                    $makeGroupKey = function ($row) {
                        $ref = trim((string) ($row->reference_no ?? ''));
                        return $ref !== '' ? ($row->student_user_id . '|' . $ref) : ('solo:' . $row->id);
                    };
                    $groups = collect(($pendingPayments ?? collect())->items())->groupBy($makeGroupKey);
                    $gIdx = 0;
                @endphp

                @forelse($groups as $gKey => $groupRows)
                    @php
                        $gIdx++;
                        $isSolo = $groupRows->count() === 1;
                        $first = $groupRows->first();
                    @endphp

                    @if($isSolo)
                        {{-- ─── Single payment row (no grouping) ─── --}}
                        @php
                            $row = $first;
                            $isManualReceiptRow = (string) ($row->payment_method ?? '') === 'manual_receipt';
                            $ct = optional($row->billing)->charge_type;
                            $typeLabel = str_replace('_', ' ', $ct === 'misc_fee' ? 'Enrollment' : (string) ($ct ?? ''));
                            $verifyFormId = 'cashier-verify-' . $row->id;
                        @endphp
                        <tr class="{{ $isManualReceiptRow ? 'cashier-row-manual-receipt' : '' }}">
                            <td></td>
                            <td style="color:var(--muted); font-size:0.72rem;">{{ $row->id }}</td>
                            <td style="color:var(--ink-2); font-weight:600; font-size:0.88rem;">{{ $row->student->full_name ?? $row->student_user_id }}</td>
                            <td class="cashier-summary-cell">
                                <span class="badge">#{{ $row->billing_id }}</span>
                                <span class="badge {{ $ct === 'misc_fee' ? 'blue' : 'purple' }}" style="font-size:0.65rem; text-transform:uppercase;">{{ $typeLabel }}</span>
                                <span class="text-muted text-sm" title="{{ e(optional($row->billing)->description ?? '') }}">{{ \Illuminate\Support\Str::limit((string) (optional($row->billing)->description ?? '—'), 48) }}</span>
                            </td>
                            <td style="font-weight:600; white-space:nowrap;">₱ {{ number_format($row->amount, 2) }}</td>
                            <td class="cashier-method-cell">
                                <div>{{ strtoupper(str_replace('_', ' ', (string) ($row->payment_method ?? 'online'))) }}</div>
                                @if(!empty($row->pay_from))
                                    <div class="text-muted text-sm">{{ \Illuminate\Support\Str::limit((string) $row->pay_from, 24) }}</div>
                                @endif
                            </td>
                            <td class="cashier-ref-cell" title="{{ e($row->reference_no ?? '') }}">{{ $truncateRef($row->reference_no ?? null) }}</td>
                            <td class="cashier-or-cell"><span class="text-muted text-sm">—</span></td>
                            <td>
                                @if(!empty($row->manual_receipt_path))
                                    <a class="btn sm secondary" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($row->manual_receipt_path) }}" target="_blank" rel="noopener">View</a>
                                @else
                                    <span class="text-muted text-sm">—</span>
                                @endif
                            </td>
                            <td class="cashier-actions-cell">
                                <form id="{{ $verifyFormId }}" method="post" action="{{ url('/tenant/payments/' . $row->id . '/verify') }}" class="cashier-verify-form" style="display:flex; flex-wrap:wrap; gap:4px; align-items:center; justify-content:flex-end;">
                                    @csrf
                                    <input type="hidden" name="official_receipt_no" value="">
                                    <select name="status" class="cashier-verify-status" style="width:92px; padding:4px 6px; font-size:0.75rem;" required>
                                        <option value="verified">Approve</option>
                                        <option value="rejected">Reject</option>
                                    </select>
                                    <input name="remarks" placeholder="Note" style="width:100px; padding:4px 6px; font-size:0.75rem;">
                                    <button class="btn success sm cashier-verify-apply-btn" type="button" style="padding:4px 8px; font-size:0.75rem;"
                                            onclick="window.cashierVerifyApplyClick && window.cashierVerifyApplyClick(this); event.stopPropagation();">Apply</button>
                                </form>
                            </td>
                        </tr>

                    @else
                        {{-- ─── Group summary row ─── --}}
                        @php
                            $totalAmount   = $groupRows->sum('amount');
                            $chargeTypes   = $groupRows->map(fn ($r) => optional($r->billing)->charge_type)->unique()->filter()->values();
                            $methods       = $groupRows->pluck('payment_method')->filter()->unique()->values();
                            $payFroms      = $groupRows->pluck('pay_from')->filter()->unique()->values();
                            $receiptRow    = $groupRows->first(fn ($r) => !empty($r->manual_receipt_path));
                            $studentName   = $first->student->full_name ?? ('User #' . $first->student_user_id);
                            $refFull       = (string) ($first->reference_no ?? '');
                            $bulkApproveFormId = 'cashier-bulk-approve-' . $gIdx;
                        @endphp
                        <tr class="cashier-group-header"
                            data-group-idx="{{ $gIdx }}"
                            title="Click row to show or hide line items for this transaction"
                            style="cursor:pointer; background:var(--surface-2,#f0f4f8);">
                            <td style="text-align:center; width:28px;">
                                <svg class="cashier-group-icon" data-group-idx="{{ $gIdx }}"
                                     width="12" height="12" viewBox="0 0 24 24" fill="none"
                                     stroke="currentColor" stroke-width="2.5"
                                     stroke-linecap="round" stroke-linejoin="round"
                                     style="transition:transform .18s; vertical-align:middle;">
                                    <polyline points="9 18 15 12 9 6"/>
                                </svg>
                            </td>
                            <td style="color:var(--muted); font-size:0.72rem; text-align:center;" title="Payment record IDs on this page">
                                <span class="badge" style="font-size:0.65rem;">{{ $groupRows->count() }}×</span>
                            </td>
                            <td style="color:var(--ink-2); font-weight:600; font-size:0.88rem;">{{ $studentName }}</td>
                            <td class="cashier-summary-cell">
                                <span class="badge amber" style="font-size:0.68rem;">{{ $groupRows->count() }} items</span>
                                @foreach($chargeTypes as $ct)
                                    <span class="badge {{ $ct === 'misc_fee' ? 'blue' : 'purple' }}" style="font-size:0.65rem; text-transform:uppercase;">
                                        {{ str_replace('_', ' ', $ct === 'misc_fee' ? 'Enrollment' : $ct) }}
                                    </span>
                                @endforeach
                                <span class="text-muted text-sm">One payment · expand for lines</span>
                            </td>
                            <td style="font-weight:700; white-space:nowrap;">₱ {{ number_format($totalAmount, 2) }}</td>
                            <td class="cashier-method-cell">
                                @foreach($methods as $pm)
                                    <div>{{ strtoupper(str_replace('_', ' ', (string) $pm)) }}</div>
                                @endforeach
                                @foreach($payFroms as $pf)
                                    <div class="text-muted text-sm">{{ \Illuminate\Support\Str::limit((string) $pf, 28) }}</div>
                                @endforeach
                            </td>
                            <td class="cashier-ref-cell" title="{{ e($refFull) }}">{{ $truncateRef($refFull ?: null) }}</td>
                            <td class="cashier-or-cell"><span class="text-muted text-sm">—</span></td>
                            <td>
                                @if($receiptRow)
                                    <a class="btn sm secondary"
                                       href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($receiptRow->manual_receipt_path) }}"
                                       target="_blank" rel="noopener"
                                       onclick="event.stopPropagation()">View</a>
                                @else
                                    <span class="text-muted text-sm">—</span>
                                @endif
                            </td>
                            <td class="cashier-actions-cell">
                                <form id="{{ $bulkApproveFormId }}" method="post" action="{{ url('/tenant/payments/bulk-approve') }}" class="cashier-bulk-approve-form" style="display:inline-flex; flex-wrap:wrap; gap:4px; align-items:center; justify-content:flex-end;">
                                    @csrf
                                    <input type="hidden" name="official_receipt_no" value="">
                                    @foreach($groupRows as $gr)
                                        <input type="hidden" name="payment_ids[]" value="{{ $gr->id }}">
                                    @endforeach
                                    <button type="button" class="btn secondary sm cashier-toggle-group-btn" data-group-idx="{{ $gIdx }}" style="padding:4px 8px; font-size:0.75rem;">Lines</button>
                                    <button type="button" class="btn success sm cashier-bulk-approve-btn" style="padding:4px 8px; font-size:0.75rem;"
                                            data-line-count="{{ $groupRows->count() }}"
                                            data-student-name="{{ e($studentName) }}"
                                            onclick="window.cashierBulkApproveClick && window.cashierBulkApproveClick(this); event.stopPropagation();">
                                        Approve all
                                    </button>
                                </form>
                            </td>
                        </tr>

                        {{-- Single expandable panel: compact line list (not N table rows) --}}
                        <tr class="cashier-group-panel cashier-group-panel-{{ $gIdx }}" style="display:none;">
                            <td colspan="10" style="padding:0;">
                                <div class="cashier-txn-panel-inner">
                                    @foreach($groupRows as $row)
                                        @php
                                            $ct = optional($row->billing)->charge_type;
                                            $typeLabel = str_replace('_', ' ', $ct === 'misc_fee' ? 'Enrollment' : (string) ($ct ?? ''));
                                            $lineVerifyFormId = 'cashier-verify-line-' . $row->id;
                                        @endphp
                                        <div class="cashier-line-row">
                                            <div>
                                                <span class="badge" style="font-size:0.65rem;">#{{ $row->billing_id }}</span>
                                                <span class="text-muted text-sm" style="margin-left:4px;">#{{ $row->id }}</span>
                                            </div>
                                            <div class="cashier-line-desc" title="{{ e(optional($row->billing)->description ?? '') }}">
                                                <span class="badge {{ $ct === 'misc_fee' ? 'blue' : 'purple' }}" style="font-size:0.62rem; text-transform:uppercase; margin-right:4px;">{{ $typeLabel }}</span>
                                                {{ optional($row->billing)->description ?? '—' }}
                                            </div>
                                            <div class="cashier-line-amt">₱ {{ number_format($row->amount, 2) }}</div>
                                            <div class="cashier-line-actions">
                                                @if(!empty($row->manual_receipt_path))
                                                    <a class="btn sm secondary" style="padding:3px 6px; font-size:0.72rem;" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($row->manual_receipt_path) }}" target="_blank" rel="noopener">Receipt</a>
                                                @endif
                                                <form id="{{ $lineVerifyFormId }}" method="post" action="{{ url('/tenant/payments/' . $row->id . '/verify') }}" class="cashier-verify-form" style="display:flex; flex-wrap:wrap; gap:4px; align-items:center;">
                                                    @csrf
                                                    <input type="hidden" name="official_receipt_no" value="">
                                                    <select name="status" class="cashier-verify-status" required>
                                                        <option value="verified">OK</option>
                                                        <option value="rejected">Reject</option>
                                                    </select>
                                                    <input name="remarks" placeholder="Note">
                                                    <button class="btn secondary sm cashier-verify-apply-btn" type="button" style="padding:3px 8px; font-size:0.72rem;"
                                                            onclick="window.cashierVerifyApplyClick && window.cashierVerifyApplyClick(this); event.stopPropagation();">Apply</button>
                                                </form>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr><td colspan="10"><div class="empty-state"><p>No pending payments.</p></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if(($pendingPayments ?? collect()) instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="cashier-pagination">
                {{ $pendingPayments->onEachSide(2)->appends(request()->except('partial'))->links('vendor.pagination.cashier') }}
            </div>
        @endif
    </div>
</div>
