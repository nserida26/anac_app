@extends('layouts.admin')

@section('title')
    @lang('trans.dashboard_admin')
@endsection

@section('contentheader')
    @lang('trans.dashboard_admin')
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            {{-- ═══ Bandeau de pilotage ═══ --}}
            <div class="anac-dash-hero">
                <div class="anac-dash-hero__content">
                    <p class="anac-dash-hero__eyebrow">@lang('trans.admin_dash_eyebrow')</p>
                    <h2 class="anac-dash-hero__title">@lang('trans.admin_dash_title')</h2>
                    <p class="anac-dash-hero__meta">
                        <i class="far fa-calendar-alt" aria-hidden="true"></i>
                        {{ now()->format('d/m/Y') }}
                        <span class="anac-dash-hero__dot" aria-hidden="true">&bull;</span>
                        {{ __('trans.dir_dash_meta_fresh') }}
                    </p>
                </div>

                <div class="anac-dash-hero__actions">
                    @can('manage-vi')
                        <a href="{{ route('demandeAutorisations') }}" class="btn anac-btn-accent">
                            <i class="fas fa-tasks" aria-hidden="true"></i>
                            {{ __('trans.dir_dash_process_requests') }}
                            @if ((int) ($demandes_en_attente ?? 0) > 0)
                                <span class="anac-dash-hero__count">{{ $demandes_en_attente }}</span>
                            @endif
                        </a>
                    @endcan
                    @if (auth()->user()->can('manage-vi') || auth()->user()->can('manage-dsv'))
                        <a href="{{ route('admin.sc') }}" class="btn anac-btn-ghost-light">
                            <i class="fas fa-signature" aria-hidden="true"></i>
                            {{ __('trans.dir_dash_sign_documents') }}
                        </a>
                    @endif
                </div>
            </div>

            {{-- ═══ Indicateurs ═══ --}}
            <div class="anac-kpi-grid">
                @can('manage-dsv')
                    <article class="anac-kpi anac-kpi--navy">
                        <span class="anac-kpi__icon"><i class="fas fa-users" aria-hidden="true"></i></span>
                        <p class="anac-kpi__value" id="nombreDemandeurs">
                            {{ number_format((int) $nombreDemandeurs, 0, ',', ' ') }}</p>
                        <p class="anac-kpi__label">@lang('trans.admin_dash_applicants')</p>
                        <a class="anac-kpi__link" href="{{ route('demandeurs') }}">
                            @lang('trans.applicants') <i class="fas fa-arrow-right" aria-hidden="true"></i>
                        </a>
                    </article>
                @endcan

                @can('manage-vi')
                    <article class="anac-kpi anac-kpi--blue">
                        <span class="anac-kpi__icon"><i class="fas fa-file-contract" aria-hidden="true"></i></span>
                        <p class="anac-kpi__value">{{ number_format((int) ($autorisations_stats['total'] ?? 0), 0, ',', ' ') }}</p>
                        <p class="anac-kpi__label">{{ __('trans.dir_dash_authorization_requests') }}</p>
                        <a class="anac-kpi__link" href="{{ route('demandeAutorisations') }}">
                            {{ __('trans.dir_dash_all_requests') }} <i class="fas fa-arrow-right" aria-hidden="true"></i>
                        </a>
                    </article>

                    <article class="anac-kpi anac-kpi--green">
                        <span class="anac-kpi__icon"><i class="fas fa-check-circle" aria-hidden="true"></i></span>
                        <p class="anac-kpi__value">{{ number_format((int) ($autorisations_stats['valides'] ?? 0), 0, ',', ' ') }}</p>
                        <p class="anac-kpi__label">{{ __('trans.dir_dash_validated') }}</p>
                        <a class="anac-kpi__link" href="{{ route('autorisations') }}">
                            {{ __('trans.dir_dash_view_authorizations') }} <i class="fas fa-arrow-right" aria-hidden="true"></i>
                        </a>
                    </article>

                    <article class="anac-kpi anac-kpi--amber">
                        <span class="anac-kpi__icon"><i class="fas fa-clock" aria-hidden="true"></i></span>
                        <p class="anac-kpi__value">{{ number_format((int) ($autorisations_stats['en_cours'] ?? 0), 0, ',', ' ') }}</p>
                        <p class="anac-kpi__label">{{ __('trans.dir_dash_in_progress') }}</p>
                        <a class="anac-kpi__link" href="{{ route('demandeAutorisations') }}">
                            {{ __('trans.dir_dash_to_process') }} <i class="fas fa-arrow-right" aria-hidden="true"></i>
                        </a>
                    </article>

                    <article class="anac-kpi anac-kpi--navy">
                        <span class="anac-kpi__icon"><i class="fas fa-signature" aria-hidden="true"></i></span>
                        <p class="anac-kpi__value">{{ number_format((int) ($autorisations_stats['attente_signature'] ?? 0), 0, ',', ' ') }}</p>
                        <p class="anac-kpi__label">{{ __('trans.dir_dash_to_sign') }}</p>
                        <a class="anac-kpi__link" href="{{ route('admin.sc') }}">
                            {{ __('trans.dir_dash_sign') }} <i class="fas fa-arrow-right" aria-hidden="true"></i>
                        </a>
                    </article>
                @endcan
            </div>

            @can('manage-vi')
                @if ((int) ($demandes_en_attente ?? 0) > 0)
                    <div class="anac-callout" role="status">
                        <span class="anac-callout__icon"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i></span>
                        <div class="anac-callout__body">
                            <p class="anac-callout__title">
                                {{ __('trans.dir_dash_pending_title', ['count' => (int) $demandes_en_attente]) }}
                            </p>
                            <p class="anac-callout__text">{{ __('trans.dir_dash_pending_text') }}</p>
                        </div>
                        <a href="{{ route('demandeAutorisations') }}" class="btn btn-sm btn-warning">
                            {{ __('trans.dir_dash_view_requests') }}
                        </a>
                    </div>
                @endif
            @endcan

            {{-- ═══ Statistiques ═══ --}}
            @can('manage-vi')
                <div class="card anac-stats">
                    <div class="card-header">
                        <div class="anac-stats__heading">
                            <h3 class="card-title mb-0">Statistiques</h3>
                            <span class="anac-stats__subtitle">Répartition des demandes d'autorisation par type</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-3 col-6">
                                <p class="anac-stats__subtitle mb-1">Demandes d'autorisation</p>
                                <p class="anac-kpi__value mb-0">
                                    {{ number_format((int) ($autorisations_stats['total'] ?? 0), 0, ',', ' ') }}</p>
                            </div>
                            <div class="col-md-3 col-6">
                                <p class="anac-stats__subtitle mb-1">Validées</p>
                                <p class="anac-kpi__value mb-0">
                                    {{ number_format((int) ($autorisations_stats['valides'] ?? 0), 0, ',', ' ') }}</p>
                            </div>
                            <div class="col-md-3 col-6">
                                <p class="anac-stats__subtitle mb-1">En cours</p>
                                <p class="anac-kpi__value mb-0">
                                    {{ number_format((int) ($autorisations_stats['en_cours'] ?? 0), 0, ',', ' ') }}</p>
                            </div>
                            <div class="col-md-3 col-6">
                                <p class="anac-stats__subtitle mb-1">Autorisations expirées</p>
                                <p class="anac-kpi__value mb-0">
                                    {{ number_format((int) ($autorisations_stats['expirees'] ?? 0), 0, ',', ' ') }}</p>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table anac-table mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">Type</th>
                                        <th scope="col" class="text-right">Total</th>
                                        <th scope="col" class="text-right">Validées</th>
                                        <th scope="col" class="text-right">En cours</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($stats_par_type ?? [] as $stat)
                                        <tr>
                                            <td>{{ $stat->type ?? '—' }}</td>
                                            <td class="text-right">{{ number_format((int) $stat->total, 0, ',', ' ') }}
                                            </td>
                                            <td class="text-right">
                                                <span class="badge badge--success">{{ (int) $stat->valides }}</span>
                                            </td>
                                            <td class="text-right">
                                                <span class="badge badge--neutral">{{ (int) $stat->en_cours }}</span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4">
                                                <div class="anac-empty">
                                                    <i class="far fa-folder-open" aria-hidden="true"></i>
                                                    <p class="mb-0">@lang('trans.no_results')</p>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endcan

            {{-- ═══ Activité des demandes de licences ═══ --}}
            @can('manage-dsv')
                <div class="card anac-stats">
                    <div class="card-header">
                        <div class="anac-stats__heading">
                            <h3 class="card-title mb-0">@lang('trans.admin_dash_activity')</h3>
                            <span class="anac-stats__subtitle">@lang('trans.admin_dash_activity_subtitle')</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="anac-stats__panel mb-3">
                            <p class="anac-stats__subtitle mb-2">@lang('trans.admin_dash_by_day')</p>
                            <div class="anac-stats__chart">
                                <canvas id="chartJour" height="140"></canvas>
                            </div>
                        </div>
                        <div class="anac-stats__panel mb-3">
                            <p class="anac-stats__subtitle mb-2">@lang('trans.admin_dash_by_month')</p>
                            <div class="anac-stats__chart">
                                <canvas id="chartMois" height="140"></canvas>
                            </div>
                        </div>
                        <div class="anac-stats__panel">
                            <p class="anac-stats__subtitle mb-2">@lang('trans.admin_dash_by_year')</p>
                            <div class="anac-stats__chart">
                                <canvas id="chartAnnee" height="140"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            @endcan
        </div>
    </div>
@endsection

@push('script')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.0.0/dist/chart.min.js"></script>
    <script src="{{ asset('assets/admin/plugins/toastr/toastr.min.js') }}"></script>
@endpush

@push('custom')
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            let dashboardDataUrl = "{{ route('dashboard.data') }}";

            fetch(dashboardDataUrl)
                .then(response => response.json())
                .then(data => {
                    const demandeursEl = document.getElementById('nombreDemandeurs');
                    if (demandeursEl) {
                        const locale = document.documentElement.lang || 'fr';
                        demandeursEl.innerText = new Intl.NumberFormat(locale).format(data.nombreDemandeurs);
                    }

                    // Les graphiques n'existent que pour les rôles habilités (manage-dsv).
                    if (typeof Chart === 'undefined' || !document.getElementById('chartJour')) {
                        return;
                    }

                    const labelsJour = data.demandesParJour.map(d => d.date);
                    const traiteeJour = data.demandesParJour.map(d => d.traitees);
                    const nonTraiteeJour = data.demandesParJour.map(d => d.non_traitees);

                    const labelsMois = data.demandesParMois.map(d => d.mois);
                    const traiteeMois = data.demandesParMois.map(d => d.traitees);
                    const nonTraiteeMois = data.demandesParMois.map(d => d.non_traitees);

                    const labelsAnnee = data.demandesParAnnee.map(d => d.annee);
                    const traiteeAnnee = data.demandesParAnnee.map(d => d.traitees);
                    const nonTraiteeAnnee = data.demandesParAnnee.map(d => d.non_traitees);

                    function renderChart(canvasId, labels, dataTraitees, dataNonTraitees, labelX) {
                        new Chart(document.getElementById(canvasId), {
                            type: 'bar',
                            data: {
                                labels: labels,
                                datasets: [{
                                        label: 'Demandes Traitées',
                                        backgroundColor: '#1e7a47',
                                        data: dataTraitees
                                    },
                                    {
                                        label: 'Demandes Non Traitées',
                                        backgroundColor: '#9c7c1a',
                                        data: dataNonTraitees
                                    }
                                ]
                            },
                            options: {
                                responsive: true,
                                scales: {
                                    x: {
                                        title: {
                                            display: true,
                                            text: labelX
                                        }
                                    },
                                    y: {
                                        beginAtZero: true
                                    }
                                }
                            }
                        });
                    }

                    renderChart('chartJour', labelsJour, traiteeJour, nonTraiteeJour, 'Date');
                    renderChart('chartMois', labelsMois, traiteeMois, nonTraiteeMois, 'Mois');
                    renderChart('chartAnnee', labelsAnnee, traiteeAnnee, nonTraiteeAnnee, 'Année');
                })
                .catch(function(error) {
                    console.error('Tableau de bord : chargement des statistiques impossible.', error);
                });
        });
    </script>
@endpush
