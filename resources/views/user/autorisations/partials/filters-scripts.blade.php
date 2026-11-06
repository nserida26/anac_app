@push('script')
    <script src="{{ asset('assets/admin/plugins/select2/js/select2.full.min.js') }}"></script>
@endpush

@push('custom')
    <script>
        $(document).ready(function () {
            var $filterSelects = $('#filter_type, #filter_vol, #filter_status');

            if (!$filterSelects.length) {
                return;
            }

            // Initialisation immédiate (et non à l'ouverture) : la modal est déjà
            // présente dans le DOM, les <select multiple> natifs ne sont donc
            // jamais affichés, même brièvement, quand on ouvre la modal.
            $filterSelects.select2({
                dropdownParent: $('#filtersModal'),
                placeholder: "@lang('trans.all')",
                width: '100%',
                allowClear: true
            });

            // La modal étant masquée au moment de l'initialisation, on réapplique
            // la largeur à l'ouverture (Select2 ne mesure pas un conteneur caché).
            $('#filtersModal').on('shown.bs.modal', function () {
                $filterSelects.next('.select2-container').css('width', '100%');
            });
        });
    </script>
@endpush
