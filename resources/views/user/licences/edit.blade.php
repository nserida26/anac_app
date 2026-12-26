{{-- Formulaire du dossier d'une demande de licence : demandeur, ou PEL à son étape ($modePel,
     DossierDemandeController::editPel). Les éléments passent par les routes user.* ou admin.dossier.*. --}}
@php
    $modePel = $modePel ?? false;
    $routeDossier = function (string $nom, ...$parametres) use ($modePel, $demande) {
        if (!$modePel) {
            return route('user.' . $nom, ...$parametres);
        }
        // Côté PEL, l'ajout porte la demande dans l'adresse (hors catalogues de centres).
        $parDemande = str_starts_with($nom, 'store_') && !in_array($nom, ['store_centres', 'store_mcentres'], true);

        return $parDemande ? route('admin.dossier.' . $nom, $demande->id) : route('admin.dossier.' . $nom, ...$parametres);
    };
@endphp
<x-app-user-layout :title="__('trans.edit_application')" page-icon="fas fa-id-card" :space="$modePel ? 'admin' : 'user'">

@push('css')
    <link rel="stylesheet" href="{{ asset('assets/admin/plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">

    <style>
        /* Boutons d'action en icônes (comme les espaces DTA et autorisations) :
           espacement régulier entre les actions d'une même ligne de tableau. */
        .anac-app .table td .anac-action {
            margin-right: 0.25rem;
        }

        .anac-app .table td .anac-action:last-child {
            margin-right: 0;
        }

        /* Actions disponibles dans l'en-tête de la fiche, comme la fiche DTA. */
        .anac-hero {
            position: relative;
        }

        .anac-hero__actions {
            position: absolute;
            top: 1rem;
            right: 1rem;
            display: flex;
            flex-wrap: wrap;
            gap: 0.35rem;
            justify-content: flex-end;
            max-width: 55%;
        }

        @media (max-width: 1199.98px) {
            .anac-hero__actions {
                position: static;
                max-width: none;
                justify-content: flex-start;
                margin-bottom: 1rem;
            }
        }

        /* Mobile : les tableaux défilent horizontalement (colonnes lisibles) au lieu
           d'être comprimées, et les cartes perdent leurs marges internes. */
        @media (max-width: 767.98px) {
            .anac-app .card-body {
                padding: 1rem 0.75rem;
            }

            .anac-app .table-responsive {
                -webkit-overflow-scrolling: touch;
            }

            .anac-app .table-responsive>.table {
                margin-bottom: 0;
                min-width: 34rem;
            }

            .anac-app .table-responsive>.table th,
            .anac-app .table-responsive>.table td {
                white-space: nowrap;
                font-size: 0.8rem;
                vertical-align: middle;
            }

            .anac-app .table-responsive>.table td .anac-action {
                margin-right: 0.15rem;
            }
        }
    </style>

    {{-- Thème des modales ANAC déjà utilisé par l'espace /dir. --}}
    @include('dir.partials.modals-theme')
@endpush

    @php
        // Envoi du dossier : aucune condition de contenu n'est exigée (ni pièce jointe,
        // ni qualification), la demande peut être envoyée à tout moment. Seul l'état du
        // workflow reste pris en compte pour l'affichage des actions.
        $etatEnvoi = $demande->etatDemande;
        $peutEnvoyer = $etatEnvoi && ! $etatEnvoi->demandeur_cree_demande;
    @endphp

    <div class="row justify-content-center">
        <div class="col-md-12">
            {{-- En-tête du dossier : même traitement que la page d'édition des autorisations. --}}
            <div class="card anac-hero">
                <div class="card-body">
                    @php
                        // Mêmes actions que la colonne « Actions » de la liste, sans y retourner.
                        $actionsModifiables = !$modePel && !optional($demande->etatDemande)->demandeur_cree_demande;
                        $actionsNonPaye = !$modePel && !optional($demande->etatDemande)->demandeur_payer
                            && !optional($demande->etatDemande)->compagnie_payer;
                        $actionsProblemes = !$modePel && $demande->has_issues
                            && optional($demande->etatDemande)->demandeur_cree_demande
                            && !optional($demande->etatDemande)->pel_valider;
                    @endphp

                    <div class="anac-hero__actions">
                        {{-- Détails de la demande --}}
                        <button type="button" class="btn btn-sm anac-action anac-action--blue"
                            data-toggle="modal" data-target="#detailsModal-{{ $demande->id }}"
                            title="@lang('trans.action_details_title')"
                            aria-label="@lang('trans.action_details_title')">
                            <i class="fas fa-info-circle" aria-hidden="true"></i>
                        </button>

                        @if ($modePel)
                            <a href="{{ route('demandes.show', $demande->id) }}" class="btn btn-sm anac-action anac-action--grey"
                                title="@lang('trans.retour_fiche')" aria-label="@lang('trans.retour_fiche')">
                                <i class="fas fa-arrow-left" aria-hidden="true"></i>
                            </a>
                        @endif

                        @if ($actionsModifiables)
                            {{-- Changement du type de demande / de licence, sans quitter la fiche. --}}
                            <button type="button" class="btn btn-sm anac-action anac-action--yellow"
                                data-toggle="modal" data-target="#licenceTypeModal"
                                data-id="{{ $demande->id }}"
                                data-type-demande="{{ $demande->type_demande_id }}"
                                data-type-licence="{{ $demande->type_licence_id }}"
                                title="@lang('trans.edit_application')"
                                aria-label="@lang('trans.edit_application')">
                                <i class="fas fa-exchange-alt" aria-hidden="true"></i>
                            </button>

                            {{-- Envoi du dossier : aucune condition de contenu n'est exigée,
                                 le bouton est toujours actif ; la modale de confirmation
                                 reprend le récapitulatif. --}}
                            <button type="button" class="btn btn-sm anac-action anac-action--green"
                                data-toggle="modal" data-target="#sendModal-{{ $demande->id }}"
                                title="@lang('trans.action_send_title')"
                                aria-label="@lang('trans.action_send_title')">
                                <i class="fas fa-paper-plane" aria-hidden="true"></i>
                            </button>

                            {{-- Suppression de la demande --}}
                            <button type="button" class="btn btn-sm anac-action anac-action--red"
                                data-toggle="modal" data-target="#deleteModal-{{ $demande->id }}"
                                title="@lang('trans.action_delete_title')"
                                aria-label="@lang('trans.action_delete_title')">
                                <i class="fas fa-trash" aria-hidden="true"></i>
                            </button>
                        @endif

                        @if ($demande->paiement && $actionsNonPaye)
                            <a href="{{ route('user.licences.pay', $demande->paiement->id) }}"
                                class="btn btn-sm anac-action anac-action--blue"
                                title="@lang('trans.pay')" aria-label="@lang('trans.pay')">
                                <i class="fas fa-credit-card" aria-hidden="true"></i>
                            </a>
                        @endif

                        @if ($demande->facture && $actionsNonPaye)
                            <button type="button" class="btn btn-sm anac-action anac-action--yellow"
                                title="@lang('trans.invoice')" aria-label="@lang('trans.invoice')"
                                onclick="openPdfModal('{{ asset('/uploads/' . $demande->facture->facture) }}')">
                                <i class="fas fa-file-invoice-dollar" aria-hidden="true"></i>
                            </button>
                        @endif

                        @if (!$modePel && $demande->authentificationDisponible())
                            <a href="{{ route('user.imprimer', $demande->id) }}"
                                class="btn btn-sm anac-action anac-action--yellow"
                                target="_blank" rel="noopener"
                                title="@lang('trans.print_authentication')"
                                aria-label="@lang('trans.print_authentication')">
                                <i class="fas fa-id-card" aria-hidden="true"></i>
                            </a>
                        @endif

                        @if (!$modePel && in_array(optional($demande->typeDemande)->id, [7]) && !empty($demande->validation))
                            <a href="{{ route('user.validation', $demande->validation) }}"
                                class="btn btn-sm anac-action anac-action--yellow"
                                target="_blank" rel="noopener"
                                title="@lang('trans.print_validation')"
                                aria-label="@lang('trans.print_validation')">
                                <i class="fas fa-print" aria-hidden="true"></i>
                            </a>
                        @endif

                        @if ($actionsProblemes)
                            <button type="button" class="btn btn-sm anac-action anac-action--pink"
                                data-toggle="modal" data-target="#issuesModal-{{ $demande->id }}"
                                title="@lang('trans.view_issues')" aria-label="@lang('trans.view_issues')">
                                <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
                            </button>
                        @endif
                    </div>
                    <span class="anac-hero__eyebrow">
                        <i class="fas fa-shield-alt"></i> @lang('trans.type_demande')
                    </span>

                    <h1 class="anac-hero__title">
                        {{ LaravelLocalization::getCurrentLocale() === 'fr' ? $demande->typeDemande->nom_fr : $demande->typeDemande->nom_en }}
                    </h1>

                    <p class="anac-hero__subtitle">{{ $demande->typeLicence->nom }}</p>

                    <div class="anac-hero__meta">
                        <span class="anac-hero__chip">
                            <i class="fas fa-user-tie"></i>
                            <span class="anac-hero__label">@lang('trans.applicant')</span>
                            {{ optional($demande->demandeur)->np ?? 'N/A' }}
                        </span>

                        <span class="anac-hero__chip">
                            <i class="fas fa-calendar-alt"></i>
                            <span class="anac-hero__label">@lang('trans.request_date')</span>
                            {{ $demande->date ? \Carbon\Carbon::parse($demande->date)->format('d/m/Y') : 'N/A' }}
                        </span>

                        <span class="anac-hero__chip">
                            <i class="fas fa-hashtag"></i>
                            <span class="anac-hero__label">@lang('trans.code')</span>
                            {{ $demande->code ?? 'N/A' }}
                        </span>

                        <span class="anac-hero__chip">
                            <i class="fas fa-info-circle"></i>
                            <span class="anac-hero__label">@lang('trans.status')</span>
                            @lang('trans.workflow_status_' . $demande->etat_workflow)
                        </span>
                    </div>

                </div>
            </div>

                @if (!in_array($demande->typeDemande->id, [1,8]))
                    @include('user.licences.partials.edit.licence')
                @endif
                @if (!in_array($demande->typeDemande->id, [5, 6, 9, 8]))
                    @include('user.licences.partials.edit.qualifications')
                @endif
                <!----->
                @if (!in_array($demande->typeDemande->id, [2, 4, 6, 9]))
                    @include('user.licences.partials.edit.aptitude-medicale')
                @endif

                @if (
                    !in_array($demande->typeDemande->id, [5, 6, 9, 8]) &&
                        in_array($demande->typeLicence->id, [27, 28, 29, 30, 31, 32, 32, 39]))
                    @include('user.licences.partials.edit.experiences')
                @endif
                @if (!in_array($demande->typeDemande->id, [2, 4, 5, 9, 8]) && !in_array($demande->typeLicence->id, [36, 37, 38, 39]))
                    @include('user.licences.partials.edit.competences')
                @endif
                @if (
                    !in_array($demande->typeDemande->id, [5, 6, 9, 8]) &&
                        in_array($demande->typeLicence->id, [27, 28, 29, 30, 31, 32, 32, 39]))
                    @include('user.licences.partials.edit.entrainement')
                @endif

                @if (in_array($demande->typeDemande->id, [1, 3, 7, 8,10]))
                    @include('user.licences.partials.edit.formations')
                    {{-- Interupptions --}}
                    @include('user.licences.partials.edit.interruptions')

                    @if (in_array($demande->typeLicence->id, [37, 38]))
                        {{-- Expérience en maintenance d'aéronefs --}}
                        @include('user.licences.partials.edit.maintenance')
                    @endif

                    {{-- Employeurs --}}

                    @include('user.licences.partials.edit.employeurs')
                    {{-- --}}
                @endif

                @include('user.licences.partials.edit.documents')

                {{-- Envoi du dossier : bouton désactivé avec message tant que les conditions minimales manquent. --}}
                @unless ($modePel)
                    @include('user.licences.partials.edit.submit')
                @endunless



        </div>
    </div>

    <div class="modal fade" id="centerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nouveau centre</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="centerForm">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="libelle_centre" class="form-label">Nom <span
                                    class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="libelle_centre" name="libelle" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                        <button type="submit" class="btn btn-primary" id="savecenterBtn">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="modal fade" id="centerMedicalModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nouvelle centre médical</h5>
                    <button type="button" class="btn-close" data-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="centerMedicalForm">
                        @csrf
                        <div class="mb-3">
                            <label for="libelle" class="form-label">Nom <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="libelle" name="libelle" required>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
                    <button type="button" class="btn btn-primary" id="saveMedicalCenterBtn">Enregistrer</button>
                </div>
            </div>
        </div>
    </div>


@push('script')
    <script src="{{ asset('assets/admin/plugins/sweetalert2-10/sweetalert2.all.min.js') }}"></script>
    <!-- Select2 -->
    <script src="{{ asset('assets/admin/plugins/select2/js/select2.full.min.js') }}"></script>
@endpush
@push('custom')
    <script>
        $(function() {
            //Initialize Select2 Elements
            $('.select2').select2()

        });
        /**
         * Branche une carte « tableau + modale d'ajout/modification + validation + suppression par modale ».
         *
         * @param {Object} options Configuration de la carte.
         * @param {string} options.form          Sélecteur du formulaire de la modale.
         * @param {string} options.modal         Sélecteur de la modale.
         * @param {string} options.errors        Sélecteur du bandeau d'erreurs.
         * @param {string} options.submit        Sélecteur du bouton de validation.
         * @param {string} options.cancel        Sélecteur du bouton d'annulation.
         * @param {string} options.editId        Sélecteur du champ caché portant l'identifiant en édition.
         * @param {string} options.title         Sélecteur du titre de la modale.
         * @param {string} options.addTrigger    Sélecteur des boutons « Ajouter ».
         * @param {string} options.editTrigger   Sélecteur des boutons « Modifier ».
         * @param {string} options.deleteTrigger Sélecteur des boutons « Supprimer ».
         * @param {string} options.deleteModal   Sélecteur de la modale de suppression.
         * @param {string} options.deleteId      Sélecteur du champ caché de la modale de suppression.
         * @param {string} options.deleteError   Sélecteur du bandeau d'erreurs de suppression.
         * @param {string} options.deleteConfirm Sélecteur du bouton de confirmation.
         * @param {Array}  options.requiredFields Champs obligatoires : { name, selector, label }.
         * @param {string} options.storeUrl      URL de création.
         * @param {Function} options.updateUrl   (id) => URL de mise à jour.
         * @param {Function} options.destroyUrl  (id) => URL de suppression.
         * @param {Function} [options.fill]          Remplit la modale depuis le bouton « Modifier ».
         * @param {Function} [options.afterFill]     Appelé après le remplissage (champs conditionnels).
         * @param {Function} [options.deleteContext] Remplit la modale de suppression.
         */
        function initCardCrud(options) {
            const libelleAjouter = @json(__('trans.add'));
            const libelleModifier = @json(__('trans.update'));
            const libelleSupprimer = @json(__('trans.destroy'));
            const messageRequis = @json(__('trans.required'));
            const urlCourante = "{{ url()->current() }}";
            const jeton = '{{ csrf_token() }}';

            const $form = $(options.form);
            const $modal = $(options.modal);
            const $errors = $(options.errors);
            const $submit = $(options.submit);
            const $editId = $(options.editId);

            function clearErrors() {
                $errors.addClass('d-none').empty();
                $form.find('.is-invalid').removeClass('is-invalid');
            }

            function displayErrors(messages) {
                if (!messages.length) {
                    return;
                }

                $errors.removeClass('d-none')
                    .html('<ul class="mb-0 pl-3">' + messages.map((message) => '<li>' + message + '</li>').join('') + '</ul>');
            }

            function validate() {
                const messages = [];

                options.requiredFields.forEach(function(field) {
                    if (($(field.selector).val() || '').toString().trim() === '') {
                        $(field.selector).addClass('is-invalid');
                        messages.push(field.label + ' : ' + messageRequis);
                    }
                });

                displayErrors(messages);

                return messages.length === 0;
            }

            $form.find('input, select, textarea').on('change input', function() {
                $(this).removeClass('is-invalid');
            });

            $(document).on('click', options.addTrigger, function() {
                $form[0].reset();
                $editId.val('');
                $(options.title).text(libelleAjouter);
                $submit.html('<i class="fas fa-plus"></i> ' + libelleAjouter);
                clearErrors();
                if (typeof options.afterFill === 'function') {
                    options.afterFill();
                }
                $modal.modal('show');
            });

            $(document).on('click', options.editTrigger, function() {
                const $declencheur = $(this);

                $form[0].reset();
                $editId.val($declencheur.data('id'));
                if (typeof options.fill === 'function') {
                    options.fill($declencheur);
                }
                if (typeof options.afterFill === 'function') {
                    options.afterFill();
                }
                $(options.title).text(libelleModifier);
                $submit.html('<i class="fas fa-save"></i> ' + libelleModifier);
                clearErrors();
                $modal.modal('show');
            });

            $(options.cancel).on('click', function() {
                $form[0].reset();
                $editId.val('');
                clearErrors();
            });

            $modal.on('shown.bs.modal', function() {
                $(this).find('.select2').select2({
                    theme: 'bootstrap4',
                    dropdownParent: $modal,
                    width: '100%'
                });
            });

            $form.submit(function(e) {
                e.preventDefault();
                clearErrors();

                if (!validate()) {
                    return;
                }

                const formData = new FormData(this);
                const isEdit = $editId.val() !== '';
                const url = isEdit ? options.updateUrl($editId.val()) : options.storeUrl;

                if (isEdit) {
                    formData.append('_method', 'PUT');
                }

                $submit.prop('disabled', true);

                $.ajax({
                    url: url,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function() {
                        // Retour direct à la page : l'alerte de succès s'affiche au-dessus de la carte.
                        window.location.href = urlCourante;
                    },
                    error: function(xhr) {
                        $submit.prop('disabled', false);

                        if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                            const messages = [];

                            Object.keys(xhr.responseJSON.errors).forEach(function(name) {
                                messages.push(xhr.responseJSON.errors[name].join(' '));

                                const cible = options.requiredFields.find((champ) => champ.name === name);
                                if (cible) {
                                    $(cible.selector).addClass('is-invalid');
                                }
                            });

                            displayErrors(messages);
                            return;
                        }

                        Swal.fire({
                            title: 'Erreur',
                            text: (xhr.responseJSON || {}).message || 'Une erreur est survenue',
                            icon: 'error'
                        });
                    }
                });
            });

            $(document).on('click', options.deleteTrigger, function() {
                const $declencheur = $(this);

                $(options.deleteId).val($declencheur.data('id'));
                if (typeof options.deleteContext === 'function') {
                    options.deleteContext($declencheur);
                }
                $(options.deleteError).addClass('d-none').empty();
                $(options.deleteConfirm).prop('disabled', false)
                    .html('<i class="fas fa-trash"></i> ' + libelleSupprimer);

                $(options.deleteModal).modal('show');
            });

            $(document).on('click', options.deleteConfirm, function() {
                const id = $(options.deleteId).val();
                const $btn = $(this);
                const htmlInitial = $btn.html();

                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

                $.ajax({
                    url: options.destroyUrl(id),
                    type: 'DELETE',
                    data: {
                        _token: jeton
                    },
                    success: function() {
                        window.location.href = urlCourante;
                    },
                    error: function(xhr) {
                        $(options.deleteError)
                            .removeClass('d-none')
                            .text((xhr.responseJSON || {}).message || 'Erreur lors de la suppression.');
                        $btn.prop('disabled', false).html(htmlInitial);
                    }
                });
            });
        }

        $(document).ready(function() {

            toggleValiditeField();



            $('#niveau').change(function() {
                toggleValiditeField();

            });

            function toggleValiditeField() {

                if (parseInt($('#niveau').val()) === 6) {

                    $('#validite_lang').val('').prop('disabled', true);
                } else {

                    $('#validite_lang').prop('disabled', false);
                }
            }
        });
    </script>
    <script>
        $(document).ready(function() {

            $(document).on('click', '#addCenterBtn1, #addCenterBtn2', function() {
                if ($('#centerModal').length) {
                    $('#centerModal').modal('show');
                } else {
                    console.error('Modal not found');
                }
            });

            $('#centerForm').submit(function(e) {
                e.preventDefault();

                $.ajax({
                    url: '{{ $routeDossier('store_centres') }}',
                    type: 'POST',
                    data: $(this).serialize(),
                    beforeSend: function() {
                        $('#savecenterBtn').prop('disabled', true).html(
                            '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Enregistrement...'
                        );
                    },
                    complete: function() {
                        $('#savecenterBtn').prop('disabled', false).html(
                            'Enregistrer');
                    },
                    success: function(response) {
                        $('#centerModal').modal('hide');
                        $('#centerForm')[0].reset();

                        Swal.fire({
                            icon: 'success',
                            title: 'Succès',
                            text: 'Centre ajouté avec succès',
                            timer: 2000
                        });
                        location.reload();


                    },
                    error: function(xhr) {
                        let errors = (xhr.responseJSON || {}).errors || {};
                        let errorMsg = (xhr.responseJSON || {}).message ||
                            'Une erreur est survenue';

                        if (Object.keys(errors).length > 0) {
                            errorMsg = '';
                            $.each(errors, function(key, value) {
                                errorMsg += value.join('<br>') + '<br>';
                            });
                        }

                        Swal.fire({
                            icon: 'error',
                            title: 'Erreur',
                            html: errorMsg
                        });
                    }
                });
            });


        });
        $(document).ready(function() {
            $('#addMedicalCenterBtn').click(function() {
                $('#centerMedicalModal').modal('show');
            });
            $('#saveMedicalCenterBtn').click(function() {
                $.ajax({
                    url: '{{ $routeDossier('store_mcentres') }}',
                    type: 'POST',
                    data: $('#centerMedicalForm').serialize(),
                    success: function(response) {

                        $('#centerMedicalModal').modal('hide');
                        $('#centerMedicalForm')[0].reset();

                        Swal.fire({
                            icon: 'success',
                            title: 'Succès',
                            text: 'Centre ajoutée avec succès',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    },
                    error: function(xhr) {
                        let errors = xhr.responseJSON.errors;
                        let errorMsg = '';

                        $.each(errors, function(key, value) {
                            errorMsg += value + '<br>';
                        });

                        Swal.fire({
                            icon: 'error',
                            title: 'Erreur',
                            html: errorMsg
                        });
                    }
                });
            });

        });
        $(document).ready(function() {
            // Soumission du formulaire avec AJAX
            /** Messages de validation du serveur, sinon le message générique fourni. */
            function messageErreur(xhr, messageParDefaut) {
                const erreurs = (xhr.responseJSON || {}).errors;

                return erreurs ? [].concat.apply([], Object.values(erreurs)).join(' ') : messageParDefaut;
            }

            $("#licenceForm").submit(function(e) {

                e.preventDefault();
                let formData = new FormData(this);

                $.ajax({
                    url: "{{ $routeDossier('store_licences') }}",
                    type: "POST",
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {


                        $("#licenceForm")[0].reset();
                        Swal.fire({
                            title: 'Succès',
                            icon: 'success',
                            text: response.success,
                            confirmButtonText: 'OK'
                        }).then(() => {
                            location.reload();
                        });

                    },
                    error: function(xhr) {
                        Swal.fire({
                            title: 'Erreur',
                            icon: 'error',
                            text: messageErreur(xhr, 'Une erreur est survenue lors de la création.'),
                        });
                    }
                });
            });

            // Modification de la licence avec AJAX
            $(".edit-licence").click(function() {
                let licenceId = $(this).data("id");
                $("#edit-form-licence-" + licenceId).toggle();
            });

            $(".update-licence").click(function(e) {
                e.preventDefault();
                let licenceId = $(this).data("id");
                let formData = new FormData($("#updateLicenceForm-" + licenceId)[0]);

                $.ajax({
                    url: "{{ $routeDossier('update_licences', ':id') }}".replace(':id', licenceId),
                    type: "POST",
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {

                        Swal.fire({
                            title: 'Succès',
                            icon: 'success',
                            text: 'Licence mise à jour avec succès !',
                            confirmButtonText: 'OK'
                        }).then(() => {
                            location.reload();
                        });

                    },
                    error: function(xhr) {
                        Swal.fire({
                            title: 'Erreur',
                            icon: 'error',
                            text: messageErreur(xhr, 'Une erreur est survenue lors de la mise à jour.'),
                        });
                    }
                });
            });

            // Suppression de la licence avec AJAX
            $(document).on("click", ".delete-licence", function() {
                let licenceId = $(this).data("id");
                let row = $(this).closest("tr");

                Swal.fire({
                    title: "Êtes-vous sûr ?",
                    text: "Cette action est irréversible !",
                    showCancelButton: true,
                    confirmButtonColor: "#d33",
                    cancelButtonColor: "#3085d6",
                    confirmButtonText: "Oui, supprimer !",
                    cancelButtonText: "Annuler"
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ $routeDossier('destroy_licences', ':id') }}".replace(
                                ':id', licenceId),
                            type: "DELETE",
                            data: {
                                _token: "{{ csrf_token() }}"
                            },
                            success: function() {
                                row.remove();
                                Swal.fire({
                                    title: 'Succès',
                                    icon: 'success',
                                    text: 'Licence supprimée !',
                                    confirmButtonText: 'OK'
                                }).then(() => {
                                    location.reload();
                                });
                            },
                            error: function() {
                                Swal.fire({
                                    title: 'Erreur',
                                    icon: 'error',
                                    text: 'Erreur lors de la suppression !',
                                });
                            }
                        });
                    }
                });
            });
        });
        $(document).ready(function() {
            // Soumission du formulaire avec AJAX
            // ── Carte FORMATIONS : ajout / modification dans une modale, validation incluse. ──
            const $formationForm = $('#formationForm');
            const $formationModal = $('#formationModal');

            const formationRequiredFields = [{
                    name: 'date_formation',
                    selector: '#formation_date_formation',
                    label: @json(__('trans.training_date'))
                },
                {
                    name: 'centre_formation_id',
                    selector: '#formation_centre_formation_id',
                    label: @json(__('trans.training_center'))
                },
                {
                    name: 'lieu',
                    selector: '#formation_lieu',
                    label: @json(__('trans.location'))
                },
            ];

            function clearFormationErrors() {
                $('#formationFormErrors').addClass('d-none').empty();
                $formationForm.find('.is-invalid').removeClass('is-invalid');
            }

            function displayFormationErrors(messages) {
                if (!messages.length) {
                    return;
                }

                $('#formationFormErrors').removeClass('d-none')
                    .html('<ul class="mb-0 pl-3">' + messages.map((message) => '<li>' + message + '</li>').join('') + '</ul>');
            }

            function validateFormationForm() {
                const messages = [];
                const isEdit = $('#formation_edit_id').val() !== '';

                formationRequiredFields.forEach(function(field) {
                    if (($(field.selector).val() || '').toString().trim() === '') {
                        $(field.selector).addClass('is-invalid');
                        messages.push(field.label + ' : ' + @json(__('trans.required')));
                    }
                });

                // Le justificatif n'est exigé qu'à la création (règle de validation du contrôleur).
                if (!isEdit && (!$('#formation_document')[0].files || $('#formation_document')[0].files.length === 0)) {
                    $('#formation_document').addClass('is-invalid');
                    messages.push(@json(__('trans.proof')) + ' : ' + @json(__('trans.required')));
                }

                displayFormationErrors(messages);

                return messages.length === 0;
            }

            $formationForm.find('input, select').on('change input', function() {
                $(this).removeClass('is-invalid');
            });

            $(document).on('click', '.add-formation', function() {
                $formationForm[0].reset();
                $('#formation_edit_id').val('');
                $('#formation_document').prop('required', true);
                $('#formationModalTitle').text(@json(__('trans.add')));
                $('#submitFormationBtn').html('<i class="fas fa-plus"></i> ' + @json(__('trans.add')));
                clearFormationErrors();
                $formationModal.modal('show');
            });

            $(document).on('click', '.edit-formation', function() {
                const $declencheur = $(this);

                $formationForm[0].reset();
                $('#formation_edit_id').val($declencheur.data('id'));
                $('#formation_date_formation').val($declencheur.data('date'));
                $('#formation_centre_formation_id').val($declencheur.data('centre')).trigger('change');
                $('#formation_lieu').val($declencheur.data('lieu'));
                $('#formation_document').prop('required', false);
                $('#formationModalTitle').text(@json(__('trans.update')));
                $('#submitFormationBtn').html('<i class="fas fa-save"></i> ' + @json(__('trans.update')));
                clearFormationErrors();
                $formationModal.modal('show');
            });

            $('#cancelFormationBtn').on('click', function() {
                $formationForm[0].reset();
                $('#formation_edit_id').val('');
                clearFormationErrors();
            });

            $formationModal.on('shown.bs.modal', function() {
                $(this).find('.select2').select2({
                    theme: 'bootstrap4',
                    dropdownParent: $formationModal,
                    width: '100%'
                });
            });

            $formationForm.submit(function(e) {
                e.preventDefault();
                clearFormationErrors();

                if (!validateFormationForm()) {
                    return;
                }

                const formData = new FormData(this);
                const isEdit = $('#formation_edit_id').val() !== '';
                const url = isEdit ?
                    "{{ $routeDossier('update_formations', '') }}/" + $('#formation_edit_id').val() :
                    "{{ $routeDossier('store_formations') }}";

                if (isEdit) {
                    formData.append('_method', 'PUT');
                }

                $('#submitFormationBtn').prop('disabled', true);

                $.ajax({
                    url: url,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function() {
                        // Retour direct à la page : l'alerte de succès s'affiche au-dessus de la carte.
                        window.location.href = "{{ url()->current() }}";
                    },
                    error: function(xhr) {
                        $('#submitFormationBtn').prop('disabled', false);

                        if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                            const messages = [];

                            Object.keys(xhr.responseJSON.errors).forEach(function(name) {
                                messages.push(xhr.responseJSON.errors[name].join(' '));

                                if (name === 'document') {
                                    $('#formation_document').addClass('is-invalid');
                                }

                                const cible = formationRequiredFields.find((champ) => champ.name === name);
                                if (cible) {
                                    $(cible.selector).addClass('is-invalid');
                                }
                            });

                            displayFormationErrors(messages);
                            return;
                        }

                        Swal.fire({
                            title: 'Erreur',
                            text: (xhr.responseJSON || {}).message || 'Une erreur est survenue',
                            icon: 'error'
                        });
                    }
                });
            });

            // Suppression d'une formation : confirmation dans une modale, sans SweetAlert.
            $(document).on('click', '.delete-formation', function() {
                const $declencheur = $(this);

                $('#formation-delete-id').val($declencheur.data('id'));
                $('#formation-delete-date').text($declencheur.data('date') || '—');
                $('#formation-delete-centre').text($declencheur.data('centre') || '—');
                $('#formationDeleteError').addClass('d-none').empty();
                $('#confirmFormationDelete').prop('disabled', false)
                    .html('<i class="fas fa-trash"></i> ' + @json(__('trans.destroy')));

                $('#formationDeleteModal').modal('show');
            });

            $(document).on('click', '#confirmFormationDelete', function() {
                const id = $('#formation-delete-id').val();
                const $btn = $(this);
                const htmlInitial = $btn.html();

                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

                $.ajax({
                    url: "{{ $routeDossier('destroy_formations', ':id') }}".replace(':id', id),
                    type: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function() {
                        window.location.href = "{{ url()->current() }}";
                    },
                    error: function(xhr) {
                        $('#formationDeleteError')
                            .removeClass('d-none')
                            .text((xhr.responseJSON || {}).message || 'Erreur lors de la suppression.');
                        $btn.prop('disabled', false).html(htmlInitial);
                    }
                });
            });
        });
        $(document).ready(function() {

            // Champs conditionnels de la carte « Qualifications » : c'est la
            // qualification sélectionnée qui décide des champs affichés dans le
            // modal. Tant qu'aucune qualification n'est choisie, on retombe sur le
            // type de licence de la demande (les libellés en base ne reprennent pas
            // toujours les formulations historiques).
            const typeLicenceId = Number(@json($demande->typeLicence->id));

            const normaliser = (valeur) => (valeur || '')
                .toString()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase();

            const $qualificationForm = $('#qualificationForm');
            const $qualificationModal = $('#qualificationModal');

            function toggleQualificationFields() {
                const libelle = normaliser($('#qualification_id option:selected').data('type'));
                const qualificationChoisie = libelle !== '';

                const concerne = (motsCles, typesLicence) => {
                    if (qualificationChoisie) {
                        // Seuls les champs de la qualification sélectionnée restent visibles.
                        return motsCles.some((mot) => libelle.includes(normaliser(mot)));
                    }

                    return Array.isArray(typesLicence) && typesLicence.includes(typeLicenceId);
                };

                const toggleField = (selector, visible) => {
                    if (visible) {
                        $(selector).show();
                    } else {
                        $(selector).hide().find('input, select').val('');
                    }
                };

                toggleField('#type_avion_col',
                    concerne(['type machine', 'machine', 'rpa', 'plane type'], [27, 28, 29, 30, 31, 32, 34, 36, 39]));
                toggleField('#type_engine_col',
                    concerne(['class', 'classe', 'engine', 'moteur', 'ulm'], [27, 28, 29, 30, 31, 32, 33]));
                toggleField('#instructeur_privilege_col',
                    concerne(['instructeur', 'instructor']));
                toggleField('#examinateur_privilege_col',
                    concerne(['examinateur', 'examiner']));
                toggleField('#atc_qualifications_col',
                    concerne(['atc']));
                toggleField('#amt_qualifications_col',
                    concerne(['amt']));
            }

            // ------ Validation du modal ------
            const qualificationRequiredFields = [{
                    name: 'qualification_id',
                    selector: '#qualification_id',
                    label: @json(__('trans.ratings'))
                },
                {
                    name: 'date_examen',
                    selector: '#qualifications_date_examen',
                    label: @json(__('trans.exam_date'))
                },
                {
                    name: 'centre_formation_id',
                    selector: '#qualifications_centre_formation_id',
                    label: @json(__('trans.training_center'))
                },
                {
                    name: 'lieu',
                    selector: '#qualifications_lieu',
                    label: @json(__('trans.location'))
                },
            ];

            function clearQualificationErrors() {
                $('#qualificationFormErrors').addClass('d-none').empty();
                $qualificationForm.find('.is-invalid').removeClass('is-invalid');
            }

            function displayQualificationErrors(messages) {
                if (!messages.length) {
                    return;
                }

                $('#qualificationFormErrors')
                    .removeClass('d-none')
                    .html('<ul class="mb-0 pl-3">' + messages.map((message) => '<li>' + message + '</li>').join('') + '</ul>');
            }

            function validateQualificationForm() {
                const messages = [];

                qualificationRequiredFields.forEach(function(field) {
                    const $field = $(field.selector);

                    if ($.trim($field.val() || '') === '') {
                        $field.addClass('is-invalid');
                        messages.push(field.label + ' : ' + @json(__('trans.required')));
                    }
                });

                displayQualificationErrors(messages);

                return messages.length === 0;
            }

            $qualificationForm.find('input, select').on('change input', function() {
                $(this).removeClass('is-invalid');
            });

            function ouvrirModalQualification() {
                clearQualificationErrors();
                $qualificationModal.modal('show');
            }

            // Bouton « Ajouter » : formulaire vierge.
            $(document).on('click', '.add-qualification', function() {
                $qualificationForm[0].reset();
                $('#qualification_edit_id').val('');
                $('#qualificationModalTitle').text(@json(__('trans.add')));
                $('#submitBtn').html('<i class="fas fa-plus"></i> ' + @json(__('trans.add')));
                $('#cancelEditBtn').text(@json(__('trans.cancel')));
                toggleQualificationFields();
                ouvrirModalQualification();
            });

            // Bouton « Modifier » : formulaire pré-rempli.
            $(document).on('click', '.edit-qualification', function() {
                const qualificationId = $(this).data('id');

                $.get("{{ $routeDossier('get_qualification', '') }}/" + qualificationId, function(data) {
                    $qualificationForm[0].reset();
                    $('#qualification_edit_id').val(data.id);

                    Object.keys(data).forEach(function(cle) {
                        const $champs = $qualificationForm.find('[name="' + cle + '"]');

                        if (!$champs.length || cle === 'document' || cle === 'id') {
                            return;
                        }

                        if (cle === 'atc' || cle === 'amt') {
                            const valeurs = Array.isArray(data[cle]) ? data[cle] : String(data[cle] || '')
                                .replace(/[\[\]"]/g, '')
                                .split(',')
                                .map((valeur) => valeur.trim());

                            $champs.val(valeurs.filter((valeur) => valeur !== '')).trigger('change');
                        } else {
                            $champs.val(data[cle]);
                        }
                    });

                    toggleQualificationFields();
                    $('#qualificationModalTitle').text(@json(__('trans.update')));
                    $('#submitBtn').html('<i class="fas fa-save"></i> ' + @json(__('trans.update')));
                    $('#cancelEditBtn').text(@json(__('trans.cancel')));
                    ouvrirModalQualification();
                });
            });

            // Annulation / fermeture : on remet le formulaire à zéro.
            $('#cancelEditBtn').on('click', function() {
                $qualificationForm[0].reset();
                $('#qualification_edit_id').val('');
                clearQualificationErrors();
                toggleQualificationFields();
            });

            // Initialisation + Select2 à l'ouverture du modal.
            toggleQualificationFields();
            $('#qualification_id').on('change', toggleQualificationFields);

            $qualificationModal.on('shown.bs.modal', function() {
                $(this).find('.select2').select2({
                    theme: 'bootstrap4',
                    dropdownParent: $qualificationModal,
                    width: '100%'
                });
                toggleQualificationFields();
            });

            // Soumission (création + modification).
            $qualificationForm.submit(function(e) {
                e.preventDefault();
                clearQualificationErrors();

                if (!validateQualificationForm()) {
                    return;
                }

                const formData = new FormData(this);
                const isEdit = $('#qualification_edit_id').val() !== '';
                const url = isEdit ?
                    "{{ $routeDossier('update_qualifications', '') }}/" + $('#qualification_edit_id').val() :
                    "{{ $routeDossier('store_qualifications') }}";

                $('#submitBtn').prop('disabled', true);

                $.ajax({
                    url: url,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function() {
                        // Pas de modale de succès : retour immédiat à la page d'édition,
                        // où la qualification apparaît dans le tableau.
                        window.location.href = "{{ url()->current() }}";
                    },
                    error: function(xhr) {
                        $('#submitBtn').prop('disabled', false);

                        // Erreurs de validation renvoyées par le contrôleur.
                        if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                            const messages = [];

                            Object.keys(xhr.responseJSON.errors).forEach(function(name) {
                                messages.push(xhr.responseJSON.errors[name].join(' '));

                                const cible = qualificationRequiredFields.find((champ) => champ.name === name);
                                if (cible) {
                                    $(cible.selector).addClass('is-invalid');
                                }
                            });

                            displayQualificationErrors(messages);
                            return;
                        }

                        Swal.fire({
                            title: 'Erreur',
                            text: (xhr.responseJSON || {}).message || 'Une erreur est survenue',
                            icon: 'error'
                        });
                    }
                });
            });

            // Suppression d'une qualification : confirmation dans une modale, sans SweetAlert.
            $(document).on('click', '.delete-qualification', function() {
                const $declencheur = $(this);

                $('#qualification-delete-id').val($declencheur.data('id'));
                $('#qualification-delete-label').text($declencheur.data('name') || '—');
                $('#qualification-delete-date').text($declencheur.data('date') || '—');
                $('#qualificationDeleteError').addClass('d-none').empty();
                $('#confirmQualificationDelete').prop('disabled', false)
                    .html('<i class="fas fa-trash"></i> ' + @json(__('trans.destroy')));

                $('#qualificationDeleteModal').modal('show');
            });

            $(document).on('click', '#confirmQualificationDelete', function() {
                const id = $('#qualification-delete-id').val();
                const $btn = $(this);
                const htmlInitial = $btn.html();

                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

                $.ajax({
                    url: "{{ $routeDossier('destroy_qualifications', ':id') }}".replace(':id', id),
                    type: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function() {
                        // Retour direct à la page : l'alerte de succès s'affiche au-dessus de la carte.
                        window.location.href = "{{ url()->current() }}";
                    },
                    error: function(xhr) {
                        $('#qualificationDeleteError')
                            .removeClass('d-none')
                            .text((xhr.responseJSON || {}).message || 'Erreur lors de la suppression.');
                        $btn.prop('disabled', false).html(htmlInitial);
                    }
                });
            });

        });
        $(document).ready(function() {
            // ── Carte APTITUDE MÉDICALE : ajout / modification dans une modale, validation incluse. ──
            const $aptitudeForm = $('#aptitudeForm');
            const $aptitudeModal = $('#aptitudeModal');

            const aptitudeRequiredFields = [{
                    name: 'date_examen',
                    selector: '#aptitude_date_examen',
                    label: @json(__('trans.exam_date'))
                },
                {
                    name: 'validite',
                    selector: '#aptitude_validite',
                    label: @json(__('trans.validity'))
                },
                {
                    name: 'centre_medical_id',
                    selector: '#aptitude_centre_medical_id',
                    label: @json(__('trans.medical_center'))
                },
            ];

            function clearAptitudeErrors() {
                $('#aptitudeFormErrors').addClass('d-none').empty();
                $aptitudeForm.find('.is-invalid').removeClass('is-invalid');
            }

            function displayAptitudeErrors(messages) {
                if (!messages.length) {
                    return;
                }

                $('#aptitudeFormErrors').removeClass('d-none')
                    .html('<ul class="mb-0 pl-3">' + messages.map((message) => '<li>' + message + '</li>').join('') + '</ul>');
            }

            function validateAptitudeForm() {
                const messages = [];

                aptitudeRequiredFields.forEach(function(field) {
                    if ($.trim($(field.selector).val() || '') === '') {
                        $(field.selector).addClass('is-invalid');
                        messages.push(field.label + ' : ' + @json(__('trans.required')));
                    }
                });

                displayAptitudeErrors(messages);

                return messages.length === 0;
            }

            $aptitudeForm.find('input, select').on('change input', function() {
                $(this).removeClass('is-invalid');
            });

            $(document).on('click', '.add-aptitude', function() {
                $aptitudeForm[0].reset();
                $('#aptitude_edit_id').val('');
                $('#aptitudeModalTitle').text(@json(__('trans.add')));
                $('#submitAptitudeBtn').html('<i class="fas fa-plus"></i> ' + @json(__('trans.add')));
                clearAptitudeErrors();
                $aptitudeModal.modal('show');
            });

            $(document).on('click', '.edit-aptitude', function() {
                const $declencheur = $(this);

                $aptitudeForm[0].reset();
                $('#aptitude_edit_id').val($declencheur.data('id'));
                $('#aptitude_date_examen').val($declencheur.data('date'));
                $('#aptitude_validite').val($declencheur.data('validite'));
                $('#aptitude_centre_medical_id').val($declencheur.data('centre')).trigger('change');
                $('#aptitudeModalTitle').text(@json(__('trans.update')));
                $('#submitAptitudeBtn').html('<i class="fas fa-save"></i> ' + @json(__('trans.update')));
                clearAptitudeErrors();
                $aptitudeModal.modal('show');
            });

            $('#cancelAptitudeBtn').on('click', function() {
                $aptitudeForm[0].reset();
                $('#aptitude_edit_id').val('');
                clearAptitudeErrors();
            });

            $aptitudeModal.on('shown.bs.modal', function() {
                $(this).find('.select2').select2({
                    theme: 'bootstrap4',
                    dropdownParent: $aptitudeModal,
                    width: '100%'
                });
            });

            $aptitudeForm.submit(function(e) {
                e.preventDefault();
                clearAptitudeErrors();

                if (!validateAptitudeForm()) {
                    return;
                }

                const formData = new FormData(this);
                const isEdit = $('#aptitude_edit_id').val() !== '';
                const url = isEdit ?
                    "{{ $routeDossier('update_aptitudes', '') }}/" + $('#aptitude_edit_id').val() :
                    "{{ $routeDossier('store_aptitudes') }}";

                if (isEdit) {
                    formData.append('_method', 'PUT');
                }

                $('#submitAptitudeBtn').prop('disabled', true);

                $.ajax({
                    url: url,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function() {
                        // Retour direct à la page : l'alerte de succès s'affiche au-dessus de la carte.
                        window.location.href = "{{ url()->current() }}";
                    },
                    error: function(xhr) {
                        $('#submitAptitudeBtn').prop('disabled', false);

                        if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                            const messages = [];

                            Object.keys(xhr.responseJSON.errors).forEach(function(name) {
                                messages.push(xhr.responseJSON.errors[name].join(' '));

                                const cible = aptitudeRequiredFields.find((champ) => champ.name === name);
                                if (cible) {
                                    $(cible.selector).addClass('is-invalid');
                                }
                            });

                            displayAptitudeErrors(messages);
                            return;
                        }

                        Swal.fire({
                            title: 'Erreur',
                            text: (xhr.responseJSON || {}).message || 'Une erreur est survenue',
                            icon: 'error'
                        });
                    }
                });
            });

            // Suppression d'une aptitude médicale : confirmation dans une modale.
            $(document).on('click', '.delete-aptitude', function() {
                const $declencheur = $(this);

                $('#aptitude-delete-id').val($declencheur.data('id'));
                $('#aptitude-delete-date').text($declencheur.data('date') || '—');
                $('#aptitudeDeleteError').addClass('d-none').empty();
                $('#confirmAptitudeDelete').prop('disabled', false)
                    .html('<i class="fas fa-trash"></i> ' + @json(__('trans.destroy')));

                $('#aptitudeDeleteModal').modal('show');
            });

            $(document).on('click', '#confirmAptitudeDelete', function() {
                const id = $('#aptitude-delete-id').val();
                const $btn = $(this);
                const htmlInitial = $btn.html();

                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

                $.ajax({
                    url: "{{ $routeDossier('destroy_aptitudes', ':id') }}".replace(':id', id),
                    type: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function() {
                        window.location.href = "{{ url()->current() }}";
                    },
                    error: function(xhr) {
                        $('#aptitudeDeleteError')
                            .removeClass('d-none')
                            .text((xhr.responseJSON || {}).message || 'Erreur lors de la suppression.');
                        $btn.prop('disabled', false).html(htmlInitial);
                    }
                });
            });

        });
        $(document).ready(function() {
            // ── Carte CONTRÔLE DE COMPÉTENCE : tableau + modale + validation + suppression par modale. ──
            initCardCrud({
                form: '#competenceForm',
                modal: '#competenceModal',
                errors: '#competenceFormErrors',
                submit: '#submitCompetenceBtn',
                cancel: '#cancelCompetenceBtn',
                editId: '#competence_edit_id',
                title: '#competenceModalTitle',
                addTrigger: '.add-competence',
                editTrigger: '.edit-competence',
                deleteTrigger: '.delete-competence',
                deleteModal: '#competenceDeleteModal',
                deleteId: '#competence-delete-id',
                deleteError: '#competenceDeleteError',
                deleteConfirm: '#confirmCompetenceDelete',
                requiredFields: [{
                        name: 'type',
                        selector: '#competence_type',
                        label: @json(__('trans.type'))
                    },
                    {
                        name: 'niveau',
                        selector: '#competence_niveau',
                        label: @json(__('trans.level'))
                    },
                    {
                        name: 'date',
                        selector: '#competence_date',
                        label: @json(__('trans.date'))
                    },
                    {
                        name: 'centre_formation_id',
                        selector: '#competence_centre_formation_id',
                        label: @json(__('trans.location'))
                    },
                ],
                storeUrl: "{{ $routeDossier('store_competences') }}",
                updateUrl: (id) => "{{ $routeDossier('update_competences', '') }}/" + id,
                destroyUrl: (id) => "{{ $routeDossier('destroy_competences', '') }}/" + id,
                fill: function($declencheur) {
                    $('#competence_type').val($declencheur.data('type')).trigger('change');
                    $('#competence_niveau').val(String($declencheur.data('niveau'))).trigger('change');
                    $('#competence_date').val($declencheur.data('date'));
                    $('#competence_validite').val($declencheur.data('validite'));
                    $('#competence_centre_formation_id').val($declencheur.data('centre')).trigger('change');
                },
                deleteContext: function($declencheur) {
                    $('#competence-delete-date').text($declencheur.data('date') || '—');
                    $('#competence-delete-type').text($declencheur.data('type') || '—');
                }
            });

        });
        $(document).ready(function() {
            // ── Carte CONTRÔLE PÉRIODIQUE : tableau + modale + validation + suppression par modale. ──
            function syncEntrainementSimulateur() {
                const horsLigne = $('#entrainement_type').val() === 'Hors Ligne (SIMU)';
                $('#entrainement_simulateur_col').toggle(horsLigne);
            }

            $('#entrainement_type').on('change', syncEntrainementSimulateur);

            initCardCrud({
                form: '#entrainementForm',
                modal: '#entrainementModal',
                errors: '#entrainementFormErrors',
                submit: '#submitEntrainementBtn',
                cancel: '#cancelEntrainementBtn',
                editId: '#entrainement_edit_id',
                title: '#entrainementModalTitle',
                addTrigger: '.add-entrainement',
                editTrigger: '.edit-entrainement',
                deleteTrigger: '.delete-entrainement',
                deleteModal: '#entrainementDeleteModal',
                deleteId: '#entrainement-delete-id',
                deleteError: '#entrainementDeleteError',
                deleteConfirm: '#confirmEntrainementDelete',
                requiredFields: [{
                        name: 'type',
                        selector: '#entrainement_type',
                        label: @json(__('trans.type'))
                    },
                    {
                        name: 'date',
                        selector: '#entrainement_date',
                        label: @json(__('trans.date'))
                    },
                    {
                        name: 'validite',
                        selector: '#entrainement_validite',
                        label: @json(__('trans.validity'))
                    },
                    {
                        name: 'centre_formation_id',
                        selector: '#entrainement_centre_formation_id',
                        label: @json(__('trans.location'))
                    },
                ],
                storeUrl: "{{ $routeDossier('store_entrainements') }}",
                updateUrl: (id) => "{{ $routeDossier('update_entrainements', '') }}/" + id,
                destroyUrl: (id) => "{{ $routeDossier('destroy_entrainements', '') }}/" + id,
                fill: function($declencheur) {
                    $('#entrainement_type').val($declencheur.data('type')).trigger('change');
                    $('#entrainement_date').val($declencheur.data('date'));
                    $('#entrainement_validite').val($declencheur.data('validite'));
                    $('#entrainement_centre_formation_id').val($declencheur.data('centre')).trigger('change');
                    $('#entrainement_simulateur_id').val($declencheur.data('simulateur')).trigger('change');
                },
                afterFill: syncEntrainementSimulateur,
                deleteContext: function($declencheur) {
                    $('#entrainement-delete-type').text($declencheur.data('type') || '—');
                    $('#entrainement-delete-date').text($declencheur.data('date') || '—');
                }
            });

        });
        $(document).ready(function() {
            // ── Carte EXPÉRIENCES DE VOL : ajout / modification dans une modale, validation incluse. ──
            const $experienceForm = $('#experienceForm');
            const $experienceModal = $('#experienceModal');

            const experienceRequiredFields = [{
                    name: 'nature',
                    selector: '#experience_nature',
                    label: @json(__('trans.flights_type'))
                },
                {
                    name: 'total',
                    selector: '#experience_total',
                    label: @json(__('trans.total'))
                },
                {
                    name: 'six_mois',
                    selector: '#experience_six_mois',
                    label: @json(__('trans.six'))
                },
                {
                    name: 'trois_mois',
                    selector: '#experience_trois_mois',
                    label: @json(__('trans.three'))
                },
            ];

            function clearExperienceErrors() {
                $('#experienceFormErrors').addClass('d-none').empty();
                $experienceForm.find('.is-invalid').removeClass('is-invalid');
            }

            function displayExperienceErrors(messages) {
                if (!messages.length) {
                    return;
                }

                $('#experienceFormErrors').removeClass('d-none')
                    .html('<ul class="mb-0 pl-3">' + messages.map((message) => '<li>' + message + '</li>').join('') + '</ul>');
            }

            function validateExperienceForm() {
                const messages = [];

                experienceRequiredFields.forEach(function(field) {
                    if (($(field.selector).val() || '').toString().trim() === '') {
                        $(field.selector).addClass('is-invalid');
                        messages.push(field.label + ' : ' + @json(__('trans.required')));
                    }
                });

                displayExperienceErrors(messages);

                return messages.length === 0;
            }

            $experienceForm.find('input, select').on('change input', function() {
                $(this).removeClass('is-invalid');
            });

            $(document).on('click', '.add-experience', function() {
                $experienceForm[0].reset();
                $('#experience_edit_id').val('');
                $('#experienceModalTitle').text(@json(__('trans.add')));
                $('#submitExperienceBtn').html('<i class="fas fa-plus"></i> ' + @json(__('trans.add')));
                clearExperienceErrors();
                $experienceModal.modal('show');
            });

            $(document).on('click', '.edit-experience', function() {
                const $declencheur = $(this);

                $experienceForm[0].reset();
                $('#experience_edit_id').val($declencheur.data('id'));
                $('#experience_nature').val($declencheur.data('nature')).trigger('change');
                $('#experience_total').val($declencheur.data('total'));
                $('#experience_six_mois').val($declencheur.data('six'));
                $('#experience_trois_mois').val($declencheur.data('trois'));
                $('#experienceModalTitle').text(@json(__('trans.update')));
                $('#submitExperienceBtn').html('<i class="fas fa-save"></i> ' + @json(__('trans.update')));
                clearExperienceErrors();
                $experienceModal.modal('show');
            });

            $('#cancelExperienceBtn').on('click', function() {
                $experienceForm[0].reset();
                $('#experience_edit_id').val('');
                clearExperienceErrors();
            });

            $experienceModal.on('shown.bs.modal', function() {
                $(this).find('.select2').select2({
                    theme: 'bootstrap4',
                    dropdownParent: $experienceModal,
                    width: '100%'
                });
            });

            $experienceForm.submit(function(e) {
                e.preventDefault();
                clearExperienceErrors();

                if (!validateExperienceForm()) {
                    return;
                }

                const formData = new FormData(this);
                const isEdit = $('#experience_edit_id').val() !== '';
                const url = isEdit ?
                    "{{ $routeDossier('update_experiences', '') }}/" + $('#experience_edit_id').val() :
                    "{{ $routeDossier('store_experiences') }}";

                if (isEdit) {
                    formData.append('_method', 'PUT');
                }

                $('#submitExperienceBtn').prop('disabled', true);

                $.ajax({
                    url: url,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function() {
                        // Retour direct à la page : l'alerte de succès s'affiche au-dessus de la carte.
                        window.location.href = "{{ url()->current() }}";
                    },
                    error: function(xhr) {
                        $('#submitExperienceBtn').prop('disabled', false);

                        if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                            const messages = [];

                            Object.keys(xhr.responseJSON.errors).forEach(function(name) {
                                messages.push(xhr.responseJSON.errors[name].join(' '));

                                const cible = experienceRequiredFields.find((champ) => champ.name === name);
                                if (cible) {
                                    $(cible.selector).addClass('is-invalid');
                                }
                            });

                            displayExperienceErrors(messages);
                            return;
                        }

                        Swal.fire({
                            title: 'Erreur',
                            text: (xhr.responseJSON || {}).message || 'Une erreur est survenue',
                            icon: 'error'
                        });
                    }
                });
            });

            // Suppression d'une expérience : confirmation dans une modale, sans SweetAlert.
            $(document).on('click', '.delete-experience', function() {
                const $declencheur = $(this);

                $('#experience-delete-id').val($declencheur.data('id'));
                $('#experience-delete-nature').text($declencheur.data('nature') || '—');
                $('#experience-delete-total').text($declencheur.data('total') || '—');
                $('#experienceDeleteError').addClass('d-none').empty();
                $('#confirmExperienceDelete').prop('disabled', false)
                    .html('<i class="fas fa-trash"></i> ' + @json(__('trans.destroy')));

                $('#experienceDeleteModal').modal('show');
            });

            $(document).on('click', '#confirmExperienceDelete', function() {
                const id = $('#experience-delete-id').val();
                const $btn = $(this);
                const htmlInitial = $btn.html();

                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

                $.ajax({
                    url: "{{ $routeDossier('destroy_experiences', ':id') }}".replace(':id', id),
                    type: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function() {
                        window.location.href = "{{ url()->current() }}";
                    },
                    error: function(xhr) {
                        $('#experienceDeleteError')
                            .removeClass('d-none')
                            .text((xhr.responseJSON || {}).message || 'Erreur lors de la suppression.');
                        $btn.prop('disabled', false).html(htmlInitial);
                    }
                });
            });
        });
        $(document).ready(function() {
            // ── Carte EMPLOYEURS : tableau + modale + validation + suppression par modale. ──
            initCardCrud({
                form: '#employeurForm',
                modal: '#employeurModal',
                errors: '#employeurFormErrors',
                submit: '#submitEmployeurBtn',
                cancel: '#cancelEmployeurBtn',
                editId: '#employeur_edit_id',
                title: '#employeurModalTitle',
                addTrigger: '.add-employeur',
                editTrigger: '.edit-employeur',
                deleteTrigger: '.delete-employeur',
                deleteModal: '#employeurDeleteModal',
                deleteId: '#employeur-delete-id',
                deleteError: '#employeurDeleteError',
                deleteConfirm: '#confirmEmployeurDelete',
                requiredFields: [{
                        name: 'employeur',
                        selector: '#employeur_employeur',
                        label: @json(__('trans.employer'))
                    },
                    {
                        name: 'fonction',
                        selector: '#employeur_fonction',
                        label: @json(__('trans.role'))
                    },
                    {
                        name: 'periode_du',
                        selector: '#employeur_periode_du',
                        label: @json(__('trans.start_date'))
                    },
                    {
                        name: 'periode_au',
                        selector: '#employeur_periode_au',
                        label: @json(__('trans.end_date'))
                    },
                ],
                storeUrl: "{{ $routeDossier('store_employeurs') }}",
                updateUrl: (id) => "{{ $routeDossier('update_employeurs', '') }}/" + id,
                destroyUrl: (id) => "{{ $routeDossier('destroy_employeurs', '') }}/" + id,
                fill: function($declencheur) {
                    $('#employeur_employeur').val($declencheur.data('employeur'));
                    $('#employeur_fonction').val($declencheur.data('fonction'));
                    $('#employeur_periode_du').val($declencheur.data('du'));
                    $('#employeur_periode_au').val($declencheur.data('au'));
                },
                deleteContext: function($declencheur) {
                    $('#employeur-delete-nom').text($declencheur.data('employeur') || '—');
                }
            });

        });
        $(document).ready(function() {
            // ── Carte MAINTENANCE : tableau + modale + validation + suppression par modale. ──
            initCardCrud({
                form: '#maintenanceForm',
                modal: '#maintenanceModal',
                errors: '#maintenanceFormErrors',
                submit: '#submitMaintenanceBtn',
                cancel: '#cancelMaintenanceBtn',
                editId: '#maintenance_edit_id',
                title: '#maintenanceModalTitle',
                addTrigger: '.add-maintenance',
                editTrigger: '.edit-maintenance',
                deleteTrigger: '.delete-maintenance',
                deleteModal: '#maintenanceDeleteModal',
                deleteId: '#maintenance-delete-id',
                deleteError: '#maintenanceDeleteError',
                deleteConfirm: '#confirmMaintenanceDelete',
                requiredFields: [{
                        name: 'date_debut',
                        selector: '#maintenance_date_debut',
                        label: @json(__('trans.start_date'))
                    },
                    {
                        name: 'date_fin',
                        selector: '#maintenance_date_fin',
                        label: @json(__('trans.end_date'))
                    },
                    {
                        name: 'description_maintenance',
                        selector: '#maintenance_description',
                        label: @json(__('trans.description'))
                    },
                ],
                storeUrl: "{{ $routeDossier('store_maintenances') }}",
                updateUrl: (id) => "{{ $routeDossier('update_maintenances', '') }}/" + id,
                destroyUrl: (id) => "{{ $routeDossier('destroy_maintenances', '') }}/" + id,
                fill: function($declencheur) {
                    $('#maintenance_date_debut').val($declencheur.data('debut'));
                    $('#maintenance_date_fin').val($declencheur.data('fin'));
                    $('#maintenance_description').val($declencheur.data('description'));
                },
                deleteContext: function($declencheur) {
                    $('#maintenance-delete-debut').text($declencheur.data('debut') || '—');
                    $('#maintenance-delete-fin').text($declencheur.data('fin') || '—');
                }
            });

        });
        $(document).ready(function() {
            // ── Carte INTERRUPTIONS : tableau + modale + validation + suppression par modale. ──
            initCardCrud({
                form: '#interruptionForm',
                modal: '#interruptionModal',
                errors: '#interruptionFormErrors',
                submit: '#submitInterruptionBtn',
                cancel: '#cancelInterruptionBtn',
                editId: '#interruption_edit_id',
                title: '#interruptionModalTitle',
                addTrigger: '.add-interruption',
                editTrigger: '.edit-interruption',
                deleteTrigger: '.delete-interruption',
                deleteModal: '#interruptionDeleteModal',
                deleteId: '#interruption-delete-id',
                deleteError: '#interruptionDeleteError',
                deleteConfirm: '#confirmInterruptionDelete',
                requiredFields: [{
                        name: 'date_debut',
                        selector: '#interruption_date_debut',
                        label: @json(__('trans.start_date'))
                    },
                    {
                        name: 'date_fin',
                        selector: '#interruption_date_fin',
                        label: @json(__('trans.end_date'))
                    },
                    {
                        name: 'raison',
                        selector: '#interruption_raison',
                        label: @json(__('trans.reason'))
                    },
                ],
                storeUrl: "{{ $routeDossier('store_interruptions') }}",
                updateUrl: (id) => "{{ $routeDossier('update_interruptions', '') }}/" + id,
                destroyUrl: (id) => "{{ $routeDossier('destroy_interruptions', '') }}/" + id,
                fill: function($declencheur) {
                    $('#interruption_date_debut').val($declencheur.data('debut'));
                    $('#interruption_date_fin').val($declencheur.data('fin'));
                    $('#interruption_raison').val($declencheur.data('raison'));
                },
                deleteContext: function($declencheur) {
                    $('#interruption-delete-debut').text($declencheur.data('debut') || '—');
                    $('#interruption-delete-fin').text($declencheur.data('fin') || '—');
                }
            });

        });
        $(document).ready(function() {
        });

        function toggleEditForm(id, type) {
            let form = document.getElementById("edit-form-" + type + "-" + id);
            if (form) {
                // Compatible avec les formulaires en ligne historiques (<tr>) et les cartes en <div>.
                const masque = form.style.display === "none" || form.style.display === "";
                form.style.display = masque ? (form.tagName === "TR" ? "table-row" : "block") : "none";
            }
        }
    </script>
@endpush

@push('custom')
    <script>
        $(function() {
            // Libellés au survol des boutons d'action (icônes seules).
            $('[data-toggle="tooltip"]').tooltip();
        });
    </script>
@endpush

    {{-- Modales utilisées par les actions de l'en-tête. --}}
    @include('user.licences.partials.details-modal', ['demande' => $demande])

    @if ($actionsModifiables)
        @include('user.licences.partials.delete-modal', ['demande' => $demande])
        @include('user.licences.partials.send-modal', ['demande' => $demande])
    @endif

    {{-- Changement de type depuis l'en-tête : modale et script partagés avec la liste. --}}
    @if ($actionsModifiables)
        @include('user.licences.partials.type-modal')
        @include('user.licences.partials.type-modal-scripts')
    @endif

    @if ($actionsProblemes)
        @include('dir.demandeAutorisations.modals.issues', ['demande' => $demande, 'editUrl' => false])
    @endif

</x-app-user-layout>
