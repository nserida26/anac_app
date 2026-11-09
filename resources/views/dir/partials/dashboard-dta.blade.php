{{-- Tableau de bord DTA : synthèse opérationnelle des demandes d'autorisation. --}}
<div class="anac-dash-hero">
    <div class="anac-dash-hero__content">
        <p class="anac-dash-hero__eyebrow">@lang('trans.dashboard_dir', ['role' => 'DTA'])</p>
        <h2 class="anac-dash-hero__title">Pilotage des autorisations</h2>
        <p class="anac-dash-hero__meta">
            <i class="far fa-calendar-alt" aria-hidden="true"></i>
            {{ now()->format('d/m/Y') }}
            <span class="anac-dash-hero__dot" aria-hidden="true">&bull;</span>
            Données actualisées automatiquement
        </p>
    </div>

    <div class="anac-dash-hero__actions">
        <a href="{{ route('dir.demandeAutorisations') }}?status_filter=pending" class="btn anac-btn-accent">
            <i class="fas fa-tasks" aria-hidden="true"></i>
            Traiter les demandes
            @if ((int) ($demandes_en_attente ?? 0) > 0)
                <span class="anac-dash-hero__count">{{ $demandes_en_attente }}</span>
            @endif
        </a>
        <a href="{{ route('dir.demandeAutorisations') }}" class="btn anac-btn-ghost-light">
            <i class="fas fa-list" aria-hidden="true"></i>
            Toutes les demandes
        </a>
    </div>
</div>

<div class="anac-kpi-grid">
    <article class="anac-kpi anac-kpi--blue">
        <span class="anac-kpi__icon"><i class="fas fa-file-contract" aria-hidden="true"></i></span>
        <p class="anac-kpi__value">{{ number_format((int) ($autorisations_stats['total'] ?? 0), 0, ',', ' ') }}</p>
        <p class="anac-kpi__label">Demandes reçues</p>
        <a class="anac-kpi__link" href="{{ route('dir.demandeAutorisations') }}">
            Toutes les demandes <i class="fas fa-arrow-right" aria-hidden="true"></i>
        </a>
    </article>

    <article class="anac-kpi anac-kpi--green">
        <span class="anac-kpi__icon"><i class="fas fa-check-circle" aria-hidden="true"></i></span>
        <p class="anac-kpi__value">{{ number_format((int) ($autorisations_stats['valides'] ?? 0), 0, ',', ' ') }}</p>
        <p class="anac-kpi__label">Demandes validées</p>
        <a class="anac-kpi__link" href="{{ route('dir.demandeAutorisations') }}?status_filter=service_approved">
            Voir les validées <i class="fas fa-arrow-right" aria-hidden="true"></i>
        </a>
    </article>

    <article class="anac-kpi anac-kpi--amber">
        <span class="anac-kpi__icon"><i class="fas fa-clock" aria-hidden="true"></i></span>
        <p class="anac-kpi__value">{{ number_format((int) ($autorisations_stats['en_cours'] ?? 0), 0, ',', ' ') }}</p>
        <p class="anac-kpi__label">En cours de traitement</p>
        <a class="anac-kpi__link" href="{{ route('dir.demandeAutorisations') }}?status_filter=pending">
            À traiter <i class="fas fa-arrow-right" aria-hidden="true"></i>
        </a>
    </article>

    <article class="anac-kpi anac-kpi--navy">
        <span class="anac-kpi__icon"><i class="fas fa-signature" aria-hidden="true"></i></span>
        <p class="anac-kpi__value">{{ number_format((int) ($autorisations_stats['attente_signature'] ?? 0), 0, ',', ' ') }}</p>
        <p class="anac-kpi__label">Autorisations à signer</p>
        <a class="anac-kpi__link" href="{{ route('dir.sc') }}">
            Signer <i class="fas fa-arrow-right" aria-hidden="true"></i>
        </a>
    </article>
</div>

@if ((int) ($demandes_en_attente ?? 0) > 0)
    <div class="anac-callout" role="status">
        <span class="anac-callout__icon"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i></span>
        <div class="anac-callout__body">
            <p class="anac-callout__title">{{ $demandes_en_attente }} demande(s) en attente de traitement</p>
            <p class="anac-callout__text">Traitez-les pour permettre aux opérateurs de poursuivre leur parcours.</p>
        </div>
        <a href="{{ route('dir.demandeAutorisations') }}?status_filter=pending" class="btn btn-sm btn-warning">
            Voir les demandes
        </a>
    </div>
@endif
