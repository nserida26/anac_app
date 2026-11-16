{{-- Formulaire de saisie groupée des checklists, partagé par la page create et
     la modale de création de la liste. Les lignes déjà soumises (old()) sont
     rendues côté serveur : une erreur de validation ne perd rien. --}}
@php
    $lignes = old('checklists', []);
    if (! is_array($lignes) || $lignes === []) {
        $lignes = [[]];
    }
@endphp

<form action="{{ route('checklists.store.multiple') }}" method="POST" id="multipleChecklistForm">
    @csrf

    <div class="d-flex align-items-center mb-3">
        <button type="button" class="btn btn-sm btn-outline-primary mr-2" id="addChecklistBtn">
            <i class="fas fa-plus" aria-hidden="true"></i> @lang('trans.add')
        </button>
        <span class="badge badge--neutral" id="checklistCount">{{ count($lignes) }}</span>
    </div>

    <div id="checklistsContainer">
        @foreach ($lignes as $i => $ligne)
            @include('admin.checklists._ligne', ['i' => $i, 'ligne' => $ligne])
        @endforeach
    </div>

    <div class="border-top pt-3 mt-3 text-right">
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-save" aria-hidden="true"></i> @lang('trans.save')
        </button>
    </div>
</form>

@once
    @push('custom')
        <script>
            $(function() {
                var $conteneur = $('#checklistsContainer');

                // Les noms sont réindexés après chaque ajout ou retrait : le serveur
                // reçoit toujours un tableau checklists[0..n] contigu.
                function renumeroter() {
                    $conteneur.find('.checklist-form').each(function(position) {
                        $(this).attr('data-index', position);
                        $(this).find('.checklist-form__rang').text(position + 1);
                        $(this).find('input, textarea, select').each(function() {
                            var nom = $(this).attr('name');

                            if (nom) {
                                $(this).attr('name', nom.replace(/checklists\[\d+\]/, 'checklists[' + position + ']'));
                            }
                        });
                    });

                    $('#checklistCount').text($conteneur.find('.checklist-form').length);
                }

                $('#addChecklistBtn').on('click', function() {
                    var $derniere = $conteneur.find('.checklist-form').last();

                    if (! $derniere.length) {
                        return;
                    }

                    // Le clone repart vierge : valeurs vidées, sélecteurs remis sur « -- ».
                    var $nouvelle = $derniere.clone();
                    $nouvelle.find('.is-invalid').removeClass('is-invalid');
                    $nouvelle.find('input[type="text"], input[type="number"], textarea').val('');
                    $nouvelle.find('select').prop('selectedIndex', 0);

                    $conteneur.append($nouvelle);
                    renumeroter();
                });

                $conteneur.on('click', '.js-remove-checklist', function() {
                    // Une checklist au minimum : la dernière ligne n'est pas supprimable.
                    if ($conteneur.find('.checklist-form').length === 1) {
                        return;
                    }

                    $(this).closest('.checklist-form').remove();
                    renumeroter();
                });
            });
        </script>
    @endpush
@endonce
