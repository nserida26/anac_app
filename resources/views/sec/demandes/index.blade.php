@extends('sec.layouts.app')

@php
    // Une seule vue pour les deux services : seuls les libellés, la colonne métier
    // (examens pour la SMA, formations pour la SLA) et les actions changent.
    $estSma = $espace === 'sma';
    $libelleColonne = $estSma ? 'trans.exams' : 'trans.training';
    $routeShow = $estSma ? 'sma.show' : 'sla.show';
    $actionValidation = $estSma ? 'sm_valider' : 'sl_valider';
@endphp

@section('title')
    @lang('trans.demandes')
@endsection

@section('contentheader')
    @lang('trans.demandes')
@endsection

@section('contentheaderactive')
    @lang('trans.demandes')
@endsection

@section('content')
    <div class="container-fluid">
        <div class="card">
            <x-anac-card-header :count="$demandes->total()">
                <x-slot name="search">
                    <x-anac-list-toolbar :action="route($espace . '.demandes')" :q="$recherche" param="search"
                        :per-page="$perPage" :active-filter-count="$activeFilterCount"
                        :placeholder="__('trans.recherche_demande_placeholder')"
                        filter-target="demandesSecFiltersModal"
                        :parametres="[
                            'statut' => request('statut'),
                            'type' => request('type'),
                            'du' => request('du'),
                            'au' => request('au'),
                        ]"
                        :reset-url="route($espace . '.demandes')" />
                </x-slot>
            </x-anac-card-header>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table anac-table">
                        <thead>
                            <tr>
                                <th scope="col">@lang('trans.id')</th>
                                <th scope="col">@lang('trans.applicant')</th>
                                <th scope="col">@lang('trans.type_application')</th>
                                <th scope="col">@lang('trans.type_license')</th>
                                <th scope="col">@lang('trans.status')</th>
                                <th scope="col">{{ __($libelleColonne) }}</th>
                                <th scope="col">@lang('trans.date')</th>
                                <th scope="col" class="text-right">@lang('trans.actions')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($demandes as $demande)
                                @php
                                    $etat = $demande->etatDemande;
                                    $validee = (bool) optional($etat)->{$estSma ? 'sm_valider' : 'sl_valider'};
                                    $badgeMetier = $estSma
                                        ? optional($demande->demandeur)->examens?->isNotEmpty()
                                        : optional($demande->demandeur)->formations?->isNotEmpty();
                                @endphp
                                <tr>
                                    <td data-label="@lang('trans.id')">
                                        <span class="anac-code">{{ $demande->code }}</span>
                                    </td>
                                    <td data-label="@lang('trans.applicant')">
                                        {{ optional($demande->demandeur)->np ?? '—' }}
                                        <br><small class="text-muted">{{ optional(optional($demande->demandeur)->licence)->numero_licence }}</small>
                                    </td>
                                    <td data-label="@lang('trans.type_application')">
                                        {{ LaravelLocalization::getCurrentLocale() === 'fr'
                                            ? optional($demande->typeDemande)->nom_fr
                                            : optional($demande->typeDemande)->nom_en }}
                                    </td>
                                    <td data-label="@lang('trans.type_license')">{{ optional($demande->typeLicence)->nom ?? '—' }}</td>
                                    <td data-label="@lang('trans.status')">
                                        @if ($validee)
                                            <span class="badge badge--success">@lang('trans.validated')</span>
                                        @else
                                            <span class="badge badge--warning">@lang('trans.a_traiter')</span>
                                        @endif
                                    </td>
                                    <td data-label="{{ __($libelleColonne) }}">
                                        @if ($badgeMetier)
                                            <span class="badge badge--success">@lang('trans.yes')</span>
                                        @else
                                            <span class="badge badge--danger">@lang('trans.no')</span>
                                        @endif
                                    </td>
                                    <td data-label="@lang('trans.date')">
                                        {{ $demande->date ? \Carbon\Carbon::parse($demande->date)->format('d/m/Y') : '—' }}
                                    </td>
                                    <td>
                                        <div class="anac-actions justify-content-end">
                                            @if (optional($etat)->demandeur_cree_demande)
                                                <a href="{{ route($routeShow, $demande->id) }}"
                                                    class="btn anac-action anac-action--blue anac-action--hint"
                                                    aria-label="@lang('trans.view')">
                                                    <i class="fas fa-eye" aria-hidden="true"></i>
                                                    <span>@lang('trans.view')</span>
                                                </a>
                                            @endif

                                            @if (! $validee && optional($etat)->pel_annoter && ($estSma
                                                ? $demande->valideurMedical() === 'sma'
                                                : true))
                                                <form action="{{ route('update-state-licence', $demande->id) }}"
                                                    method="POST" class="d-inline"
                                                    onsubmit="return confirm(@json($estSma
                                                        ? __('trans.confirmer_validation_sma')
                                                        : __('trans.confirmer_validation_sla')))">
                                                    @csrf
                                                    <input type="hidden" name="action" value="{{ $actionValidation }}">
                                                    <input type="hidden" name="is_approved" value="1">
                                                    <button type="submit"
                                                        class="btn anac-action anac-action--green anac-action--hint"
                                                        aria-label="@lang('trans.validate')">
                                                        <i class="fas fa-check-circle" aria-hidden="true"></i>
                                                        <span>@lang('trans.validate')</span>
                                                    </button>
                                                </form>
                                            @endif

                                            @if ($estSma)
                                                {{-- Annotation de la visite (SMA → évaluateur uniquement). --}}
                                                @include('imputations.bouton', ['demande' => $demande])
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8">
                                        <div class="anac-empty">
                                            <i class="far fa-folder-open" aria-hidden="true"></i>
                                            <p class="mb-0">
                                                {{ $activeFilterCount > 0 ? __('trans.no_results') : __('trans.aucune_demande') }}
                                            </p>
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

    <x-anac-filter-modal id="demandesSecFiltersModal" :action="route($espace . '.demandes')" :q="$recherche"
        param="search" :per-page="$perPage" :per-page-options="$perPageOptions"
        :reset-url="route($espace . '.demandes')">
        <div class="form-group">
            <label for="filter_demande_statut">@lang('trans.filtre_statut_traitement')</label>
            <select name="statut" id="filter_demande_statut" class="custom-select">
                <option value="">@lang('trans.all')</option>
                <option value="a_traiter" {{ request('statut') === 'a_traiter' ? 'selected' : '' }}>
                    @lang('trans.a_traiter')
                </option>
                <option value="validee" {{ request('statut') === 'validee' ? 'selected' : '' }}>
                    @lang('trans.validated')
                </option>
            </select>
        </div>

        @if ($typesDemande->count() > 1)
            <div class="form-group">
                <label for="filter_demande_type">@lang('trans.filtre_type_demande')</label>
                <select name="type" id="filter_demande_type" class="custom-select">
                    <option value="">@lang('trans.all')</option>
                    @foreach ($typesDemande as $identifiant => $libelle)
                        <option value="{{ $identifiant }}" {{ (string) request('type') === (string) $identifiant ? 'selected' : '' }}>
                            {{ $libelle }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        <p class="text-muted small mb-1">@lang('trans.demande_deposee_le')</p>
        <div class="form-row mb-0">
            <div class="form-group col-md-6 mb-0">
                <label for="filter_demande_du">@lang('trans.date_debut')</label>
                <input type="date" name="du" id="filter_demande_du" class="form-control" value="{{ request('du') }}">
            </div>
            <div class="form-group col-md-6 mb-0">
                <label for="filter_demande_au">@lang('trans.date_fin')</label>
                <input type="date" name="au" id="filter_demande_au" class="form-control" value="{{ request('au') }}">
            </div>
        </div>
    </x-anac-filter-modal>

    @if ($estSma)
        @include('imputations.modal')
    @endif
@endsection
