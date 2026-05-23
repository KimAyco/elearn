{{--
    Prerequisites picker: checkboxes + filter (replaces native multi-select).
    @var string $pickerId  Unique DOM id prefix
    @var iterable $candidates  Subject models (already filtered / sorted by caller)
    @var array<int,int|string> $selectedIds  Subject ids to pre-check
--}}
@php
    $selectedSet = array_fill_keys(array_map('intval', $selectedIds ?? []), true);
@endphp
<div class="subject-prereq-picker" id="{{ $pickerId }}" data-subject-prereq-picker>
    <p class="text-muted subject-prereq-picker__hint">Optional — select subjects that should be completed first.</p>
    <label class="subject-prereq-picker__filter-label" for="{{ $pickerId }}-filter">Filter prerequisites</label>
    <input
        type="search"
        id="{{ $pickerId }}-filter"
        class="subject-prereq-picker__filter"
        autocomplete="off"
        placeholder="Search by code or title…"
        data-subject-prereq-filter
    >
    <div class="subject-prereq-picker__scroll" data-subject-prereq-list role="group" aria-label="Prerequisite subjects">
        @forelse ($candidates as $sub)
            @php
                $sid = (int) $sub->id;
                $searchRaw = strtolower((string) $sub->code.' '.(string) $sub->title);
                $searchAttr = e($searchRaw);
            @endphp
            <label class="subject-prereq-picker__row" data-subject-prereq-row data-search="{{ $searchAttr }}">
                <input type="checkbox" name="prerequisite_subject_ids[]" value="{{ $sid }}" @checked(isset($selectedSet[$sid]))>
                <span class="subject-prereq-picker__row-text"><strong>{{ $sub->code }}</strong> — {{ $sub->title }}</span>
            </label>
        @empty
            <p class="subject-prereq-picker__empty text-muted">No subjects available to select yet.</p>
        @endforelse
    </div>
</div>

@once
    <style>
        .subject-prereq-picker { margin-top: 4px; }
        .subject-prereq-picker__hint { margin: 0 0 10px; font-size: 0.82rem; }
        .subject-prereq-picker__filter-label {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }
        .subject-prereq-picker__filter {
            width: 100%;
            box-sizing: border-box;
            margin-bottom: 10px;
            padding: 10px 12px;
            border-radius: 10px;
            border: 1px solid var(--border, #e2e8f0);
            font-size: 0.9rem;
            background: var(--surface, #fff);
            color: var(--ink, #0f172a);
        }
        .subject-prereq-picker__filter:focus {
            outline: none;
            border-color: var(--admin-primary, var(--accent, #2563eb));
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--admin-primary, var(--accent, #2563eb)) 20%, transparent);
        }
        .subject-prereq-picker__scroll {
            max-height: min(320px, 45vh);
            overflow-y: auto;
            border: 1px solid var(--border, #e2e8f0);
            border-radius: 10px;
            background: var(--surface-2, #f8fafc);
        }
        .subject-prereq-picker__row {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 10px 12px;
            margin: 0;
            cursor: pointer;
            border-bottom: 1px solid var(--border, #e2e8f0);
            font-size: 0.88rem;
            line-height: 1.35;
        }
        .subject-prereq-picker__row:last-child { border-bottom: none; }
        .subject-prereq-picker__row:hover { background: color-mix(in srgb, var(--admin-primary, var(--accent, #2563eb)) 6%, transparent); }
        .subject-prereq-picker__row input[type="checkbox"] {
            margin-top: 3px;
            flex-shrink: 0;
            width: 1.05rem;
            height: 1.05rem;
            cursor: pointer;
        }
        .subject-prereq-picker__row-text { flex: 1; min-width: 0; color: var(--ink, #0f172a); }
        .subject-prereq-picker__row-text strong { font-weight: 700; }
        .subject-prereq-picker__empty { margin: 0; padding: 14px 12px; font-size: 0.88rem; }
    </style>
    <script>
    (function () {
        if (window.__subjectPrereqPickerBound) return;
        window.__subjectPrereqPickerBound = true;
        document.addEventListener('input', function (e) {
            var input = e.target && e.target.closest ? e.target.closest('[data-subject-prereq-filter]') : null;
            if (!input) return;
            var picker = input.closest('[data-subject-prereq-picker]');
            if (!picker) return;
            var q = (input.value || '').toLowerCase().trim();
            picker.querySelectorAll('[data-subject-prereq-row]').forEach(function (row) {
                var hay = (row.getAttribute('data-search') || '');
                row.style.display = (q === '' || hay.indexOf(q) !== -1) ? '' : 'none';
            });
        });
    })();
    </script>
@endonce
