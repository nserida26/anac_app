@extends($layout)

@section('title')
    @lang('trans.registre_titulaires')
@endsection

@section('contentheader')
    @lang('trans.registre_titulaires')
@endsection

@section('contentheaderactive')
    @lang('trans.registre_titulaires')
@endsection

@php
    // Lien de tri : inverse le sens si la colonne est déjà triée.
    $lienTri = function (string $colonne) {
        $sens = request('tri', 'echeance') === $colonne && request('sens', 'asc') === 'asc' ? 'desc' : 'asc';
        return request()->fullUrlWithQuery(['tri' => $colonne, 'sens' => $sens, 'page' => null]);
    };
    $icone = fn (string $colonne) => request('tri', 'echeance') === $colonne
        ? (request('sens', 'asc') === 'asc' ? 'fa-sort-up' : 'fa-sort-down') : 'fa-sort text-muted';
    $couleurs = ['valide' => 'success', 'bientot' => 'warning', 'expiree' => 'danger'];
    $nbFiltres = collect([
        'validite', 'type_licence', 'lieu',
        'echeance_du', 'echeance_au', 'visite_du', 'visite_au',
    ])->filter(fn ($parametre) => request()->filled($parametre))->count();
@endphp

@section('content')
    <div class="container-fluid">
        <div class="card">
            {{-- Titre retiré : l'en-tête de page porte déjà le libellé, la barre de recherche
                 et les filtres restent à gauche. --}}
            <x-anac-card-header :count="$lignes->total()">
                <x-slot name="search">
                    <x-anac-list-toolbar :action="url()->current()" :q="request('search')" param="search"
                        :placeholder="__('trans.recherche_nom_licence')" :per-page="$perPage"
                        :active-filter-count="$nbFiltres" filter-target="registreFiltersModal"
                        :parametres="[
                            'tri' => request('tri'), 'sens' => request('sens'),
                            'validite' => request('validite'), 'type_licence' => request('type_licence'),
                            'lieu' => request('lieu'),
                            'echeance_du' => request('echeance_du'), 'echeance_au' => request('echeance_au'),
                            'visite_du' => request('visite_du'), 'visite_au' => request('visite_au'),
                        ]"
                        :reset-url="url()->current()" />
                </x-slot>
            </x-anac-card-header>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table anac-table">
                        <thead>
                            <tr>
                                <th scope="col">
                                    <a href="{{ $lienTri('np') }}">@lang('trans.titulaire')
                                        <i class="fas {{ $icone('np') }}" aria-hidden="true"></i></a>
                                </th>
                                <th scope="col">@lang('trans.licence')</th>
                                <th scope="col">
                                    <a href="{{ $lienTri('date_examen') }}">@lang('trans.derniere_visite')
                                        <i class="fas {{ $icone('date_examen') }}" aria-hidden="true"></i></a>
                                </th>
                                <th scope="col">
                                    <a href="{{ $lienTri('echeance') }}">@lang('trans.echeance')
                                        <i class="fas {{ $icone('echeance') }}" aria-hidden="true"></i></a>
                                </th>
                                <th scope="col">@lang('trans.validity')</th>
                                <th scope="col">@lang('trans.centre_ou_examinateur')</th>
                                <th scope="col">@lang('trans.evaluateur_ayant_valide')</th>
                                <th scope="col" class="text-right"><span class="sr-only">@lang('trans.actions')</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($lignes as $ligne)
                                @php $statut = $registre->statut($ligne->echeance); @endphp
                                <tr>
                                    <td data-label="@lang('trans.titulaire')">{{ $ligne->np }}</td>
                                    <td data-label="@lang('trans.licence')">{{ $ligne->numero_licence ?? '—' }}</td>
                                    <td data-label="@lang('trans.derniere_visite')">
                                        {{ \Carbon\Carbon::parse($ligne->date_examen)->format('d/m/Y') }}
                                    </td>
                                    <td data-label="@lang('trans.echeance')">
                                        {{ $ligne->echeance ? \Carbon\Carbon::parse($ligne->echeance)->format('d/m/Y') : '—' }}
                                        @if ($ligne->validite > \App\Services\RegistreTitulairesService::VALIDITE_MAX_MOIS)
                                            <br><span class="badge badge--neutral"
                                                title="{{ $ligne->validite }} @lang('trans.mois')">@lang('trans.a_verifier')</span>
                                        @endif
                                    </td>
                                    <td data-label="@lang('trans.validity')">
                                        <span class="badge badge--{{ $couleurs[$statut] }}">@lang('trans.validite_' . $statut)</span>
                                    </td>
                                    <td data-label="@lang('trans.centre_ou_examinateur')">
                                        <span class="badge badge--neutral">@lang('trans.nature_' . $ligne->nature)</span>
                                        {{ $ligne->lieu ?: '—' }}
                                    </td>
                                    <td data-label="@lang('trans.evaluateur_ayant_valide')">
                                        {{ $ligne->evaluateur ?? __('trans.non_validee') }}
                                    </td>
                                    <td>
                                        <div class="anac-actions justify-content-end">
                                            <button type="button" class="btn anac-action anac-action--blue anac-action--hint"
                                                data-toggle="modal" data-target="#titulaireInfos-{{ $ligne->demandeur_id }}"
                                                aria-label="@lang('trans.infos_titulaire')">
                                                <i class="fas fa-info-circle" aria-hidden="true"></i>
                                                <span>@lang('trans.infos_titulaire')</span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8">
                                        <div class="anac-empty">
                                            <i class="far fa-folder-open" aria-hidden="true"></i>
                                            <p class="mb-0">
                                                {{ $nbFiltres > 0 || request()->filled('search')
                                                    ? __('trans.no_results')
                                                    : __('trans.aucun_titulaire') }}
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Fiches hors du tableau : un <div> dans un <tbody> est du HTML invalide et le
                     navigateur en extrait le contenu (table des licences rendue dans la page). --}}
                @foreach ($lignes as $ligne)
                    @include('evaluateur.registre.partials.infos-modal', [
                        'ligne' => $ligne,
                        'licences' => $licencesParTitulaire->get($ligne->demandeur_id, collect()),
                        'registre' => $registre,
                    ])
                @endforeach
            </div>

            @if ($lignes->hasPages())
                <div class="card-footer anac-pagination-bar">
                    {{ $lignes->links() }}
                </div>
            @endif
        </div>
    </div>

    <x-anac-filter-modal id="registreFiltersModal" :action="url()->current()" :q="request('search')" param="search"
        :per-page="$perPage" :per-page-options="$perPageOptions" :reset-url="url()->current()">
        <input type="hidden" name="tri" value="{{ request('tri') }}">
        <input type="hidden" name="sens" value="{{ request('sens') }}">

        <div class="form-group">
            <label for="filter_registre_validite">@lang('trans.validity')</label>
            <select name="validite" id="filter_registre_validite" class="custom-select">
                <option value="">@lang('trans.toutes_validites')</option>
                @foreach (\App\Services\RegistreTitulairesService::FILTRES_VALIDITE as $filtre)
                    <option value="{{ $filtre }}" {{ request('validite') === $filtre ? 'selected' : '' }}>
                        @lang('trans.validite_' . $filtre)
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="filter_registre_type_licence">@lang('trans.type_licence')</label>
            <select name="type_licence" id="filter_registre_type_licence" class="custom-select">
                <option value="">@lang('trans.all')</option>
                @foreach ($typesLicence as $type)
                    <option value="{{ $type }}" {{ request('type_licence') === $type ? 'selected' : '' }}>{{ $type }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="filter_registre_lieu">@lang('trans.centre_ou_examinateur')</label>
            <input type="text" name="lieu" id="filter_registre_lieu" class="form-control"
                value="{{ request('lieu') }}" placeholder="@lang('trans.centre_ou_examinateur')">
        </div>

        <p class="text-muted small mb-1">@lang('trans.echeance')</p>
        <div class="form-row">
            <div class="form-group col-md-6">
                <label for="filter_registre_echeance_du">@lang('trans.date_debut')</label>
                <input type="date" name="echeance_du" id="filter_registre_echeance_du" class="form-control"
                    value="{{ request('echeance_du') }}">
            </div>
            <div class="form-group col-md-6">
                <label for="filter_registre_echeance_au">@lang('trans.date_fin')</label>
                <input type="date" name="echeance_au" id="filter_registre_echeance_au" class="form-control"
                    value="{{ request('echeance_au') }}">
            </div>
        </div>

        <p class="text-muted small mb-1">@lang('trans.derniere_visite')</p>
        <div class="form-row mb-0">
            <div class="form-group col-md-6 mb-0">
                <label for="filter_registre_visite_du">@lang('trans.date_debut')</label>
                <input type="date" name="visite_du" id="filter_registre_visite_du" class="form-control"
                    value="{{ request('visite_du') }}">
            </div>
            <div class="form-group col-md-6 mb-0">
                <label for="filter_registre_visite_au">@lang('trans.date_fin')</label>
                <input type="date" name="visite_au" id="filter_registre_visite_au" class="form-control"
                    value="{{ request('visite_au') }}">
            </div>
        </div>
    </x-anac-filter-modal>
@endsection
