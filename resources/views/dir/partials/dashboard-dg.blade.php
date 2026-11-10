{{-- Tableau de bord DG : pilotage Direction Générale (autorisations, licences, opérateurs). --}}
<div class="anac-dash-hero">
    <div class="anac-dash-hero__content">
        <p class="anac-dash-hero__eyebrow">{{ __('trans.dashboard_dir', ['role' => 'DG']) }}</p>
        <h2 class="anac-dash-hero__title">{{ __('trans.dir_dash_dg_title') }}</h2>
        <p class="anac-dash-hero__meta">
            <i class="far fa-calendar-alt" aria-hidden="true"></i>
            {{ now()->format('d/m/Y') }}
            <span class="anac-dash-hero__dot" aria-hidden="true">&bull;</span>
            {{ __('trans.dir_dash_meta_fresh') }}
        </p>
    </div>

    <div class="anac-dash-hero__actions">
        <a href="{{ route('dir.sc') }}" class="btn anac-btn-accent">
            <i class="fas fa-signature" aria-hidden="true"></i>
            {{ __('trans.dir_dash_sign_documents') }}
        </a>
        <a href="{{ route('dir.demandeAutorisations') }}" class="btn anac-btn-ghost-light">
            <i class="fas fa-list" aria-hidden="true"></i>
            {{ __('trans.dir_dash_authorization_requests') }}
        </a>
    </div>
</div>

<div class="anac-kpi-grid">
    <article class="anac-kpi anac-kpi--blue">
        <span class="anac-kpi__icon"><i class="fas fa-file-contract" aria-hidden="true"></i></span>
        <p class="anac-kpi__value">{{ number_format((int) ($autorisations_stats['total'] ?? 0), 0, ',', ' ') }}</p>
        <p class="anac-kpi__label">{{ __('trans.dir_dash_authorization_requests') }}</p>
        <a class="anac-kpi__link" href="{{ route('dir.demandeAutorisations') }}">
            {{ __('trans.dir_dash_all_requests') }} <i class="fas fa-arrow-right" aria-hidden="true"></i>
        </a>
    </article>

    <article class="anac-kpi anac-kpi--green">
        <span class="anac-kpi__icon"><i class="fas fa-check-circle" aria-hidden="true"></i></span>
        <p class="anac-kpi__value">{{ number_format((int) ($autorisations_stats['valides'] ?? 0), 0, ',', ' ') }}</p>
        <p class="anac-kpi__label">{{ __('trans.dir_dash_validated') }}</p>
        <a class="anac-kpi__link" href="{{ route('dir.demandeAutorisations') }}?status_filter=service_approved">
            {{ __('trans.dir_dash_view_validated') }} <i class="fas fa-arrow-right" aria-hidden="true"></i>
        </a>
    </article>

    <article class="anac-kpi anac-kpi--amber">
        <span class="anac-kpi__icon"><i class="fas fa-file-excel" aria-hidden="true"></i></span>
        <p class="anac-kpi__value">{{ number_format((int) ($autorisations_stats['expirees'] ?? 0), 0, ',', ' ') }}</p>
        <p class="anac-kpi__label">{{ __('trans.dir_dash_authorizations_expired') }}</p>
        <a class="anac-kpi__link" href="{{ route('autorisations') }}">
            {{ __('trans.dir_dash_view_authorizations') }} <i class="fas fa-arrow-right" aria-hidden="true"></i>
        </a>
    </article>

    <article class="anac-kpi anac-kpi--navy">
        <span class="anac-kpi__icon"><i class="fas fa-id-card" aria-hidden="true"></i></span>
        <p class="anac-kpi__value">{{ number_format((int) ($licences_stats['total'] ?? 0), 0, ',', ' ') }}</p>
        <p class="anac-kpi__label">{{ __('trans.dir_dash_licenses_total') }}</p>
        <a class="anac-kpi__link" href="{{ route('dir.licences') }}">
            {{ __('trans.dir_dash_view_licenses') }} <i class="fas fa-arrow-right" aria-hidden="true"></i>
        </a>
    </article>

    <article class="anac-kpi anac-kpi--green">
        <span class="anac-kpi__icon"><i class="fas fa-user-check" aria-hidden="true"></i></span>
        <p class="anac-kpi__value">{{ number_format((int) ($licences_stats['valides'] ?? 0), 0, ',', ' ') }}</p>
        <p class="anac-kpi__label">{{ __('trans.dir_dash_licenses_valid') }}</p>
        <a class="anac-kpi__link" href="{{ route('dir.licences') }}">
            {{ __('trans.dir_dash_view_licenses') }} <i class="fas fa-arrow-right" aria-hidden="true"></i>
        </a>
    </article>

    <article class="anac-kpi anac-kpi--amber">
        <span class="anac-kpi__icon"><i class="fas fa-clock" aria-hidden="true"></i></span>
        <p class="anac-kpi__value">{{ number_format((int) ($licences_stats['expirant_bientot'] ?? 0), 0, ',', ' ') }}</p>
        <p class="anac-kpi__label">{{ __('trans.dir_dash_licenses_expiring') }}</p>
        <a class="anac-kpi__link" href="{{ route('dir.licences') }}">
            {{ __('trans.dir_dash_view_licenses') }} <i class="fas fa-arrow-right" aria-hidden="true"></i>
        </a>
    </article>
</div>

@if ((int) ($autorisations_stats['attente_signature'] ?? 0) > 0)
    <div class="anac-callout" role="status">
        <span class="anac-callout__icon"><i class="fas fa-signature" aria-hidden="true"></i></span>
        <div class="anac-callout__body">
            <p class="anac-callout__title">
                {{ __('trans.dir_dash_signing_title', ['count' => (int) $autorisations_stats['attente_signature']]) }}
            </p>
            <p class="anac-callout__text">{{ __('trans.dir_dash_signing_text') }}</p>
        </div>
        <a href="{{ route('dir.sc') }}" class="btn btn-sm btn-warning">
            {{ __('trans.dir_dash_sign_documents') }}
        </a>
    </div>
@endif
