{{-- Modale listant toutes les immatriculations d'une demande (au-delà des 3 affichées dans la liste). --}}
<div class="modal fade" id="planesModal-{{ $demande->id }}" tabindex="-1" role="dialog"
     aria-labelledby="planesModalLabel-{{ $demande->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content anac-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="planesModalLabel-{{ $demande->id }}">
                    <i class="fas fa-plane-departure" aria-hidden="true"></i>
                    @lang('trans.plane') : <span class="anac-modal__code">{{ $demande->code }}</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                {{-- Mêmes pastilles que dans la colonne « Type de vol » du tableau. --}}
                <div class="anac-planes">
                    @foreach ($demande->avions as $avion)
                        <span class="badge badge--neutral"><i class="fas fa-plane" aria-hidden="true"></i> {{ $avion->immatriculation }}</span>
                    @endforeach
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    @lang('trans.close')
                </button>
            </div>
        </div>
    </div>
</div>
