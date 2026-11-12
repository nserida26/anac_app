{{-- Scripts partagés des actions de workflow (liste + fiche). --}}
<script>
    // Depuis l'espace DG, la modale de transfert envoie le dossier à la DTA ou à la SRTA.
    const isDgTransfer = {{ auth()->check() && auth()->user()->hasRole('dg') ? 'true' : 'false' }};

    $(document).ready(function() {
        // Gestion des modals d'annotation
        setupAnnotationModals();

        // Gestion des soumissions de formulaires
        setupFormSubmissions();
    });

    function setupAnnotationModals() {
        // Modal unique de transfert : SRTA ou directions
        $('#annotationModal').on('show.bs.modal', function(event) {
            const button = $(event.relatedTarget);
            const demandeId = button.data('demande-id');
            const demandeCode = button.data('demande-code');
            const $form = $('#annotationForm');

            $form.find('input.transfer-mode').prop('checked', false);
            $form.find('input[name="action"]').val(isDgTransfer ? 'dg_annoter' : 'dta_annoter');
            $form.find('.anac-choice').removeClass('is-selected');
            resetTransferDirections($form);
            // Les directions déjà destinataires restent visibles, cochées et figées.
            lockTransferredDirections($form, button.data('directions') || []);
            // SRTA déjà annotée : destination figée, seules les directions restent disponibles.
            lockAlreadyAnnotatedSrta($form, Number(button.data('srta-annotated')) === 1);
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

            // DG : DTA (dg_annoter) ou SRTA (dg_annoter_admin).
            if (isDgTransfer) {
                $('#annotationForm input[name="action"]').val(
                    this.value === 'srta' ? 'dg_annoter_admin' : 'dg_annoter'
                );
            }
        });

        // Retour visuel des pastilles de directions.
        $(document).on('change', '#annotationForm input.transfer-direction', function() {
            $(this).closest('.anac-check-chip').toggleClass('is-checked', this.checked);
        });

        // Nettoyage des modals à la fermeture
        $('.modal').on('hidden.bs.modal', function() {
            $(this).find('textarea.summernote').each(function() {
                if ($(this).data('summernote')) {
                    $(this).summernote('destroy');
                }
            });

            $(this).find('input.transfer-mode, input[name="destination_mode"]')
                .prop('checked', false);
            $(this).find('.anac-choice').removeClass('is-selected');
            lockAlreadyAnnotatedSrta($(this), false);
            resetTransferDirections($(this));
            $(this).find('#transferDirectionsPanel').prop('hidden', true);
        });
    }

    /**
     * Remet les pastilles de directions dans leur état sélectionnable.
     *
     * @param {jQuery} $form Formulaire de transfert.
     */
    function resetTransferDirections($form) {
        $form.find('input.transfer-direction').prop({ checked: false, disabled: false });
        $form.find('.anac-check-chip').removeClass('is-checked is-locked');
        $form.find('.anac-check-chip__badge').prop('hidden', true);
    }

    /**
     * Fige le choix SRTA lorsque la DTA a déjà annoté le dossier à la SRTA.
     *
     * @param {jQuery} $scope      Modale ou formulaire de transfert.
     * @param {boolean} isAnnotated Vrai si la SRTA est déjà destinataire.
     */
    function lockAlreadyAnnotatedSrta($scope, isAnnotated) {
        const $input = $scope.find('input.transfer-mode[value="srta"]');
        const $choice = $input.closest('.anac-choice');

        $input.prop('disabled', isAnnotated);
        $choice.toggleClass('is-locked', isAnnotated)
            .find('.anac-choice__badge').prop('hidden', !isAnnotated);
    }

    /**
     * Affiche les directions déjà destinataires : cochées, désactivées et badgées.
     *
     * @param {jQuery} $form      Formulaire de transfert.
     * @param {string[]} directions Directions déjà annotées sur la demande.
     */
    function lockTransferredDirections($form, directions) {
        directions.forEach(function(direction) {
            const $chip = $form.find('input.transfer-direction[value="' + direction + '"]')
                .prop({ checked: true, disabled: true })
                .closest('.anac-check-chip');

            $chip.addClass('is-checked is-locked')
                .find('.anac-check-chip__badge').prop('hidden', false);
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

    function setupFormSubmissions() {
        // Transfert : SRTA (dta_annoter) ou directions (service_annoter)
        $('#annotationForm').submit(function(e) {
            e.preventDefault();

            const form = this;
            const mode = form.querySelector('input.transfer-mode:checked');
            // Seules les nouvelles directions sont transmises : celles déjà
            // destinataires sont cochées mais désactivées, donc non soumises.
            const directions = Array.from(form.querySelectorAll('input.transfer-direction:checked:not(:disabled)'))
                .map(input => input.value);
            const $error = $('#transferError');

            if (!mode) {
                $error.text('@lang("trans.transfer_error_destination")').prop('hidden', false);
                form.querySelector('input.transfer-mode').focus();
                return false;
            }

            // DG : aucune direction à sélectionner, le commentaire reste facultatif.
            if (isDgTransfer) {
                $error.prop('hidden', true).text('');
                form.querySelector('input[name="action"]').value =
                    mode.value === 'srta' ? 'dg_annoter_admin' : 'dg_annoter';

                submitForm(form, '@lang("trans.dg_annotation_success")', { directions: [] });
                return false;
            }

            if (mode.value === 'directions' && directions.length === 0) {
                // Toutes les pastilles disponibles sont déjà destinataires.
                $error.text('@lang("trans.transfer_error_no_new_direction")').prop('hidden', false);
                const available = form.querySelector('input.transfer-direction:not(:disabled)');
                if (available) {
                    available.focus();
                }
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

    /**
     * Construit une pastille de retrait (même rendu que les chips de transfert).
     *
     * @param {string} value Code du destinataire ('srta', 'dsv', ...).
     * @param {string} label Libellé affiché.
     * @returns {string} Markup de la pastille.
     */
    function retraitChip(value, label) {
        return `
            <label class="anac-check-chip">
                <input type="checkbox" class="retrait-target" name="directions_to_remove[]" value="${value}">
                <span>${label}</span>
            </label>
        `;
    }

    window.openRetraitModalWithData = function(demandeId, code, directions, srtaAnnotated) {
        $('#retraitDemandeId').val(demandeId);
        $('#retraitDemandeCode').text(code ? ' - ' + code : '');
        $('#retraitError').prop('hidden', true).text('');

        // Seuls les destinataires actuels du dossier sont proposés au retrait :
        // la SRTA si elle est annotée, puis les directions réellement annotées.
        const knownDirections = ['dsv', 'dsna', 'dsad', 'dsf'];
        const holders = srtaAnnotated ? ['srta'] : [];
        (directions || []).forEach(function(direction) {
            if (knownDirections.indexOf(direction) !== -1 && holders.indexOf(direction) === -1) {
                holders.push(direction);
            }
        });

        let chipsHtml = '';
        holders.forEach(function(holder) {
            chipsHtml += retraitChip(holder, holder.toUpperCase());
        });

        $('#retraitDirectionsList').html(chipsHtml);
        $('#retraitDirectionsModal').modal('show');
    };

    // Retour visuel des pastilles de retrait.
    $(document).on('change', '#retraitDirectionsForm .retrait-target', function() {
        $(this).closest('.anac-check-chip').toggleClass('is-checked', this.checked);
    });

    // Gestion de la soumission du formulaire de retrait
    $('#retraitDirectionsForm').submit(function(e) {
        e.preventDefault();

        const $form = $(this);
        const $error = $('#retraitError');
        const checkedBoxes = $form.find('.retrait-target:checked');

        if (checkedBoxes.length === 0) {
            $error.text('@lang("trans.retrait_error_no_selection")').prop('hidden', false);
            return false;
        }

        if (!confirm('@lang("trans.retrait_confirm")')) {
            return false;
        }

        $error.prop('hidden', true).text('');

        const $submitBtn = $('#submitRetraitBtn');
        const demandeId = $('#retraitDemandeId').val();
        const url = "{{ route('update-state', ':id') }}".replace(':id', demandeId);

        $submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> @lang("trans.sending")');

        $.ajax({
            url: url,
            type: 'POST',
            data: $form.serialize(),
            success: function(response) {
                toastr.success('@lang("trans.retrait_success")');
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
        $(this).find('.retrait-target').prop('checked', false);
        $(this).find('.anac-check-chip').removeClass('is-checked');
        $(this).find('#motif_retrait').val('');
        $(this).find('#retraitError').prop('hidden', true).text('');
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
