{{-- Bouton « Annoter » d'une visite médicale (PEL ou SMA), au même habillage que l'annotation des autres
     demandes : icône crayon, couleur bleue et libellé en infobulle au survol. Les choix viennent
     d'ImputationDemandeService ; la fenêtre imputations.modal (incluse une fois par page) s'ouvre au clic. --}}
@php
    $serviceImputation = app(\App\Services\ImputationDemandeService::class);
    $choixImputation = $serviceImputation->choixPour(auth()->user(), $demande);
    $dejaAnnotees = $serviceImputation->destinationsAnnotees($demande);
    // Libellé du bouton : court dans les listes qui l'affichent en texte, descriptif en infobulle.
    $libelleImputation = $libelleImputation ?? __('trans.annotate');
@endphp
@if ($choixImputation)
    <button type="button" class="btn anac-action anac-action--blue anac-action--hint js-imputer"
            data-url="{{ route('demandes.imputer', $demande->id) }}"
            data-choix="{{ implode(',', $choixImputation) }}"
            data-code="{{ $demande->code }}"
            data-deja-annotees="{{ implode(',', $dejaAnnotees) }}"
            aria-label="{{ $libelleImputation }}">
        <i class="fas fa-edit" aria-hidden="true"></i>
        <span>{{ $libelleImputation }}</span>
    </button>
@endif
