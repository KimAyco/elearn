@if(($forClearance ?? collect())->count() > 0)
    @php
        $clearanceRows = collect($forClearance ?? []);
        $clearanceGroups = $clearanceRows->groupBy(fn ($b) => (int) $b->student_user_id);
        $clIdx = 0;
    @endphp
    <div id="cashier-for-clearance-wrap" style="margin-bottom:18px;">
        <div class="section-divider" style="margin-bottom:12px;">
            <span>Ready for Clearance</span>
            <span class="badge green">{{ $clearanceRows->count() }}</span>
        </div>
        <form method="post" action="{{ url('/tenant/billing/bulk-clearance') }}" style="margin-bottom:8px; display:flex; justify-content:flex-end;">
            @csrf
            <button type="submit" class="btn success sm" onclick="return confirm('Issue clearance for all {{ $clearanceRows->count() }} billing(s)?')">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-2px; margin-right:4px;">
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
                Issue All Clearances ({{ $clearanceRows->count() }})
            </button>
        </form>

        <style>
            #cashier-for-clearance-wrap .cashier-cl-line-row {
                display: grid;
                grid-template-columns: 5rem 1fr 7rem 6rem 1fr;
                gap: 8px 12px;
                align-items: center;
                padding: 6px 0;
                border-bottom: 1px solid rgba(0,0,0,.05);
                font-size: 0.82rem;
            }
            #cashier-for-clearance-wrap .cashier-cl-line-row:last-child { border-bottom: 0; }
            #cashier-for-clearance-wrap .cashier-cl-panel-inner {
                padding: 8px 12px 10px 38px;
                background: var(--surface-1, #f8fafc);
                border-top: 1px solid rgba(0,0,0,.06);
            }
            @media (max-width: 900px) {
                #cashier-for-clearance-wrap .cashier-cl-line-row {
                    grid-template-columns: 1fr;
                    grid-template-rows: auto auto auto auto auto;
                }
            }
        </style>

        <div class="card" style="padding:0; overflow:hidden;">
            <div class="table-wrap" style="margin:0;">
                <table>
                    <thead>
                        <tr>
                            <th style="width:28px;" aria-hidden="true"></th>
                            <th>Applicant / Student</th>
                            <th>Billings</th>
                            <th>Payment</th>
                            <th>Clearance</th>
                            <th style="width:12rem; text-align:right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($clearanceGroups as $studentId => $groupBillings)
                            @php
                                $clIdx++;
                                $isSolo = $groupBillings->count() === 1;
                                $first = $groupBillings->first();
                                $studentName = $first->student->full_name ?? ('User #' . $first->student_user_id);
                                $safeNameJs = addslashes($studentName);
                            @endphp

                            @if($isSolo)
                                @php $row = $first; @endphp
                                <tr>
                                    <td aria-hidden="true"></td>
                                    <td style="font-weight:600; color:var(--ink);">{{ $studentName }}</td>
                                    <td>
                                        <span class="badge">#{{ $row->id }}</span>
                                        <span class="text-muted text-sm" title="{{ e((string) ($row->description ?? '')) }}">{{ \Illuminate\Support\Str::limit((string) ($row->description ?? '—'), 40) }}</span>
                                    </td>
                                    <td><span class="badge">{{ \App\Support\PlatformEnums::billingPaymentStatusLabel((string) $row->payment_status) }}</span></td>
                                    <td><span class="badge">{{ $row->clearance_status }}</span></td>
                                    <td style="text-align:right;">
                                        <form method="post" action="{{ url('/tenant/billing/' . $row->id . '/clearance') }}" style="display:inline;">
                                            @csrf
                                            <button class="btn success sm" type="submit">Issue Clearance</button>
                                        </form>
                                    </td>
                                </tr>
                            @else
                                <tr class="cashier-cl-group-header"
                                    data-cl-group-idx="{{ $clIdx }}"
                                    onclick="cashierForClearanceToggleGroup({{ $clIdx }})"
                                    title="Click to show or hide billings for this student"
                                    style="cursor:pointer; background:var(--surface-2,#f0f4f8);">
                                    <td style="text-align:center; width:28px;">
                                        <svg class="cashier-cl-group-icon" data-cl-group-idx="{{ $clIdx }}"
                                             width="12" height="12" viewBox="0 0 24 24" fill="none"
                                             stroke="currentColor" stroke-width="2.5"
                                             stroke-linecap="round" stroke-linejoin="round"
                                             style="transition:transform .18s; vertical-align:middle;">
                                            <polyline points="9 18 15 12 9 6"/>
                                        </svg>
                                    </td>
                                    <td style="font-weight:600; color:var(--ink);">{{ $studentName }}</td>
                                    <td>
                                        <span class="badge amber" style="font-size:0.68rem;">{{ $groupBillings->count() }} billings</span>
                                        <span class="text-muted text-sm">Same student · expand for lines</span>
                                    </td>
                                    <td><span class="badge">{{ \App\Support\PlatformEnums::billingPaymentStatusLabel('verified') }}</span></td>
                                    <td><span class="badge">not_cleared</span></td>
                                    <td style="text-align:right;" onclick="event.stopPropagation()">
                                        <button type="button" class="btn secondary sm" onclick="cashierForClearanceToggleGroup({{ $clIdx }})">Lines</button>
                                        <form method="post" action="{{ url('/tenant/billing/bulk-clearance-ids') }}" style="display:inline; margin-left:4px;">
                                            @csrf
                                            @foreach($groupBillings as $b)
                                                <input type="hidden" name="billing_ids[]" value="{{ $b->id }}">
                                            @endforeach
                                            <button type="submit" class="btn success sm"
                                                    onclick="return confirm('Issue clearance for all {{ $groupBillings->count() }} billing(s) for {{ $safeNameJs }}?')">
                                                Issue batch
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <tr class="cashier-cl-group-panel cashier-cl-group-panel-{{ $clIdx }}" style="display:none;">
                                    <td colspan="6" style="padding:0;">
                                        <div class="cashier-cl-panel-inner">
                                            @foreach($groupBillings as $row)
                                                <div class="cashier-cl-line-row">
                                                    <div><span class="badge">#{{ $row->id }}</span></div>
                                                    <div class="text-muted" style="min-width:0;">{{ \Illuminate\Support\Str::limit((string) ($row->description ?? '—'), 56) }}</div>
                                                    <div><span class="badge sm">{{ \App\Support\PlatformEnums::billingPaymentStatusLabel((string) $row->payment_status) }}</span></div>
                                                    <div><span class="badge sm">{{ $row->clearance_status }}</span></div>
                                                    <div style="text-align:right;">
                                                        <form method="post" action="{{ url('/tenant/billing/' . $row->id . '/clearance') }}" style="display:inline;">
                                                            @csrf
                                                            <button class="btn success sm" type="submit" style="padding:3px 8px; font-size:0.72rem;">Issue</button>
                                                        </form>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
    (function () {
        function cashierForClearanceToggleGroup(idx) {
            var wrap = document.getElementById('cashier-for-clearance-wrap');
            if (!wrap) {
                return;
            }
            var panel = wrap.querySelector('.cashier-cl-group-panel-' + idx);
            var icon = wrap.querySelector('.cashier-cl-group-icon[data-cl-group-idx="' + idx + '"]');
            if (!panel) {
                return;
            }
            var open = panel.style.display !== 'none' && panel.style.display !== '';
            panel.style.display = open ? 'none' : 'table-row';
            if (icon) {
                icon.style.transform = open ? '' : 'rotate(90deg)';
            }
        }
        window.cashierForClearanceToggleGroup = cashierForClearanceToggleGroup;
    }());
    </script>
@endif
