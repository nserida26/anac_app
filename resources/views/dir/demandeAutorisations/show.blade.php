@extends('dir.layouts.app')

{{-- Titre repris tel quel par l'entête ANAC (texte brut uniquement). --}}
@section('title', __('trans.autorization_applications') . ' · ' . ($demandeAutorisation->code ?? 'N/A'))

@section('contentheader')
    @lang('trans.autorization_applications') · {{ $demandeAutorisation->code ?? 'N/A' }}
@endsection

@push('css')
<link rel="stylesheet" href="{{ asset('assets/admin/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/admin/plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/summernote/0.8.18/summernote-bs4.min.css">
<link rel="stylesheet" href="{{ asset('assets/admin/plugins/select2/css/select2.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/admin/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
<style>
    .validation-badge {
        font-size: 0.8rem;
        padding: 3px 8px;
        border-radius: 10px;
    }

    .validated {
        background-color: #28a745;
        color: white;
    }

    .not-validated {
        background-color: #dc3545;
        color: white;
    }

    .pending {
        background-color: #ffc107;
        color: black;
    }


    /* Barre d'actions du workflow, en haut à droite du bandeau de synthèse. */
    .anac-show .anac-hero {
        position: relative;
    }

    .anac-show .anac-hero__actions {
        position: absolute;
        top: 1rem;
        right: 1rem;
        display: flex;
        flex-wrap: wrap;
        gap: 0.35rem;
        justify-content: flex-end;
        max-width: 55%;
    }

    @media (max-width: 1199.98px) {
        .anac-show .anac-hero__actions {
            position: static;
            max-width: none;
            justify-content: flex-start;
            margin-bottom: 1rem;
        }
    }

    /* Barre d'action groupée unique : reste visible pendant le défilement des sections. */
    .anac-show__bulk {
        position: sticky;
        top: calc(var(--anac-topbar-height) + 0.5rem);
        z-index: 20;
        gap: 0.75rem;
        border: 1px solid var(--anac-gray-200);
        border-radius: var(--anac-radius-sm);
        background: var(--anac-white);
        box-shadow: var(--anac-shadow-sm);
    }

    .anac-show__bulk-text {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        color: var(--anac-primary);
        font-weight: 600;
    }

    @media (max-width: 575.98px) {
        .anac-show__bulk {
            position: static;
        }
    }

    /* Modale de décision : contexte, récapitulatif de la sélection, conséquence. */
    #decisionModal .anac-decision__context,
    #rejectionReasonModal .anac-decision__context {
        display: flex;
        gap: 0.85rem;
        align-items: flex-start;
        padding: 0.9rem 1rem;
        border-radius: var(--anac-radius-sm);
        background: var(--anac-gray-100);
    }

    #decisionModal .anac-decision__context-icon,
    #rejectionReasonModal .anac-decision__context-icon {
        flex: 0 0 42px;
        width: 42px;
        height: 42px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: #e7f6ed;
        color: #1e7a47;
        font-size: 1.05rem;
    }

    #decisionModal .anac-decision--danger .anac-decision__context-icon,
    #rejectionReasonModal .anac-decision--danger .anac-decision__context-icon {
        background: #fdecec;
        color: #c0392b;
    }

    #decisionModal .anac-decision__lead,
    #rejectionReasonModal .anac-decision__lead {
        margin: 0;
        color: var(--anac-primary);
        font-weight: 600;
        line-height: 1.5;
    }

    #decisionModal .anac-decision__code,
    #rejectionReasonModal .anac-decision__code {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        margin: 0.35rem 0 0;
        color: var(--anac-gray-600);
        font-size: 0.82rem;
    }

    #decisionModal .anac-decision__summary,
    #rejectionReasonModal .anac-decision__summary {
        margin-top: 1rem;
        border: 1px solid var(--anac-gray-200);
        border-radius: var(--anac-radius-sm);
        overflow: hidden;
    }

    #decisionModal .anac-decision__summary-title,
    #rejectionReasonModal .anac-decision__summary-title {
        display: flex;
        align-items: center;
        gap: 0.45rem;
        margin: 0;
        padding: 0.55rem 0.9rem;
        background: var(--anac-gray-100);
        color: var(--anac-gray-600);
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    #decisionModal .anac-decision__total,
    #rejectionReasonModal .anac-decision__total {
        margin-left: auto;
        padding: 0.1rem 0.5rem;
        border-radius: 999px;
        background: var(--anac-white);
        color: var(--anac-primary);
        font-size: 0.75rem;
    }

    #decisionModal .anac-decision__list,
    #rejectionReasonModal .anac-decision__list {
        list-style: none;
        margin: 0;
        padding: 0.3rem 0.9rem;
        max-height: 220px;
        overflow-y: auto;
    }

    #decisionModal .anac-decision__list,
    #rejectionReasonModal .anac-decision__list li {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 0.45rem 0;
        border-bottom: 1px dashed var(--anac-gray-200);
        color: var(--anac-primary);
        font-size: 0.88rem;
    }

    #decisionModal .anac-decision__list,
    #rejectionReasonModal .anac-decision__list li:last-child {
        border-bottom: none;
    }

    #decisionModal .anac-decision__badge,
    #rejectionReasonModal .anac-decision__badge {
        flex: 0 0 auto;
        padding: 0.1rem 0.55rem;
        border-radius: 999px;
        background: var(--anac-gray-100);
        color: var(--anac-gray-600);
        font-size: 0.78rem;
        font-weight: 700;
    }

    #decisionModal .anac-decision__notice,
    #rejectionReasonModal .anac-decision__notice {
        display: flex;
        gap: 0.6rem;
        margin: 1rem 0;
        padding: 0.75rem 0.9rem;
        border-radius: var(--anac-radius-sm);
        background: #fdf4dd;
        color: #9c7c1a;
        font-size: 0.85rem;
        line-height: 1.5;
    }

    #decisionModal .anac-decision__notice--approve,
    #rejectionReasonModal .anac-decision__notice--approve {
        background: #e7f6ed;
        color: #1e7a47;
    }

    #decisionModal .anac-decision__notice,
    #rejectionReasonModal .anac-decision__notice i {
        margin-top: 0.15rem;
    }

    #decisionModal .anac-decision__reasons-list,
    #rejectionReasonModal .anac-decision__reasons-list {
        max-height: 260px;
        overflow-y: auto;
        margin-top: 0.5rem;
        padding-right: 0.25rem;
    }

    #decisionModal .anac-decision__reason,
    #rejectionReasonModal .anac-decision__reason {
        padding: 0.6rem 0;
        border-bottom: 1px dashed var(--anac-gray-200);
    }

    #decisionModal .anac-decision__reason,
    #rejectionReasonModal .anac-decision__reason:last-child {
        border-bottom: none;
    }

    #decisionModal .anac-decision__reason,
    #rejectionReasonModal .anac-decision__reason .anac-field-label {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 0.3rem;
    }

    #decisionModal .anac-decision__rubric,
    #rejectionReasonModal .anac-decision__rubric + .anac-decision__rubric {
        margin-top: 0.85rem;
    }

    #decisionModal .anac-decision__rubric-title,
    #rejectionReasonModal .anac-decision__rubric-title {
        display: flex;
        align-items: center;
        gap: 0.45rem;
        margin: 0;
        padding-bottom: 0.3rem;
        border-bottom: 1px solid var(--anac-gray-200);
        color: var(--anac-primary);
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.03em;
        text-transform: uppercase;
    }

    #decisionModal .anac-decision__rubric-title,
    #rejectionReasonModal .anac-decision__rubric-title i {
        color: var(--anac-accent);
    }

    #decisionModal .anac-decision__rubric-title,
    #rejectionReasonModal .anac-decision__rubric-title .anac-decision__total {
        margin-left: auto;
    }

    #decisionModal .anac-decision__reason-item,
    #rejectionReasonModal .anac-decision__reason-item {
        color: var(--anac-gray-600);
        font-size: 0.8rem;
        font-weight: 600;
    }

    #decisionModal .anac-decision__reason,
    #rejectionReasonModal .anac-decision__reason textarea {
        font-size: 0.86rem;
    }

    #decisionModal .anac-decision__reason,
    #rejectionReasonModal .anac-decision__reason .anac-counter-row {
        margin-top: 0.25rem;
    }

    #decisionModal .anac-decision__reason,
    #rejectionReasonModal .anac-decision__reason .anac-field-error {
        margin: 0.25rem 0 0;
    }

    #decisionModal .anac-decision__reasons,
    #rejectionReasonModal .anac-decision__reasons > .anac-field-hint {
        margin-top: 0.6rem;
    }

    .validation-badge.pending {
        background-color: #f1f3f5;
        color: #6c757d;
        border: 1px solid #dee2e6;
    }

    .validation-badge.rejected {
        background-color: #fdecec;
        color: #c0392b;
        border: 1px solid #f6d5d5;
    }

    .anac-motif-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        max-width: 100%;
        margin-top: 0.35rem;
        padding: 2px 8px;
        border: 1px solid #f6d5d5;
        border-radius: 10px;
        background-color: #fdecec;
        color: #c0392b;
        font-size: 0.75rem;
        line-height: 1.4;
        text-align: left;
        cursor: pointer;
    }

    .anac-motif-chip span {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .anac-motif-chip:hover,
    .anac-motif-chip:focus {
        background-color: #f9dcdc;
        outline: none;
    }

    .anac-reason-detail__label {
        color: var(--anac-gray-600);
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.03em;
        text-transform: uppercase;
    }

    .anac-reason-detail {
        display: flex;
        gap: 0.75rem;
        margin: 0.75rem 0 1rem;
        padding: 0.9rem 1rem;
        border-left: 3px solid #c0392b;
        border-radius: var(--anac-radius-sm);
        background: #fdf4f4;
    }

    .anac-reason-detail__icon {
        color: #c0392b;
        opacity: 0.55;
    }

    .anac-reason-detail__text {
        margin: 0;
        color: var(--anac-primary);
        font-size: 0.9rem;
        line-height: 1.65;
        white-space: pre-line;
        word-break: break-word;
    }

    .anac-transferred {
        display: flex;
        gap: 0.75rem;
        align-items: flex-start;
        margin-bottom: 1rem;
        padding: 0.75rem 1rem;
        border: 1px solid #d7e5f5;
        border-left: 3px solid var(--anac-primary);
        border-radius: var(--anac-radius-sm);
        background: #f4f8fd;
    }

    .anac-transferred__icon {
        color: var(--anac-primary);
        opacity: 0.7;
    }

    .anac-transferred__body {
        min-width: 0;
    }

    .anac-transferred__title {
        margin: 0 0 0.25rem;
        color: var(--anac-primary);
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.03em;
        text-transform: uppercase;
    }

    .anac-transferred__list {
        display: flex;
        flex-wrap: wrap;
        gap: 0.35rem;
        margin: 0;
        padding: 0;
        list-style: none;
    }

    .anac-transferred__recipient {
        padding: 1px 8px;
        border: 1px solid #cddef0;
        border-radius: 10px;
        background: #ffffff;
        color: var(--anac-primary);
        font-size: 0.78rem;
        font-weight: 600;
    }

    @keyframes pulse {
        0% {
            transform: scale(1);
        }

        50% {
            transform: scale(1.1);
        }

        100% {
            transform: scale(1);
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid anac-show">

    {{-- Bandeau de synthèse : mêmes codes visuels que la liste et les modales ANAC. --}}
    <div class="card anac-hero">
        <div class="card-body">
            {{-- Mêmes actions que la colonne « Actions » de la liste, accessibles sans y retourner. --}}
            <div class="anac-hero__actions">
                @include('dir.demandeAutorisations.partials.role-actions', ['demande' => $demandeAutorisation])
            </div>

            <span class="anac-hero__eyebrow">
                <i class="fas fa-file-signature" aria-hidden="true"></i>
                @lang('trans.autorization_applications')
            </span>

            <h2 class="anac-hero__title">{{ $demandeAutorisation->code ?? 'N/A' }}</h2>

            <p class="anac-hero__subtitle">
                {{ optional($demandeAutorisation->type)->libelle ?? 'N/A' }}
                @if ($demandeAutorisation->type_demande_autorisation_id == 3)
                    — {{ $demandeAutorisation->type_vol_names }}
                @else
                    — {{ optional($demandeAutorisation->typeVol)->nom ?? 'N/A' }}
                @endif
                @if (!empty($demandeAutorisation->objet))
                    — {{ strtoupper($demandeAutorisation->objet) }}
                @endif
            </p>

            <div class="anac-hero__meta">
                <span class="anac-hero__chip">
                    <i class="fas fa-user" aria-hidden="true"></i>
                    <span class="anac-hero__label">@lang('trans.applicant')</span>
                    {{ strtoupper(optional(optional($demandeAutorisation->user)->demandeur)->np ?? 'N/A') }}
                </span>

                <span class="anac-hero__chip">
                    <i class="fas fa-building" aria-hidden="true"></i>
                    <span class="anac-hero__label">@lang('trans.operator')</span>
                    {{ optional($demandeAutorisation->compagnie)->nom_entreprise ?? 'N/A' }}
                </span>

                <span class="anac-hero__chip">
                    <i class="far fa-calendar-alt" aria-hidden="true"></i>
                    <span class="anac-hero__label">@lang('trans.periode')</span>
                    {{ $demandeAutorisation->date_debut ? \Carbon\Carbon::parse($demandeAutorisation->date_debut)->format('d/m/Y') : 'N/A' }}
                    &rarr;
                    {{ $demandeAutorisation->date_fin ? \Carbon\Carbon::parse($demandeAutorisation->date_fin)->format('d/m/Y') : 'N/A' }}
                </span>

                @if (!empty($demandeAutorisation->sous_validite))
                <span class="anac-hero__chip">
                    <i class="fas fa-clock" aria-hidden="true"></i>
                    {{ '+' . $demandeAutorisation->sous_validite }} H
                </span>
                @endif

                <span class="anac-hero__chip">
                    <i class="fas fa-circle-notch" aria-hidden="true"></i>
                    <span class="anac-hero__label">@lang('trans.status')</span>
                    {{ __('trans.workflow_status_' . ($demandeAutorisation->autorisationDelivree ? 'issued' : $demandeAutorisation->etat_workflow)) }}
                </span>
            </div>
        </div>
    </div>

    @php
        // Destinataires du dossier : directions annotées par la DTA, sinon la SRTA
        // (transmission pour vérification). La liste suit les ratures éventuelles.
        // directions_annotees est stocké en JSON, mais on tolère aussi un tableau
        // déjà casté et les valeurs vides.
        $directionsAnnotees = $demandeAutorisation->directions_annotees;
        $destinataires = is_array($directionsAnnotees)
            ? $directionsAnnotees
            : (json_decode((string) $directionsAnnotees, true) ?? []);
        $destinataires = array_values(array_filter($destinataires, function ($direction) {
            return is_string($direction) && $direction !== '';
        }));

        if (empty($destinataires) && !empty(optional($demandeAutorisation->etatDemande)->dta_annoter)) {
            $destinataires = ['srta'];
        }
    @endphp

    @if (!empty($destinataires))
        {{-- Traçabilité du transfert : qui a reçu la demande. --}}
        <div class="anac-transferred">
            <span class="anac-transferred__icon">
                <i class="fas fa-paper-plane" aria-hidden="true"></i>
            </span>
            <div class="anac-transferred__body">
                <p class="anac-transferred__title" id="transferredToTitle">@lang('trans.transferred_to')</p>
                <ul class="anac-transferred__list" aria-labelledby="transferredToTitle">
                    @foreach ($destinataires as $destinataire)
                        <li class="anac-transferred__recipient">{{ strtoupper($destinataire) }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="row">
        <div class="col-md-12">

            @if (!empty($demandeAutorisation->points) && !$demandeAutorisation->isValidatedByAll() && auth()->user()->hasRole(['dsv', 'dsna', 'dsad']))
                <div class="anac-show__notice">
                    {!! $demandeAutorisation->points !!}
                </div>
            @endif

                    @php
                        $hasInvalidItems = $demandeAutorisation->hasInvalidComponents();
                        $autorisation = $demandeAutorisation->autorisation($demandeAutorisation->id);
                        $hasAutorisation = !empty($autorisation);
                        // Seule la délivrance d'une autorisation verrouille définitivement les actions.
                        // Un rejet déjà enregistré ne bloque pas la poursuite des rejets : la DTA doit
                        // pouvoir rejeter (ou approuver) d'autres lignes sans revenir en arrière.
                        $isLocked = $hasAutorisation;

                        // Les boutons Approuver / Rejeter ne concernent que la revue du dossier :
                        // ils ne sont proposés que tant que la demande est à l'étude (ou en brouillon).
                        $isReviewable = in_array($demandeAutorisation->etat_workflow, ['under_review', 'draft'], true);
                    @endphp

                    @include('dir.demandeAutorisations.partials.rejected-by', ['demande' => $demandeAutorisation])
                    {{-- Filet de sécurité : affiche le motif même si le flag dta_rejeter/dg_rejeter
                         n'est pas synchronisé avec le motif enregistré. --}}
                    @include('dir.demandeAutorisations.partials.rejection-reasons-list', ['demande' => $demandeAutorisation])
                    @include('dir.demandeAutorisations.partials.invalid-components', ['demande' => $demandeAutorisation])

                    @unless($isLocked || !$isReviewable)
                        <!-- Barre d'action groupée multi-sections (avions, vols, équipage, ...) -->
                        <div class="alert alert-secondary d-flex flex-wrap justify-content-between align-items-center anac-show__bulk"
                             id="globalBulkBar">
                            <span class="anac-show__bulk-text">
                                <i class="fas fa-layer-group" aria-hidden="true"></i>
                                <span id="globalBulkCount">0</span>
                                @lang('trans.items_selected_across_sections')
                            </span>
                            <span class="anac-actions">
                                <button type="button" class="btn anac-action anac-action--green anac-action--labelled"
                                        id="globalApproveBtn" disabled
                                        title="@lang('trans.approve_selected_hint')"
                                        aria-label="@lang('trans.approve_selected_hint')">
                                    <i class="fas fa-check-double" aria-hidden="true"></i>
                                    @lang('trans.approve_selected')
                                </button>
                                <button type="button" class="btn anac-action anac-action--red anac-action--labelled"
                                        id="globalRejectBtn" disabled
                                        title="@lang('trans.reject_selected_hint')"
                                        aria-label="@lang('trans.reject_selected_hint')">
                                    <i class="fas fa-ban" aria-hidden="true"></i>
                                    @lang('trans.reject_selected')
                                </button>
                            </span>
                        </div>
                    @endunless

                    <!-- Alertes d'état : autorisation déjà délivrée / validation bloquée -->
                    @if ($hasAutorisation && auth()->user()->hasRole(['dta', 'dg']))
                    <div class="row mb-4">
                        <div class="col-md-12 text-center">
                            <div class="alert alert-info d-inline-block">
                                <i class="fas fa-lock"></i> @lang('trans.autorisation_already_issued')
                            </div>
                            <div class="mt-2">
                                @include('admin.autorisations.partials.edit-numero', ['autorisation' => $autorisation])
                            </div>
                        </div>
                    </div>
                    @elseif ($hasInvalidItems && auth()->user()->hasRole(['dta', 'dg']))
                    <div class="row mb-4">
                        <div class="col-md-12 text-center">
                            <div class="alert alert-warning d-inline-block">
                                <i class="fas fa-exclamation-triangle"></i> @lang('trans.validation_blocked_by_rejection')
                            </div>
                        </div>
                    </div>
                    @endif
                    <!-- Avion Section -->
                    <div class="card anac-show__card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span class="anac-card-head">
                                <span class="anac-card-head__icon"><i class="fas fa-plane" aria-hidden="true"></i></span>
                                <h3 class="anac-card-head__title">Information sur l'avion</h3>
                            </span>

                        </div>
                        @if (isset($avions) && $avions->isNotEmpty())
                        <div class="card-body">


                            <div class="row mt-4" id="avionsTableContainer">
                                <div class="col-lg-12">
                                    <div class="table-responsive">
                                    <table class="table table-striped table-bordered" id="avionsTable">
                                        <thead>
                                            <tr>
                                                @if (auth()->user()->hasRole(['dta', 'dg']) && $isReviewable)
                                                <th><input type="checkbox" class="select-all-checkbox" data-type="avions" {{ $isLocked ? 'disabled' : '' }}></th>
                                                @endif
                                                <th>Immatriculation</th>
                                                <th>Type</th>
                                                <th>Opérateur</th>
                                                @if (auth()->user()->hasRole(['dta', 'dg']))
                                                <th>Statut</th>
                                                @if($isReviewable)<th>Actions</th>@endif
                                                @endif
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($avions as $avionItem)
                                            <tr id="avion-{{ $avionItem->id }}">
                                                @if (auth()->user()->hasRole(['dta', 'dg']) && $isReviewable)
                                                <td><input type="checkbox" class="item-checkbox" data-type="avions" value="{{ $avionItem->id }}" data-label="{{ $avionItem->immatriculation }}" {{ $isLocked ? 'disabled' : '' }}></td>
                                                @endif
                                                <td>{{ $avionItem->immatriculation }}</td>
                                                <td>{{ $avionItem->type->code ?? 'N/A' }}</td>
                                                <td>{{ $avionItem->operateur_nom ?? 'N/A' }}</td>
                                                @if (auth()->user()->hasRole(['dta', 'dg']))
                                                <td>
                                                    @if (is_null($avionItem->valider))
                                                    <span class="validation-badge pending">@lang('trans.not_verified')</span>
                                                    @elseif ($avionItem->valider == 1)
                                                    <span class="validation-badge validated">@lang('trans.validated')</span>
                                                    @else
                                                    <span class="validation-badge rejected">@lang('trans.rejected')</span>
                                                    @endif
                                                    @if (!empty($avionItem->motif))
                                                    <button type="button" class="anac-motif-chip"
                                                            data-motif="{{ $avionItem->motif }}"
                                                            data-group="@lang('trans.decision_group_aircraft')"
                                                            data-item="{{ $avionItem->immatriculation }}"
                                                            title="@lang('trans.view_rejection_reason_hint')" aria-label="@lang('trans.view_rejection_reason_hint')">
                                                        <i class="fas fa-comment-dots" aria-hidden="true"></i>
                                                        <span>{{ \Illuminate\Support\Str::limit($avionItem->motif, 16, '…') }}</span>
                                                    </button>
                                                    @endif
                                                </td>
                                                @if($isReviewable)
<td>

                                                    <button type="button" class="btn btn-success btn-sm mr-1"
                                                        {{ $isLocked ? 'disabled' : '' }} title="@lang('trans.approve_line_hint')" aria-label="@lang('trans.approve_line_hint')"
                                                        onclick="openDecisionModal('avions', '{{ $avionItem->id }}', '{{ $demandeAutorisation->id }}', 'approve')">
                                                        <i class="fas fa-check" aria-hidden="true"></i>
                                                    </button>

                                                    <button type="button" class="btn btn-danger btn-sm"
                                                        {{ $isLocked ? 'disabled' : '' }} title="@lang('trans.reject_line_hint')" aria-label="@lang('trans.reject_line_hint')"
                                                        onclick="openDecisionModal('avions', '{{ $avionItem->id }}', '{{ $demandeAutorisation->id }}', 'reject')">
                                                        <i class="fas fa-ban" aria-hidden="true"></i>
                                                    </button>
</td>
@endif

                                                @endif
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                    </div>
                                </div>
                            </div>


                        </div>
                    </div>
                    @endif
                    <!-- Vol Section -->
                    @if (isset($vols) && $vols->isNotEmpty())
                    <div class="card anac-show__card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span class="anac-card-head">
                                <span class="anac-card-head__icon"><i class="fas fa-route" aria-hidden="true"></i></span>
                                <h3 class="anac-card-head__title">Information sur le vol</h3>
                            </span>

                        </div>
                        <div class="card-body">


                            <div class="row mt-4" id="volsTableContainer">
                                <div class="col-lg-12">
                                    <div class="table-responsive">
                                    <table class="table table-striped table-bordered" id="volsTable">
                                        <thead>
                                            <tr>
                                                @if (auth()->user()->hasRole(['dta', 'dg']) && $isReviewable)
                                                <th><input type="checkbox" class="select-all-checkbox" data-type="vols" {{ $isLocked ? 'disabled' : '' }}></th>
                                                @endif
                                                <th>@lang('trans.flight_number')</th>

                                                <th>@lang('trans.start_aeroport')</th>
                                                <th>@lang('trans.end_aeroport')</th>
                                                <th>@lang('trans.departure_time')</th>
                                                <th>@lang('trans.arrival_time')</th>
                                                <th>@lang('trans.nb_passagers')</th>
                                                <th>Itinéraire</th>

                                                @if (auth()->user()->hasRole(['dta', 'dg']))
                                                <th>@lang('trans.status')</th>
                                                @if($isReviewable)<th>@lang('trans.actions')</th>@endif
                                                @endif
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($vols as $volItem)
                                            @php
                                            // Récupérer les escales pour ce vol
                                            $escales = $volItem->escales()->orderBy('ordre')->get();
                                            $routeString = optional($volItem->aeroportDepart)->codeICAO ?? $volItem->nom_piste_depart ?? 'N/A';
                                            if ($escales->isNotEmpty()) {
                                            foreach ($escales as $escale) {
                                            $routeString .= ' → ' . $escale->aeroport->codeICAO;
                                            }
                                            }
                                            $routeString .= ' → ' . (optional($volItem->aeroportArrivee)->codeICAO ?? $volItem->nom_piste_arrivee ?? 'N/A');
                                            @endphp
                                            <tr id="vol-{{ $volItem->id }}">
                                                @if (auth()->user()->hasRole(['dta', 'dg']) && $isReviewable)
                                                <td><input type="checkbox" class="item-checkbox" data-type="vols" value="{{ $volItem->id }}" data-label="{{ $volItem->numero_vol }}" {{ $isLocked ? 'disabled' : '' }}></td>
                                                @endif
                                                <td>{{ $volItem->numero_vol }}</td>

                                                <td>{{ optional($volItem->aeroportDepart)->codeICAO ?? $volItem->nom_piste_depart ?? 'N/A' }}</td>
                                                <td>{{ optional($volItem->aeroportArrivee)->codeICAO ?? $volItem->nom_piste_arrivee ?? 'N/A' }}</td>
                                                <td>{{ date('H:i', strtotime($volItem->date_depart)) }}</td>
                                                <td>{{ date('H:i', strtotime($volItem->date_arrivee)) }}</td>
                                                <td>{{ $volItem->nbr_passagers }}</td>
                                                <td>
                                                    <small class="text-muted">{{ $routeString }}</small><br>
                                                    <small>
                                                        @if ($escales->isNotEmpty())
                                                        @foreach ($escales as $escale)
                                                        {{ date('H:i', strtotime($escale->date_arrivee)) }}
                                                        {{ $escale->aeroport->codeICAO }}
                                                        {{ date('H:i', strtotime($escale->date_depart)) }}@if(!$loop->last) → @endif
                                                        @endforeach
                                                        @else
                                                        Aucune aéroport intermédiaire
                                                        @endif
                                                    </small>
                                                </td>
                                                @if (auth()->user()->hasRole(['dta', 'dg']))
                                                <td>
                                                    @if (is_null($volItem->valider))
                                                    <span class="validation-badge pending">@lang('trans.not_verified')</span>
                                                    @elseif ($volItem->valider == 1)
                                                    <span class="validation-badge validated">@lang('trans.validated')</span>
                                                    @else
                                                    <span class="validation-badge rejected">@lang('trans.rejected')</span>
                                                    @endif
                                                    @if (!empty($volItem->motif))
                                                    <button type="button" class="anac-motif-chip"
                                                            data-motif="{{ $volItem->motif }}"
                                                            data-group="@lang('trans.decision_group_flight')"
                                                            data-item="{{ $volItem->numero_vol }}"
                                                            title="@lang('trans.view_rejection_reason_hint')" aria-label="@lang('trans.view_rejection_reason_hint')">
                                                        <i class="fas fa-comment-dots" aria-hidden="true"></i>
                                                        <span>{{ \Illuminate\Support\Str::limit($volItem->motif, 16, '…') }}</span>
                                                    </button>
                                                    @endif
                                                </td>
                                                @if($isReviewable)
<td>

                                                    <button type="button" class="btn btn-success btn-sm mr-1"
                                                        {{ $isLocked ? 'disabled' : '' }} title="@lang('trans.approve_line_hint')" aria-label="@lang('trans.approve_line_hint')"
                                                        onclick="openDecisionModal('vols', '{{ $volItem->id }}', '{{ $demandeAutorisation->id }}', 'approve')">
                                                        <i class="fas fa-check" aria-hidden="true"></i>
                                                    </button>

                                                    <button type="button" class="btn btn-danger btn-sm"
                                                        {{ $isLocked ? 'disabled' : '' }} title="@lang('trans.reject_line_hint')" aria-label="@lang('trans.reject_line_hint')"
                                                        onclick="openDecisionModal('vols', '{{ $volItem->id }}', '{{ $demandeAutorisation->id }}', 'reject')">
                                                        <i class="fas fa-ban" aria-hidden="true"></i>
                                                    </button>
</td>
@endif

                                                @endif
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                    </div>
                                </div>
                            </div>


                        </div>
                    </div>
                    @endif
                    <!-- Flight Crew Section -->
                    @if ($equipe_vols->isNotEmpty())
                    <div class="card anac-show__card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span class="anac-card-head">
                                <span class="anac-card-head__icon"><i class="fas fa-users" aria-hidden="true"></i></span>
                                <h3 class="anac-card-head__title">@lang('trans.flight_crew')</h3>
                            </span>

                        </div>
                        <div class="card-body">


                            <div class="row mt-4">
                                <div class="col-lg-12">
                                    <div class="table-responsive">
                                    <table class="table table-striped table-bordered" id="crewTable">
                                        <thead>
                                            <tr>
                                                @if (auth()->user()->hasRole(['dta', 'dg']) && $isReviewable)
                                                <th><input type="checkbox" class="select-all-checkbox" data-type="equipe_vols" {{ $isLocked ? 'disabled' : '' }}></th>
                                                @endif
                                                <th>@lang('trans.role')</th>
                                                <th>@lang('trans.license')</th>
                                                <th>@lang('trans.proof')</th>
                                                @if (auth()->user()->hasRole(['dta', 'dg']))
                                                <th>Statut</th>
                                                @if($isReviewable)<th>Actions</th>@endif
                                                @endif
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($equipe_vols as $membre)
                                            <tr id="membre-{{ $membre->id }}">
                                                @if (auth()->user()->hasRole(['dta', 'dg']) && $isReviewable)
                                                <td><input type="checkbox" class="item-checkbox" data-type="equipe_vols" value="{{ $membre->id }}" data-label="{{ strtoupper($membre->fonction) }}{{ $membre->licence_numero ? ' · ' . $membre->licence_numero : '' }}" {{ $isLocked ? 'disabled' : '' }}></td>
                                                @endif
                                                <td>{{ strtoupper($membre->fonction) }}</td>
                                                <td>
                                                    @if ($membre->licence_numero)
                                                    {{ $membre->licence_numero }}
                                                    ({{ $membre->licence_expiration ? $membre->licence_expiration->format('d/m/Y') : 'N/A' }})
                                                    @else
                                                    N/A
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($membre->justificatif)
                                                    <a href="{{ asset('/uploads/' . $membre->justificatif) }}"
                                                        target="_blank" class="btn btn-sm btn-primary">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    @else
                                                    N/A
                                                    @endif
                                                </td>
                                                @if (auth()->user()->hasRole(['dta', 'dg']))
                                                <td>
                                                    @if (is_null($membre->valider))
                                                    <span class="validation-badge pending">@lang('trans.not_verified')</span>
                                                    @elseif ($membre->valider == 1)
                                                    <span class="validation-badge validated">@lang('trans.validated')</span>
                                                    @else
                                                    <span class="validation-badge rejected">@lang('trans.rejected')</span>
                                                    @endif
                                                    @if (!empty($membre->motif))
                                                    <button type="button" class="anac-motif-chip"
                                                            data-motif="{{ $membre->motif }}"
                                                            data-group="@lang('trans.decision_group_crew')"
                                                            data-item="{{ strtoupper($membre->fonction) }}{{ $membre->licence_numero ? ' · ' . $membre->licence_numero : '' }}"
                                                            title="@lang('trans.view_rejection_reason_hint')" aria-label="@lang('trans.view_rejection_reason_hint')">
                                                        <i class="fas fa-comment-dots" aria-hidden="true"></i>
                                                        <span>{{ \Illuminate\Support\Str::limit($membre->motif, 16, '…') }}</span>
                                                    </button>
                                                    @endif
                                                </td>
                                                @if($isReviewable)
<td>

                                                    <button type="button" class="btn btn-success btn-sm mr-1"
                                                        {{ $isLocked ? 'disabled' : '' }} title="@lang('trans.approve_line_hint')" aria-label="@lang('trans.approve_line_hint')"
                                                        onclick="openDecisionModal('equipe_vols', '{{ $membre->id }}', '{{ $demandeAutorisation->id }}', 'approve')">
                                                        <i class="fas fa-check" aria-hidden="true"></i>
                                                    </button>

                                                    <button type="button" class="btn btn-danger btn-sm"
                                                        {{ $isLocked ? 'disabled' : '' }} title="@lang('trans.reject_line_hint')" aria-label="@lang('trans.reject_line_hint')"
                                                        onclick="openDecisionModal('equipe_vols', '{{ $membre->id }}', '{{ $demandeAutorisation->id }}', 'reject')">
                                                        <i class="fas fa-ban" aria-hidden="true"></i>
                                                    </button>
</td>
@endif

                                                @endif
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                    </div>
                                </div>
                            </div>

                        </div>

                    </div>
                    @endif
                    @if ($fretVols->isNotEmpty())
                    <!-- Freight Section -->
                    <div class="card anac-show__card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span class="anac-card-head">
                                <span class="anac-card-head__icon"><i class="fas fa-box" aria-hidden="true"></i></span>
                                <h3 class="anac-card-head__title">@lang('trans.freight')</h3>
                            </span>

                        </div>
                        <div class="card-body">


                            <div class="row mt-4">
                                <div class="col-lg-12">
                                    <div class="table-responsive">
                                    <table class="table table-striped table-bordered" id="fretTable">
                                        <thead>
                                            <tr>
                                                @if (auth()->user()->hasRole(['dta', 'dg']) && $isReviewable)
                                                <th><input type="checkbox" class="select-all-checkbox" data-type="fret_vols" {{ $isLocked ? 'disabled' : '' }}></th>
                                                @endif
                                                <th>@lang('trans.nature')</th>
                                                <th>@lang('trans.weight_kg')</th>
                                                <th>@lang('trans.description')</th>
                                                @if (auth()->user()->hasRole(['dta', 'dg']))
                                                <th>Statut</th>
                                                @if($isReviewable)<th>Actions</th>@endif
                                                @endif
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($fretVols as $fret)
                                            <tr id="fret-{{ $fret->id }}">
                                                @if (auth()->user()->hasRole(['dta', 'dg']) && $isReviewable)
                                                <td><input type="checkbox" class="item-checkbox" data-type="fret_vols" value="{{ $fret->id }}" data-label="{{ strtoupper($fret->nature) }}" {{ $isLocked ? 'disabled' : '' }}></td>
                                                @endif
                                                <td>{{ strtoupper($fret->nature) }}</td>
                                                <td>{{ $fret->poids }} kg</td>
                                                <td>{{ $fret->instructions_speciales }}</td>
                                                @if (auth()->user()->hasRole(['dta', 'dg']))
                                                <td>
                                                    @if (is_null($fret->valider))
                                                    <span class="validation-badge pending">@lang('trans.not_verified')</span>
                                                    @elseif ($fret->valider == 1)
                                                    <span class="validation-badge validated">@lang('trans.validated')</span>
                                                    @else
                                                    <span class="validation-badge rejected">@lang('trans.rejected')</span>
                                                    @endif
                                                    @if (!empty($fret->motif))
                                                    <button type="button" class="anac-motif-chip"
                                                            data-motif="{{ $fret->motif }}"
                                                            data-group="@lang('trans.decision_group_freight')"
                                                            data-item="{{ strtoupper($fret->nature) }}"
                                                            title="@lang('trans.view_rejection_reason_hint')" aria-label="@lang('trans.view_rejection_reason_hint')">
                                                        <i class="fas fa-comment-dots" aria-hidden="true"></i>
                                                        <span>{{ \Illuminate\Support\Str::limit($fret->motif, 16, '…') }}</span>
                                                    </button>
                                                    @endif
                                                </td>
                                                @if($isReviewable)
<td>

                                                    <button type="button" class="btn btn-success btn-sm mr-1"
                                                        {{ $isLocked ? 'disabled' : '' }} title="@lang('trans.approve_line_hint')" aria-label="@lang('trans.approve_line_hint')"
                                                        onclick="openDecisionModal('fret_vols', '{{ $fret->id }}', '{{ $demandeAutorisation->id }}', 'approve')">
                                                        <i class="fas fa-check" aria-hidden="true"></i>
                                                    </button>

                                                    <button type="button" class="btn btn-danger btn-sm"
                                                        {{ $isLocked ? 'disabled' : '' }} title="@lang('trans.reject_line_hint')" aria-label="@lang('trans.reject_line_hint')"
                                                        onclick="openDecisionModal('fret_vols', '{{ $fret->id }}', '{{ $demandeAutorisation->id }}', 'reject')">
                                                        <i class="fas fa-ban" aria-hidden="true"></i>
                                                    </button>
</td>
@endif

                                                @endif
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                    @endif
                        @if ($personnesDeces->isNotEmpty())
                                        <div class="card anac-show__card">
                    <div class="card-header">
                        <span class="anac-card-head">
                            <span class="anac-card-head__icon"><i class="fas fa-heart-broken" aria-hidden="true"></i></span>
                            <h3 class="anac-card-head__title">@lang('trans.deceased_persons')</h3>
                        </span>
                    </div>
                    <div class="card-body">
                            <div class="row mt-4">
                                <div class="col-lg-12">
                                    <table class="table table-striped table-bordered" id="deceasedPersonsTable">
                                        <thead>
                                            <tr>
                                                @if($isReviewable)<th><input type="checkbox" class="select-all-checkbox" data-type="personne_deces" {{ $isLocked ? 'disabled' : '' }}></th>@endif
                                                <th>@lang('trans.full_name')</th>
                                                <th>@lang('trans.passport_number')</th>
                                                <th>@lang('trans.proof')</th>
                                                @if($isReviewable)<th>@lang('trans.actions')</th>@endif
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($personnesDeces as $personne)
                                                <tr id="personne-{{ $personne->id }}">
                                                    @if($isReviewable)<td><input type="checkbox" class="item-checkbox" data-type="personne_deces" value="{{ $personne->id }}" data-label="{{ $personne->nom_prenom }}" {{ $isLocked ? 'disabled' : '' }}></td>@endif
                                                    <td>{{ $personne->nom_prenom }}</td>
                                                    <td>{{ $personne->numero_passport ?? 'N/A' }}</td>
                                                    <td>
                                                        @if ($personne->justificatif)
                                                            <a href="{{ asset('/uploads/' . $personne->justificatif) }}"
                                                                target="_blank" class="btn btn-sm btn-primary">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                        @else
                                                            N/A
                                                        @endif
                                                    </td>
@if($isReviewable)
<td>

                                                    @if ($personne->valider == 1)
                                                    <span class="badge bg-success">@lang('trans.approved')</span>
                                                    @elseif (!is_null($personne->valider))
                                                    <span class="badge bg-danger">@lang('trans.rejected')</span>
                                                    @endif

                                                    @if (!empty($personne->motif))
                                                    <button type="button" class="anac-motif-chip"
                                                            data-motif="{{ $personne->motif }}"
                                                            data-group="@lang('trans.decision_group_deceased')"
                                                            data-item="{{ $personne->nom_prenom }}"
                                                            title="@lang('trans.view_rejection_reason_hint')" aria-label="@lang('trans.view_rejection_reason_hint')">
                                                        <i class="fas fa-comment-dots" aria-hidden="true"></i>
                                                        <span>{{ \Illuminate\Support\Str::limit($personne->motif, 16, '…') }}</span>
                                                    </button>
                                                    @endif

                                                    <button type="button" class="btn btn-success btn-sm mr-1"
                                                        {{ $isLocked ? 'disabled' : '' }} title="@lang('trans.approve_line_hint')" aria-label="@lang('trans.approve_line_hint')"
                                                        onclick="openDecisionModal('personne_deces', '{{ $personne->id }}', '{{ $demandeAutorisation->id }}', 'approve')">
                                                        <i class="fas fa-check" aria-hidden="true"></i>
                                                    </button>

                                                    <button type="button" class="btn btn-danger btn-sm"
                                                        {{ $isLocked ? 'disabled' : '' }} title="@lang('trans.reject_line_hint')" aria-label="@lang('trans.reject_line_hint')"
                                                        onclick="openDecisionModal('personne_deces', '{{ $personne->id }}', '{{ $demandeAutorisation->id }}', 'reject')">
                                                        <i class="fas fa-ban" aria-hidden="true"></i>
                                                    </button>
</td>
@endif
                                                </tr>

                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                                                </div>
                </div>
                        @endif

                        {{-- MDN List --}}
                        @if(isset($mdns) && $mdns->isNotEmpty())
                            <div class="row mt-4">
                                <div class="col-lg-12">
                                    <div class="table-responsive">
                                    <table class="table table-striped table-bordered" id="mdnTable">
                                        <thead>
                                            <tr>
                                                @if($isReviewable)<th><input type="checkbox" class="select-all-checkbox" data-type="mdns" {{ $isLocked ? 'disabled' : '' }}></th>@endif
                                                <th>@lang('trans.authorization_date')</th>
                                                <th>@lang('trans.mdn_number')</th>
                                                <th>@lang('trans.nationality')</th>
                                                @if($isReviewable)<th>@lang('trans.actions')</th>@endif
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($mdns as $mdn)
                                                <tr id="mdn-{{ $mdn->id }}">
                                                    @if($isReviewable)<td><input type="checkbox" class="item-checkbox" data-type="mdns" value="{{ $mdn->id }}" data-label="{{ $mdn->numero_mdn }}" {{ $isLocked ? 'disabled' : '' }}></td>@endif
                                                    <td>{{ $mdn->formatted_date_autorisation }}</td>
                                                    <td>{{ $mdn->numero_mdn }}</td>
                                                    <td>
                                                        <span class="badge badge-info">
                                                            {{ $mdn->pays->nom ?? 'NR' }}
                                                        </span>
                                                    </td>
                                                    @if($isReviewable)
<td>

                                                    @if ($mdn->valider == 1)
                                                    <span class="badge bg-success">@lang('trans.approved')</span>
                                                    @elseif (!is_null($mdn->valider))
                                                    <span class="badge bg-danger">@lang('trans.rejected')</span>
                                                    @endif

                                                    @if (!empty($mdn->motif))
                                                    <button type="button" class="anac-motif-chip"
                                                            data-motif="{{ $mdn->motif }}"
                                                            data-group="@lang('trans.decision_group_mdn')"
                                                            data-item="{{ $mdn->numero_mdn }}"
                                                            title="@lang('trans.view_rejection_reason_hint')" aria-label="@lang('trans.view_rejection_reason_hint')">
                                                        <i class="fas fa-comment-dots" aria-hidden="true"></i>
                                                        <span>{{ \Illuminate\Support\Str::limit($mdn->motif, 16, '…') }}</span>
                                                    </button>
                                                    @endif

                                                    <button type="button" class="btn btn-success btn-sm mr-1"
                                                        {{ $isLocked ? 'disabled' : '' }} title="@lang('trans.approve_line_hint')" aria-label="@lang('trans.approve_line_hint')"
                                                        onclick="openDecisionModal('mdns', '{{ $mdn->id }}', '{{ $demandeAutorisation->id }}', 'approve')">
                                                        <i class="fas fa-check" aria-hidden="true"></i>
                                                    </button>

                                                    <button type="button" class="btn btn-danger btn-sm"
                                                        {{ $isLocked ? 'disabled' : '' }} title="@lang('trans.reject_line_hint')" aria-label="@lang('trans.reject_line_hint')"
                                                        onclick="openDecisionModal('mdns', '{{ $mdn->id }}', '{{ $demandeAutorisation->id }}', 'reject')">
                                                        <i class="fas fa-ban" aria-hidden="true"></i>
                                                    </button>
</td>
@endif
                                                </tr>

                                            @endforeach
                                        </tbody>
                                    </table>
                                    </div>
                                </div>
                            </div>
                        @endif
                    <!-- Receiving Party Section -->
                    @if ($receivingParties->isNotEmpty())
                    <div class="card anac-show__card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span class="anac-card-head">
                                <span class="anac-card-head__icon"><i class="fas fa-address-book" aria-hidden="true"></i></span>
                                <h3 class="anac-card-head__title">Renseignements sur le Receiving-party</h3>
                            </span>

                        </div>
                        <div class="card-body">


                            <div class="row mt-4">
                                <div class="col-lg-12">
                                    <div class="table-responsive">
                                    <table class="table table-striped table-bordered">
                                        <thead>
                                            <tr>
                                                @if (auth()->user()->hasRole(['dta', 'dg']) && $isReviewable)
                                                <th><input type="checkbox" class="select-all-checkbox" data-type="receiving_parties" {{ $isLocked ? 'disabled' : '' }}></th>
                                                @endif
                                                <th>Contact</th>
                                                <th>Téléphone</th>
                                                <th>Email</th>
                                                <th>Fonction</th>
                                                <th>Piece d'identité</th>
                                                @if (auth()->user()->hasRole(['dta', 'dg']))
                                                <th>Statut</th>
                                                @if($isReviewable)<th>Actions</th>@endif
                                                @endif
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($receivingParties as $party)
                                            <tr id="party-{{ $party->id }}">
                                                @if (auth()->user()->hasRole(['dta', 'dg']) && $isReviewable)
                                                <td><input type="checkbox" class="item-checkbox" data-type="receiving_parties" value="{{ $party->id }}" data-label="{{ $party->nom_contact }}" {{ $isLocked ? 'disabled' : '' }}></td>
                                                @endif
                                                <td>{{ $party->nom_contact }}</td>
                                                <td>{{ $party->telephone_contact }}</td>
                                                <td>{{ $party->email_contact }}</td>
                                                <td>{{ $party->fonction_contact }}</td>
                                                <td>
                                                    <a href="{{ asset('/uploads/' . $party->piece_identite_path) }}"
                                                        target="_blank" class="btn btn-sm btn-primary">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </td>
                                                @if (auth()->user()->hasRole(['dta', 'dg']))
                                                <td>
                                                    @if (is_null($party->valider))
                                                    <span class="validation-badge pending">@lang('trans.not_verified')</span>
                                                    @elseif ($party->valider == 1)
                                                    <span class="validation-badge validated">@lang('trans.validated')</span>
                                                    @else
                                                    <span class="validation-badge rejected">@lang('trans.rejected')</span>
                                                    @endif
                                                    @if (!empty($party->motif))
                                                    <button type="button" class="anac-motif-chip"
                                                            data-motif="{{ $party->motif }}"
                                                            data-group="@lang('trans.decision_group_receiving')"
                                                            data-item="{{ $party->nom_contact }}"
                                                            title="@lang('trans.view_rejection_reason_hint')" aria-label="@lang('trans.view_rejection_reason_hint')">
                                                        <i class="fas fa-comment-dots" aria-hidden="true"></i>
                                                        <span>{{ \Illuminate\Support\Str::limit($party->motif, 16, '…') }}</span>
                                                    </button>
                                                    @endif
                                                </td>
                                                @if($isReviewable)
<td>

                                                    <button type="button" class="btn btn-success btn-sm mr-1"
                                                        {{ $isLocked ? 'disabled' : '' }} title="@lang('trans.approve_line_hint')" aria-label="@lang('trans.approve_line_hint')"
                                                        onclick="openDecisionModal('receiving_parties', '{{ $party->id }}', '{{ $demandeAutorisation->id }}', 'approve')">
                                                        <i class="fas fa-check" aria-hidden="true"></i>
                                                    </button>

                                                    <button type="button" class="btn btn-danger btn-sm"
                                                        {{ $isLocked ? 'disabled' : '' }} title="@lang('trans.reject_line_hint')" aria-label="@lang('trans.reject_line_hint')"
                                                        onclick="openDecisionModal('receiving_parties', '{{ $party->id }}', '{{ $demandeAutorisation->id }}', 'reject')">
                                                        <i class="fas fa-ban" aria-hidden="true"></i>
                                                    </button>
</td>
@endif

                                                @endif
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                    @endif
                    <!-- Documents Section -->
                    @if ($demandeAutorisation->hasDocuments())
                    <div class="card anac-show__card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span class="anac-card-head">
                                <span class="anac-card-head__icon"><i class="fas fa-folder-open" aria-hidden="true"></i></span>
                                <h3 class="anac-card-head__title">Documents</h3>
                            </span>

                        </div>
                        <div class="card-body">


                            <div class="row mt-4">
                                <div class="col-12">
                                    <div class="table-responsive">
                                    <table class="table table-striped" id="documentsTable">
                                        <thead>
                                            <tr>
                                                @if (auth()->user()->hasRole(['dta', 'dg']) && $isReviewable)
                                                <th><input type="checkbox" class="select-all-checkbox" data-type="document_autorisations" {{ $isLocked ? 'disabled' : '' }}></th>
                                                @endif
                                                <th>Type</th>
                                                <th>Document</th>
                                                @if (auth()->user()->hasRole(['dta', 'dg']))
                                                <th>Statut</th>
                                                @if($isReviewable)<th>Actions</th>@endif
                                                @endif
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($demandeAutorisation->documents as $document)
                                            <tr id="document-{{ $document->id }}">
                                                @if (auth()->user()->hasRole(['dta', 'dg']) && $isReviewable)
                                                <td><input type="checkbox" class="item-checkbox" data-type="document_autorisations" value="{{ $document->id }}" data-label="{{ LaravelLocalization::getCurrentLocale() == 'fr' ? optional($document->typeDocument)->nom_fr : optional($document->typeDocument)->nom_en }}" {{ $isLocked ? 'disabled' : '' }}></td>
                                                @endif
                                                <td>
                                                    {{ LaravelLocalization::getCurrentLocale() == 'fr' ? optional($document->typeDocument)->nom_fr : optional($document->typeDocument)->nom_en }}
                                                </td>
                                                <td>
                                                    <a href="{{ $document->file_url }}" target="_blank"
                                                        class="btn btn-sm btn-primary">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </td>
                                                @if (auth()->user()->hasRole(['dta', 'dg']))
                                                <td>
                                                    @if (is_null($document->valider))
                                                    <span class="validation-badge pending">@lang('trans.not_verified')</span>
                                                    @elseif ($document->valider == 1)
                                                    <span class="validation-badge validated">@lang('trans.validated')</span>
                                                    @else
                                                    <span class="validation-badge rejected">@lang('trans.rejected')</span>
                                                    @endif
                                                    @if (!empty($document->motif))
                                                    <button type="button" class="anac-motif-chip"
                                                            data-motif="{{ $document->motif }}"
                                                            data-group="@lang('trans.decision_group_documents')"
                                                            data-item="{{ LaravelLocalization::getCurrentLocale() == 'fr' ? optional($document->typeDocument)->nom_fr : optional($document->typeDocument)->nom_en }}"
                                                            title="@lang('trans.view_rejection_reason_hint')" aria-label="@lang('trans.view_rejection_reason_hint')">
                                                        <i class="fas fa-comment-dots" aria-hidden="true"></i>
                                                        <span>{{ \Illuminate\Support\Str::limit($document->motif, 16, '…') }}</span>
                                                    </button>
                                                    @endif
                                                </td>
                                                @if($isReviewable)
<td>

                                                    <button type="button" class="btn btn-success btn-sm mr-1"
                                                        {{ $isLocked ? 'disabled' : '' }} title="@lang('trans.approve_line_hint')" aria-label="@lang('trans.approve_line_hint')"
                                                        onclick="openDecisionModal('document_autorisations', '{{ $document->id }}', '{{ $demandeAutorisation->id }}', 'approve')">
                                                        <i class="fas fa-check" aria-hidden="true"></i>
                                                    </button>

                                                    <button type="button" class="btn btn-danger btn-sm"
                                                        {{ $isLocked ? 'disabled' : '' }} title="@lang('trans.reject_line_hint')" aria-label="@lang('trans.reject_line_hint')"
                                                        onclick="openDecisionModal('document_autorisations', '{{ $document->id }}', '{{ $demandeAutorisation->id }}', 'reject')">
                                                        <i class="fas fa-ban" aria-hidden="true"></i>
                                                    </button>
</td>
@endif

                                                @endif
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                    @endif
        </div>
    </div>
</div>

<!-- Modale de décision partagée : approuver ou rejeter les éléments sélectionnés. -->
<div class="modal fade" id="decisionModal" tabindex="-1" aria-labelledby="decisionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content anac-modal" id="decisionModalContent">
            <div class="modal-header">
                <h5 class="modal-title" id="decisionModalLabel">
                    <i class="fas fa-check" id="decisionModalIcon" aria-hidden="true"></i>
                    <span id="decisionModalTitle"></span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form id="decisionForm" method="POST" action="{{ route('vr.handle_approval') }}">
                @csrf
                <input type="hidden" name="action_type" id="modalActionType">
                <input type="hidden" name="table" id="modalTable">
                <input type="hidden" name="id" id="modalId">
                <input type="hidden" name="demande_id" id="modalDemandeId">

                <div class="modal-body">
                    {{-- Contexte : ce que l'on s'apprête à faire, et sur quel dossier. --}}
                    <div class="anac-decision__context">
                        <span class="anac-decision__context-icon">
                            <i class="fas fa-check" id="decisionContextIcon" aria-hidden="true"></i>
                        </span>
                        <div>
                            <p class="anac-decision__lead" id="decisionLead"></p>
                            <p class="anac-decision__code">
                                <i class="fas fa-file-signature" aria-hidden="true"></i>
                                @lang('trans.application')
                                <strong>{{ $demandeAutorisation->code ?? 'N/A' }}</strong>
                            </p>
                        </div>
                    </div>

                    {{-- Récapitulatif des éléments concernés (rempli par le script). --}}
                    <div class="anac-decision__summary">
                        <h6 class="anac-decision__summary-title">
                            <i class="fas fa-list-ul" aria-hidden="true"></i>
                            @lang('trans.decision_items_concerned')
                            <span class="anac-decision__total" id="decisionTotal">0</span>
                        </h6>
                        <ul class="anac-decision__list" id="decisionSummary"></ul>
                    </div>

                    {{-- Conséquence de l'action, formulée explicitement. --}}
                    <div class="anac-decision__notice" id="decisionNotice" role="status">
                        <i class="fas fa-info-circle" id="decisionNoticeIcon" aria-hidden="true"></i>
                        <span id="decisionNoticeText"></span>
                    </div>

                    {{-- Motif de rejet : un champ par ligne sélectionnée (rempli par le script). --}}
                    <div class="anac-decision__reasons" id="reasonFieldGroup" hidden>
                        <div class="anac-decision__summary">
                            <h6 class="anac-decision__summary-title">
                                <i class="fas fa-pen" aria-hidden="true"></i>
                                @lang('trans.decision_reasons_title')
                                <span class="anac-decision__total" id="decisionReasonsCount">0</span>
                            </h6>
                            <div class="anac-decision__reasons-list" id="decisionReasons"></div>
                        </div>

                        <p class="anac-field-error" id="modalMotifError" role="alert" hidden></p>
                        <p class="anac-field-hint mb-0" id="modalMotifHint">@lang('trans.decision_reason_hint')</p>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                    </button>
                    <button type="button" class="btn anac-action anac-action--green" id="modalSubmitBtn"></button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modale de lecture d'un motif de rejet (puce « motif » des tableaux). -->
<div class="modal fade" id="rejectionReasonModal" tabindex="-1" aria-labelledby="rejectionReasonModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content anac-modal anac-modal--danger anac-decision--danger">
            <div class="modal-header">
                <h5 class="modal-title" id="rejectionReasonModalLabel">
                    <i class="fas fa-comment-dots" aria-hidden="true"></i>
                    @lang('trans.rejection_reason_label')
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                {{-- Rappel du contexte : rubrique du dossier et élément concerné. --}}
                <div class="anac-decision__context">
                    <span class="anac-decision__context-icon">
                        <i class="fas fa-ban" aria-hidden="true"></i>
                    </span>
                    <div>
                        <p class="anac-decision__lead" id="rejectionReasonGroup"></p>
                        <p class="anac-decision__code">
                            <i class="fas fa-tag" aria-hidden="true"></i>
                            <strong id="rejectionReasonItem"></strong>
                        </p>
                    </div>
                </div>

                <div class="mt-3">
                    <span class="validation-badge rejected mr-2">@lang('trans.rejected')</span>
                    <span class="anac-reason-detail__label">@lang('trans.rejection_reason_recorded')</span>
                </div>

                {{-- Motif enregistré, affiché intégralement. --}}
                <div class="anac-reason-detail">
                    <span class="anac-reason-detail__icon">
                        <i class="fas fa-quote-left" aria-hidden="true"></i>
                    </span>
                    <p class="anac-reason-detail__text" id="rejectionReasonText"></p>
                </div>

                <p class="anac-field-hint mb-0">
                    <i class="fas fa-info-circle" aria-hidden="true"></i>
                    @lang('trans.rejection_reason_shared')
                </p>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.close')
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modales des actions de workflow (partagées avec la liste). --}}
@include('dir.demandeAutorisations.modals.annotation')
@include('dir.demandeAutorisations.modals.rejection')
@include('dir.demandeAutorisations.modals.achievement')
@include('dir.demandeAutorisations.modals.dg-annotation')
@include('dir.demandeAutorisations.modals.retrait-directions')
@include('dir.demandeAutorisations.modals.notifications-modal', ['demande' => $demandeAutorisation])
@endsection

@push('script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/summernote/0.8.18/summernote-bs4.min.js"></script>
<script src="{{ asset('assets/admin/plugins/select2/js/select2.full.min.js') }}"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script>
        // Contenus et comportement de la modale de décision, par action.
        const decisionUi = {
            approve: {
                title: @json(__('trans.decision_approve_title')),
                lead: @json(__('trans.decision_approve_lead')),
                notice: @json(__('trans.decision_approve_notice')),
                noticeIcon: 'fa-check-circle',
                icon: 'fa-check',
                submit: @json(__('trans.decision_submit_approve')),
                submitClass: 'btn anac-action anac-action--green',
                success: @json(__('trans.decision_approve_success'))
            },
            reject: {
                title: @json(__('trans.decision_reject_title')),
                lead: @json(__('trans.decision_reject_lead')),
                notice: @json(__('trans.decision_reject_notice')),
                noticeIcon: 'fa-exclamation-triangle',
                icon: 'fa-ban',
                submit: @json(__('trans.decision_submit_reject')),
                submitClass: 'btn anac-action anac-action--red',
                success: @json(__('trans.decision_reject_success'))
            }
        };

        // Libellés et icônes des rubriques du dossier, repris des cartes de la fiche.
        const decisionSectionLabels = {
            avions: @json(__('trans.decision_group_aircraft')),
            vols: @json(__('trans.decision_group_flight')),
            equipe_vols: @json(__('trans.decision_group_crew')),
            fret_vols: @json(__('trans.decision_group_freight')),
            personne_deces: @json(__('trans.decision_group_deceased')),
            mdns: @json(__('trans.decision_group_mdn')),
            receiving_parties: @json(__('trans.decision_group_receiving')),
            document_autorisations: @json(__('trans.decision_group_documents'))
        };

        const decisionSectionIcons = {
            avions: 'fa-plane',
            vols: 'fa-route',
            equipe_vols: 'fa-users',
            fret_vols: 'fa-box',
            personne_deces: 'fa-heart-broken',
            mdns: 'fa-file-alt',
            receiving_parties: 'fa-handshake',
            document_autorisations: 'fa-folder-open'
        };

        // Récapitulatif : une ligne par section et le nombre d'éléments concernés.
        function renderDecisionSummary(groups) {
            const $list = $('#decisionSummary');
            let total = 0;

            $list.empty();

            (groups || []).forEach(function(group) {
                const count = (group.ids || []).length;
                total += count;

                $('<li>')
                    .append(
                        $('<span>').text(decisionSectionLabels[group.table] || group.table),
                        $('<span>').addClass('anac-decision__badge').text(count)
                    )
                    .appendTo($list);
            });

            $('#decisionTotal').text(total);
        }

        // Libellé lisible d'une ligne, lu depuis sa case à cocher.
        function decisionItemLabel(table, id) {
            const input = document.querySelector(
                '.item-checkbox[data-type="' + table + '"][value="' + id + '"]'
            );

            return input && input.dataset.label ? input.dataset.label : '#' + id;
        }

        // Un champ de motif par ligne, regroupé par rubrique du dossier.
        function renderRejectReasons(groups) {
            const $container = $('#decisionReasons').empty();
            let total = 0;

            (groups || []).forEach(function(group) {
                const ids = group.ids || [];

                if (ids.length === 0) {
                    return;
                }

                total += ids.length;

                const $rubric = $('<div>')
                    .addClass('anac-decision__rubric')
                    .attr('data-table', group.table);

                $('<h6>').addClass('anac-decision__rubric-title').append(
                    $('<i>').addClass('fas ' + (decisionSectionIcons[group.table] || 'fa-file'))
                        .attr('aria-hidden', 'true'),
                    $('<span>').text(decisionSectionLabels[group.table] || group.table),
                    $('<span>').addClass('anac-decision__total').text(ids.length)
                ).appendTo($rubric);

                ids.forEach(function(id) {
                    const fieldId = 'decisionMotif-' + group.table + '-' + id;

                    $('<div>')
                        .addClass('anac-decision__reason')
                        .attr({ 'data-table': group.table, 'data-id': id })
                        .append(
                            $('<label>').addClass('anac-field-label').attr('for', fieldId).append(
                                $('<span>').addClass('anac-decision__reason-item')
                                    .text(decisionItemLabel(group.table, id))
                            ),
                            $('<textarea>')
                                .addClass('form-control')
                                .attr({
                                    id: fieldId,
                                    rows: 2,
                                    maxlength: 500,
                                    placeholder: @json(__('trans.decision_reason_line_placeholder'))
                                }),
                            $('<div>').addClass('anac-counter-row').append(
                                $('<span>').addClass('anac-counter').append(
                                    $('<span>').addClass('anac-decision__reason-count').text('0'),
                                    document.createTextNode(' / 500')
                                )
                            ),
                            $('<p>').addClass('anac-field-error').attr('role', 'alert').prop('hidden', true)
                        )
                        .appendTo($rubric);
                });

                $rubric.appendTo($container);
            });

            $('#decisionReasonsCount').text(total);
        }

        // Vérifie et collecte un motif par ligne rejetée.
        function collectDecisionMotifs() {
            const motifs = [];
            let valid = true;

            $('#decisionReasons .anac-decision__reason').each(function() {
                const $reason = $(this);
                const $field = $reason.find('textarea');
                const $error = $reason.find('.anac-field-error');
                const motif = $.trim($field.val());

                if (motif.length < 10) {
                    valid = false;
                    $field.addClass('is-invalid');
                    $error.text(@json(__('trans.decision_reason_line_required'))).prop('hidden', false);
                } else {
                    $field.removeClass('is-invalid');
                    $error.prop('hidden', true).text('');
                }

                motifs.push({
                    table: $reason.data('table'),
                    id: String($reason.data('id')),
                    motif: motif
                });
            });

            if (!valid) {
                $('#modalMotifError')
                    .text(@json(__('trans.decision_reasons_required')))
                    .prop('hidden', false);
                $('#decisionReasons .is-invalid').first().trigger('focus');

                return null;
            }

            $('#modalMotifError').prop('hidden', true).text('');

            return motifs;
        }

        // Configuration de la modale (textes, couleur, bouton, motif) selon l'action.
        function configureDecisionModal(action, groups) {
            const ui = decisionUi[action] || decisionUi.approve;
            const isReject = action === 'reject';

            document.getElementById('modalActionType').value = action;
            $('#decisionReasons').empty();
            $('#decisionReasonsCount').text('0');
            $('#modalMotifError').prop('hidden', true).text('');

            $('#decisionModalTitle').text(ui.title);
            $('#decisionModalIcon').attr('class', 'fas ' + ui.icon);
            $('#decisionContextIcon').attr('class', 'fas ' + ui.icon);
            $('#decisionLead').text(ui.lead);
            $('#decisionNoticeIcon').attr('class', 'fas ' + ui.noticeIcon);
            $('#decisionNoticeText').text(ui.notice);
            $('#decisionNotice').toggleClass('anac-decision__notice--approve', !isReject);

            $('#decisionModalContent')
                .toggleClass('anac-modal--danger', isReject)
                .toggleClass('anac-decision--danger', isReject);

            $('#reasonFieldGroup').prop('hidden', !isReject);

            if (isReject) {
                renderRejectReasons(groups);
            }

            $('#modalSubmitBtn')
                .attr('class', ui.submitClass)
                .html('<i class="fas ' + ui.icon + ' mr-1" aria-hidden="true"></i> ' + ui.submit)
                .prop('disabled', false)
                .off('click')
                .on('click', function() {
                    submitDecisionForm(action);
                });

            renderDecisionSummary(groups);
        }

        // Fonction pour ouvrir la modale (un seul élément)
        function openDecisionModal(table, id, demande, action) {
            document.getElementById('modalTable').value = table;
            document.getElementById('modalId').value = id;
            document.getElementById('modalDemandeId').value = demande;
            window.currentBulkIds = null;
            window.currentBulkGroups = null;

            configureDecisionModal(action, [{ table: table, ids: [String(id)] }]);
            new bootstrap.Modal(document.getElementById('decisionModal')).show();
        }

        // Fonction pour ouvrir la modale (éléments sélectionnés dans plusieurs sections à la fois)
        window.openGlobalBulkDecisionModal = function(demande, action) {
            const groups = getAllCheckedGroups();
            if (groups.length === 0) {
                toastr.warning(@json(__('trans.select_items_first')));
                return;
            }

            document.getElementById('modalTable').value = '';
            document.getElementById('modalId').value = '';
            document.getElementById('modalDemandeId').value = demande;
            window.currentBulkIds = null;
            window.currentBulkGroups = groups;

            configureDecisionModal(action, groups);
            new bootstrap.Modal(document.getElementById('decisionModal')).show();
        };

        // Sélection multiple tous types confondus (avions + vols + ... en même temps)
        function getAllCheckedGroups() {
            const groups = {};
            $('.item-checkbox:checked').each(function() {
                const type = $(this).data('type');
                if (!groups[type]) {
                    groups[type] = [];
                }
                groups[type].push(this.value);
            });
            return Object.keys(groups).map(table => ({
                table: table,
                ids: groups[table]
            }));
        }

        // Motif de rejet résumé dans la colonne Statut : le détail s'ouvre dans une modale.
        $(document).on('click', '.anac-motif-chip', function() {
            const $chip = $(this);

            $('#rejectionReasonGroup').text($chip.data('group') || '');
            $('#rejectionReasonItem').text($chip.data('item') || '');
            $('#rejectionReasonText').text($chip.data('motif') || '');

            new bootstrap.Modal(document.getElementById('rejectionReasonModal')).show();
        });

        // Compteur de caractères et état d'erreur, champ par champ.
        $(document).on('input', '#decisionReasons textarea', function() {
            const $field = $(this);
            const $reason = $field.closest('.anac-decision__reason');

            $reason.find('.anac-decision__reason-count').text(this.value.length);

            if ($.trim(this.value).length >= 10) {
                $field.removeClass('is-invalid');
                $reason.find('.anac-field-error').prop('hidden', true).text('');
            }
        });

        function submitDecisionForm(action) {
            const form = document.getElementById('decisionForm');
            const formData = new FormData(form);

            if (action === 'reject') {
                const motifs = collectDecisionMotifs();

                if (!motifs) {
                    return;
                }

                formData.append('motifs', JSON.stringify(motifs));
            }

            const ui = decisionUi[action] || decisionUi.approve;
            const $btn = $('#modalSubmitBtn');
            const original = $btn.html();

            $btn.prop('disabled', true)
                .html('<i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i> ' + @json(__('trans.sending')));

            if (window.currentBulkGroups && window.currentBulkGroups.length) {
                formData.delete('id');
                formData.delete('table');
                formData.append('items', JSON.stringify(window.currentBulkGroups));
            } else if (window.currentBulkIds && window.currentBulkIds.length) {
                formData.delete('id');
                window.currentBulkIds.forEach(id => formData.append('ids[]', id));
            }

            fetch(form.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        toastr.success(ui.success);
                        setTimeout(() => window.location.reload(), 700);
                    } else {
                        toastr.error(data.message || @json(__('trans.error_occurred')));
                        $btn.prop('disabled', false).html(original);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    toastr.error(@json(__('trans.request_failed')));
                    $btn.prop('disabled', false).html(original);
                });
        }
        function refreshGlobalBulkBar() {
            const total = $('.item-checkbox:checked').length;
            $('#globalBulkCount').text(total);
            $('#globalApproveBtn, #globalRejectBtn').prop('disabled', total === 0);
        }

        $(document).on('change', '.select-all-checkbox', function() {
            const type = $(this).data('type');
            const checked = $(this).prop('checked');
            $('.item-checkbox[data-type="' + type + '"]').prop('checked', checked);
            refreshGlobalBulkBar();
        });

        $(document).on('change', '.item-checkbox', function() {
            const type = $(this).data('type');
            const allChecked = $('.item-checkbox[data-type="' + type + '"]').length ===
                $('.item-checkbox[data-type="' + type + '"]:checked').length;
            $('.select-all-checkbox[data-type="' + type + '"]').prop('checked', allChecked);
            refreshGlobalBulkBar();
        });

        // État initial de la barre (aucune sélection au chargement de la page)
        refreshGlobalBulkBar();

        $('#globalApproveBtn').on('click', function() {
            window.openGlobalBulkDecisionModal('{{ $demandeAutorisation->id }}', 'approve');
        });

        $('#globalRejectBtn').on('click', function() {
            window.openGlobalBulkDecisionModal('{{ $demandeAutorisation->id }}', 'reject');
        });
    </script>

    @include('dir.demandeAutorisations.partials.workflow-scripts')
@endpush
