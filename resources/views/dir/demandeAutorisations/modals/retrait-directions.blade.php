{{-- resources/views/dir/demandeAutorisations/modals/retrait-directions.blade.php --}}
{{-- Modale de retrait : la SRTA et les directions destinataires sont retirées du circuit.
     Les pastilles sont générées par openRetraitModalWithData (workflow-scripts). --}}
<div class="modal fade" id="retraitDirectionsModal" tabindex="-1" aria-labelledby="retraitModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content anac-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="retraitModalLabel">
                    <i class="fas fa-file-import" aria-hidden="true"></i> @lang('trans.retrait_title')
                    <small class="d-block" id="retraitDemandeCode"></small>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form id="retraitDirectionsForm" method="POST">
                @csrf
                <input type="hidden" name="id" id="retraitDemandeId">
                <input type="hidden" name="action" value="service_raturer">
                <input type="hidden" name="is_approved" value="1">

                <div class="modal-body">
                    <p class="anac-field-hint mt-0" id="retraitIntro">@lang('trans.retrait_intro')</p>

                    <fieldset class="anac-fieldset mt-3">
                        <legend class="anac-fieldset__legend">
                            <span class="anac-fieldset__step">1</span>
                            @lang('trans.retrait_recipients')
                        </legend>

                        {{-- Cochée, une pastille retire le destinataire du circuit. --}}
                        <div class="anac-check-chips" id="retraitDirectionsList" role="group"
                             aria-describedby="retraitIntro"></div>

                        <p class="anac-field-error" id="retraitError" role="alert" hidden></p>
                    </fieldset>

                    <fieldset class="anac-fieldset mt-4">
                        <legend class="anac-fieldset__legend">
                            <span class="anac-fieldset__step">2</span>
                            @lang('trans.reason_for_removal')
                            <span class="anac-fieldset__optional">@lang('trans.optional')</span>
                        </legend>

                        <textarea name="motif_retrait" id="motif_retrait" class="form-control" rows="3"
                                  placeholder="@lang('trans.removal_reason_placeholder')"
                                  aria-describedby="retraitMotifHint"></textarea>
                        <p class="anac-field-hint mb-0" id="retraitMotifHint">@lang('trans.retrait_motif_hint')</p>
                    </fieldset>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                    </button>
                    <button type="submit" class="btn anac-action anac-action--red" id="submitRetraitBtn">
                        <i class="fas fa-file-import" aria-hidden="true"></i> @lang('trans.confirm_removal')
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
