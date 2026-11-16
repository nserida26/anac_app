{{-- Bouton « Annoter / Réannoter » d'une visite médicale (PEL ou SMA). Les choix viennent d'ImputationDemandeService ;
     la fenêtre imputations.modal (incluse une fois par page) s'ouvre au clic. --}}
@php
    $choixImputation = app(\App\Services\ImputationDemandeService::class)->choixPour(auth()->user(), $demande);
@endphp
@if ($choixImputation)
    <button type="button" class="btn btn-warning btn-sm mb-1 js-imputer"
            data-url="{{ route('demandes.imputer', $demande->id) }}"
            data-choix="{{ implode(',', $choixImputation) }}"
            data-code="{{ $demande->code }}"
            title="@lang($demande->imputationActive ? 'trans.reannoter' : 'trans.annotate')"
            aria-label="@lang($demande->imputationActive ? 'trans.reannoter' : 'trans.annotate')">
        <i class="fas fa-pen"></i>
        @lang($demande->imputationActive ? 'trans.reannoter' : 'trans.annotate')
    </button>
@endif
