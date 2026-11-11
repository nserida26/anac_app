{{-- Fenêtre d'imputation partagée (PEL, SMA), à inclure une fois par page. $evaluateurs (comptes « evaluateur ») est facultatif. --}}
@php
    $imputations = app(\App\Services\ImputationDemandeService::class);
    $evaluateurs = $evaluateurs ?? $imputations->evaluateurs();
@endphp
<div class="modal fade" id="imputationModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form method="POST" id="imputationForm" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">@lang('trans.imputer_demande') <span id="imputationCode"></span></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group" id="imputationTypes">
                    @foreach ([
                        \App\Models\ImputationDemande::VERS_EVALUATEUR => 'trans.imputer_vers_evaluateur',
                        \App\Models\ImputationDemande::VERS_SMA => 'trans.imputer_vers_sma',
                        \App\Models\ImputationDemande::TRAITEE_PAR_PEL => 'trans.imputer_traiter_moi_meme',
                    ] as $type => $libelle)
                        <div class="custom-control custom-radio" data-type="{{ $type }}">
                            <input type="radio" id="imputation_type_{{ $type }}" name="type" value="{{ $type }}" class="custom-control-input" required>
                            <label class="custom-control-label" for="imputation_type_{{ $type }}">@lang($libelle)</label>
                        </div>
                    @endforeach
                </div>
                <div class="form-group" id="imputationEvaluateur">
                    <label for="destinataire_id">@lang('trans.select_evaluator') <span class="text-danger">*</span></label>
                    <select class="form-control" id="destinataire_id" name="destinataire_id">
                        <option value="">@lang('trans.choose')</option>
                        @foreach ($evaluateurs as $evaluateur)
                            <option value="{{ $evaluateur->id }}">{{ $imputations->nom($evaluateur) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group mb-0">
                    <label for="imputation_commentaire">@lang('trans.commentaire')</label>
                    <textarea class="form-control" id="imputation_commentaire" name="commentaire" rows="2" maxlength="2000"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">@lang('trans.cancel')</button>
                <button type="submit" class="btn btn-primary">@lang('trans.imputer')</button>
            </div>
        </form>
    </div>
</div>

@push('custom')
<script>
    // Bootstrap 4 (AdminLTE) : ouverture par jQuery, depuis les boutons imputations.bouton (.js-imputer).
    $(document).on('click', '.js-imputer', function () {
        var $bouton = $(this);
        ouvrirImputation($bouton.data('url'), String($bouton.data('choix')).split(','), $bouton.data('code'));
    });

    function ouvrirImputation(url, choix, code) {
        var $form = $('#imputationForm').attr('action', url);
        $form[0].reset();
        $('#imputationCode').text(code || '');
        $('#imputationTypes [data-type]').each(function () {
            $(this).toggle(choix.indexOf($(this).data('type')) !== -1);
        });
        // Un seul choix (SMA) : sélectionné d'office
        if (choix.length === 1) {
            $('#imputation_type_' + choix[0]).prop('checked', true);
        }
        majChampEvaluateur();
        $('#imputationModal').modal('show');
    }

    function majChampEvaluateur() {
        var versEvaluateur = $('#imputation_type_{{ \App\Models\ImputationDemande::VERS_EVALUATEUR }}').is(':checked');
        $('#imputationEvaluateur').toggle(versEvaluateur);
        $('#destinataire_id').prop('required', versEvaluateur);
    }

    $(document).on('change', '#imputationTypes input[name="type"]', majChampEvaluateur);
</script>
@endpush
