@php
    $clearanceRows = collect();
    if (isset($pendingClearancesForRegistrar)) {
        if (is_object($pendingClearancesForRegistrar) && method_exists($pendingClearancesForRegistrar, 'items')) {
            $clearanceRows = collect($pendingClearancesForRegistrar->items());
        } else {
            $clearanceRows = collect($pendingClearancesForRegistrar);
        }
    }

    // One finance "batch" ≈ same student, semester, finance user, and cleared_at within the same clock minute.
    $clearanceGroupKey = static function ($b): string {
        $sid = (int) ($b->student_user_id ?? 0);
        $sem = $b->semester_id !== null ? (int) $b->semester_id : 0;
        $fin = (int) ($b->cleared_by_finance_user_id ?? 0);
        $cleared = $b->cleared_at;
        $bucket = $cleared !== null
            ? \Illuminate\Support\Carbon::parse($cleared)->format('Y-m-d H:i')
            : 'solo-'.(int) $b->id;

        return $sid.'|'.$sem.'|'.$fin.'|'.$bucket;
    };

    $clearanceGroups = $clearanceRows->groupBy($clearanceGroupKey);
@endphp

<div id="registrar-clearances-card" class="card mb-20">
    <div class="card-header">
        <h2>
            <div class="card-icon amber">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                </svg>
            </div>
            Pending Clearance Approvals
        </h2>
        @php
            $pendingTotal = method_exists($pendingClearancesForRegistrar, 'total')
                ? (int) $pendingClearancesForRegistrar->total()
                : (int) collect($pendingClearancesForRegistrar)->count();
        @endphp
        <span class="badge amber">{{ $pendingTotal }} pending</span>
    </div>

    <div class="enroll-clearance-search-row" style="display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap;">
        <form id="registrar-clearance-search-form" method="get" action="{{ url('/tenant/enrollments') }}" autocomplete="off" style="flex:1;">
            <input
                type="text"
                id="registrar-clearance-search"
                name="registrar_clearance_q"
                value="{{ $registrarClearanceSearch ?? '' }}"
                class="enroll-clearance-search-input"
                placeholder="Search by ID or student name"
            >
            <button type="submit" class="enroll-clearance-search-btn">Search</button>
        </form>
        @if($pendingTotal > 0)
        <form method="post" action="{{ url('/tenant/billing/clearance/bulk-approve-all') }}" style="flex-shrink:0;">
            @csrf
            <button type="submit" class="btn success sm" onclick="return confirm('Approve all {{ $pendingTotal }} pending clearance(s)?')">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-2px; margin-right:4px;">
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
                Approve All ({{ $pendingTotal }})
            </button>
        </form>
        @endif
    </div>

    <style>
        #registrar-clearances-card .registrar-clr-panel-inner {
            padding: 8px 12px 10px 38px;
            background: var(--surface-1, #f8fafc);
            border-top: 1px solid rgba(0,0,0,.06);
        }
        #registrar-clearances-card .registrar-clr-line {
            display: grid;
            grid-template-columns: 4rem 1fr 5.5rem auto;
            gap: 8px 12px;
            align-items: center;
            padding: 6px 0;
            border-bottom: 1px solid rgba(0,0,0,.05);
            font-size: 0.82rem;
        }
        #registrar-clearances-card .registrar-clr-line:last-child { border-bottom: 0; }
        #registrar-clearances-card .registrar-clr-desc {
            color: var(--ink-2);
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        #registrar-clearances-card .registrar-clr-amt {
            font-weight: 600;
            text-align: right;
            white-space: nowrap;
        }
        #registrar-clearances-card .registrar-clr-actions-cell {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            align-items: center;
            justify-content: flex-end;
        }
        #registrar-clearances-card .registrar-clr-summary-cell {
            font-size: 0.82rem;
            min-width: 0;
        }
        #registrar-clearances-card tr.registrar-clr-group-header {
            cursor: pointer;
            background: var(--surface-2, #f0f4f8);
        }
        @media (max-width: 1000px) {
            #registrar-clearances-card .registrar-clr-line {
                grid-template-columns: 3.5rem 1fr;
            }
            #registrar-clearances-card .registrar-clr-amt { text-align: left; grid-column: 2; }
            #registrar-clearances-card .registrar-clr-line form { grid-column: 1 / -1; justify-self: start; }
        }
    </style>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width:28px;" aria-hidden="true"></th>
                    <th>Student</th>
                    <th>Details</th>
                    <th style="width:7rem;">Amount</th>
                    <th style="width:8rem;">Cleared by</th>
                    <th style="width:9rem;">Cleared at</th>
                    <th style="width:12rem; text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @php $gIdx = 0; @endphp
                @forelse($clearanceGroups as $_gKey => $groupBillings)
                    @php
                        $gIdx++;
                        $isSolo = $groupBillings->count() === 1;
                        $first = $groupBillings->first();
                        $totalDue = $groupBillings->sum(fn ($b) => (float) $b->amount_due);
                        $studentName = $first->student?->full_name ?? ('Student #'.$first->student_user_id);
                        $safeNameJs = addslashes($studentName);
                        $clearedBy = $first->clearedByFinance?->full_name ?? ('Finance #'.$first->cleared_by_finance_user_id);
                        $clearedAtFmt = optional($first->cleared_at)->format('M d, Y H:i') ?? '—';
                    @endphp

                    @if($isSolo)
                        @php $billing = $first; @endphp
                        <tr>
                            <td style="color:var(--muted); font-size:0.72rem; text-align:center;">{{ $billing->id }}</td>
                            <td>
                                <div style="font-weight:600;">{{ $studentName }}</div>
                                <span class="badge" style="font-size:0.7rem;">ID: {{ $billing->student_user_id }}</span>
                            </td>
                            <td class="registrar-clr-summary-cell">
                                <span class="text-muted text-sm" title="{{ e($billing->description ?? '') }}">{{ \Illuminate\Support\Str::limit((string) ($billing->description ?? '—'), 64) }}</span>
                            </td>
                            <td style="font-weight:600; white-space:nowrap;">₱ {{ number_format((float) $billing->amount_due, 2) }}</td>
                            <td style="font-size:0.82rem; color:var(--muted);">{{ \Illuminate\Support\Str::limit((string) $clearedBy, 22) }}</td>
                            <td style="font-size:0.82rem; color:var(--muted);">{{ $clearedAtFmt }}</td>
                            <td class="registrar-clr-actions-cell">
                                <form method="post" action="{{ url('/tenant/billing/'.$billing->id.'/clearance/approve') }}" style="display:inline;">
                                    @csrf
                                    <button type="submit" class="btn success sm">Approve</button>
                                </form>
                            </td>
                        </tr>
                    @else
                        <tr class="registrar-clr-group-header"
                            onclick="registrarClearanceToggleGroup({{ $gIdx }})"
                            title="Click to show or hide each billing in this finance batch">
                            <td style="text-align:center;">
                                <svg class="registrar-clr-icon" data-group-idx="{{ $gIdx }}"
                                     width="12" height="12" viewBox="0 0 24 24" fill="none"
                                     stroke="currentColor" stroke-width="2.5"
                                     stroke-linecap="round" stroke-linejoin="round"
                                     style="transition:transform .18s; vertical-align:middle;">
                                    <polyline points="9 18 15 12 9 6"/>
                                </svg>
                            </td>
                            <td>
                                <div style="font-weight:600;">{{ $studentName }}</div>
                                <span class="badge" style="font-size:0.7rem;">ID: {{ $first->student_user_id }}</span>
                                @if($first->semester_id)
                                    <span class="badge" style="font-size:0.68rem; margin-left:4px;">Sem. {{ $first->semester_id }}</span>
                                @endif
                            </td>
                            <td class="registrar-clr-summary-cell">
                                <span class="badge amber" style="font-size:0.68rem;">{{ $groupBillings->count() }} billings</span>
                                <span class="text-muted text-sm">Finance batch · expand for lines</span>
                            </td>
                            <td style="font-weight:700; white-space:nowrap;">₱ {{ number_format($totalDue, 2) }}</td>
                            <td style="font-size:0.82rem; color:var(--muted);">{{ \Illuminate\Support\Str::limit((string) $clearedBy, 22) }}</td>
                            <td style="font-size:0.82rem; color:var(--muted);">{{ $clearedAtFmt }}</td>
                            <td class="registrar-clr-actions-cell" onclick="event.stopPropagation()">
                                <button type="button" class="btn secondary sm" style="padding:4px 8px; font-size:0.75rem;" onclick="registrarClearanceToggleGroup({{ $gIdx }})">Lines</button>
                                <form method="post" action="{{ url('/tenant/billing/clearance/bulk-approve-ids') }}" style="display:inline;">
                                    @csrf
                                    @foreach($groupBillings as $b)
                                        <input type="hidden" name="billing_ids[]" value="{{ $b->id }}">
                                    @endforeach
                                    <button type="submit" class="btn success sm" style="padding:4px 8px; font-size:0.75rem;"
                                            onclick="return confirm('Approve all {{ $groupBillings->count() }} clearance(s) in this batch for {{ $safeNameJs }}?')">
                                        Approve batch
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <tr class="registrar-clr-panel registrar-clr-panel-{{ $gIdx }}" style="display:none;">
                            <td colspan="7" style="padding:0;">
                                <div class="registrar-clr-panel-inner">
                                    @foreach($groupBillings as $billing)
                                        <div class="registrar-clr-line">
                                            <div>
                                                <span class="badge" style="font-size:0.65rem;">#{{ $billing->id }}</span>
                                            </div>
                                            <div class="registrar-clr-desc" title="{{ e($billing->description ?? '') }}">{{ $billing->description ?? '—' }}</div>
                                            <div class="registrar-clr-amt">₱ {{ number_format((float) $billing->amount_due, 2) }}</div>
                                            <div>
                                                <form method="post" action="{{ url('/tenant/billing/'.$billing->id.'/clearance/approve') }}" style="display:inline;">
                                                    @csrf
                                                    <button type="submit" class="btn success sm" style="padding:3px 8px; font-size:0.72rem;">Approve</button>
                                                </form>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty-state" style="padding:24px;">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                                </svg>
                                <p>No pending clearances awaiting approval.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if(method_exists($pendingClearancesForRegistrar, 'hasPages') && $pendingClearancesForRegistrar->hasPages())
        <div class="cashier-pagination">
            {{ $pendingClearancesForRegistrar->onEachSide(2)->appends(request()->except('partial'))->links('vendor.pagination.cashier') }}
        </div>
    @endif
</div>

<script>
(function () {
    function registrarClearanceToggleGroup(idx) {
        var panel = document.querySelector('.registrar-clr-panel-' + idx);
        var icon = document.querySelector('.registrar-clr-icon[data-group-idx="' + idx + '"]');
        if (!panel) {
            return;
        }
        var open = panel.style.display !== 'none' && panel.style.display !== '';
        panel.style.display = open ? 'none' : 'table-row';
        if (icon) {
            icon.style.transform = open ? '' : 'rotate(90deg)';
        }
    }
    window.registrarClearanceToggleGroup = registrarClearanceToggleGroup;
}());
</script>
