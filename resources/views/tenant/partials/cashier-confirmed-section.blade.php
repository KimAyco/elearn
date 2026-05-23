<div style="margin-bottom:18px;">
    <div class="section-divider" style="margin-bottom:12px;">
        <span>Confirmed Payments</span>
        <span class="badge green">{{ ($confirmedPayments ?? collect())->total() }}</span>
    </div>
    <form id="confirmed-toolbar" method="get" action="{{ url('/tenant/cashier') }}" class="cashier-toolbar" style="margin-top:-4px;">
        <div class="form-group">
            <label for="confirmed-search">Search</label>
            <input
                id="confirmed-search"
                name="confirmed_q"
                type="search"
                placeholder="Search billing ID, student, OR, or gateway ref…"
                value="{{ $confirmedSearch ?? '' }}"
            >
        </div>
        <div class="form-group">
            <label for="confirmed-type">Type</label>
            <select id="confirmed-type" name="confirmed_type">
                <option value="all" {{ ($confirmedTypeFilter ?? 'all') === 'all' ? 'selected' : '' }}>All types</option>
                <option value="tuition" {{ ($confirmedTypeFilter ?? 'all') === 'tuition' ? 'selected' : '' }}>Tuition</option>
                <option value="enrollment" {{ ($confirmedTypeFilter ?? 'all') === 'enrollment' ? 'selected' : '' }}>Enrollment</option>
                <option value="other" {{ ($confirmedTypeFilter ?? 'all') === 'other' ? 'selected' : '' }}>Other</option>
            </select>
        </div>
        <div class="form-group">
            <label for="confirmed-sort">Sort</label>
            <select id="confirmed-sort" name="confirmed_sort">
                <option value="latest" {{ ($confirmedSort ?? 'latest') === 'latest' ? 'selected' : '' }}>Latest first</option>
                <option value="oldest" {{ ($confirmedSort ?? 'latest') === 'oldest' ? 'selected' : '' }}>Oldest first</option>
                <option value="amount_high" {{ ($confirmedSort ?? 'latest') === 'amount_high' ? 'selected' : '' }}>Amount: high to low</option>
                <option value="amount_low" {{ ($confirmedSort ?? 'latest') === 'amount_low' ? 'selected' : '' }}>Amount: low to high</option>
            </select>
        </div>
        <div class="form-group cashier-toolbar-actions">
            <button type="submit" class="btn secondary sm cashier-search-btn" aria-label="Search confirmed payments">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                Search
            </button>
        </div>
    </form>

    <style>
        #cashier-confirmed-payments-wrap .cashier-confirmed-ref-cell,
        #cashier-confirmed-payments-wrap .cashier-confirmed-or-cell {
            max-width: 11rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 0.78rem;
        }
        #cashier-confirmed-payments-wrap .cashier-confirmed-ref-cell { color: var(--muted); }
        #cashier-confirmed-payments-wrap .cashier-confirmed-or-cell {
            font-weight: 600;
            color: var(--ink-2);
        }
        #cashier-confirmed-payments-wrap .cashier-confirmed-panel-inner {
            padding: 8px 12px 10px 38px;
            background: var(--surface-1, #f8fafc);
            border-top: 1px solid rgba(0,0,0,.06);
        }
        #cashier-confirmed-payments-wrap .cashier-confirmed-line-row {
            display: grid;
            grid-template-columns: 5.5rem 1fr 5.5rem 6.5rem 5rem 4rem;
            gap: 8px 12px;
            align-items: center;
            padding: 6px 0;
            border-bottom: 1px solid rgba(0,0,0,.05);
            font-size: 0.82rem;
        }
        #cashier-confirmed-payments-wrap .cashier-confirmed-line-row:last-child { border-bottom: 0; }
        #cashier-confirmed-payments-wrap .cashier-confirmed-line-desc {
            color: var(--ink-2);
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        #cashier-confirmed-payments-wrap .cashier-confirmed-line-amt {
            font-weight: 600;
            text-align: right;
            white-space: nowrap;
        }
        #cashier-confirmed-payments-wrap .cashier-confirmed-summary-cell {
            font-size: 0.82rem;
            min-width: 0;
        }
        #cashier-confirmed-payments-wrap .cashier-confirmed-summary-cell .badge { margin: 0 3px 2px 0; vertical-align: middle; }
        #cashier-confirmed-payments-wrap .cashier-confirmed-method-cell { font-size: 0.78rem; line-height: 1.25; }
        @media (max-width: 1100px) {
            #cashier-confirmed-payments-wrap .cashier-confirmed-line-row {
                grid-template-columns: 4rem 1fr;
                grid-template-rows: auto auto auto;
            }
            #cashier-confirmed-payments-wrap .cashier-confirmed-line-amt { text-align: left; grid-column: 2; }
        }
    </style>

    <div id="cashier-confirmed-payments-wrap" class="card" style="padding:0; overflow:hidden;">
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
                        <th style="width:7rem;">Verified</th>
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

                        $makeGroupKey = function ($row) {
                            $ref = trim((string) ($row->reference_no ?? ''));
                            return $ref !== '' ? ($row->student_user_id . '|' . $ref) : ('solo:' . $row->id);
                        };

                        $confirmedPaginator = $confirmedPayments ?? collect();
                        $confirmedItems = $confirmedPaginator instanceof \Illuminate\Contracts\Pagination\Paginator
                            ? $confirmedPaginator->items()
                            : $confirmedPaginator->all();
                        $groups = collect($confirmedItems)->groupBy($makeGroupKey);
                        $gIdx = 0;
                    @endphp

                    @forelse($groups as $gKey => $groupRows)
                        @php
                            $gIdx++;
                            $isSolo = $groupRows->count() === 1;
                            $first = $groupRows->first();
                        @endphp

                        @if($isSolo)
                            @php
                                $row = $first;
                                $isManualReceiptRow = (string) ($row->payment_method ?? '') === 'manual_receipt';
                                $ct = optional($row->billing)->charge_type;
                                $typeLabel = str_replace('_', ' ', $ct === 'misc_fee' ? 'Enrollment' : (string) ($ct ?? ''));
                            @endphp
                            <tr class="{{ $isManualReceiptRow ? 'cashier-row-manual-receipt' : '' }}">
                                <td></td>
                                <td style="color:var(--muted); font-size:0.72rem;">{{ $row->id }}</td>
                                <td style="color:var(--ink-2); font-weight:600; font-size:0.88rem;">{{ $row->student->full_name ?? $row->student_user_id }}</td>
                                <td class="cashier-confirmed-summary-cell">
                                    <span class="badge">#{{ $row->billing_id }}</span>
                                    <span class="badge {{ $ct === 'misc_fee' ? 'blue' : 'purple' }}" style="font-size:0.65rem; text-transform:uppercase;">{{ $typeLabel }}</span>
                                    <span class="text-muted text-sm" title="{{ e(optional($row->billing)->description ?? '') }}">{{ \Illuminate\Support\Str::limit((string) (optional($row->billing)->description ?? '—'), 48) }}</span>
                                </td>
                                <td style="font-weight:600; white-space:nowrap;">₱ {{ number_format($row->amount, 2) }}</td>
                                <td class="cashier-confirmed-method-cell">
                                    <div>{{ strtoupper(str_replace('_', ' ', (string) ($row->payment_method ?? 'online'))) }}</div>
                                    @if(!empty($row->pay_from))
                                        <div class="text-muted text-sm">{{ \Illuminate\Support\Str::limit((string) $row->pay_from, 24) }}</div>
                                    @endif
                                </td>
                                <td class="cashier-confirmed-ref-cell" title="{{ e($row->reference_no ?? '') }}">{{ $truncateRef($row->reference_no ?? null) }}</td>
                                <td class="cashier-confirmed-or-cell">
                                    @php $orNo = trim((string) ($row->official_receipt_no ?? '')); @endphp
                                    @if($orNo !== '')
                                        <span title="{{ e($orNo) }}">{{ $truncateRef($orNo, 12, 6) }}</span>
                                    @else
                                        <span class="text-muted text-sm">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if(!empty($row->manual_receipt_path))
                                        <a class="btn sm secondary" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($row->manual_receipt_path) }}" target="_blank" rel="noopener" onclick="event.stopPropagation()">View</a>
                                    @else
                                        <span class="text-muted text-sm">—</span>
                                    @endif
                                </td>
                                <td style="font-size:0.82rem; color:var(--muted);">{{ optional($row->verified_at)->format('M d, Y') ?? '—' }}</td>
                            </tr>
                        @else
                            @php
                                $totalAmount = $groupRows->sum('amount');
                                $chargeTypes = $groupRows->map(fn ($r) => optional($r->billing)->charge_type)->unique()->filter()->values();
                                $methods = $groupRows->pluck('payment_method')->filter()->unique()->values();
                                $payFroms = $groupRows->pluck('pay_from')->filter()->unique()->values();
                                $receiptRow = $groupRows->first(fn ($r) => !empty($r->manual_receipt_path));
                                $studentName = $first->student->full_name ?? ('User #' . $first->student_user_id);
                                $refFull = (string) ($first->reference_no ?? '');
                                $orFull = trim((string) ($groupRows->pluck('official_receipt_no')->filter()->first() ?? ''));
                                $latestVerified = $groupRows->map(fn ($r) => $r->verified_at)->filter()->max();
                            @endphp
                            <tr class="cashier-confirmed-group-header"
                                data-confirmed-group-idx="{{ $gIdx }}"
                                onclick="cashierConfirmedToggleGroup({{ $gIdx }})"
                                title="Click to show or hide line items for this transaction"
                                style="cursor:pointer; background:var(--surface-2,#f0f4f8);">
                                <td style="text-align:center; width:28px;">
                                    <svg class="cashier-confirmed-group-icon" data-confirmed-group-idx="{{ $gIdx }}"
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
                                <td class="cashier-confirmed-summary-cell">
                                    <span class="badge amber" style="font-size:0.68rem;">{{ $groupRows->count() }} items</span>
                                    @foreach($chargeTypes as $ct)
                                        <span class="badge {{ $ct === 'misc_fee' ? 'blue' : 'purple' }}" style="font-size:0.65rem; text-transform:uppercase;">
                                            {{ str_replace('_', ' ', $ct === 'misc_fee' ? 'Enrollment' : $ct) }}
                                        </span>
                                    @endforeach
                                    <span class="text-muted text-sm">One payment · expand for lines</span>
                                </td>
                                <td style="font-weight:700; white-space:nowrap;">₱ {{ number_format($totalAmount, 2) }}</td>
                                <td class="cashier-confirmed-method-cell">
                                    @foreach($methods as $pm)
                                        <div>{{ strtoupper(str_replace('_', ' ', (string) $pm)) }}</div>
                                    @endforeach
                                    @foreach($payFroms as $pf)
                                        <div class="text-muted text-sm">{{ \Illuminate\Support\Str::limit((string) $pf, 28) }}</div>
                                    @endforeach
                                </td>
                                <td class="cashier-confirmed-ref-cell" title="{{ e($refFull) }}">{{ $truncateRef($refFull ?: null) }}</td>
                                <td class="cashier-confirmed-or-cell">
                                    @if($orFull !== '')
                                        <span title="{{ e($orFull) }}">{{ $truncateRef($orFull, 12, 6) }}</span>
                                    @else
                                        <span class="text-muted text-sm">—</span>
                                    @endif
                                </td>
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
                                <td style="font-size:0.82rem; color:var(--muted); white-space:nowrap;">
                                    @if($latestVerified)
                                        {{ \Illuminate\Support\Carbon::parse($latestVerified)->format('M d, Y') }}
                                    @else
                                        —
                                    @endif
                                    <button type="button" class="btn secondary sm" style="margin-left:6px; padding:2px 8px; font-size:0.72rem;"
                                            onclick="event.stopPropagation(); cashierConfirmedToggleGroup({{ $gIdx }})">Lines</button>
                                </td>
                            </tr>
                            <tr class="cashier-confirmed-group-panel cashier-confirmed-group-panel-{{ $gIdx }}" style="display:none;">
                                <td colspan="10" style="padding:0;">
                                    <div class="cashier-confirmed-panel-inner">
                                        @foreach($groupRows as $row)
                                            @php
                                                $ct = optional($row->billing)->charge_type;
                                                $typeLabel = str_replace('_', ' ', $ct === 'misc_fee' ? 'Enrollment' : (string) ($ct ?? ''));
                                            @endphp
                                            <div class="cashier-confirmed-line-row">
                                                <div>
                                                    <span class="badge" style="font-size:0.65rem;">#{{ $row->billing_id }}</span>
                                                    <span class="text-muted text-sm" style="margin-left:4px;">{{ $row->id }}</span>
                                                </div>
                                                <div class="cashier-confirmed-line-desc" title="{{ e(optional($row->billing)->description ?? '') }}">
                                                    <span class="badge {{ $ct === 'misc_fee' ? 'blue' : 'purple' }}" style="font-size:0.62rem; text-transform:uppercase; margin-right:4px;">{{ $typeLabel }}</span>
                                                    {{ optional($row->billing)->description ?? '—' }}
                                                </div>
                                                <div class="cashier-confirmed-line-amt">₱ {{ number_format($row->amount, 2) }}</div>
                                                <div style="font-size:0.78rem; color:var(--muted);">{{ optional($row->verified_at)->format('M d, Y') ?? '—' }}</div>
                                                <div>
                                                    @php $lineOr = trim((string) ($row->official_receipt_no ?? '')); @endphp
                                                    @if($lineOr !== '')
                                                        <span class="text-sm" style="font-weight:600;" title="{{ e($lineOr) }}">{{ $truncateRef($lineOr, 10, 4) }}</span>
                                                    @else
                                                        <span class="text-muted text-sm">—</span>
                                                    @endif
                                                </div>
                                                <div>
                                                    @if(!empty($row->manual_receipt_path))
                                                        <a class="btn sm secondary" style="padding:3px 6px; font-size:0.72rem;" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($row->manual_receipt_path) }}" target="_blank" rel="noopener">View</a>
                                                    @else
                                                        <span class="text-muted text-sm">—</span>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr><td colspan="10"><div class="empty-state"><p>No confirmed payments.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if(($confirmedPayments ?? collect()) instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="cashier-pagination">
                {{ $confirmedPayments->onEachSide(2)->appends(request()->except('partial'))->links('vendor.pagination.cashier') }}
            </div>
        @endif
    </div>
</div>

<script>
(function () {
    function cashierConfirmedToggleGroup(idx) {
        var wrap = document.getElementById('cashier-confirmed-payments-wrap');
        if (!wrap) {
            return;
        }
        var panel = wrap.querySelector('.cashier-confirmed-group-panel-' + idx);
        var icon = wrap.querySelector('.cashier-confirmed-group-icon[data-confirmed-group-idx="' + idx + '"]');
        if (!panel) {
            return;
        }
        var open = panel.style.display !== 'none' && panel.style.display !== '';
        panel.style.display = open ? 'none' : 'table-row';
        if (icon) {
            icon.style.transform = open ? '' : 'rotate(90deg)';
        }
    }
    window.cashierConfirmedToggleGroup = cashierConfirmedToggleGroup;
}());
</script>
