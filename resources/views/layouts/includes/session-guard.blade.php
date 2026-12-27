{{-- Expiration après inactivité et protection contre le bouton « Retour » : à inclure avant </body>. --}}
@auth
    {{-- Styles placés ici : les gabarits qui incluent ce fichier n'ont pas de feuille commune. --}}
    <style>
        .session-warning { position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 20000; display: flex; align-items: center; justify-content: center; padding: 1rem; background: rgba(13, 33, 55, .6); }
        .session-warning[hidden] { display: none; }
        .session-warning__box { width: 100%; max-width: 400px; padding: 1.75rem; border-radius: 12px; background: #fff; color: #343a40; text-align: center; box-shadow: 0 8px 40px rgba(0, 0, 0, .3); }
        .session-warning__box h2 { margin: 0 0 .75rem; color: #0d2137; font-size: 1.25rem; font-weight: 600; }
        .session-warning__box p { margin: 0 0 .5rem; }
        .session-warning__countdown { color: #0d2137; font-size: 2.25rem; font-weight: 700; font-variant-numeric: tabular-nums; }
        .session-warning__box button { width: 100%; margin-top: .75rem; padding: .7rem 1rem; border: 0; border-radius: 8px; background: #0d2137; color: #fff; font-weight: 600; cursor: pointer; }
        .session-warning__box button:focus { outline: 3px solid #c8a951; outline-offset: 2px; }
        @media print { .session-warning { display: none; } }
    </style>
    <div id="sessionWarning" class="session-warning" role="alertdialog" aria-modal="true"
         aria-labelledby="sessionWarningTitle" aria-describedby="sessionWarningText" hidden>
        <div class="session-warning__box">
            <h2 id="sessionWarningTitle">{{ __('auth.expiration.title') }}</h2>
            <div id="sessionWarningText">
                <p>{{ __('auth.expiration.message') }}</p>
                <p id="sessionWarningCountdown" class="session-warning__countdown"></p>
                <p>{{ __('auth.expiration.help') }}</p>
            </div>
            <button type="button" id="sessionWarningStay">{{ __('auth.expiration.stay') }}</button>
        </div>
    </div>
    <script src="{{ asset('js/session-guard.js') }}?v={{ @filemtime(public_path('js/session-guard.js')) ?: 1 }}"
            data-timeout="{{ \App\Http\Middleware\ExpireInactiveSession::delaiMinutes() * 60 }}"
            data-activity-url="{{ route('session.activite') }}"
            data-expired-url="{{ route('session.expiree') }}"
            data-token="{{ csrf_token() }}"></script>
@endauth
