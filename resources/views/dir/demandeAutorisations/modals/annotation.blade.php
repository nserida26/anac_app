{{-- Modale unique de transfert : SRTA (vérification) ou directions (instruction technique).
     Depuis l'espace DG, les destinations sont la DTA et la SRTA. --}}
@php
    $isDgTransfer = auth()->check() && auth()->user()->hasRole('dg');
@endphp
<div class="modal fade" id="annotationModal" tabindex="-1" aria-labelledby="annotationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content anac-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="annotationModalLabel">
                    <i class="fas fa-paper-plane" aria-hidden="true"></i> @lang('trans.transfer_application')
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form id="annotationForm" method="POST">
                @csrf
                <input type="hidden" name="id" id="annotationDemandeId">
                {{-- Renseigné par le JS : dg_annoter/dg_annoter_admin (DG), dta_annoter ou service_annoter. --}}
                <input type="hidden" name="action" value="{{ $isDgTransfer ? 'dg_annoter' : 'dta_annoter' }}">
                <input type="hidden" name="is_approved" value="1">

                <div class="modal-body">
                    <fieldset class="anac-fieldset">
                        <legend class="anac-fieldset__legend">
                            <span class="anac-fieldset__step">1</span>
                            @lang('trans.transfer_destination')
                        </legend>

                        <div class="anac-choice-grid" role="radiogroup" aria-label="@lang('trans.transfer_destination')">
                            @if($isDgTransfer)
                                <label class="anac-choice">
                                    <input type="radio" name="destination_mode" value="dta" class="transfer-mode">
                                    <span class="anac-choice__icon"><i class="fas fa-user-tie" aria-hidden="true"></i></span>
                                    <span class="anac-choice__title">DTA</span>
                                    <span class="anac-choice__text">@lang('trans.transfer_to_dta_text')</span>
                                </label>

                                <label class="anac-choice">
                                    <input type="radio" name="destination_mode" value="srta" class="transfer-mode">
                                    <span class="anac-choice__icon"><i class="fas fa-user-check" aria-hidden="true"></i></span>
                                    <span class="anac-choice__title">SRTA</span>
                                    <span class="anac-choice__text">@lang('trans.transfer_to_srta_text')</span>
                                </label>
                            @else
                                {{-- Si la SRTA a déjà été annotée, le script désactive ce choix
                                     et affiche le badge « déjà annotée ». --}}
                                <label class="anac-choice">
                                    <input type="radio" name="destination_mode" value="srta" class="transfer-mode">
                                    <span class="anac-choice__icon"><i class="fas fa-user-tie" aria-hidden="true"></i></span>
                                    <span class="anac-choice__title">
                                        SRTA
                                        <span class="anac-choice__badge" hidden>@lang('trans.transfer_srta_already')</span>
                                    </span>
                                    <span class="anac-choice__text">@lang('trans.transfer_to_srta_text')</span>
                                </label>

                                <label class="anac-choice">
                                    <input type="radio" name="destination_mode" value="directions" class="transfer-mode">
                                    <span class="anac-choice__icon"><i class="fas fa-sitemap" aria-hidden="true"></i></span>
                                    <span class="anac-choice__title">@lang('trans.transfer_to_directions_title')</span>
                                    <span class="anac-choice__text">@lang('trans.transfer_to_directions_text')</span>
                                </label>
                            @endif
                        </div>

                        @unless($isDgTransfer)
                            <div class="anac-transfer-directions mt-3" id="transferDirectionsPanel" hidden>
                                <p class="anac-field-hint">@lang('trans.transfer_directions_hint')</p>
                                {{-- Les directions déjà destinataires sont cochées et
                                     désactivées par le script : elles restent visibles
                                     mais ne peuvent plus être retirées ici (le retrait
                                     passe par l'action dédiée). --}}
                                <div class="anac-check-chips">
                                    <label class="anac-check-chip">
                                        <input type="checkbox" class="transfer-direction" value="dsv">
                                        <span>DSV</span>
                                        <span class="anac-check-chip__badge" hidden>@lang('trans.transfer_direction_already')</span>
                                    </label>
                                    <label class="anac-check-chip">
                                        <input type="checkbox" class="transfer-direction" value="dsad">
                                        <span>DSAD</span>
                                        <span class="anac-check-chip__badge" hidden>@lang('trans.transfer_direction_already')</span>
                                    </label>
                                    <label class="anac-check-chip">
                                        <input type="checkbox" class="transfer-direction" value="dsna">
                                        <span>DSNA</span>
                                        <span class="anac-check-chip__badge" hidden>@lang('trans.transfer_direction_already')</span>
                                    </label>
                                    <label class="anac-check-chip">
                                        <input type="checkbox" class="transfer-direction" value="dsf">
                                        <span>DSF</span>
                                        <span class="anac-check-chip__badge" hidden>@lang('trans.transfer_direction_already')</span>
                                    </label>
                                </div>
                            </div>
                        @endunless

                        <p class="anac-field-error" id="transferError" role="alert" hidden></p>
                    </fieldset>

                    <fieldset class="anac-fieldset mt-4">
                        <legend class="anac-fieldset__legend">
                            <span class="anac-fieldset__step">2</span>
                            @lang('trans.points')
                            <span class="anac-fieldset__optional">@lang('trans.optional')</span>
                        </legend>
                        <textarea name="points" id="points" class="form-control summernote" aria-describedby="transferPointsHint">{{ old('points') }}</textarea>
                        <p class="anac-field-hint mb-0" id="transferPointsHint">@lang('trans.transfer_points_hint')</p>
                    </fieldset>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                    </button>
                    <button type="submit" class="btn anac-action anac-action--blue" id="submitAnnotationBtn">
                        <i class="fas fa-paper-plane" aria-hidden="true"></i> @lang('trans.transfer')
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
