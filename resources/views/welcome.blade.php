<!DOCTYPE html>
<html lang="{{ LaravelLocalization::getCurrentLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="x-UA-Compatible" content="ie=edge">
    <meta name="description" content="{{ __('Welcome description') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Welcome title') }} — ANAC</title>

    <!-- Favicon -->
    <link href="{{ asset('assets/admin/imgs/logo.png') }}" rel="icon" type="image/png">

    <!-- Fonts -->
    <link href="{{ asset('assets/admin/fonts/SansPro/SansPro.min.css') }}" rel="stylesheet">

    <!-- AdminLTE (includes Bootstrap 4) -->
    <link rel="stylesheet" href="{{ asset('assets/admin/dist/css/adminlte.min.css') }}">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{ asset('assets/admin/plugins/fontawesome-free/css/all.min.css') }}">
    <!-- Custom Styles (cache-busted: version = file mtime) -->
    <link rel="stylesheet" href="{{ asset('css/welcome.css') }}?v={{ @filemtime(public_path('css/welcome.css')) ?: 1 }}">
</head>

<body>

    @php
        // Session active : le lien « Mon espace » remplace les liens Login / Register.
        $workspaceUrl = \App\Support\UserWorkspace::urlFor(auth()->user());
    @endphp

    <!-- ══════════════════════════════════════════════════════════════
         NAVBAR
         ══════════════════════════════════════════════════════════════ -->
    <nav class="welcome-navbar" id="navbar">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <!-- Logo -->
                <a href="{{ route('welcome') }}" class="navbar-brand mb-0">
                    <img src="{{ asset('assets/admin/imgs/logo.png') }}" alt="ANAC">
                </a>

                <!-- Right Side -->
                <div class="d-flex align-items-center">
                    <!-- Language Switcher -->
                    <div class="lang-switcher">
                        @php $currentLocale = app()->getLocale(); @endphp
                        @foreach(LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
                            <a href="{{ LaravelLocalization::getLocalizedURL($localeCode, route('welcome')) }}"
                               class="lang-btn {{ $currentLocale === $localeCode ? 'active' : '' }}">
                                {{ strtoupper($localeCode) }}
                            </a>
                        @endforeach
                    </div>

                    @if ($workspaceUrl)
                        <!-- Session active : accès direct à l'espace de l'utilisateur -->
                        <a href="{{ $workspaceUrl }}" class="nav-link btn-nav btn-nav--filled ml-1">
                            <i class="fas fa-user-circle mr-1"></i>
                            {{ __('My workspace') }}
                        </a>
                    @else
                        <!-- Login -->
                        <a href="{{ route('login') }}" class="nav-link btn-nav">
                            <i class="fas fa-sign-in-alt mr-1"></i>
                            {{ __('Login') }}
                        </a>

                        <!-- Register -->
                        <a href="{{ route('register') }}" class="nav-link btn-nav btn-nav--filled ml-1">
                            {{ __('Register') }}
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </nav>

    <!-- ══════════════════════════════════════════════════════════════
         HERO SECTION
         ══════════════════════════════════════════════════════════════ -->
    <section class="hero-section">
        <!-- Globe ANAC : sphère de points en rotation continue (fond du hero) -->
        <canvas class="hero-globe" id="hero-globe" aria-hidden="true"></canvas>
        <div class="hero-globe-tip" id="hero-globe-tip" role="tooltip" aria-hidden="true"></div>

        <div class="hero-content">
            <img src="{{ asset('assets/admin/imgs/logo.png') }}" alt="ANAC Logo" class="hero-logo">

            <h1 class="hero-title">{{ __('Welcome title') }}</h1>

            <p class="hero-subtitle">{{ __('Welcome description') }}</p>

            <div class="hero-buttons">
                @if ($workspaceUrl)
                    <a href="{{ $workspaceUrl }}" class="btn-anac btn-anac--primary">
                        <i class="fas fa-user-circle"></i>
                        {{ __('My workspace') }}
                    </a>
                @else
                    <a href="{{ route('register') }}" class="btn-anac btn-anac--primary">
                        <i class="fas fa-rocket"></i>
                        {{ __('Register') }}
                    </a>
                    <a href="{{ route('login') }}" class="btn-anac btn-anac--outline">
                        <i class="fas fa-sign-in-alt"></i>
                        {{ __('Login') }}
                    </a>
                @endif
            </div>
        </div>

        <!-- Scroll Indicator -->
        <div class="scroll-indicator">
            <a href="#services" aria-label="Scroll to services">
                <i class="fas fa-chevron-down"></i>
            </a>
        </div>
    </section>

    <!-- ══════════════════════════════════════════════════════════════
         SERVICES SECTION
         ══════════════════════════════════════════════════════════════ -->
    <section class="services-section" id="services">
        <div class="container">
            <div class="section-header reveal">
                <span class="section-label">{{ __('Management') }}</span>
                <h2 class="section-title">{{ __('Services') }}</h2>
                <div class="section-divider"></div>
            </div>

            <div class="row">
                <!-- Service 1 -->
                <div class="col-lg-4 col-md-6 mb-4 reveal">
                    <div class="service-card">
                        <div class="service-icon service-icon--blue">
                            <i class="fas fa-plane-departure"></i>
                        </div>
                        <h3 class="service-title">{{ __('Authorizations') }}</h3>
                        <p class="service-desc">{{ __('Authorizations desc') }}</p>
                    </div>
                </div>

                <!-- Service 2 -->
                <div class="col-lg-4 col-md-6 mb-4 reveal">
                    <div class="service-card">
                        <div class="service-icon service-icon--gold">
                            <i class="fas fa-id-card"></i>
                        </div>
                        <h3 class="service-title">{{ __('Licenses') }}</h3>
                        <p class="service-desc">{{ __('Licenses desc') }}</p>
                    </div>
                </div>

                <!-- Service 3 -->
                <div class="col-lg-4 col-md-6 mb-4 reveal">
                    <div class="service-card">
                        <div class="service-icon service-icon--teal">
                            <i class="fas fa-credit-card"></i>
                        </div>
                        <h3 class="service-title">{{ __('Online Payment') }}</h3>
                        <p class="service-desc">{{ __('Online Payment desc') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ══════════════════════════════════════════════════════════════
         VIDEO / DEMO SECTION
         ══════════════════════════════════════════════════════════════ -->
    @php
        // Fallback hard-coded si le cache de configuration est obsolète (config:cache)
        $videoUrl = (string) (config('app.welcome_video_url') ?: 'videos/demo.mp4');
        $videoSrc = Str::startsWith($videoUrl, ['http://', 'https://'])
            ? $videoUrl
            : asset($videoUrl);
    @endphp

    <section class="video-section" id="demo">
        <div class="container">
            <div class="section-header reveal">
                <span class="section-label">{{ __('Demo') }}</span>
                <h2 class="section-title">{{ __('See the platform in action') }}</h2>
                <div class="section-divider"></div>
            </div>

            <div class="video-card-wrap reveal">
                <div class="video-card">
                    <div class="video-card__frame">
                        <video class="video-card__preview" preload="metadata" muted playsinline
                               poster="{{ asset('assets/admin/imgs/anac.jpg') }}"
                               aria-hidden="true" tabindex="-1">
                            <source src="{{ $videoSrc }}" type="video/mp4">
                        </video>
                        <span class="video-card__shade"></span>

                        <button type="button" class="video-play" id="video-trigger"
                                aria-haspopup="dialog" aria-controls="video-modal"
                                aria-label="{{ __('Watch the demo video') }}">
                            <i class="fas fa-play" aria-hidden="true"></i>
                        </button>

                        <span class="video-card__badge">
                            <i class="fas fa-film" aria-hidden="true"></i>
                            <span class="video-card__duration">{{ __('Video') }}</span>
                        </span>
                    </div>

                    <div class="video-card__meta">
                        <h3 class="video-card__title">{{ __('Video tutorial') }}</h3>
                        <p class="video-card__desc">{{ __('Video tutorial desc') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ══════════════════════════════════════════════════════════════
         ABOUT SECTION
         ══════════════════════════════════════════════════════════════ -->
    <section class="about-section" id="about">
        <div class="container">
            <div class="about-content">
                <!-- Image -->
                <div class="about-image reveal">
                    <img src="{{ asset('assets/admin/imgs/anac.jpg') }}" alt="{{ __('About ANAC') }}">
                </div>

                <!-- Text -->
                <div class="about-text reveal">
                    <span class="section-label">{{ __('About') }}</span>
                    <h2 class="section-title">{{ __('About ANAC') }}</h2>
                    <p>{{ __('About description') }}</p>

                    <ul class="about-features">
                        <li>
                            <i class="fas fa-check-circle"></i>
                            <span>{{ __('Secure request management') }}</span>
                        </li>
                        <li>
                            <i class="fas fa-check-circle"></i>
                            <span>{{ __('License issuance and tracking') }}</span>
                        </li>
                        <li>
                            <i class="fas fa-check-circle"></i>
                            <span>{{ __('Secure online payment') }}</span>
                        </li>
                        <li>
                            <i class="fas fa-check-circle"></i>
                            <span>{{ __('ICAO international standards compliance') }}</span>
                        </li>
                    </ul>

                    @if ($workspaceUrl)
                        <a href="{{ $workspaceUrl }}" class="btn-anac btn-anac--dark">
                            {{ __('My workspace') }}
                            <i class="fas fa-arrow-right"></i>
                        </a>
                    @else
                        <a href="{{ route('register') }}" class="btn-anac btn-anac--dark">
                            {{ __('Get Started') }}
                            <i class="fas fa-arrow-right"></i>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <!-- ══════════════════════════════════════════════════════════════
         CTA SECTION
         ══════════════════════════════════════════════════════════════ -->
    <section class="cta-section">
        <div class="container reveal">
            <h2 class="section-title">{{ __('Ready to start?') }}</h2>
            <p>{{ __('Create your account and access our online services.') }}</p>
            @if ($workspaceUrl)
                <a href="{{ $workspaceUrl }}" class="btn-anac btn-anac--primary">
                    <i class="fas fa-user-circle"></i>
                    {{ __('My workspace') }}
                </a>
            @else
                <a href="{{ route('register') }}" class="btn-anac btn-anac--primary">
                    <i class="fas fa-user-plus"></i>
                    {{ __('Register') }}
                </a>
            @endif
        </div>
    </section>

    <!-- ══════════════════════════════════════════════════════════════
         FOOTER
         ══════════════════════════════════════════════════════════════ -->
    <footer class="welcome-footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-brand">
                    <img src="{{ asset('assets/admin/imgs/logo.png') }}" alt="ANAC">
                    <span>{{ __('ANAC Mauritania') }}</span>
                </div>
                <div class="footer-links">
                    @if ($workspaceUrl)
                        <a href="{{ $workspaceUrl }}">{{ __('My workspace') }}</a>
                    @else
                        <a href="{{ route('login') }}">{{ __('Login') }}</a>
                        <a href="{{ route('register') }}">{{ __('Register') }}</a>
                    @endif
                    <a href="{{ route('password.request') }}">{{ __('Reset Password') }}</a>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; {{ date('Y') }} {{ __('ANAC Mauritania') }}. {{ __('All rights reserved.') }}</p>
            </div>
        </div>
    </footer>

    <!-- ══════════════════════════════════════════════════════════════
         VIDEO MODAL (lightbox)
         ══════════════════════════════════════════════════════════════ -->
    <div class="video-modal" id="video-modal" role="dialog" aria-modal="true"
         aria-labelledby="video-modal-title">
        <div class="video-modal__backdrop" data-video-close></div>

        <div class="video-modal__dialog">
            <div class="video-modal__header">
                <h2 class="video-modal__title" id="video-modal-title">{{ __('Video tutorial') }}</h2>

                <button type="button" class="video-modal__close" data-video-close
                        aria-label="{{ __('Close') }}">
                    <i class="fas fa-times" aria-hidden="true"></i>
                </button>
            </div>

            <div class="video-modal__body">
                <video class="video-modal__player" data-src="{{ $videoSrc }}"
                       poster="{{ asset('assets/admin/imgs/anac.jpg') }}"
                       controls playsinline preload="none"></video>
            </div>

            <p class="video-modal__hint">{{ __('Video tutorial desc') }}</p>
        </div>
    </div>

    <!-- ══════════════════════════════════════════════════════════════
         SCRIPTS (Vanilla JS — no jQuery needed)
         ══════════════════════════════════════════════════════════════ -->
    <script>
    (function () {
        var navbar = document.getElementById('navbar');

        // ── Navbar scroll effect ──
        function handleScroll() {
            navbar.classList.toggle('scrolled', window.pageYOffset > 50);
        }

        window.addEventListener('scroll', handleScroll, { passive: true });
        handleScroll();

        // ── Rotating globe (hero background) ──
        (function initGlobe() {
            var canvas = document.getElementById('hero-globe');
            if (!canvas || !canvas.getContext) return;

            var ctx = canvas.getContext('2d');
            var reduceMotion = window.matchMedia
                && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var dots = [];
            var yaw = 0;
            var tilt = -0.36;          // axe légèrement incliné, comme sur un globe terrestre
            var lastTime = 0;
            var running = false;
            var inView = true;
            var frame = null;

            // Carte mondiale : masque binaire équirectangulaire 240 × 120 (1,5°),
            // dérivé des données Natural Earth (domaine public) et encodé en base64 :
            // aucun appel réseau, le globe reste autonome même hors ligne.
            var LAND_MASK = 'AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA//AAf/wAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAB//8////74AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAf//v/////AAAC/AAYAAAAfAAAAAAAAAAAAAAAAGOz/9/////+AAAPgAAAAAAAAcAAAAAAAAAAAAAADAAY/w//////AAACAAAAAAAAAeAAAAAAAAAAAAAAA/3r/AAH///+AAAAAAAAPgAA//8AAfwAAAAAAAAAfAAEAAAD///8AAAAAAAA4AAD//wAAAAAAAAAAAAA/+34/AAB///4AAAAAAABgDB/////wHgAAAwAGAAAB/wc//gA///4AAAADgABwPf/////z/+IABAB//4/8///GH4Bv//wAAAA/8AADPf/////////9+wH/////i4/uF8A//8AAAAD//5n//v///////////7D////////8B/g//gAQAAH/97///////////////OH////////8P4Af4AP4AAfz+H///////////////Bg////////Ng+Af4ADAAB/v////////////////+AH///////8CuAAHwAAAAH/P////////////////4AD/7/////4APwABgAAAAH/P//////////////y/AAA/AH////4APzAAAAAAADfH////////////+BjgAAAFgAf///8AP/gAAAAAOAuL////////////4APgAAAwAAP////wH/gAAAAAOBuP////////////wAPgAACAAAH////+f/8AAAAA3Bh/////////////gAeAAAAAAAT////+f/+AAAAA3H///////////////AOAAAAAAAD/////f/8AAAAAPv///////////////AIAAAAAAAD//////8WAAAAAMf//////////////9AAAAAAAAAAf/////+PgAAAAH///////////////6AAAAAAAAAAf/////+SgAAAAD////v//////////yAAAAAAAAAAf//////wAAAAAB///zf//////////iAAAAAAAAAAf/////yAAAAAAB/z/gP//////////DgAAAAAAAAAf/////gAAAAAA/wc/AH/////////4HAAAAAAAAAAf/////AAAAAAA/hHf///////////wEAAAAAAAAAAf////+AAAAAAB/BCZ//////////1gGAAAAAAAAAAP////8AAAAAAA/AON//////////hwEAAAAAAAAAAH////4AAAAAAAOfgA//////////4wcAAAAAAAAAAH////4AAAAAAAP/gCG/////////gz8AAAAAAAAAAB////gAAAAAAAf/gAB/////////wHgAAAAAAAAAAA////AAAAAAAB//8eB/////////4EAAAAAAAAAAAAn///AAAAAAAB///f//////////4AAAAAAAAAAAAAX/5DAAAAAAAB//////z///////4AAAAAAAAAAAAAb/gBAAAAAAAH////+/5///////4AAAAAAAAAAAAAF/gBoAAAAAAP////+/4f//////wAAAAAAAAAAAAAE/gAQAAAAAAP////+f8wH/////oAAAAAAAAAAAAACfgDAAAAAAAf/////P/4D/////IAAAAAAAAIAAAAAPgQYAAAAAA//////v/8D/+f/4AAAAAAAAACAAAAAfxwMgAAAAAf/////n/4A/8P+QAAAAAAAAAAAAAAAP/gL0AAAAAf/////n/wA/wP+wIAAAAAAAAAAAAAAB/gAAAAAAAf/////z/gAfgH+AMAAAAAAAAAAAAAAAT8AAAAAAAf/////7+AAeAF/AIAAAAAAAAAAAAAAAB8AAAAAAAf//////wAAeAB/gMAAAAAAAAAAAAAAAAMAAAAAAAf//////AAAOAB/gKAAAAAAAAAAAAAAAAMD4AAAAAP/////+cAAOAAPAWAAAAAAAAAAAAAAAAGX/gAAAAH//////8AAHABCAFAAAAAAAAAAAAAAAADf/4AAAAH//////4AAFABgAHAAAAAAAAAAAAAAAAAP/4AAAAD//////4AABAAwBBAAAAAAAAAAAAAAAAAP//gAAAB+H////wAAAAGYDgAAAAAAAAAAAAAAAAAP//wAAAAAA////gAAAADYHAAAAAAAAAAAAAAAAAAf//wAAAAAA////AAAAAB4PgAAAAAAAAAAAAAAAAA///wAAAAAA///+AAAAAA4/OQAAAAAAAAAAAAAAAA///+AAAAAA///8AAAAAAcfUWAAAAAAAAAAAAAAAAf///AAAAAA///4AAAAAAcfYDcCAAAAAAAAAAAAAA////+AAAAAf//wAAAAAAOCEj/BAAAAAAAAAAAAAA/////gAAAAP//wAAAAAAGAUBPmAAAAAAAAAAAAAA/////gAAAAP//wAAAAAAD4AAPwYAAAAAAAAAAAAAf////gAAAAH//wAAAAAAAOsgfYCAAAAAAAAAAAAAP////AAAAAP//4AAAAAAAAKAAMDAAAAAAAAAAAAAP///+AAAAAH//4AAAAAAAAACCAAAAAAAAAAAAAAAH///8AAAAAP//4IAAAAAAAAHjAAAAAAAAAAAAAAAH///8AAAAAP//4IAAAAAAAAvDgAAAAAAAAAAAAAAD///8AAAAAP//44AAAAAAAD/jgAAAAAAAAAAAAAAA///8AAAAAP//h4AAAAAAAH/7gAACAAAAAAAAAAAAf//4AAAAAP//B4AAAAAAAH//wAAAAAAAAAAAAAAAf//4AAAAAH/+BwAAAAAAAf//4AQAAAAAAAAAAAAAf//4AAAAAH//BwAAAAAAD///8AIAAAAAAAAAAAAAf//AAAAAAH//BwAAAAAAD///+AAAAAAAAAAAAAAAf/8AAAAAAD/+BgAAAAAAD////AAAAAAAAAAAAAAAf/8AAAAAAD/8AAAAAAAAH////AAAAAAAAAAAAAAA//8AAAAAAD/8AAAAAAAAD////AAAAAAAAAAAAAAA//4AAAAAAB/4AAAAAAAAD////AAAAAAAAAAAAAAA//wAAAAAAA/wAAAAAAAAB////AAAAAAAAAAAAAAA//gAAAAAAA/gAAAAAAAAB/h//AAAAAAAAAAAAAAA//AAAAAAAA+AAAAAAAAAD8Av+AAAAAAAAAAAAAAB/8AAAAAAAAAAAAAAAAAAAAAP8AAQAAAAAAAAAAAB/8AAAAAAAAAAAAAAAAAAAAAH8AAIAAAAAAAAAAAB/4AAAAAAAAAAAAAAAAAAAAADwAAOAAAAAAAAAAAB/AAAAAAAAAAAAAAAAAAAAAAAAAAMAAAAAAAAAAAD+AAAAAAAAAAAAAAAAAAAAAAA4AA4AAAAAAAAAAAD+AAAAAAAAAAAAAAAAAAAAAAAYABgAAAAAAAAAAAD8AAAAAAAAAAAAAAAAAAAAAAAAADAAAAAAAAAAAAD4AAAAAAAAAAAAAAAAAAAAAAAAAHAAAAAAAAAAAAD8AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAH4AAAAAAAAAAAAAACAAAAAAAAAAAAAAAAAAAAAAAHwAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAADwYAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAB4AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA8AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAcAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA/8AAAAAAAAAAAAAAAAIAAAAAAAAAAAAAAAAAAAA5///gAAAAAAAAP4AACAf/H//gAAAAAAAAAAAAAAP7////8AAAAACD//8D///////8AAAAAAAAAAAAAH/w//////gAHwP///8f////////8AAAAAAAAAAAD//4f/////sj//////8///////////AAAAAAAAAH/f/4f////wAAAP///////////////+AAAAAB//4eAAAA/////wAAAAB//////////////4AAAAD///4AAAAP////8AAAAAAAP////////////gAAAP///8AAAAH////4AAAAAAAAAB///////////gAABz//+AAAAAP////AAAAAAAAAAAAH/////////4AAAAD/gAAAAAD////+AAAAAAAAAAAAA///////+AAAAB/wAAAAAAAAfwgAAAAAAAAAAAAAAAH//////AAAAB4AAAAAAAAAAAAAAAAAAAAAAAAAAAAA/////+A/+D/gAAAAAAAAAAAAAAAAAAAAAAAAAAAAAD///////AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAf////gAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAD//wAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAf';
            var MASK_W = 240;
            var MASK_H = 120;
            var binary = window.atob(LAND_MASK);
            var bytes = new Uint8Array(binary.length);

            for (var b = 0; b < binary.length; b++) {
                bytes[b] = binary.charCodeAt(b);
            }

            // Un point par cellule de terre ferme, converti en coordonnées sphériques.
            for (var row = 0; row < MASK_H; row++) {
                for (var col = 0; col < MASK_W; col++) {
                    var bit = row * MASK_W + col;
                    if (!(bytes[bit >> 3] & (128 >> (bit & 7)))) continue;

                    var lat = (90 - (row + 0.5) * (180 / MASK_H)) * Math.PI / 180;
                    var lon = (-180 + (col + 0.5) * (360 / MASK_W)) * Math.PI / 180;
                    var cosLat = Math.cos(lat);
                    dots.push({
                        x: cosLat * Math.cos(lon),
                        y: Math.sin(lat),
                        z: cosLat * Math.sin(lon)
                    });
                }
            }

            // Points regroupés par tranche de profondeur : 6 tracés remplis par image
            // au lieu d'un par point (≈ 4 000 points visibles).
            var BUCKETS = 6;
            var bucketX = [];
            var bucketY = [];
            var bucketCount = [];

            for (var bi = 0; bi < BUCKETS; bi++) {
                bucketX.push(new Float32Array(dots.length));
                bucketY.push(new Float32Array(dots.length));
                bucketCount.push(0);
            }

            // ── Vols : liaisons de Nouakchott vers les hubs regionaux et mondiaux. ──
            var ROUTES = [
                // Depuis Nouakchott.
                { from: [18.10, -15.98], to: [33.57, -7.59],  speed: 0.085, phase: 0.00, label: 'Nouakchott \u2192 Casablanca' },
                { from: [18.10, -15.98], to: [14.67, -17.43], speed: 0.110, phase: 0.45, label: 'Nouakchott \u2192 Dakar' },
                { from: [18.10, -15.98], to: [48.86, 2.35],   speed: 0.060, phase: 0.20, label: 'Nouakchott \u2192 Paris' },
                { from: [18.10, -15.98], to: [41.01, 28.98],  speed: 0.055, phase: 0.70, label: 'Nouakchott \u2192 Istanbul' },
                { from: [18.10, -15.98], to: [25.20, 55.27],  speed: 0.050, phase: 0.35, label: 'Nouakchott \u2192 Duba\u00ef' },
                { from: [18.10, -15.98], to: [-26.20, 28.05], speed: 0.045, phase: 0.55, label: 'Nouakchott \u2192 Johannesburg' },
                { from: [18.10, -15.98], to: [40.47, -3.56],  speed: 0.090, phase: 0.15, label: 'Nouakchott \u2192 Madrid' },
                { from: [18.10, -15.98], to: [5.36, -4.01],   speed: 0.100, phase: 0.62, label: 'Nouakchott \u2192 Abidjan' },
                { from: [18.10, -15.98], to: [6.58, 3.32],    speed: 0.095, phase: 0.82, label: 'Nouakchott \u2192 Lagos' },
                { from: [18.10, -15.98], to: [30.11, 31.24],  speed: 0.055, phase: 0.10, label: 'Nouakchott \u2192 Le Caire' },
                { from: [18.10, -15.98], to: [8.98, 38.80],   speed: 0.065, phase: 0.50, label: 'Nouakchott \u2192 Addis-Abeba' },
                { from: [18.10, -15.98], to: [51.47, -0.45],  speed: 0.058, phase: 0.40, label: 'Nouakchott \u2192 Londres' },
                { from: [18.10, -15.98], to: [40.64, -73.78], speed: 0.045, phase: 0.75, label: 'Nouakchott \u2192 New York' },
                { from: [18.10, -15.98], to: [-23.43, -46.47], speed: 0.040, phase: 0.28, label: 'Nouakchott \u2192 S\u00e3o Paulo' },
                // Vols retour vers Nouakchott.
                { from: [33.57, -7.59],  to: [18.10, -15.98], speed: 0.085, phase: 0.32, label: 'Casablanca \u2192 Nouakchott' },
                { from: [48.86, 2.35],   to: [18.10, -15.98], speed: 0.060, phase: 0.68, label: 'Paris \u2192 Nouakchott' },
                { from: [41.01, 28.98],  to: [18.10, -15.98], speed: 0.055, phase: 0.05, label: 'Istanbul \u2192 Nouakchott' },
                { from: [25.20, 55.27],  to: [18.10, -15.98], speed: 0.050, phase: 0.58, label: 'Duba\u00ef \u2192 Nouakchott' }
            ];

            // Positions a l'ecran des avions, mises a jour a chaque image : sert au survol.
            var planesScreen = [];
            var tip = document.getElementById('hero-globe-tip');

            function toVector(lat, lon) {
                var phi = lat * Math.PI / 180;
                var lambda = lon * Math.PI / 180;
                return {
                    x: Math.cos(phi) * Math.cos(lambda),
                    y: Math.sin(phi),
                    z: Math.cos(phi) * Math.sin(lambda)
                };
            }

            var routes = ROUTES.map(function (route) {
                var a = toVector(route.from[0], route.from[1]);
                var b = toVector(route.to[0], route.to[1]);
                var dot = Math.max(-1, Math.min(1, a.x * b.x + a.y * b.y + a.z * b.z));

                return {
                    a: a,
                    b: b,
                    angle: Math.acos(dot),
                    speed: route.speed,
                    t: route.phase,
                    label: route.label
                };
            });

            // Interpolation spherique : la trajectoire suit un arc de grand cercle.
            function pointOnArc(route, t) {
                var sinAngle = Math.sin(route.angle);
                if (sinAngle < 1e-6) return route.a;

                var w1 = Math.sin((1 - t) * route.angle) / sinAngle;
                var w2 = Math.sin(t * route.angle) / sinAngle;

                return {
                    x: route.a.x * w1 + route.b.x * w2,
                    y: route.a.y * w1 + route.b.y * w2,
                    z: route.a.z * w1 + route.b.z * w2
                };
            }

            function advanceFlights(dt) {
                for (var fi = 0; fi < routes.length; fi++) {
                    routes[fi].t = (routes[fi].t + dt * routes[fi].speed) % 1;
                }
            }

            function resize() {
                var dpr = Math.min(window.devicePixelRatio || 1, 2);
                var rect = canvas.getBoundingClientRect();
                canvas.width = Math.round(rect.width * dpr);
                canvas.height = Math.round(rect.height * dpr);
                ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            }

            function draw() {
                var w = canvas.clientWidth;
                var h = canvas.clientHeight;
                var cx = w / 2;
                var cy = h / 2;
                var radius = Math.min(w, h) * 0.44;
                var cosYaw = Math.cos(yaw), sinYaw = Math.sin(yaw);
                var cosTilt = Math.cos(tilt), sinTilt = Math.sin(tilt);

                ctx.clearRect(0, 0, w, h);

                // Halo : donne du volume à la sphère sans image externe.
                var glow = ctx.createRadialGradient(cx, cy, radius * 0.2, cx, cy, radius * 1.3);
                glow.addColorStop(0, 'rgba(30, 77, 115, 0.55)');
                glow.addColorStop(1, 'rgba(30, 77, 115, 0)');
                ctx.fillStyle = glow;
                ctx.beginPath();
                ctx.arc(cx, cy, radius * 1.3, 0, Math.PI * 2);
                ctx.fill();

                // Limbe du globe.
                ctx.beginPath();
                ctx.arc(cx, cy, radius, 0, Math.PI * 2);
                ctx.strokeStyle = 'rgba(200, 169, 81, 0.22)';
                ctx.lineWidth = 1;
                ctx.stroke();

                // Projection orthographique : seuls les points de la face visible sont
                // tracés, regroupés par profondeur pour limiter les appels de dessin.
                for (var bi2 = 0; bi2 < BUCKETS; bi2++) {
                    bucketCount[bi2] = 0;
                }

                for (var k = 0; k < dots.length; k++) {
                    var d = dots[k];
                    var x1 = d.x * cosYaw - d.z * sinYaw;
                    var z1 = d.x * sinYaw + d.z * cosYaw;
                    var y2 = d.y * cosTilt - z1 * sinTilt;
                    var z2 = d.y * sinTilt + z1 * cosTilt;

                    // Hémisphère arrière : inutile, il est masqué par le globe.
                    if (z2 < 0) continue;

                    var level = Math.min(BUCKETS - 1, (z2 * BUCKETS) | 0);
                    var n = bucketCount[level];
                    // Axe horizontal inversé : sans cela la carte apparaît en miroir
                    // (l'est doit se trouver à droite, comme sur un globe réel).
                    bucketX[level][n] = cx - x1 * radius;
                    bucketY[level][n] = cy - y2 * radius;
                    bucketCount[level] = n + 1;
                }

                for (var bal = 0; bal < BUCKETS; bal++) {
                    var total = bucketCount[bal];
                    if (!total) continue;

                    var t = (bal + 1) / BUCKETS;
                    var dotSize = 0.55 + 1.55 * t;

                    ctx.beginPath();
                    for (var q = 0; q < total; q++) {
                        var px = bucketX[bal][q];
                        var py = bucketY[bal][q];
                        ctx.moveTo(px + dotSize, py);
                        ctx.arc(px, py, dotSize, 0, Math.PI * 2);
                    }
                    ctx.fillStyle = 'rgba(200, 169, 81, ' + (0.25 + 0.7 * t).toFixed(3) + ')';
                    ctx.fill();
                }

                // ── Vols : arcs de grand cercle, sillages et avions en mouvement. ──
                planesScreen.length = 0;

                for (var ri = 0; ri < routes.length; ri++) {
                    var rp = routes[ri];
                    var started = false;

                    // Trajectoire complète, très discrète.
                    ctx.beginPath();
                    for (var si = 0; si <= 40; si++) {
                        var vp = pointOnArc(rp, si / 40);
                        var vx = vp.x * cosYaw - vp.z * sinYaw;
                        var vz = vp.x * sinYaw + vp.z * cosYaw;
                        var vy = vp.y * cosTilt - vz * sinTilt;
                        var vzz = vp.y * sinTilt + vz * cosTilt;

                        if (vzz <= 0) { started = false; continue; }

                        var ax = cx - vx * radius;
                        var ay = cy - vy * radius;
                        if (started) ctx.lineTo(ax, ay);
                        else { ctx.moveTo(ax, ay); started = true; }
                    }
                    ctx.strokeStyle = 'rgba(255, 255, 255, 0.13)';
                    ctx.lineWidth = 1;
                    ctx.stroke();

                    // Sillage lumineux derrière l'avion.
                    var trailStart = Math.max(0, rp.t - 0.14);
                    started = false;
                    ctx.beginPath();
                    for (var ti = 0; ti <= 12; ti++) {
                        var tu = trailStart + (rp.t - trailStart) * (ti / 12);
                        var tpv = pointOnArc(rp, tu);
                        var tx = tpv.x * cosYaw - tpv.z * sinYaw;
                        var tz = tpv.x * sinYaw + tpv.z * cosYaw;
                        var ty = tpv.y * cosTilt - tz * sinTilt;
                        var tzz = tpv.y * sinTilt + tz * cosTilt;

                        if (tzz <= 0) { started = false; continue; }

                        var tsx = cx - tx * radius;
                        var tsy = cy - ty * radius;
                        if (started) ctx.lineTo(tsx, tsy);
                        else { ctx.moveTo(tsx, tsy); started = true; }
                    }
                    ctx.strokeStyle = 'rgba(200, 169, 81, 0.5)';
                    ctx.lineWidth = 1.4;
                    ctx.stroke();

                    // Avion : cap calculé entre la position courante et la précédente.
                    var head = pointOnArc(rp, rp.t);
                    var behind = pointOnArc(rp, Math.max(0, rp.t - 0.015));

                    var hx = head.x * cosYaw - head.z * sinYaw;
                    var hz = head.x * sinYaw + head.z * cosYaw;
                    var hy = head.y * cosTilt - hz * sinTilt;
                    var hzz = head.y * sinTilt + hz * cosTilt;
                    if (hzz <= 0) continue;

                    var bx = behind.x * cosYaw - behind.z * sinYaw;
                    var bz = behind.x * sinYaw + behind.z * cosYaw;
                    var by = behind.y * cosTilt - bz * sinTilt;

                    var headX = cx - hx * radius;
                    var headY = cy - hy * radius;
                    var tailX = cx - bx * radius;
                    var tailY = cy - by * radius;
                    var heading = Math.atan2(headY - tailY, headX - tailX);
                    var planeSize = 3.5 + 4.8 * hzz;
                    planesScreen.push({ x: headX, y: headY, label: rp.label });

                    // Silhouette d'avion (nez vers +x), orientée selon le cap.
                    var ps = planeSize;
                    ctx.save();
                    ctx.translate(headX, headY);
                    ctx.rotate(heading);
                    ctx.beginPath();
                    ctx.moveTo(1.2 * ps, 0);            // nez
                    ctx.lineTo(0.35 * ps, 0.16 * ps);   // fuselage avant
                    ctx.lineTo(-0.05 * ps, 0.78 * ps);  // bord d'attaque de l'aile
                    ctx.lineTo(-0.35 * ps, 0.78 * ps);  // saumon d'aile
                    ctx.lineTo(-0.55 * ps, 0.16 * ps);  // emplanture arriere
                    ctx.lineTo(-0.85 * ps, 0.5 * ps);   // stabilisateur horizontal
                    ctx.lineTo(-1.0 * ps, 0.5 * ps);
                    ctx.lineTo(-0.95 * ps, 0.1 * ps);
                    ctx.lineTo(-1.15 * ps, 0);          // cone de queue
                    ctx.lineTo(-0.95 * ps, -0.1 * ps);
                    ctx.lineTo(-1.0 * ps, -0.5 * ps);
                    ctx.lineTo(-0.85 * ps, -0.5 * ps);
                    ctx.lineTo(-0.55 * ps, -0.16 * ps);
                    ctx.lineTo(-0.35 * ps, -0.78 * ps);
                    ctx.lineTo(-0.05 * ps, -0.78 * ps);
                    ctx.lineTo(0.35 * ps, -0.16 * ps);
                    ctx.closePath();
                    ctx.fillStyle = 'rgba(255, 255, 255, 0.95)';
                    ctx.fill();
                    ctx.restore();
                }
            }

            function tick(now) {
                if (!running) return;

                var dt = lastTime ? Math.min((now - lastTime) / 1000, 0.05) : 0;
                lastTime = now;
                yaw += dt * 0.22;
                advanceFlights(dt);
                draw();
                frame = window.requestAnimationFrame(tick);
            }

            function start() {
                if (running || reduceMotion) return;
                running = true;
                lastTime = 0;
                frame = window.requestAnimationFrame(tick);
            }

            function stop() {
                running = false;
                if (frame) window.cancelAnimationFrame(frame);
                frame = null;
            }

            function sync() {
                if (inView && !document.hidden) {
                    start();
                } else {
                    stop();
                }
            }

            resize();
            draw();

            window.addEventListener('resize', function () {
                resize();
                draw();
            });

            if ('IntersectionObserver' in window) {
                new IntersectionObserver(function (entries) {
                    inView = entries[0].isIntersecting;
                    sync();
                }, { rootMargin: '120px' }).observe(canvas);
            }

            document.addEventListener('visibilitychange', sync);
            sync();

            // ── Infobulle : villes de depart et d'arrivee au survol d'un avion ──
            function hidePlaneTip() {
                if (tip) tip.classList.remove('is-visible');
            }

            function handleGlobeHover(event) {
                if (!tip) return;

                var rect = canvas.getBoundingClientRect();
                var mx = event.clientX - rect.left;
                var my = event.clientY - rect.top;
                var nearest = null;
                var best = 20 * 20;   // rayon de detection en pixels

                for (var pi = 0; pi < planesScreen.length; pi++) {
                    var dx = planesScreen[pi].x - mx;
                    var dy = planesScreen[pi].y - my;
                    var dist = dx * dx + dy * dy;

                    if (dist < best) {
                        best = dist;
                        nearest = planesScreen[pi];
                    }
                }

                if (!nearest) {
                    hidePlaneTip();
                    return;
                }

                var hostRect = canvas.parentElement.getBoundingClientRect();
                tip.textContent = nearest.label;
                tip.style.left = (event.clientX - hostRect.left) + 'px';
                tip.style.top = (event.clientY - hostRect.top) + 'px';
                tip.classList.add('is-visible');
            }

            canvas.parentElement.addEventListener('mousemove', handleGlobeHover);
            canvas.parentElement.addEventListener('mouseleave', hidePlaneTip);
        })();

        // ── Scroll reveal ──
        var reveals = document.querySelectorAll('.reveal');

        function revealOnScroll() {
            var h = window.innerHeight;
            for (var i = 0; i < reveals.length; i++) {
                if (reveals[i].getBoundingClientRect().top < h - 120) {
                    reveals[i].classList.add('visible');
                }
            }
        }

        window.addEventListener('scroll', revealOnScroll, { passive: true });
        window.addEventListener('load', revealOnScroll);

        // ── Video lightbox ──
        var videoModal = document.getElementById('video-modal');

        if (videoModal) {
            var videoTrigger = document.getElementById('video-trigger');
            var videoCard = videoTrigger ? videoTrigger.closest('.video-card') : null;
            var videoPlayer = videoModal.querySelector('.video-modal__player');
            var videoLastFocus = null;

            function openVideoModal() {
                if (videoModal.classList.contains('is-open')) return;

                videoLastFocus = document.activeElement;
                videoPlayer.src = videoPlayer.dataset.src;
                videoModal.classList.add('is-open');
                document.body.style.overflow = 'hidden';
                videoModal.querySelector('.video-modal__close').focus();

                // Autoplay is allowed: opened from a user gesture.
                var playing = videoPlayer.play();
                if (playing && typeof playing.catch === 'function') {
                    playing.catch(function () { /* blocked by the browser — controls remain available */ });
                }
            }

            function closeVideoModal() {
                if (!videoModal.classList.contains('is-open')) return;

                videoModal.classList.remove('is-open');
                document.body.style.overflow = '';
                videoPlayer.pause();
                videoPlayer.removeAttribute('src');
                videoPlayer.load(); // stop the stream & free memory

                if (videoLastFocus && typeof videoLastFocus.focus === 'function') {
                    videoLastFocus.focus();
                }
            }

            if (videoCard) {
                videoCard.addEventListener('click', openVideoModal);
            }

            videoModal.querySelectorAll('[data-video-close]').forEach(function (el) {
                el.addEventListener('click', closeVideoModal);
            });

            // ── Keyboard support (Esc + focus trap) ──
            document.addEventListener('keydown', function (e) {
                if (!videoModal.classList.contains('is-open')) return;

                if (e.key === 'Escape') {
                    closeVideoModal();
                    return;
                }

                if (e.key !== 'Tab') return;

                var focusables = videoModal.querySelectorAll('button, video, a[href], [tabindex]:not([tabindex="-1"])');
                if (!focusables.length) return;

                var first = focusables[0];
                var last = focusables[focusables.length - 1];

                if (!videoModal.contains(document.activeElement)) {
                    e.preventDefault();
                    first.focus();
                } else if (e.shiftKey && document.activeElement === first) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && document.activeElement === last) {
                    e.preventDefault();
                    first.focus();
                }
            });

            // ── Show the real duration on the card badge ──
            var videoPreview = document.querySelector('.video-card__preview');
            var videoDuration = document.querySelector('.video-card__duration');

            if (videoPreview && videoDuration) {
                videoPreview.addEventListener('loadedmetadata', function () {
                    if (!isFinite(videoPreview.duration) || videoPreview.duration <= 0) return;

                    var mins = Math.floor(videoPreview.duration / 60);
                    var secs = Math.floor(videoPreview.duration % 60);
                    videoDuration.textContent = mins + ':' + (secs < 10 ? '0' : '') + secs;
                });
            }
        }

        // ── Smooth scroll for anchor links ──
        document.querySelectorAll('a[href^="#"]').forEach(function (a) {
            a.addEventListener('click', function (e) {
                var target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    e.preventDefault();
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });
    })();
    </script>

</body>
</html>
