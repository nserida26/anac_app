{{-- Bandeau « navigateur obsolète », masqué par défaut : à inclure avant </body>.
     z-index sous celui des fenêtres modales (1040+), pour ne pas masquer leurs boutons. --}}
<div id="browser-outdated" role="alert"
     style="display: none; position: fixed; left: 0; right: 0; bottom: 0; z-index: 1035; padding: 12px 16px; background: #fff3cd; color: #533f03; border-top: 2px solid #c8a951; text-align: center;">
    {{ __('aide.browser_outdated') }}
    <button type="button" id="browser-outdated-close"
            style="margin-left: 12px; padding: 4px 12px; background: transparent; color: inherit; border: 1px solid currentColor; border-radius: 4px; cursor: pointer;">{{ __('aide.close') }}</button>
</div>
<script src="{{ asset('js/browser-check.js') }}?v={{ @filemtime(public_path('js/browser-check.js')) ?: 1 }}"></script>
