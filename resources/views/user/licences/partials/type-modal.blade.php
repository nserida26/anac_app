{{-- resources/views/user/licences/partials/type-modal.blade.php --}}
{{-- Modification du type de demande et de licence depuis la liste, sans ouvrir la fiche. --}}
@if (isset($typesDemandeModifiables) && ($typesDemandeModifiables->isNotEmpty() || $typesLicenceModifiables->isNotEmpty()))
    <div class="modal fade" id="licenceTypeModal" tabindex="-1" role="dialog"
        aria-labelledby="licenceTypeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="licenceTypeModalLabel">
                        <i class="fas fa-exchange-alt"></i> @lang('trans.edit_application')
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body">
                    <form action="#" method="POST" id="licenceTypeFormDemande"
                        data-base-action="{{ route('user.licences.update-type', '') }}">
                        @csrf
                        <div class="form-group">
                            <label for="licence_type_demande">@lang('trans.edit_type_demande') <span
                                    class="text-danger">*</span></label>
                            <div class="input-group">
                                <select name="type_demande_id" id="licence_type_demande" class="form-control" required>
                                    @foreach ($typesDemandeModifiables as $typeDemande)
                                        <option value="{{ $typeDemande->id }}">
                                            {{ LaravelLocalization::getCurrentLocale() === 'fr' ? $typeDemande->nom_fr : $typeDemande->nom_en }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="input-group-append">
                                    <button type="submit" class="btn anac-btn anac-btn--primary"
                                        onclick="return confirm('{{ __('trans.edit_type_demande') }} ?')">
                                        <i class="fas fa-save"></i>
                                    </button>
                                </div>
                            </div>
                            <small class="form-text text-muted">@lang('trans.select_type_help')</small>
                        </div>
                    </form>

                    <hr>

                    <form action="#" method="POST" id="licenceTypeFormLicence"
                        data-base-action="{{ route('user.licences.update-type-licence', '') }}">
                        @csrf
                        <div class="form-group mb-0">
                            <label for="licence_type_licence">@lang('trans.edit_type_licence') <span
                                    class="text-danger">*</span></label>
                            <div class="input-group">
                                <select name="type_licence_id" id="licence_type_licence" class="form-control" required>
                                    {{-- Vide si le type actuel n'est plus permis : le demandeur doit choisir. --}}
                                    <option value="">@lang('trans.select_option')</option>
                                    @foreach ($typesLicenceModifiables as $typeLicence)
                                        <option value="{{ $typeLicence->id }}" data-nom="{{ $typeLicence->nom }}">
                                            {{ $typeLicence->nom }} &ndash;
                                            {{ LaravelLocalization::getCurrentLocale() === 'fr' ? $typeLicence->fr : $typeLicence->en }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="input-group-append">
                                    <button type="submit" class="btn anac-btn anac-btn--primary"
                                        onclick="return confirm('{{ __('trans.edit_type_licence') }} ?')">
                                        <i class="fas fa-save"></i>
                                    </button>
                                </div>
                            </div>
                            <small class="form-text text-muted">@lang('trans.select_type_licence_help')</small>
                        </div>
                    </form>
                </div>

                @include('user.licences.partials.types-licence-autorises-script')

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        @lang('trans.close')
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif
