{{-- Modale de rejet d'une demande : motif obligatoire, avertissement explicite. --}}
<div class="modal fade" id="rejectionModal" tabindex="-1" aria-labelledby="rejectionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content anac-modal anac-modal--danger">
            <div class="modal-header">
                <h5 class="modal-title" id="rejectionModalLabel">
                    <i class="fas fa-ban" aria-hidden="true"></i> @lang('trans.reject_application')
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form id="rejectionForm" method="POST">
                @csrf
                <input type="hidden" name="id" id="rejectionId">
                <input type="hidden" name="table" id="rejectionTable">

                <div class="modal-body">
                    <div class="alert alert-warning mb-3" role="status">
                        <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
                        @lang('trans.rejection_warning')
                    </div>

                    <div class="form-group mb-0">
                        <label for="rejectionMotif" class="anac-field-label">
                            @lang('trans.rejection_reason_label')
                            <span class="anac-required" aria-hidden="true">*</span>
                        </label>
                        <textarea name="motif" id="rejectionMotif" class="form-control" rows="5" maxlength="2000"
                                  required aria-describedby="rejectionMotifHint rejectionError"
                                  placeholder="@lang('trans.rejection_reason_placeholder')"></textarea>

                        <div class="anac-counter-row">
                            <p class="anac-field-hint mb-0" id="rejectionMotifHint">@lang('trans.rejection_reason_hint')</p>
                            <span class="anac-counter"><span id="rejectionMotifCount">0</span> / 2000</span>
                        </div>

                        <p class="anac-field-error" id="rejectionError" role="alert" hidden></p>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                    </button>
                    <button type="button" class="btn anac-action anac-action--red" id="rejectionSubmitBtn"
                            onclick="submitRejectionForm()">
                        <i class="fas fa-ban" aria-hidden="true"></i> @lang('trans.reject_application')
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
