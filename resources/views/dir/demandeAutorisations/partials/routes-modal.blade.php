{{-- Modale listant tous les itinéraires d'une demande (au-delà des 2 affichés dans la liste). --}}
<div class="modal fade" id="routesModal-{{ $demande->id }}" tabindex="-1" role="dialog"
     aria-labelledby="routesModalLabel-{{ $demande->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content anac-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="routesModalLabel-{{ $demande->id }}">
                    <i class="fas fa-route" aria-hidden="true"></i>
                    @lang('trans.itinerary') : <span class="anac-modal__code">{{ $demande->code }}</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                {{-- Mêmes pastilles que dans la colonne « Type de vol » du tableau. --}}
                <div class="anac-planes">
                    @foreach ($routes as $route)
                        <span class="badge badge--neutral"><i class="fas fa-route" aria-hidden="true"></i> {{ $route }}</span>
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
