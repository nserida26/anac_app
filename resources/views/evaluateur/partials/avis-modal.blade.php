{{--
    Modale de saisie de l'avis de l'évaluateur (liste evaluateur/rapports-medicaux).
    Remplace l'ancienne page evaluateur.edit : mêmes champs (avis, observations,
    validité, rapport justificatif) et même traitement (evaluateur.update).
--}}
<div class="modal fade" id="avisModal-{{ $examen->id }}" tabindex="-1" role="dialog"
     aria-labelledby="avisModalLabel-{{ $examen->id }}" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content anac-modal">
            <form action="{{ route('evaluateur.update', $examen) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="examen_id" value="{{ $examen->id }}">

                <div class="modal-header">
                    <h5 class="modal-title" id="avisModalLabel-{{ $examen->id }}">
                        <i class="fas fa-pen" aria-hidden="true"></i>
                        @lang('trans.avis_de_l_evaluateur') :
                        <span class="anac-modal__code">{{ optional($examen->demandeur)->np ?? '—' }}</span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body">
                    @if ($errors->any() && (int) old('examen_id') === (int) $examen->id)
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $erreur)
                                    <li>{{ $erreur }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>@lang('trans.avis') <span class="text-danger">*</span></label>
                            @foreach (['valide' => 'trans.avis_valide', 'reserve' => 'trans.avis_reserve', 'suggestion' => 'trans.avis_suggestion'] as $valeur => $libelle)
                                <div class="custom-control custom-radio">
                                    <input type="radio" id="avis_{{ $examen->id }}_{{ $valeur }}"
                                        name="avis_evaluateur" value="{{ $valeur }}" class="custom-control-input" required
                                        {{ old('avis_evaluateur', $examen->avis_evaluateur) === $valeur ? 'checked' : '' }}>
                                    <label class="custom-control-label"
                                        for="avis_{{ $examen->id }}_{{ $valeur }}">@lang($libelle)</label>
                                </div>
                            @endforeach
                        </div>

                        <div class="form-group col-md-6">
                            <label for="validite_evaluateur_{{ $examen->id }}">
                                @lang('trans.validity_evaluator') <span class="text-danger">*</span>
                            </label>
                            <input type="number" min="1" max="{{ (int) $examen->validite }}"
                                name="validite_evaluateur" id="validite_evaluateur_{{ $examen->id }}"
                                class="form-control" required
                                value="{{ old('validite_evaluateur', $examen->validite_evaluateur ?: $examen->validite) }}">
                            <small class="form-text text-muted">
                                @lang('trans.validite_reduction_seulement', ['max' => (int) $examen->validite])
                            </small>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="observations_evaluateur_{{ $examen->id }}">@lang('trans.observations')</label>
                        <textarea name="observations_evaluateur" id="observations_evaluateur_{{ $examen->id }}"
                            class="form-control" rows="4">{{ old('observations_evaluateur', $examen->observations_evaluateur) }}</textarea>
                        <small class="form-text text-muted">@lang('trans.observations_obligatoires_reserve')</small>
                    </div>

                    <div class="form-group mb-0">
                        <label for="rapport_evaluateur_{{ $examen->id }}">@lang('trans.report_by_evaluator')</label>
                        <input type="file" name="rapport_evaluateur" id="rapport_evaluateur_{{ $examen->id }}"
                            class="form-control-file" accept=".pdf,.jpg,.jpeg,.png">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save" aria-hidden="true"></i> @lang('trans.save')
                    </button>
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">@lang('trans.cancel')</button>
                </div>
            </form>
        </div>
    </div>
</div>
