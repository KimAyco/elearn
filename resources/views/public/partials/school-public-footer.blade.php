@php
    $p = $school->profile;
    $footerTitle = ($p && trim((string) ($p->footer_title ?? '')) !== '') ? $p->footer_title : $school->name;
    $footerDesc = $p ? trim((string) ($p->footer_description ?? '')) : '';
    $footerAddress = $p ? trim((string) ($p->footer_address ?? '')) : '';
    $footerEmail = $p ? trim((string) ($p->footer_email ?? '')) : '';
    $footerPhone = $p ? trim((string) ($p->footer_phone ?? '')) : '';
    $footerCopyright = $p ? trim((string) ($p->footer_copyright ?? '')) : '';
    $quickLinks = ($p && is_array($p->footer_quick_links)) ? $p->footer_quick_links : [];
    $social = [
        'facebook' => $p ? trim((string) ($p->footer_social_facebook ?? '')) : '',
        'instagram' => $p ? trim((string) ($p->footer_social_instagram ?? '')) : '',
        'x' => $p ? trim((string) ($p->footer_social_x ?? '')) : '',
        'youtube' => $p ? trim((string) ($p->footer_social_youtube ?? '')) : '',
        'website' => $p ? trim((string) ($p->footer_social_website ?? '')) : '',
    ];
    $hasContactBlock = $footerAddress !== '' || $footerEmail !== '' || $footerPhone !== '';
    $hasQuickLinks = count($quickLinks) > 0;
    $hasSocial = count(array_filter($social, static fn ($u) => $u !== '')) > 0;
    $footerBrandLogoUrl = $school->footer_logo_url ?: $school->logo_url;
@endphp

<footer class="school-public-footer school-public-footer--moodle" role="contentinfo">
    <div class="school-public-footer__inner">
        <div class="school-public-footer__grid">
            <div class="school-public-footer__col school-public-footer__col--brand">
                <div class="school-public-footer__brand">
                    <div class="school-public-footer__logo-wrap">
                        @if ($footerBrandLogoUrl)
                            <img src="{{ $footerBrandLogoUrl }}" alt="{{ $school->name }} logo" class="school-public-footer__logo" width="80" height="80" loading="lazy" decoding="async">
                        @else
                            <span class="school-public-footer__logo-fallback">{{ strtoupper(mb_substr($school->name, 0, 1)) }}</span>
                        @endif
                    </div>
                    <div class="school-public-footer__brand-text">
                        <h2 class="school-public-footer__title">{{ $footerTitle }}</h2>
                        @if($footerDesc !== '')
                            <p class="school-public-footer__desc">{{ $footerDesc }}</p>
                        @endif
                        @if($footerCopyright !== '')
                            <p class="school-public-footer__copy">{{ $footerCopyright }}</p>
                        @else
                            <p class="school-public-footer__copy">© {{ date('Y') }} {{ $school->name }}</p>
                        @endif
                    </div>
                </div>
            </div>

            @if($hasQuickLinks)
                <div class="school-public-footer__col">
                    <h3 class="school-public-footer__heading">{{ __('Quick links') }}</h3>
                    <ul class="school-public-footer__links">
                        @foreach($quickLinks as $link)
                            @php
                                $label = trim((string) ($link['label'] ?? ''));
                                $url = trim((string) ($link['url'] ?? ''));
                            @endphp
                            @if($url !== '')
                                <li><a href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ $label !== '' ? $label : __('Link') }}</a></li>
                            @endif
                        @endforeach
                    </ul>
                </div>
            @endif

            @if($hasContactBlock || $hasSocial)
                <div class="school-public-footer__col">
                    @if($hasContactBlock)
                        <h3 class="school-public-footer__heading">{{ __('Contact') }}</h3>
                        <div class="school-public-footer__contact">
                            @if($footerAddress !== '')
                                <p class="school-public-footer__contact-line">{{ $footerAddress }}</p>
                            @endif
                            @if($footerEmail !== '')
                                <p class="school-public-footer__contact-line"><a href="mailto:{{ $footerEmail }}">{{ $footerEmail }}</a></p>
                            @endif
                            @if($footerPhone !== '')
                                <p class="school-public-footer__contact-line"><a href="tel:{{ preg_replace('/\s+/', '', $footerPhone) }}">{{ $footerPhone }}</a></p>
                            @endif
                        </div>
                    @elseif($hasSocial)
                        <h3 class="school-public-footer__heading">{{ __('Connect') }}</h3>
                    @endif

                    @if($hasSocial)
                        <div class="school-public-footer__social" aria-label="{{ __('Social media') }}">
                            @if($social['facebook'] !== '')
                                <a href="{{ $social['facebook'] }}" class="school-public-footer__social-link" target="_blank" rel="noopener noreferrer" title="Facebook" aria-label="Facebook">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                                </a>
                            @endif
                            @if($social['instagram'] !== '')
                                <a href="{{ $social['instagram'] }}" class="school-public-footer__social-link" target="_blank" rel="noopener noreferrer" title="Instagram" aria-label="Instagram">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                                </a>
                            @endif
                            @if($social['x'] !== '')
                                <a href="{{ $social['x'] }}" class="school-public-footer__social-link" target="_blank" rel="noopener noreferrer" title="X" aria-label="X">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                                </a>
                            @endif
                            @if($social['youtube'] !== '')
                                <a href="{{ $social['youtube'] }}" class="school-public-footer__social-link" target="_blank" rel="noopener noreferrer" title="YouTube" aria-label="YouTube">
                                    <svg width="22" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                                </a>
                            @endif
                            @if($social['website'] !== '')
                                <a href="{{ $social['website'] }}" class="school-public-footer__social-link" target="_blank" rel="noopener noreferrer" title="Website" aria-label="Website">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <div class="school-public-footer__powered">
            <span>{{ __('Powered by') }}</span>
            <strong>EduPlatform</strong>
        </div>
    </div>
</footer>
