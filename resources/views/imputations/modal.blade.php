{{-- Fenêtre d'annotation d'une visite médicale (PEL, SMA), à inclure une fois par page.
     Même structure que la modale de transfert de la DTA : destination en cartes, puis commentaire.
     $evaluateurs (comptes « evaluateur ») est facultatif. --}}
@php
    $imputations = app(\App\Services\ImputationDemandeService::class);
    $evaluateurs = $evaluateurs ?? $imputations->evaluateurs();
@endphp
<div class="modal fade" id="imputationModal" tabindex="-1" role="dialog" aria-labelledby="imputationModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <form method="POST" id="imputationForm" class="modal-content anac-modal">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="imputationModalLabel">
                    <i class="fas fa-pen" aria-hidden="true"></i> @lang('trans.annotate_demande')
                    <span class="anac-modal__code" id="imputationCode"></span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <fieldset class="anac-fieldset">
                    <legend class="anac-fieldset__legend">
                        <span class="anac-fieldset__step">1</span>
                        @lang('trans.annotate_destination')
                    </legend>

                    <div class="anac-choice-grid" id="imputationTypes" role="radiogroup"
                        aria-label="@lang('trans.annotate_destination')">
                        @foreach ([
                            \App\Models\ImputationDemande::VERS_EVALUATEUR => ['trans.imputer_vers_evaluateur', 'trans.annotate_vers_evaluateur_text', 'fas fa-user-md'],
                            \App\Models\ImputationDemande::VERS_SMA => ['trans.imputer_vers_sma', 'trans.annotate_vers_sma_text', 'fas fa-hospital'],
                        ] as $type => [$titre, $texte, $icone])
                            <label class="anac-choice" data-type="{{ $type }}">
                                <input type="radio" id="imputation_type_{{ $type }}" name="type"
                                    value="{{ $type }}" required>
                                <span class="anac-choice__icon"><i class="{{ $icone }}"
                                        aria-hidden="true"></i></span>
                                <span class="anac-choice__title">
                                    @lang($titre)
                                    <span class="anac-choice__badge" hidden>@lang('trans.annotate_already')</span>
                                </span>
                                <span class="anac-choice__text">@lang($texte)</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <fieldset class="anac-fieldset mt-3" id="imputationEvaluateur">
                    <legend class="anac-fieldset__legend">@lang('trans.select_evaluator')</legend>
                    <select class="form-control" id="destinataire_id" name="destinataire_id">
                        <option value="">@lang('trans.choose')</option>
                        @foreach ($evaluateurs as $evaluateur)
                            <option value="{{ $evaluateur->id }}">{{ $imputations->nom($evaluateur) }}</option>
                        @endforeach
                    </select>
                </fieldset>

                <fieldset class="anac-fieldset mt-4">
                    <legend class="anac-fieldset__legend">
                        <span class="anac-fieldset__step">2</span>
                        @lang('trans.commentaire')
                        <span class="anac-fieldset__optional">@lang('trans.optional')</span>
                    </legend>
                    <textarea class="form-control" id="imputation_commentaire" name="commentaire" rows="3"
                        maxlength="2000"></textarea>
                </fieldset>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                </button>
                <button type="submit" class="btn anac-action anac-action--blue" id="imputationSubmit">
                    <i class="fas fa-pen" aria-hidden="true"></i> @lang('trans.annotate')
                </button>
            </div>
        </form>
    </div>
</div>

@push('custom')
    <script>
        // Bootstrap 4 (AdminLTE) : ouverture par jQuery, depuis les boutons imputations.bouton (.js-imputer).
        $(document).on('click', '.js-imputer', function() {
            var $bouton = $(this);
            var dejaAnnotees = String($bouton.data('deja-annotees') || '').split(',').filter(Boolean);
            ouvrirImputation($bouton.data('url'), String($bouton.data('choix')).split(','), $bouton.data('code'),
                dejaAnnotees);
        });

        function ouvrirImputation(url, choix, code, dejaAnnotees) {
            var $form = $('#imputationForm').attr('action', url);
            $form[0].reset();
            $('#imputationCode').text(code || '');
            $('#imputationTypes .anac-choice').each(function() {
                var $carte = $(this);
                var type = String($carte.data('type'));
                var dejaAnnotee = dejaAnnotees.indexOf(type) !== -1;
                var proposee = choix.indexOf(type) !== -1;

                // Une destination déjà annotée reste visible, verrouillée et badgée.
                $carte.toggle(proposee || dejaAnnotee).toggleClass('is-locked', dejaAnnotee);
                $carte.find('input[name="type"]').prop('disabled', dejaAnnotee || !proposee);
                $carte.find('.anac-choice__badge').prop('hidden', !dejaAnnotee);
            });
            $('#imputationTypes .anac-choice').removeClass('is-selected');
            // Un seul choix (SMA) : sélectionné d'office
            if (choix.length === 1) {
                $('#imputation_type_' + choix[0]).prop('checked', true).closest('.anac-choice').addClass('is-selected');
            }
            $('#imputationSubmit').prop('disabled', choix.length === 0);
            majChampEvaluateur();
            $('#imputationModal').modal('show');
        }

        function majChampEvaluateur() {
            var versEvaluateur = $('#imputation_type_{{ \App\Models\ImputationDemande::VERS_EVALUATEUR }}').is(':checked');
            $('#imputationEvaluateur').toggle(versEvaluateur);
            $('#destinataire_id').prop('required', versEvaluateur);
        }

        $(document).on('change', '#imputationTypes input[name="type"]', function() {
            $('#imputationTypes .anac-choice').removeClass('is-selected');
            $(this).closest('.anac-choice').addClass('is-selected');
            majChampEvaluateur();
        });
    </script>
@endpush
