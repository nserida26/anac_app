{{-- Scripts partagés des actions de workflow (liste + fiche). --}}
<script>
    $(document).ready(function() {
        // Les Select2 des modales métier : initialisés une fois, la modale est
        // déjà dans le DOM (plus de conteneur DataTables à attendre).
        initSelect2();

        // Gestion des modals d'annotation
        setupAnnotationModals();

        // Gestion des soumissions de formulaires
        setupFormSubmissions();
    });

    // Initialiser tous les Select2 des modales métier
    function initSelect2() {
        if (!$.fn.select2) {
            return;
        }

        $('.select2-dg-options').each(function() {
            if ($(this).length > 0) {
                $(this).select2({
                    theme: 'bootstrap4',
                    placeholder: $(this).data('placeholder') || "Sélectionnez...",
                    allowClear: true,
                    width: '100%',
                    dropdownParent: $(this).closest('.modal')
                });
            }
        });
    }

    function setupAnnotationModals() {
        // Modal unique de transfert : SRTA ou directions
        $('#annotationModal').on('show.bs.modal', function(event) {
            const button = $(event.relatedTarget);
            const demandeId = button.data('demande-id');
            const demandeCode = button.data('demande-code');
            const $form = $('#annotationForm');

            $form.find('input.transfer-mode, input.transfer-direction').prop('checked', false);
            $form.find('input[name="action"]').val('dta_annoter');
            $form.find('.anac-choice, .anac-check-chip').removeClass('is-selected is-checked');
            $('#transferDirectionsPanel').prop('hidden', true);
            $('#transferError').prop('hidden', true).text('');

            $('#annotationDemandeId').val(demandeId);
            if (demandeCode) {
                $('#annotationModalLabel').html(
                    `<i class="fas fa-paper-plane mr-2"></i>@lang("trans.transfer_application") - @lang("trans.application") ${demandeCode}`
                );
            }

            initSummernote('#points');
        });

        // Le choix « directions » dévoile la sélection des directions.
        $(document).on('change', '#annotationForm input.transfer-mode', function() {
            const isDirections = this.value === 'directions';

            $('#annotationForm .anac-choice').removeClass('is-selected');
            $(this).closest('.anac-choice').addClass('is-selected');
            $('#transferDirectionsPanel').prop('hidden', !isDirections);
            $('#transferError').prop('hidden', true).text('');
        });

        // Retour visuel des pastilles de directions.
        $(document).on('change', '#annotationForm input.transfer-direction', function() {
            $(this).closest('.anac-check-chip').toggleClass('is-checked', this.checked);
        });

        // Modal d'annotation DG
        $('#dgAnnotationModal').on('show.bs.modal', function(event) {
            const button = $(event.relatedTarget);
            const demandeId = button.data('demande-id');
            const demandeCode = button.data('demande-code');

            $('#dgAnnotationDemandeId').val(demandeId);
            if (demandeCode) {
                $('#dgAnnotationModalLabel').html(
                    `<i class="fas fa-user-tie mr-2"></i>@lang("trans.dg_annotation") - @lang("trans.application") ${demandeCode}`
                );
            }

            resetSelect2('#dgAnnotationOptions');
        });

        // Nettoyage des modals à la fermeture
        $('.modal').on('hidden.bs.modal', function() {
            $(this).find('textarea.summernote').each(function() {
                if ($(this).data('summernote')) {
                    $(this).summernote('destroy');
                }
            });

            $(this).find('select.select2-dg-options').val(null).trigger('change');
            $(this).find('input.transfer-mode, input.transfer-direction, input[name="destination_mode"]')
                .prop('checked', false);
            $(this).find('.anac-choice, .anac-check-chip').removeClass('is-selected is-checked');
            $(this).find('#transferDirectionsPanel').prop('hidden', true);
        });
    }

    function initSummernote(selector) {
        $(selector).summernote({
            height: 150,
            placeholder: '@lang("trans.enter_points")',
            toolbar: [
                ['style', ['bold', 'italic', 'underline']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['insert', ['link']],
                ['view', ['fullscreen', 'codeview']]
            ],
            callbacks: {
                onInit: function() {
                    $(selector).data('summernote', true);
                }
            }
        });
    }

    function resetSelect2(selector) {
        setTimeout(() => {
            if (!$.fn.select2) {
                return;
            }

            $(selector).select2({
                theme: 'bootstrap4',
                placeholder: $(selector).data('placeholder') || "@lang('trans.select_options')",
                allowClear: true,
                width: '100%',
                dropdownParent: $(selector).closest('.modal')
            });
        }, 100);
    }

    function setupFormSubmissions() {
        // Transfert : SRTA (dta_annoter) ou directions (service_annoter)
        $('#annotationForm').submit(function(e) {
            e.preventDefault();

            const form = this;
            const mode = form.querySelector('input.transfer-mode:checked');
            const directions = Array.from(form.querySelectorAll('input.transfer-direction:checked'))
                .map(input => input.value);
            const $error = $('#transferError');

            if (!mode) {
                $error.text('@lang("trans.transfer_error_destination")').prop('hidden', false);
                form.querySelector('input.transfer-mode').focus();
                return false;
            }

            if (mode.value === 'directions' && directions.length === 0) {
                $error.text('@lang("trans.transfer_error_direction")').prop('hidden', false);
                form.querySelector('input.transfer-direction').focus();
                return false;
            }

            $error.prop('hidden', true).text('');
            form.querySelector('input[name="action"]').value =
                mode.value === 'srta' ? 'dta_annoter' : 'service_annoter';

            submitForm(form, mode.value === 'srta'
                ? '@lang("trans.transfer_success")'
                : '@lang("trans.annotation_success")', {
                directions: mode.value === 'srta' ? [] : directions
            });
        });

        // Formulaire d'annotation DG
        $('#dgAnnotationForm').submit(function(e) {
            e.preventDefault();
            submitForm(this, '@lang("trans.dg_annotation_success")');
        });

    }

    function promptAutorisationAnnulee(formId, inputId) {
        if (!confirm('@lang("trans.confirm_dta_validation")')) {
            return false;
        }

        const numero = prompt("@lang('trans.autorisation_annulee_prompt')", '');
        if (numero === null) {
            return false;
        }

        document.getElementById(inputId).value = numero.trim();
        document.getElementById(formId).submit();
    }

    function promptResetStage(formId, motifInputId, confirmMessage) {
        if (!confirm(confirmMessage)) {
            return false;
        }

        const motif = prompt("@lang('trans.enter_motif')", '');
        if (motif === null) {
            return false;
        }

        document.getElementById(motifInputId).value = motif.trim();
        document.getElementById(formId).submit();
    }

    function submitForm(form, successMessage, options) {
        const $form = $(form);
        const extra = options || {};

        // Les formulaires Select2 exigent une sélection ; le transfert envoie
        // ses directions calculées depuis les cases à cocher.
        if (!extra.directions) {
            const selectedValues = $form.find('select').val();

            if (!selectedValues || selectedValues.length === 0) {
                toastr.error('@lang("trans.select_at_least_one_option")');
                return false;
            }
        }

        const $submitBtn = $form.find('button[type="submit"]');
        $submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> @lang("trans.sending")');

        const demandeId = $form.find('input[name="id"]').val();
        const url = "{{ route('update-state', ':id') }}".replace(':id', demandeId);
        const formData = new FormData($form[0]);

        (extra.directions || []).forEach(function(direction) {
            formData.append('directions[]', direction);
        });

        $.ajax({
            url: url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                toastr.success(successMessage);
                $form.closest('.modal').modal('hide');
                setTimeout(() => window.location.reload(), 1000);
            },
            error: function(xhr) {
                handleAjaxError(xhr);
                $submitBtn.prop('disabled', false).html($submitBtn.data('original-text'));
            }
        });
    }

    function handleAjaxError(xhr) {
        let errorMessage = '@lang("trans.error_occurred")';

        if (xhr.status === 419 || xhr.status === 401) {
            errorMessage = '@lang("trans.session_expired")';
            if (confirm('@lang("trans.refresh_page")')) {
                window.location.reload();
            }
        } else if (xhr.status === 403) {
            errorMessage = '@lang("trans.access_denied")';
        } else if (xhr.responseJSON && xhr.responseJSON.message) {
            errorMessage = xhr.responseJSON.message;
        }

        toastr.error(errorMessage);
    }

    // Fonctions pour les modals de rejet et achievement
    window.openAchievementModal = function(table, id) {
        $('#achievementId').val(id);
        $('#achievementTable').val(table);
        $('#achievementModal').modal('show');
    };

    window.openRejectionModal = function(table, id, code) {
        $('#rejectionId').val(id);
        $('#rejectionTable').val(table);
        $('#rejectionMotif').val('');
        $('#rejectionMotifCount').text('0');
        $('#rejectionError').prop('hidden', true).text('');
        $('#rejectionSubmitBtn').prop('disabled', false)
            .html('<i class="fas fa-ban mr-1"></i>@lang("trans.reject_application")');

        $('#rejectionModalLabel').html(
            `<i class="fas fa-ban mr-2"></i>@lang("trans.reject_application")${code ? ' - ' + code : ''}`
        );

        $('#rejectionModal').modal('show');
    };

    window.openRetraitModalWithData = function(demandeId, code, directions) {
        $('#retraitDemandeId').val(demandeId);
        $('#retraitDemandeCode').text(code);

        let directionsHtml = '';
        directions.forEach(function(direction) {
            directionsHtml += `
                <div class="form-check mb-2">
                    <input class="form-check-input"
                           type="checkbox"
                           name="directions_to_remove[]"
                           value="${direction}"
                           id="dir-${direction}">
                    <label class="form-check-label" for="dir-${direction}">
                        <span class="badge badge--info p-2">
                            ${direction.toUpperCase()}
                        </span>
                    </label>
                </div>
            `;
        });

        $('#retraitDirectionsList').html(directionsHtml);
        $('#retraitDirectionsModal').modal('show');
    };

    // Gestion de la soumission du formulaire de retrait
    $('#retraitDirectionsForm').submit(function(e) {
        e.preventDefault();

        const checkedBoxes = $(this).find('input[name="directions_to_remove[]"]:checked');

        if (checkedBoxes.length === 0) {
            toastr.error('@lang("trans.select_at_least_one_direction")');
            return false;
        }

        if (!confirm('@lang("trans.confirm_directions_removal")')) {
            return false;
        }

        const $form = $(this);
        const $submitBtn = $('#submitRetraitBtn');
        const demandeId = $('#retraitDemandeId').val();
        const url = "{{ route('update-state', ':id') }}".replace(':id', demandeId);

        $submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> @lang("trans.sending")');

        $.ajax({
            url: url,
            type: 'POST',
            data: $form.serialize(),
            success: function(response) {
                toastr.success('@lang("trans.directions_removed_success")');
                $('#retraitDirectionsModal').modal('hide');
                setTimeout(() => window.location.reload(), 1000);
            },
            error: function(xhr) {
                handleAjaxError(xhr);
                $submitBtn.prop('disabled', false).html('<i class="fas fa-file-import"></i> @lang("trans.confirm_removal")');
            }
        });
    });

    // Nettoyer le modal à la fermeture
    $('#retraitDirectionsModal').on('hidden.bs.modal', function() {
        $(this).find('input[name="directions_to_remove[]"]').prop('checked', false);
        $(this).find('#motif_retrait').val('');
    });

    window.submitAchievementForm = function() {
        const motif = $('#achievementMotif').val();

        if (!motif.trim()) {
            toastr.error('@lang("trans.enter_motif")');
            return;
        }

        if (confirm('@lang("trans.confirm_achievement")')) {
            const formData = $('#achievementForm').serialize();
            const demandeId = $('#achievementId').val();
            const url = "{{ route('dir.achiever', ':id') }}".replace(':id', demandeId);

            $.ajax({
                url: url,
                type: 'POST',
                data: formData,
                success: function(response) {
                    toastr.success('@lang("trans.achievement_success")');
                    $('#achievementModal').modal('hide');
                    setTimeout(() => window.location.reload(), 1000);
                },
                error: function(xhr) {
                    handleAjaxError(xhr);
                }
            });
        }
    };

    // Compteur de caractères du motif de rejet.
    $(document).on('input', '#rejectionMotif', function() {
        $('#rejectionMotifCount').text(this.value.length);
    });

    window.submitRejectionForm = function() {
        const $motif = $('#rejectionMotif');
        const motif = $.trim($motif.val());
        const $error = $('#rejectionError');
        const $btn = $('#rejectionSubmitBtn');

        if (motif.length < 10) {
            $error.text(@json(__('trans.rejection_error_motif'))).prop('hidden', false);
            $motif.trigger('focus');
            return;
        }

        $error.prop('hidden', true).text('');
        $btn.prop('disabled', true)
            .html('<i class="fas fa-spinner fa-spin mr-1"></i>@lang("trans.sending")');

        $.ajax({
            url: "{{ route('dir.rejeter', ':id') }}".replace(':id', $('#rejectionId').val()),
            type: 'POST',
            data: $('#rejectionForm').serialize(),
            success: function(response) {
                toastr.success('@lang("trans.rejection_success")');
                $('#rejectionModal').modal('hide');
                setTimeout(() => window.location.reload(), 1000);
            },
            error: function(xhr) {
                handleAjaxError(xhr);
                $btn.prop('disabled', false)
                    .html('<i class="fas fa-ban mr-1"></i>@lang("trans.reject_application")');
            }
        });
    };
</script>

@include('dir.demandeAutorisations.partials.reset-modal')
