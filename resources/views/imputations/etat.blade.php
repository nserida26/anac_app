{{-- État d'annotation d'une visite médicale : à qui elle est annotée et depuis quand.
     Utilisé dans le bandeau de la fiche et dans la liste des demandes. --}}
@php
    $annotation = $demande->imputationActive;
    $destinataireAnnotation = null;

    if ($annotation) {
        $serviceImputations = app(\App\Services\ImputationDemandeService::class);

        $destinataireAnnotation = $annotation->type === \App\Models\ImputationDemande::VERS_SMA
            ? __('trans.imputation_type_sma')
            : ($annotation->destinataire
                ? $serviceImputations->nom($annotation->destinataire)
                : __('trans.imputation_type_' . $annotation->type));
    }
@endphp
@if ($annotation)
    <span class="badge badge--neutral">
        <i class="fas fa-pen" aria-hidden="true"></i>
        @lang('trans.annotee_a') : {{ $destinataireAnnotation }}
        — {{ $annotation->created_at->format('d/m/Y H:i') }}
    </span>
@endif
