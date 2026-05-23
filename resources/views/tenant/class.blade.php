@extends('layouts.app')

@section('title', 'Class - School Portal')

@section('content')
@include('tenant.partials.tenant-mock-ui')
<div class="app-shell tenant-ui-mock">
    @include('tenant.partials.sidebar', ['active' => 'class', 'sidebarClass' => 'sidebar--edu-mock'])

    <div class="main-content">
        @include('tenant.partials.mock-topbar')

        <main class="page-body">
            @php
                $classSubjectRows = collect($classSubjectRows ?? []);
            @endphp

            <div class="page-header">
                <div class="breadcrumb">
                    <a href="{{ url('/tenant/dashboard') }}">Dashboard</a>
                    <span class="breadcrumb-sep">&gt;</span>
                    <span>Classes</span>
                </div>
                <h1>Your Classes</h1>
            </div>

            <div class="card mdl-course-overview-card">
                <div class="card-header mdl-course-overview-head">
                    <div class="mdl-overview-head-main">
                        <div>
                            <h2>Current Classes</h2>
                            <p class="mdl-course-overview-sub">
                                Based on your confirmed enrollments this term.
                            </p>
                        </div>
                        <span class="badge blue">{{ $classSubjectRows->count() }} subjects</span>
                    </div>
                    <div class="mdl-overview-controls" role="group" aria-label="Search courses">
                        <div class="mdl-control mdl-control--search">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                            </svg>
                            <input id="mdl-course-search" type="search" placeholder="Search" autocomplete="off">
                        </div>
                    </div>
                </div>

                @if ($classSubjectRows->isEmpty())
                    <div class="empty-state" style="padding:24px;">
                        @if(! empty(trim((string) ($classesEmptyStateTermLabel ?? ''))))
                            <p class="text-muted" style="margin:0 0 12px;">
                                You have no confirmed enrollments for <strong>{{ $classesEmptyStateTermLabel }}</strong> yet. Add subjects for this term under Enrollments; once you are enrolled and fees are cleared where required, your courses will show here.
                            </p>
                        @else
                            <p class="text-muted" style="margin:0 0 12px;">
                                No active classes for the current term yet. Use Enrollments to select subjects for this term; after confirmation and payment where required, your subjects will appear here.
                            </p>
                        @endif
                        <p style="margin:0;">
                            <a href="{{ url('/tenant/enrollments') }}" class="btn primary sm">Go to Enrollments</a>
                        </p>
                    </div>
                @else
                    <p id="mdl-course-filter-empty" class="mdl-course-filter-empty" hidden>No courses match your search.</p>
                    <div class="mdl-course-grid" id="mdl-course-grid">
                        @foreach ($classSubjectRows as $row)
                            @php
                                $courseKey = 'cg' . ($row['class_group_id'] ?? 0) . '-sj' . ($row['subject_id'] ?? 0);
                                $courseUrl = url('/tenant/classes/' . ($row['class_group_id'] ?? 0) . '/' . ($row['subject_id'] ?? 0));
                            @endphp
                            <a
                                href="{{ $courseUrl }}"
                                class="mdl-course-card"
                                data-course-key="{{ $courseKey }}"
                                data-title="{{ strtolower((string) ($row['subject_title'] ?? '')) }}"
                                data-code="{{ strtolower((string) ($row['subject_code'] ?? '')) }}"
                                data-class-label="{{ strtolower((string) ($row['class_label'] ?? '')) }}"
                                data-term="{{ strtolower((string) ($row['term_code'] ?? '')) }}"
                                data-status="in-progress"
                                aria-label="Open {{ $row['subject_code'] }} — {{ $row['subject_title'] }}, {{ $row['class_label'] }}"
                            >
                                <div class="mdl-course-banner" aria-hidden="true"></div>

                                <div class="mdl-course-card-top">
                                    <div class="mdl-course-badge">{{ $row['subject_code'] }}</div>
                                    @if (!empty($row['term_code']))
                                        <div class="mdl-course-term">{{ $row['term_code'] }}</div>
                                    @endif
                                </div>
                                <h3 class="mdl-course-card-title">{{ $row['subject_title'] }}</h3>
                                <div class="mdl-course-card-sub">{{ $row['class_label'] }}</div>
                                <div class="mdl-course-card-meta">
                                    <span class="mdl-tag">In progress</span>
                                    <span class="mdl-tag">{{ (int) ($row['progress_percent'] ?? 0) }}% complete</span>
                                    @if(((int) ($row['recent_updates_count'] ?? 0)) > 0)
                                        <span class="mdl-tag mdl-tag--new">{{ (int) $row['recent_updates_count'] }} new</span>
                                    @endif
                                </div>
                                <div class="mdl-course-progress" aria-label="Course progress">
                                    <div class="mdl-course-progress__bar">
                                        <div class="mdl-course-progress__fill" style="width: {{ max(0, min(100, (int) ($row['progress_percent'] ?? 0))) }}%;"></div>
                                    </div>
                                    <div class="mdl-course-progress__text">{{ $row['progress_text'] ?? 'No quizzes yet' }}</div>
                                </div>
                                <div class="mdl-course-card-foot">
                                    <span class="mdl-course-open">Open course</span>
                                    <span class="mdl-course-open-arrow" aria-hidden="true">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                                    </span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </main>
    </div>
</div>
@endsection

@push('styles')
<style>
    .mdl-course-overview-card {
        border-radius: 16px;
        border: 1px solid color-mix(in srgb, var(--admin-primary, #334155) 12%, #e2e8f0);
        box-shadow: 0 1px 5px rgba(15,23,42,0.05);
    }
    .mdl-course-overview-head {
        align-items: stretch;
        gap: 14px;
        flex-direction: column;
    }
    .mdl-overview-head-main {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        width: 100%;
    }
    .mdl-course-overview-sub {
        margin: 2px 0 0;
        font-size: 0.85rem;
        color: var(--muted);
    }
    .mdl-overview-controls {
        display: flex;
        align-items: center;
        gap: 12px;
        width: 100%;
        flex-wrap: wrap;
    }
    .mdl-control {
        height: 36px;
        border-radius: 10px;
        border: 1px solid #dbe3ee;
        background: #ffffff;
        color: #334155;
        font-size: 0.82rem;
        display: inline-flex;
        align-items: center;
        transition: border-color .16s ease, box-shadow .16s ease, background .16s ease;
    }
    .mdl-control:focus-within,
    .mdl-control:focus {
        border-color: var(--admin-primary, #334155);
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--admin-primary, #334155) 14%, transparent);
        outline: none;
    }
    .mdl-control--search {
        gap: 7px;
        padding: 0 10px;
        min-width: 240px;
        flex: 1 1 340px;
    }
    .mdl-control--search svg { color: #94a3b8; }
    .mdl-control--search input {
        border: none;
        outline: none;
        background: transparent;
        font-size: 0.82rem;
        width: 100%;
        color: #0f172a;
    }

    .mdl-course-grid {
        padding: 14px 16px 18px;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 14px;
    }
    a.mdl-course-card {
        border-radius: 14px;
        border: 1px solid var(--border);
        background: linear-gradient(135deg, #ffffff 0%, #eff6ff 100%);
        padding: 14px;
        box-shadow: 0 1px 3px rgba(15,23,42,0.05);
        transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease;
        position: relative;
        overflow: hidden;
        padding-top: 54px;
        display: flex;
        flex-direction: column;
        gap: 8px;
        text-decoration: none;
        color: inherit;
        box-sizing: border-box;
        cursor: pointer;
    }
    a.mdl-course-card:focus-visible {
        outline: 2px solid color-mix(in srgb, var(--admin-primary, #334155) 65%, #2563eb);
        outline-offset: 2px;
    }
    .mdl-course-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 26px rgba(15,23,42,0.12);
        border-color: #93c5fd;
    }

    .mdl-course-banner {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 42px;
        background: linear-gradient(135deg, #e2e8f0 0%, #dbeafe 100%);
        border-bottom: 1px solid #dbe4ef;
        z-index: 0;
        overflow: hidden;
    }
    .mdl-course-banner::after {
        content: "";
        position: absolute;
        inset: 0;
        background: linear-gradient(180deg, rgba(15,23,42,0.10) 0%, rgba(15,23,42,0.18) 100%);
        opacity: 0;
        transition: opacity .2s ease;
    }
    .mdl-course-card.has-image .mdl-course-banner::after { opacity: 1; }
    .mdl-course-card.has-image .mdl-course-badge,
    .mdl-course-card.has-image .mdl-course-term { position: relative; z-index: 2; }

    .mdl-course-card-top { display:flex; align-items:center; justify-content:space-between; gap:10px; position: relative; z-index: 1; }
    .mdl-course-badge {
        border-radius: 999px;
        border: 1px solid #bfdbfe;
        padding: 3px 10px;
        background: #eff6ff;
        color: #1d4ed8;
        font-weight: 800;
        font-size: 0.78rem;
        letter-spacing: 0.03em;
    }
    .mdl-course-term {
        border-radius: 999px;
        border: 1px solid #e2e8f0;
        padding: 3px 10px;
        background: #f8fafc;
        color: #475569;
        font-weight: 700;
        font-size: 0.78rem;
    }
    .mdl-course-card-title {
        font-weight: 900;
        color: #0f172a;
        line-height: 1.3;
    }
    .mdl-course-card-sub {
        color: #64748b;
        font-size: 0.9rem;
    }
    .mdl-course-card-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 2px;
    }

    .mdl-tag {
        border-radius: 999px;
        border: 1px solid var(--border);
        padding: 2px 8px;
        background: #f1f5f9;
        font-size: 0.75rem;
        color: #475569;
        font-weight: 700;
    }
    .mdl-tag--new {
        border-color: #fbcfe8;
        background: #fdf2f8;
        color: #be185d;
    }
    .mdl-course-progress {
        display: grid;
        gap: 5px;
        margin-top: 2px;
    }
    .mdl-course-progress__bar {
        height: 8px;
        border-radius: 999px;
        background: #e2e8f0;
        overflow: hidden;
    }
    .mdl-course-progress__fill {
        height: 100%;
        border-radius: inherit;
        background: linear-gradient(90deg, #22c55e 0%, #16a34a 100%);
        transition: width .25s ease;
    }
    .mdl-course-progress__text {
        font-size: 0.74rem;
        color: #64748b;
        font-weight: 600;
    }
    .mdl-course-meta-pill {
        display: inline-flex;
        align-items: center;
        border-radius: 999px;
        border: 1px solid #bbf7d0;
        background: #dcfce7;
        color: #15803d;
        font-size: 0.7rem;
        font-weight: 700;
        padding: 2px 8px;
    }
    .mdl-course-meta-text {
        font-size: 0.76rem;
        color: #64748b;
    }
    .mdl-course-card-foot {
        margin-top: 6px;
        display:flex;
        align-items:center;
        justify-content:space-between;
        color: #1d4ed8;
        font-weight: 800;
        font-size: 0.85rem;
        position: relative;
        z-index: 1;
    }
    .mdl-course-open {
        color: #1d4ed8;
        font-weight: 800;
        font-size: 0.84rem;
    }
    .mdl-course-open-arrow {
        width: 22px;
        height: 22px;
        border-radius: 999px;
        color: #1d4ed8;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .mdl-course-card:hover .mdl-course-open-arrow { background: #eff6ff; }

    .mdl-course-filter-empty {
        margin: 0 16px 12px;
        padding: 14px 16px;
        border-radius: 12px;
        border: 1px dashed #cbd5e1;
        background: #f8fafc;
        color: #64748b;
        font-size: 0.9rem;
    }

    @media (max-width: 900px) {
        .mdl-overview-head-main { align-items: center; }
        .mdl-overview-controls { width: 100%; }
        .mdl-control--search { min-width: 200px; flex: 1 1 260px; }
    }
    @media (max-width: 640px) {
        .mdl-overview-head-main {
            flex-direction: column;
            align-items: flex-start;
        }
        .mdl-overview-controls { gap: 8px; align-items: stretch; }
        .mdl-control--search { width: 100%; }
    }
</style>
@endpush

@push('scripts')
<script>
(() => {
    const grid = document.getElementById('mdl-course-grid');
    const filterEmpty = document.getElementById('mdl-course-filter-empty');
    const search = document.getElementById('mdl-course-search');
    if (!grid || !search) return;

    const courseCardCustomizations = @json($courseCardCustomizations ?? new \stdClass());
    const isValidColor = (v) => /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(v) || /^rgb\(\s*(\d{1,3}\s*,){2}\s*\d{1,3}\s*\)$/i.test(v);

    const applyCardTheme = (card, cfg) => {
        const banner = card.querySelector('.mdl-course-banner');
        if (!banner) return;

        const image = (cfg?.image || '').trim();
        const color = (cfg?.color || '').trim();

        if (image) {
            banner.style.background = `linear-gradient(180deg, rgba(15,23,42,0.08), rgba(15,23,42,0.28)), url("${image}") center/cover no-repeat`;
            card.classList.add('has-image');
        } else if (color && isValidColor(color)) {
            banner.style.background = `linear-gradient(135deg, color-mix(in srgb, ${color} 70%, #ffffff), ${color})`;
            card.classList.remove('has-image');
        } else {
            banner.style.background = 'linear-gradient(135deg, #e2e8f0 0%, #dbeafe 100%)';
            card.classList.remove('has-image');
        }
    };

    Array.from(grid.querySelectorAll('.mdl-course-card[data-course-key]')).forEach((card) => {
        const cfg = courseCardCustomizations?.[card.dataset.courseKey] || {};
        applyCardTheme(card, cfg);
    });

    const getCards = () => Array.from(grid.querySelectorAll('.mdl-course-card'));

    const applyFilters = () => {
        const q = search.value.trim().toLowerCase();
        const cards = getCards();

        cards.forEach((card) => {
            const title = card.dataset.title || '';
            const code = card.dataset.code || '';
            const classLabel = card.dataset.classLabel || '';
            const term = card.dataset.term || '';
            const passQ = !q || title.includes(q) || code.includes(q) || classLabel.includes(q) || term.includes(q);
            card.style.display = passQ ? '' : 'none';
        });

        const visible = cards.filter((card) => card.style.display !== 'none');
        visible.sort((a, b) => {
            const ta = (a.dataset.title || '').toLowerCase();
            const tb = (b.dataset.title || '').toLowerCase();
            const ca = (a.dataset.code || '').toLowerCase();
            const cb = (b.dataset.code || '').toLowerCase();
            const c = ta.localeCompare(tb);
            return c !== 0 ? c : ca.localeCompare(cb);
        });
        visible.forEach((el) => grid.appendChild(el));

        if (filterEmpty) {
            filterEmpty.hidden = visible.length > 0;
        }
    };

    search.addEventListener('input', applyFilters);
    search.addEventListener('search', applyFilters);
    applyFilters();
})();
</script>
@endpush

