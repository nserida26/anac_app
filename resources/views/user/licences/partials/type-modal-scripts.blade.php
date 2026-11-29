{{-- resources/views/user/licences/partials/type-modal-scripts.blade.php --}}
{{-- Pré-remplissage de la modale de changement de type : partagé par la liste et la fiche. --}}
@push('script')
    <script>
        $(document).on('show.bs.modal', '#licenceTypeModal', function(event) {
            const $declencheur = $(event.relatedTarget);

            if (!$declencheur || !$declencheur.length) {
                return;
            }

            const id = $declencheur.data('id');
            const $formDemande = $('#licenceTypeFormDemande');
            const $formLicence = $('#licenceTypeFormLicence');

            $formDemande.attr('action', String($formDemande.data('base-action')).replace(/\/$/, '') + '/' + id);
            $formLicence.attr('action', String($formLicence.data('base-action')).replace(/\/$/, '') + '/' + id);
            $('#licence_type_demande').val(String($declencheur.data('type-demande')));
            // Seuls les types de licence permis pour le type de demande de la ligne (types-licence-autorises-script).
            const $typeLicence = $('#licence_type_licence');
            $typeLicence.val(String($declencheur.data('type-licence')));
            window.filtrerTypesLicence($typeLicence, $declencheur.data('type-demande'));
            if (!$typeLicence.val()) {
                $typeLicence.val($typeLicence.find('option').first().val());
            }
        });
    </script>
@endpush
