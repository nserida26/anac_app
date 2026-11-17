@extends('sec.layouts.app')

@section('title')
    @lang('trans.visites_imputees_sma')
@endsection

@section('contentheader')
    @lang('trans.visites_imputees_sma')
@endsection

@section('contentheaderactive')
    @lang('trans.visites_imputees_sma')
@endsection

@section('content')
    <div class="container-fluid">
        <div class="card">
            <x-anac-card-header :count="$demandes->total()">
                <x-slot name="search">
                    <x-anac-list-toolbar :action="route('sma.visites-annotees')" :q="$recherche" param="search"
                        :placeholder="__('trans.recherche_nom_licence')" :per-page="$perPage"
                        :active-filter-count="$activeFilterCount" filter-target="visitesAnnoteesFiltersModal"
                        :reset-url="route('sma.visites-annotees')" />
                </x-slot>
            </x-anac-card-header>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table anac-table anac-table--dir">
                        <thead>
                            <tr>
                                <th scope="col">@lang('trans.demande')</th>
                                <th scope="col">@lang('trans.titulaire')</th>
                                <th scope="col">@lang('trans.licence')</th>
                                <th scope="col">@lang('trans.annottee_par')</th>
                                <th scope="col">@lang('trans.derniere_visite')</th>
                                <th scope="col">CEMPA/MEA</th>
                                <th scope="col">@lang('trans.status')</th>
                                <th scope="col" class="text-right">@lang('trans.actions')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($demandes as $demande)
                                @php $imputation = $demande->imputationActive; @endphp
                                <tr>
                                    <td data-label="@lang('trans.demande')">
                                        <span class="anac-code">{{ $demande->code }}</span><br>
                                        <small class="text-muted">{{ optional($demande->typeDemande)->nom_fr }}</small>
                                    </td>
                                    <td data-label="@lang('trans.titulaire')">
                                        {{ optional($demande->demandeur)->np ?? '—' }}
                                    </td>
                                    <td data-label="@lang('trans.licence')">
                                        {{ optional(optional($demande->demandeur)->licence)->numero_licence ?? '—' }}
                                    </td>
                                    <td data-label="@lang('trans.annottee_par')">
                                        @if ($imputation)
                                            {{ strtoupper($imputation->role_auteur) }}
                                            <br><small class="text-muted">{{ $imputation->created_at->format('d/m/Y') }}</small>
                                            @if ($imputation->commentaire)
                                                <br><small class="text-muted"><i class="fas fa-comment" aria-hidden="true"></i>
                                                    {{ $imputation->commentaire }}</small>
                                            @endif
                                        @else
                                            {{-- Ancien circuit : seul `pel_annoter` en garde la trace. --}}
                                            <span class="badge badge--info">@lang('trans.annotee_par_pel')</span>
                                        @endif
                                    </td>
                                    <td data-label="@lang('trans.derniere_visite')">
                                        {{ optional($demande->medicalExaminations->sortByDesc('date_examen')->first())->date_examen ?? '—' }}
                                    </td>
                                    <td data-label="CEMPA/MEA">
                                        @if (optional($demande->demandeur)->rapports_count)
                                            <span class="badge badge--info">{{ $demande->demandeur->rapports_count }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td data-label="@lang('trans.status')">
                                        @if (optional($demande->etatDemande)->sm_valider)
                                            <span class="badge badge--success">@lang('trans.validated')</span>
                                        @else
                                            <span class="badge badge--warning">@lang('trans.a_traiter')</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="anac-actions justify-content-end">
                                            <a href="{{ route('sma.show', $demande->id) }}"
                                                class="btn anac-action anac-action--blue anac-action--hint"
                                                aria-label="@lang('trans.action_hint_view_visite')">
                                                <i class="fas fa-eye" aria-hidden="true"></i>
                                                <span>@lang('trans.action_hint_view_visite')</span>
                                            </a>
                                            {{-- Annotation vers un évaluateur : la SMA n'a que ce choix (ImputationDemandeService). --}}
                                            @include('imputations.bouton', ['demande' => $demande])
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8">
                                        <div class="anac-empty">
                                            <i class="far fa-folder-open" aria-hidden="true"></i>
                                            <p class="mb-0">
                                                {{ $activeFilterCount > 0
                                                    ? __('trans.no_results')
                                                    : __('trans.aucune_visite_annottee_sma') }}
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

    <x-anac-filter-modal id="visitesAnnoteesFiltersModal" :action="route('sma.visites-annotees')" :q="$recherche"
        param="search" :per-page="$perPage" :per-page-options="$perPageOptions"
        :reset-url="route('sma.visites-annotees')">
        <div class="form-group">
            <label for="filter_visite_statut">@lang('trans.filtre_statut_traitement')</label>
            <select name="statut" id="filter_visite_statut" class="custom-select">
                <option value="">@lang('trans.all')</option>
                <option value="a_traiter" {{ request('statut') === 'a_traiter' ? 'selected' : '' }}>
                    @lang('trans.a_traiter')
                </option>
                <option value="validee" {{ request('statut') === 'validee' ? 'selected' : '' }}>
                    @lang('trans.validated')
                </option>
            </select>
        </div>

        <p class="text-muted small mb-1">@lang('trans.filtre_periode_imputation')</p>
        <div class="form-row">
            <div class="form-group col-md-6">
                <label for="filter_visite_du">@lang('trans.date_debut')</label>
                <input type="date" name="du" id="filter_visite_du" class="form-control"
                    value="{{ request('du') }}">
            </div>
            <div class="form-group col-md-6">
                <label for="filter_visite_au">@lang('trans.date_fin')</label>
                <input type="date" name="au" id="filter_visite_au" class="form-control"
                    value="{{ request('au') }}">
            </div>
        </div>
    </x-anac-filter-modal>

    @include('imputations.modal')
@endsection
