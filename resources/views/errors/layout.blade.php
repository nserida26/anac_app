<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') — @yield('title') | ANAC</title>
    <link href="{{ asset('assets/admin/imgs/logo.png') }}" rel="icon" type="image/png">
    <link rel="stylesheet" href="{{ asset('assets/admin/plugins/fontawesome-free/css/all.min.css') }}">

    <style>
        :root {
            --anac-primary: #0d2137;
            --anac-primary-light: #1a3a5c;
            --anac-accent: #c8a951;
            --anac-white: #ffffff;
            --anac-gray-200: #e9ecef;
            --anac-gray-600: #6c757d;
            --anac-radius: 16px;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
            font-family: 'Source Sans Pro', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: #343a40;
            background:
                radial-gradient(circle at 15% 20%, rgba(200, 169, 81, 0.18) 0%, transparent 45%),
                radial-gradient(circle at 85% 80%, rgba(200, 169, 81, 0.12) 0%, transparent 40%),
                linear-gradient(135deg, var(--anac-primary) 0%, var(--anac-primary-light) 100%);
        }

        .anac-error-card {
            width: 100%;
            max-width: 560px;
            background: var(--anac-white);
            border-radius: var(--anac-radius);
            box-shadow: 0 18px 50px rgba(0, 0, 0, 0.22);
            padding: 2.25rem 2rem 1.9rem;
            text-align: center;
        }

        .anac-error-brand {
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
            margin-bottom: 1.4rem;
            font-weight: 700;
            letter-spacing: 0.12em;
            font-size: 0.8rem;
            text-transform: uppercase;
            color: var(--anac-primary);
        }

        .anac-error-brand img {
            width: 34px;
            height: 34px;
            object-fit: contain;
        }

        .anac-error-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 68px;
            height: 68px;
            border-radius: 50%;
            margin-bottom: 1rem;
            background: rgba(200, 169, 81, 0.14);
            color: var(--anac-accent);
            font-size: 1.6rem;
        }

        .anac-error-code {
            margin: 0;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 3rem;
            font-weight: 700;
            line-height: 1;
            letter-spacing: 0.08em;
            color: var(--anac-primary);
        }

        .anac-error-divider {
            width: 56px;
            height: 3px;
            margin: 1rem auto 1.1rem;
            border-radius: 999px;
            background: var(--anac-accent);
        }

        .anac-error-title {
            margin: 0 0 0.5rem;
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--anac-primary);
        }

        .anac-error-message {
            margin: 0 auto 1.6rem;
            max-width: 420px;
            font-size: 0.95rem;
            line-height: 1.55;
            color: var(--anac-gray-600);
        }

        .anac-error-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 0.6rem;
        }

        .anac-error-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.6rem 1.15rem;
            border-radius: 8px;
            border: 1px solid transparent;
            font-size: 0.9rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .anac-error-btn--primary {
            background: var(--anac-primary);
            border-color: var(--anac-primary);
            color: var(--anac-white);
        }

        .anac-error-btn--primary:hover {
            background: var(--anac-primary-light);
            border-color: var(--anac-primary-light);
            color: var(--anac-white);
        }

        .anac-error-btn--ghost {
            background: transparent;
            border-color: var(--anac-gray-200);
            color: var(--anac-primary);
        }

        .anac-error-btn--ghost:hover {
            background: #f8f9fa;
            border-color: #ced4da;
        }

        .anac-error-footer {
            margin-top: 1.5rem;
            font-size: 0.78rem;
            letter-spacing: 0.06em;
            color: rgba(255, 255, 255, 0.65);
        }

        .anac-error-footer strong {
            color: rgba(255, 255, 255, 0.85);
            font-weight: 600;
        }

        @media (max-width: 480px) {
            .anac-error-card {
                padding: 1.75rem 1.25rem 1.5rem;
            }

            .anac-error-code {
                font-size: 2.4rem;
            }
        }
    </style>
</head>

<body>
    <main class="anac-error-card" role="alert">
        <div class="anac-error-brand">
            <img src="{{ asset('assets/admin/imgs/logo.png') }}" alt="ANAC">
            <span>ANAC</span>
        </div>

        <div class="anac-error-icon">
            <i class="@yield('icon', 'fas fa-triangle-exclamation')" aria-hidden="true"></i>
        </div>

        <p class="anac-error-code">@yield('code')</p>
        <div class="anac-error-divider"></div>
        <h1 class="anac-error-title">@yield('title')</h1>
        <p class="anac-error-message">@yield('message')</p>

        <div class="anac-error-actions">
            <a href="{{ url('/') }}" class="anac-error-btn anac-error-btn--primary">
                <i class="fas fa-house" aria-hidden="true"></i> @lang('trans.home')
            </a>
            <button type="button" class="anac-error-btn anac-error-btn--ghost" onclick="history.back()">
                <i class="fas fa-arrow-left" aria-hidden="true"></i> @lang('trans.back')
            </button>
        </div>
    </main>

    <footer class="anac-error-footer">
        <strong>ANAC</strong> — @lang('trans.error_authority') &middot; {{ date('Y') }}
    </footer>
</body>

</html>
