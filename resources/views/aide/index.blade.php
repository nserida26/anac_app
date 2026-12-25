@php
    $sections = __('aide.sections');
    $minutes = \App\Http\Middleware\ExpireInactiveSession::delaiMinutes();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('aide.title') }} — ANAC</title>

    <link href="{{ asset('assets/admin/imgs/logo.png') }}" rel="icon" type="image/png">
    <link href="{{ asset('assets/admin/fonts/SansPro/SansPro.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/admin/plugins/fontawesome-free/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
    <style>
        .guide { max-width: 860px; margin: 0 auto; padding: 24px 16px 48px; color: var(--anac-gray-800); }
        .guide a { color: var(--anac-primary-light); }
        .guide-bar { display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 32px; }
        .guide-lang a { margin-left: 8px; }
        .guide-lang a.active { font-weight: 700; text-decoration: none; }
        .guide h1 { margin: 0 0 8px; color: var(--anac-primary); }
        .guide h2 { margin: 0 0 12px; font-size: 1.25rem; color: var(--anac-primary); }
        .guide h2 i { margin-right: 8px; color: var(--anac-accent-hover); }
        .guide section, .guide nav { margin-top: 24px; padding: 20px 24px; background: var(--anac-white); border: 1px solid var(--anac-gray-200); border-radius: var(--anac-radius); }
        .guide li { margin-bottom: 8px; line-height: 1.5; }
        .guide video { display: block; width: 100%; border-radius: var(--anac-radius-sm); }
    </style>
</head>
<body>
    <main class="guide">
        <div class="guide-bar">
            <a href="{{ route('welcome') }}"><i class="fas fa-arrow-left"></i> {{ __('Back to home') }}</a>
            <div class="guide-lang">
                @foreach (LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
                    <a href="{{ LaravelLocalization::getLocalizedURL($localeCode, route('aide')) }}"
                       hreflang="{{ $localeCode }}"
                       class="{{ app()->getLocale() === $localeCode ? 'active' : '' }}">{{ strtoupper($localeCode) }}</a>
                @endforeach
            </div>
        </div>

        <h1>{{ __('aide.title') }}</h1>
        <p>{{ __('aide.subtitle') }}</p>

        <nav aria-label="{{ __('aide.contents') }}">
            <h2>{{ __('aide.contents') }}</h2>
            <ol>
                @foreach ($sections as $ancre => $section)
                    <li><a href="#{{ $ancre }}">{{ $section['title'] }}</a></li>
                @endforeach
                <li><a href="#video">{{ __('aide.video') }}</a></li>
            </ol>
        </nav>

        @foreach ($sections as $ancre => $section)
            <section id="{{ $ancre }}">
                <h2><i class="{{ $section['icon'] }}" aria-hidden="true"></i>{{ $section['title'] }}</h2>
                <ol>
                    @foreach ($section['steps'] as $etape)
                        <li>{{ str_replace(':minutes', $minutes, $etape) }}</li>
                    @endforeach
                </ol>
            </section>
        @endforeach

        <section id="video">
            <h2><i class="fas fa-film" aria-hidden="true"></i>{{ __('aide.video') }}</h2>
            <video controls preload="metadata" playsinline poster="{{ asset('assets/admin/imgs/anac.jpg') }}">
                <source src="{{ \App\Support\VideoDemonstration::url() }}" type="video/mp4">
            </video>
        </section>
    </main>
</body>
</html>
