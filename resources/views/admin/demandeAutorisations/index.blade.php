@extends('layouts.admin')

@section('title')
    @lang('trans.dashboard_admin')
@endsection

@section('contentheader')
    @lang('trans.dashboard_admin')
@endsection

@section('contentheaderlink')
    <a href="{{ route('demandeAutorisations') }}">
        @lang('trans.dashboard_admin')
    </a>
@endsection

@section('contentheaderactive')
    @lang('trans.dashboard_admin')
@endsection

@push('css')
    <link rel="stylesheet" href="{{ asset('assets/admin/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <style>
        .badge-submitted { background-color: #17a2b8; color: white; }
        .badge-under_review { background-color: #ffc107; color: black; }
        .badge-service_approved { background-color: #28a745; color: white; }
        .badge-paid { background-color: #007bff; color: white; }
        .badge-payment_confirmed { background-color: #20c997; color: white; }
        
        .badge-rejected { background-color: #dc3545; color: white; }
        .filter-section { margin-bottom: 20px; padding: 15px; background: #f8f9fa; border-radius: 5px; }
        .status-badge { cursor: pointer; transition: opacity 0.3s; }
        .status-badge:hover { opacity: 0.8; }
    </style>
@endpush

@section('content')
    <div class="container-fluid">
        @if($demandeAutorisations->isNotEmpty())
            <div class="row">
                <div class="col-md-12">
                    <!-- Filtres avancés -->
                    <div class="filter-section">
                        <div class="row">
                            <div class="col-md-3">
                                <label>@lang('trans.filter_by_status')</label>
                                <select id="etatFilter" class="form-control select2">
                                    <option value="">@lang('trans.all_statuses')</option>
                                    <option value="submitted">@lang('trans.submitted')</option>
                                    <option value="under_review">@lang('trans.under_review')</option>
                                    <option value="service_approved">@lang('trans.service_approved')</option>
                                    <option value="paid">@lang('trans.paid')</option>
                                    <option value="payment_confirmed">@lang('trans.payment_confirmed')</option>
                                    
                                    <option value="rejected">@lang('trans.rejected')</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label>@lang('trans.filter_by_date')</label>
                                <input type="text" id="dateRangeFilter" class="form-control" placeholder="Sélectionner une période">
                            </div>
                            
                            <div class="col-md-3">
                                <label>&nbsp;</label>
                                <button id="resetFilters" class="btn btn-secondary form-control">
                                    <i class="fas fa-undo"></i> @lang('trans.reset_filters')
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-file-alt mr-2"></i>@lang('trans.applications')
                                <span class="badge badge-primary ml-2">{{ $demandeAutorisations->count() }}</span>
                            </h3>
                            <div class="card-tools">
                                <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                    <i class="fas fa-minus"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped table-hover" id="applicationsTable">
                                    <thead>
                                        <tr>
                                            <th>@lang('trans.submission_date')</th>
                                            <th>@lang('trans.creation_date')</th>
                                            <th>@lang('trans.code')</th>
                                            <th>@lang('trans.type_application')</th>
                                            <th>@lang('trans.type_flight')</th>
                                            <th>@lang('trans.start_date')</th>
                                            <th>@lang('trans.end_date')</th>
                                            <th>@lang('trans.applicant')</th>
                                            <th>@lang('trans.plane')</th>
                                            <th>@lang('trans.status')</th>
                                            <th>@lang('trans.actions')</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($demandeAutorisations as $demande)
                                            @php
                                                $etat = $demande->etat_workflow;
                                                $canView = (optional($demande->etatDemande)->compagnie_cree_demande ?? false)
                                                    && ((optional($demande->etatDemande)->dta_annoter ?? false)
                                                        || (optional($demande->etatDemande)->dg_annoter_admin ?? false));
                                                // Même condition que le bouton "Tout Valider" de la fiche détail (show) :
                                                // aucune ligne rejetée, aucune autorisation déjà délivrée, pas déjà tout validé.
                                                $rowAutorisation = $demande->autorisation($demande->id);
                                                $canValidateAll = $canView
                                                    && empty($rowAutorisation)
                                                    && !$demande->hasInvalidComponents()
                                                    && !$demande->isFullyValidated();
                                                // Une fois toutes les lignes validées (Tout Valider ci-dessus, ou une
                                                // par une), la SRTA confirme le dossier via l'action srta_valider —
                                                // distincte de service_valider (déclenchable aussi par la DTA) : voir
                                                // authorizeWorkflowAction(). Sans ça, aucune fiche n'expose ce bouton
                                                // pour la SRTA, qui doit alors attendre la DTA (service_valider).
                                                $canSrtaValider = $canView
                                                    && auth()->user()->hasRole('admin')
                                                    && empty($rowAutorisation)
                                                    && !$demande->hasInvalidComponents()
                                                    && $demande->isFullyValidated()
                                                    && !(optional($demande->etatDemande)->srta_valider ?? false);
                                            @endphp
                                            <tr data-etat="{{ $etat }}" data-type="{{ $demande->type->id }}">
                                                <td data-order="{{ $demande->created_at ? strtotime($demande->created_at) : 0 }}">
                                                    {{ $demande->created_at ? $demande->created_at->format('d-m-Y H:i') : 'N/A' }}
                                                </td>
                                                <td data-order="{{ $demande->date_soumission ? strtotime($demande->date_soumission) : 0 }}">
                                                    {{ $demande->date_soumission ? \Carbon\Carbon::parse($demande->date_soumission)->format('d-m-Y H:i') : 'N/A' }}
                                                </td>
                                                <td><span class="badge badge-info">{{ $demande->code }}</span></td>
                                                <td>{{ $demande->type->libelle }}</td>
                                                <td>{{ $demande->typeVol->nom ?? 'N/A' }}</td>
                                                <td>{{ \Carbon\Carbon::parse($demande->date_debut)->format('d-m-Y') }}</td>
                                                <td>{{ \Carbon\Carbon::parse($demande->date_fin)->format('d-m-Y') }}</td>
                                                <td>
                                                    @if($demande->user && $demande->user->demandeur)
                                                        <strong>{{ strtoupper($demande->user->demandeur->np) }}</strong><br>
                                                        <small class="text-muted">{{ $demande->user->email }}</small>
                                                    @endif
                                                </td>
                                                <td>
                                                    @foreach($demande->avions as $avion)
                                                        <span class="badge badge-secondary">{{ $avion->immatriculation }}</span>
                                                    @endforeach
                                                </td>
                                                <td>
                                                    @php
                                                        $badgeClass = match($etat) {
                                                            'submitted' => 'badge-submitted',
                                                            'under_review' => 'badge-under_review',
                                                            'service_approved' => 'badge-service_approved',
                                                            'paid' => 'badge-paid',
                                                            'payment_confirmed' => 'badge-payment_confirmed',
                                                            
                                                            'rejected' => 'badge-rejected',
                                                            default => 'badge-secondary'
                                                        };
                                                    @endphp
                                                    <span class="badge {{ $badgeClass }} status-badge" 
                                                          onclick="filterByStatus('{{ $etat }}')"
                                                          title="@lang('trans.click_to_filter')">
                                                        {{ __("trans.{$etat}") }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        @if($canView)
                                                            <a href="{{ route('demandeAutorisations.show', $demande->id) }}" 
                                                               class="btn btn-info btn-sm" 
                                                               title="@lang('trans.view_details_hint')" aria-label="@lang('trans.view_details_hint')">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                        @endif

                                                        @if($demande->has_issues ?? false)
                                                            <button type="button"
                                                                    class="btn btn-warning btn-sm"
                                                                    data-toggle="modal"
                                                                    data-target="#issuesModal-{{ $demande->id }}"
                                                                    title="@lang('trans.view_issues_hint')" aria-label="@lang('trans.view_issues_hint')">
                                                                <i class="fas fa-exclamation-triangle"></i>
                                                            </button>
                                                        @endif

                                                        @if($canValidateAll)
                                                            <button type="button"
                                                                    class="btn btn-success btn-sm validate-all-btn"
                                                                    data-demande-id="{{ $demande->id }}"
                                                                    title="@lang('trans.validate_all_hint')" aria-label="@lang('trans.validate_all_hint')">
                                                                <i class="fas fa-check-double"></i>
                                                            </button>
                                                        @endif

                                                        @if($canSrtaValider)
                                                            <form action="{{ route('update-state', $demande->id) }}" method="POST" class="d-inline">
                                                                @csrf
                                                                <input type="hidden" name="action" value="srta_valider">
                                                                <input type="hidden" name="is_approved" value="1">
                                                                {{-- Icone dediee a la verification + libelle au survol. --}}
                                                                <button type="submit" class="btn btn-primary btn-sm"
                                                                        onclick="return confirm('@lang('trans.confirm_srta_validation')')"
                                                                        title="@lang('trans.confirm_srta_verification_hint')"
                                                                        aria-label="@lang('trans.confirm_srta_verification_hint')">
                                                                    <i class="fas fa-clipboard-check"></i>
                                                                </button>
                                                            </form>
                                                        @endif

                                                        @if(!empty($demande->autorisation($demande->id)))
                                                            <a target="_blank" 
                                                               href="{{ route('autorisations.print', $demande->autorisation($demande->id)) }}"
                                                               class="btn btn-primary btn-sm" 
                                                               title="@lang('trans.print_authorization_hint')" aria-label="@lang('trans.print_authorization_hint')">
                                                                <i class="fas fa-print"></i>
                                                            </a>
                                                        @endif

                                                        @if($demande->paiement && $demande->paiement->statut == 'on_hold')
                                                            <a href="{{ route('daf.invoiceAutorisation', $demande->paiement->id) }}"
                                                               class="btn btn-warning btn-sm"
                                                               target="_blank"
                                                               title="@lang('trans.view_invoice_hint')" aria-label="@lang('trans.view_invoice_hint')">
                                                                <i class="fas fa-file-invoice"></i>
                                                            </a>
                                                        @endif

                                                        {{-- Réinitialisation proposée tant que la demande est à l'étude. --}}
                                                        @if(optional($demande->etatDemande)->compagnie_cree_demande
                                                            && $demande->etat_workflow === 'under_review')
                                                            <form action="{{ route('update-state', $demande->id) }}" method="POST" class="d-inline" id="resetAdminForm-{{ $demande->id }}">
                                                                @csrf
                                                                <input type="hidden" name="action" value="reset_to_admin_stage">
                                                                <input type="hidden" name="motif" id="resetAdminMotif-{{ $demande->id }}">
                                                                <button type="button" class="btn btn-outline-secondary btn-sm"
                                                                        onclick="openResetStageModal('resetAdminForm-{{ $demande->id }}', 'resetAdminMotif-{{ $demande->id }}', '@lang('trans.confirm_reset_to_admin_stage')', { code: '{{ $demande->code }}' })"
                                                                        title="@lang('trans.reset_to_admin_stage_hint')" aria-label="@lang('trans.reset_to_admin_stage_hint')">
                                                                    <i class="fas fa-undo"></i>
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>

                                            <!-- Modal des Erreurs/Issues -->
                                            @if($demande->has_issues ?? false)
                                                @include('dir.demandeAutorisations.modals.issues', ['demande' => $demande])
                                            @endif
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="row">
                <div class="col-md-12">
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle fa-3x mb-3"></i>
                        <h4>@lang('trans.no_applications_found')</h4>
                        <p>@lang('trans.no_applications_available')</p>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection

@push('script')
    <script src="{{ asset('assets/admin/plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/admin/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/admin/plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('assets/admin/plugins/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/admin/plugins/select2/js/select2.full.min.js') }}"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.1/moment.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
@endpush

@include('dir.demandeAutorisations.partials.reset-modal')

@push('custom')
<script>
    function promptResetStage(formId, motifInputId, confirmMessage) {
        if (!confirm(confirmMessage)) {
            return false;
        }

        const motif = prompt("@lang('trans.enter_motif')", '');
        if (motif === null) {
            return false;
        }

        document.getElementById(motifInputId).value = motif.trim();
        document.getElementById(formId).submit();
    }

    // "Tout Valider" directement depuis la liste (même action que sur la fiche détail)
    $(document).on('click', '.validate-all-btn', function() {
        if (!confirm("@lang('trans.validate_all_confirmation')")) {
            return;
        }

        const $btn = $(this);
        $btn.prop('disabled', true);

        $.ajax({
            url: "{{ route('validate.all.items') }}",
            method: 'POST',
            data: {
                demande_id: $btn.data('demande-id'),
                _token: $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                toastr.success(response.message || "@lang('trans.success')");
                setTimeout(() => window.location.reload(), 1200);
            },
            error: function(xhr) {
                toastr.error(xhr.responseJSON?.message || "@lang('trans.error_occurred')");
                $btn.prop('disabled', false);
            }
        });
    });

    $(document).ready(function() {
        // Empêche la double-soumission d'une action de workflow (double-clic sur
        // "Valider"/"Valider SRTA"...), source possible de doublons de code_autorisation.
        $(document).on('submit', 'form', function() {
            $(this).find('button[type="submit"]').prop('disabled', true);
        });

        // Initialisation des Select2
        $('.select2').select2({
            theme: 'bootstrap4',
            width: '100%'
        });

        // Configuration de DataTable
        const table = $('#applicationsTable').DataTable({
            order: [[0, "desc"]],
            pageLength: 25,
            responsive: true,
            language: {
                url: "//cdn.datatables.net/plug-ins/1.13.6/i18n/fr-FR.json",
                search: "@lang('trans.search')",
                lengthMenu: "@lang('trans.show_entries')",
                info: "@lang('trans.showing_entries')"
            },
            columnDefs: [
                {
                    targets: [0, 1, 5, 6],
                    type: "date-eu"
                },
                {
                    targets: -1,
                    orderable: false,
                    searchable: false,
                    width: "120px"
                }
            ],
            dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>' +
                 '<"row"<"col-sm-12"tr>>' +
                 '<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
            initComplete: function() {
                // Appliquer les filtres initiaux
                applyFilters();
            }
        });

        // Filtre par état : la cellule n'affiche que le libellé traduit (ex. "Rejetée"),
        // donc on ne peut pas chercher la clé brute (ex. "rejected") dans le texte de la colonne.
        // On filtre plutôt sur l'attribut data-etat de la ligne, qui contient toujours la clé brute.
        let currentStatusFilter = '';
        $.fn.dataTable.ext.search.push(function(settings, searchData, dataIndex, rowData, counter) {
            if (settings.nTable.id !== 'applicationsTable') {
                return true;
            }
            if (!currentStatusFilter) {
                return true;
            }
            const row = table.row(dataIndex).node();
            return $(row).data('etat') === currentStatusFilter;
        });

        // Filtre par état
        $('#etatFilter').on('change', function() {
            currentStatusFilter = $(this).val();
            table.draw();
        });

        // Filtre par type
        $('#typeFilter').on('change', function() {
            const typeId = $(this).val();
            if (typeId) {
                table.column(3).search(typeId, false, false).draw();
            } else {
                table.column(3).search('').draw();
            }
        });

        // Réinitialiser les filtres
        $('#resetFilters').on('click', function() {
            $('#etatFilter').val('').trigger('change');
            $('#typeFilter').val('').trigger('change');
            $('#dateRangeFilter').val('');
            table.search('').columns().search('').draw();
        });

        // Fonction pour appliquer tous les filtres
        function applyFilters() {
            const urlParams = new URLSearchParams(window.location.search);
            const statusParam = urlParams.get('status');
            
            if (statusParam) {
                $('#etatFilter').val(statusParam).trigger('change');
            }
        }
    });

    // Fonction pour filtrer par statut
    window.filterByStatus = function(status) {
        $('#etatFilter').val(status).trigger('change');
        
        // Scroll jusqu'au tableau
        $('html, body').animate({
            scrollTop: $('#applicationsTable').offset().top - 100
        }, 500);
    };

    // Configuration de Toastr
    toastr.options = {
        closeButton: true,
        progressBar: true,
        positionClass: "toast-top-right",
        timeOut: 3000
    };

    @if(session('error'))
        toastr.error(@json(session('error')));
    @endif
    @if(session('success'))
        toastr.success(@json(session('success')));
    @endif
</script>
@endpush