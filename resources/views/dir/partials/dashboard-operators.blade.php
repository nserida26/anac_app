{{-- Statistiques des opérateurs (DG & DSV) : contenu et comportements inchangés, habillage ANAC. --}}
<div class="card anac-stats">
    <div class="card-header">
        <span class="anac-card-head">
            <span class="anac-card-head__icon"><i class="fas fa-chart-line" aria-hidden="true"></i></span>
            <span class="anac-stats__heading">
                <span class="anac-card-head__title">{{ __('trans.dir_dash_operators') }}</span>
                <span class="anac-stats__subtitle">{{ __('trans.dir_dash_operators_subtitle') }}</span>
            </span>
        </span>
        <span class="anac-card-head__actions">
            <button type="button" class="btn btn-sm btn-light" data-toggle="modal" data-target="#infoModal">
                <i class="fas fa-info-circle" aria-hidden="true"></i> {{ __('trans.dir_dash_info') }}
            </button>
        </span>
    </div>
    <div class="card-body">
        <div class="anac-kpi-grid">
            <article class="anac-kpi anac-kpi--blue">
                <span class="anac-kpi__icon"><i class="fas fa-building" aria-hidden="true"></i></span>
                <p class="anac-kpi__value">{{ $compagnies->count() }}</p>
                <p class="anac-kpi__label">{{ __('trans.dir_dash_operators_count') }}</p>
            </article>

            <article class="anac-kpi anac-kpi--green">
                <span class="anac-kpi__icon"><i class="fas fa-hand-holding-usd" aria-hidden="true"></i></span>
                <p class="anac-kpi__value">{{ number_format($compagnies->sum('total_recettes'), 0, ',', ' ') }}</p>
                <p class="anac-kpi__label">{{ __('trans.dir_dash_operators_revenue') }} (MRU)</p>
            </article>

            <article class="anac-kpi anac-kpi--amber">
                <span class="anac-kpi__icon"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i></span>
                <p class="anac-kpi__value">{{ $compagnies->where('depasse_plafond', 1)->count() }}</p>
                <p class="anac-kpi__label">{{ __('trans.dir_dash_operators_over') }}</p>
            </article>

            <article class="anac-kpi anac-kpi--navy">
                <span class="anac-kpi__icon"><i class="fas fa-percentage" aria-hidden="true"></i></span>
                <p class="anac-kpi__value">{{ number_format($compagnies->where('depasse_plafond', 1)->avg('pourcentage_plafond') ?? 0, 1) }}%</p>
                <p class="anac-kpi__label">{{ __('trans.dir_dash_operators_avg') }}</p>
            </article>
        </div>

        <div class="table-responsive">
            <table class="table table-striped table-hover anac-stats__table" id="compagniesTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('trans.dir_dash_col_company') }}</th>
                        <th>{{ __('trans.dir_dash_col_wallet') }}</th>
                        <th>{{ __('trans.dir_dash_col_ceiling') }}</th>
                        <th>{{ __('trans.dir_dash_col_revenue') }}</th>
                        <th>{{ __('trans.dir_dash_col_percent') }}</th>
                        <th>{{ __('trans.status') }}</th>
                        <th>{{ __('trans.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($compagnies as $index => $compagny)
                        @php
                            $pourcentage = round($compagny->pourcentage_plafond, 1);
                            $depassePlafond = $compagny->depasse_plafond == 1;
                            $progressBarColor = $depassePlafond ? 'bg-danger' : ($pourcentage > 80 ? 'bg-warning' : 'bg-success');
                            $statusClass = $depassePlafond ? 'badge-danger' : ($pourcentage > 80 ? 'badge-warning' : 'badge-success');
                            $statusText = $depassePlafond
                                ? __('trans.dir_dash_status_over')
                                : ($pourcentage > 80 ? __('trans.dir_dash_status_risk') : __('trans.dir_dash_status_normal'));
                        @endphp
                        <tr class="{{ $depassePlafond ? 'table-danger' : '' }}">
                            <td>{{ $index + 1 }}</td>
                            <td>
                                <strong>{{ $compagny->nom_entreprise }}</strong>
                                @if ($depassePlafond)
                                    <span class="float-right">
                                        <i class="fas fa-exclamation-circle text-danger"
                                           title="{{ __('trans.dir_dash_info_over_hint') }}"></i>
                                    </span>
                                @endif
                            </td>
                            <td>{{ number_format($compagny->panier, 0, ',', ' ') }}</td>
                            <td>{{ number_format($compagny->plafond, 0, ',', ' ') }}</td>
                            <td>
                                <strong>{{ number_format($compagny->total_recettes, 0, ',', ' ') }}</strong>
                                @if ($depassePlafond)
                                    <br>
                                    <small class="text-danger">
                                        <i class="fas fa-arrow-up" aria-hidden="true"></i>
                                        +{{ number_format($compagny->total_recettes - $compagny->plafond, 0, ',', ' ') }}
                                    </small>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex align-items-center" style="gap: 0.5rem;">
                                    <span class="font-weight-bold">{{ $pourcentage }}%</span>
                                    <div class="progress flex-grow-1">
                                        <div class="progress-bar {{ $progressBarColor }}"
                                             style="width: {{ min($pourcentage, 100) }}%"
                                             role="progressbar"
                                             aria-valuenow="{{ $pourcentage }}"
                                             aria-valuemin="0"
                                             aria-valuemax="100">
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge {{ $statusClass }} badge-pill">
                                    {{ $statusText }}
                                </span>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-info"
                                            onclick="showCompagnyDetails({{ $compagny->compagnie_id }})"
                                            title="{{ __('trans.dir_dash_view_details') }}">
                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                    </button>
                                    @if ($depassePlafond)
                                        <button type="button" class="btn btn-warning"
                                                onclick="sendReminder({{ $compagny->compagnie_id }})"
                                                title="{{ __('trans.dir_dash_send_reminder') }}">
                                            <i class="fas fa-bell" aria-hidden="true"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-light">
                        <td colspan="3"><strong>{{ __('trans.dir_dash_total_row') }}</strong></td>
                        <td><strong>{{ number_format($compagnies->sum('plafond'), 0, ',', ' ') }}</strong></td>
                        <td><strong>{{ number_format($compagnies->sum('total_recettes'), 0, ',', ' ') }}</strong></td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<!-- Modal Info -->
<div class="modal fade" id="infoModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-info-circle text-primary" aria-hidden="true"></i> {{ __('trans.dir_dash_info') }}
                </h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <h6><i class="fas fa-lightbulb" aria-hidden="true"></i> {{ __('trans.dir_dash_info_legend') }}</h6>
                    <ul>
                        <li><span class="badge badge-success">{{ __('trans.dir_dash_status_normal') }}</span> : {{ __('trans.dir_dash_info_normal_hint') }}</li>
                        <li><span class="badge badge-warning">{{ __('trans.dir_dash_status_risk') }}</span> : {{ __('trans.dir_dash_info_risk_hint') }}</li>
                        <li><span class="badge badge-danger">{{ __('trans.dir_dash_status_over') }}</span> : {{ __('trans.dir_dash_info_over_hint') }}</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal pour les détails -->
<div class="modal fade" id="detailsModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('trans.dir_dash_operator_details') }}</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body" id="detailsModalContent">
                <!-- Contenu chargé via AJAX -->
            </div>
        </div>
    </div>
</div>

@push('custom')
<script>
    var operatorsReminderConfirm = @json(__('trans.dir_dash_reminder_confirm'));

    // Fonctions pour les détails des opérateurs
    function showCompagnyDetails(compagnieId) {
        $.ajax({
            url: "{{ route('compagny.details') }}",
            method: 'GET',
            data: { compagnie_id: compagnieId },
            success: function(response) {
                $('#detailsModalContent').html(response);
                $('#detailsModal').modal('show');
            }
        });
    }

    function sendReminder(compagnieId) {
        if (confirm(operatorsReminderConfirm)) {
            $.ajax({
                url: "{{ route('compagny.send.reminder') }}",
                method: 'POST',
                data: {
                    compagnie_id: compagnieId,
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    toastr.success(@json(__('trans.dir_dash_reminder_sent')));
                },
                error: function() {
                    toastr.error(@json(__('trans.dir_dash_reminder_error')));
                }
            });
        }
    }
</script>
@endpush
