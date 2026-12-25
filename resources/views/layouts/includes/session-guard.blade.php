{{-- Expiration après inactivité et protection contre le bouton « Retour » : à inclure avant </body>. --}}
@auth
    <script src="{{ asset('js/session-guard.js') }}?v={{ @filemtime(public_path('js/session-guard.js')) ?: 1 }}"
            data-timeout="{{ \App\Http\Middleware\ExpireInactiveSession::delaiMinutes() * 60 }}"
            data-activity-url="{{ route('session.activite') }}"
            data-expired-url="{{ route('session.expiree') }}"
            data-token="{{ csrf_token() }}"></script>
@endauth
