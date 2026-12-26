@extends('layouts.admin')

@section('title')
    @lang('trans.autorization_applications')
@endsection

@section('contentheader')
    @lang('trans.autorization_applications') ({{ $demandeAutorisations->total() }})
@endsection

@section('contentheaderlink')
    <a href="{{ route('demandeAutorisations') }}"> @lang('trans.autorization_applications') </a>
@endsection

@section('contentheaderactive')
    @lang('trans.autorization_applications')
@endsection

@push('css')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <style>
        /* Libellés de statut du circuit (mêmes couleurs que la liste DTA). */
        .badge-draft { background-color: #6c757d; color: #fff; }
        .badge-submitted { background-color: #17a2b8; color: #fff; }
        .badge-under_review { background-color: #ffc107; color: #1b2634; }
        .badge-service_approved { background-color: #28a745; color: #fff; }
        .badge-paid { background-color: #007bff; color: #fff; }
        .badge-payment_confirmed { background-color: #20c997; color: #fff; }
        .badge-issued { background-color: #0b2c4d; color: #fff; }
        .badge-rejected { background-color: #dc3545; color: #fff; }
    </style>
@endpush

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    {{-- Barre d'outils : recherche et pagination à gauche. --}}
                    <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                        <form method="GET" action="{{ route('demandeAutorisations') }}"
                            class="form-inline flex-grow-1 mb-0">
                            <input type="text" name="q" value="{{ request('q') }}"
                                class="form-control form-control-sm mr-2 mb-2"
                                placeholder="@lang('trans.code')..." aria-label="@lang('trans.search')">

                            @if (request()->filled('per_page'))
                                <input type="hidden" name="per_page" value="{{ request('per_page') }}">
                            @endif

                            <button type="submit" class="btn btn-sm btn-primary mr-2 mb-2">
                                <i class="fas fa-search" aria-hidden="true"></i> @lang('trans.search')
                            </button>

                            <button type="button" class="btn btn-sm anac-filter-btn mr-2 mb-2" data-toggle="modal"
                                data-target="#demandeFiltersModal">
                                <i class="fas fa-filter" aria-hidden="true"></i> @lang('trans.filter')
                                @if (request()->filled('per_page') && (int) request('per_page') !== 20)
                                    <span class="badge ml-1">1</span>
                                @endif
                            </button>

                            @if (request()->filled('q') || request()->filled('per_page'))
                                <a href="{{ route('demandeAutorisations') }}"
                                    class="btn btn-sm btn-outline-secondary mb-2">
                                    <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.reset')
                                </a>
                            @endif
                        </form>

                        <span class="text-muted small mb-2">
                            {{ $demandeAutorisations->total() }} @lang('trans.applications')
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="table anac-table anac-table--dir">
                            <thead>
                                <tr>
                                    <th scope="col">@lang('trans.code')</th>
                                    <th scope="col">@lang('trans.applicant')</th>
                                    <th scope="col" class="col-secondary">@lang('trans.type_application')</th>
                                    <th scope="col" class="col-secondary">@lang('trans.type_flight')</th>
                                    <th scope="col">@lang('trans.periode')</th>
                                    <th scope="col">@lang('trans.status')</th>
                                    <th scope="col" class="text-right">@lang('trans.actions')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($demandeAutorisations as $demande)
                                    @php
                                        $etat = $demande->etat_workflow;
                                        $dateFin = $demande->date_fin ? \Carbon\Carbon::parse($demande->date_fin) : null;

                                        $canView = (optional($demande->etatDemande)->compagnie_cree_demande ?? false)
                                            && ((optional($demande->etatDemande)->dta_annoter ?? false)
                                                || (optional($demande->etatDemande)->dg_annoter_admin ?? false));

                                        $rowAutorisation = $demande->autorisation($demande->id);

                                        $canValidateAll = $canView
                                            && empty($rowAutorisation)
                                            && !$demande->hasInvalidComponents()
                                            && !$demande->isFullyValidated();

                                        $canSrtaValider = $canView
                                            && auth()->user()->hasRole('admin')
                                            && empty($rowAutorisation)
                                            && !$demande->hasInvalidComponents()
                                            && $demande->isFullyValidated()
                                            && !(optional($demande->etatDemande)->srta_valider ?? false);

                                        $badgeClass = match ($etat) {
                                            'draft' => 'badge-draft',
                                            'submitted' => 'badge-submitted',
                                            'under_review' => 'badge-under_review',
                                            'service_approved' => 'badge-service_approved',
                                            'paid' => 'badge-paid',
                                            'payment_confirmed' => 'badge-payment_confirmed',
                                            'rejected' => 'badge-rejected',
                                            default => 'badge--neutral',
                                        };
                                    @endphp

                                    <tr>
                                        <td data-label="@lang('trans.code')">
                                            <span class="anac-code">{{ $demande->code ?? 'N/A' }}</span>
                                        </td>

                                        <td data-label="@lang('trans.applicant')">
                                            <i class="fas fa-user anac-cell-icon anac-cell-icon--applicant"
                                                aria-hidden="true"></i>
                                            {{ strtoupper(optional(optional($demande->user)->demandeur)->np ?? 'N/A') }}
                                        </td>

                                        <td class="col-secondary" data-label="@lang('trans.type_application')">
                                            <i class="fas fa-file-signature anac-cell-icon anac-cell-icon--type"
                                                aria-hidden="true"></i>
                                            {{ optional($demande->type)->libelle ?? 'N/A' }}
                                        </td>

                                        <td class="col-secondary" data-label="@lang('trans.type_flight')">
                                            <span class="anac-flight-types">{{ optional($demande->typeVol)->nom ?? 'N/A' }}</span>

                                            @if ($demande->avions->isNotEmpty())
                                                <div class="anac-planes">
                                                    @foreach ($demande->avions->take(3) as $avion)
                                                        <span class="badge badge--neutral"><i class="fas fa-plane"
                                                                aria-hidden="true"></i>
                                                            {{ $avion->immatriculation }}</span>
                                                    @endforeach

                                                    @if ($demande->avions->count() > 3)
                                                        <span class="badge badge--neutral">+{{ $demande->avions->count() - 3 }}</span>
                                                    @endif
                                                </div>
                                            @endif
                                        </td>

                                        <td data-label="@lang('trans.periode')">
                                            <span class="anac-dates">
                                                <span class="anac-date-chip anac-date-chip--start">
                                                    <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                                                    {{ $demande->date_debut ? \Carbon\Carbon::parse($demande->date_debut)->format('d/m/Y') : 'N/A' }}
                                                </span>
                                                <span
                                                    class="anac-date-chip anac-date-chip--end {{ $dateFin && $dateFin->isPast() ? 'is-danger' : '' }}">
                                                    <i class="fas fa-calendar-check" aria-hidden="true"></i>
                                                    {{ $dateFin ? $dateFin->format('d/m/Y') : 'N/A' }}
                                                </span>
                                            </span>
                                        </td>

                                        <td data-label="@lang('trans.status')">
                                            <span class="badge {{ $badgeClass }}">
                                                {{ __("trans.{$etat}") }}
                                            </span>
                                        </td>

                                        <td>
                                            <div class="anac-actions justify-content-end">
                                                @if ($canView)
                                                    <a href="{{ route('demandeAutorisations.show', $demande->id) }}"
                                                        class="btn anac-action anac-action--grey"
                                                        data-toggle="tooltip" title="@lang('trans.view_details_hint')"
                                                        aria-label="@lang('trans.view_details_hint')">
                                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                                    </a>
                                                @endif

                                                @if ($demande->has_issues ?? false)
                                                    <button type="button" class="btn anac-action anac-action--pink"
                                                        data-toggle="modal" data-target="#issuesModal-{{ $demande->id }}"
                                                        title="@lang('trans.view_issues_hint')"
                                                        aria-label="@lang('trans.view_issues_hint')">
                                                        <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
                                                    </button>
                                                @endif

                                                @if ($canValidateAll)
                                                    <button type="button"
                                                        class="btn anac-action anac-action--green validate-all-btn"
                                                        data-demande-id="{{ $demande->id }}" data-toggle="tooltip"
                                                        title="@lang('trans.validate_all_hint')"
                                                        aria-label="@lang('trans.validate_all_hint')">
                                                        <i class="fas fa-check-double" aria-hidden="true"></i>
                                                    </button>
                                                @endif

                                                @if ($canSrtaValider)
                                                    <form action="{{ route('update-state', $demande->id) }}" method="POST"
                                                        class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="action" value="srta_valider">
                                                        <input type="hidden" name="is_approved" value="1">
                                                        <button type="submit" class="btn anac-action anac-action--blue"
                                                            onclick="return confirm('@lang('trans.confirm_srta_validation')')"
                                                            data-toggle="tooltip"
                                                            title="@lang('trans.confirm_srta_verification_hint')"
                                                            aria-label="@lang('trans.confirm_srta_verification_hint')">
                                                            <i class="fas fa-clipboard-check" aria-hidden="true"></i>
                                                        </button>
                                                    </form>
                                                @endif

                                                @if (!empty($rowAutorisation))
                                                    <a target="_blank" rel="noopener"
                                                        href="{{ route('autorisations.print', $rowAutorisation) }}"
                                                        class="btn anac-action anac-action--grey" data-toggle="tooltip"
                                                        title="@lang('trans.print_authorization_hint')"
                                                        aria-label="@lang('trans.print_authorization_hint')">
                                                        <i class="fas fa-print" aria-hidden="true"></i>
                                                    </a>
                                                @endif

                                                @if ($demande->paiement && $demande->paiement->statut == 'on_hold')
                                                    <a target="_blank" rel="noopener"
                                                        href="{{ route('daf.invoiceAutorisation', $demande->paiement->id) }}"
                                                        class="btn anac-action anac-action--yellow" data-toggle="tooltip"
                                                        title="@lang('trans.view_invoice_hint')"
                                                        aria-label="@lang('trans.view_invoice_hint')">
                                                        <i class="fas fa-file-invoice" aria-hidden="true"></i>
                                                    </a>
                                                @endif

                                                @if (optional($demande->etatDemande)->compagnie_cree_demande &&
                                                        $demande->etat_workflow === 'under_review')
                                                    <form action="{{ route('update-state', $demande->id) }}" method="POST"
                                                        class="d-inline" id="resetAdminForm-{{ $demande->id }}">
                                                        @csrf
                                                        <input type="hidden" name="action" value="reset_to_admin_stage">
                                                        <input type="hidden" name="motif"
                                                            id="resetAdminMotif-{{ $demande->id }}">
                                                        <button type="button" class="btn anac-action anac-action--red"
                                                            onclick="promptResetStage('resetAdminForm-{{ $demande->id }}', 'resetAdminMotif-{{ $demande->id }}', '@lang('trans.confirm_reset_to_admin_stage')')"
                                                            data-toggle="tooltip"
                                                            title="@lang('trans.reset_to_admin_stage_hint')"
                                                            aria-label="@lang('trans.reset_to_admin_stage_hint')">
                                                            <i class="fas fa-undo" aria-hidden="true"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7">
                                            <div class="anac-empty">
                                                <i class="far fa-folder-open" aria-hidden="true"></i>
                                                <p class="mb-1">
                                                    @lang(request()->filled('q') ? 'trans.no_results' : 'trans.no_applications_found')
                                                </p>
                                                <p class="mb-0 text-muted">@lang('trans.no_applications_available')</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($demandeAutorisations->hasPages())
                    <div class="card-footer anac-pagination-bar">
                        {{ $demandeAutorisations->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Modales d'anomalies, rendues hors du tableau pour ne pas être rognées. --}}
    @foreach ($demandeAutorisations as $demande)
        @if ($demande->has_issues ?? false)
            @include('dir.demandeAutorisations.modals.issues', ['demande' => $demande])
        @endif
    @endforeach

    {{-- Modale de réinitialisation du circuit (partial partagé DTA). --}}
    @include('dir.demandeAutorisations.partials.reset-modal')

    {{-- Filtres : nombre d'éléments par page. --}}
    <div class="modal fade" id="demandeFiltersModal" tabindex="-1" role="dialog"
        aria-labelledby="demandeFiltersModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="demandeFiltersModalLabel">
                        <i class="fas fa-filter" aria-hidden="true"></i> @lang('trans.filters')
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form method="GET" action="{{ route('demandeAutorisations') }}">
                    <input type="hidden" name="q" value="{{ request('q') }}">

                    <div class="modal-body">
                        <div class="form-group mb-0">
                            <label for="filter_per_page">@lang('trans.per_page')</label>
                            <select name="per_page" id="filter_per_page" class="form-control">
                                @foreach ($perPageOptions as $option)
                                    <option value="{{ $option }}"
                                        {{ (int) $perPage === (int) $option ? 'selected' : '' }}>
                                        {{ $option }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <a href="{{ route('demandeAutorisations') }}" class="btn btn-outline-secondary mr-auto">
                            <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.reset')
                        </a>
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            @lang('trans.close')
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check" aria-hidden="true"></i> @lang('trans.apply')
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
@endpush

@push('custom')
    <script>
        // Réinitialisation du circuit : motif demandé avant l'envoi.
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

        $(function() {
            $('[data-toggle="tooltip"]').tooltip({
                container: 'body',
                trigger: 'hover'
            });

            // Empêche la double-soumission d'une action de workflow.
            $(document).on('submit', 'form', function() {
                $(this).find('button[type="submit"]').prop('disabled', true);
            });

            // "Tout Valider" depuis la liste (même action que sur la fiche détail).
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
                        toastr.error((xhr.responseJSON || {}).message || "@lang('trans.error_occurred')");
                        $btn.prop('disabled', false);
                    }
                });
            });

            toastr.options = {
                closeButton: true,
                progressBar: true,
                positionClass: "toast-top-right",
                timeOut: 3000
            };

            @if (session('error'))
                toastr.error(@json(session('error')));
            @endif
            @if (session('success'))
                toastr.success(@json(session('success')));
            @endif
        });
    </script>
@endpush
