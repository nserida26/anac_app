@extends('layouts.admin')

@section('title')
    @lang('trans.dashboard_admin')
@endsection

@section('contentheader')
    @lang('trans.dashboard_admin')
@endsection

@section('contentheaderlink')
    <a href="">
        @lang('trans.dashboard_admin') </a>
@endsection

@section('contentheaderactive')
    @lang('trans.dashboard_admin')
@endsection

@push('css')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        /* Les listes Select2 des modales doivent passer au-dessus de la modale. */
        .select2-container--open {
            z-index: 9999 !important;
        }
    </style>
@endpush

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <x-anac-card-header :count="$demandes->total()">
                    {{-- Recherche libre et filtres avancés : appliqués en base, ils
                         restent actifs à travers la pagination. --}}
                    <x-slot name="search">
                        @include('user.autorisations.partials.filters-toolbar', [
                            'route' => 'demandes',
                            'showCreate' => false,
                        ])
                    </x-slot>
                </x-anac-card-header>

                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table anac-table anac-table--dir">
                            <thead>
                                <tr>
                                    <th scope="col">@lang('trans.code')</th>
                                    <th scope="col">@lang('trans.date')</th>
                                    <th scope="col">@lang('trans.applicant')</th>
                                    <th scope="col" class="col-secondary">@lang('trans.type_application')</th>
                                    <th scope="col" class="col-secondary">@lang('trans.type_license')</th>
                                    <th scope="col">@lang('trans.status')</th>
                                    <th scope="col">@lang('trans.paiements')</th>
                                    <th scope="col">@lang('trans.signed')</th>
                                    <th scope="col" class="text-right">@lang('trans.actions')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($demandes as $demande)
                                    @php
                                        $etatDemande = $demande->etat_workflow;
                                        $etat = $demande->etatDemande;

                                        $badgeClass = match ($etatDemande) {
                                            'draft' => 'badge-draft',
                                            'submitted' => 'badge-submitted',
                                            'under_review' => 'badge-under_review',
                                            'service_approved' => 'badge-service_approved',
                                            'paid' => 'badge-paid',
                                            'payment_confirmed' => 'badge-payment_confirmed',
                                            'printed' => 'badge-printed',
                                            'rejected' => 'badge-rejected',
                                            default => 'badge--neutral',
                                        };

                                        $isSMA = in_array(optional($demande->typeDemande)->id, [1, 3, 10, 5, 7, 9]);
                                        $isSLA = !in_array(optional($demande->typeDemande)->id, [5]);
                                        $canAnnotate = optional($etat)->demandeur_cree_demande
                                            && optional($etat)->dsv_annoter
                                            && !optional($etat)->pel_annoter;

                                        $shouldValidate = false;
                                        if ($isSMA && optional($etat)->demandeur_cree_demande
                                            && optional($etat)->sm_valider && !optional($etat)->pel_valider) {
                                            $shouldValidate = true;
                                        }
                                        if ($isSLA && optional($etat)->demandeur_cree_demande
                                            && optional($etat)->sl_valider && !optional($etat)->pel_valider) {
                                            $shouldValidate = true;
                                        }
                                    @endphp

                                    <tr>
                                        <td data-label="@lang('trans.code')">
                                            <span class="anac-code">{{ $demande->code ?? 'N/A' }}</span>
                                        </td>

                                        <td data-label="@lang('trans.date')">
                                            <span class="anac-date-chip">
                                                <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                                                {{ $demande->date ? \Carbon\Carbon::parse($demande->date)->format('d/m/Y') : 'N/A' }}
                                            </span>
                                        </td>

                                        <td data-label="@lang('trans.applicant')">
                                            <i class="fas fa-user anac-cell-icon anac-cell-icon--applicant"
                                                aria-hidden="true"></i>
                                            {{ optional($demande->demandeur)->np ?? 'N/A' }}
                                        </td>

                                        <td class="col-secondary" data-label="@lang('trans.type_application')">
                                            <i class="fas fa-file-signature anac-cell-icon anac-cell-icon--type"
                                                aria-hidden="true"></i>
                                            {{ LaravelLocalization::getCurrentLocale() === 'fr'
                                                ? optional($demande->typeDemande)->nom_fr
                                                : optional($demande->typeDemande)->nom_en }}
                                        </td>

                                        <td class="col-secondary" data-label="@lang('trans.type_license')">
                                            <i class="fas fa-id-card anac-cell-icon" aria-hidden="true"></i>
                                            {{ LaravelLocalization::getCurrentLocale() === 'fr'
                                                ? optional($demande->typeLicence)->fr
                                                : optional($demande->typeLicence)->en }}
                                        </td>

                                        <td data-label="@lang('trans.status')">
                                            <span class="badge {{ $badgeClass }}">
                                                @lang('trans.workflow_status_' . $etatDemande)
                                            </span>
                                            @include('imputations.etat', ['demande' => $demande])
                                        </td>

                                        <td data-label="@lang('trans.paiements')">
                                            @if (!empty(optional($demande->ordre)->statut))
                                                <span class="badge badge--neutral">
                                                    {{ $demande->ordre->statut }}
                                                </span>
                                            @else
                                                <span class="text-muted">&mdash;</span>
                                            @endif
                                        </td>

                                        <td data-label="@lang('trans.signed')">
                                            @if (empty(optional($demande->demandeur)->signature))
                                                <span class="badge badge-danger">@lang('trans.no')</span>
                                            @else
                                                <span class="badge badge-success">@lang('trans.yes')</span>
                                            @endif
                                        </td>

                                        <td>
                                            <div class="anac-actions justify-content-end">
                                                <button type="button"
                                                    class="btn anac-action anac-action--blue anac-action--hint"
                                                    data-toggle="modal"
                                                    data-target="#detailsModal-{{ $demande->id }}"
                                                    aria-label="@lang('trans.action_details_title')">
                                                    <i class="fas fa-info-circle" aria-hidden="true"></i>
                                                    <span>@lang('trans.action_details_title')</span>
                                                </button>

                                                @if (optional($etat)->demandeur_cree_demande)
                                                    <a href="{{ route('demandes.show', $demande->id) }}"
                                                        class="btn anac-action anac-action--grey anac-action--hint"
                                                        aria-label="@lang('trans.view')">
                                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                                        <span>@lang('trans.view')</span>
                                                    </a>
                                                @endif

                                                @if ($demande->has_issues)
                                                    <button type="button"
                                                        class="btn anac-action anac-action--pink anac-action--hint"
                                                        data-toggle="modal"
                                                        data-target="#issuesModal-{{ $demande->id }}"
                                                        aria-label="@lang('trans.view_issues')">
                                                        <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
                                                        <span>@lang('trans.view_issues')</span>
                                                    </button>
                                                @endif

                                                @if ($demande->estVisiteMedicale())
                                                    {{-- Visite médicale : le PEL impute (évaluateur, SMA) ou la traite lui-même ; réimputation possible. --}}
                                                    @include('imputations.bouton', ['demande' => $demande])
                                                @elseif (($isSMA && $canAnnotate) || ($isSLA && $canAnnotate))
                                                    <button type="button"
                                                        class="btn anac-action anac-action--blue anac-action--hint"
                                                        data-toggle="modal" data-target="#confirmActionModal"
                                                        data-url="{{ route('update-state-licence', $demande->id) }}"
                                                        data-method="POST"
                                                        data-payload="{{ json_encode(['action' => 'pel_annoter', 'is_approved' => 1]) }}"
                                                        data-code="{{ $demande->code ?? 'N/A' }}"
                                                        data-applicant="{{ optional($demande->demandeur)->np ?? 'N/A' }}"
                                                        data-type="{{ LaravelLocalization::getCurrentLocale() === 'fr' ? optional($demande->typeLicence)->fr : optional($demande->typeLicence)->en }}"
                                                        data-confirm-icon="fas fa-edit"
                                                        data-confirm-title="@lang('trans.confirm_annotate_title')"
                                                        data-confirm-message="@lang('trans.confirm_annotate_message')"
                                                        data-confirm-impact="@lang('trans.confirm_annotate_impact')"
                                                        data-confirm-label="@lang('trans.annotate')"
                                                        data-confirm-variant="btn-primary"
                                                        aria-label="@lang('trans.annotate')">
                                                        <i class="fas fa-edit" aria-hidden="true"></i>
                                                        <span>@lang('trans.annotate')</span>
                                                    </button>
                                                @endif

                                                @if ($shouldValidate)
                                                    <button type="button"
                                                        class="btn anac-action anac-action--green anac-action--hint"
                                                        data-toggle="modal" data-target="#confirmActionModal"
                                                        data-url="{{ route('update-state-licence', $demande->id) }}"
                                                        data-method="POST"
                                                        data-payload="{{ json_encode(['action' => 'pel_valider', 'is_approved' => 1]) }}"
                                                        data-code="{{ $demande->code ?? 'N/A' }}"
                                                        data-applicant="{{ optional($demande->demandeur)->np ?? 'N/A' }}"
                                                        data-type="{{ LaravelLocalization::getCurrentLocale() === 'fr' ? optional($demande->typeLicence)->fr : optional($demande->typeLicence)->en }}"
                                                        data-confirm-icon="fas fa-check-circle"
                                                        data-confirm-title="@lang('trans.confirm_pel_validate_title')"
                                                        data-confirm-message="@lang('trans.confirm_pel_validate_message')"
                                                        data-confirm-impact="@lang('trans.confirm_pel_validate_impact')"
                                                        data-confirm-label="@lang('trans.validate')"
                                                        data-confirm-variant="btn-success"
                                                        aria-label="@lang('trans.validate')">
                                                        <i class="fas fa-check-circle" aria-hidden="true"></i>
                                                        <span>@lang('trans.validate')</span>
                                                    </button>
                                                @endif

                                                @if (optional($etat)->pel_annoter && !optional($etat)->sm_valider)
                                                    <button type="button"
                                                        class="btn anac-action anac-action--green anac-action--hint"
                                                        data-toggle="modal" data-target="#confirmActionModal"
                                                        data-url="{{ route('update-state-licence', $demande->id) }}"
                                                        data-method="POST"
                                                        data-payload="{{ json_encode(['action' => 'sm_valider', 'is_approved' => 1]) }}"
                                                        data-code="{{ $demande->code ?? 'N/A' }}"
                                                        data-applicant="{{ optional($demande->demandeur)->np ?? 'N/A' }}"
                                                        data-type="{{ LaravelLocalization::getCurrentLocale() === 'fr' ? optional($demande->typeLicence)->fr : optional($demande->typeLicence)->en }}"
                                                        data-confirm-icon="fas fa-check-circle"
                                                        data-confirm-title="@lang('trans.confirm_sma_validate_title')"
                                                        data-confirm-message="@lang('trans.confirm_sma_validate_message')"
                                                        data-confirm-impact="@lang('trans.confirm_sma_validate_impact')"
                                                        data-confirm-label="@lang('trans.validate_sma')"
                                                        data-confirm-variant="btn-success"
                                                        aria-label="@lang('trans.validate_sma')">
                                                        <i class="fas fa-check-circle" aria-hidden="true"></i>
                                                        <span>@lang('trans.validate_sma')</span>
                                                    </button>
                                                @endif

                                                @if (optional($etat)->pel_annoter && !optional($etat)->sl_valider)
                                                    <button type="button"
                                                        class="btn anac-action anac-action--green anac-action--hint"
                                                        data-toggle="modal" data-target="#confirmActionModal"
                                                        data-url="{{ route('update-state-licence', $demande->id) }}"
                                                        data-method="POST"
                                                        data-payload="{{ json_encode(['action' => 'sl_valider', 'is_approved' => 1]) }}"
                                                        data-code="{{ $demande->code ?? 'N/A' }}"
                                                        data-applicant="{{ optional($demande->demandeur)->np ?? 'N/A' }}"
                                                        data-type="{{ LaravelLocalization::getCurrentLocale() === 'fr' ? optional($demande->typeLicence)->fr : optional($demande->typeLicence)->en }}"
                                                        data-confirm-icon="fas fa-check-circle"
                                                        data-confirm-title="@lang('trans.confirm_sla_validate_title')"
                                                        data-confirm-message="@lang('trans.confirm_sla_validate_message')"
                                                        data-confirm-impact="@lang('trans.confirm_sla_validate_impact')"
                                                        data-confirm-label="@lang('trans.validate_sla')"
                                                        data-confirm-variant="btn-success"
                                                        aria-label="@lang('trans.validate_sla')">
                                                        <i class="fas fa-check-circle" aria-hidden="true"></i>
                                                        <span>@lang('trans.validate_sla')</span>
                                                    </button>
                                                @endif

                                                @if (optional($etat)->demandeur_cree_demande && empty($demande->licence))
                                                    <button type="button"
                                                        class="btn anac-action anac-action--red anac-action--hint js-delete-demande"
                                                        data-toggle="modal" data-target="#deleteDemandeModal"
                                                        data-action="{{ route('admin.destroy', $demande->id) }}"
                                                        data-code="{{ $demande->code ?? 'N/A' }}"
                                                        data-applicant="{{ optional($demande->demandeur)->np ?? 'N/A' }}"
                                                        data-type="{{ LaravelLocalization::getCurrentLocale() === 'fr' ? optional($demande->typeLicence)->fr : optional($demande->typeLicence)->en }}"
                                                        aria-label="@lang('trans.delete')">
                                                        <i class="fas fa-trash" aria-hidden="true"></i>
                                                        <span>@lang('trans.delete')</span>
                                                    </button>
                                                @endif

                                                {{-- Génération / mise à jour du document délivré. --}}
                                                @if (optional($demande->ordre)->statut === 'Validé' &&
                                                        optional($etat)->dg_valider &&
                                                        in_array(optional($demande->typeDemande)->id, [1, 3, 10]) &&
                                                        !empty(optional($demande->demandeur)->signature))
                                                    <button type="button"
                                                        class="btn anac-action anac-action--green anac-action--hint"
                                                        data-toggle="modal" data-target="#confirmActionModal"
                                                        data-url="{{ route('admin.generer', $demande->id) }}"
                                                        data-method="PATCH"
                                                        data-code="{{ $demande->code ?? 'N/A' }}"
                                                        data-applicant="{{ optional($demande->demandeur)->np ?? 'N/A' }}"
                                                        data-type="{{ LaravelLocalization::getCurrentLocale() === 'fr' ? optional($demande->typeLicence)->fr : optional($demande->typeLicence)->en }}"
                                                        data-confirm-icon="fas fa-id-card"
                                                        data-confirm-title="@lang('trans.confirm_generate_license_title')"
                                                        data-confirm-message="@lang('trans.confirm_generate_license_message')"
                                                        data-confirm-impact="@lang('trans.confirm_generate_license_impact')"
                                                        data-confirm-label="@lang('trans.generate_license')"
                                                        data-confirm-variant="btn-success"
                                                        aria-label="@lang('trans.generate_license')">
                                                        <i class="fas fa-id-card" aria-hidden="true"></i>
                                                        <span>@lang('trans.generate_license')</span>
                                                    </button>
                                                @elseif (optional($demande->ordre)->statut === 'Validé' &&
                                                        (optional($etat)->dsv_valider || optional($etat)->pel_valider))
                                                    @if (in_array(optional($demande->typeDemande)->id, [2, 4, 6]))
                                                        <button type="button"
                                                            class="btn anac-action anac-action--blue anac-action--hint"
                                                            data-toggle="modal" data-target="#confirmActionModal"
                                                            data-url="{{ route('admin.generer', $demande->id) }}"
                                                            data-method="PATCH"
                                                            data-code="{{ $demande->code ?? 'N/A' }}"
                                                            data-applicant="{{ optional($demande->demandeur)->np ?? 'N/A' }}"
                                                            data-type="{{ LaravelLocalization::getCurrentLocale() === 'fr' ? optional($demande->typeLicence)->fr : optional($demande->typeLicence)->en }}"
                                                            data-confirm-icon="fas fa-sync-alt"
                                                            data-confirm-title="@lang('trans.confirm_update_license_title')"
                                                            data-confirm-message="@lang('trans.confirm_update_license_message')"
                                                            data-confirm-impact="@lang('trans.confirm_update_license_impact')"
                                                            data-confirm-label="@lang('trans.update_license')"
                                                            data-confirm-variant="btn-primary"
                                                            aria-label="@lang('trans.update_license')">
                                                            <i class="fas fa-sync-alt" aria-hidden="true"></i>
                                                            <span>@lang('trans.update_license')</span>
                                                        </button>
                                                    @elseif (in_array(optional($demande->typeDemande)->id, [5]))
                                                        <button type="button"
                                                            class="btn anac-action anac-action--blue anac-action--hint"
                                                            data-toggle="modal" data-target="#confirmActionModal"
                                                            data-url="{{ route('admin.generer', $demande->id) }}"
                                                            data-method="PATCH"
                                                            data-code="{{ $demande->code ?? 'N/A' }}"
                                                            data-applicant="{{ optional($demande->demandeur)->np ?? 'N/A' }}"
                                                            data-type="{{ LaravelLocalization::getCurrentLocale() === 'fr' ? optional($demande->typeLicence)->fr : optional($demande->typeLicence)->en }}"
                                                            data-confirm-icon="fas fa-file-signature"
                                                            data-confirm-title="@lang('trans.confirm_update_auth_title')"
                                                            data-confirm-message="@lang('trans.confirm_update_auth_message')"
                                                            data-confirm-impact="@lang('trans.confirm_update_auth_impact')"
                                                            data-confirm-label="@lang('trans.update_auth')"
                                                            data-confirm-variant="btn-primary"
                                                            aria-label="@lang('trans.update_auth')">
                                                            <i class="fas fa-file-signature" aria-hidden="true"></i>
                                                            <span>@lang('trans.update_auth')</span>
                                                        </button>
                                                    @elseif (in_array(optional($demande->typeDemande)->id, [8]))
                                                        <button type="button"
                                                            class="btn anac-action anac-action--green anac-action--hint"
                                                            data-toggle="modal" data-target="#confirmActionModal"
                                                            data-url="{{ route('admin.generer', $demande->id) }}"
                                                            data-method="PATCH"
                                                            data-code="{{ $demande->code ?? 'N/A' }}"
                                                            data-applicant="{{ optional($demande->demandeur)->np ?? 'N/A' }}"
                                                            data-type="{{ LaravelLocalization::getCurrentLocale() === 'fr' ? optional($demande->typeLicence)->fr : optional($demande->typeLicence)->en }}"
                                                            data-confirm-icon="fas fa-user-graduate"
                                                            data-confirm-title="@lang('trans.confirm_generate_trainee_card_title')"
                                                            data-confirm-message="@lang('trans.confirm_generate_trainee_card_message')"
                                                            data-confirm-impact="@lang('trans.confirm_generate_trainee_card_impact')"
                                                            data-confirm-label="@lang('trans.generate_trainee_card')"
                                                            data-confirm-variant="btn-success"
                                                            aria-label="@lang('trans.generate_trainee_card')">
                                                            <i class="fas fa-user-graduate" aria-hidden="true"></i>
                                                            <span>@lang('trans.generate_trainee_card')</span>
                                                        </button>
                                                    @elseif (in_array(optional($demande->typeDemande)->id, [7]))
                                                        @if (empty($demande->validation))
                                                            <button type="button"
                                                                class="btn anac-action anac-action--green anac-action--hint"
                                                                data-toggle="modal" data-target="#confirmActionModal"
                                                                data-url="{{ route('admin.generer', $demande->id) }}"
                                                                data-method="PATCH"
                                                                data-code="{{ $demande->code ?? 'N/A' }}"
                                                                data-applicant="{{ optional($demande->demandeur)->np ?? 'N/A' }}"
                                                                data-type="{{ LaravelLocalization::getCurrentLocale() === 'fr' ? optional($demande->typeLicence)->fr : optional($demande->typeLicence)->en }}"
                                                                data-confirm-icon="fas fa-certificate"
                                                                data-confirm-title="@lang('trans.confirm_validate_license_title')"
                                                                data-confirm-message="@lang('trans.confirm_validate_license_message')"
                                                                data-confirm-impact="@lang('trans.confirm_validate_license_impact')"
                                                                data-confirm-label="@lang('trans.validate_license')"
                                                                data-confirm-variant="btn-success"
                                                                aria-label="@lang('trans.validate_license')">
                                                                <i class="fas fa-certificate" aria-hidden="true"></i>
                                                                <span>@lang('trans.validate_license')</span>
                                                            </button>
                                                        @endif
                                                    @endif
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9">
                                            <div class="anac-empty">
                                                <i class="far fa-folder-open" aria-hidden="true"></i>
                                                <p class="mb-1">
                                                    @lang(request()->filled('q') || $activeFilterCount > 0
                                                        ? 'trans.no_results'
                                                        : 'trans.no_applications_found')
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

                @if ($demandes->hasPages())
                    <div class="card-footer anac-pagination-bar">
                        {{ $demandes->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Modales d'anomalies, rendues hors du tableau pour ne pas être rognées. --}}
    @foreach ($demandes as $demande)
        @if ($demande->has_issues)
            @include('dir.demandeLicences.modals.issues', ['demande' => $demande])
        @endif
    @endforeach

    {{-- Modale de synthèse, ouverte par le bouton « Infos » de chaque ligne. --}}
    @foreach ($demandes as $demande)
        @include('user.licences.partials.details-modal', ['demande' => $demande])
    @endforeach

    {{-- Modification du type de demande. --}}
    <div class="modal fade" id="editTypeModal" tabindex="-1" role="dialog" aria-labelledby="editTypeModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editTypeModalLabel">
                        <i class="fas fa-edit"></i> @lang('trans.edit_type_demande')
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="editTypeForm" method="POST">
                    @csrf

                    <div class="modal-body">
                        <div class="form-group">
                            <label for="type_demande_id">
                                @lang('trans.select_type') <span class="text-danger">*</span>
                            </label>
                            <select name="type_demande_id" id="type_demande_id" class="form-control" required
                                style="width: 100%">
                                <option value="">@lang('trans.select_type')</option>
                                @foreach ($type_demandes as $type)
                                    <option value="{{ $type->id }}">
                                        {{ LaravelLocalization::getCurrentLocale() === 'fr' ? $type->nom_fr : $type->nom_en }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="form-text text-muted">
                                @lang('trans.select_type_help')
                            </small>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times"></i> @lang('trans.cancel')
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> @lang('trans.update')
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modification du type de licence. --}}
    <div class="modal fade" id="editTypeLicenceModal" tabindex="-1" role="dialog"
        aria-labelledby="editTypeLicenceModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editTypeLicenceModalLabel">
                        <i class="fas fa-edit"></i> @lang('trans.edit_type_licence')
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="editTypeLicenceForm" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="type_licence_id">
                                @lang('trans.select_type_licence') <span class="text-danger">*</span>
                            </label>
                            <select name="type_licence_id" id="type_licence_id" class="form-control" required
                                style="width: 100%">
                                @foreach ($type_licences as $typeLicence)
                                    <option value="{{ $typeLicence->id }}">
                                        {{ $typeLicence->nom }} &ndash;
                                        {{ LaravelLocalization::getCurrentLocale() === 'fr' ? $typeLicence->fr : $typeLicence->en }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="form-text text-muted">@lang('trans.select_type_licence_help')</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times"></i> @lang('trans.cancel')
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> @lang('trans.update')
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @include('imputations.modal')

    {{-- Modale des filtres avancés et son initialisation Select2 (partials partagés). --}}
    @include('user.licences.partials.filters-modal', ['route' => 'demandes'])
    @include('user.autorisations.partials.filters-scripts')

    {{-- Confirmation descriptive des actions du circuit : annotation, validations, génération. --}}
    <div class="modal fade" id="confirmActionModal" tabindex="-1" role="dialog"
        aria-labelledby="confirmActionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmActionModalLabel">
                        <i id="confirmActionIcon" class="fas fa-question-circle" aria-hidden="true"></i>
                        <span id="confirmActionTitle"></span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="mb-3" id="confirmActionMessage"></p>

                    <div class="rounded border p-3 mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">@lang('trans.code')</span>
                            <strong id="confirmActionCode"></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">@lang('trans.applicant')</span>
                            <strong id="confirmActionApplicant"></strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">@lang('trans.type_license')</span>
                            <strong id="confirmActionType"></strong>
                        </div>
                    </div>

                    <p class="mb-0 small text-muted">
                        <i class="fas fa-info-circle" aria-hidden="true"></i>
                        <span id="confirmActionImpact"></span>
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                    </button>
                    <form id="confirmActionForm" method="POST" class="d-inline" action="">
                        @csrf
                        <input type="hidden" name="_method" value="POST">
                        <button type="submit" id="confirmActionSubmit" class="btn btn-primary">
                            <i class="fas fa-check" aria-hidden="true"></i> @lang('trans.validate')
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Confirmation de suppression d'une demande de licence. --}}
    <div class="modal fade" id="deleteDemandeModal" tabindex="-1" role="dialog"
        aria-labelledby="deleteDemandeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal anac-modal--danger">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteDemandeModalLabel">
                        <i class="fas fa-exclamation-triangle" aria-hidden="true"></i> @lang('trans.confirm_delete')
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">@lang('trans.delete_confirmation_message')</p>
                    <p class="mb-3 text-muted">@lang('trans.delete_demande_message')</p>

                    <div class="rounded border p-3 mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">@lang('trans.code')</span>
                            <strong id="deleteDemandeCode"></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">@lang('trans.applicant')</span>
                            <strong id="deleteDemandeApplicant"></strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">@lang('trans.type_license')</span>
                            <strong id="deleteDemandeType"></strong>
                        </div>
                    </div>

                    <p class="mb-0 text-danger">
                        <i class="fas fa-ban" aria-hidden="true"></i> @lang('trans.delete_warning')
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                    </button>
                    <form id="deleteDemandeForm" method="POST" class="d-inline" action="">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash" aria-hidden="true"></i> @lang('trans.delete')
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
@endpush

@push('custom')
    <script>
        $(document).ready(function() {
            // Confirmation de suppression : la modale porte l'action de la demande concernée.
            $('#deleteDemandeModal').on('show.bs.modal', function(event) {
                const trigger = $(event.relatedTarget);
                $('#deleteDemandeForm').attr('action', trigger.data('action'));
                $('#deleteDemandeCode').text(trigger.data('code'));
                $('#deleteDemandeApplicant').text(trigger.data('applicant'));
                $('#deleteDemandeType').text(trigger.data('type'));
            });

            // Confirmation descriptive des actions du circuit : contenu et formulaire adaptés au bouton.
            $('#confirmActionModal').on('show.bs.modal', function(event) {
                const trigger = $(event.relatedTarget);
                const form = $('#confirmActionForm');
                const payload = trigger.data('payload') || {};

                form.attr('action', trigger.data('url'));
                form.find('input[name="_method"]').val((trigger.data('method') || 'POST').toUpperCase());
                form.find('.js-confirm-payload').remove();
                Object.keys(payload).forEach(function(name) {
                    $('<input>', {
                        type: 'hidden',
                        name: name,
                        value: payload[name],
                        class: 'js-confirm-payload'
                    }).appendTo(form);
                });

                const icon = trigger.data('confirm-icon') || 'fas fa-question-circle';
                $('#confirmActionIcon').attr('class', icon);
                $('#confirmActionTitle').text(trigger.data('confirm-title'));
                $('#confirmActionMessage').text(trigger.data('confirm-message'));
                $('#confirmActionImpact').text(trigger.data('confirm-impact'));
                $('#confirmActionCode').text(trigger.data('code'));
                $('#confirmActionApplicant').text(trigger.data('applicant'));
                $('#confirmActionType').text(trigger.data('type'));
                $('#confirmActionSubmit')
                    .attr('class', 'btn ' + (trigger.data('confirm-variant') || 'btn-primary'))
                    .html('<i class="' + icon + '" aria-hidden="true"></i> ' + trigger.data('confirm-label'));
            });

            // Ouverture de la modale d'édition du type de demande / de licence.
            $(document).on('click', '.edit-type-application', function() {
                const demandeId = $(this).data('demand-id');
                const currentType = $(this).data('current-type');

                const form = $('#editTypeForm');
                form.attr('action', "{{ route('admin.update-type', ':id') }}".replace(':id', demandeId));
                $('#type_demande_id').val(currentType);
                $('#editTypeModal').modal('show');
            });

            $(document).on('click', '.edit-type-licence', function() {
                const form = $('#editTypeLicenceForm');
                form.attr('action', "{{ route('admin.update-type-licence', ':id') }}".replace(':id', $(this).data(
                    'demand-id')));
                $('#type_licence_id').val($(this).data('current-type'));
                $('#editTypeLicenceModal').modal('show');
            });

            // Enregistrement du nouveau type sans quitter la liste.
            $('#editTypeForm, #editTypeLicenceForm').on('submit', function(e) {
                e.preventDefault();

                const form = $(this);
                const submitBtn = form.find('button[type="submit"]');
                const originalText = submitBtn.html();
                submitBtn.html('<i class="fas fa-spinner fa-spin"></i> @lang('trans.saving')...').prop('disabled',
                    true);

                $.ajax({
                    url: form.attr('action'),
                    type: 'POST',
                    data: form.serialize(),
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        if (response.success) {
                            form.closest('.modal').modal('hide');
                            toastr.success(response.message);
                            setTimeout(function() {
                                window.location.reload();
                            }, 1500);
                        } else {
                            toastr.error(response.message);
                            submitBtn.html(originalText).prop('disabled', false);
                        }
                    },
                    error: function(xhr) {
                        let errorMessage = '@lang('trans.error_occurred')';

                        if (xhr.status === 422) {
                            errorMessage = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                        } else if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }

                        toastr.error(errorMessage);
                        submitBtn.html(originalText).prop('disabled', false);
                    }
                });
            });

            // Nettoyage des modales à leur fermeture.
            $('#editTypeModal, #editTypeLicenceModal').on('hidden.bs.modal', function() {
                const form = $(this).find('form');
                form[0].reset();
                form.find('button[type="submit"]').html('<i class="fas fa-save"></i> @lang('trans.update')').prop(
                    'disabled', false);
            });

            toastr.options = {
                closeButton: true,
                progressBar: true,
                positionClass: 'toast-top-right',
                timeOut: 3000
            };
        });
    </script>
@endpush
