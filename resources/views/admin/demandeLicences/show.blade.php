@extends('layouts.admin')
@section('title')
    @lang('trans.license_applications') · {{ $demande->code ?? 'N/A' }}
@endsection
@section('contentheader')
    @lang('trans.license_applications') · {{ $demande->code ?? 'N/A' }}
@endsection
@section('contentheaderlink')
    <a href="{{ route('demandes') }}">
        @lang('trans.license_applications') </a>
@endsection
@section('contentheaderactive')
    {{ $demande->code ?? 'N/A' }}
@endsection

@push('css')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/summernote/0.8.18/summernote-bs4.min.css">
    <style>
        .modal-xl {
            max-width: 95%;
        }

        .table td,
        .table th {
            vertical-align: middle;
        }

        .form-check {
            justify-content: center;
            display: flex;
            margin-bottom: 0;
        }

        .form-check-input {
            margin-top: 0;
            cursor: pointer;
        }

        .form-check-label {
            cursor: pointer;
            margin-left: 5px;
        }

        .bg-info {
            background-color: #17a2b8 !important;
        }

        .modal-header .close {
            color: white;
            opacity: 0.8;
        }

        .modal-header .close:hover {
            opacity: 1;
        }

        .observation-text {
            resize: vertical;
        }

        /* Progress indicator styles */
        .checklist-progress {
            position: sticky;
            top: 0;
            z-index: 10;
            background: white;
            padding: 10px;
            border-bottom: 1px solid #dee2e6;
            margin-bottom: 15px;
        }

        /* Responsive table */
        @media (max-width: 768px) {
            .table {
                font-size: 12px;
            }

            .form-check-label .badge {
                font-size: 10px;
            }

            .observation-text {
                min-width: 150px;
            }
        }

        /* ── Modale Checklist de la fiche PEL ── */
        .checklist-modal .modal-header {
            border-top: 3px solid var(--anac-accent);
            align-items: flex-start;
        }

        .checklist-modal__heading {
            min-width: 0;
        }

        /* Le formulaire s'intercale entre .modal-content et .modal-body : sans
           chaîne flex, le corps de la modale ne peut pas défiler. */
        #checklistModal .modal-dialog,
        #checklistModal .modal-content {
            max-height: calc(100vh - 3.5rem);
        }

        #checklistModal .modal-content {
            overflow: hidden;
        }

        #checklistModal .modal-content > form {
            display: flex;
            flex: 1 1 auto;
            flex-direction: column;
            min-height: 0;
            overflow: hidden;
        }

        #checklistModal .modal-body {
            flex: 1 1 auto;
            min-height: 0;
            max-height: calc(100vh - 14rem);
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }

        #checklistModal .modal-footer {
            flex: 0 0 auto;
        }

        .checklist-modal .modal-title {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin: 0;
            color: var(--anac-primary);
            font-weight: 700;
            font-size: 1.05rem;
        }

        .checklist-modal .modal-title i {
            color: var(--anac-accent);
        }

        .checklist-modal__subtitle {
            margin: 0.25rem 0 0;
            color: var(--anac-gray-600);
            font-size: 0.82rem;
        }

        .checklist-modal__code {
            display: inline-block;
            margin-left: 0.35rem;
            padding: 0.05rem 0.45rem;
            border-radius: 999px;
            background: var(--anac-gray-100);
            color: var(--anac-primary);
            font-weight: 700;
        }

        .checklist-summary {
            position: sticky;
            top: 0;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1rem;
            padding: 0.75rem 1rem;
            border: 1px solid var(--anac-gray-200);
            border-radius: var(--anac-radius-sm);
            background: var(--anac-gray-100);
        }

        .checklist-summary__text {
            display: flex;
            flex-direction: column;
            gap: 0.1rem;
        }

        .checklist-summary__title {
            color: var(--anac-primary);
            font-weight: 700;
            font-size: 0.88rem;
        }

        .checklist-summary__hint {
            color: var(--anac-gray-600);
            font-size: 0.76rem;
        }

        .checklist-summary__progress {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            min-width: 230px;
        }

        .checklist-summary__progress .progress {
            flex: 1;
            height: 8px;
            border-radius: 999px;
            background: #e3e6ea;
        }

        .checklist-summary__progress .progress-bar {
            border-radius: 999px;
            background: linear-gradient(90deg, var(--anac-primary), var(--anac-primary-light));
        }

        .checklist-summary__percent {
            min-width: 38px;
            color: var(--anac-primary);
            font-size: 0.8rem;
            font-weight: 700;
            text-align: right;
        }

        .checklist-section {
            margin-bottom: 1rem;
            border: 1px solid var(--anac-gray-200);
            border-radius: var(--anac-radius-sm);
            overflow: hidden;
        }

        .checklist-section__header {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            padding: 0.6rem 0.9rem;
            border-bottom: 1px solid var(--anac-gray-200);
            background: var(--anac-gray-100);
        }

        .checklist-section__icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 26px;
            height: 26px;
            border-radius: 7px;
            background: var(--anac-white);
            color: var(--anac-accent);
            font-size: 0.78rem;
        }

        .checklist-section__title {
            margin: 0;
            color: var(--anac-primary);
            font-size: 0.88rem;
            font-weight: 700;
        }

        .checklist-section__count {
            margin-left: auto;
            padding: 0.05rem 0.5rem;
            border-radius: 999px;
            background: var(--anac-white);
            color: var(--anac-gray-600);
            font-size: 0.72rem;
            font-weight: 700;
        }

        .checklist-item {
            display: flex;
            gap: 0.75rem;
            padding: 0.85rem 0.9rem;
            border-bottom: 1px dashed var(--anac-gray-200);
        }

        .checklist-item:last-child {
            border-bottom: none;
        }

        .checklist-item__num {
            flex: 0 0 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 34px;
            border-radius: 8px;
            background: #e8f1fb;
            color: #2563a8;
            font-size: 0.76rem;
            font-weight: 700;
        }

        .checklist-item__content {
            flex: 1;
            min-width: 0;
        }

        .checklist-item__label {
            margin: 0 0 0.5rem;
            color: var(--anac-primary);
            font-size: 0.9rem;
            font-weight: 500;
            line-height: 1.45;
        }

        .checklist-item__index {
            display: inline-block;
            margin-right: 0.35rem;
            padding: 0.05rem 0.4rem;
            border-radius: 4px;
            background: var(--anac-gray-100);
            color: var(--anac-gray-600);
            font-size: 0.7rem;
            font-weight: 700;
        }

        .checklist-item__controls {
            display: flex;
            flex-wrap: wrap;
            gap: 0.6rem 1.5rem;
            margin-bottom: 0.55rem;
        }

        .checklist-control {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .checklist-control__label {
            color: var(--anac-gray-600);
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .checklist-pills {
            display: inline-flex;
            gap: 3px;
            padding: 3px;
            border-radius: 999px;
            background: var(--anac-gray-100);
        }

        .checklist-pills__input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .checklist-pills__option {
            margin: 0;
            padding: 0.25rem 0.7rem;
            border-radius: 999px;
            background: transparent;
            color: var(--anac-gray-600);
            font-size: 0.75rem;
            font-weight: 700;
            line-height: 1.2;
            cursor: pointer;
            transition: var(--anac-transition);
        }

        .checklist-pills__option:hover {
            background: var(--anac-gray-200);
        }

        .checklist-pills__input:focus-visible + .checklist-pills__option {
            outline: 2px solid var(--anac-accent);
            outline-offset: 1px;
        }

        .checklist-pills__input:checked + .checklist-pills__option--ok {
            background: #28a745;
            color: #fff;
        }

        .checklist-pills__input:checked + .checklist-pills__option--ko {
            background: #dc3545;
            color: #fff;
        }

        .checklist-pills__input:checked + .checklist-pills__option--info {
            background: #2563a8;
            color: #fff;
        }

        .checklist-pills__input:checked + .checklist-pills__option--warn {
            background: #ffc107;
            color: #1b2634;
        }

        .checklist-pills__input:checked + .checklist-pills__option--muted {
            background: #6c757d;
            color: #fff;
        }

        .checklist-modal .observation-text {
            background: #fbfcfd;
            resize: vertical;
        }

        .checklist-modal__footer {
            gap: 0.5rem;
        }

        .checklist-modal__shortcut {
            margin-right: auto;
            color: var(--anac-gray-600);
            font-size: 0.75rem;
        }

        @media (max-width: 767.98px) {
            .checklist-summary {
                flex-direction: column;
                align-items: flex-start;
            }

            .checklist-summary__progress {
                width: 100%;
            }

            .checklist-item__controls {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }
        }

        /* Actions du bandeau : boutons compacts, comme les fiches DTA / licence. */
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
            max-width: 60%;
        }

        @media (max-width: 1199.98px) {
            .anac-show .anac-hero__actions {
                position: static;
                max-width: none;
                justify-content: flex-start;
                margin-bottom: 1rem;
            }
        }
    </style>
    <style>
        #documentViewer {
            width: 210mm;
            height: 297mm;
            max-width: 100%;
            /* Makes it responsive */
            display: block;
            margin: auto;
            /* Center horizontally */
        }
    </style>
@endpush
@section('content')

    <div class="container-fluid anac-show">
        {{-- Bandeau de synthèse : mêmes codes visuels que la fiche DTA. --}}
        <div class="card anac-hero">
            <div class="card-body">
                @php
                    $headerEtat = $demande->etatDemande;
                    $headerTypeDemandeId = optional($demande->typeDemande)->id;
                    $headerIsSMA = in_array($headerTypeDemandeId, [1, 3, 10, 5, 7, 9]);
                    $headerIsSLA = !in_array($headerTypeDemandeId, [5]);
                    $headerCanAnnotate = optional($headerEtat)->demandeur_cree_demande
                        && optional($headerEtat)->dsv_annoter
                        && !optional($headerEtat)->pel_annoter;

                    $headerShouldValidate = false;
                    if ($headerIsSMA && optional($headerEtat)->demandeur_cree_demande
                        && optional($headerEtat)->sm_valider && !optional($headerEtat)->pel_valider) {
                        $headerShouldValidate = true;
                    }
                    if ($headerIsSLA && optional($headerEtat)->demandeur_cree_demande
                        && optional($headerEtat)->sl_valider && !optional($headerEtat)->pel_valider) {
                        $headerShouldValidate = true;
                    }

                    $headerImputation = app(\App\Services\ImputationDemandeService::class)
                        ->choixPour(auth()->user(), $demande);
                @endphp

                {{-- Actions du circuit, mêmes conditions et routes que la liste. --}}
                <div class="anac-hero__actions">
                    @if ($demande->has_issues)
                        <button type="button" class="btn anac-action anac-action--pink"
                            data-toggle="modal" data-target="#issuesModal-{{ $demande->id }}"
                            title="@lang('trans.view_issues')" aria-label="@lang('trans.view_issues')">
                            <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
                        </button>
                    @endif

                    @if ($demande->estVisiteMedicale() && $headerImputation)
                        <button type="button" class="btn anac-action anac-action--blue js-imputer"
                            data-url="{{ route('demandes.imputer', $demande->id) }}"
                            data-choix="{{ implode(',', $headerImputation) }}"
                            data-code="{{ $demande->code }}"
                            data-deja-annotees="{{ implode(',', app(\App\Services\ImputationDemandeService::class)->destinationsAnnotees($demande)) }}"
                            title="@lang('trans.annotate')"
                            aria-label="@lang('trans.annotate')">
                            <i class="fas fa-edit" aria-hidden="true"></i>
                        </button>
                    @endif

                    @if ($headerCanAnnotate && ($headerIsSMA || $headerIsSLA))
                        <form action="{{ route('update-state-licence', $demande->id) }}" method="POST" class="d-inline">
                            @csrf
                            <input type="hidden" name="action" value="pel_annoter">
                            <input type="hidden" name="is_approved" value="1">
                            <button type="submit" class="btn anac-action anac-action--blue"
                                onclick="return confirm('Confirmer l\'annotation par le PEL ?')"
                                title="@lang('trans.annotate')" aria-label="@lang('trans.annotate')">
                                <i class="fas fa-edit" aria-hidden="true"></i>
                            </button>
                        </form>
                    @endif

                    @if ($headerShouldValidate)
                        <form action="{{ route('update-state-licence', $demande->id) }}" method="POST" class="d-inline">
                            @csrf
                            <input type="hidden" name="action" value="pel_valider">
                            <input type="hidden" name="is_approved" value="1">
                            <button type="submit" class="btn anac-action anac-action--green"
                                onclick="return confirm('Confirmer la validation par le PEL ?')"
                                title="@lang('trans.validate')" aria-label="@lang('trans.validate')">
                                <i class="fas fa-check-circle" aria-hidden="true"></i>
                            </button>
                        </form>
                    @endif

                    @if ($demande->estVisiteMedicale() && optional($headerEtat)->pel_annoter && !optional($headerEtat)->sm_valider)
                        <form action="{{ route('update-state-licence', $demande->id) }}" method="POST" class="d-inline">
                            @csrf
                            <input type="hidden" name="action" value="sm_valider">
                            <input type="hidden" name="is_approved" value="1">
                            <button type="submit" class="btn anac-action anac-action--green"
                                onclick="return confirm('Confirmer la validation par la section de médecine aéronautique ?')"
                                aria-label="@lang('trans.validate')">
                                <i class="fas fa-stethoscope" aria-hidden="true"></i>
                            </button>
                        </form>
                    @endif

                    @if (! $demande->estVisiteMedicale() && optional($headerEtat)->pel_annoter && !optional($headerEtat)->sl_valider)
                        <form action="{{ route('update-state-licence', $demande->id) }}" method="POST" class="d-inline">
                            @csrf
                            <input type="hidden" name="action" value="sl_valider">
                            <input type="hidden" name="is_approved" value="1">
                            <button type="submit" class="btn anac-action anac-action--green"
                                onclick="return confirm('Confirmer la validation par le service des licences aéronautiques ?')"
                                aria-label="@lang('trans.validate')">
                                <i class="fas fa-stamp" aria-hidden="true"></i>
                            </button>
                        </form>
                    @endif

                    {{-- Génération / mise à jour du document délivré. --}}
                    @if (optional($demande->ordre)->statut === 'Validé' &&
                            optional($headerEtat)->dg_valider &&
                            in_array($headerTypeDemandeId, [1, 3, 10]) &&
                            !empty(optional($demande->demandeur)->signature))
                        <form action="{{ route('admin.generer', $demande->id) }}" method="POST" class="d-inline">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn anac-action anac-action--green"
                                onclick="return confirm('@lang('trans.confirm_generate_license')')"
                                title="@lang('trans.generate_license')" aria-label="@lang('trans.generate_license')">
                                <i class="fas fa-id-card" aria-hidden="true"></i>
                            </button>
                        </form>
                    @elseif (optional($demande->ordre)->statut === 'Validé' &&
                            (optional($headerEtat)->dsv_valider || optional($headerEtat)->pel_valider))
                        @if (in_array($headerTypeDemandeId, [2, 4, 6]))
                            <form action="{{ route('admin.generer', $demande->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn anac-action anac-action--blue"
                                    onclick="return confirm('@lang('trans.confirm_update_license')')"
                                    title="@lang('trans.update_license')" aria-label="@lang('trans.update_license')">
                                    <i class="fas fa-sync-alt" aria-hidden="true"></i>
                                </button>
                            </form>
                        @elseif (in_array($headerTypeDemandeId, [5]))
                            <form action="{{ route('admin.generer', $demande->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn anac-action anac-action--blue"
                                    onclick="return confirm('@lang('trans.update_auth')')"
                                    title="@lang('trans.update_auth')" aria-label="@lang('trans.update_auth')">
                                    <i class="fas fa-file-signature" aria-hidden="true"></i>
                                </button>
                            </form>
                        @elseif (in_array($headerTypeDemandeId, [8]))
                            <form action="{{ route('admin.generer', $demande->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn anac-action anac-action--green"
                                    onclick="return confirm('@lang('trans.confirm_generate_trainee_card')')"
                                    title="@lang('trans.generate_trainee_card')"
                                    aria-label="@lang('trans.generate_trainee_card')">
                                    <i class="fas fa-user-graduate" aria-hidden="true"></i>
                                </button>
                            </form>
                        @elseif (in_array($headerTypeDemandeId, [7]))
                            @if (empty($demande->validation))
                                <form action="{{ route('admin.generer', $demande->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn anac-action anac-action--green"
                                        onclick="return confirm('@lang('trans.confirm_validate_license')')"
                                        title="@lang('trans.validate_license')"
                                        aria-label="@lang('trans.validate_license')">
                                        <i class="fas fa-certificate" aria-hidden="true"></i>
                                    </button>
                                </form>
                            @endif
                        @endif
                    @endif

                    <button type="button" class="btn anac-action anac-action--grey"
                        data-toggle="modal" data-target="#checklistModal"
                        title="@lang('trans.checklist')" aria-label="@lang('trans.checklist')">
                        <i class="fas fa-clipboard-check" aria-hidden="true"></i>
                    </button>

                    {{-- PEL à son étape (de l'annotation DSV à sa validation) : DemandePolicy::modifierDossier. --}}
                    @can('modifierDossier', $demande)
                        <a href="{{ route('admin.dossier.edit', $demande->id) }}" class="btn anac-action anac-action--yellow"
                            title="@lang('trans.modifier_dossier')" aria-label="@lang('trans.modifier_dossier')">
                            <i class="fas fa-pen" aria-hidden="true"></i>
                        </a>
                    @endcan

                    @if (optional($headerEtat)->demandeur_cree_demande && empty($demande->licence))
                        <form action="{{ route('admin.destroy', $demande->id) }}" method="POST" class="d-inline"
                            onsubmit="return confirm('@lang('trans.confirm_delete')')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn anac-action anac-action--red"
                                title="@lang('trans.delete')" aria-label="@lang('trans.delete')">
                                <i class="fas fa-trash" aria-hidden="true"></i>
                            </button>
                        </form>
                    @endif
                </div>

                <span class="anac-hero__eyebrow">
                    <i class="fas fa-id-card" aria-hidden="true"></i>
                    @lang('trans.license_applications')
                </span>

                <h1 class="anac-hero__title">{{ $demande->code ?? 'N/A' }}</h1>

                <p class="anac-hero__subtitle">
                    {{ LaravelLocalization::getCurrentLocale() === 'fr' ? optional($demande->typeDemande)->nom_fr : optional($demande->typeDemande)->nom_en }}
                    —
                    {{ LaravelLocalization::getCurrentLocale() === 'fr' ? optional($demande->typeLicence)->fr : optional($demande->typeLicence)->en }}
                </p>

                <div class="anac-hero__meta">
                    <span class="anac-hero__chip">
                        <i class="fas fa-user" aria-hidden="true"></i>
                        <span class="anac-hero__label">@lang('trans.applicant')</span>
                        {{ optional($demandeur)->np ?? 'N/A' }}
                    </span>

                    <span class="anac-hero__chip">
                        <i class="fas fa-building" aria-hidden="true"></i>
                        <span class="anac-hero__label">@lang('trans.operator')</span>
                        {{ optional(optional($demandeur)->compagnie)->nom_entreprise ?? 'Privé' }}
                    </span>

                    <span class="anac-hero__chip">
                        <i class="far fa-calendar-alt" aria-hidden="true"></i>
                        <span class="anac-hero__label">@lang('trans.request_date')</span>
                        {{ $demande->date ? \Carbon\Carbon::parse($demande->date)->format('d/m/Y') : 'N/A' }}
                    </span>

                    <span class="anac-hero__chip">
                        <i class="fas fa-circle-notch" aria-hidden="true"></i>
                        <span class="anac-hero__label">@lang('trans.status')</span>
                        @lang('trans.workflow_status_' . $demande->etat_workflow)
                    </span>

                    @include('imputations.etat', ['demande' => $demande])
                </div>
            </div>
        </div>

        {{-- Lot 3 : historique des imputations (qui, quoi, à qui, quand) --}}
        @include('imputations.historique', ['demande' => $demande])
        <div class="row">
            <!-- left column -->
            <div class="col-md-12">
                <!-- general form elements -->
                @isset($demandeur)
                    <div class="card anac-show__card">
                                                <div class="card-header">
                            <span class="anac-card-head">
                                <span class="anac-card-head__icon"><i class="fas fa-user" aria-hidden="true"></i></span>
                                <h3 class="anac-card-head__title">@lang('trans.applicant')</h3>
                            </span>
                        </div>

                        <div class="card-body">

                            <div class="row justify-content-center">

                                <div class="col-lg-9">
                                    <table class="table table-bordered table-striped">
                                        <tr>
                                            <th>@lang('trans.fl_name')</th>
                                            <td>{{ $demandeur->np ?? '-' }}</td>
                                        </tr>
                                        <tr>

                                            <th>@lang('trans.dob')</th>
                                            <td>{{ !empty($demandeur->date_naissance) ? date('Y-m-d', strtotime($demandeur->date_naissance)) : '-' }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>@lang('trans.lieu_naissance')</th>
                                            <td>{{ $demandeur->lieu_naissance ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <th>@lang('trans.address')</th>
                                            <td>{{ $demandeur->adresse ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <th>@lang('trans.adresse_employeur')</th>
                                            <td>{{ $demandeur->compagnie->adresse ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <th>@lang('trans.signature')</th>
                                            <td class="text-center">
                                                @if (isset($demandeur->signature) && $demandeur->signature != '')
                                                    <img src="{{ asset('/uploads/' . $demandeur->signature) }}"
                                                        alt="User Signature" class="img-thumbnail" width="120">
                                                @else
                                                    -
                                                @endif
                                            </td>
                                        </tr>



                                    </table>
                                </div>

                                <!-- Profile Picture -->
                                <div class="col-lg-3 text-center">
                                    <img src="{{ asset('/uploads/' . ($demandeur->photo ?? 'default.png')) }}"
                                        alt="Profile Picture" class="img-fluid rounded-circle"
                                        style="width: 150px; height: 150px; object-fit: cover;">
                                </div>
                            </div>

                        </div>

                    </div>
                @endisset
                @isset($examens)
                    <div class="card anac-show__card">
                        <div class="card-header">
                            <span class="anac-card-head">
                                <span class="anac-card-head__icon"><i class="fas fa-user-md" aria-hidden="true"></i></span>
                                <h3 class="anac-card-head__title">@lang('trans.medical_fitness_by_examiner')</h3>
                            </span>
                        </div>
                        <div class="card-body">


                            <div class="row">
                                <div class="col-lg-12 table-responsive">
                                    <table class="table table-striped table-bordered">
                                        <thead>
                                            <tr>
                                                <th>@lang('trans.exam_date')</th>
                                                <th>@lang('trans.validity')</th>
                                                <th>@lang('trans.medical_center')</th>
                                                <th>@lang('trans.proof')</th>
                                                <th class="text-right">@lang('trans.actions')</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($examens as $examen)
                                                <tr>
                                                    <td>{{ $examen->date_examen }}</td>
                                                    <td>{{ $examen->validite }}</td>
                                                    <td>{{ $examen->centreMedical->libelle ?? ($examen->examinateur->centreMedical->libelle ?? '-') }}</td>
                                                    <td><span class="text-muted">—</span></td>
                                                    <td>
                                                        <div class="anac-actions justify-content-end">
                                                            <button type="button"
                                                                class="btn btn-sm anac-action anac-action--grey"
                                                                data-toggle="modal"
                                                                data-target="#details-examens-{{ $examen->id }}"
                                                                title="@lang('trans.details')"
                                                                aria-label="@lang('trans.details')">
                                                                <i class="fas fa-info-circle" aria-hidden="true"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
</table>
                                        @foreach ($examens as $examen)
                                            @include('admin.demandeLicences.partials.entry-details-modal', [
                                                'modalId' => 'details-examens-' . $examen->id,
                                                'title' => __('trans.medical_fitness_by_examiner'),
                                                'icon' => 'fas fa-user-md',
                                                'rows' => [
                                                    ['label' => __('trans.examiner'), 'icon' => 'fas fa-user-md', 'value' => $examen->examinateur->np ?? null],
                                                    ['label' => __('trans.medical_center'), 'icon' => 'fas fa-hospital', 'value' => $examen->centreMedical->libelle ?? null],
                                                    ['label' => __('trans.view_examiner'), 'icon' => 'fas fa-check-circle', 'value' => $examen->valider_examinateur ? __('trans.validated') : __('trans.invalid')],
                                                    ['label' => __('trans.view_evaluator'), 'icon' => 'fas fa-user-check', 'value' => $examen->valider_evaluateur ? __('trans.validated') : __('trans.invalid')],
                                                ],
                                            ])
                                        @endforeach

                                </div>
                            </div>

                        </div>

                    </div>
                @endisset
                @isset($medical_examinations)
                    <div class="card anac-show__card">
                        <div class="card-header">
                            <span class="anac-card-head">
                                <span class="anac-card-head__icon"><i class="fas fa-graduation-cap" aria-hidden="true"></i></span>
                                <h3 class="anac-card-head__title">@lang('trans.medical_fitness')</h3>
                            </span>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-lg-12 table-responsive">
                                    <table class="table table-striped table-bordered">
                                        <thead>
                                            <tr>
                                                <th>@lang('trans.exam_date')</th>
                                                <th>@lang('trans.validity')</th>
                                                <th>@lang('trans.medical_center')</th>
                                                <th>@lang('trans.proof')</th>
                                                <th class="text-right">@lang('trans.actions')</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($medical_examinations as $medical_examination)
                                                <tr>
                                                    <td>{{ $medical_examination->date_examen }}</td>
                                                    <td>{{ $medical_examination->validite }}</td>
                                                    <td>{{ $medical_examination->centre_medical }}</td>
                                                    <td>
                                                        @if ($medical_examination->document)
                                                            <button type="button"
                                                                class="btn btn-sm anac-action anac-action--blue"
                                                                onclick="openPdfModal('{{ asset('/uploads/' . $medical_examination->document) }}')"
                                                                title="@lang('trans.view')" aria-label="@lang('trans.view')">
                                                                <i class="fas fa-eye" aria-hidden="true"></i>
                                                            </button>
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <div class="anac-actions justify-content-end">
                                                            <button type="button"
                                                                class="btn btn-sm anac-action anac-action--grey"
                                                                data-toggle="modal"
                                                                data-target="#details-medical_examinations-{{ $medical_examination->id }}"
                                                                title="@lang('trans.details')"
                                                                aria-label="@lang('trans.details')">
                                                                <i class="fas fa-info-circle" aria-hidden="true"></i>
                                                            </button>

                                                            <button type="button"
                                                                class="btn btn-sm anac-action anac-action--red"
                                                                onclick="openDeleteModal('medical_examinations', '{{ $medical_examination->id }}', '{{ $demande->id }}')"
                                                                title="@lang('trans.delete')"
                                                                aria-label="@lang('trans.delete')">
                                                                <i class="fas fa-trash" aria-hidden="true"></i>
                                                            </button>

                                                            @if (is_null($medical_examination->valider))
                                                                <button type="button"
                                                                    class="btn btn-sm anac-action anac-action--green"
                                                                    onclick="openDecisionModal('medical_examinations', '{{ $medical_examination->id }}', '{{ $demande->id }}', 'approve')"
                                                                    title="@lang('trans.approve')"
                                                                    aria-label="@lang('trans.approve')">
                                                                    <i class="fas fa-check" aria-hidden="true"></i>
                                                                </button>
                                                                <button type="button"
                                                                    class="btn btn-sm anac-action anac-action--red"
                                                                    onclick="openDecisionModal('medical_examinations', '{{ $medical_examination->id }}', '{{ $demande->id }}', 'reject')"
                                                                    title="@lang('trans.reject')"
                                                                    aria-label="@lang('trans.reject')">
                                                                    <i class="fas fa-times" aria-hidden="true"></i>
                                                                </button>
                                                            @elseif ($medical_examination->valider == 1)
                                                                <span class="badge bg-success">@lang('trans.approved')</span>
                                                                <button type="button"
                                                                    class="btn btn-sm anac-action anac-action--red"
                                                                    onclick="openDecisionModal('medical_examinations', '{{ $medical_examination->id }}', '{{ $demande->id }}', 'reject')"
                                                                    title="@lang('trans.reject')"
                                                                    aria-label="@lang('trans.reject')">
                                                                    <i class="fas fa-times" aria-hidden="true"></i>
                                                                </button>
                                                            @else
                                                                <span class="badge bg-danger">@lang('trans.rejected')</span>
                                                                <button type="button"
                                                                    class="btn btn-sm anac-action anac-action--green"
                                                                    onclick="openDecisionModal('medical_examinations', '{{ $medical_examination->id }}', '{{ $demande->id }}', 'approve')"
                                                                    title="@lang('trans.approve')"
                                                                    aria-label="@lang('trans.approve')">
                                                                    <i class="fas fa-check" aria-hidden="true"></i>
                                                                </button>
                                                            @endif
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
</table>
                                        @foreach ($medical_examinations as $medical_examination)
                                            @include('admin.demandeLicences.partials.entry-details-modal', [
                                                'modalId' => 'details-medical_examinations-' . $medical_examination->id,
                                                'title' => __('trans.medical_fitness'),
                                                'icon' => 'fas fa-heartbeat',
                                                'document' => $medical_examination->document,
                                                'rows' => [
                                                    ['label' => __('trans.validated_by_evaluator'), 'icon' => 'fas fa-user-check', 'value' => $medical_examination->valider_evaluateur ? __('trans.validated') : __('trans.invalid')],
                                                    ['label' => __('trans.status'), 'icon' => 'fas fa-check-circle', 'value' => is_null($medical_examination->valider) ? '—' : ($medical_examination->valider ? __('trans.approved') : __('trans.rejected'))],
                                                ],
                                            ])
                                        @endforeach

                                </div>
                            </div>

                        </div>

                    </div>
                @endisset
                @isset($formations)
                    <div class="card anac-show__card">
                        <div class="card-header">
                            <span class="anac-card-head">
                                <span class="anac-card-head__icon"><i class="fas fa-graduation-cap" aria-hidden="true"></i></span>
                                <h3 class="anac-card-head__title">@lang('trans.training')</h3>
                            </span>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-lg-12 table-responsive">
                                    <table class="table table-striped table-bordered">
                                        <thead>
                                            <tr>
                                                <th>@lang('trans.training_type')</th>
                                                <th>@lang('trans.training_center')</th>
                                                <th>@lang('trans.location')</th>
                                                <th>@lang('trans.training_date')</th>
                                                <th>@lang('trans.proof')</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($formations as $formation)
                                                <tr>
                                                    <td>{{ $formation->typeFormation?->nom ?? 'N/A' }}</td>
                                                    <td>{{ $formation->centreFormation?->libelle ?? 'N/A' }}</td>
                                                    <td>{{ $formation->lieu ?? 'N/A' }}</td>
                                                    <td>{{ $formation->date_formation ? $formation->date_formation->format('Y-m-d') : 'N/A' }}
                                                    </td>
                                                    <td>
                                                        @if ($formation->attestation)
                                                            <button class="btn btn-primary"
                                                                onclick="openPdfModal('{{ asset('/uploads/' . $formation->attestation) }}')">
                                                                <i class="fas fa-eye"></i>
                                                            </button>
                                                        @endif
                                                        @include('formations.partials.rapport-examen', ['formation' => $formation])
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                @endisset
                @isset($licence_demandeurs)
                    <div class="card anac-show__card">
                        <div class="card-header">
                            <span class="anac-card-head">
                                <span class="anac-card-head__icon"><i class="fas fa-id-card" aria-hidden="true"></i></span>
                                <h3 class="anac-card-head__title">@lang('trans.license')</h3>
                            </span>
                        </div>

                        <div class="card-body">

                            <div class="row">
                                <div class="col-lg-12 table-responsive">
                                    <table class="table table-striped table-bordered">
                                        <thead>
                                            <tr>
                                                <th>@lang('trans.license_date')</th>
                                                <th>@lang('trans.license_number')</th>
                                                <th>@lang('trans.authority')</th>
                                                <th>@lang('trans.location')</th>
                                                <th>@lang('trans.proof')</th>
                                                <th>@lang('trans.actions')</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($licence_demandeurs as $licence_demandeur)
                                                <tr>
                                                    <td>{{ $licence_demandeur->date_licence }}</td>
                                                    <td>{{ $licence_demandeur->num_licence }}</td>
                                                    <td>{{ $licence_demandeur->autorite->libelle }}</td>
                                                    <td>{{ $licence_demandeur->lieu_delivrance }}</td>
                                                    <td>
                                                        @if ($licence_demandeur->document)
                                                            <button class="btn btn-primary"
                                                                onclick="openPdfModal('{{ asset('/uploads/' . $licence_demandeur->document) }}')" title="@lang('trans.view')" aria-label="@lang('trans.view')"><i class="fas fa-eye" aria-hidden="true"></i></button>
                                                        @endif

                                                    </td>
                                                    <td>
                                                        <button type="button" class="btn btn-sm anac-action anac-action--grey" data-toggle="modal" data-target="#details-licence_demandeurs-{{ $licence_demandeur->id }}" title="@lang('trans.details')" aria-label="@lang('trans.details')"><i class="fas fa-info-circle" aria-hidden="true"></i></button>
<button type="button" class="btn btn-warning btn-sm"
                                                            onclick="openDeleteModal('licence_demandeurs', '{{ $licence_demandeur->id }}', '{{ $demande->id }}')" title="@lang('trans.delete')" aria-label="@lang('trans.delete')"><i class="fas fa-trash" aria-hidden="true"></i></button>
                                                        @if (is_null($licence_demandeur->valider))
                                                            <!-- Show both buttons for NULL state -->
                                                            <button type="button" class="btn btn-success btn-sm mr-1"
                                                                onclick="openDecisionModal('licence_demandeurs', '{{ $licence_demandeur->id }}', '{{ $demande->id }}', 'approve')" title="@lang('trans.approve')" aria-label="@lang('trans.approve')"><i class="fas fa-check" aria-hidden="true"></i></button>
                                                            <button type="button" class="btn btn-danger btn-sm"
                                                                onclick="openDecisionModal('licence_demandeurs', '{{ $licence_demandeur->id }}', '{{ $demande->id }}', 'reject')" title="@lang('trans.reject')" aria-label="@lang('trans.reject')"><i class="fas fa-times" aria-hidden="true"></i></button>
                                                        @elseif ($licence_demandeur->valider == 1)
                                                            <!-- Approved state - show reject option -->
                                                            <span class="badge bg-success">@lang('trans.approved')</span>
                                                            <button type="button" class="btn btn-danger btn-sm ml-2"
                                                                onclick="openDecisionModal('licence_demandeurs', '{{ $licence_demandeur->id }}', '{{ $demande->id }}', 'reject')" title="@lang('trans.reject')" aria-label="@lang('trans.reject')"><i class="fas fa-times" aria-hidden="true"></i></button>
                                                        @else
                                                            <!-- Rejected state - show approve option -->
                                                            <span class="badge bg-danger">@lang('trans.rejected')</span>
                                                            <button type="button" class="btn btn-success btn-sm ml-2"
                                                                onclick="openDecisionModal('licence_demandeurs', '{{ $licence_demandeur->id }}', '{{ $demande->id }}', 'approve')" title="@lang('trans.approve')" aria-label="@lang('trans.approve')"><i class="fas fa-check" aria-hidden="true"></i></button>
                                                        @endif

                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
@foreach ($licence_demandeurs as $licence_demandeur)
    @include('admin.demandeLicences.partials.entry-details-modal', [
        'modalId' => 'details-licence_demandeurs-' . $licence_demandeur->id,
        'title' => __('trans.license'),
        'icon' => 'fas fa-id-card',
        'document' => $licence_demandeur->document ?? null,
        'rows' => [
                ['label' => __('trans.license_date'), 'icon' => 'fas fa-calendar-alt', 'value' => $licence_demandeur->date_licence],
                ['label' => __('trans.license_number'), 'icon' => 'fas fa-hashtag', 'value' => $licence_demandeur->num_licence],
                ['label' => __('trans.authority'), 'icon' => 'fas fa-building', 'value' => $licence_demandeur->autorite->libelle],
                ['label' => __('trans.location'), 'icon' => 'fas fa-map-marker-alt', 'value' => $licence_demandeur->lieu_delivrance],
                ['label' => __('trans.status'), 'icon' => 'fas fa-check-circle', 'value' => is_null($licence_demandeur->valider) ? '—' : ($licence_demandeur->valider ? __('trans.approved') : __('trans.rejected'))],
        ],
    ])
@endforeach
                                </div>
                            </div>

                        </div>
                    </div>
                @endisset
                @isset($formation_demandeurs)
                    <div class="card anac-show__card">
                        <div class="card-header">
                            <span class="anac-card-head">
                                <span class="anac-card-head__icon"><i class="fas fa-graduation-cap" aria-hidden="true"></i></span>
                                <h3 class="anac-card-head__title">@lang('trans.training')</h3>
                            </span>
                        </div>
                        <div class="card-body">

                            <div class="row">
                                <div class="col-lg-12 table-responsive">
                                    <table class="table table-striped table-bordered">
                                        <thead>
                                            <tr>

                                                <th>@lang('trans.training_date')</th>
                                                <th>@lang('trans.training_center')</th>
                                                <th>@lang('trans.training_location')</th>
                                                <th>@lang('trans.proof')</th>
                                                <th>@lang('trans.actions')</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($formation_demandeurs as $formation_demandeur)
                                                <tr>

                                                    <td>{{ $formation_demandeur->date_formation }}</td>
                                                    <td>{{ $formation_demandeur->centre_formation }}</td>
                                                    <td>{{ $formation_demandeur->lieu }}</td>
                                                    <td>
                                                        @if ($formation_demandeur->document)
                                                            <button class="btn btn-primary"
                                                                onclick="openPdfModal('{{ asset('/uploads/' . $formation_demandeur->document) }}')" title="@lang('trans.view')" aria-label="@lang('trans.view')"><i class="fas fa-eye" aria-hidden="true"></i></button>
                                                        @endif

                                                    </td>
                                                    <td>
                                                        <button type="button" class="btn btn-sm anac-action anac-action--grey" data-toggle="modal" data-target="#details-formation_demandeurs-{{ $formation_demandeur->id }}" title="@lang('trans.details')" aria-label="@lang('trans.details')"><i class="fas fa-info-circle" aria-hidden="true"></i></button>
<button type="button" class="btn btn-warning btn-sm"
                                                            onclick="openDeleteModal('formation_demandeurs', '{{ $formation_demandeur->id }}', '{{ $demande->id }}')" title="@lang('trans.delete')" aria-label="@lang('trans.delete')"><i class="fas fa-trash" aria-hidden="true"></i></button>
                                                        @if (is_null($formation_demandeur->valider))
                                                            <!-- Unreviewed state - show both approve and reject buttons -->
                                                            <button type="button" class="btn btn-success btn-sm mr-1"
                                                                onclick="openDecisionModal('formation_demandeurs', '{{ $formation_demandeur->id }}', '{{ $demande->id }}', 'approve')" title="@lang('trans.approve')" aria-label="@lang('trans.approve')"><i class="fas fa-check" aria-hidden="true"></i></button>
                                                            <button type="button" class="btn btn-danger btn-sm"
                                                                onclick="openDecisionModal('formation_demandeurs', '{{ $formation_demandeur->id }}', '{{ $demande->id }}', 'reject')" title="@lang('trans.reject')" aria-label="@lang('trans.reject')"><i class="fas fa-times" aria-hidden="true"></i></button>
                                                        @elseif ($formation_demandeur->valider == 1)
                                                            <!-- Approved state - show status and reject option -->
                                                            <span class="badge bg-success">
                                                                <i class="fas fa-check-circle"></i> @lang('trans.approved')
                                                            </span>
                                                            <button type="button" class="btn btn-danger btn-sm ml-2"
                                                                onclick="openDecisionModal('formation_demandeurs', '{{ $formation_demandeur->id }}', '{{ $demande->id }}', 'reject')" title="@lang('trans.reject')" aria-label="@lang('trans.reject')"><i class="fas fa-times" aria-hidden="true"></i></button>
                                                        @else
                                                            <!-- Rejected state - show status and approve option -->
                                                            <span class="badge bg-danger">
                                                                <i class="fas fa-times-circle"></i> @lang('trans.rejected')
                                                            </span>
                                                            <button type="button" class="btn btn-success btn-sm ml-2"
                                                                onclick="openDecisionModal('formation_demandeurs', '{{ $formation_demandeur->id }}', '{{ $demande->id }}', 'approve')" title="@lang('trans.approve')" aria-label="@lang('trans.approve')"><i class="fas fa-check" aria-hidden="true"></i></button>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
@foreach ($formation_demandeurs as $formation_demandeur)
    @include('admin.demandeLicences.partials.entry-details-modal', [
        'modalId' => 'details-formation_demandeurs-' . $formation_demandeur->id,
        'title' => __('trans.training'),
        'icon' => 'fas fa-graduation-cap',
        'document' => $formation_demandeur->document ?? null,
        'rows' => [
                ['label' => __('trans.training_date'), 'icon' => 'fas fa-calendar-alt', 'value' => $formation_demandeur->date_formation],
                ['label' => __('trans.training_center'), 'icon' => 'fas fa-building', 'value' => $formation_demandeur->centre_formation],
                ['label' => __('trans.location'), 'icon' => 'fas fa-map-marker-alt', 'value' => $formation_demandeur->lieu],
                ['label' => __('trans.status'), 'icon' => 'fas fa-check-circle', 'value' => is_null($formation_demandeur->valider) ? '—' : ($formation_demandeur->valider ? __('trans.approved') : __('trans.rejected'))],
        ],
    ])
@endforeach
                                </div>
                            </div>


                        </div>

                    </div>
                @endisset
                @isset($qualification_demandeurs)
                    <div class="card anac-show__card">
                        <div class="card-header">
                            <span class="anac-card-head">
                                <span class="anac-card-head__icon"><i class="fas fa-star" aria-hidden="true"></i></span>
                                <h3 class="anac-card-head__title">@lang('trans.ratings')</h3>
                            </span>
                        </div>

                        <div class="card-body">

                            <div class="row">
                                <div class="col-lg-12 table-responsive">
                                    <table class="table table-striped table-bordered">
                                        <thead>
                                            <tr>
                                                <th>@lang('trans.ratings')</th>
                                                <th>@lang('trans.exam_date')</th>
                                                <th>@lang('trans.training_center')</th>
                                                <th>@lang('trans.location')</th>
                                                <th>@lang('trans.proof')</th>
                                                <th class="text-right">@lang('trans.actions')</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($qualification_demandeurs as $qualification_demandeur)
                                                <tr>
                                                    <td><i class="fas fa-certificate text-muted mr-1"
                                                            aria-hidden="true"></i>{{ $qualification_demandeur->qualification }}
                                                    </td>
                                                    <td><i class="fas fa-calendar-alt text-muted mr-1"
                                                            aria-hidden="true"></i>{{ $qualification_demandeur->date_examen }}
                                                    </td>
                                                    <td><i class="fas fa-building text-muted mr-1"
                                                            aria-hidden="true"></i>{{ $qualification_demandeur->centre_formation }}
                                                    </td>
                                                    <td><i class="fas fa-map-marker-alt text-muted mr-1"
                                                            aria-hidden="true"></i>{{ $qualification_demandeur->lieu }}
                                                    </td>
                                                    <td>
                                                        @if ($qualification_demandeur->document)
                                                            <button type="button"
                                                                class="btn btn-sm anac-action anac-action--blue"
                                                                onclick="openPdfModal('{{ asset('/uploads/' . $qualification_demandeur->document) }}')"
                                                                title="@lang('trans.view')" aria-label="@lang('trans.view')">
                                                                <i class="fas fa-eye" aria-hidden="true"></i>
                                                            </button>
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <div class="anac-actions justify-content-end">
                                                            <button type="button"
                                                                class="btn btn-sm anac-action anac-action--grey"
                                                                data-toggle="modal"
                                                                data-target="#details-qualification_demandeurs-{{ $qualification_demandeur->id }}"
                                                                title="@lang('trans.details')"
                                                                aria-label="@lang('trans.details')">
                                                                <i class="fas fa-info-circle" aria-hidden="true"></i>
                                                            </button>

                                                            <button type="button"
                                                                class="btn btn-sm anac-action anac-action--red"
                                                                onclick="openDeleteModal('qualification_demandeurs', '{{ $qualification_demandeur->id }}', '{{ $demande->id }}')"
                                                                title="@lang('trans.delete')"
                                                                aria-label="@lang('trans.delete')">
                                                                <i class="fas fa-trash" aria-hidden="true"></i>
                                                            </button>

                                                            @if (is_null($qualification_demandeur->valider))
                                                                <button type="button"
                                                                    class="btn btn-sm anac-action anac-action--green"
                                                                    onclick="openDecisionModal('qualification_demandeurs', '{{ $qualification_demandeur->id }}', '{{ $demande->id }}', 'approve')"
                                                                    title="@lang('trans.approve')"
                                                                    aria-label="@lang('trans.approve')">
                                                                    <i class="fas fa-check" aria-hidden="true"></i>
                                                                </button>
                                                                <button type="button"
                                                                    class="btn btn-sm anac-action anac-action--red"
                                                                    onclick="openDecisionModal('qualification_demandeurs', '{{ $qualification_demandeur->id }}', '{{ $demande->id }}', 'reject')"
                                                                    title="@lang('trans.reject')"
                                                                    aria-label="@lang('trans.reject')">
                                                                    <i class="fas fa-times" aria-hidden="true"></i>
                                                                </button>
                                                            @elseif ($qualification_demandeur->valider == 1)
                                                                <span class="badge bg-success">@lang('trans.approved')</span>
                                                                <button type="button"
                                                                    class="btn btn-sm anac-action anac-action--red"
                                                                    onclick="openDecisionModal('qualification_demandeurs', '{{ $qualification_demandeur->id }}', '{{ $demande->id }}', 'reject')"
                                                                    title="@lang('trans.reject')"
                                                                    aria-label="@lang('trans.reject')">
                                                                    <i class="fas fa-times" aria-hidden="true"></i>
                                                                </button>
                                                            @else
                                                                <span class="badge bg-danger">@lang('trans.rejected')</span>
                                                                <button type="button"
                                                                    class="btn btn-sm anac-action anac-action--green"
                                                                    onclick="openDecisionModal('qualification_demandeurs', '{{ $qualification_demandeur->id }}', '{{ $demande->id }}', 'approve')"
                                                                    title="@lang('trans.approve')"
                                                                    aria-label="@lang('trans.approve')">
                                                                    <i class="fas fa-check" aria-hidden="true"></i>
                                                                </button>
                                                            @endif
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
</table>
                                        @foreach ($qualification_demandeurs as $qualification_demandeur)
                                            @include('admin.demandeLicences.partials.entry-details-modal', [
                                                'modalId' => 'details-qualification_demandeurs-' . $qualification_demandeur->id,
                                                'title' => __('trans.ratings'),
                                                'icon' => 'fas fa-certificate',
                                                'document' => $qualification_demandeur->document,
                                                'rows' => [
                                                    ['label' => __('trans.plane_type'), 'icon' => 'fas fa-plane', 'value' => optional($qualification_demandeur->typeAvion)->code],
                                                    ['label' => __('trans.machine'), 'icon' => 'fas fa-cogs', 'value' => $qualification_demandeur->machine],
                                                    ['label' => __('trans.engine_type'), 'icon' => 'fas fa-engine', 'value' => $qualification_demandeur->type_moteur],
                                                    ['label' => __('trans.privilege'), 'icon' => 'fas fa-id-badge', 'value' => $qualification_demandeur->type_privilege],
                                                    ['label' => __('trans.amt'), 'icon' => 'fas fa-tools', 'value' => $qualification_demandeur->amt_display],
                                                    ['label' => __('trans.atc'), 'icon' => 'fas fa-broadcast-tower', 'value' => $qualification_demandeur->atc_display],
                                                    ['label' => __('trans.rpa'), 'icon' => 'fas fa-plane-departure', 'value' => $qualification_demandeur->rpa],
                                                    ['label' => __('trans.ulm'), 'icon' => 'fas fa-parachute-box', 'value' => $qualification_demandeur->ulm],
                                                ],
                                            ])
                                        @endforeach

                                </div>
                            </div>


                        </div>

                    </div>
                @endisset
                @isset($experience_demandeurs)
                    <div class="card anac-show__card">
                        <div class="card-header">
                            <span class="anac-card-head">
                                <span class="anac-card-head__icon"><i class="fas fa-plane" aria-hidden="true"></i></span>
                                <h3 class="anac-card-head__title">@lang('trans.flight_experience')</h3>
                            </span>
                        </div>

                        <div class="card-body">

                            <div class="row">
                                <div class="col-lg-12 table-responsive">
                                    <table class="table table-striped table-bordered">
                                        <thead>
                                            <tr>

                                                <th>@lang('trans.flights_type')</th>
                                                <th>@lang('trans.total')</th>
                                                <th>@lang('trans.six')</th>
                                                <th>@lang('trans.three')</th>
                                                <th>@lang('trans.proof')</th>
                                                <th>@lang('trans.actions')</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($experience_demandeurs as $experience_demandeur)
                                                <tr>
                                                    <td>{{ $experience_demandeur->nature }}</td>
                                                    <td>{{ $experience_demandeur->total }}</td>
                                                    <td>{{ $experience_demandeur->six_mois }}</td>
                                                    <td>{{ $experience_demandeur->trois_mois }}</td>
                                                    <td>
                                                        @if ($experience_demandeur->document)
                                                            <button class="btn btn-primary"
                                                                onclick="openPdfModal('{{ asset('/uploads/' . $experience_demandeur->document) }}')" title="@lang('trans.view')" aria-label="@lang('trans.view')"><i class="fas fa-eye" aria-hidden="true"></i></button>
                                                        @endif

                                                    </td>
                                                    <td>
                                                        <button type="button" class="btn btn-sm anac-action anac-action--grey" data-toggle="modal" data-target="#details-experience_demandeurs-{{ $experience_demandeur->id }}" title="@lang('trans.details')" aria-label="@lang('trans.details')"><i class="fas fa-info-circle" aria-hidden="true"></i></button>
<button type="button" class="btn btn-warning btn-sm"
                                                            onclick="openDeleteModal('experience_demandeurs', '{{ $experience_demandeur->id }}', '{{ $demande->id }}')" title="@lang('trans.delete')" aria-label="@lang('trans.delete')"><i class="fas fa-trash" aria-hidden="true"></i></button>
                                                        @if (is_null($experience_demandeur->valider))
                                                            <!-- Unreviewed state - show both approve and reject buttons -->
                                                            <button type="button" class="btn btn-success btn-sm mr-1"
                                                                onclick="openDecisionModal('experience_demandeurs', '{{ $experience_demandeur->id }}', '{{ $demande->id }}', 'approve')" title="@lang('trans.approve')" aria-label="@lang('trans.approve')"><i class="fas fa-check" aria-hidden="true"></i></button>
                                                            <button type="button" class="btn btn-danger btn-sm"
                                                                onclick="openDecisionModal('experience_demandeurs', '{{ $experience_demandeur->id }}', '{{ $demande->id }}', 'reject')" title="@lang('trans.reject')" aria-label="@lang('trans.reject')"><i class="fas fa-times" aria-hidden="true"></i></button>
                                                        @elseif ($experience_demandeur->valider == 1)
                                                            <!-- Approved state - show status and reject option -->
                                                            <span class="badge bg-success">
                                                                <i class="fas fa-check-circle"></i> @lang('trans.approved')
                                                            </span>
                                                            <button type="button" class="btn btn-danger btn-sm ml-2"
                                                                onclick="openDecisionModal('experience_demandeurs', '{{ $experience_demandeur->id }}', '{{ $demande->id }}', 'reject')" title="@lang('trans.reject')" aria-label="@lang('trans.reject')"><i class="fas fa-times" aria-hidden="true"></i></button>
                                                        @else
                                                            <!-- Rejected state - show status and approve option -->
                                                            <span class="badge bg-danger">
                                                                <i class="fas fa-times-circle"></i> @lang('trans.rejected')
                                                            </span>
                                                            <button type="button" class="btn btn-success btn-sm ml-2"
                                                                onclick="openDecisionModal('experience_demandeurs', '{{ $experience_demandeur->id }}', '{{ $demande->id }}', 'approve')" title="@lang('trans.approve')" aria-label="@lang('trans.approve')"><i class="fas fa-check" aria-hidden="true"></i></button>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
@foreach ($experience_demandeurs as $experience_demandeur)
    @include('admin.demandeLicences.partials.entry-details-modal', [
        'modalId' => 'details-experience_demandeurs-' . $experience_demandeur->id,
        'title' => __('trans.flight_experience'),
        'icon' => 'fas fa-plane',
        'document' => $experience_demandeur->document ?? null,
        'rows' => [
                ['label' => __('trans.flights_type'), 'icon' => 'fas fa-plane', 'value' => $experience_demandeur->nature],
                ['label' => __('trans.total'), 'icon' => 'fas fa-clock', 'value' => $experience_demandeur->total],
                ['label' => __('trans.six'), 'icon' => 'fas fa-calendar-alt', 'value' => $experience_demandeur->six_mois],
                ['label' => __('trans.three'), 'icon' => 'fas fa-calendar-day', 'value' => $experience_demandeur->trois_mois],
                ['label' => __('trans.status'), 'icon' => 'fas fa-check-circle', 'value' => is_null($experience_demandeur->valider) ? '—' : ($experience_demandeur->valider ? __('trans.approved') : __('trans.rejected'))],
        ],
    ])
@endforeach
                                </div>
                            </div>

                        </div>

                    </div>
                @endisset
                @isset($competence_demandeurs)
                    <div class="card anac-show__card">
                        <div class="card-header">
                            <span class="anac-card-head">
                                <span class="anac-card-head__icon"><i class="fas fa-clipboard-check" aria-hidden="true"></i></span>
                                <h3 class="anac-card-head__title">@lang('trans.control')</h3>
                            </span>
                        </div>
                        <div class="card-body">

                            <div class="row">
                                <div class="col-lg-12 table-responsive">
                                    <table class="table table-striped table-bordered">
                                        <thead>
                                            <tr>

                                                <th> @lang('trans.type')</th>
                                                <th> @lang('trans.level')</th>
                                                <th> @lang('trans.date')</th>
                                                <th> @lang('trans.validity')</th>
                                                <th> @lang('trans.location')</th>
                                                <th> @lang('trans.proof')</th>
                                                <th> @lang('trans.actions')</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($competence_demandeurs as $competence_demandeur)
                                                <tr>
                                                    <td>{{ $competence_demandeur->type }}</td>
                                                    <td>{{ $competence_demandeur->niveau }}</td>
                                                    <td>{{ $competence_demandeur->date }}</td>
                                                    <td>{{ $competence_demandeur->validite }}</td>
                                                    <td>{{ $competence_demandeur->centre_formation }}</td>
                                                    <td>
                                                        @if ($competence_demandeur->document)
                                                            <button class="btn btn-primary"
                                                                onclick="openPdfModal('{{ asset('/uploads/' . $competence_demandeur->document) }}')" title="@lang('trans.view')" aria-label="@lang('trans.view')"><i class="fas fa-eye" aria-hidden="true"></i></button>
                                                        @endif

                                                    </td>
                                                    <td>
                                                        <button type="button" class="btn btn-sm anac-action anac-action--grey" data-toggle="modal" data-target="#details-competence_demandeurs-{{ $competence_demandeur->id }}" title="@lang('trans.details')" aria-label="@lang('trans.details')"><i class="fas fa-info-circle" aria-hidden="true"></i></button>
<button type="button" class="btn btn-warning btn-sm"
                                                            onclick="openDeleteModal('competence_demandeurs', '{{ $competence_demandeur->id }}', '{{ $demande->id }}')" title="@lang('trans.delete')" aria-label="@lang('trans.delete')"><i class="fas fa-trash" aria-hidden="true"></i></button>
                                                        @if (is_null($competence_demandeur->valider))
                                                            <!-- Unreviewed state - show both approve and reject buttons -->
                                                            <button type="button" class="btn btn-success btn-sm mr-1"
                                                                onclick="openDecisionModal('competence_demandeurs', '{{ $competence_demandeur->id }}', '{{ $demande->id }}', 'approve')" title="@lang('trans.approve')" aria-label="@lang('trans.approve')"><i class="fas fa-check" aria-hidden="true"></i></button>
                                                            <button type="button" class="btn btn-danger btn-sm"
                                                                onclick="openDecisionModal('competence_demandeurs', '{{ $competence_demandeur->id }}', '{{ $demande->id }}', 'reject')" title="@lang('trans.reject')" aria-label="@lang('trans.reject')"><i class="fas fa-times" aria-hidden="true"></i></button>
                                                        @elseif ($competence_demandeur->valider == 1)
                                                            <!-- Approved state - show status and reject option -->
                                                            <span class="badge bg-success">
                                                                <i class="fas fa-check-circle"></i> @lang('trans.approved')
                                                            </span>
                                                            <button type="button" class="btn btn-danger btn-sm ml-2"
                                                                onclick="openDecisionModal('competence_demandeurs', '{{ $competence_demandeur->id }}', '{{ $demande->id }}', 'reject')" title="@lang('trans.reject')" aria-label="@lang('trans.reject')"><i class="fas fa-times" aria-hidden="true"></i></button>
                                                        @else
                                                            <!-- Rejected state - show status and approve option -->
                                                            <span class="badge bg-danger">
                                                                <i class="fas fa-times-circle"></i> @lang('trans.rejected')
                                                            </span>
                                                            <button type="button" class="btn btn-success btn-sm ml-2"
                                                                onclick="openDecisionModal('competence_demandeurs', '{{ $competence_demandeur->id }}', '{{ $demande->id }}', 'approve')" title="@lang('trans.approve')" aria-label="@lang('trans.approve')"><i class="fas fa-check" aria-hidden="true"></i></button>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
@foreach ($competence_demandeurs as $competence_demandeur)
    @include('admin.demandeLicences.partials.entry-details-modal', [
        'modalId' => 'details-competence_demandeurs-' . $competence_demandeur->id,
        'title' => __('trans.control'),
        'icon' => 'fas fa-clipboard-check',
        'document' => $competence_demandeur->document ?? null,
        'rows' => [
                ['label' => __('trans.type'), 'icon' => 'fas fa-tag', 'value' => $competence_demandeur->type],
                ['label' => __('trans.level'), 'icon' => 'fas fa-layer-group', 'value' => $competence_demandeur->niveau],
                ['label' => __('trans.date'), 'icon' => 'fas fa-calendar-alt', 'value' => $competence_demandeur->date],
                ['label' => __('trans.validity'), 'icon' => 'fas fa-calendar-check', 'value' => $competence_demandeur->validite],
                ['label' => __('trans.location'), 'icon' => 'fas fa-map-marker-alt', 'value' => $competence_demandeur->centre_formation],
                ['label' => __('trans.status'), 'icon' => 'fas fa-check-circle', 'value' => is_null($competence_demandeur->valider) ? '—' : ($competence_demandeur->valider ? __('trans.approved') : __('trans.rejected'))],
        ],
    ])
@endforeach
                                </div>
                            </div>


                        </div>

                    </div>
                @endisset
                @isset($entrainement_demandeurs)
                    <div class="card anac-show__card">
                        <div class="card-header">
                            <span class="anac-card-head">
                                <span class="anac-card-head__icon"><i class="fas fa-sync-alt" aria-hidden="true"></i></span>
                                <h3 class="anac-card-head__title">@lang('trans.periodic_control')</h3>
                            </span>
                        </div>
                        <div class="card-body">

                            <div class="row">
                                <div class="col-lg-12 table-responsive">
                                    <table class="table table-striped table-bordered">
                                        <thead>
                                            <tr>

                                                <th>@lang('trans.type')</th>

                                                <th>@lang('trans.date')</th>
                                                <th>@lang('trans.validity')</th>
                                                <th>@lang('trans.location')</th>
                                                <th>@lang('trans.proof')</th>
                                                <th>@lang('trans.actions')</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($entrainement_demandeurs as $entrainement_demandeur)
                                                <tr>
                                                    <td>{{ $entrainement_demandeur->type }}</td>
                                                    <td>{{ $entrainement_demandeur->date }}</td>
                                                    <td>{{ $entrainement_demandeur->validite }}</td>
                                                    <td>{{ $entrainement_demandeur->centre_formation }}</td>
                                                    <td>
                                                        @if ($entrainement_demandeur->document)
                                                            <button class="btn btn-primary"
                                                                onclick="openPdfModal('{{ asset('/uploads/' . $entrainement_demandeur->document) }}')" title="@lang('trans.view')" aria-label="@lang('trans.view')"><i class="fas fa-eye" aria-hidden="true"></i></button>
                                                        @endif

                                                    </td>
                                                    <td>
                                                        <button type="button" class="btn btn-sm anac-action anac-action--grey" data-toggle="modal" data-target="#details-entrainement_demandeurs-{{ $entrainement_demandeur->id }}" title="@lang('trans.details')" aria-label="@lang('trans.details')"><i class="fas fa-info-circle" aria-hidden="true"></i></button>
<button type="button" class="btn btn-warning btn-sm"
                                                            onclick="openDeleteModal('training_demandeurs', '{{ $entrainement_demandeur->id }}', '{{ $demande->id }}')" title="@lang('trans.delete')" aria-label="@lang('trans.delete')"><i class="fas fa-trash" aria-hidden="true"></i></button>
                                                        @if (is_null($entrainement_demandeur->valider))
                                                            <!-- Unreviewed state - show both approve and reject buttons -->
                                                            <button type="button" class="btn btn-success btn-sm mr-1"
                                                                onclick="openDecisionModal('training_demandeurs', '{{ $entrainement_demandeur->id }}', '{{ $demande->id }}', 'approve')" title="@lang('trans.approve')" aria-label="@lang('trans.approve')"><i class="fas fa-check" aria-hidden="true"></i></button>
                                                            <button type="button" class="btn btn-danger btn-sm"
                                                                onclick="openDecisionModal('training_demandeurs', '{{ $entrainement_demandeur->id }}', '{{ $demande->id }}', 'reject')" title="@lang('trans.reject')" aria-label="@lang('trans.reject')"><i class="fas fa-times" aria-hidden="true"></i></button>
                                                        @elseif ($entrainement_demandeur->valider == 1)
                                                            <!-- Approved state - show status and reject option -->
                                                            <span class="badge bg-success">
                                                                <i class="fas fa-check-circle"></i> @lang('trans.approved')
                                                            </span>
                                                            <button type="button" class="btn btn-danger btn-sm ml-2"
                                                                onclick="openDecisionModal('training_demandeurs', '{{ $entrainement_demandeur->id }}', '{{ $demande->id }}', 'reject')" title="@lang('trans.reject')" aria-label="@lang('trans.reject')"><i class="fas fa-times" aria-hidden="true"></i></button>
                                                        @else
                                                            <!-- Rejected state - show status and approve option -->
                                                            <span class="badge bg-danger">
                                                                <i class="fas fa-times-circle"></i> @lang('trans.rejected')
                                                            </span>
                                                            <button type="button" class="btn btn-success btn-sm ml-2"
                                                                onclick="openDecisionModal('training_demandeurs', '{{ $entrainement_demandeur->id }}', '{{ $demande->id }}', 'approve')" title="@lang('trans.approve')" aria-label="@lang('trans.approve')"><i class="fas fa-check" aria-hidden="true"></i></button>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
@foreach ($entrainement_demandeurs as $entrainement_demandeur)
    @include('admin.demandeLicences.partials.entry-details-modal', [
        'modalId' => 'details-entrainement_demandeurs-' . $entrainement_demandeur->id,
        'title' => __('trans.periodic_control'),
        'icon' => 'fas fa-sync-alt',
        'document' => $entrainement_demandeur->document ?? null,
        'rows' => [
                ['label' => __('trans.type'), 'icon' => 'fas fa-tag', 'value' => $entrainement_demandeur->type],
                ['label' => __('trans.date'), 'icon' => 'fas fa-calendar-alt', 'value' => $entrainement_demandeur->date],
                ['label' => __('trans.validity'), 'icon' => 'fas fa-calendar-check', 'value' => $entrainement_demandeur->validite],
                ['label' => __('trans.location'), 'icon' => 'fas fa-map-marker-alt', 'value' => $entrainement_demandeur->centre_formation],
                ['label' => __('trans.status'), 'icon' => 'fas fa-check-circle', 'value' => is_null($entrainement_demandeur->valider) ? '—' : ($entrainement_demandeur->valider ? __('trans.approved') : __('trans.rejected'))],
        ],
    ])
@endforeach
                                </div>
                            </div>

                        </div>


                    </div>
                @endisset
                {{-- Interupptions --}}
                @isset($interruption_demandeurs)
                    <div class="card anac-show__card">
                        <div class="card-header">
                            <span class="anac-card-head">
                                <span class="anac-card-head__icon"><i class="fas fa-pause-circle" aria-hidden="true"></i></span>
                                <h3 class="anac-card-head__title">@lang('trans.interruptions')</h3>
                            </span>
                        </div>

                        <div class="card-body">

                            <div class="row">
                                <div class="col-lg-12 table-responsive">
                                    <table class="table table-striped table-bordered">
                                        <thead>
                                            <tr>
                                                <th>@lang('trans.start_date')</th>
                                                <th>@lang('trans.end_date')</th>
                                                <th>@lang('trans.reason')</th>
                                                <th>@lang('trans.proof')</th>
                                                <th>@lang('trans.actions')</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($interruption_demandeurs as $interruption_demandeur)
                                                <tr>
                                                    <td>{{ $interruption_demandeur->date_debut }}</td>
                                                    <td>{{ $interruption_demandeur->date_fin }}</td>
                                                    <td>{{ $interruption_demandeur->raison }}</td>
                                                    <td>
                                                        @if ($interruption_demandeur->document)
                                                            <button class="btn btn-primary"
                                                                onclick="openPdfModal('{{ asset('/uploads/' . $interruption_demandeur->document) }}')" title="@lang('trans.view')" aria-label="@lang('trans.view')"><i class="fas fa-eye" aria-hidden="true"></i></button>
                                                        @endif

                                                    </td>
                                                    <td>
                                                        <button type="button" class="btn btn-sm anac-action anac-action--grey" data-toggle="modal" data-target="#details-interruption_demandeurs-{{ $interruption_demandeur->id }}" title="@lang('trans.details')" aria-label="@lang('trans.details')"><i class="fas fa-info-circle" aria-hidden="true"></i></button>
<button type="button" class="btn btn-warning btn-sm"
                                                            onclick="openDeleteModal('interruption_demandeurs', '{{ $interruption_demandeur->id }}', '{{ $demande->id }}')" title="@lang('trans.delete')" aria-label="@lang('trans.delete')"><i class="fas fa-trash" aria-hidden="true"></i></button>
                                                        @if (is_null($interruption_demandeur->valider))
                                                            <!-- Unreviewed state - show both approve and reject buttons -->
                                                            <button type="button" class="btn btn-success btn-sm mr-1"
                                                                onclick="openDecisionModal('interruption_demandeurs', '{{ $interruption_demandeur->id }}', '{{ $demande->id }}', 'approve')" title="@lang('trans.approve')" aria-label="@lang('trans.approve')"><i class="fas fa-check" aria-hidden="true"></i></button>
                                                            <button type="button" class="btn btn-danger btn-sm"
                                                                onclick="openDecisionModal('interruption_demandeurs', '{{ $interruption_demandeur->id }}', '{{ $demande->id }}', 'reject')" title="@lang('trans.reject')" aria-label="@lang('trans.reject')"><i class="fas fa-times" aria-hidden="true"></i></button>
                                                        @elseif ($interruption_demandeur->valider == 1)
                                                            <!-- Approved state - show status and reject option -->
                                                            <span class="badge bg-success">
                                                                <i class="fas fa-check-circle"></i> @lang('trans.approved')
                                                            </span>
                                                            <button type="button" class="btn btn-danger btn-sm ml-2"
                                                                onclick="openDecisionModal('interruption_demandeurs', '{{ $interruption_demandeur->id }}', '{{ $demande->id }}', 'reject')" title="@lang('trans.reject')" aria-label="@lang('trans.reject')"><i class="fas fa-times" aria-hidden="true"></i></button>
                                                        @else
                                                            <!-- Rejected state - show status and approve option -->
                                                            <span class="badge bg-danger">
                                                                <i class="fas fa-times-circle"></i> @lang('trans.rejected')
                                                            </span>
                                                            <button type="button" class="btn btn-success btn-sm ml-2"
                                                                onclick="openDecisionModal('interruption_demandeurs', '{{ $interruption_demandeur->id }}', '{{ $demande->id }}', 'approve')" title="@lang('trans.approve')" aria-label="@lang('trans.approve')"><i class="fas fa-check" aria-hidden="true"></i></button>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
@foreach ($interruption_demandeurs as $interruption_demandeur)
    @include('admin.demandeLicences.partials.entry-details-modal', [
        'modalId' => 'details-interruption_demandeurs-' . $interruption_demandeur->id,
        'title' => __('trans.interruptions'),
        'icon' => 'fas fa-pause-circle',
        'document' => $interruption_demandeur->document ?? null,
        'rows' => [
                ['label' => __('trans.start_date'), 'icon' => 'fas fa-calendar-alt', 'value' => $interruption_demandeur->date_debut],
                ['label' => __('trans.end_date'), 'icon' => 'fas fa-calendar-check', 'value' => $interruption_demandeur->date_fin],
                ['label' => __('trans.reason'), 'icon' => 'fas fa-comment', 'value' => $interruption_demandeur->raison],
                ['label' => __('trans.status'), 'icon' => 'fas fa-check-circle', 'value' => is_null($interruption_demandeur->valider) ? '—' : ($interruption_demandeur->valider ? __('trans.approved') : __('trans.rejected'))],
        ],
    ])
@endforeach
                                </div>
                            </div>

                        </div>


                    </div>
                @endisset
                {{-- Expérience en maintenance d'aéronefs --}}
                @isset($experience_maintenance_demandeurs)
                    <div class="card anac-show__card">
                        <div class="card-header">
                            <span class="anac-card-head">
                                <span class="anac-card-head__icon"><i class="fas fa-tools" aria-hidden="true"></i></span>
                                <h3 class="anac-card-head__title">@lang('trans.maintenance_experience')</h3>
                            </span>
                        </div>

                        <div class="card-body">

                            <div class="row">
                                <div class="col-lg-12 table-responsive">
                                    <table class="table table-striped table-bordered">
                                        <thead>
                                            <tr>



                                                <th>@lang('trans.start_date')</th>
                                                <th>@lang('trans.end_date')</th>
                                                <th>@lang('trans.description')</th>
                                                <th>@lang('trans.proof')</th>
                                                <th>@lang('trans.actions')</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($experience_maintenance_demandeurs as $experience_maintenance_demandeur)
                                                <tr>
                                                    <td>{{ $experience_maintenance_demandeur->date_debut }}</td>
                                                    <td>{{ $experience_maintenance_demandeur->date_fin }}</td>
                                                    <td>{{ $experience_maintenance_demandeur->description_maintenance }}
                                                    </td>
                                                    <td>
                                                        @if ($experience_maintenance_demandeur->document)
                                                            <button class="btn btn-primary"
                                                                onclick="openPdfModal('{{ asset('/uploads/' . $experience_maintenance_demandeur->document) }}')" title="@lang('trans.view')" aria-label="@lang('trans.view')"><i class="fas fa-eye" aria-hidden="true"></i></button>
                                                        @endif

                                                    </td>
                                                    <td>
                                                        <button type="button" class="btn btn-sm anac-action anac-action--grey" data-toggle="modal" data-target="#details-experience_maintenance_demandeurs-{{ $experience_maintenance_demandeur->id }}" title="@lang('trans.details')" aria-label="@lang('trans.details')"><i class="fas fa-info-circle" aria-hidden="true"></i></button>
<button type="button" class="btn btn-warning btn-sm"
                                                            onclick="openDeleteModal('experience_maintenance_demandeurs', '{{ $experience_maintenance_demandeur->id }}', '{{ $demande->id }}')" title="@lang('trans.delete')" aria-label="@lang('trans.delete')"><i class="fas fa-trash" aria-hidden="true"></i></button>
                                                        @if (is_null($experience_maintenance_demandeur->valider))
                                                            <!-- Unreviewed state - show both approve and reject buttons -->
                                                            <button type="button" class="btn btn-success btn-sm mr-1"
                                                                onclick="openDecisionModal('experience_maintenance_demandeurs', '{{ $experience_maintenance_demandeur->id }}', '{{ $demande->id }}', 'approve')" title="@lang('trans.approve')" aria-label="@lang('trans.approve')"><i class="fas fa-check" aria-hidden="true"></i></button>
                                                            <button type="button" class="btn btn-danger btn-sm"
                                                                onclick="openDecisionModal('experience_maintenance_demandeurs', '{{ $experience_maintenance_demandeur->id }}', '{{ $demande->id }}', 'reject')" title="@lang('trans.reject')" aria-label="@lang('trans.reject')"><i class="fas fa-times" aria-hidden="true"></i></button>
                                                        @elseif ($experience_maintenance_demandeur->valider == 1)
                                                            <!-- Approved state - show status and reject option -->
                                                            <span class="badge bg-success">
                                                                <i class="fas fa-check-circle"></i> @lang('trans.approved')
                                                            </span>
                                                            <button type="button" class="btn btn-danger btn-sm ml-2"
                                                                onclick="openDecisionModal('experience_maintenance_demandeurs', '{{ $experience_maintenance_demandeur->id }}', '{{ $demande->id }}', 'reject')" title="@lang('trans.reject')" aria-label="@lang('trans.reject')"><i class="fas fa-times" aria-hidden="true"></i></button>
                                                        @else
                                                            <!-- Rejected state - show status and approve option -->
                                                            <span class="badge bg-danger">
                                                                <i class="fas fa-times-circle"></i> @lang('trans.rejected')
                                                            </span>
                                                            <button type="button" class="btn btn-success btn-sm ml-2"
                                                                onclick="openDecisionModal('experience_maintenance_demandeurs', '{{ $experience_maintenance_demandeur->id }}', '{{ $demande->id }}', 'approve')" title="@lang('trans.approve')" aria-label="@lang('trans.approve')"><i class="fas fa-check" aria-hidden="true"></i></button>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
@foreach ($experience_maintenance_demandeurs as $experience_maintenance_demandeur)
    @include('admin.demandeLicences.partials.entry-details-modal', [
        'modalId' => 'details-experience_maintenance_demandeurs-' . $experience_maintenance_demandeur->id,
        'title' => __('trans.maintenance_experience'),
        'icon' => 'fas fa-tools',
        'document' => $experience_maintenance_demandeur->document ?? null,
        'rows' => [
                ['label' => __('trans.start_date'), 'icon' => 'fas fa-calendar-alt', 'value' => $experience_maintenance_demandeur->date_debut],
                ['label' => __('trans.end_date'), 'icon' => 'fas fa-calendar-check', 'value' => $experience_maintenance_demandeur->date_fin],
                ['label' => __('trans.description'), 'icon' => 'fas fa-comment', 'value' => $experience_maintenance_demandeur->description_maintenance],
                ['label' => __('trans.status'), 'icon' => 'fas fa-check-circle', 'value' => is_null($experience_maintenance_demandeur->valider) ? '—' : ($experience_maintenance_demandeur->valider ? __('trans.approved') : __('trans.rejected'))],
        ],
    ])
@endforeach
                                </div>
                            </div>

                        </div>


                    </div>
                @endisset
                {{-- Employeurs --}}
                @isset($employeur_demandeurs)
                    <div class="card anac-show__card">
                        <div class="card-header">
                            <span class="anac-card-head">
                                <span class="anac-card-head__icon"><i class="fas fa-building" aria-hidden="true"></i></span>
                                <h3 class="anac-card-head__title">@lang('trans.employers')</h3>
                            </span>
                        </div>

                        <div class="card-body">

                            <div class="row">
                                <div class="col-lg-12 table-responsive">
                                    <table class="table table-striped table-bordered">
                                        <thead>
                                            <tr>


                                                <th>@lang('trans.employer')</th>
                                                <th>@lang('trans.start_date')</th>
                                                <th>@lang('trans.end_date')</th>
                                                <th>@lang('trans.role')</th>
                                                <th>@lang('trans.proof')</th>
                                                <th>@lang('trans.actions')</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($employeur_demandeurs as $employeur_demandeur)
                                                <tr>
                                                    <td>{{ $employeur_demandeur->employeur }}</td>
                                                    <td>{{ $employeur_demandeur->periode_du }}</td>
                                                    <td>{{ $employeur_demandeur->periode_au }}</td>
                                                    <td>{{ $employeur_demandeur->fonction }}</td>
                                                    <td>
                                                        @if ($employeur_demandeur->document)
                                                            <button class="btn btn-primary"
                                                                onclick="openPdfModal('{{ asset('/uploads/' . $employeur_demandeur->document) }}')" title="@lang('trans.view')" aria-label="@lang('trans.view')"><i class="fas fa-eye" aria-hidden="true"></i></button>
                                                        @endif

                                                    </td>
                                                    <td>
                                                        <button type="button" class="btn btn-sm anac-action anac-action--grey" data-toggle="modal" data-target="#details-employeur_demandeurs-{{ $employeur_demandeur->id }}" title="@lang('trans.details')" aria-label="@lang('trans.details')"><i class="fas fa-info-circle" aria-hidden="true"></i></button>
<button type="button" class="btn btn-warning btn-sm"
                                                            onclick="openDeleteModal('employeur_demandeurs', '{{ $employeur_demandeur->id }}', '{{ $demande->id }}')" title="@lang('trans.delete')" aria-label="@lang('trans.delete')"><i class="fas fa-trash" aria-hidden="true"></i></button>
                                                        @if (is_null($employeur_demandeur->valider))
                                                            <!-- Unreviewed state - show both approve and reject buttons -->
                                                            <button type="button" class="btn btn-success btn-sm mr-1"
                                                                onclick="openDecisionModal('employeur_demandeurs', '{{ $employeur_demandeur->id }}', '{{ $demande->id }}', 'approve')" title="@lang('trans.approve')" aria-label="@lang('trans.approve')"><i class="fas fa-check" aria-hidden="true"></i></button>
                                                            <button type="button" class="btn btn-danger btn-sm"
                                                                onclick="openDecisionModal('employeur_demandeurs', '{{ $employeur_demandeur->id }}', '{{ $demande->id }}', 'reject')" title="@lang('trans.reject')" aria-label="@lang('trans.reject')"><i class="fas fa-times" aria-hidden="true"></i></button>
                                                        @elseif ($employeur_demandeur->valider == 1)
                                                            <!-- Approved state - show status and reject option -->
                                                            <span class="badge bg-success">
                                                                <i class="fas fa-check-circle"></i> @lang('trans.approved')
                                                            </span>
                                                            <button type="button" class="btn btn-danger btn-sm ml-2"
                                                                onclick="openDecisionModal('employeur_demandeurs', '{{ $employeur_demandeur->id }}', '{{ $demande->id }}', 'reject')" title="@lang('trans.reject')" aria-label="@lang('trans.reject')"><i class="fas fa-times" aria-hidden="true"></i></button>
                                                        @else
                                                            <!-- Rejected state - show status and approve option -->
                                                            <span class="badge bg-danger">
                                                                <i class="fas fa-times-circle"></i> @lang('trans.rejected')
                                                            </span>
                                                            <button type="button" class="btn btn-success btn-sm ml-2"
                                                                onclick="openDecisionModal('employeur_demandeurs', '{{ $employeur_demandeur->id }}', '{{ $demande->id }}', 'approve')" title="@lang('trans.approve')" aria-label="@lang('trans.approve')"><i class="fas fa-check" aria-hidden="true"></i></button>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
@foreach ($employeur_demandeurs as $employeur_demandeur)
    @include('admin.demandeLicences.partials.entry-details-modal', [
        'modalId' => 'details-employeur_demandeurs-' . $employeur_demandeur->id,
        'title' => __('trans.employers'),
        'icon' => 'fas fa-building',
        'document' => $employeur_demandeur->document ?? null,
        'rows' => [
                ['label' => __('trans.employer'), 'icon' => 'fas fa-building', 'value' => $employeur_demandeur->employeur],
                ['label' => __('trans.role'), 'icon' => 'fas fa-user-tie', 'value' => $employeur_demandeur->fonction],
                ['label' => __('trans.start_date'), 'icon' => 'fas fa-calendar-alt', 'value' => $employeur_demandeur->periode_du],
                ['label' => __('trans.end_date'), 'icon' => 'fas fa-calendar-check', 'value' => $employeur_demandeur->periode_au],
                ['label' => __('trans.status'), 'icon' => 'fas fa-check-circle', 'value' => is_null($employeur_demandeur->valider) ? '—' : ($employeur_demandeur->valider ? __('trans.approved') : __('trans.rejected'))],
        ],
    ])
@endforeach
                                </div>
                            </div>

                        </div>


                    </div>
                @endisset
                {{-- --}}
                @isset($documents)
                    <div class="card anac-show__card">
                        <div class="card-header">
                            <span class="anac-card-head">
                                <span class="anac-card-head__icon"><i class="fas fa-paperclip" aria-hidden="true"></i></span>
                                <h3 class="anac-card-head__title">@lang('trans.attachments')</h3>
                            </span>
                        </div>

                        <div class="card-body">

                            <div class="row">
                                <div class="col-lg-12 table-responsive">
                                    <table class="table table-striped table-bordered">
                                        <thead>
                                            <tr>

                                                <th>@lang('trans.title')</th>

                                                <th>@lang('trans.attachment')</th>
                                                <th>@lang('trans.actions')</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($documents as $document)
                                                <tr>
                                                    <td>{{ LaravelLocalization::getCurrentLocale() == 'fr' ? $document->nom_fr : $document->nom_en }}
                                                    </td>
                                                    <td>
                                                        @if (!empty($document->url))
                                                            <button class="btn btn-primary"
                                                                onclick="openPdfModal('{{ asset('/uploads/' . $document->url) }}')"><i
                                                                    class="fas fa-eye"></i></button>
                                                        @else
                                                            -
                                                        @endif

                                                    </td>
                                                    <td>
                                                        <button type="button" class="btn btn-warning btn-sm"
                                                            onclick="openDeleteModal('documents', '{{ $document->id }}', '{{ $demande->id }}')">
                                                            <i class="fas fa-trash"></i> @lang('trans.delete')
                                                        </button>
                                                        @if (is_null($document->valider))
                                                            <!-- Unreviewed state - show both approve and reject buttons -->
                                                            <button type="button" class="btn btn-success btn-sm mr-1"
                                                                onclick="openDecisionModal('documents', '{{ $document->id }}', '{{ $demande->id }}', 'approve')">
                                                                <i class="fas fa-check"></i> @lang('trans.approve')
                                                            </button>
                                                            <button type="button" class="btn btn-danger btn-sm"
                                                                onclick="openDecisionModal('documents', '{{ $document->id }}', '{{ $demande->id }}', 'reject')">
                                                                <i class="fas fa-times"></i> @lang('trans.reject')
                                                            </button>
                                                        @elseif ($document->valider == 1)
                                                            <!-- Approved state - show status and reject option -->
                                                            <span class="badge bg-success">
                                                                <i class="fas fa-check-circle"></i> @lang('trans.approved')
                                                            </span>
                                                            <button type="button" class="btn btn-danger btn-sm ml-2"
                                                                onclick="openDecisionModal('documents', '{{ $document->id }}', '{{ $demande->id }}', 'reject')">
                                                                <i class="fas fa-times"></i> @lang('trans.reject')
                                                            </button>
                                                        @else
                                                            <!-- Rejected state - show status and approve option -->
                                                            <span class="badge bg-danger">
                                                                <i class="fas fa-times-circle"></i> @lang('trans.rejected')
                                                            </span>
                                                            <button type="button" class="btn btn-success btn-sm ml-2"
                                                                onclick="openDecisionModal('documents', '{{ $document->id }}', '{{ $demande->id }}', 'approve')">
                                                                <i class="fas fa-check"></i> @lang('trans.approve')
                                                            </button>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                        </div>
                    </div>
                @endisset

            </div>
            <!-- /.card-body -->
        </div>

        @if (isset($demande) && $demande)
            <div class="row">
                <div class="col-md-12">
                    <div class="card anac-show__card">
                        <div class="card-header">
                            <span class="anac-card-head">
                                <span class="anac-card-head__icon"><i class="fas fa-folder-plus" aria-hidden="true"></i></span>
                                <h3 class="anac-card-head__title">@lang('trans.document_pieces')</h3>
                            </span>
                        </div>

                        <div class="card-body">
                            <form id="pieceForm" enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" value="{{ $demande->id }}" id="demande_id" name="demande_id">

                                <div class="row">
                                    <div class="col-lg-5">
                                        <div class="form-group">
                                            <label for="titre">@lang('trans.title')</label>
                                            <input type="text" class="form-control" id="titre" name="titre"
                                                placeholder="@lang('trans.enter_title')" required>
                                        </div>
                                    </div>

                                    <div class="col-lg-5">
                                        <div class="form-group">
                                            <label for="document">@lang('trans.document')</label>
                                            <input type="file" class="form-control" id="document" name="document"
                                                placeholder="" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" required>
                                            <small class="text-muted">@lang('trans.allowed_formats'): PDF, DOC, DOCX, JPG, JPEG, PNG
                                                (Max: 10MB)</small>
                                        </div>
                                    </div>

                                    <div class="col-lg-2">
                                        <div class="form-group">
                                            <label>&nbsp;</label>
                                            <button type="submit" class="btn btn-success form-control">
                                                <i class="fas fa-plus"></i> @lang('trans.add')
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </form>

                            <br>

                            @if (isset($demande->pieces) && $demande->pieces->count() > 0)
                                <div class="row">
                                    <div class="col-lg-12">
                                        <table class="table table-striped table-bordered">
                                            <thead>
                                                <tr>
                                                    <th>@lang('trans.title')</th>
                                                    <th>@lang('trans.document')</th>
                                                    <th>@lang('trans.date_added')</th>
                                                    <th>@lang('trans.actions')</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($demande->pieces as $piece)
                                                    <tr>
                                                        <td>{{ $piece->titre }}</td>
                                                        <td>
                                                            @if ($piece->url)
                                                                <button class="btn btn-sm btn-info"
                                                                    onclick="openPdfModal('{{ asset('/uploads/pieces/' . $piece->url) }}')">
                                                                    <i class="fas fa-eye"></i> @lang('trans.view')
                                                                </button>
                                                            @else
                                                                <span
                                                                    class="badge badge-warning">@lang('trans.no_file')</span>
                                                            @endif
                                                        </td>
                                                        <td>{{ $piece->created_at ? $piece->created_at->format('d/m/Y H:i') : '' }}
                                                        </td>
                                                        <td>
                                                            <button class="btn btn-warning btn-sm edit-piece"
                                                                data-id="{{ $piece->id }}"
                                                                data-titre="{{ $piece->titre }}">
                                                                <i class="fas fa-edit"></i> @lang('trans.update')
                                                            </button>
                                                            <button class="btn btn-danger btn-sm delete-piece"
                                                                data-id="{{ $piece->id }}">
                                                                <i class="fas fa-trash"></i> @lang('trans.destroy')
                                                            </button>
                                                        </td>
                                                    </tr>

                                                    <!-- Edit Form (Hidden) -->
                                                    <tr id="edit-form-piece-{{ $piece->id }}" style="display: none;">
                                                        <td colspan="4">
                                                            <form id="updatePieceForm-{{ $piece->id }}"
                                                                enctype="multipart/form-data">
                                                                @csrf
                                                                @method('PUT')
                                                                <input type="hidden" name="piece_id"
                                                                    value="{{ $piece->id }}">

                                                                <div class="row">
                                                                    <div class="col-lg-5">
                                                                        <div class="form-group">
                                                                            <label
                                                                                for="edit_titre_{{ $piece->id }}">@lang('trans.title')</label>
                                                                            <input type="text" class="form-control"
                                                                                name="titre"
                                                                                id="edit_titre_{{ $piece->id }}"
                                                                                value="{{ $piece->titre }}" required>
                                                                        </div>
                                                                    </div>

                                                                    <div class="col-lg-5">
                                                                        <div class="form-group">
                                                                            <label
                                                                                for="edit_document_{{ $piece->id }}">@lang('trans.document')</label>
                                                                            <input type="file" class="form-control"
                                                                                name="document"
                                                                                accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                                                                            @if ($piece->url)
                                                                                <small class="text-muted">
                                                                                    @lang('trans.current_file'):
                                                                                    {{ $piece->url }}
                                                                                </small>
                                                                            @endif
                                                                        </div>
                                                                    </div>

                                                                    <div class="col-lg-2">
                                                                        <div class="form-group">
                                                                            <label>&nbsp;</label>
                                                                            <button type="submit"
                                                                                class="btn btn-primary btn-sm form-control update-piece"
                                                                                data-id="{{ $piece->id }}">
                                                                                @lang('trans.save')
                                                                            </button>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <div class="row">
                                                                    <div class="col-lg-12">
                                                                        <button type="button"
                                                                            class="btn btn-secondary btn-sm"
                                                                            onclick="togglePieceEditForm({{ $piece->id }})">
                                                                            @lang('trans.cancel')
                                                                        </button>
                                                                    </div>
                                                                </div>
                                                            </form>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @else
                                <div class="alert alert-info">
                                    @lang('trans.no_pieces_added')
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

        @endif
        <div class="row">
            <div class="col-md-12">
                <div class="card anac-show__card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span class="anac-card-head">
                            <span class="anac-card-head__icon"><i class="fas fa-check-double" aria-hidden="true"></i></span>
                            <h3 class="anac-card-head__title">Checklist</h3>
                        </span>
                        @if (!empty($demande->checklist_admin))
                            <a href="{{ asset('uploads/' . $demande->checklist_admin) }}" target="_blank"
                                class="btn btn-sm anac-action anac-action--grey">
                                <i class="fas fa-eye" aria-hidden="true"></i> @lang('trans.view')
                            </a>
                        @endif
                    </div>
                    <div class="card-body">

                        <form action="{{ route('dsv.checklist', ['demande' => $demande]) }}" method="POST"
                            enctype="multipart/form-data" class="mb-4">
                            @csrf
                            <div class="mb-3">
                                <label for="checklistFile" class="form-label">@lang('trans.checklist')</label>
                                <input class="form-control" type="file" id="checklistFile" name="checklist"
                                    accept=".pdf" required>
                                <div class="form-text">@lang('trans.checklist_indication')</div>
                            </div>
                            <button type="submit" class="btn btn-primary float-right">
                                <i class="fa fa-paper-plane" aria-hidden="true"></i>
                            </button>
                        </form>

                    </div>
                </div>
                <div class="card anac-show__card">
                    <div class="card-header">
                            <span class="anac-card-head">
                                <span class="anac-card-head__icon"><i class="fas fa-align-left" aria-hidden="true"></i></span>
                                <h3 class="anac-card-head__title">@lang('trans.description')</h3>
                            </span>
                        </div>
                    <div class="card-body">
                        <!-- Formulaire -->
                        @if (empty($demande->description))
                            <form action="{{ route('demandes.update', $demande) }}" method="POST"
                                enctype="multipart/form-data">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label">@lang('trans.description')</label>
                                    <textarea name="description" class="form-control summernote" rows="3"></textarea>
                                </div>
                                <button type="submit" class="btn btn-success float-right">@lang('trans.send')</button>
                            </form>
                        @else
                            {!! $demande->description !!}
                        @endif

                    </div>
                </div>
            </div>
        </div>
        <!-- Button to Open Modal -->
        <div class="row">
            <div class="col-md-12 text-center">
                <button type="button" class="btn btn-success btn-lg" data-toggle="modal" data-target="#checklistModal">
                    <i class="fas fa-check-double"></i> @lang('trans.checklist')
                </button>
            </div>
        </div>
        <div class="row">
            <div class="col-md-12">
            </div>
        </div>
    </div>
    {{-- Modale des anomalies, ouverte depuis le bandeau de synthèse. --}}
    @if ($demande->has_issues)
        @include('dir.demandeLicences.modals.issues', ['demande' => $demande])
    @endif

    {{-- Fenêtre d'imputation, ouverte par l'action du bandeau. --}}
    @include('imputations.modal')

    <!-- Single Decision Modal -->
    <div class="modal fade" id="decisionModal" tabindex="-1" aria-labelledby="decisionModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="decisionModalLabel"></h5>
                    <button type="button" class="btn-close" data-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="decisionForm" method="POST" action="{{ route('handle_approval') }}">
                        @csrf
                        <input type="hidden" name="action_type" id="modalActionType">
                        <input type="hidden" name="table" id="modalTable">
                        <input type="hidden" name="id" id="modalId">
                        <input type="hidden" name="demande_id" id="modalDemandeId">

                        <div class="form-group" id="reasonFieldGroup">
                            <label for="modalMotif">@lang('trans.rejection_reason_indication')</label>
                            <textarea name="motif" id="modalMotif" class="form-control" rows="3"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">@lang('trans.close')</button>
                    <button type="button" class="btn btn-primary" id="modalSubmitBtn"></button>
                </div>
            </div>
        </div>
    </div>
    <!-- Checklist : modale ANAC (sections, choix segmentés, progression) -->
    @php
        $checklistItems = isset($checklists)
            ? $checklists->flatten(1)->filter(fn ($item) => is_object($item) && isset($item->id))
            : collect();
        $checklistTotal = $checklistItems->count();
        $checklistAnswered = $reponses
            ? $reponses->filter(fn ($reponse) => !empty($reponse->etat))->count()
            : 0;
        $checklistPercent = $checklistTotal > 0 ? (int) round($checklistAnswered / $checklistTotal * 100) : 0;
    @endphp

    <div class="modal fade" id="checklistModal" tabindex="-1" role="dialog" aria-labelledby="checklistModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
            <div class="modal-content anac-modal checklist-modal">
                <div class="modal-header">
                    <div class="checklist-modal__heading">
                        <h5 class="modal-title" id="checklistModalLabel">
                            <i class="fas fa-clipboard-check" aria-hidden="true"></i>
                            @lang('trans.checklist')
                        </h5>
                        <p class="checklist-modal__subtitle">
                            {{ optional($demande->typeDemande)->nom_fr }} · {{ optional($demande->typeLicence)->fr }}
                            <span class="checklist-modal__code">#{{ $demande->code }}</span>
                        </p>
                    </div>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form action="{{ route('admin.checklists.update', $demande) }}" method="POST" id="checklistForm">
                    @csrf
                    @method('PUT')

                    <div class="modal-body">
                        {{-- Synthèse : progression mise à jour à chaque changement. --}}
                        <div class="checklist-summary">
                            <div class="checklist-summary__text">
                                <span class="checklist-summary__title">
                                    <i class="fas fa-list-check" aria-hidden="true"></i>
                                    {{ $checklistTotal }} exigence(s)
                                </span>
                                <span class="checklist-summary__hint">
                                    {{ $checklistAnswered }} renseignée(s)
                                </span>
                            </div>
                            <div class="checklist-summary__progress">
                                <div class="progress">
                                    <div class="progress-bar" id="checklistProgress" role="progressbar"
                                        style="width: {{ $checklistPercent }}%" aria-valuenow="{{ $checklistPercent }}"
                                        aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                                <span class="checklist-summary__percent" id="progressText">{{ $checklistPercent }}%</span>
                            </div>
                        </div>

                        @if ($checklistTotal > 0)
                            @foreach ($checklists as $section => $items)
                                @if ($items && count($items) > 0)
                                    <div class="checklist-section">
                                        <div class="checklist-section__header">
                                            <span class="checklist-section__icon">
                                                <i class="fas fa-folder-open" aria-hidden="true"></i>
                                            </span>
                                            <h6 class="checklist-section__title">{{ $section ?: 'Sans section' }}</h6>
                                            <span class="checklist-section__count">{{ count($items) }}</span>
                                        </div>

                                        <div class="checklist-section__items">
                                            @foreach ($items as $index => $checklist)
                                                @if ($checklist && is_object($checklist) && isset($checklist->id))
                                                    @php
                                                        $reponse = $reponses && $reponses->has($checklist->id)
                                                            ? $reponses->get($checklist->id)
                                                            : null;
                                                        $globalIndex = $loop->parent->index * 100 + $loop->index;
                                                    @endphp

                                                    <div class="checklist-item">
                                                        <div class="checklist-item__num">
                                                            {{ $checklist->numero ?? 'N/A' }}
                                                        </div>

                                                        <div class="checklist-item__content">
                                                            <p class="checklist-item__label">
                                                                @if (!empty($checklist->index))
                                                                    <span class="checklist-item__index">{{ $checklist->index }}</span>
                                                                @endif
                                                                {{ $checklist->libelle ?? 'Libelle non défini' }}
                                                            </p>

                                                            <input type="hidden"
                                                                name="reponses[{{ $globalIndex }}][checklist_id]"
                                                                value="{{ $checklist->id }}">

                                                            <div class="checklist-item__controls">
                                                                <div class="checklist-control">
                                                                    <span class="checklist-control__label">État</span>
                                                                    <div class="checklist-pills">
                                                                        <input class="checklist-pills__input etat-radio"
                                                                            type="radio"
                                                                            name="reponses[{{ $globalIndex }}][etat]"
                                                                            value="OUI"
                                                                            id="etat_oui_{{ $checklist->id }}"
                                                                            data-checklist-id="{{ $checklist->id }}"
                                                                            {{ $reponse && $reponse->etat == 'OUI' ? 'checked' : '' }}>
                                                                        <label class="checklist-pills__option checklist-pills__option--ok"
                                                                            for="etat_oui_{{ $checklist->id }}">OUI</label>

                                                                        <input class="checklist-pills__input etat-radio"
                                                                            type="radio"
                                                                            name="reponses[{{ $globalIndex }}][etat]"
                                                                            value="NON"
                                                                            id="etat_non_{{ $checklist->id }}"
                                                                            data-checklist-id="{{ $checklist->id }}"
                                                                            {{ $reponse && $reponse->etat == 'NON' ? 'checked' : '' }}>
                                                                        <label class="checklist-pills__option checklist-pills__option--ko"
                                                                            for="etat_non_{{ $checklist->id }}">NON</label>
                                                                    </div>
                                                                </div>

                                                                <div class="checklist-control">
                                                                    <span class="checklist-control__label">Mise en œuvre</span>
                                                                    <div class="checklist-pills">
                                                                        <input class="checklist-pills__input mise-radio"
                                                                            type="radio"
                                                                            name="reponses[{{ $globalIndex }}][mise_en_oeuvre]"
                                                                            value="S" id="me_s_{{ $checklist->id }}"
                                                                            data-checklist-id="{{ $checklist->id }}"
                                                                            {{ $reponse && $reponse->mise_en_oeuvre == 'S' ? 'checked' : '' }}>
                                                                        <label class="checklist-pills__option checklist-pills__option--info"
                                                                            for="me_s_{{ $checklist->id }}">S</label>

                                                                        <input class="checklist-pills__input mise-radio"
                                                                            type="radio"
                                                                            name="reponses[{{ $globalIndex }}][mise_en_oeuvre]"
                                                                            value="NS" id="me_ns_{{ $checklist->id }}"
                                                                            data-checklist-id="{{ $checklist->id }}"
                                                                            {{ $reponse && $reponse->mise_en_oeuvre == 'NS' ? 'checked' : '' }}>
                                                                        <label class="checklist-pills__option checklist-pills__option--warn"
                                                                            for="me_ns_{{ $checklist->id }}">NS</label>

                                                                        <input class="checklist-pills__input mise-radio"
                                                                            type="radio"
                                                                            name="reponses[{{ $globalIndex }}][mise_en_oeuvre]"
                                                                            value="S/O" id="me_so_{{ $checklist->id }}"
                                                                            data-checklist-id="{{ $checklist->id }}"
                                                                            {{ $reponse && $reponse->mise_en_oeuvre == 'S/O' ? 'checked' : '' }}>
                                                                        <label class="checklist-pills__option checklist-pills__option--muted"
                                                                            for="me_so_{{ $checklist->id }}">S/O</label>
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            <textarea class="form-control form-control-sm observation-text"
                                                                name="reponses[{{ $globalIndex }}][observations]"
                                                                rows="2" placeholder="Observations"
                                                                data-checklist-id="{{ $checklist->id }}">{{ $reponse->observations ?? '' }}</textarea>
                                                        </div>
                                                    </div>
                                                @else
                                                    <div class="alert alert-danger mb-0">
                                                        Erreur: Checklist invalide détectée
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        @else
                            <div class="anac-empty">
                                <i class="far fa-folder-open" aria-hidden="true"></i>
                                <p class="mb-1">Aucune checklist disponible pour cette demande</p>
                            </div>
                        @endif
                    </div>

                    <div class="modal-footer checklist-modal__footer">
                        <span class="checklist-modal__shortcut">
                            <i class="fas fa-keyboard" aria-hidden="true"></i> Ctrl + S
                        </span>
                        <button type="button" class="btn anac-btn anac-btn--ghost" data-dismiss="modal">
                            <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.close')
                        </button>
                        <button type="submit" class="btn anac-btn anac-btn--primary" id="saveChecklistBtn">
                            <i class="fas fa-save" aria-hidden="true"></i> @lang('trans.save')
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" role="dialog" aria-labelledby="deleteModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title" id="deleteModalLabel">
                        <i class="fas fa-exclamation-triangle"></i> @lang('trans.confirm_delete')
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>@lang('trans.delete_confirmation_message')</p>
                    <p class="text-danger"><strong>@lang('trans.delete_warning')</strong></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times"></i> @lang('trans.cancel')
                    </button>
                    <form id="deleteForm" method="POST" action="">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash"></i> @lang('trans.delete')
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('script')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/summernote/0.8.18/summernote-bs4.min.js"></script>
@endpush
@push('custom')
    <script>
        function openDeleteModal(table, itemId, demandeId) {
            // Set the form action URL based on the table and item
            let deleteUrl = '';

            switch (table) {
                case 'medical_examinations':
                    deleteUrl = `/medical-examinations/${itemId}`;
                    break;
                case 'licence_demandeurs':
                    deleteUrl = `/licence-demandeurs/${itemId}`;
                    break;
                case 'formation_demandeurs':
                    deleteUrl = `/formation-demandeurs/${itemId}`;
                    break;
                case 'qualification_demandeurs':
                    deleteUrl = `/qualification-demandeurs/${itemId}`;
                    break;
                case 'experience_demandeurs':
                    deleteUrl = `/experience-demandeurs/${itemId}`;
                    break;
                case 'competence_demandeurs':
                    deleteUrl = `/competence-demandeurs/${itemId}`;
                    break;
                case 'training_demandeurs':
                    deleteUrl = `/training-demandeurs/${itemId}`;
                    break;
                case 'interruption_demandeurs':
                    deleteUrl = `/interruption-demandeurs/${itemId}`;
                    break;
                case 'experience_maintenance_demandeurs':
                    deleteUrl = `/experience-maintenance-demandeurs/${itemId}`;
                    break;
                case 'employeur_demandeurs':
                    deleteUrl = `/employeur-demandeurs/${itemId}`;
                    break;
                case 'documents':
                    deleteUrl = `/documents/${itemId}`;
                    break;
            }

            // Set the form action
            document.getElementById('deleteForm').action = deleteUrl;

            // Add hidden input for demande_id if needed
            let existingInput = document.getElementById('delete_demande_id');
            if (!existingInput) {
                let input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'demande_id';
                input.value = demandeId;
                input.id = 'delete_demande_id';
                document.getElementById('deleteForm').appendChild(input);
            } else {
                existingInput.value = demandeId;
            }

            // Show the modal
            $('#deleteModal').modal('show');
        }
        // Fonction pour ouvrir la modale et définir les valeurs du formulaire
        function openDecisionModal(table, id, demande, action) {
            // Set modal values
            document.getElementById('modalTable').value = table;
            document.getElementById('modalId').value = id;
            document.getElementById('modalDemandeId').value = demande;
            document.getElementById('modalActionType').value = action;

            // Clear previous reason
            document.getElementById('modalMotif').value = '';

            // Configure modal based on action type
            if (action === 'approve') {
                document.getElementById('decisionModalLabel').textContent = '@lang('trans.confirm_approval')';
                document.getElementById('modalSubmitBtn').textContent = '@lang('trans.approve')';
                document.getElementById('modalSubmitBtn').className = 'btn btn-success';
                document.getElementById('reasonFieldGroup').style.display = 'none';
            } else {
                document.getElementById('decisionModalLabel').textContent = '@lang('trans.confirm_rejection')';
                document.getElementById('modalSubmitBtn').textContent = '@lang('trans.reject')';
                document.getElementById('modalSubmitBtn').className = 'btn btn-danger';
                document.getElementById('reasonFieldGroup').style.display = 'block';
            }

            // Set submit handler
            document.getElementById('modalSubmitBtn').onclick = function() {
                submitDecisionForm(action);
            };

            // Show modal
            new bootstrap.Modal(document.getElementById('decisionModal')).show();
        }

        function submitDecisionForm(action) {
            const form = document.getElementById('decisionForm');
            const motif = document.getElementById('modalMotif').value;

            if (action === 'reject' && !motif.trim()) {
                alert('@lang('trans.rejection_reason_required')');
                return;
            }

            if (confirm(action === 'approve' ?
                    '@lang('trans.confirm_approval_question')' :
                    '@lang('trans.confirm_rejection_question')')) {



                // Submit via AJAX
                fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            window.location.reload();
                        } else {
                            alert(data.message || '@lang('trans.error_occurred')');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('@lang('trans.request_failed')');
                    });
            }
        }
    </script>
    <script>
        $(document).ready(function() {
            $('.summernote').summernote({
                height: 200, // Set height of the editor
                placeholder: 'Enter your text...',

            });
        });
    </script>
    <script>
        $(document).ready(function() {
            // Add new piece
            $('#pieceForm').on('submit', function(e) {
                e.preventDefault();

                var formData = new FormData(this);

                $.ajax({
                    url: '{{ route('pieces.store') }}',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        location.reload();
                    },
                    error: function(xhr) {

                        console.log(xhr.responseText);
                    }
                });
            });

            // Edit piece - show form
            $('.edit-piece').on('click', function() {
                var pieceId = $(this).data('id');
                togglePieceEditForm(pieceId);
            });

            // Update piece
            $('[id^="updatePieceForm-"]').on('submit', function(e) {
                e.preventDefault();

                var form = $(this);
                var pieceId = form.find('input[name="piece_id"]').val();
                var formData = new FormData(this);

                $.ajax({
                    url: '{{ url('admin/pieces/update') }}/' + pieceId,
                    type: 'POST', // Using POST for PUT with _method
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        location.reload();
                    },
                    error: function(xhr) {

                        console.log(xhr.responseText);
                    }
                });
            });

            // Delete piece
            $('.delete-piece').on('click', function() {
                var pieceId = $(this).data('id');

                if (confirm('@lang('trans.confirm_delete')')) {
                    $.ajax({
                        url: '{{ url('admin/pieces/destroy') }}/' + pieceId,
                        type: 'DELETE',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            location.reload();
                        },
                        error: function(xhr) {

                            console.log(xhr.responseText);
                        }
                    });
                }
            });
        });

        function togglePieceEditForm(pieceId) {
            var formRow = $('#edit-form-piece-' + pieceId);

            // Hide all other edit forms
            $('[id^="edit-form-piece-"]').not(formRow).hide();

            // Toggle current form
            if (formRow.is(':visible')) {
                formRow.hide();
            } else {
                formRow.show();
            }
        }
    </script>
    <script>
        // Add this to your main JavaScript file or in a script tag
        $(document).ready(function() {
            // Auto-open modal if it was open before redirect
            @if (session('open_modal'))
                $('#checklistModal').modal('show');
            @endif

            // Handle AJAX form submission for auto-save
            $('#checklistForm').on('submit', function(e) {
                // Allow normal submission
                return true;
            });
        });
        $(document).ready(function() {
            // Auto-save functionality (optional)
            let autoSaveTimer;
            let isSaving = false;

            // Function to show saving indicator
            function showSavingIndicator() {
                if (!$('#savingIndicator').length) {
                    $('.modal-footer').prepend(
                        '<span id="savingIndicator" class="text-muted mr-3"><i class="fas fa-spinner fa-spin"></i> Sauvegarde automatique...</span>'
                    );
                }
            }

            function hideSavingIndicator() {
                $('#savingIndicator').remove();
            }

            // Auto-save on any change (optional - uncomment to enable)
            /*
            $('.etat-radio, .mise-radio, .observation-text').on('change', function() {
                clearTimeout(autoSaveTimer);
                autoSaveTimer = setTimeout(function() {
                    if (!isSaving) {
                        autoSaveForm();
                    }
                }, 2000);
            });
            
            function autoSaveForm() {
                isSaving = true;
                showSavingIndicator();
                
                var formData = $('#checklistForm').serialize();
                
                $.ajax({
                    url: $('#checklistForm').attr('action'),
                    type: 'POST',
                    data: formData + '&_method=PUT',
                    success: function(response) {
                        setTimeout(function() {
                            hideSavingIndicator();
                            isSaving = false;
                            // Optional: Show success toast
                            showToast('success', 'Checklist sauvegardée automatiquement');
                        }, 500);
                    },
                    error: function(xhr) {
                        hideSavingIndicator();
                        isSaving = false;
                        console.error('Auto-save error:', xhr);
                        showToast('error', 'Erreur lors de la sauvegarde automatique');
                    }
                });
            }
            */

            // Show toast notification
            function showToast(type, message) {
                // You can implement toast notification here
                // Example using Bootstrap toast or sweet alert
                if (type === 'success') {
                    toastr.success(message);
                } else {
                    toastr.error(message);
                }
            }

            // Progress calculation (optional)
            function calculateProgress() {
                let totalItems = $('.etat-radio').length / 2; // Each item has OUI and NON radios
                let answeredItems = 0;

                $('.checklist-item').each(function() {
                    if ($(this).find('.etat-radio:checked').length > 0) {
                        answeredItems++;
                    }
                });

                let progress = totalItems > 0 ? (answeredItems / totalItems) * 100 : 0;
                return Math.round(progress);
            }

            // Update progress bar (optional - add to modal if needed)
            function updateProgress() {
                let progress = calculateProgress();
                if ($('#checklistProgress').length) {
                    $('#checklistProgress').css('width', progress + '%').attr('aria-valuenow', progress);
                    $('#progressText').text(progress + '%');
                }
            }

            // Form validation before submit
            $('#checklistForm').on('submit', function(e) {
                // Optional: Add validation logic here
                let confirmSave = confirm('Êtes-vous sûr de vouloir enregistrer la checklist ?');
                if (!confirmSave) {
                    e.preventDefault();
                    return false;
                }

                // Show loading state on button
                $('#saveChecklistBtn').html('<i class="fas fa-spinner fa-spin"></i> Enregistrement...')
                    .prop('disabled', true);

                return true;
            });

            // Handle modal close confirmation if there are unsaved changes
            let formChanged = false;

            $('.etat-radio, .mise-radio, .observation-text').on('change', function() {
                formChanged = true;
                updateProgress();
            });

            $('#checklistModal').on('hide.bs.modal', function(e) {
                if (formChanged) {
                    let confirmClose = confirm(
                        'Vous avez des modifications non enregistrées. Voulez-vous vraiment fermer ?');
                    if (!confirmClose) {
                        e.preventDefault();
                        return false;
                    }
                }
                return true;
            });

            $('#checklistModal').on('shown.bs.modal', function() {
                formChanged = false;
                updateProgress();
            });

            // Initialize tooltips if needed
            $('[data-toggle="tooltip"]').tooltip();

            // Optional: Add keyboard shortcuts
            $(document).keydown(function(e) {
                // Ctrl + S to save
                if ((e.ctrlKey || e.metaKey) && e.keyCode == 83) {
                    e.preventDefault();
                    $('#checklistForm').submit();
                    return false;
                }
            });

            // Log console message for debugging
            // Progression initiale calculée depuis les réponses enregistrées.
            updateProgress();

            console.log('Checklist modal initialized');
        });
    </script>
@endpush
