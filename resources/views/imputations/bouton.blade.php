{{-- Bouton « Annoter / Réannoter » d'une visite médicale (PEL ou SMA). Les choix viennent d'ImputationDemandeService ;
     la fenêtre imputations.modal (incluse une fois par page) s'ouvre au clic. --}}
@php
    $serviceImputation = app(\App\Services\ImputationDemandeService::class);
    $choixImputation = $serviceImputation->choixPour(auth()->user(), $demande);
    $dejaAnnotees = $serviceImputation->destinationsAnnotees($demande);
@endphp
@if ($choixImputation)
    <button type="button" class="btn btn-warning btn-sm mb-1 js-imputer"
            data-url="{{ route('demandes.imputer', $demande->id) }}"
            data-choix="{{ implode(',', $choixImputation) }}"
            data-code="{{ $demande->code }}"
            data-deja-annotees="{{ implode(',', $dejaAnnotees) }}"
            title="@lang('trans.annotate')"
            aria-label="@lang('trans.annotate')">
        <i class="fas fa-pen"></i>
        @lang('trans.annotate')
    </button>
@endif
