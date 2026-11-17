@extends('evaluateur.layouts.app')

@section('title')
    @lang('trans.visites_imputees')
@endsection

@section('contentheader')
    @lang('trans.visites_imputees')
@endsection

@section('contentheaderactive')
    @lang('trans.visites_imputees')
@endsection

@section('content')
    <div class="container-fluid">
        <div class="card">
            {{-- Titre retiré : l'en-tête de page porte déjà le libellé, la barre de recherche
                 et les filtres restent à gauche. --}}
            <x-anac-card-header :count="$demandes->total()">
                <x-slot name="search">
                    <x-anac-list-toolbar :action="route('evaluateur.demandes.index')" :q="$recherche" param="search"
                        :placeholder="__('trans.recherche_nom_licence')" :per-page="$perPage"
                        :active-filter-count="$activeFilterCount" filter-target="demandesFiltersModal"
                        :reset-url="route('evaluateur.demandes.index')" />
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
                                            —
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
                                        @if (optional($demande->etatDemande)->evaluateur_valider)
                                            <span class="badge badge--success">@lang('trans.validated')</span>
                                        @else
                                            <span class="badge badge--warning">@lang('trans.a_traiter')</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="anac-actions justify-content-end">
                                            <a href="{{ route('evaluateur.demandes.show', $demande) }}"
                                                class="btn anac-action anac-action--blue anac-action--hint"
                                                aria-label="@lang('trans.action_hint_view_visite')">
                                                <i class="fas fa-eye" aria-hidden="true"></i>
                                                <span>@lang('trans.action_hint_view_visite')</span>
                                            </a>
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
                                                    : __('trans.aucune_visite_imputee') }}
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

    <x-anac-filter-modal id="demandesFiltersModal" :action="route('evaluateur.demandes.index')" :q="$recherche"
        param="search" :per-page="$perPage" :per-page-options="$perPageOptions"
        :reset-url="route('evaluateur.demandes.index')">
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

        <p class="text-muted small mb-1">@lang('trans.filtre_periode_imputation')</p>
        <div class="form-row">
            <div class="form-group col-md-6">
                <label for="filter_demande_du">@lang('trans.date_debut')</label>
                <input type="date" name="du" id="filter_demande_du" class="form-control"
                    value="{{ request('du') }}">
            </div>
            <div class="form-group col-md-6">
                <label for="filter_demande_au">@lang('trans.date_fin')</label>
                <input type="date" name="au" id="filter_demande_au" class="form-control"
                    value="{{ request('au') }}">
            </div>
        </div>
    </x-anac-filter-modal>
@endsection
