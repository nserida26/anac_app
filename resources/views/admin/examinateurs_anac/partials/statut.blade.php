{{-- Badge de statut d'une autorisation d'Examinateur ANAC --}}
@php
    $couleurs = ['en_vigueur' => 'success', 'a_venir' => 'info', 'expiree' => 'warning', 'retiree' => 'secondary'];
@endphp
<span class="badge badge-{{ $couleurs[$designation->statut] }} bg-{{ $couleurs[$designation->statut] }}">
    @lang('trans.autorisation_' . $designation->statut)
    @if ($designation->retiree_le)
        {{ $designation->retiree_le->format('d/m/Y') }}
    @endif
</span>
