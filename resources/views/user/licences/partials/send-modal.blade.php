{{-- resources/views/user/licences/partials/send-modal.blade.php --}}
{{-- Confirmation d'envoi d'une demande de licence (design identique aux autres modales ANAC). --}}
<div class="modal fade" id="sendModal-{{ $demande->id }}" tabindex="-1" role="dialog"
    aria-labelledby="sendModalLabel-{{ $demande->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content anac-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="sendModalLabel-{{ $demande->id }}">
                    <i class="fas fa-paper-plane"></i> @lang('trans.action_send_title')
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info mb-3" role="status">
                    <i class="fas fa-info-circle" aria-hidden="true"></i>
                    @lang('trans.confirm_submission')
                </div>

                <div class="anac-detail-list">
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-hashtag"></i> @lang('trans.code')</span>
                        <span class="anac-detail-value">{{ $demande->code }}</span>
                    </div>
                    @if (!empty(optional($demande->typeLicence)->nom))
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-id-card"></i> @lang('trans.type_license')</span>
                            <span class="anac-detail-value">{{ $demande->typeLicence->nom }}</span>
                        </div>
                    @endif
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="anac-btn anac-btn--ghost" data-dismiss="modal">
                    <i class="fas fa-times"></i> @lang('trans.cancel')
                </button>
                <form action="{{ route('update-state-licence', $demande->id) }}" method="POST" class="d-inline">
                    @csrf
                    <input type="hidden" name="action" value="demandeur_cree_demande">
                    <input type="hidden" name="is_approved" value="1">
                    <button type="submit" class="btn anac-action anac-action--green anac-action--labelled">
                        <i class="fas fa-paper-plane"></i> @lang('trans.send')
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
