@props([
    'action',
    'q' => null,
    'perPage' => null,
    'activeFilterCount' => 0,
    'filterTarget' => null,
    'filterLabel' => null,
    'createTarget' => null,
    'createLabel' => null,
    'resetUrl' => null,
    // Paramètres d'URL à conserver lors d'une recherche (ex. ?type=formation).
    'parametres' => [],
    // Nom du paramètre de recherche : les espaces historiques utilisent « search ».
    'param' => 'q',
    'placeholder' => null,
])

@php
    $terme = (string) ($q ?? request($param));
    $taille = $perPage ?? request('per_page');
    $nbFiltres = (int) $activeFilterCount;
    $urlReset = $resetUrl ?? $action;
    $afficherReset = $terme !== '' || $taille !== null || $nbFiltres > 0;
@endphp

{{-- Barre d'outils des listes : recherche et filtres à gauche, création à droite.
     Le titre de la carte est retiré : l'en-tête de page porte déjà l'icône et le
     libellé de l'écran. --}}
<div {{ $attributes->merge(['class' => 'd-flex flex-wrap align-items-center justify-content-between mb-2']) }}>
    <form method="GET" action="{{ $action }}" class="form-inline flex-grow-1 mb-0">
        <input type="text" name="{{ $param }}" value="{{ $terme }}" class="form-control form-control-sm mr-2 mb-2"
            placeholder="{{ $placeholder ?? __('trans.search') }}" aria-label="{{ $placeholder ?? __('trans.search') }}">

        {{-- Le nombre d'éléments par page doit survivre à une recherche. --}}
        @if ($taille)
            <input type="hidden" name="per_page" value="{{ $taille }}">
        @endif

        @foreach ($parametres as $nomParametre => $valeurParametre)
            @if (! is_null($valeurParametre) && $valeurParametre !== '')
                <input type="hidden" name="{{ $nomParametre }}" value="{{ $valeurParametre }}">
            @endif
        @endforeach

        <button type="submit" class="btn btn-sm btn-primary mr-2 mb-2">
            <i class="fas fa-search" aria-hidden="true"></i> @lang('trans.search')
        </button>

        @if ($filterTarget)
            <button type="button" class="btn btn-sm anac-filter-btn mr-2 mb-2" data-toggle="modal"
                data-target="#{{ $filterTarget }}">
                <i class="fas fa-filter" aria-hidden="true"></i> {{ $filterLabel ?? trans('trans.filter') }}
                @if ($nbFiltres > 0)
                    <span class="badge ml-1">{{ $nbFiltres }}</span>
                @endif
            </button>
        @endif

        @if ($afficherReset)
            <a href="{{ $urlReset }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.reset')
            </a>
        @endif
    </form>

    {{-- Même couleur que le bouton de recherche (btn-primary ANAC). --}}
    @if ($createTarget)
        <button type="button" class="btn btn-sm btn-primary mb-2" data-toggle="modal"
            data-target="#{{ $createTarget }}">
            <i class="fas fa-plus" aria-hidden="true"></i> {{ $createLabel ?? trans('trans.create') }}
        </button>
    @endif
</div>
