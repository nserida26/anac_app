@extends('evaluateur.layouts.app')

@section('title')
    {{ $demande->code }}
@endsection

@section('contentheader')
    @lang('trans.demande') {{ $demande->code }} – {{ optional($demande->demandeur)->np }}
@endsection

@section('contentheaderlink')
    <a href="{{ route('evaluateur.demandes.index') }}">@lang('trans.visites_imputees')</a>
@endsection

@section('contentheaderactive')
    {{ $demande->code }}
@endsection

@section('content')
    <div class="container-fluid">
        @php
            $demandeur = $demande->demandeur;
            $validee = (bool) optional($demande->etatDemande)->evaluateur_valider;
            $compagnie = optional(optional($demandeur)->compagnie)->nom_entreprise;
            $typeDemande = LaravelLocalization::getCurrentLocale() == 'fr'
                ? optional($demande->typeDemande)->nom_fr
                : optional($demande->typeDemande)->nom_en;
            $typeLicence = LaravelLocalization::getCurrentLocale() == 'fr'
                ? optional($demande->typeLicence)->fr
                : optional($demande->typeLicence)->en;
        @endphp

        {{-- En-tête de synthèse : même hiérarchie que la fiche d'une demande de licence
             (code, titulaire, employeur, type de demande et de licence). --}}
        <div class="card">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center">
                <div>
                    <div class="d-flex align-items-center mb-1">
                        <span class="anac-code h5 mb-0 mr-2">{{ $demande->code }}</span>
                        @if ($validee)
                            <span class="badge badge--success">@lang('trans.validated')</span>
                        @else
                            <span class="badge badge--warning">@lang('trans.a_traiter')</span>
                        @endif
                    </div>
                    <h5 class="mb-1">{{ optional($demandeur)->np ?? '—' }}</h5>
                    <p class="text-muted small mb-0">
                        @if ($compagnie)
                            <i class="fas fa-building" aria-hidden="true"></i> {{ $compagnie }}
                        @else
                            <i class="fas fa-user" aria-hidden="true"></i> @lang('trans.prive')
                        @endif
                        <span class="mx-1">·</span>{{ $typeDemande }}
                        @if ($typeLicence)
                            <span class="mx-1">·</span>{{ $typeLicence }}
                        @endif
                    </p>
                </div>

                <a href="{{ route('evaluateur.demandes.index') }}" class="btn btn-sm btn-outline-secondary mt-2 mt-md-0">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i> @lang('trans.visites_imputees')
                </a>
            </div>
        </div>

        {{-- Titulaire : même présentation que la fiche de demande de licence (détails + photo). --}}
        <div class="card">
            <x-anac-card-header icon="fas fa-user" :title="__('trans.titulaire')" />
            <div class="card-body">
                <div class="row">
                    <div class="col-lg-8">
                        <div class="anac-detail-list">
                            <div class="anac-detail-row">
                                <span class="anac-detail-label"><i class="fas fa-user" aria-hidden="true"></i> @lang('trans.fl_name')</span>
                                <span class="anac-detail-value">{{ optional($demandeur)->np ?? '—' }}</span>
                            </div>
                            <div class="anac-detail-row">
                                <span class="anac-detail-label"><i class="fas fa-calendar-day" aria-hidden="true"></i> @lang('trans.dob')</span>
                                <span class="anac-detail-value">{{ optional($demandeur)->date_naissance ?? '—' }}</span>
                            </div>
                            <div class="anac-detail-row">
                                <span class="anac-detail-label"><i class="fas fa-map-marker-alt" aria-hidden="true"></i> @lang('trans.lieu_naissance')</span>
                                <span class="anac-detail-value">{{ optional($demandeur)->lieu_naissance ?? '—' }}</span>
                            </div>
                            <div class="anac-detail-row">
                                <span class="anac-detail-label"><i class="fas fa-home" aria-hidden="true"></i> @lang('trans.address')</span>
                                <span class="anac-detail-value">{{ optional($demandeur)->adresse ?? '—' }}</span>
                            </div>
                            <div class="anac-detail-row">
                                <span class="anac-detail-label"><i class="fas fa-building" aria-hidden="true"></i> @lang('trans.compagny')</span>
                                <span class="anac-detail-value">
                                    @if ($compagnie)
                                        <span class="badge badge--success">{{ $compagnie }}</span>
                                        <small class="text-muted d-block">{{ optional(optional($demandeur)->compagnie)->adresse }}</small>
                                    @else
                                        <span class="badge badge--neutral">@lang('trans.prive')</span>
                                    @endif
                                </span>
                            </div>
                            <div class="anac-detail-row">
                                <span class="anac-detail-label"><i class="fas fa-id-card" aria-hidden="true"></i> @lang('trans.licence')</span>
                                <span class="anac-detail-value">
                                    @forelse (optional($demandeur)->licences ?? [] as $licence)
                                        <div>{{ $licence->type_licence }} — {{ $licence->numero_licence }}
                                            <small class="text-muted">(@lang('trans.jusqu_au')
                                                {{ optional($licence->date_expiration)->format('d/m/Y') }})</small>
                                        </div>
                                    @empty
                                        —
                                    @endforelse
                                </span>
                            </div>
                            <div class="anac-detail-row">
                                <span class="anac-detail-label"><i class="fas fa-envelope" aria-hidden="true"></i> @lang('trans.contacts')</span>
                                <span class="anac-detail-value">{{ optional(optional($demandeur)->user)->email ?? '—' }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4 text-center mt-3 mt-lg-0">
                        <img src="{{ asset('uploads/' . (optional($demandeur)->photo ?? 'default.png')) }}"
                            alt="{{ optional($demandeur)->np }}" class="img-fluid rounded-circle"
                            style="width: 150px; height: 150px; object-fit: cover;">
                        @if (optional($demandeur)->signature)
                            <div class="mt-3">
                                <small class="text-muted d-block mb-1">@lang('trans.signature')</small>
                                <img src="{{ asset('uploads/' . $demandeur->signature) }}"
                                    alt="@lang('trans.signature')" class="img-thumbnail" width="120">
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Visite(s) jointe(s) à la demande --}}
        <div class="card">
            <x-anac-card-header icon="fas fa-file-medical" :title="__('trans.visite_de_la_demande')"
                :count="$demande->medicalExaminations->count()" />
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table anac-table">
                        <thead>
                            <tr>
                                <th scope="col">@lang('trans.exam_date')</th>
                                <th scope="col">@lang('trans.validity')</th>
                                <th scope="col">@lang('trans.medical_center')</th>
                                <th scope="col">@lang('trans.proof')</th>
                                <th scope="col" class="text-right">@lang('trans.actions')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($demande->medicalExaminations as $visite)
                                <tr>
                                    <td data-label="@lang('trans.exam_date')">{{ $visite->date_examen }}</td>
                                    <td data-label="@lang('trans.validity')">{{ $visite->validite }} @lang('trans.mois')</td>
                                    <td data-label="@lang('trans.medical_center')">
                                        {{ optional($visite->centreMedical)->libelle ?? '—' }}
                                    </td>
                                    <td data-label="@lang('trans.proof')">
                                        @if ($visite->document)
                                            <a href="{{ asset('uploads/' . $visite->document) }}" target="_blank"
                                                class="btn anac-action anac-action--blue anac-action--hint"
                                                aria-label="@lang('trans.action_hint_rapport')">
                                                <i class="fas fa-file-pdf" aria-hidden="true"></i>
                                                <span>@lang('trans.action_hint_rapport')</span>
                                            </a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>
                                        <div class="anac-actions justify-content-end">
                                            @if (!$visite->valider_evaluateur)
                                                <form
                                                    action="{{ route('evaluateur.valider', ['table' => 'medical_examinations', 'id' => $visite->id]) }}"
                                                    method="POST" class="d-inline"
                                                    onsubmit="return confirm(@json(__('trans.confirmer_validation_visite')))">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit"
                                                        class="btn anac-action anac-action--green anac-action--hint"
                                                        aria-label="@lang('trans.validate')">
                                                        <i class="fas fa-check" aria-hidden="true"></i>
                                                        <span>@lang('trans.validate')</span>
                                                    </button>
                                                </form>
                                            @else
                                                <span class="badge badge--success">@lang('trans.validated')</span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <div class="anac-empty">
                                            <i class="far fa-folder-open" aria-hidden="true"></i>
                                            <p class="mb-0">@lang('trans.aucune_visite')</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @include('evaluateur.partials.rapports-croises', ['rapports' => $rapports])

        {{-- Historique en dernier, après les données médicales. --}}
        @include('imputations.historique', ['demande' => $demande])
    </div>
@endsection
