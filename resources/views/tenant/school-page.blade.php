    @extends('layouts.app')

    @section('title', 'Branding & Public Page - School Portal')

    @push('styles')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css" integrity="sha512-hvNR0F/e2J7zPPfLC1au5t/7vOuRqJ8+4RJRPr4VZT1H0f4ZGW+3EHTBzI3hmU1dXoy6nE0TxAhPMErrnbQ+fg==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    @endpush

    @section('content')
    @include('tenant.partials.tenant-mock-ui')
    <div class="app-shell tenant-ui-mock">
        @include('tenant.partials.sidebar', ['active' => $active ?? 'school-page', 'sidebarClass' => 'sidebar--edu-mock'])

        <div class="main-content">
            @include('tenant.partials.mock-topbar')

            <main class="page-body">
                <div class="school-page-intro school-page-intro--row">
                    <div class="school-page-intro__left">
                        <h1 class="school-page-title">School space</h1>
                        <p class="school-page-sub">Customize how your school appears on the public enrollment page: theme, content, and footer.</p>
                        <p class="school-page-footer-lead">Edit by section below, or click the live preview to change text and images. You can use AI in assisted mode (review then apply) or one-click autosave.</p>
                    </div>
                    <div class="school-page-intro__right">
                        <button type="button" class="btn primary sm school-page-ai-btn" id="open-ai-assistant" style="margin-right: 8px;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 6px;">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            </svg>
                            AI Page Builder
                        </button>
                        <button type="button" class="btn secondary sm school-page-preview-btn" id="open-public-preview">
                            Preview
                        </button>
                    </div>
                </div>

                @php
                    $profile = $school->profile;
                    $existingFooterLinks = ($profile && is_array($profile->footer_quick_links)) ? $profile->footer_quick_links : [];
                    if (old('footer_link_labels') !== null || old('footer_link_urls') !== null) {
                        $lbls = array_pad((array) old('footer_link_labels', []), 8, '');
                        $urls = array_pad((array) old('footer_link_urls', []), 8, '');
                        $footerLinkRows = [];
                        for ($i = 0; $i < 8; $i++) {
                            $footerLinkRows[] = ['label' => (string) ($lbls[$i] ?? ''), 'url' => (string) ($urls[$i] ?? '')];
                        }
                    } else {
                        $footerLinkRows = [];
                        for ($i = 0; $i < 8; $i++) {
                            $footerLinkRows[] = [
                                'label' => (string) ($existingFooterLinks[$i]['label'] ?? ''),
                                'url' => (string) ($existingFooterLinks[$i]['url'] ?? ''),
                            ];
                        }
                    }
                @endphp

                <section class="school-page-preview-shell">
                    <div class="school-page-preview-header">
                        <div>
                            <span class="school-page-preview-label">Live public page preview</span>
                            <span class="school-page-preview-hint">Click any area to edit text or images.</span>
                        </div>
                        <div class="school-page-theme-picker">
                            <label for="theme-picker">Theme</label>
                            @php
                                $currentTheme = old('theme', $school->theme ?? '');
                            @endphp
                            <select id="theme-picker" class="input">
                                <option value="">Default</option>
                                <option value="blue" {{ $currentTheme === 'blue' ? 'selected' : '' }}>Blue</option>
                                <option value="green" {{ $currentTheme === 'green' ? 'selected' : '' }}>Green</option>
                                <option value="indigo" {{ $currentTheme === 'indigo' ? 'selected' : '' }}>Indigo</option>
                                <option value="slate" {{ $currentTheme === 'slate' ? 'selected' : '' }}>Slate</option>
                                <option value="teal" {{ $currentTheme === 'teal' ? 'selected' : '' }}>Teal</option>
                                <option value="amber" {{ $currentTheme === 'amber' ? 'selected' : '' }}>Amber</option>
                                <option value="rose" {{ $currentTheme === 'rose' ? 'selected' : '' }}>Rose</option>
                                <option value="purple" {{ $currentTheme === 'purple' ? 'selected' : '' }}>Purple</option>
                                <option value="emerald" {{ $currentTheme === 'emerald' ? 'selected' : '' }}>Emerald</option>
                                <option value="sky" {{ $currentTheme === 'sky' ? 'selected' : '' }}>Sky</option>
                            </select>
                        </div>
                    </div>
                    <div class="school-detail-card school-preview-card school-theme-{{ $school->theme ?? 'blue' }}">
                        <div
                            class="school-cover"
                            id="preview-cover"
                            aria-hidden="true"
                            @if($school->cover_image_url)
                                style="background-image: linear-gradient(120deg, rgba(15,23,42,0.15), rgba(37,99,235,0.35)), url('{{ $school->cover_image_url }}');"
                            @endif
                        ></div>

                        <header class="school-detail-header">
                            <div class="school-avatar" id="preview-logo">
                                @if ($school->logo_url)
                                    <img src="{{ $school->logo_url }}" alt="" width="112" height="112" class="school-avatar-img" id="preview-logo-img" onerror="this.style.display='none';var initial=document.getElementById('preview-logo-initial');if(initial){initial.style.display='';}">
                                @else
                                    <span class="school-avatar-initial" id="preview-logo-initial">
                                        {{ strtoupper(mb_substr($school->name, 0, 1)) }}
                                    </span>
                                @endif
                                <span class="school-avatar-plus" aria-hidden="true">+</span>
                            </div>
                            <div class="school-heading">
                                <div class="school-heading-top">
                                    <h1 id="preview-name" contenteditable="true">{{ old('name', $school->name) }}</h1>
                                    <span class="school-code-pill">{{ $school->school_code }}</span>
                                </div>
                                <p class="school-location" id="preview-location" contenteditable="true">{{ $school->short_description ?: 'School short description / location' }}</p>
                            </div>
                            <div class="school-header-actions">
                                <button type="button" class="btn primary lg" disabled>Enroll now</button>
                                <button type="button" class="btn secondary lg" disabled>Sign in</button>
                            </div>
                        </header>

                        <div class="school-detail-body">
                            <div class="school-detail-main">
                                <h2>Welcome to {{ $school->name }}</h2>
                                @if ($profile && $profile->intro)
                                    <p class="school-intro" id="preview-intro" contenteditable="true">{{ $profile->intro }}</p>
                                @else
                                    <p class="school-intro" id="preview-intro" contenteditable="true">
                                        A <span class="school-highlight">student‑centered</span> institution offering
                                        <span class="school-highlight">industry‑aligned programs</span>, supportive faculty, and a
                                        modern digital campus powered by EduPlatform.
                                    </p>
                                @endif

                                <div class="school-tags">
                                    <span class="school-tag primary" id="preview-tag-primary" contenteditable="true">
                                        {{ $profile && $profile->tag_primary ? $profile->tag_primary : 'Primary tag' }}
                                    </span>
                                    <span class="school-tag neutral" id="preview-tag-neutral" contenteditable="true">
                                        {{ $profile && $profile->tag_neutral ? $profile->tag_neutral : 'Secondary tag' }}
                                    </span>
                                    <span class="school-tag accent" id="preview-tag-accent" contenteditable="true">
                                        {{ $profile && $profile->tag_accent ? $profile->tag_accent : 'Accent tag' }}
                                    </span>
                                </div>

                                @php
                                    $facts = [
                                        [
                                            'label' => $profile->fact1_label ?? null,
                                            'value' => $profile->fact1_value ?? null,
                                            'caption' => $profile->fact1_caption ?? null,
                                            'fallback_label' => 'Label 1',
                                            'fallback_value' => 'Val 1',
                                            'fallback_caption' => 'Cap 1',
                                            'prefix' => 'fact1',
                                        ],
                                        [
                                            'label' => $profile->fact2_label ?? null,
                                            'value' => $profile->fact2_value ?? null,
                                            'caption' => $profile->fact2_caption ?? null,
                                            'fallback_label' => 'Label 2',
                                            'fallback_value' => 'Val 2',
                                            'fallback_caption' => 'Cap 2',
                                            'prefix' => 'fact2',
                                        ],
                                        [
                                            'label' => $profile->fact3_label ?? null,
                                            'value' => $profile->fact3_value ?? null,
                                            'caption' => $profile->fact3_caption ?? null,
                                            'fallback_label' => 'Label 3',
                                            'fallback_value' => 'Val 3',
                                            'fallback_caption' => 'Cap 3',
                                            'prefix' => 'fact3',
                                        ],
                                    ];
                                @endphp
                                <div class="school-facts-grid">
                                    @foreach ($facts as $fact)
                                        <div class="school-fact" id="preview-{{ $fact['prefix'] }}">
                                            <div class="fact-label" id="preview-{{ $fact['prefix'] }}-label" contenteditable="true">
                                                {{ $fact['label'] ?: $fact['fallback_label'] }}
                                            </div>
                                            <div class="fact-value" id="preview-{{ $fact['prefix'] }}-value" contenteditable="true">
                                                {{ $fact['value'] ?: $fact['fallback_value'] }}
                                            </div>
                                            <div class="fact-caption" id="preview-{{ $fact['prefix'] }}-caption" contenteditable="true">
                                                {{ $fact['caption'] ?: $fact['fallback_caption'] }}
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="school-section" id="preview-campus">
                                    <h3 id="preview-campus-title" contenteditable="true">{{ $profile && $profile->campus_title ? $profile->campus_title : 'Campus life & student support' }}</h3>
                                    <ul class="school-bullets">
                                        @php
                                            $bullets = [
                                                $profile->campus_bullet1 ?? null,
                                                $profile->campus_bullet2 ?? null,
                                                $profile->campus_bullet3 ?? null,
                                                $profile->campus_bullet4 ?? null,
                                            ];
                                            $hasBullets = collect($bullets)->filter()->isNotEmpty();
                                        @endphp
                                        @if ($hasBullets)
                                            @foreach ($bullets as $idx => $bullet)
                                                @if ($bullet)
                                                    <li id="preview-campus-bullet-{{ $idx + 1 }}" contenteditable="true">{{ $bullet }}</li>
                                                @endif
                                            @endforeach
                                        @else
                                            <li id="preview-campus-bullet-1" contenteditable="true">Modern smart classrooms, laboratories, and learning resource centers.</li>
                                            <li id="preview-campus-bullet-2" contenteditable="true">Active student organizations, athletics, and cultural affairs office.</li>
                                            <li id="preview-campus-bullet-3" contenteditable="true">Scholarship and financial assistance programs for qualified students.</li>
                                            <li id="preview-campus-bullet-4" contenteditable="true">Career & placement services to support internships and graduate employability.</li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <nav class="school-page-sections-nav" aria-label="School page editor sections">
                    <a href="#school-page-identity">School identity</a>
                    <a href="#school-page-theme">Theme</a>
                    <a href="#school-page-content">Public content</a>
                    <a href="#school-page-footer-settings">Footer</a>
                </nav>

                @if (session('status'))
                    <div class="alert success" style="margin-bottom:1rem;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                        </svg>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert error" style="margin-bottom:1rem;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form action="{{ url('/tenant/school-page') }}" method="post" enctype="multipart/form-data" class="school-page-form">
                    @csrf

                    {{-- Logo & cover: edited via live preview (click avatar or banner) --}}
                    <input type="file" name="logo" id="logo" accept="image/*" class="school-logo-picker__input" data-crop="logo" tabindex="-1">
                    <input type="hidden" name="logo_data" id="logo_data" value="">
                    <input type="file" name="cover" id="cover" accept="image/*" class="school-logo-picker__input" data-crop="cover" tabindex="-1">
                    <input type="hidden" name="cover_data" id="cover_data" value="">

                    <div class="school-page-card" id="school-page-identity">
                        <h2 class="school-page-card-title">Basic info</h2>
                        <div class="form-group">
                            <label for="name">School name</label>
                            <input type="text" id="name" name="name" value="{{ old('name', $school->name) }}" maxlength="150" class="input">
                        </div>
                        <div class="form-group">
                            <label for="short_description">Short description / location</label>
                            <input type="text" id="short_description" name="short_description" value="{{ old('short_description', $school->short_description) }}" maxlength="255" class="input">
                        </div>
                    </div>

                    <div class="school-page-card" id="school-page-theme">
                        <h2 class="school-page-card-title">Color theme</h2>
                        <p class="school-page-card-hint">Applies to buttons and accents on the public school page.</p>
                        <div class="form-group">
                            <label for="theme">Theme</label>
                            <select id="theme" name="theme" class="input" style="max-width:200px;">
                                <option value="">Default</option>
                                <option value="blue" {{ old('theme', $school->theme) === 'blue' ? 'selected' : '' }}>Blue</option>
                                <option value="green" {{ old('theme', $school->theme) === 'green' ? 'selected' : '' }}>Green</option>
                                <option value="indigo" {{ old('theme', $school->theme) === 'indigo' ? 'selected' : '' }}>Indigo</option>
                                <option value="slate" {{ old('theme', $school->theme) === 'slate' ? 'selected' : '' }}>Slate</option>
                                <option value="teal" {{ old('theme', $school->theme) === 'teal' ? 'selected' : '' }}>Teal</option>
                                <option value="amber" {{ old('theme', $school->theme) === 'amber' ? 'selected' : '' }}>Amber</option>
                                <option value="rose" {{ old('theme', $school->theme) === 'rose' ? 'selected' : '' }}>Rose</option>
                                <option value="purple" {{ old('theme', $school->theme) === 'purple' ? 'selected' : '' }}>Purple</option>
                                <option value="emerald" {{ old('theme', $school->theme) === 'emerald' ? 'selected' : '' }}>Emerald</option>
                                <option value="sky" {{ old('theme', $school->theme) === 'sky' ? 'selected' : '' }}>Sky</option>
                            </select>
                        </div>
                    </div>

                    <div class="school-page-card" id="school-page-content">
                        <h2 class="school-page-card-title">Public page content</h2>
                        <p class="school-page-card-hint">Customize the welcome text, highlight tags, and key facts shown on your public school page.</p>
                        <div class="form-group">
                            <label for="intro">Intro paragraph</label>
                            <textarea id="intro" name="intro" class="input" rows="3" style="resize:vertical;">{{ old('intro', optional($profile)->intro) }}</textarea>
                        </div>
                        <div class="form-group">
                            <label>Highlight tags</label>
                            <div style="display:flex; flex-wrap:wrap; gap:8px;">
                                <input type="text" id="tag_primary" name="tag_primary" class="input" placeholder="Primary tag" style="flex:1; min-width:160px;" value="{{ old('tag_primary', optional($profile)->tag_primary) }}">
                                <input type="text" id="tag_neutral" name="tag_neutral" class="input" placeholder="Secondary tag" style="flex:1; min-width:160px;" value="{{ old('tag_neutral', optional($profile)->tag_neutral) }}">
                                <input type="text" id="tag_accent" name="tag_accent" class="input" placeholder="Accent tag" style="flex:1; min-width:160px;" value="{{ old('tag_accent', optional($profile)->tag_accent) }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Key facts (3 columns)</label>
                            <div class="school-page-facts-grid">
                                <div>
                                    <input type="text" id="fact1_label" name="fact1_label" class="input" placeholder="Fact 1 label" value="{{ old('fact1_label', optional($profile)->fact1_label) }}" style="margin-bottom:6px;">
                                    <input type="text" id="fact1_value" name="fact1_value" class="input" placeholder="Fact 1 value" value="{{ old('fact1_value', optional($profile)->fact1_value) }}" style="margin-bottom:6px;">
                                    <input type="text" id="fact1_caption" name="fact1_caption" class="input" placeholder="Fact 1 caption" value="{{ old('fact1_caption', optional($profile)->fact1_caption) }}">
                                </div>
                                <div>
                                    <input type="text" id="fact2_label" name="fact2_label" class="input" placeholder="Fact 2 label" value="{{ old('fact2_label', optional($profile)->fact2_label) }}" style="margin-bottom:6px;">
                                    <input type="text" id="fact2_value" name="fact2_value" class="input" placeholder="Fact 2 value" value="{{ old('fact2_value', optional($profile)->fact2_value) }}" style="margin-bottom:6px;">
                                    <input type="text" id="fact2_caption" name="fact2_caption" class="input" placeholder="Fact 2 caption" value="{{ old('fact2_caption', optional($profile)->fact2_caption) }}">
                                </div>
                                <div>
                                    <input type="text" id="fact3_label" name="fact3_label" class="input" placeholder="Fact 3 label" value="{{ old('fact3_label', optional($profile)->fact3_label) }}" style="margin-bottom:6px;">
                                    <input type="text" id="fact3_value" name="fact3_value" class="input" placeholder="Fact 3 value" value="{{ old('fact3_value', optional($profile)->fact3_value) }}" style="margin-bottom:6px;">
                                    <input type="text" id="fact3_caption" name="fact3_caption" class="input" placeholder="Fact 3 caption" value="{{ old('fact3_caption', optional($profile)->fact3_caption) }}">
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="campus_title">Campus life section title</label>
                            <input type="text" id="campus_title" name="campus_title" class="input" value="{{ old('campus_title', optional($profile)->campus_title) }}" placeholder="e.g. Campus life & student support">
                        </div>
                        <div class="form-group">
                            <label>Campus life bullets</label>
                            <input type="text" id="campus_bullet1" name="campus_bullet1" class="input" style="margin-bottom:6px;" placeholder="Bullet 1" value="{{ old('campus_bullet1', optional($profile)->campus_bullet1) }}">
                            <input type="text" id="campus_bullet2" name="campus_bullet2" class="input" style="margin-bottom:6px;" placeholder="Bullet 2" value="{{ old('campus_bullet2', optional($profile)->campus_bullet2) }}">
                            <input type="text" id="campus_bullet3" name="campus_bullet3" class="input" style="margin-bottom:6px;" placeholder="Bullet 3" value="{{ old('campus_bullet3', optional($profile)->campus_bullet3) }}">
                            <input type="text" id="campus_bullet4" name="campus_bullet4" class="input" placeholder="Bullet 4" value="{{ old('campus_bullet4', optional($profile)->campus_bullet4) }}">
                        </div>
                    </div>

                    <div id="school-page-footer-settings" class="school-page-card school-page-card--visible">
                        <h2 class="school-page-card-title">Public page footer</h2>
                        <p class="school-page-card-hint">Shown at the bottom of your public school enrollment page. Social links display as icons only; leave a field empty to hide that network. Link and contact colors follow your <strong>Color theme</strong> in the preview header.</p>

                        <div class="school-page-logo-pair">
                            <div class="school-page-logo-pair__col">
                                <h3 class="school-page-card-title school-page-card-title--sub">Footer logo</h3>
                                <p class="school-page-card-hint">Shown only in the public page footer. Click the circle to change. Square (1:1) crop.</p>
                                <div class="school-logo-picker-wrap">
                                    <label for="footer_logo" class="school-logo-picker__trigger" title="Change footer logo">
                                        <span class="school-logo-picker__media">
                                            <span class="school-logo-picker__initial" id="footer-logo-placeholder" style="{{ $school->footer_logo_url ? 'display:none;' : '' }}">{{ strtoupper(mb_substr($school->name, 0, 1)) }}</span>
                                            <img src="{{ $school->footer_logo_url ?? '' }}" alt="" id="footer-logo-preview-img" width="112" height="112" style="border-radius:999px; object-fit:cover; {{ $school->footer_logo_url ? '' : 'display:none;' }}">
                                        </span>
                                        <span class="school-logo-picker__plus" aria-hidden="true">+</span>
                                    </label>
                                    <input type="file" name="footer_logo" id="footer_logo" accept="image/*" class="school-logo-picker__input" data-crop="footer_logo" tabindex="-1">
                                    <input type="hidden" name="footer_logo_data" id="footer_logo_data" value="">
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="footer_title">Footer title (optional)</label>
                            <input type="text" id="footer_title" name="footer_title" class="input" maxlength="255" placeholder="Defaults to school name if empty" value="{{ old('footer_title', optional($profile)->footer_title) }}">
                        </div>
                        <div class="form-group">
                            <label for="footer_description">Short footer description</label>
                            <textarea id="footer_description" name="footer_description" class="input" rows="2" style="resize:vertical;" maxlength="1000" placeholder="One or two lines about your institution">{{ old('footer_description', optional($profile)->footer_description) }}</textarea>
                        </div>
                        <div class="form-group">
                            <label for="footer_address">Address</label>
                            <textarea id="footer_address" name="footer_address" class="input" rows="2" style="resize:vertical;" placeholder="Street, city, region">{{ old('footer_address', optional($profile)->footer_address) }}</textarea>
                        </div>
                        <div class="form-group school-footer-contact-row">
                            <div>
                                <label for="footer_email">Email</label>
                                <input type="email" id="footer_email" name="footer_email" class="input" value="{{ old('footer_email', optional($profile)->footer_email) }}" placeholder="info@school.edu">
                            </div>
                            <div>
                                <label for="footer_phone">Phone</label>
                                <input type="text" id="footer_phone" name="footer_phone" class="input" maxlength="80" value="{{ old('footer_phone', optional($profile)->footer_phone) }}" placeholder="+63 …">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="footer_copyright">Copyright line (optional)</label>
                            <input type="text" id="footer_copyright" name="footer_copyright" class="input" maxlength="500" placeholder="e.g. © {{ date('Y') }} {{ $school->name }}. All rights reserved." value="{{ old('footer_copyright', optional($profile)->footer_copyright) }}">
                        </div>

                        <div class="form-group">
                            <label>Quick links</label>
                            <p class="school-page-card-hint" style="margin-top:0;">Up to 8 links. Use full URLs (https://…).</p>
                            <div class="school-footer-links-editor">
                                @foreach($footerLinkRows as $idx => $row)
                                    <div class="school-footer-links-editor__row">
                                        <input type="text" name="footer_link_labels[]" class="input" placeholder="Label" maxlength="120" value="{{ $row['label'] }}">
                                        <input type="text" name="footer_link_urls[]" class="input" placeholder="https://…" maxlength="500" value="{{ $row['url'] }}">
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Social media (URL only)</label>
                            <p class="school-page-card-hint" style="margin-top:0;">Icons appear on the public page only when a URL is set.</p>
                            <div style="display:grid; gap:10px;">
                                <input type="text" name="footer_social_facebook" class="input" placeholder="Facebook URL" value="{{ old('footer_social_facebook', optional($profile)->footer_social_facebook) }}">
                                <input type="text" name="footer_social_instagram" class="input" placeholder="Instagram URL" value="{{ old('footer_social_instagram', optional($profile)->footer_social_instagram) }}">
                                <input type="text" name="footer_social_x" class="input" placeholder="X (Twitter) URL" value="{{ old('footer_social_x', optional($profile)->footer_social_x) }}">
                                <input type="text" name="footer_social_youtube" class="input" placeholder="YouTube URL" value="{{ old('footer_social_youtube', optional($profile)->footer_social_youtube) }}">
                                <input type="text" name="footer_social_website" class="input" placeholder="Main website URL" value="{{ old('footer_social_website', optional($profile)->footer_social_website) }}">
                            </div>
                        </div>
                    </div>
                </form>

                <div class="card mb-20 appearance-card">
                    <div class="card-header appearance-card__header">
                        <h2>
                            <div class="card-icon purple">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="4" y1="21" x2="4" y2="14"/>
                                    <line x1="4" y1="10" x2="4" y2="3"/>
                                    <line x1="12" y1="21" x2="12" y2="12"/>
                                    <line x1="12" y1="8" x2="12" y2="3"/>
                                    <line x1="20" y1="21" x2="20" y2="16"/>
                                    <line x1="20" y1="12" x2="20" y2="3"/>
                                    <line x1="1" y1="14" x2="7" y2="14"/>
                                    <line x1="9" y1="8" x2="15" y2="8"/>
                                    <line x1="17" y1="16" x2="23" y2="16"/>
                                </svg>
                            </div>
                            Admin dashboard appearance
                        </h2>
                        <span class="badge purple">UI preview only</span>
                    </div>

                    <div class="appearance-card__body">
                        <div class="appearance-layout">
                            <section class="appearance-pane">
                                <h3 class="appearance-section-title">Theme preset</h3>
                                <p class="appearance-section-help">
                                    Choose a starting point for the admin dashboard theme. This does not affect the public school page.
                                </p>

                                <form method="post" action="{{ url('/tenant/settings/appearance') }}" id="appearance-form">
                                    @csrf
                                    <div class="appearance-field-group">
                                        <label for="appearance-theme-preset" class="appearance-label">Preset</label>
                                        <select id="appearance-theme-preset" name="preset" class="input">
                                            @php $preset = $appearance['preset'] ?? 'default'; @endphp
                                            <option value="default" {{ $preset === 'default' ? 'selected' : '' }}>Default</option>
                                            <option value="green" {{ $preset === 'green' ? 'selected' : '' }}>Green</option>
                                            <option value="blue" {{ $preset === 'blue' ? 'selected' : '' }}>Blue</option>
                                            <option value="purple" {{ $preset === 'purple' ? 'selected' : '' }}>Purple</option>
                                            <option value="dark" {{ $preset === 'dark' ? 'selected' : '' }}>Dark</option>
                                        </select>
                                    </div>
                                    <p class="appearance-hint">
                                        Later you will be able to save presets per school. For now this is a visual preview only.
                                    </p>

                                    <hr class="appearance-divider">

                                    <h3 class="appearance-section-title">Custom colors</h3>
                                    <p class="appearance-section-help">
                                        Experiment with primary, sidebar, and accent colors for the admin interface. These controls are decorative only for now.
                                    </p>

                                    <div class="appearance-color-grid">
                                        <div class="appearance-color-row">
                                            <div class="appearance-color-labels">
                                                <span class="appearance-label">Primary color</span>
                                                <span class="appearance-hint">Used for main action buttons and highlights.</span>
                                            </div>
                                            <div class="appearance-color-controls">
                                                <input type="color" class="appearance-color-input" id="primary-color-input" value="{{ $appearance['primary'] ?? '#334155' }}">
                                                <input type="text" class="input appearance-hex-input" id="primary-color-hex" name="primary_color" value="{{ $appearance['primary'] ?? '#334155' }}">
                                                <span class="appearance-rgb" id="primary-color-rgb">RGB 21, 128, 61</span>
                                            </div>
                                        </div>

                                        <div class="appearance-color-row">
                                            <div class="appearance-color-labels">
                                                <span class="appearance-label">Sidebar color</span>
                                                <span class="appearance-hint">Background for the left navigation panel.</span>
                                            </div>
                                            <div class="appearance-color-controls">
                                                <input type="color" class="appearance-color-input" id="sidebar-color-input" value="{{ $appearance['sidebar'] ?? '#f8fafc' }}">
                                                <input type="text" class="input appearance-hex-input" id="sidebar-color-hex" name="sidebar_color" value="{{ $appearance['sidebar'] ?? '#f8fafc' }}">
                                                <span class="appearance-rgb" id="sidebar-color-rgb">RGB 6, 95, 70</span>
                                            </div>
                                        </div>

                                        <div class="appearance-color-row">
                                            <div class="appearance-color-labels">
                                                <span class="appearance-label">Accent color</span>
                                                <span class="appearance-hint">Links, badges, and subtle highlights.</span>
                                            </div>
                                            <div class="appearance-color-controls">
                                                <input type="color" class="appearance-color-input" id="accent-color-input" value="{{ $appearance['accent'] ?? '#475569' }}">
                                                <input type="text" class="input appearance-hex-input" id="accent-color-hex" name="accent_color" value="{{ $appearance['accent'] ?? '#475569' }}">
                                                <span class="appearance-rgb" id="accent-color-rgb">RGB 15, 118, 110</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="appearance-actions">
                                        <button type="submit" class="btn primary">Save all changes</button>
                                        <button type="submit" name="reset_admin_appearance" value="1" class="btn secondary">Reset to default</button>
                                    </div>
                                    <p class="appearance-hint" style="margin-top:10px; margin-bottom:0;">This saves your <strong>public school page</strong> (sections above) and <strong>admin dashboard appearance</strong> together.</p>
                                </form>
                            </section>

                            <aside class="appearance-preview">
                                <h3 class="appearance-section-title">Preview</h3>
                                <p class="appearance-section-help">
                                    A compact preview of how the admin dashboard could look with these settings.
                                </p>

                                <div class="appearance-preview-card">
                                    <div class="appearance-preview-shell">
                                        <div class="appearance-preview-sidebar">
                                            <div class="appearance-preview-logo"></div>
                                            <div class="appearance-preview-nav">
                                                <div class="appearance-preview-nav-item appearance-preview-nav-item--active">Dashboard</div>
                                                <div class="appearance-preview-nav-item">Registrar</div>
                                                <div class="appearance-preview-nav-item">Finance</div>
                                                <div class="appearance-preview-nav-item">Settings</div>
                                            </div>
                                        </div>
                                        <div class="appearance-preview-main">
                                            <div class="appearance-preview-topbar">
                                                <div class="appearance-preview-breadcrumb"></div>
                                                <div class="appearance-preview-avatar"></div>
                                            </div>
                                            <div class="appearance-preview-body">
                                                <div class="appearance-preview-card-row">
                                                    <div class="appearance-preview-card-block"></div>
                                                    <div class="appearance-preview-card-block appearance-preview-card-block--muted"></div>
                                                </div>
                                                <div class="appearance-preview-form">
                                                    <div class="appearance-preview-input"></div>
                                                    <div class="appearance-preview-input appearance-preview-input--focused"></div>
                                                    <div class="appearance-preview-actions">
                                                        <div class="appearance-preview-btn appearance-preview-btn--primary"></div>
                                                        <div class="appearance-preview-btn appearance-preview-btn--ghost"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </aside>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    {{-- Crop modal: logo (square) --}}
    <div id="crop-modal-logo" class="crop-modal" aria-hidden="true">
        <div class="crop-modal-backdrop"></div>
        <div class="crop-modal-box">
            <div class="crop-modal-header">
                <h3>Crop logo to square</h3>
                <button type="button" class="crop-modal-close" data-dismiss="crop-modal-logo" aria-label="Close">&times;</button>
            </div>
            <div class="crop-modal-body">
                <div class="crop-container" style="max-height:70vh;">
                    <img id="crop-img-logo" src="" alt="Crop">
                </div>
            </div>
            <div class="crop-modal-footer">
                <button type="button" class="btn secondary crop-cancel" data-dismiss="crop-modal-logo">Cancel</button>
                <button type="button" class="btn primary crop-apply" data-crop="logo">Apply</button>
            </div>
        </div>
    </div>

    {{-- Crop modal: footer logo (square) --}}
    <div id="crop-modal-footer-logo" class="crop-modal" aria-hidden="true">
        <div class="crop-modal-backdrop"></div>
        <div class="crop-modal-box">
            <div class="crop-modal-header">
                <h3>Crop footer logo to square</h3>
                <button type="button" class="crop-modal-close" data-dismiss="crop-modal-footer-logo" aria-label="Close">&times;</button>
            </div>
            <div class="crop-modal-body">
                <div class="crop-container" style="max-height:70vh;">
                    <img id="crop-img-footer-logo" src="" alt="Crop">
                </div>
            </div>
            <div class="crop-modal-footer">
                <button type="button" class="btn secondary crop-cancel" data-dismiss="crop-modal-footer-logo">Cancel</button>
                <button type="button" class="btn primary crop-apply" data-crop="footer_logo">Apply</button>
            </div>
        </div>
    </div>

    {{-- Crop modal: cover (square) --}}
    <div id="crop-modal-cover" class="crop-modal" aria-hidden="true">
        <div class="crop-modal-backdrop"></div>
        <div class="crop-modal-box">
            <div class="crop-modal-header">
                <h3>Crop cover to square</h3>
                <button type="button" class="crop-modal-close" data-dismiss="crop-modal-cover" aria-label="Close">&times;</button>
            </div>
            <div class="crop-modal-body">
                <div class="crop-container" style="max-height:70vh;">
                    <img id="crop-img-cover" src="" alt="Crop">
                </div>
            </div>
            <div class="crop-modal-footer">
                <button type="button" class="btn secondary crop-cancel" data-dismiss="crop-modal-cover">Cancel</button>
                <button type="button" class="btn primary crop-apply" data-crop="cover">Apply</button>
            </div>
        </div>
    </div>

    {{-- AI Page Builder Assistant Modal --}}
    <div id="ai-assistant-modal" class="ai-modal" aria-hidden="true" aria-label="AI Page Builder" role="dialog">
        <div class="ai-modal__backdrop" data-dismiss="ai-modal"></div>
        <div class="ai-modal__box" role="document">
            <div class="ai-modal__header">
                <div>
                    <h3 class="ai-modal__title">AI Page Builder Assistant</h3>
                    <p class="ai-modal__sub">Let me help you create compelling content for your school page</p>
                </div>
                <button type="button" class="ai-modal__close" data-dismiss="ai-modal" aria-label="Close">&times;</button>
            </div>
            <div class="ai-modal__body">
                <div id="ai-chat-messages" class="ai-chat"></div>
                <div class="ai-mode-controls">
                    <label class="ai-mode-option">
                        <input type="radio" name="ai_apply_mode" value="assisted" checked>
                        <span>Assisted apply</span>
                    </label>
                    <label class="ai-mode-option">
                        <input type="radio" name="ai_apply_mode" value="autosave">
                        <span>One-click autosave</span>
                    </label>
                    <button type="button" id="ai-apply-now" class="btn secondary sm">Apply current suggestion</button>
                </div>
                <div class="ai-chat-input-wrap">
                    <input type="text" id="ai-chat-input" class="ai-chat-input" placeholder="Describe your school or tell me what to update..." disabled>
                    <button type="button" id="ai-chat-send" class="ai-chat-send" disabled>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="22" y1="2" x2="11" y2="13"></line>
                            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Public page preview modal (iframe) --}}
    <div id="public-preview-modal" class="public-preview-modal" aria-hidden="true" aria-label="Public page preview" role="dialog">
        <div class="public-preview-modal__backdrop" data-dismiss="public-preview-modal"></div>
        <div class="public-preview-modal__box" role="document">
            <div class="public-preview-modal__header">
                <div class="public-preview-modal__title">
                    <strong>Public preview</strong>
                    <span class="public-preview-modal__sub">This is what visitors see on your enrollment page.</span>
                </div>
                <div class="public-preview-modal__actions">
                    <button type="button" class="btn secondary sm" data-dismiss="public-preview-modal">Close</button>
                </div>
            </div>
            <div class="public-preview-modal__body">
                <iframe
                    id="public-preview-iframe"
                    title="Public enrollment preview"
                    src=""
                    loading="lazy"
                    referrerpolicy="no-referrer"
                ></iframe>
            </div>
        </div>
    </div>

    <style>
    .school-page-intro { margin-bottom: 1.5rem; }
    .school-page-title { font-size: 1.35rem; font-weight: 700; color: var(--ink); margin-bottom: 0.35rem; }
    .school-page-sub { color: var(--muted); font-size: 0.9rem; }
    .school-page-intro--row { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; }
    .school-page-intro__left { min-width: 0; }
    .school-page-intro__right { flex-shrink: 0; padding-top: 2px; }
    .school-page-preview-btn { white-space: nowrap; }
    @media (max-width: 720px) {
        .school-page-intro--row { flex-direction: column; align-items: stretch; }
        .school-page-intro__right { padding-top: 0; display: flex; justify-content: flex-end; }
    }
    .school-page-preview-shell {
        margin-bottom: 1.5rem;
        border-radius: var(--radius-lg);
        border: 1px solid var(--border);
        background: #f3f4ff;
        box-shadow: var(--shadow-sm);
        padding: 0 0 18px;
    }
    .school-page-preview-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 10px 16px 6px;
    }
    .school-page-preview-label {
        font-size: 0.85rem;
        font-weight: 600;
        color: #111827;
    }
    .school-page-preview-hint {
        font-size: 0.78rem;
        color: #6b7280;
    }
    .school-page-theme-picker {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 0.78rem;
    }
    .school-page-theme-picker label {
        font-weight: 500;
        color: #4b5563;
    }
    .school-page-theme-picker select {
        min-width: 130px;
        font-size: 0.8rem;
        padding-inline: 8px;
    }
    .school-preview-card {
        margin: 0 10px;
    }
    .school-page-form { max-width: none; width: 100%; }
    .school-page-card {
        display: block;
        margin-bottom: 1rem;
        padding: 1.35rem 1.25rem;
        border-radius: var(--radius-lg, 12px);
        border: 1px solid var(--border, rgba(15, 23, 42, 0.12));
        background: #fff;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
    }
    .school-page-card.school-page-card--visible {
        border-color: rgba(22, 163, 74, 0.3);
    }
    .school-page-sections-nav {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin: 0 0 1rem;
    }
    .school-page-sections-nav a {
        text-decoration: none;
        font-size: 0.82rem;
        font-weight: 600;
        color: #166534;
        border-radius: 999px;
        border: 1px solid rgba(22, 163, 74, 0.24);
        background: #ecfdf3;
        padding: 6px 10px;
    }
    .school-page-footer-lead {
        margin: 0.5rem 0 0;
        font-size: 0.88rem;
        color: var(--muted, #64748b);
        line-height: 1.45;
        max-width: 52rem;
    }
    .school-page-footer-lead a {
        color: #15803d;
        font-weight: 600;
        text-decoration: none;
    }
    .school-page-footer-lead a:hover {
        text-decoration: underline;
    }
    .school-page-card-title { font-size: 1rem; font-weight: 600; color: var(--ink); margin-bottom: 0.25rem; }
    .school-page-card-title--sub { font-size: 0.95rem; margin-top: 0.75rem; margin-bottom: 0.2rem; }
    .school-page-logo-pair {
        display: grid;
        grid-template-columns: 1fr;
        gap: 1.5rem 2rem;
        margin-bottom: 0.75rem;
    }
    @media (max-width: 720px) {
        .school-page-logo-pair { grid-template-columns: 1fr; }
    }
    .school-logo-picker-wrap { position: relative; }
    .school-logo-picker__input {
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
    .school-logo-picker__trigger {
        position: relative;
        display: block;
        width: 112px;
        height: 112px;
        border-radius: 50%;
        overflow: visible;
        cursor: pointer;
        border: 2px dashed rgba(15, 23, 42, 0.14);
        background: #f8fafc;
        box-sizing: border-box;
    }
    .school-logo-picker__trigger:hover {
        border-color: rgba(22, 163, 74, 0.45);
    }
    .school-logo-picker__media {
        display: block;
        width: 100%;
        height: 100%;
        position: relative;
        overflow: hidden;
        border-radius: inherit;
    }
    .school-logo-picker__initial {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.25rem;
        font-weight: 800;
        color: #fff;
        background: var(--ink, #0f172a);
    }
    .school-logo-picker__media img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .school-logo-picker__plus {
        position: absolute;
        right: -6px;
        bottom: 10px;
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: rgba(21, 128, 61, 0.92);
        border: 2px solid #ffffff;
        color: #fff;
        font-size: 1.1rem;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 2px 8px rgba(0,0,0,.2);
        pointer-events: none;
    }
    .school-page-card-hint { font-size: 0.8rem; color: var(--muted); margin-bottom: 1rem; }
    .school-page-preview-row { display: flex; align-items: flex-start; gap: 1.5rem; flex-wrap: wrap; }
    .school-page-logo-preview { flex-shrink: 0; }
    .school-page-cover-preview { flex: 0 0 320px; max-width: 100%; }
    .school-page-logo-placeholder {
        width: 112px; height: 112px;
        border-radius: 999px;
        background: var(--ink);
        color: #fff;
        display: flex; align-items: center; justify-content: center;
        font-size: 2.4rem; font-weight: 800;
    }
    .school-page-cover-placeholder {
        width: 320px; height: 320px;
        max-width: 100%;
        background: var(--bg-2);
        border-radius: 8px;
        display: flex; align-items: center; justify-content: center;
        font-size: 0.85rem; color: var(--muted);
    }
    .school-page-upload-actions { flex: 1; min-width: 200px; }
    .school-page-checkbox-label { display: flex; align-items: center; gap: 8px; font-size: 0.9rem; cursor: pointer; }
    .form-group { margin-bottom: 1rem; }
    .form-group label { display: block; font-size: 0.9rem; font-weight: 500; color: var(--ink-2); margin-bottom: 0.35rem; }
    .school-page-actions { margin-top: 1rem; }
    .school-page-facts-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
    .school-footer-links-editor { display: flex; flex-direction: column; gap: 8px; }
    .school-footer-links-editor__row { display: grid; grid-template-columns: 1fr 1.4fr; gap: 8px; align-items: stretch; }
    @media (max-width: 720px) {
        .school-footer-links-editor__row { grid-template-columns: 1fr; }
    }
    .school-footer-contact-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    @media (max-width: 640px) {
        .school-footer-contact-row { grid-template-columns: 1fr; }
    }

    /* Preview hero styles (mirrors public school page) */
    .school-detail-card {
        position: relative;
        background: #ffffff;
        border-radius: 16px;
        border-bottom: 1px solid #e5e7eb;
        box-shadow: 0 10px 30px rgba(15, 23, 42, 0.12);
        padding: 0 0 24px;
        overflow: hidden;
        max-width: 100%;
        margin: 0;
    }
    .school-cover {
        position: relative;
        z-index: 1;
        height: 220px;
        background-image:
            linear-gradient(120deg, rgba(15,23,42,0.15), rgba(37,99,235,0.35)),
            url("https://images.unsplash.com/photo-1541339907198-e08756defe93?auto=format&fit=crop&q=80&w=1600");
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
        overflow: hidden;
    }
    .school-detail-header {
        position: relative;
        z-index: 2;
        display: flex;
        align-items: center;
        gap: 18px;
        padding: 18px 24px 14px;
        border-bottom: 1px solid #e5e7eb;
        margin-bottom: 8px;
        background: #ffffff;
    }
    .school-detail-header .school-heading {
        flex: 1;
        min-width: 0;
    }
    .school-header-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
        margin-left: auto;
    }
    .school-avatar {
        position: relative;
        z-index: 3;
        width: 112px;
        height: 112px;
        border-radius: 999px;
        border: 4px solid #ffffff;
        background: #111827;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-top: -70px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.35);
        flex-shrink: 0;
        cursor: pointer;
    }
    .school-avatar-initial {
        display: inline-block;
        font-size: 2.2rem;
        font-weight: 800;
        color: #ffffff;
    }
    .school-avatar-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 999px;
        display: block;
    }
    .school-avatar-plus {
        position: absolute;
        right: -6px;
        bottom: 10px;
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: rgba(21, 128, 61, 0.92);
        border: 2px solid #ffffff;
        color: #fff;
        font-size: 1.1rem;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 2px 8px rgba(0,0,0,.2);
        pointer-events: none;
    }
    .school-heading-top {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 4px;
    }
    .school-heading h1 {
        margin: 0;
        font-size: 1.1rem;
        font-weight: 800;
        color: #0f172a;
    }
    .school-code-pill {
        display: inline-flex;
        align-items: center;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 0.65rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        background: #eff6ff;
        color: #1d4ed8;
    }
    .school-location {
        margin: 0;
        font-size: 0.84rem;
        color: #6b7280;
    }
    .school-detail-body {
        margin-top: 4px;
        padding: 0 24px;
    }
    .school-detail-main h2 {
        margin: 0 0 4px;
        font-size: 1.1rem;
        font-weight: 700;
        color: #0f172a;
    }
    .school-intro {
        margin: 0 0 10px;
        font-size: 0.9rem;
        color: #4b5563;
        cursor: pointer;
    }
    .school-highlight {
        font-weight: 600;
        color: #111827;
    }
    .school-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 14px;
    }
    .school-tag {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 0.78rem;
        border: 1px solid #e5e7eb;
        background: #f9fafb;
        color: #4b5563;
        cursor: pointer;
    }
    .school-tag.primary {
        border-color: #bfdbfe;
        background: #eff6ff;
        color: #1d4ed8;
    }
    .school-tag.accent {
        border-color: var(--st-primary-soft-border);
        background: var(--st-primary-soft);
        color: var(--st-primary-ink);
    }
    .school-facts-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 14px;
    }
    .school-fact {
        background: #f9fafb;
        border-radius: 12px;
        border: 1px solid #e5e7eb;
        padding: 8px 10px 9px;
        cursor: pointer;
    }
    .fact-label {
        font-size: 0.7rem;
        font-weight: 600;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #9ca3af;
        margin-bottom: 4px;
    }
    .fact-value {
        font-size: 0.95rem;
        font-weight: 700;
        color: #111827;
    }
    .fact-caption {
        font-size: 0.78rem;
        color: #6b7280;
    }
    .school-section h3 {
        margin: 0 0 4px;
        font-size: 0.96rem;
        color: #111827;
        cursor: pointer;
    }
    .school-bullets {
        margin: 0;
        padding-left: 18px;
        font-size: 0.86rem;
        color: #4b5563;
    }
    .school-bullets li {
        margin-bottom: 3px;
        cursor: pointer;
    }

    /* ─────────── Theme palettes (match public school page) ───────────
       Each theme defines a small set of CSS variables consumed by the
       element rules below. Switching the theme class repaints every
       themed element at once. */
    .school-theme-blue    { --st-primary:#2563eb; --st-primary-hover:#1d4ed8; --st-primary-soft:#eff6ff;  --st-primary-soft-border:#bfdbfe; --st-primary-ink:#1d4ed8; --st-header-tint:rgba(37,99,235,0.18);  --st-cover-tint:rgba(37,99,235,0.35); }
    .school-theme-green   { --st-primary:#15803d; --st-primary-hover:#166534; --st-primary-soft:#dcfce7;  --st-primary-soft-border:#86efac; --st-primary-ink:#166534; --st-header-tint:rgba(22,101,52,0.22); --st-cover-tint:rgba(22,101,52,0.35); }
    .school-theme-indigo  { --st-primary:#4f46e5; --st-primary-hover:#4338ca; --st-primary-soft:#eef2ff;  --st-primary-soft-border:#c7d2fe; --st-primary-ink:#4338ca; --st-header-tint:rgba(79,70,229,0.18);  --st-cover-tint:rgba(79,70,229,0.35); }
    .school-theme-slate   { --st-primary:#475569; --st-primary-hover:#334155; --st-primary-soft:#f1f5f9;  --st-primary-soft-border:#cbd5e1; --st-primary-ink:#334155; --st-header-tint:rgba(71,85,105,0.18);  --st-cover-tint:rgba(71,85,105,0.35); }
    .school-theme-teal    { --st-primary:#0f766e; --st-primary-hover:#0d6b63; --st-primary-soft:#ccfbf1;  --st-primary-soft-border:#5eead4; --st-primary-ink:#0f766e; --st-header-tint:rgba(20,184,166,0.22); --st-cover-tint:rgba(20,184,166,0.35); }
    .school-theme-amber   { --st-primary:#d97706; --st-primary-hover:#b45309; --st-primary-soft:#fef3c7;  --st-primary-soft-border:#fcd34d; --st-primary-ink:#92400e; --st-header-tint:rgba(245,158,11,0.22); --st-cover-tint:rgba(245,158,11,0.38); }
    .school-theme-rose    { --st-primary:#e11d48; --st-primary-hover:#be123c; --st-primary-soft:#ffe4e6;  --st-primary-soft-border:#fda4af; --st-primary-ink:#be123c; --st-header-tint:rgba(244,63,94,0.22);  --st-cover-tint:rgba(244,63,94,0.38); }
    .school-theme-purple  { --st-primary:#7c3aed; --st-primary-hover:#6d28d9; --st-primary-soft:#ede9fe;  --st-primary-soft-border:#c4b5fd; --st-primary-ink:#5b21b6; --st-header-tint:rgba(124,58,237,0.20); --st-cover-tint:rgba(124,58,237,0.35); }
    .school-theme-emerald { --st-primary:#059669; --st-primary-hover:#047857; --st-primary-soft:#d1fae5;  --st-primary-soft-border:#6ee7b7; --st-primary-ink:#047857; --st-header-tint:rgba(16,185,129,0.22); --st-cover-tint:rgba(16,185,129,0.35); }
    .school-theme-sky     { --st-primary:#0284c7; --st-primary-hover:#0369a1; --st-primary-soft:#e0f2fe;  --st-primary-soft-border:#7dd3fc; --st-primary-ink:#0369a1; --st-header-tint:rgba(56,189,248,0.22); --st-cover-tint:rgba(56,189,248,0.35); }

    /* Themed element rules. Only kick in when an ancestor carries a
       `school-theme-…` class; otherwise the element falls back to the
       static defaults declared further up. */
    [class*="school-theme-"] .btn.primary              { background: var(--st-primary); }
    [class*="school-theme-"] .btn.primary:hover        { background: var(--st-primary-hover); }
    [class*="school-theme-"] .school-code-pill         { background: var(--st-primary-soft); color: var(--st-primary-ink); }
    [class*="school-theme-"] .school-tag.primary       { background: var(--st-primary-soft); color: var(--st-primary-ink); border-color: var(--st-primary-soft-border); }
    [class*="school-theme-"] .school-detail-header     { background: linear-gradient(180deg, var(--st-header-tint) 0%, #ffffff 70%); }
    [class*="school-theme-"] .school-cover::after      { content:""; position:absolute; inset:0; background: linear-gradient(135deg, rgba(0,0,0,0) 40%, var(--st-cover-tint) 100%); pointer-events:none; }
    [class*="school-theme-"] .school-detail-main h2    { color: var(--st-primary-ink); }
    [class*="school-theme-"] .school-highlight         { color: var(--st-primary); }
    [class*="school-theme-"] .school-section h3        { color: var(--st-primary-ink); }
    [class*="school-theme-"] .school-bullets li::marker{ color: var(--st-primary); }
    [class*="school-theme-"] .school-fact              { border-color: var(--st-primary-soft-border); }
    [class*="school-theme-"] .school-fact .fact-value  { color: var(--st-primary-ink); }
    [class*="school-theme-"] .school-avatar-plus       { background: var(--st-primary); }

    /* "Theme saved" toast shown after auto-save on theme change */
    .school-theme-toast {
        position: fixed;
        bottom: 24px;
        right: 24px;
        background: #0f172a;
        color: #f8fafc;
        padding: 10px 14px;
        border-radius: 10px;
        font-size: 0.85rem;
        font-weight: 600;
        box-shadow: 0 12px 28px rgba(15,23,42,0.28);
        opacity: 0;
        transform: translateY(8px);
        transition: opacity 180ms ease, transform 180ms ease;
        z-index: 10000;
        pointer-events: none;
    }
    .school-theme-toast.is-visible {
        opacity: 1;
        transform: translateY(0);
    }

    /* Crop modals */
    .crop-modal { position: fixed; inset: 0; z-index: 9999; display: flex; align-items: center; justify-content: center; padding: 1rem; }
    .crop-modal[aria-hidden="true"] { display: none; }
    .crop-modal-backdrop { position: absolute; inset: 0; background: rgba(0,0,0,0.5); }
    .crop-modal-box { position: relative; background: var(--surface); border-radius: var(--radius-lg); box-shadow: var(--shadow-lg); max-width: 90vw; max-height: 90vh; display: flex; flex-direction: column; }
    .crop-modal-header { display: flex; align-items: center; justify-content: space-between; padding: 1rem 1.25rem; border-bottom: 1px solid var(--border); }
    .crop-modal-header h3 { margin: 0; font-size: 1rem; font-weight: 600; }
    .crop-modal-close { background: none; border: none; font-size: 1.5rem; line-height: 1; cursor: pointer; color: var(--muted); padding: 0 4px; }
    .crop-modal-body { padding: 1rem; overflow: auto; }
    .crop-container { width: 100%; min-height: 280px; }
    .crop-container img { max-width: 100%; display: block; }
    .crop-modal-footer { display: flex; justify-content: flex-end; gap: 0.75rem; padding: 1rem 1.25rem; border-top: 1px solid var(--border); }

    /* Public preview modal */
    /* AI Assistant Modal */
    .ai-modal { position: fixed; inset: 0; z-index: 9999; display: flex; align-items: center; justify-content: center; padding: 18px; }
    .ai-modal[aria-hidden="true"] { display: none; }
    .ai-modal__backdrop { position: absolute; inset: 0; background: rgba(0,0,0,0.65); }
    .ai-modal__box {
        position: relative;
        width: min(600px, 96vw);
        height: min(720px, 90vh);
        background: #ffffff;
        border-radius: 16px;
        box-shadow: 0 24px 80px rgba(0,0,0,0.40);
        display: flex;
        flex-direction: column;
    }
    .ai-modal__header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 20px;
        border-bottom: 1px solid #e5e7eb;
        flex-shrink: 0;
    }
    .ai-modal__title {
        margin: 0;
        font-size: 1.1rem;
        font-weight: 700;
        color: #0f172a;
    }
    .ai-modal__sub {
        margin: 2px 0 0;
        font-size: 0.82rem;
        color: #64748b;
    }
    .ai-modal__close {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        background: transparent;
        border: none;
        font-size: 1.8rem;
        line-height: 1;
        color: #64748b;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: background 0.15s, color 0.15s;
    }
    .ai-modal__close:hover { background: #f1f5f9; color: #0f172a; }
    .ai-modal__body {
        flex: 1;
        display: flex;
        flex-direction: column;
        min-height: 0;
        padding: 16px;
    }
    .ai-chat {
        flex: 1;
        overflow-y: auto;
        padding: 8px;
        margin-bottom: 12px;
        border-radius: 10px;
        background: #f9fafb;
    }
    .ai-mode-controls {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin: 0 0 10px;
    }
    .ai-mode-option {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.8rem;
        color: #334155;
    }
    .ai-message {
        margin-bottom: 12px;
        display: flex;
        gap: 10px;
        animation: fadeIn 0.3s ease;
    }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
    .ai-message-avatar {
        width: 32px;
        height: 32px;
        border-radius: 999px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.85rem;
    }
    .ai-message--user .ai-message-avatar {
        background: #2563eb;
        color: #fff;
    }
    .ai-message--assistant .ai-message-avatar {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: #fff;
    }
    .ai-message-content {
        flex: 1;
        background: #fff;
        padding: 10px 12px;
        border-radius: 12px;
        font-size: 0.9rem;
        line-height: 1.5;
        color: #1e293b;
        box-shadow: 0 2px 4px rgba(0,0,0,0.04);
    }
    .ai-message--user .ai-message-content {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
    }
    .ai-chat-input-wrap {
        display: flex;
        gap: 8px;
        margin-bottom: 12px;
    }
    .ai-chat-input {
        flex: 1;
        padding: 10px 14px;
        border: 2px solid #cbd5e1;
        border-radius: 10px;
        font-size: 0.9rem;
        transition: border-color 0.15s;
    }
    .ai-chat-input:focus {
        outline: none;
        border-color: #10b981;
    }
    .ai-chat-input:disabled {
        background: #f1f5f9;
        cursor: not-allowed;
    }
    .ai-chat-send {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        border: none;
        color: #fff;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.1s, box-shadow 0.15s;
    }
    .ai-chat-send:hover {
        transform: translateY(-1px);
        box-shadow: 0 8px 16px rgba(16,185,129,0.30);
    }
    .ai-chat-send:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }
    .ai-actions {
        display: flex;
        gap: 8px;
        justify-content: flex-end;
    }
    .ai-loading {
        display: inline-flex;
        gap: 4px;
        padding: 4px 0;
    }
    .ai-loading span {
        width: 6px;
        height: 6px;
        border-radius: 999px;
        background: #10b981;
        animation: bounce 1.4s infinite ease-in-out both;
    }
    .ai-loading span:nth-child(1) { animation-delay: -0.32s; }
    .ai-loading span:nth-child(2) { animation-delay: -0.16s; }
    @keyframes bounce {
        0%, 80%, 100% { transform: scale(0); }
        40% { transform: scale(1); }
    }

    /* Public preview modal */
    .public-preview-modal { position: fixed; inset: 0; z-index: 9998; display: flex; align-items: center; justify-content: center; padding: 18px; }
    .public-preview-modal[aria-hidden="true"] { display: none; }
    .public-preview-modal__backdrop { position: absolute; inset: 0; background: rgba(0,0,0,0.58); }
    .public-preview-modal__box {
        position: relative;
        width: min(1180px, 96vw);
        height: min(86vh, 860px);
        background: #ffffff;
        border-radius: 14px;
        box-shadow: 0 24px 80px rgba(0,0,0,0.35);
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }
    .public-preview-modal__header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 14px;
        border-bottom: 1px solid rgba(15, 23, 42, 0.10);
        background: #f8fafc;
    }
    .public-preview-modal__title { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
    .public-preview-modal__sub { font-size: 0.78rem; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .public-preview-modal__actions { display: flex; gap: 8px; flex-shrink: 0; }
    .public-preview-modal__body { flex: 1; background: #ffffff; }
    .public-preview-modal__body iframe { width: 100%; height: 100%; border: 0; background: #ffffff; }
    @media (max-width: 640px) {
        .public-preview-modal { padding: 10px; }
        .public-preview-modal__box { height: 92vh; width: 98vw; border-radius: 12px; }
        .public-preview-modal__actions .btn { padding-inline: 10px; }
    }

    .appearance-card {
        border-radius: 16px;
        overflow: hidden;
    }
    .appearance-card__header {
        border-bottom: 1px solid var(--border);
    }
    .appearance-card__body {
        padding: 14px 16px 18px;
    }
    .appearance-layout {
        display: grid;
        grid-template-columns: minmax(0, 1.5fr) minmax(0, 1.2fr);
        gap: 20px;
        align-items: flex-start;
    }
    .appearance-pane,
    .appearance-preview {
        min-width: 0;
    }
    .appearance-section-title {
        margin: 0 0 4px;
        font-size: 0.98rem;
        font-weight: 700;
        color: var(--ink);
    }
    .appearance-section-help {
        margin: 0 0 14px;
        font-size: 0.85rem;
        color: var(--muted);
    }
    .appearance-field-group {
        margin-bottom: 16px;
    }
    .appearance-label {
        display: block;
        font-size: 0.84rem;
        font-weight: 600;
        color: var(--ink-2);
        margin-bottom: 6px;
    }
    .appearance-hint {
        margin-top: 4px;
        font-size: 0.8rem;
        color: var(--muted);
    }
    .appearance-divider {
        border: 0;
        border-top: 1px solid var(--border);
        margin: 18px 0 16px;
    }
    .appearance-color-grid {
        display: flex;
        flex-direction: column;
        gap: 14px;
    }
    .appearance-color-row {
        display: flex;
        flex-wrap: wrap;
        gap: 10px 14px;
        align-items: flex-start;
    }
    .appearance-color-labels {
        min-width: 160px;
        max-width: 220px;
    }
    .appearance-color-controls {
        flex: 1;
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: center;
    }
    .appearance-color-input {
        width: 40px;
        height: 32px;
        padding: 0;
        border-radius: 8px;
        border: 1px solid var(--border-2);
        background: transparent;
        cursor: pointer;
    }
    .appearance-hex-input {
        max-width: 120px;
    }
    .appearance-rgb {
        font-size: 0.78rem;
        color: var(--muted);
    }
    .appearance-actions {
        margin-top: 20px;
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }

    .appearance-preview-card {
        border-radius: 14px;
        border: 1px solid var(--border);
        background: var(--dash-surface, #ffffff);
        box-shadow: 0 6px 20px rgba(15, 81, 50, 0.08);
        padding: 10px;
    }
    .appearance-preview-shell {
        display: grid;
        grid-template-columns: 90px minmax(0, 1fr);
        background: #f8fafc;
        border-radius: 10px;
        overflow: hidden;
        border: 1px solid #e2e8f0;
    }
    .appearance-preview-sidebar {
        background: var(--admin-sidebar, #f8fafc);
        border-right: 1px solid rgba(15,23,42,0.08);
        padding: 8px 6px;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .appearance-preview-logo {
        width: 30px;
        height: 30px;
        border-radius: 999px;
        background: rgba(71,85,105,0.14);
        margin-bottom: 4px;
    }
    .appearance-preview-nav {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .appearance-preview-nav-item {
        border-radius: 999px;
        padding: 4px 8px;
        font-size: 0.68rem;
        color: #64748b;
        background: transparent;
    }
    .appearance-preview-nav-item--active {
        background: var(--admin-primary, #334155);
        color: #ffffff;
        font-weight: 600;
    }
    .appearance-preview-main {
        background: #f1f5f9;
        display: flex;
        flex-direction: column;
    }
    .appearance-preview-topbar {
        height: 32px;
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 10px;
    }
    .appearance-preview-breadcrumb {
        width: 80px;
        height: 6px;
        border-radius: 999px;
        background: #cbd5e1;
    }
    .appearance-preview-avatar {
        width: 20px;
        height: 20px;
        border-radius: 999px;
        background: var(--admin-primary, #334155);
    }
    .appearance-preview-body {
        padding: 10px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .appearance-preview-card-row {
        display: grid;
        grid-template-columns: 1.2fr 1fr;
        gap: 8px;
    }
    .appearance-preview-card-block {
        height: 40px;
        border-radius: 10px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
    }
    .appearance-preview-card-block--muted {
        opacity: 0.78;
    }
    .appearance-preview-form {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .appearance-preview-input {
        height: 10px;
        border-radius: 999px;
        background: #e5e7eb;
    }
    .appearance-preview-input--focused {
        background: #ffffff;
        box-shadow: 0 0 0 2px color-mix(in srgb, var(--admin-primary, #334155) 35%, transparent);
    }
    .appearance-preview-actions {
        margin-top: 4px;
        display: flex;
        gap: 6px;
    }
    .appearance-preview-btn {
        height: 16px;
        border-radius: 999px;
        flex: 0 0 72px;
    }
    .appearance-preview-btn--primary {
        background: var(--admin-primary, #334155);
    }
    .appearance-preview-btn--ghost {
        background: transparent;
        border: 1px solid #9ca3af;
    }

    @media (max-width: 960px) {
        .appearance-layout {
            grid-template-columns: minmax(0, 1fr);
        }
        .appearance-preview-card {
            margin-top: 4px;
        }
    }
    </style>

    @push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js" integrity="sha512-9KkIqdfN7fdEYL0E3F2HIZL5OUbIm/E4Uz+gC2EtdHjRTrEzQn5s/zVGOgP5nCVqL9BRZBMi/2wBfU+GCHNmOw==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script>
    (function () {
        var Cropper = window.Cropper;

        /** Resize to max side and encode as JPEG so cover_data matches server regex and stays under POST limits. */
        function compressDataUrlToJpeg(dataUrl, maxSide, quality) {
            return new Promise(function (resolve) {
                if (!dataUrl || String(dataUrl).indexOf('data:image') !== 0) {
                    resolve(dataUrl);
                    return;
                }
                var img = new Image();
                img.onload = function () {
                    try {
                        var w = img.naturalWidth || img.width;
                        var h = img.naturalHeight || img.height;
                        if (!w || !h) {
                            resolve(dataUrl);
                            return;
                        }
                        var scale = Math.min(1, maxSide / Math.max(w, h));
                        var tw = Math.max(1, Math.round(w * scale));
                        var th = Math.max(1, Math.round(h * scale));
                        var c = document.createElement('canvas');
                        c.width = tw;
                        c.height = th;
                        var ctx = c.getContext('2d');
                        if (!ctx) {
                            resolve(dataUrl);
                            return;
                        }
                        ctx.drawImage(img, 0, 0, tw, th);
                        resolve(c.toDataURL('image/jpeg', quality));
                    } catch (e) {
                        resolve(dataUrl);
                    }
                };
                img.onerror = function () {
                    resolve(dataUrl);
                };
                img.src = dataUrl;
            });
        }

        var logoInput = document.getElementById('logo');
        var footerLogoInput = document.getElementById('footer_logo');
        var coverInput = document.getElementById('cover');
        var logoData = document.getElementById('logo_data');
        var footerLogoData = document.getElementById('footer_logo_data');
        var coverData = document.getElementById('cover_data');
        var logoPreview = document.getElementById('logo-preview-img');
        var logoPlaceholder = document.getElementById('logo-placeholder');
        var previewLogoWrap = document.getElementById('preview-logo');
        var previewLogoImg = document.getElementById('preview-logo-img');
        var previewLogoInitial = document.getElementById('preview-logo-initial');
        var footerLogoPreview = document.getElementById('footer-logo-preview-img');
        var footerLogoPlaceholder = document.getElementById('footer-logo-placeholder');
        var coverPreview = document.getElementById('cover-preview-img');
        var coverPlaceholder = document.getElementById('cover-placeholder');

        var logoModal = document.getElementById('crop-modal-logo');
        var footerLogoModal = document.getElementById('crop-modal-footer-logo');
        var coverModal = document.getElementById('crop-modal-cover');
        var cropImgLogo = document.getElementById('crop-img-logo');
        var cropImgFooterLogo = document.getElementById('crop-img-footer-logo');
        var cropImgCover = document.getElementById('crop-img-cover');

        var pendingLogoDataUrl = null;
        var pendingFooterLogoDataUrl = null;
        var pendingCoverDataUrl = null;
        /** Set while cover JPEG compression runs so "Save all changes" waits for #cover_data to be filled. */
        var coverFlushPromise = null;

        function closeCropModal(modalId) {
            var modal = document.getElementById(modalId);
            if (!modal) return;
            modal.setAttribute('aria-hidden', 'true');
            modal.style.display = 'none';
            if (modalId === 'crop-modal-logo') {
                pendingLogoDataUrl = null;
            } else if (modalId === 'crop-modal-footer-logo') {
                pendingFooterLogoDataUrl = null;
            } else if (modalId === 'crop-modal-cover') {
                pendingCoverDataUrl = null;
            }
        }

        if (logoInput) logoInput.addEventListener('change', function () {
            var file = this.files && this.files[0];
            if (!file || !file.type.match(/^image\//)) return;

            // Use lightweight direct file upload for header logo to avoid huge base64 payloads on shared hosting.
            if (logoData) logoData.value = '';
            var objectUrl = URL.createObjectURL(file);
            if (logoPreview) {
                logoPreview.src = objectUrl;
                logoPreview.style.display = '';
            }
            if (logoPlaceholder) logoPlaceholder.style.display = 'none';
            if (previewLogoImg) {
                previewLogoImg.src = objectUrl;
                previewLogoImg.style.display = '';
            } else if (previewLogoWrap) {
                previewLogoImg = document.createElement('img');
                previewLogoImg.id = 'preview-logo-img';
                previewLogoImg.className = 'school-avatar-img';
                previewLogoImg.width = 112;
                previewLogoImg.height = 112;
                previewLogoImg.alt = '';
                previewLogoImg.src = objectUrl;
                previewLogoWrap.insertBefore(previewLogoImg, previewLogoWrap.firstChild);
            }
            if (previewLogoInitial) previewLogoInitial.style.display = 'none';
            var removeLogoCb = document.getElementById('remove_logo');
            if (removeLogoCb) removeLogoCb.checked = false;
        });

        if (footerLogoInput) {
            footerLogoInput.addEventListener('change', function () {
                var file = this.files && this.files[0];
                if (!file || !file.type.match(/^image\//)) return;

                var reader = new FileReader();
                reader.onload = function (e) {
                    pendingFooterLogoDataUrl = e.target.result;
                    if (cropImgFooterLogo) cropImgFooterLogo.src = pendingFooterLogoDataUrl;
                    if (footerLogoModal) {
                        footerLogoModal.setAttribute('aria-hidden', 'false');
                        footerLogoModal.style.display = 'flex';
                    }
                };
                reader.readAsDataURL(file);
                this.value = '';
            });
        }

        if (coverInput) {
            coverInput.addEventListener('change', function () {
                var file = this.files && this.files[0];
                if (!file || !file.type.match(/^image\//)) return;

                var reader = new FileReader();
                reader.onload = function (e) {
                    pendingCoverDataUrl = e.target.result;
                    if (cropImgCover) {
                        cropImgCover.src = pendingCoverDataUrl;
                    }
                    if (coverModal) {
                        coverModal.setAttribute('aria-hidden', 'false');
                        coverModal.style.display = 'flex';
                    }
                };
                reader.readAsDataURL(file);
                this.value = '';
            });
        }

        var schoolPageForm = document.querySelector('.school-page-form');

        document.querySelectorAll('.crop-apply').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var type = this.getAttribute('data-crop');
                if (type === 'logo' && pendingLogoDataUrl) {
                    if (logoData) logoData.value = pendingLogoDataUrl;
                    if (logoPreview) {
                        logoPreview.src = pendingLogoDataUrl;
                        logoPreview.style.display = '';
                    }
                    if (logoPlaceholder) logoPlaceholder.style.display = 'none';
                    if (previewLogoImg) {
                        previewLogoImg.src = pendingLogoDataUrl;
                        previewLogoImg.style.display = '';
                    } else if (previewLogoWrap) {
                        previewLogoImg = document.createElement('img');
                        previewLogoImg.id = 'preview-logo-img';
                        previewLogoImg.className = 'school-avatar-img';
                        previewLogoImg.width = 112;
                        previewLogoImg.height = 112;
                        previewLogoImg.alt = '';
                        previewLogoImg.src = pendingLogoDataUrl;
                        previewLogoWrap.insertBefore(previewLogoImg, previewLogoWrap.firstChild);
                    }
                    if (previewLogoInitial) {
                        previewLogoInitial.style.display = 'none';
                    }
                    closeCropModal('crop-modal-logo');
                } else if (type === 'footer_logo' && pendingFooterLogoDataUrl) {
                    footerLogoData.value = pendingFooterLogoDataUrl;
                    if (footerLogoPreview) {
                        footerLogoPreview.src = pendingFooterLogoDataUrl;
                        footerLogoPreview.style.display = '';
                    }
                    if (footerLogoPlaceholder) footerLogoPlaceholder.style.display = 'none';
                    closeCropModal('crop-modal-footer-logo');
                } else if (type === 'cover' && pendingCoverDataUrl) {
                    var removeCoverCb = document.getElementById('remove_cover');
                    var liveCover = document.getElementById('preview-cover');
                    coverFlushPromise = compressDataUrlToJpeg(pendingCoverDataUrl, 1920, 0.85).then(function (outUrl) {
                        if (coverData) coverData.value = outUrl;
                        if (coverPreview) {
                            coverPreview.src = outUrl;
                            coverPreview.style.display = '';
                        }
                        if (coverPlaceholder) coverPlaceholder.style.display = 'none';
                        if (removeCoverCb) removeCoverCb.checked = false;
                        if (liveCover) {
                            liveCover.style.backgroundImage = "linear-gradient(120deg, rgba(15,23,42,0.15), rgba(37,99,235,0.35)), url('" + outUrl + "')";
                        }
                        closeCropModal('crop-modal-cover');
                    }).finally(function () {
                        coverFlushPromise = null;
                    });
                } else {
                    // Nothing pending; just close the modal
                    closeCropModal(type === 'logo' ? 'crop-modal-logo' : type === 'footer_logo' ? 'crop-modal-footer-logo' : 'crop-modal-cover');
                }

                // Keep changes in the form; user saves all edits explicitly.
            });
        });

        document.querySelectorAll('[data-dismiss]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = this.getAttribute('data-dismiss');
                closeCropModal(id);
            });
        });

        if (logoModal) {
            logoModal.querySelector('.crop-modal-backdrop').addEventListener('click', function () { closeCropModal('crop-modal-logo'); });
        }
        if (footerLogoModal) {
            footerLogoModal.querySelector('.crop-modal-backdrop').addEventListener('click', function () { closeCropModal('crop-modal-footer-logo'); });
        }
        if (coverModal) {
            var coverBackdrop = coverModal.querySelector('.crop-modal-backdrop');
            if (coverBackdrop) {
                coverBackdrop.addEventListener('click', function () { closeCropModal('crop-modal-cover'); });
            }
        }

        var removeCoverEl = document.getElementById('remove_cover');
        if (removeCoverEl) {
            removeCoverEl.addEventListener('change', function () {
                if (this.checked) {
                    if (coverData) coverData.value = '';
                    if (coverPreview) { coverPreview.src = ''; coverPreview.style.display = 'none'; }
                    if (coverPlaceholder) coverPlaceholder.style.display = '';
                    var liveCover = document.getElementById('preview-cover');
                    if (liveCover) { liveCover.style.backgroundImage = ''; }
                }
            });
        }
        var removeLogo = document.getElementById('remove_logo');
        if (removeLogo) {
            removeLogo.addEventListener('change', function () {
                if (this.checked) {
                    if (logoData) logoData.value = '';
                    if (logoPreview) {
                        logoPreview.src = '';
                        logoPreview.style.display = 'none';
                    }
                    if (logoPlaceholder) logoPlaceholder.style.display = '';
                    if (previewLogoImg) {
                        previewLogoImg.src = '';
                        previewLogoImg.style.display = 'none';
                    }
                    if (previewLogoInitial) previewLogoInitial.style.display = '';
                }
            });
        }

        // Preview click-to-edit + sync wiring
        function focusField(id, clickFile) {
            var el = document.getElementById(id);
            if (!el) return;
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            if (clickFile && el.type === 'file') {
                el.click();
            } else {
                el.focus();
            }
        }

        var logoTarget = document.getElementById('preview-logo');
        if (logoTarget && document.getElementById('logo')) {
            logoTarget.addEventListener('click', function () { focusField('logo', true); });
        }

        var coverTarget = document.getElementById('preview-cover');
        if (coverTarget) {
            coverTarget.addEventListener('click', function () { focusField('cover', true); });
        }

        var introTarget = document.getElementById('preview-intro');
        if (introTarget) {
            introTarget.addEventListener('click', function () { focusField('intro'); });
        }

        var tagPrimary = document.getElementById('preview-tag-primary');
        if (tagPrimary) tagPrimary.addEventListener('click', function () { focusField('tag_primary'); });
        var tagNeutral = document.getElementById('preview-tag-neutral');
        if (tagNeutral) tagNeutral.addEventListener('click', function () { focusField('tag_neutral'); });
        var tagAccent = document.getElementById('preview-tag-accent');
        if (tagAccent) tagAccent.addEventListener('click', function () { focusField('tag_accent'); });

        ['fact1', 'fact2', 'fact3'].forEach(function (prefix, idx) {
            var card = document.getElementById('preview-' + prefix);
            if (!card) return;
            card.addEventListener('click', function () {
                var n = idx + 1;
                focusField('fact' + n + '_label');
            });
        });

        var campusTitle = document.querySelector('#preview-campus h3');
        if (campusTitle) {
            campusTitle.addEventListener('click', function () { focusField('campus_title'); });
        }

        [1,2,3,4].forEach(function (n) {
            var li = document.getElementById('preview-campus-bullet-' + n);
            if (!li) return;
            li.addEventListener('click', function () { focusField('campus_bullet' + n); });
        });

        // Keep hidden form fields in sync as user types inline
        var bindings = [
            { previewId: 'preview-name', inputId: 'name' },
            { previewId: 'preview-location', inputId: 'short_description' },
            { previewId: 'preview-intro', inputId: 'intro' },
            { previewId: 'preview-tag-primary', inputId: 'tag_primary' },
            { previewId: 'preview-tag-neutral', inputId: 'tag_neutral' },
            { previewId: 'preview-tag-accent', inputId: 'tag_accent' },
            { previewId: 'preview-fact1-label', inputId: 'fact1_label' },
            { previewId: 'preview-fact1-value', inputId: 'fact1_value' },
            { previewId: 'preview-fact1-caption', inputId: 'fact1_caption' },
            { previewId: 'preview-fact2-label', inputId: 'fact2_label' },
            { previewId: 'preview-fact2-value', inputId: 'fact2_value' },
            { previewId: 'preview-fact2-caption', inputId: 'fact2_caption' },
            { previewId: 'preview-fact3-label', inputId: 'fact3_label' },
            { previewId: 'preview-fact3-value', inputId: 'fact3_value' },
            { previewId: 'preview-fact3-caption', inputId: 'fact3_caption' },
            { previewId: 'preview-campus-title', inputId: 'campus_title' },
            { previewId: 'preview-campus-bullet-1', inputId: 'campus_bullet1' },
            { previewId: 'preview-campus-bullet-2', inputId: 'campus_bullet2' },
            { previewId: 'preview-campus-bullet-3', inputId: 'campus_bullet3' },
            { previewId: 'preview-campus-bullet-4', inputId: 'campus_bullet4' },
        ];

        bindings.forEach(function (map) {
            var previewEl = document.getElementById(map.previewId);
            var inputEl = document.getElementById(map.inputId);
            if (!previewEl || !inputEl) return;
            var sync = function () {
                inputEl.value = previewEl.textContent.trim();
            };
            previewEl.addEventListener('input', sync);
            previewEl.addEventListener('blur', sync);
        });

        // Theme picker -> hidden theme input + preview class
        var themePicker = document.getElementById('theme-picker');
        var hiddenThemeSelect = document.getElementById('theme');
        var previewCard = document.querySelector('.school-preview-card');
        var themeClasses = ['blue','green','indigo','slate','teal','amber','rose','purple','emerald','sky'].map(function(t){ return 'school-theme-' + t; });

        if (themePicker && hiddenThemeSelect && previewCard) {
            themePicker.addEventListener('change', function () {
                var value = this.value || '';
                hiddenThemeSelect.value = value;

                themeClasses.forEach(function (cls) {
                    previewCard.classList.remove(cls);
                });
                if (value) {
                    previewCard.classList.add('school-theme-' + value);
                }

                // Persist to sessionStorage so we can show a confirmation
                // toast after the form submit + reload.
                try { sessionStorage.setItem('schoolPageThemeSaved', value || 'default'); } catch (_) {}

                if (schoolPageForm) {
                    schoolPageForm.submit();
                }
            });
        }

        // Show a small toast after the page reloads if the theme was just saved.
        try {
            var savedTheme = sessionStorage.getItem('schoolPageThemeSaved');
            if (savedTheme) {
                sessionStorage.removeItem('schoolPageThemeSaved');
                var toast = document.createElement('div');
                toast.className = 'school-theme-toast';
                toast.textContent = 'Theme saved: ' + (savedTheme === 'default' ? 'Default' : savedTheme.charAt(0).toUpperCase() + savedTheme.slice(1));
                document.body.appendChild(toast);
                requestAnimationFrame(function () { toast.classList.add('is-visible'); });
                setTimeout(function () {
                    toast.classList.remove('is-visible');
                    setTimeout(function () { toast.remove(); }, 300);
                }, 2200);
            }
        } catch (_) {}

        // Public preview modal (iframe)
        var previewBtn = document.getElementById('open-public-preview');
        var publicPreviewModal = document.getElementById('public-preview-modal');
        var publicPreviewIframe = document.getElementById('public-preview-iframe');
        var publicPreviewUrl = @json(url('/schools/' . $school->school_code . '/enroll'));

        function openPublicPreview() {
            if (!publicPreviewModal) return;
            publicPreviewModal.setAttribute('aria-hidden', 'false');
            publicPreviewModal.style.display = 'flex';
            if (publicPreviewIframe) {
                // Always set src (iframe.src may be non-empty even when attribute is empty)
                publicPreviewIframe.src = publicPreviewUrl + (publicPreviewUrl.indexOf('?') === -1 ? '?' : '&') + '_preview_ts=' + Date.now();
            }
        }

        function closePublicPreview() {
            if (!publicPreviewModal) return;
            publicPreviewModal.setAttribute('aria-hidden', 'true');
            publicPreviewModal.style.display = 'none';
        }

        if (previewBtn) previewBtn.addEventListener('click', openPublicPreview);
        if (publicPreviewModal) {
            publicPreviewModal.querySelectorAll('[data-dismiss=\"public-preview-modal\"]').forEach(function (el) {
                el.addEventListener('click', closePublicPreview);
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && publicPreviewModal.getAttribute('aria-hidden') === 'false') {
                    closePublicPreview();
                }
            });
        }

        var hexToRgb = function (hex) {
            var clean = String(hex || '').replace('#', '');
            if (clean.length !== 6) return null;
            var num = parseInt(clean, 16);
            return { r: (num >> 16) & 255, g: (num >> 8) & 255, b: num & 255 };
        };

        var hexIsLight = function (hex) {
            var h = String(hex || '').replace('#', '');
            if (h.length !== 6) return false;
            var r = parseInt(h.slice(0, 2), 16);
            var g = parseInt(h.slice(2, 4), 16);
            var b = parseInt(h.slice(4, 6), 16);
            return (r * 0.299 + g * 0.587 + b * 0.114) > 160;
        };

        var applyAppearancePreviewColors = function () {
            var primary = document.getElementById('primary-color-hex');
            var sidebar = document.getElementById('sidebar-color-hex');
            var accent = document.getElementById('accent-color-hex');
            var primaryHex = primary ? primary.value : '#334155';
            var sidebarHex = sidebar ? sidebar.value : '#f8fafc';
            var accentHex = accent ? accent.value : '#475569';
            var lightSidebar = hexIsLight(sidebarHex);

            var root = document.querySelector('.tenant-ui-mock');
            if (root) {
                root.style.setProperty('--admin-primary', primaryHex);
                root.style.setProperty('--admin-sidebar', sidebarHex);
                root.style.setProperty('--admin-accent', accentHex);
                root.style.setProperty('--admin-sidebar-text', lightSidebar ? '#1e293b' : 'rgba(255,255,255,0.88)');
                root.style.setProperty('--admin-sidebar-muted', lightSidebar ? '#64748b' : 'rgba(255,255,255,0.50)');
                root.style.setProperty('--admin-sidebar-border', lightSidebar ? 'rgba(15,23,42,0.08)' : 'rgba(255,255,255,0.10)');
                root.style.setProperty('--admin-sidebar-hover-bg', lightSidebar ? 'rgba(15,23,42,0.06)' : 'rgba(255,255,255,0.10)');
                root.style.setProperty('--admin-sidebar-active-bg', lightSidebar ? primaryHex : 'rgba(255,255,255,0.18)');
                root.style.setProperty('--admin-sidebar-active-txt', '#ffffff');
            }

            var previewSidebar = document.querySelector('.appearance-preview-sidebar');
            if (previewSidebar) {
                previewSidebar.style.backgroundColor = sidebarHex;
                previewSidebar.style.borderRight = lightSidebar ? '1px solid rgba(15,23,42,0.10)' : 'none';
            }

            var activeNav = document.querySelector('.appearance-preview-nav-item--active');
            if (activeNav) {
                if (lightSidebar) {
                    activeNav.style.background = primaryHex;
                    activeNav.style.color = '#ffffff';
                } else {
                    activeNav.style.background = 'rgba(255,255,255,0.20)';
                    activeNav.style.color = '#ffffff';
                }
            }

            document.querySelectorAll('.appearance-preview-nav-item:not(.appearance-preview-nav-item--active)').forEach(function (el) {
                el.style.color = lightSidebar ? '#475569' : 'rgba(255,255,255,0.72)';
            });

            var primaryBtn = document.querySelector('.appearance-preview-btn--primary');
            if (primaryBtn) primaryBtn.style.backgroundColor = primaryHex;
            var previewAvatar = document.querySelector('.appearance-preview-avatar');
            if (previewAvatar) previewAvatar.style.backgroundColor = primaryHex;
            var focusedInput = document.querySelector('.appearance-preview-input--focused');
            if (focusedInput) focusedInput.style.boxShadow = '0 0 0 2px ' + accentHex + '55';
        };

        var syncAppearancePair = function (colorInputId, hexInputId, rgbLabelId) {
            var colorEl = document.getElementById(colorInputId);
            var hexEl = document.getElementById(hexInputId);
            var rgbEl = document.getElementById(rgbLabelId);
            if (!colorEl || !hexEl) return;

            var updateRgb = function (hex) {
                if (!rgbEl) return;
                var rgb = hexToRgb(hex);
                if (!rgb) return;
                rgbEl.textContent = 'RGB ' + rgb.r + ', ' + rgb.g + ', ' + rgb.b;
            };

            colorEl.addEventListener('input', function () {
                hexEl.value = colorEl.value;
                updateRgb(colorEl.value);
                applyAppearancePreviewColors();
            });

            hexEl.addEventListener('blur', function () {
                var val = hexEl.value.trim();
                if (!val.startsWith('#')) val = '#' + val;
                if (/^#[0-9A-Fa-f]{6}$/.test(val)) {
                    colorEl.value = val;
                    hexEl.value = val;
                    updateRgb(val);
                    applyAppearancePreviewColors();
                }
            });

            updateRgb(hexEl.value);
        };

        syncAppearancePair('primary-color-input', 'primary-color-hex', 'primary-color-rgb');
        syncAppearancePair('sidebar-color-input', 'sidebar-color-hex', 'sidebar-color-rgb');
        syncAppearancePair('accent-color-input', 'accent-color-hex', 'accent-color-rgb');
        applyAppearancePreviewColors();

        var appearancePreset = document.getElementById('appearance-theme-preset');
        if (appearancePreset) {
            appearancePreset.addEventListener('change', function () {
                var map = {
                    default: { primary: '#334155', sidebar: '#f8fafc', accent: '#475569' },
                    green: { primary: '#16a34a', sidebar: '#065f46', accent: '#22c55e' },
                    blue: { primary: '#2563eb', sidebar: '#1d4ed8', accent: '#0ea5e9' },
                    purple: { primary: '#7c3aed', sidebar: '#4c1d95', accent: '#a855f7' },
                    dark: { primary: '#22c55e', sidebar: '#020617', accent: '#38bdf8' },
                };
                var cfg = map[appearancePreset.value] || map.default;
                var primaryHex = document.getElementById('primary-color-hex');
                var sidebarHex = document.getElementById('sidebar-color-hex');
                var accentHex = document.getElementById('accent-color-hex');
                var primaryColor = document.getElementById('primary-color-input');
                var sidebarColor = document.getElementById('sidebar-color-input');
                var accentColor = document.getElementById('accent-color-input');
                if (primaryHex) primaryHex.value = cfg.primary;
                if (sidebarHex) sidebarHex.value = cfg.sidebar;
                if (accentHex) accentHex.value = cfg.accent;
                if (primaryColor) primaryColor.value = cfg.primary;
                if (sidebarColor) sidebarColor.value = cfg.sidebar;
                if (accentColor) accentColor.value = cfg.accent;
                syncAppearancePair('primary-color-input', 'primary-color-hex', 'primary-color-rgb');
                syncAppearancePair('sidebar-color-input', 'sidebar-color-hex', 'sidebar-color-rgb');
                syncAppearancePair('accent-color-input', 'accent-color-hex', 'accent-color-rgb');
                applyAppearancePreviewColors();
            });
        }

        var appearanceForm = document.getElementById('appearance-form');
        if (appearanceForm && schoolPageForm) {
            appearanceForm.addEventListener('submit', function (e) {
                var sub = e.submitter;
                if (sub && sub.getAttribute('name') === 'reset_admin_appearance') {
                    return;
                }
                e.preventDefault();
                var csrfMeta = document.querySelector('meta[name="csrf-token"]');
                var csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';
                var parseErrorBody = function (r, body) {
                    var parts = [];
                    if (body && typeof body.message === 'string' && body.message) {
                        parts.push(body.message);
                    }
                    if (body && body.errors && typeof body.errors === 'object') {
                        Object.keys(body.errors).forEach(function (k) {
                            var v = body.errors[k];
                            if (Array.isArray(v)) {
                                parts = parts.concat(v);
                            } else if (v) {
                                parts.push(String(v));
                            }
                        });
                    }
                    return parts.join(' ').trim() || ('Request failed (' + r.status + ')');
                };
                var postJson = function (url, fd) {
                    return fetch(url, {
                        method: 'POST',
                        body: fd,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf
                        },
                        credentials: 'same-origin',
                        redirect: 'manual'
                    }).then(function (r) {
                        if (r.type === 'opaqueredirect' || (r.status >= 300 && r.status < 400)) {
                            throw new Error('Session expired or unexpected redirect. Please refresh the page and sign in again.');
                        }
                        var ct = (r.headers.get('Content-Type') || '').toLowerCase();
                        if (ct.indexOf('application/json') === -1) {
                            return r.text().then(function () {
                                if (!r.ok) {
                                    throw new Error('Request failed (' + r.status + ')');
                                }
                                throw new Error('Unexpected response from server (not JSON). Check your URL base path or try again.');
                            });
                        }
                        return r.json().then(function (body) {
                            if (!r.ok) {
                                throw new Error(parseErrorBody(r, body));
                            }
                            return body;
                        });
                    });
                };
                var btn = sub && sub.tagName === 'BUTTON' ? sub : appearanceForm.querySelector('button[type="submit"].btn.primary');
                if (btn) {
                    btn.disabled = true;
                }
                var schoolPageReload = schoolPageForm.getAttribute('action') || '/tenant/school-page';
                Promise.resolve(coverFlushPromise)
                    .then(function () {
                        return postJson(schoolPageForm.getAttribute('action'), new FormData(schoolPageForm));
                    })
                    .then(function () {
                        return postJson(appearanceForm.getAttribute('action'), new FormData(appearanceForm));
                    })
                    .then(function () {
                        window.location.assign(schoolPageReload);
                    })
                    .catch(function (err) {
                        alert(err && err.message ? err.message : 'Save failed.');
                    })
                    .finally(function () {
                        if (btn) btn.disabled = false;
                    });
            });
        }
    })();

    // AI Page Builder Assistant
    (function() {
        var aiModal = document.getElementById('ai-assistant-modal');
        var aiOpenBtn = document.getElementById('open-ai-assistant');
        var aiChatMessages = document.getElementById('ai-chat-messages');
        var aiChatInput = document.getElementById('ai-chat-input');
        var aiChatSend = document.getElementById('ai-chat-send');
        var aiApplyNow = document.getElementById('ai-apply-now');

        var aiGeneratedData = null;
        var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        function selectedAiMode() {
            var checked = document.querySelector('input[name="ai_apply_mode"]:checked');
            return checked ? checked.value : 'assisted';
        }

        function openAiModal() {
            if (!aiModal) return;
            aiModal.setAttribute('aria-hidden', 'false');
            aiChatMessages.innerHTML = '';
            aiGeneratedData = null;
            startAiConversation();
        }

        function closeAiModal() {
            if (!aiModal) return;
            aiModal.setAttribute('aria-hidden', 'true');
        }

        function addMessage(role, content) {
            var msgDiv = document.createElement('div');
            msgDiv.className = 'ai-message ai-message--' + role;
            
            var avatar = document.createElement('div');
            avatar.className = 'ai-message-avatar';
            avatar.textContent = role === 'user' ? 'You' : 'AI';
            
            var contentDiv = document.createElement('div');
            contentDiv.className = 'ai-message-content';
            contentDiv.textContent = content;
            
            msgDiv.appendChild(avatar);
            msgDiv.appendChild(contentDiv);
            aiChatMessages.appendChild(msgDiv);
            aiChatMessages.scrollTop = aiChatMessages.scrollHeight;
        }

        function showLoading() {
            var loadingDiv = document.createElement('div');
            loadingDiv.className = 'ai-message ai-message--assistant';
            loadingDiv.id = 'ai-loading-message';
            
            var avatar = document.createElement('div');
            avatar.className = 'ai-message-avatar';
            avatar.textContent = 'AI';
            
            var contentDiv = document.createElement('div');
            contentDiv.className = 'ai-message-content';
            contentDiv.innerHTML = '<div class="ai-loading"><span></span><span></span><span></span></div>';
            
            loadingDiv.appendChild(avatar);
            loadingDiv.appendChild(contentDiv);
            aiChatMessages.appendChild(loadingDiv);
            aiChatMessages.scrollTop = aiChatMessages.scrollHeight;
        }

        function hideLoading() {
            var loading = document.getElementById('ai-loading-message');
            if (loading) loading.remove();
        }

        function startAiConversation() {
            showLoading();
            aiChatInput.disabled = true;
            aiChatSend.disabled = true;

            fetch('/tenant/school-page/ai/start', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            })
            .then(r => r.json())
            .then(data => {
                hideLoading();
                if (data.error) {
                    addMessage('assistant', data.message || 'Sorry, an error occurred.');
                    return;
                }
                addMessage('assistant', data.message);
                aiChatInput.disabled = false;
                aiChatSend.disabled = false;
                aiChatInput.focus();
            })
            .catch(err => {
                hideLoading();
                addMessage('assistant', 'Sorry, I encountered an error. Please try again.');
                console.error(err);
            });
        }

        function sendMessage() {
            var message = aiChatInput.value.trim();
            if (!message) return;

            addMessage('user', message);
            aiChatInput.value = '';
            aiChatInput.disabled = true;
            aiChatSend.disabled = true;
            showLoading();

            fetch('/tenant/school-page/ai/chat', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ message: message, mode: selectedAiMode() })
            })
            .then(r => r.json())
            .then(data => {
                hideLoading();
                if (data.error) {
                    addMessage('assistant', data.message || 'Sorry, an error occurred.');
                    aiChatInput.disabled = false;
                    aiChatSend.disabled = false;
                    return;
                }
                
                // Extract clean message (remove JSON if present)
                var displayMessage = data.message;
                displayMessage = displayMessage.replace(/```json[\s\S]*?```/g, '').trim();
                displayMessage = displayMessage.replace(/\{[\s\S]*?\}/g, '').trim();
                if (!displayMessage) displayMessage = '✓ Content updated!';
                
                addMessage('assistant', displayMessage);
                
                // Auto-apply content if data is present
                if (data.data && Object.keys(data.data).length > 0) {
                    aiGeneratedData = data.data;
                    applyContent();
                }
                if (data.saved) {
                    addMessage('assistant', 'Saved to School Space successfully.');
                }
                
                aiChatInput.disabled = false;
                aiChatSend.disabled = false;
                aiChatInput.focus();
            })
            .catch(err => {
                hideLoading();
                addMessage('assistant', 'Sorry, I encountered an error. Please try again.');
                aiChatInput.disabled = false;
                aiChatSend.disabled = false;
                console.error(err);
            });
        }

        function applyContent() {
            if (!aiGeneratedData) return;

            var fieldsUpdated = 0;
            var directMap = {
                name: 'name',
                short_description: 'short_description',
                footer_title: 'footer_title',
                footer_description: 'footer_description',
                footer_address: 'footer_address',
                footer_email: 'footer_email',
                footer_phone: 'footer_phone',
                footer_copyright: 'footer_copyright',
                footer_social_facebook: 'input[name="footer_social_facebook"]',
                footer_social_instagram: 'input[name="footer_social_instagram"]',
                footer_social_x: 'input[name="footer_social_x"]',
                footer_social_youtube: 'input[name="footer_social_youtube"]',
                footer_social_website: 'input[name="footer_social_website"]'
            };

            Object.keys(directMap).forEach(function(key) {
                if (!aiGeneratedData[key]) return;
                var selector = directMap[key];
                var input = selector.indexOf('input[') === 0 ? document.querySelector(selector) : document.getElementById(selector);
                if (!input) return;
                input.value = aiGeneratedData[key];
                input.dispatchEvent(new Event('input', { bubbles: true }));
                fieldsUpdated++;
            });

            if (aiGeneratedData.theme) {
                var theme = String(aiGeneratedData.theme).toLowerCase();
                var themePicker = document.getElementById('theme-picker');
                var themeInput = document.getElementById('theme');
                if (themePicker) {
                    themePicker.value = theme;
                    themePicker.dispatchEvent(new Event('change', { bubbles: true }));
                }
                if (themeInput) {
                    themeInput.value = theme;
                    themeInput.dispatchEvent(new Event('change', { bubbles: true }));
                }
                fieldsUpdated++;
            }

            // Populate intro
            if (aiGeneratedData.intro) {
                var introEl = document.getElementById('preview-intro');
                if (introEl) {
                    introEl.textContent = aiGeneratedData.intro;
                    introEl.dispatchEvent(new Event('input', { bubbles: true }));
                    introEl.dispatchEvent(new Event('blur', { bubbles: true }));
                    fieldsUpdated++;
                }
            }

            // Populate tags
            ['tag_primary', 'tag_neutral', 'tag_accent'].forEach(function(field) {
                if (aiGeneratedData[field]) {
                    var el = document.getElementById('preview-' + field.replace('_', '-'));
                    if (el) {
                        el.textContent = aiGeneratedData[field];
                        el.dispatchEvent(new Event('input', { bubbles: true }));
                        el.dispatchEvent(new Event('blur', { bubbles: true }));
                        fieldsUpdated++;
                    }
                }
            });

            // Populate facts
            for (var i = 1; i <= 3; i++) {
                ['label', 'value', 'caption'].forEach(function(part) {
                    var key = 'fact_' + i + '_' + part;
                    if (aiGeneratedData[key]) {
                        var el = document.getElementById('preview-fact' + i + '-' + part);
                        if (el) {
                            el.textContent = aiGeneratedData[key];
                            el.dispatchEvent(new Event('input', { bubbles: true }));
                            el.dispatchEvent(new Event('blur', { bubbles: true }));
                            fieldsUpdated++;
                        }
                    }
                });
            }

            // Populate campus life title
            if (aiGeneratedData.campus_life_title) {
                var el = document.getElementById('preview-campus-title');
                if (el) {
                    el.textContent = aiGeneratedData.campus_life_title;
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                    el.dispatchEvent(new Event('blur', { bubbles: true }));
                    fieldsUpdated++;
                }
            }

            // Populate campus bullets
            for (var i = 1; i <= 5; i++) {
                var bulletKey = 'bullet_' + i;
                if (aiGeneratedData[bulletKey]) {
                    var el = document.getElementById('preview-campus-bullet-' + i);
                    if (el) {
                        el.textContent = aiGeneratedData[bulletKey];
                        el.dispatchEvent(new Event('input', { bubbles: true }));
                        el.dispatchEvent(new Event('blur', { bubbles: true }));
                        fieldsUpdated++;
                    }
                }
            }

            if (fieldsUpdated > 0) {
                // Brief visual feedback
                var previewCard = document.querySelector('.school-preview-card');
                if (previewCard) {
                    previewCard.style.transition = 'box-shadow 0.3s ease';
                    previewCard.style.boxShadow = '0 0 0 3px rgba(16,185,129,0.3)';
                    setTimeout(function() {
                        previewCard.style.boxShadow = '';
                    }, 800);
                }
            }
        }

        if (aiOpenBtn) aiOpenBtn.addEventListener('click', openAiModal);
        if (aiChatSend) aiChatSend.addEventListener('click', sendMessage);
        if (aiApplyNow) {
            aiApplyNow.addEventListener('click', function () {
                if (!aiGeneratedData || Object.keys(aiGeneratedData).length === 0) {
                    addMessage('assistant', 'No suggestion to apply yet. Ask AI first.');
                    return;
                }
                fetch('/tenant/school-page/ai/apply', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ data: aiGeneratedData })
                })
                .then(function(r){ return r.json(); })
                .then(function(data){
                    if (data.error) {
                        addMessage('assistant', data.message || 'Unable to apply suggestions right now.');
                        return;
                    }
                    addMessage('assistant', data.message || 'Applied and saved.');
                })
                .catch(function(){
                    addMessage('assistant', 'Unable to apply suggestions right now.');
                });
            });
        }
        if (aiChatInput) {
            aiChatInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter' && !aiChatInput.disabled) sendMessage();
            });
        }
        
        if (aiModal) {
            aiModal.querySelectorAll('[data-dismiss="ai-modal"]').forEach(function (el) {
                el.addEventListener('click', closeAiModal);
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && aiModal.getAttribute('aria-hidden') === 'false') {
                    closeAiModal();
                }
            });
        }
    })();
    </script>
    @endpush
    @endsection
