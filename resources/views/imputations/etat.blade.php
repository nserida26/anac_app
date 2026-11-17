{{-- État d'annotation d'une visite médicale : à qui elle est annotée et depuis quand.
     Reprend le design des chips du bandeau (Statut, Date de demande…). --}}
@php
    $annotation = $demande->imputationActive;
@endphp
@if ($annotation)
    <span class="anac-hero__chip">
        <i class="fas fa-pen" aria-hidden="true"></i>
        <span class="anac-hero__label">@lang('trans.annotee_a')</span>
        {{ app(\App\Services\ImputationDemandeService::class)->libelleDestinataire($annotation) }}
        — {{ $annotation->created_at->format('d/m/Y H:i') }}
    </span>
@endif
