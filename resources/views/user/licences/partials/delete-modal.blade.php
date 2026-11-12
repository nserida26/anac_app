{{-- resources/views/user/licences/partials/delete-modal.blade.php --}}
{{-- Confirmation de suppression d'une demande de licence (design identique à celui des autorisations). --}}
<div class="modal fade" id="deleteModal-{{ $demande->id }}" tabindex="-1" role="dialog"
    aria-labelledby="deleteModalLabel-{{ $demande->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content anac-modal anac-modal--danger">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalLabel-{{ $demande->id }}">
                    <i class="fas fa-trash"></i> @lang('trans.action_delete_title')
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning mb-3" role="status">
                    <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
                    @lang('trans.delete_confirmation_message')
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
                <form action="{{ route('user.licences.destroy', $demande->id) }}" method="POST" class="d-inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn anac-action anac-action--red anac-action--labelled">
                        <i class="fas fa-trash"></i> @lang('trans.destroy')
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
