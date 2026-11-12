{{-- Recherche rapide d'un titulaire par nom ou n° de licence (2 caractères min.), résultats en direct.
     Au choix d'un résultat, déclenche sur document l'événement jQuery « titulaire:choisi » (titulaire, id du composant).
     Usage : x-recherche-titulaire avec :url="route('centre.recherche.titulaires')" et id="participants"
     (ne pas écrire la balise complète dans un commentaire : Blade la compilerait). --}}
@props([
    'url',
    'id' => 'recherche-titulaire',
    'label' => null,
    'placeholder' => null,
])

<div class="form-group recherche-titulaire" id="{{ $id }}" data-url="{{ $url }}" style="position: relative;">
    @if ($label)
        <label for="{{ $id }}-saisie">{{ $label }}</label>
    @endif
    <div class="input-group">
        <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-search"></i></span></div>
        <input type="text" id="{{ $id }}-saisie" class="form-control recherche-titulaire__saisie" autocomplete="off"
               placeholder="{{ $placeholder ?? __('trans.recherche_nom_licence') }}">
    </div>
    <div class="list-group shadow recherche-titulaire__resultats"
         style="display: none; position: absolute; z-index: 1050; left: 0; right: 0; max-height: 320px; overflow-y: auto;"></div>
</div>

@once
@push('custom')
<script>
    // Composant recherche-titulaire : le DOM est construit avec .text() (aucune injection HTML).
    (function ($) {
        var MIN = {{ \App\Services\RechercheTitulaireService::LONGUEUR_MIN }};
        var textes = {
            aucun: @json(__('trans.no_demandeur_found')),
            erreur: @json(__('trans.error_searching_demandeur')),
            sansLicence: @json(__('trans.no_licence'))
        };

        $(document).on('input', '.recherche-titulaire__saisie', function () {
            var $bloc = $(this).closest('.recherche-titulaire');
            var $resultats = $bloc.find('.recherche-titulaire__resultats');
            var terme = $.trim($(this).val());
            clearTimeout($bloc.data('minuteur'));

            if (terme.length < MIN) {
                $resultats.hide().empty();
                return;
            }

            $bloc.data('minuteur', setTimeout(function () {
                $.getJSON($bloc.data('url'), { q: terme }).done(function (titulaires) {
                    $resultats.empty();
                    if (!titulaires.length) {
                        $resultats.append($('<span class="list-group-item text-muted">').text(textes.aucun));
                    }
                    titulaires.forEach(function (t) {
                        $('<button type="button" class="list-group-item list-group-item-action">')
                            .append($('<strong>').text(t.np))
                            .append($('<small class="text-muted ml-2">').text((t.licence_number || textes.sansLicence) + (t.licence_type ? ' – ' + t.licence_type : '')))
                            .data('titulaire', t)
                            .appendTo($resultats);
                    });
                    $resultats.show();
                }).fail(function () {
                    $resultats.empty().append($('<span class="list-group-item text-danger">').text(textes.erreur)).show();
                });
            }, 300));
        });

        $(document).on('click', '.recherche-titulaire__resultats .list-group-item-action', function () {
            var $bloc = $(this).closest('.recherche-titulaire');
            $(document).trigger('titulaire:choisi', [$(this).data('titulaire'), $bloc.attr('id')]);
            $bloc.find('.recherche-titulaire__saisie').val('');
            $bloc.find('.recherche-titulaire__resultats').hide().empty();
        });

        // Fermer la liste en cliquant ailleurs
        $(document).on('click', function (e) {
            if (!$(e.target).closest('.recherche-titulaire').length) {
                $('.recherche-titulaire__resultats').hide();
            }
        });
    })(jQuery);
</script>
@endpush
@endonce
