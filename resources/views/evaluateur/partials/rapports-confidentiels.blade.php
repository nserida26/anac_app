{{--
    Tableau confidentiel des rapports médicaux, réservé au médecin évaluateur de l'ANAC.
    $rapports : paginator de l'onglet courant ; $onglet : a_traiter ou traites.
    Les contacts, documents et observations sont regroupés dans la modale « Infos »
    (partials/rapport-medical-modal), qui passe par la route sécurisée
    examens-medicaux.document (ExamenMedicalPolicy).
    Liste en lecture seule : la saisie de l'avis se fait dans une modale (partials/avis-modal).
--}}
@php
    $couleursAvis = ['valide' => 'success', 'reserve' => 'warning', 'suggestion' => 'info'];
    $libellesAvis = ['valide' => 'trans.avis_valide', 'reserve' => 'trans.avis_reserve', 'suggestion' => 'trans.avis_suggestion'];
    $avisOptions = ['aucun' => 'trans.avis_non_renseigne'] + $libellesAvis;
    $aDesFiltres = $recherche !== '' || $activeFilterCount > 0;
@endphp

<div class="card">
    {{-- Titre retiré : l'en-tête de page porte déjà le libellé, la barre de recherche
         et les filtres restent à gauche. --}}
    <x-anac-card-header :count="$rapports->total()">
        <x-slot name="search">
            <x-anac-list-toolbar :action="route('evaluateur.rapports.index')" :q="$recherche" param="search"
                :per-page="$perPage" :active-filter-count="$activeFilterCount"
                placeholder="@lang('trans.recherche_rapports_placeholder')"
                filter-target="rapportsFiltersModal"
                :parametres="['onglet' => $onglet, 'licence' => $licence, 'validite' => $validite, 'employeur' => $employeur, 'retard' => request('retard')]"
                :reset-url="route('evaluateur.rapports.index')" />
        </x-slot>
    </x-anac-card-header>

    <div class="card-body">
        <div class="anac-confidential" role="note">
            <span class="anac-confidential__icon"><i class="fas fa-user-shield" aria-hidden="true"></i></span>
            <div class="anac-confidential__body">
                <p class="anac-confidential__title">@lang('trans.espace_confidentiel_titre')</p>
                <p class="anac-confidential__text">@lang('trans.espace_confidentiel_texte')</p>
            </div>
            <span class="anac-confidential__tag">@lang('trans.acces_restreint')</span>
        </div>

        <div class="table-responsive">
            <table class="table anac-table">
                <thead>
                    <tr>
                        <th scope="col">N°</th>
                        <th scope="col">@lang('trans.name')</th>
                        <th scope="col">@lang('trans.licence')</th>
                        <th scope="col">@lang('trans.employeur')</th>
                        <th scope="col">@lang('trans.source')</th>
                        <th scope="col">@lang('trans.avis_de_l_evaluateur')</th>
                        <th scope="col">@lang('trans.validity')</th>
                        <th scope="col" class="text-right">@lang('trans.actions')</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rapports as $examen)
                        <tr>
                            <td>{{ ($rapports->firstItem() ?? 0) + $loop->index }}</td>
                            <td>
                                {{ optional($examen->demandeur)->np ?? '—' }}
                                <br><small class="text-muted">{{ $examen->date_examen }} — {{ $examen->aptitude }}</small>
                            </td>
                            <td>
                                @forelse (optional($examen->demandeur)->licences ?? [] as $licence)
                                    <div class="text-nowrap">{{ $licence->type_licence }} — {{ $licence->numero_licence }}</div>
                                @empty
                                    —
                                @endforelse
                            </td>
                            <td>{{ optional($examen->demandeur)->employeur ?? '—' }}</td>
                            <td>
                                @if ($examen->centre_medical_id)
                                    <span class="badge badge--info">@lang('trans.source_cempa')</span>
                                    {{ optional($examen->centreMedical)->libelle }}
                                @else
                                    <span class="badge badge--neutral">@lang('trans.source_mea')</span>
                                    {{ optional($examen->examinateur)->nom_complet ?? '—' }}
                                @endif
                            </td>
                            <td>
                                @if ($examen->avis_evaluateur)
                                    <span class="badge badge--{{ $couleursAvis[$examen->avis_evaluateur] ?? 'neutral' }}">
                                        @lang($libellesAvis[$examen->avis_evaluateur] ?? 'trans.avis')
                                    </span>
                                @else
                                    <span class="badge badge--neutral">@lang('trans.avis_non_renseigne')</span>
                                @endif
                            </td>
                            <td>{{ $examen->validite_evaluateur ?: $examen->validite }} @lang('trans.mois')</td>
                            <td>
                                <div class="anac-actions justify-content-end">
                                    <button type="button" class="btn anac-action anac-action--blue anac-action--hint"
                                        data-toggle="modal" data-target="#rapportInfosModal-{{ $examen->id }}"
                                        aria-label="@lang('trans.details')">
                                        <i class="fas fa-info-circle" aria-hidden="true"></i>
                                        <span>@lang('trans.details')</span>
                                    </button>

                                    <a href="{{ route('evaluateur.show', $examen) }}"
                                        class="btn anac-action anac-action--grey anac-action--hint"
                                        aria-label="@lang('trans.view')">
                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                        <span>@lang('trans.view')</span>
                                    </a>

                                    @unless ($examen->valider_evaluateur)
                                        <button type="button"
                                            class="btn anac-action anac-action--yellow anac-action--hint"
                                            data-toggle="modal" data-target="#avisModal-{{ $examen->id }}"
                                            aria-label="@lang('trans.action_hint_saisir_avis')">
                                            <i class="fas fa-pen" aria-hidden="true"></i>
                                            <span>@lang('trans.action_hint_saisir_avis')</span>
                                        </button>

                                        @if ($examen->avis_evaluateur)
                                            <form
                                                action="{{ route('evaluateur.valider', ['table' => 'examens_medicaux', 'id' => $examen->id]) }}"
                                                method="POST" class="d-inline"
                                                onsubmit="return confirm(@json(__('trans.confirmer_transmission_sma')))">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                    class="btn anac-action anac-action--green anac-action--hint"
                                                    aria-label="@lang('trans.action_hint_valider_rapport')">
                                                    <i class="fas fa-paper-plane" aria-hidden="true"></i>
                                                    <span>@lang('trans.action_hint_valider_rapport')</span>
                                                </button>
                                            </form>
                                        @endif
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="anac-empty">
                                    <i class="far fa-folder-open" aria-hidden="true"></i>
                                    <p class="mb-0">
                                        {{ $aDesFiltres ? __('trans.no_results') : __('trans.aucun_rapport_medical') }}
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($rapports->hasPages())
        <div class="card-footer anac-pagination-bar">
            {{ $rapports->links() }}
        </div>
    @endif
</div>

{{-- Modales « Infos » : toutes les données sorties du tableau (contacts, employeur,
     documents, observations, avis et circuit) dans le design ANAC. --}}
@foreach ($rapports as $examen)
    @include('evaluateur.partials.rapport-medical-modal', ['examen' => $examen])
    @unless ($examen->valider_evaluateur)
        @include('evaluateur.partials.avis-modal', ['examen' => $examen])
    @endunless
@endforeach

{{-- Après un refus de validation, on rouvre la modale de l'avis concerné avec ses erreurs. --}}
@if (old('examen_id'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var modale = document.getElementById('avisModal-{{ (int) old('examen_id') }}');
            if (modale && window.jQuery) {
                window.jQuery(modale).modal('show');
            }
        });
    </script>
@endif

<x-anac-filter-modal id="rapportsFiltersModal" :action="route('evaluateur.rapports.index')" :q="$recherche" param="search"
    :per-page="$perPage" :per-page-options="$perPageOptions"
    :reset-url="route('evaluateur.rapports.index')">
    <div class="form-group">
        <label for="filter_rapport_onglet">@lang('trans.filtre_statut_traitement')</label>
        <select name="onglet" id="filter_rapport_onglet" class="custom-select">
            <option value="a_traiter" {{ $onglet === 'a_traiter' ? 'selected' : '' }}>
                @lang('trans.a_traiter') ({{ $totalATraiter }})
            </option>
            <option value="traites" {{ $onglet === 'traites' ? 'selected' : '' }}>
                @lang('trans.traites') ({{ $totalTraites }})
            </option>
        </select>
    </div>

    <div class="form-group custom-control custom-checkbox mb-3">
        <input type="checkbox" class="custom-control-input" name="retard" id="filter_rapport_retard"
            value="1" {{ request('retard') ? 'checked' : '' }}>
        <label class="custom-control-label" for="filter_rapport_retard">@lang('trans.filtre_retard_15j')</label>
    </div>

    <div class="form-group">
        <label for="filter_rapport_avis">@lang('trans.filtre_avis')</label>
        <select name="avis" id="filter_rapport_avis" class="custom-select">
            <option value="">@lang('trans.all')</option>
            @foreach ($avisOptions as $valeur => $libelle)
                <option value="{{ $valeur }}" {{ request('avis') === $valeur ? 'selected' : '' }}>
                    @lang($libelle)
                </option>
            @endforeach
        </select>
    </div>

    <div class="form-group">
        <label for="filter_rapport_source">@lang('trans.filtre_source')</label>
        <select name="source" id="filter_rapport_source" class="custom-select">
            <option value="">@lang('trans.all')</option>
            <option value="cempa" {{ request('source') === 'cempa' ? 'selected' : '' }}>@lang('trans.source_cempa')</option>
            <option value="mea" {{ request('source') === 'mea' ? 'selected' : '' }}>@lang('trans.source_mea')</option>
        </select>
    </div>

    <div class="form-group">
        <label for="filter_rapport_licence">@lang('trans.licence')</label>
        <select name="licence" id="filter_rapport_licence" class="custom-select">
            <option value="">@lang('trans.all')</option>
            @foreach ($licenceOptions as $option)
                <option value="{{ $option }}" {{ $licence === $option ? 'selected' : '' }}>{{ $option }}</option>
            @endforeach
        </select>
    </div>

    <div class="form-group">
        <label for="filter_rapport_validite">@lang('trans.validity')</label>
        <div class="input-group">
            <input type="number" min="1" name="validite" id="filter_rapport_validite" class="form-control"
                value="{{ $validite }}" placeholder="@lang('trans.validity')">
            <div class="input-group-append">
                <span class="input-group-text">@lang('trans.mois')</span>
            </div>
        </div>
    </div>

    <div class="form-group">
        <label for="filter_rapport_employeur">@lang('trans.employeur')</label>
        <input type="text" name="employeur" id="filter_rapport_employeur" class="form-control"
            value="{{ $employeur }}" placeholder="@lang('trans.employeur')">
    </div>

    <div class="form-row">
        <div class="form-group col-md-6">
            <label for="filter_rapport_du">@lang('trans.date_debut')</label>
            <input type="date" name="du" id="filter_rapport_du" class="form-control" value="{{ request('du') }}">
        </div>
        <div class="form-group col-md-6">
            <label for="filter_rapport_au">@lang('trans.date_fin')</label>
            <input type="date" name="au" id="filter_rapport_au" class="form-control" value="{{ request('au') }}">
        </div>
    </div>
</x-anac-filter-modal>
