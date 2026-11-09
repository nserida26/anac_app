{{-- Modale de confirmation des réinitialisations de circuit (liste + fiches). --}}
<style>
    #resetStageModal .anac-decision__context {
        display: flex;
        gap: 0.75rem;
        align-items: flex-start;
    }

    #resetStageModal .anac-decision__context-icon {
        display: inline-flex;
        flex: 0 0 36px;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: #fdecec;
        color: #c0392b;
    }

    #resetStageModal .anac-decision__lead {
        margin: 0;
        color: #0b2c4d;
        font-size: 0.95rem;
        line-height: 1.55;
    }

    #resetStageModal .anac-decision__code {
        margin: 0.3rem 0 0;
        color: #6c757d;
        font-size: 0.85rem;
    }

    #resetStageModal .anac-reset__label {
        margin: 0 0 0.35rem;
        color: #0b2c4d;
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.03em;
        text-transform: uppercase;
    }

    #resetStageModal .anac-reset__optional {
        color: #6c757d;
        font-weight: 400;
        letter-spacing: 0;
        text-transform: none;
    }

    #resetStageModal .anac-reset__list {
        margin: 0 0 1rem;
        padding: 0;
        list-style: none;
        color: #6c757d;
        font-size: 0.875rem;
        line-height: 1.6;
    }

    #resetStageModal .anac-reset__list li {
        display: flex;
        gap: 0.5rem;
        margin-bottom: 0.35rem;
    }

    #resetStageModal .anac-reset__list i {
        margin-top: 0.2rem;
        color: #c0392b;
    }
</style>

<div class="modal fade" id="resetStageModal" tabindex="-1" aria-labelledby="resetStageModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content anac-modal anac-modal--danger anac-decision--danger">
            <div class="modal-header">
                <h5 class="modal-title" id="resetStageModalLabel">
                    <i class="fas fa-history" aria-hidden="true"></i>
                    @lang('trans.reset_stage_title')
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                {{-- Contexte : pourquoi la modale s'ouvre et sur quel dossier. --}}
                <div class="anac-decision__context">
                    <span class="anac-decision__context-icon">
                        <i class="fas fa-undo" aria-hidden="true"></i>
                    </span>
                    <div>
                        <p class="anac-decision__lead" id="resetStageLead"></p>
                        <p class="anac-decision__code" id="resetStageCodeRow">
                            <i class="fas fa-hashtag" aria-hidden="true"></i>
                            <strong id="resetStageCode"></strong>
                        </p>
                    </div>
                </div>

                {{-- Consequences concretes, pour eviter les reinitialisations reflexe. --}}
                <p class="anac-reset__label mt-4">@lang('trans.reset_stage_consequences')</p>
                <ul class="anac-reset__list">
                    <li>
                        <i class="fas fa-eraser" aria-hidden="true"></i>
                        <span>@lang('trans.reset_stage_consequence_annotations')</span>
                    </li>
                    <li>
                        <i class="fas fa-check-double" aria-hidden="true"></i>
                        <span>@lang('trans.reset_stage_consequence_lines')</span>
                    </li>
                    <li>
                        <i class="fas fa-circle-notch" aria-hidden="true"></i>
                        <span>@lang('trans.reset_stage_consequence_status')</span>
                    </li>
                </ul>

                <div class="form-group mb-0">
                    <label for="resetStageMotif" class="anac-reset__label">
                        @lang('trans.reset_stage_motif')
                        <span class="anac-reset__optional">— @lang('trans.optional')</span>
                    </label>
                    <textarea id="resetStageMotif" class="form-control" rows="3" maxlength="500"
                              aria-describedby="resetStageMotifHint"></textarea>
                    <p class="anac-field-hint mb-0" id="resetStageMotifHint">@lang('trans.reset_stage_motif_hint')</p>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                </button>
                <button type="button" class="btn anac-action anac-action--red anac-action--labelled" id="resetStageConfirm">
                    <i class="fas fa-history" aria-hidden="true"></i> @lang('trans.reset_stage_confirm')
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.openResetStageModal) {
            return;
        }

        var pending = null;
        var instance = null;

        function modal() {
            if (!instance) {
                instance = new bootstrap.Modal(document.getElementById('resetStageModal'));
            }
            return instance;
        }

        // Remplace confirm() + prompt() natifs par une confirmation descriptive.
        window.openResetStageModal = function (formId, motifInputId, confirmMessage, options) {
            var opts = options || {};
            pending = { formId: formId, motifInputId: motifInputId || null };

            var $modal = $('#resetStageModal');
            $modal.find('#resetStageCode').text(opts.code || '');
            $modal.find('#resetStageCodeRow').toggle(!!opts.code);
            $modal.find('#resetStageLead').text(confirmMessage || @json(__('trans.reset_stage_lead')));
            $modal.find('#resetStageMotif').val('');
            $modal.find('#resetStageConfirm')
                .prop('disabled', false)
                .html('<i class="fas fa-history" aria-hidden="true"></i> ' + @json(__('trans.reset_stage_confirm')));

            modal().show();
            return false;
        };

        $('#resetStageModal').on('shown.bs.modal', function () {
            $(this).find('#resetStageMotif').trigger('focus');
        });

        $(document).on('click', '#resetStageConfirm', function () {
            if (!pending) {
                return;
            }

            var form = document.getElementById(pending.formId);
            if (!form) {
                return;
            }

            var motif = ($('#resetStageMotif').val() || '').trim();
            var input = pending.motifInputId ? document.getElementById(pending.motifInputId) : null;
            if (input) {
                input.value = motif;
            }

            $(this).prop('disabled', true).html(
                '<span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span>'
                + @json(__('trans.reset_stage_confirm'))
            );

            modal().hide();
            form.submit();
        });
    })();
</script>
