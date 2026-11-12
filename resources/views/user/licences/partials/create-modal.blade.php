{{-- Modale de création d'une demande de licence (mêmes conventions que celle des autorisations).
     Select2 (CSS et JS) est déjà chargé par la modale de filtres et son script, inclus sur la même page. --}}
<div class="modal fade" id="applicationModal" tabindex="-1" role="dialog" aria-labelledby="applicationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content anac-modal">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-id-card"></i>
                    <span id="applicationModalLabel">@lang('trans.add_application')</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form id="licenceApplicationForm" action="{{ route('user.store') }}" method="POST">
                @csrf

                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="licence_type_demande_id" class="anac-field-label">
                                    @lang('trans.type_application')
                                    <span class="anac-required" aria-hidden="true">*</span>
                                </label>
                                <select class="form-control licence-select" id="licence_type_demande_id"
                                        name="type_demande_id" required>
                                    <option value="">@lang('trans.select_option')</option>
                                    @foreach ($type_demandes as $typeDemande)
                                        <option value="{{ $typeDemande->id }}">
                                            {{ LaravelLocalization::getCurrentLocale() === 'fr' ? $typeDemande->nom_fr : $typeDemande->nom_en }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback" id="type_demande_id_error"></div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="licence_type_licence_id" class="anac-field-label">
                                    @lang('trans.type_license')
                                    <span class="anac-required" aria-hidden="true">*</span>
                                </label>
                                <select class="form-control licence-select" id="licence_type_licence_id"
                                        name="type_licence_id" required>
                                    <option value="">@lang('trans.select_option')</option>
                                    @foreach ($type_licences as $typeLicence)
                                        <option value="{{ $typeLicence->id }}" data-nom="{{ $typeLicence->nom }}">
                                            {{ $typeLicence->nom }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback" id="type_licence_id_error"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="anac-btn anac-btn--ghost" data-dismiss="modal">
                        <i class="fas fa-times"></i> @lang('trans.cancel')
                    </button>
                    <button type="submit" class="anac-btn anac-btn--primary" id="licenceSubmitBtn">
                        <i class="fas fa-paper-plane"></i> @lang('trans.create')
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('custom')
    <script>
        $(document).ready(function () {
            var $licenceModal = $('#applicationModal');
            var $licenceSelects = $licenceModal.find('.licence-select');

            if (!$licenceSelects.length) {
                return;
            }

            $licenceSelects.select2({
                dropdownParent: $licenceModal,
                placeholder: "@lang('trans.select_option')",
                width: '100%',
                allowClear: false
            });

            // Une demande de validation de licence (type 7) ne concerne pas les
            // licences ATE / ATC : ces options sont désactivées, comme sur
            // l'ancien formulaire de création.
            function filtrerTypesLicence() {
                var typeDemande = $('#licence_type_demande_id').val();
                var typesExclus = ['ATE', 'ATC'];

                $('#licence_type_licence_id option').each(function () {
                    var $option = $(this);

                    if (!$option.val()) {
                        return;
                    }

                    var exclu = typeDemande === '7' && typesExclus.indexOf($option.data('nom')) !== -1;
                    $option.prop('disabled', exclu);
                });

                $('#licence_type_licence_id').trigger('change.select2');
            }

            $('#licence_type_demande_id').on('change', filtrerTypesLicence);
            filtrerTypesLicence();

            $licenceModal.on('hidden.bs.modal', function () {
                $('#licenceApplicationForm')[0].reset();
                $('#licenceApplicationForm').find('.is-invalid').removeClass('is-invalid');
                $('#licenceApplicationForm').find('.invalid-feedback').text('');
                $licenceSelects.val(null).trigger('change');
            });

            $('#licenceApplicationForm').on('submit', function (event) {
                event.preventDefault();

                var $submitBtn = $('#licenceSubmitBtn');
                $submitBtn.prop('disabled', true)
                    .html('<i class="fas fa-spinner fa-spin"></i> @lang("trans.sending")');

                $.ajax({
                    url: $(this).attr('action'),
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    data: $(this).serialize(),
                    success: function (response) {
                        toastr.success(response.message || "@lang('trans.license_application_created')");

                        // Création : le demandeur poursuit directement sur le
                        // formulaire de sa nouvelle demande (vols, documents,
                        // expériences…), comme pour une autorisation.
                        window.location.href = response.redirect_url;
                    },
                    error: function (xhr) {
                        $submitBtn.prop('disabled', false)
                            .html('<i class="fas fa-paper-plane"></i> @lang("trans.create")');

                        var payload = xhr.responseJSON || {};
                        var errors = payload.errors || {};

                        if (xhr.status === 422 && Object.keys(errors).length > 0) {
                            $.each(errors, function (field, messages) {
                                $('[name="' + field + '"]').addClass('is-invalid');

                                if (messages[0]) {
                                    toastr.error(messages[0]);
                                }
                            });

                            return;
                        }

                        if (payload.message) {
                            toastr.error(payload.message);

                            return;
                        }

                        toastr.error("@lang('trans.error_occurred')");
                    }
                });
            });
        });
    </script>
@endpush
