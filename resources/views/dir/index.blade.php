@extends('dir.layouts.app')
@section('title')
    @lang('trans.dashboard_dir', ['role' => strtoupper(auth()->user()->getRoleNames()->first() ?? '')])
@endsection
@section('contentheader')
    @lang('trans.dashboard_dir', ['role' => strtoupper(auth()->user()->getRoleNames()->first() ?? '')])
@endsection
@section('contentheaderlink')
    @if (auth()->user()->hasRole('dsv'))
        <a href="{{ route('dsv') }}">
            @lang('trans.dashboard_dir', ['role' => strtoupper(auth()->user()->getRoleNames()->first() ?? '')]) </a>
    @endif
    @if (auth()->user()->hasRole('dg'))
        <a href="{{ route('dg') }}">
            @lang('trans.dashboard_dir', ['role' => strtoupper(auth()->user()->getRoleNames()->first() ?? '')])</a>
    @endif
    @if (auth()->user()->hasRole('dta'))
        <a href="{{ route('dta') }}">
            @lang('trans.dashboard_dir', ['role' => strtoupper(auth()->user()->getRoleNames()->first() ?? '')]) </a>
    @endif
    @if (auth()->user()->hasRole('dsna'))
        <a href="{{ route('dsna') }}">
            @lang('trans.dashboard_dir', ['role' => strtoupper(auth()->user()->getRoleNames()->first() ?? '')])</a>
    @endif
    @if (auth()->user()->hasRole('dsad'))
        <a href="{{ route('dsad') }}">
            @lang('trans.dashboard_dir', ['role' => strtoupper(auth()->user()->getRoleNames()->first() ?? '')])</a>
    @endif
@endsection
@section('contentheaderactive')
    @lang('trans.dashboard_dir', ['role' => strtoupper(auth()->user()->getRoleNames()->first() ?? '')])
@endsection

@push('css')
    <link rel="stylesheet" href="{{ asset('assets/admin/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
    <style>
        /* Lignes en dépassement de plafond dans le tableau des opérateurs. */
        .table-danger {
            background-color: #f8d7da !important;
        }
        .table-danger:hover {
            background-color: #f5c6cb !important;
        }
    </style>
    <style>
    /* Onglets de statistiques alignés sur la charte */
    .nav-tabs {
        border-bottom: 1px solid #e9ecef;
        gap: 0.25rem;
    }

    .nav-tabs .nav-link {
        border: none;
        border-bottom: 2px solid transparent;
        border-radius: 0;
        color: #6c757d;
        font-weight: 600;
        font-size: 0.875rem;
        padding: 0.65rem 0.9rem;
        transition: all 0.2s ease;
    }
    
    .nav-tabs .nav-link:hover {
        color: #0d2137;
        background-color: #f8f9fa;
        border-bottom-color: #ced4da;
    }
    
    .nav-tabs .nav-link.active {
        color: #0d2137;
        background-color: transparent;
        border-bottom-color: #c8a951;
    }

    .tab-content {
        border: none;
        padding: 1.25rem 0 0;
        background-color: transparent;
    }
    
    /* Style pour les tableaux dans les tabs */
    #typeTable, #licenceTable {
        font-size: 0.9rem;
    }
    
    #typeTable th, #licenceTable th {
        border-top: none;
        background-color: #f8f9fa;
        font-weight: 600;
    }
    
    /* Style pour les graphiques */
    canvas {
        max-height: 300px;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .nav-tabs .nav-link {
            font-size: 0.85rem;
            padding: 0.5rem 0.75rem;
        }
        
        .tab-content {
            padding: 1rem 0 0;
        }
        
        .row > [class*="col-"] {
            margin-bottom: 15px;
        }
    }
</style>
@endpush

@section('content')
    <div class="container-fluid">
        
        {{-- Tableau de bord DTA : contenu extrait dans un partial dédié. --}}
        @if (auth()->user()->hasRole('dta'))
            @include('dir.partials.dashboard-dta')
        @endif

        {{-- Tableau de bord DG : contenu extrait dans un partial dédié. --}}
        @if (auth()->user()->hasRole('dg'))
            @include('dir.partials.dashboard-dg')
        @endif

        {{-- Statistiques des opérateurs (DG & DSV) : partial partagé. --}}
        @if ((auth()->user()->hasRole('dg') || auth()->user()->hasRole('dsv')) && isset($compagnies))
            @include('dir.partials.dashboard-operators')
        @endif

@if (auth()->user()->hasRole('dsv') || auth()->user()->hasRole('dg') || auth()->user()->hasRole('dta'))
    <div class="row justify-content-center mt-4">
        <div class="col-md-12">
            <div class="card anac-stats">
                <div class="card-header">
                    <span class="anac-card-head">
                        <span class="anac-card-head__icon"><i class="fas fa-chart-bar" aria-hidden="true"></i></span>
                        <span class="anac-stats__heading">
                            <span class="anac-card-head__title">Statistiques globales des demandes</span>
                            <span class="anac-stats__subtitle">Activité des demandes par jour, mois, année et type d'autorisation</span>
                        </span>
                    </span>
                    <span class="anac-stats__total">
                        <i class="fas fa-users" aria-hidden="true"></i>
                        <span>@lang('trans.total_applicants')</span>
                        <strong id="nombreDemandeurs">0</strong>
                    </span>
                </div>
                <div class="card-body">

                    <!-- Tabs pour les différents types de graphiques -->
                    <ul class="nav nav-tabs anac-stats__tabs" id="statisticsTabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="daily-tab" data-toggle="tab" href="#daily" role="tab">
                                <i class="fas fa-calendar-day" aria-hidden="true"></i> <span>Par jour</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="monthly-tab" data-toggle="tab" href="#monthly" role="tab">
                                <i class="fas fa-calendar-alt" aria-hidden="true"></i> <span>Par mois</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="yearly-tab" data-toggle="tab" href="#yearly" role="tab">
                                <i class="fas fa-calendar" aria-hidden="true"></i> <span>Par année</span>
                            </a>
                        </li>
                        @if(auth()->user()->hasRole('dta') || auth()->user()->hasRole('dg'))
                        <li class="nav-item">
                            <a class="nav-link" id="type-tab" data-toggle="tab" href="#type" role="tab">
                                <i class="fas fa-plane" aria-hidden="true"></i> <span>Par type (DTA)</span>
                            </a>
                        </li>
                        @endif
                        @if(auth()->user()->hasRole('dsv') || auth()->user()->hasRole('dg'))
                        <li class="nav-item">
                            <a class="nav-link" id="licence-tab" data-toggle="tab" href="#licence" role="tab">
                                <i class="fas fa-id-card" aria-hidden="true"></i> <span>Licences (DSV)</span>
                            </a>
                        </li>
                        @endif
                    </ul>

                    <!-- Contenu des tabs -->
                    <div class="tab-content anac-stats__panes" id="statisticsTabsContent">
                        <!-- Tab Par Jour -->
                        <div class="tab-pane fade show active" id="daily" role="tabpanel">
                            <div class="anac-stats__panel">
                                <div class="anac-stats__chart">
                                    <canvas id="chartJour" width="400" height="200"></canvas>
                                </div>
                                <p class="anac-stats__hint">
                                    <i class="fas fa-info-circle" aria-hidden="true"></i>
                                    <span>Statistiques des 7 derniers jours</span>
                                </p>
                            </div>
                        </div>

                        <!-- Tab Par Mois -->
                        <div class="tab-pane fade" id="monthly" role="tabpanel">
                            <div class="anac-stats__panel">
                                <div class="anac-stats__chart">
                                    <canvas id="chartMois" width="400" height="200"></canvas>
                                </div>
                                <p class="anac-stats__hint">
                                    <i class="fas fa-info-circle" aria-hidden="true"></i>
                                    <span>Statistiques de l'année en cours</span>
                                </p>
                            </div>
                        </div>

                        <!-- Tab Par Année -->
                        <div class="tab-pane fade" id="yearly" role="tabpanel">
                            <div class="anac-stats__panel">
                                <div class="anac-stats__chart">
                                    <canvas id="chartAnnee" width="400" height="200"></canvas>
                                </div>
                                <p class="anac-stats__hint">
                                    <i class="fas fa-info-circle" aria-hidden="true"></i>
                                    <span>Statistiques sur 5 ans</span>
                                </p>
                            </div>
                        </div>

                        <!-- Tab Par Type (DTA & DG) -->
                        @if(auth()->user()->hasRole('dta') || auth()->user()->hasRole('dg'))
                        <div class="tab-pane fade" id="type" role="tabpanel">
                            <div class="anac-stats__panel">
                                <div class="anac-stats__split">
                                    <div class="anac-stats__chart">
                                        <canvas id="chartTypeAutorisation" height="250"></canvas>
                                    </div>
                                    <div class="anac-stats__table-wrap">
                                        <div class="table-responsive">
                                            <table class="table table-sm table-hover anac-stats__table" id="typeTable">
                                                <thead>
                                                    <tr>
                                                        <th>Type d'autorisation</th>
                                                        <th>Total</th>
                                                        <th>Valides</th>
                                                        <th>Taux</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="typeTableBody">
                                                    <!-- Données chargées via JS -->
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                                <p class="anac-stats__hint">
                                    <i class="fas fa-info-circle" aria-hidden="true"></i>
                                    <span>Répartition des autorisations par type</span>
                                </p>
                            </div>
                        </div>
                        @endif

                        <!-- Tab Licences (DSV & DG) -->
                        @if(auth()->user()->hasRole('dsv') || auth()->user()->hasRole('dg'))
                        <div class="tab-pane fade" id="licence" role="tabpanel">
                            <div class="anac-stats__panel">
                                <div class="anac-stats__split">
                                    <div class="anac-stats__chart">
                                        <canvas id="chartLicenceStatus" height="250"></canvas>
                                    </div>
                                    <div class="anac-stats__table-wrap">
                                        <div class="table-responsive">
                                            <table class="table table-sm table-hover anac-stats__table" id="licenceTable">
                                                <thead>
                                                    <tr>
                                                        <th>Catégorie</th>
                                                        <th>Total</th>
                                                        <th>Valides</th>
                                                        <th>Expirant</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="licenceTableBody">
                                                    <!-- Données chargées via JS -->
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                                <p class="anac-stats__hint">
                                    <i class="fas fa-info-circle" aria-hidden="true"></i>
                                    <span>Statistiques des licences par catégorie</span>
                                </p>
                            </div>
                        </div>
                        @endif
                    </div>

                    <!-- Légende -->
                    <div class="anac-legend">
                        <span class="anac-legend__title"><i class="fas fa-key" aria-hidden="true"></i> Légende</span>
                        @if (auth()->user()->hasRole('dta') || auth()->user()->hasRole('dg'))
                            <span class="anac-legend__item"><span class="anac-legend__dot is-success" aria-hidden="true"></span> Traitées / valides</span>
                            <span class="anac-legend__item"><span class="anac-legend__dot is-danger" aria-hidden="true"></span> Non traitées / expirées</span>
                            <span class="anac-legend__item"><span class="anac-legend__dot is-warning" aria-hidden="true"></span> En cours / en attente</span>
                        @endif
                        @if (auth()->user()->hasRole('dsv') || auth()->user()->hasRole('dg'))
                            <span class="anac-legend__item"><span class="anac-legend__dot is-info" aria-hidden="true"></span> Licences expirant bientôt</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

    </div>

@endsection

@push('script')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.0.0/dist/chart.min.js"></script>
    <script src="{{ asset('assets/admin/plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/admin/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/admin/plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('assets/admin/plugins/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/admin/plugins/toastr/toastr.min.js') }}"></script>
@endpush

@push('custom')

<script>
    $(document).ready(function() {
        // Initialiser DataTables si nécessaire
        if ($.fn.DataTable) {
            $('.table').DataTable();
        }
    });
</script>
<script>
    $(document).ready(function() {
        // Initialiser les tabs
        $('#statisticsTabs a').on('click', function (e) {
            e.preventDefault();
            $(this).tab('show');
        });

        // Charger les données statistiques
        loadStatisticsData();
        
        // Actualiser les données toutes les 5 minutes
        setInterval(() => loadStatisticsData(true), 300000);
    });

    // enArrierePlan : rafraîchissement automatique, qui ne prolonge pas la session.
    function loadStatisticsData(enArrierePlan = false) {
        showLoading();
        
        fetch("{{ route('dir.data') }}", { headers: enArrierePlan ? { 'X-Passive-Refresh': '1' } : {} })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                hideLoading();
                
                // Vérifier si les données sont valides
                if (!data || typeof data !== 'object') {
                    throw new Error('Données invalides reçues du serveur');
                }
                
                // Mettre à jour le nombre de demandeurs
                if (document.getElementById('nombreDemandeurs')) {
                    document.getElementById('nombreDemandeurs').innerText = 
                        formatNumber(data.nombreDemandeurs || 0);
                }

                // Graphique des demandes par jour
                if (document.getElementById('chartJour') && data.demandesParJour) {
                    renderChart('chartJour', 
                        data.demandesParJour.map(d => d.date || ''),
                        data.demandesParJour.map(d => parseInt(d.traitees) || 0),
                        data.demandesParJour.map(d => parseInt(d.non_traitees) || 0),
                        'Demandes par jour'
                    );
                }

                // Graphique des demandes par mois
                if (document.getElementById('chartMois') && data.demandesParMois) {
                    renderChart('chartMois', 
                        data.demandesParMois.map(d => d.mois || ''),
                        data.demandesParMois.map(d => parseInt(d.traitees) || 0),
                        data.demandesParMois.map(d => parseInt(d.non_traitees) || 0),
                        'Demandes par mois'
                    );
                }

                // Graphique des demandes par année
                if (document.getElementById('chartAnnee') && data.demandesParAnnee) {
                    renderChart('chartAnnee', 
                        data.demandesParAnnee.map(d => d.annee || ''),
                        data.demandesParAnnee.map(d => parseInt(d.traitees) || 0),
                        data.demandesParAnnee.map(d => parseInt(d.non_traitees) || 0),
                        'Demandes par année'
                    );
                }

                // Graphique par type d'autorisation (DTA & DG)
                if (data.stats_par_type && document.getElementById('chartTypeAutorisation')) {
                    renderTypeChart(data.stats_par_type);
                    updateTypeTable(data.stats_par_type);
                }

                // Graphique des licences (DSV & DG)
                if (data.licences_par_categorie && document.getElementById('chartLicenceStatus')) {
                    renderLicenceChart(data.licences_par_categorie);
                    updateLicenceTable(data.licences_par_categorie);
                }
            })
            .catch(error => {
                hideLoading();
                console.error('Erreur lors du chargement des statistiques:', error);
                showErrorMessage('Impossible de charger les statistiques: ' + error.message);
            });
    }

    function formatNumber(num) {
        // Formater un nombre sans problème de fractionDigits
        if (isNaN(num) || num === null || num === undefined) {
            return '0';
        }
        
        const n = parseInt(num);
        if (isNaN(n)) {
            return '0';
        }
        
        // Formater avec séparateur de milliers
        return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }

    function renderChart(canvasId, labels, dataTraitees, dataNonTraitees, title) {
        const ctx = document.getElementById(canvasId);
        if (!ctx) return;
        
        // S'assurer que les données sont des nombres
        const safeDataTraitees = dataTraitees.map(d => parseInt(d) || 0);
        const safeDataNonTraitees = dataNonTraitees.map(d => parseInt(d) || 0);
        
        // Détruire le graphique existant s'il y en a un
        if (ctx.chart && typeof ctx.chart.destroy === 'function') {
            ctx.chart.destroy();
        }
        
        try {
            ctx.chart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Traités/Validés',
                        backgroundColor: '#28a745',
                        data: safeDataTraitees
                    },
                    {
                        label: 'Non traités/En attente',
                        backgroundColor: '#dc3545',
                        data: safeDataNonTraitees
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        title: {
                            display: true,
                            text: title,
                            font: {
                                size: 16
                            }
                        },
                        legend: {
                            display: true,
                            position: 'top'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return `${context.dataset.label}: ${formatNumber(context.raw)}`;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            title: {
                                display: true,
                                text: 'Période'
                            }
                        },
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Nombre'
                            },
                            ticks: {
                                callback: function(value) {
                                    return formatNumber(value);
                                }
                            }
                        }
                    }
                }
            });
        } catch (error) {
            console.error('Erreur création graphique:', error);
            showErrorMessage(`Erreur création graphique ${canvasId}: ${error.message}`);
        }
    }

    function renderTypeChart(stats) {
        const ctx = document.getElementById('chartTypeAutorisation');
        if (!ctx) return;
        
        if (ctx.chart && typeof ctx.chart.destroy === 'function') {
            ctx.chart.destroy();
        }
        
        const labels = stats.map(s => s.type || 'Non spécifié');
        const dataTotal = stats.map(s => parseInt(s.total) || 0);
        const dataValides = stats.map(s => parseInt(s.valides) || 0);
        const dataEnCours = stats.map(s => parseInt(s.en_cours) || 0);
        
        try {
            ctx.chart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Total',
                        backgroundColor: '#17a2b8',
                        data: dataTotal
                    },
                    {
                        label: 'Validées',
                        backgroundColor: '#28a745',
                        data: dataValides
                    },
                    {
                        label: 'En cours',
                        backgroundColor: '#ffc107',
                        data: dataEnCours
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        title: {
                            display: true,
                            text: 'Autorisations par type',
                            font: {
                                size: 16
                            }
                        },
                        legend: {
                            display: true,
                            position: 'top'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return `${context.dataset.label}: ${formatNumber(context.raw)}`;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            title: {
                                display: true,
                                text: 'Type d\'autorisation'
                            }
                        },
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Nombre d\'autorisations'
                            },
                            ticks: {
                                callback: function(value) {
                                    return formatNumber(value);
                                }
                            }
                        }
                    }
                }
            });
        } catch (error) {
            console.error('Erreur création graphique type:', error);
            showErrorMessage('Erreur création graphique par type');
        }
    }

    function updateTypeTable(stats) {
        const tbody = document.getElementById('typeTableBody');
        if (!tbody) return;
        
        let html = '';
        stats.forEach(stat => {
            const total = parseInt(stat.total) || 0;
            const valides = parseInt(stat.valides) || 0;
            const taux = total > 0 ? Math.round((valides / total) * 100) : 0;
            const colorClass = taux >= 80 ? 'success' : taux >= 50 ? 'warning' : 'danger';
            
            html += `
                <tr>
                    <td><strong>${stat.type || 'Non spécifié'}</strong></td>
                    <td>${formatNumber(total)}</td>
                    <td>
                        <span class="badge badge-${valides > 0 ? 'success' : 'secondary'}">
                            ${formatNumber(valides)}
                        </span>
                    </td>
                    <td>
                        <div class="progress" style="height: 20px;">
                            <div class="progress-bar bg-${colorClass}" 
                                 style="width: ${taux}%"
                                 role="progressbar">
                                ${taux}%
                            </div>
                        </div>
                    </td>
                </tr>
            `;
        });
        
        tbody.innerHTML = html;
    }

    function renderLicenceChart(stats) {
        const ctx = document.getElementById('chartLicenceStatus');
        if (!ctx) return;
        
        if (ctx.chart && typeof ctx.chart.destroy === 'function') {
            ctx.chart.destroy();
        }
        
        const labels = stats.map(s => s.categorie || 'Non spécifié');
        const dataValides = stats.map(s => parseInt(s.valides) || 0);
        const dataExpirant = stats.map(s => parseInt(s.expirant_soon) || 0);
        const dataExpirees = stats.map(s => parseInt(s.expirees) || 0);
        
        try {
            ctx.chart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Valides',
                        backgroundColor: '#28a745',
                        data: dataValides
                    },
                    {
                        label: 'Expirant bientôt',
                        backgroundColor: '#ffc107',
                        data: dataExpirant
                    },
                    {
                        label: 'Expirées/Bloquées',
                        backgroundColor: '#dc3545',
                        data: dataExpirees
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        title: {
                            display: true,
                            text: 'Statut des licences par catégorie',
                            font: {
                                size: 16
                            }
                        },
                        legend: {
                            display: true,
                            position: 'top'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return `${context.dataset.label}: ${formatNumber(context.raw)}`;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            title: {
                                display: true,
                                text: 'Catégorie de licence'
                            }
                        },
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Nombre de licences'
                            },
                            ticks: {
                                callback: function(value) {
                                    return formatNumber(value);
                                }
                            }
                        }
                    }
                }
            });
        } catch (error) {
            console.error('Erreur création graphique licences:', error);
            showErrorMessage('Erreur création graphique licences');
        }
    }

    function updateLicenceTable(stats) {
        const tbody = document.getElementById('licenceTableBody');
        if (!tbody) return;
        
        let html = '';
        stats.forEach(stat => {
            const total = parseInt(stat.total) || 0;
            const valides = parseInt(stat.valides) || 0;
            const expirant = parseInt(stat.expirant_soon) || 0;
            const tauxValidite = total > 0 ? Math.round((valides / total) * 100) : 0;
            
            html += `
                <tr>
                    <td><strong>${stat.categorie || 'Non spécifié'}</strong></td>
                    <td>${formatNumber(total)}</td>
                    <td>
                        <span class="badge badge-${valides > 0 ? 'success' : 'secondary'}">
                            ${formatNumber(valides)}
                        </span>
                    </td>
                    <td>
                        <span class="badge badge-${expirant > 0 ? 'warning' : 'secondary'}">
                            ${formatNumber(expirant)}
                        </span>
                    </td>
                </tr>
            `;
        });
        
        tbody.innerHTML = html;
    }

    function showLoading() {
        // Afficher un indicateur de chargement
        const loadingDiv = document.getElementById('statisticsLoading');
        if (!loadingDiv) {
            const div = document.createElement('div');
            div.id = 'statisticsLoading';
            div.className = 'text-center py-3';
            div.innerHTML = `
                <div class="spinner-border text-primary" role="status">
                    <span class="sr-only">Chargement...</span>
                </div>
                <p class="mt-2 text-muted">Chargement des statistiques...</p>
            `;
            const cardBody = document.querySelector('.card-body');
            if (cardBody) {
                cardBody.insertBefore(div, cardBody.firstChild);
            }
        }
    }

    function hideLoading() {
        const loadingDiv = document.getElementById('statisticsLoading');
        if (loadingDiv) {
            loadingDiv.remove();
        }
    }

    function showErrorMessage(message) {
        const errorDiv = document.getElementById('statisticsError');
        if (!errorDiv) {
            const div = document.createElement('div');
            div.id = 'statisticsError';
            div.className = 'alert alert-danger alert-dismissible fade show';
            div.innerHTML = `
                <i class="fas fa-exclamation-triangle"></i> ${message}
                <button type="button" class="close" data-dismiss="alert">
                    <span>&times;</span>
                </button>
            `;
            const cardBody = document.querySelector('.card-body');
            if (cardBody) {
                cardBody.insertBefore(div, cardBody.firstChild);
            }
        } else {
            errorDiv.querySelector('i').nextSibling.textContent = ' ' + message;
        }
        
        // Auto-remove après 10 secondes
        setTimeout(() => {
            if (errorDiv) {
                errorDiv.remove();
            }
        }, 10000);
    }
</script>
@endpush