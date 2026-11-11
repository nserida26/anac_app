{{-- Badge de statut d'une sollicitation d'Examinateur ANAC (partagé centre / examinateur) --}}
<span class="badge badge-{{ $sollicitation->couleur }}">@lang('trans.sollicitation_' . $sollicitation->statut)</span>
@if ($sollicitation->statut === \App\Models\SollicitationExaminateur::REFUSEE && $sollicitation->motif_refus)
    <br><small class="text-muted">{{ $sollicitation->motif_refus }}</small>
@endif
