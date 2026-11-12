{{-- Barre de recherche et accès aux filtres avancés (vue hôte : $route, $activeFilterCount). --}}
<form method="GET" action="{{ route($route) }}" class="form-inline mb-3">
    <input type="text" name="q" value="{{ request('q') }}"
           class="form-control form-control-sm mr-2 mb-2"
           placeholder="@lang('trans.search')" aria-label="@lang('trans.search')">

    <button type="submit" class="btn btn-sm btn-primary mr-2 mb-2">
        <i class="fas fa-search"></i> @lang('trans.search')
    </button>

    <button type="button" class="btn btn-sm anac-filter-btn mr-2 mb-2"
            data-toggle="modal" data-target="#filtersModal">
        <i class="fas fa-filter"></i> @lang('trans.filter')
        @if ($activeFilterCount > 0)
            <span class="badge ml-1">{{ $activeFilterCount }}</span>
        @endif
    </button>

    @if (request()->filled('q') || request()->filled('per_page') || $activeFilterCount > 0)
        <a href="{{ route($route) }}" class="btn btn-sm btn-outline-secondary mb-2">
            <i class="fas fa-times"></i> @lang('trans.reset')
        </a>
    @endif

    {{-- Action principale de la page, si la vue hôte l'active ($showCreate).
         Un lien classique est utilisé dès qu'une URL est fournie ($createUrl),
         sinon la page ouvre sa modale de création (#applicationModal). --}}
    @if (!empty($showCreate) && auth()->user()->demandeur)
        @if (!empty($createUrl))
            <a href="{{ $createUrl }}" class="btn btn-sm btn-primary ml-auto mb-2">
                <i class="fas fa-plus"></i> @lang($createLabel ?? 'trans.add_application')
            </a>
        @else
            <button type="button" class="btn btn-sm btn-primary ml-auto mb-2" data-toggle="modal"
                    data-target="#applicationModal">
                <i class="fas fa-plus"></i> @lang($createLabel ?? 'trans.add_application')
            </button>
        @endif
    @endif
</form>
