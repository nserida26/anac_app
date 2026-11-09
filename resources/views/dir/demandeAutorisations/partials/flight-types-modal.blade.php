{{-- Modale listant tous les types de vol d'une demande (au-delà des 3 affichés dans la liste). --}}
<div class="modal fade" id="flightTypesModal-{{ $demande->id }}" tabindex="-1" role="dialog"
     aria-labelledby="flightTypesModalLabel-{{ $demande->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content anac-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="flightTypesModalLabel-{{ $demande->id }}">
                    <i class="fas fa-plane" aria-hidden="true"></i>
                    @lang('trans.type_flight') : <span class="anac-modal__code">{{ $demande->code }}</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <div class="anac-detail-list">
                    @foreach ($flightTypeNames as $index => $nom)
                        <div class="anac-detail-row">
                            <span class="anac-detail-label">{{ $index + 1 }}</span>
                            <span class="anac-detail-value">{{ $nom }}</span>
                        </div>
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
