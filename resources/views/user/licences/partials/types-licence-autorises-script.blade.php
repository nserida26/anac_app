{{--
    Types de licence proposés selon le type de demande (règles de TypesLicenceAutorisesService),
    partagés par les modales d'ajout et de modification du type. Le serveur applique les mêmes règles.
    $reglesTypesLicence : ['detenus' => int[], 'initiale' => int, 'lies' => int[]].
--}}
@once
    <script>
        window.reglesTypesLicence = @json($reglesTypesLicence ?? ['detenus' => [], 'initiale' => 1, 'lies' => []]);

        /** Le type de licence est-il proposé pour ce type de demande ? */
        window.typeLicencePermis = function (typeDemande, typeLicence, nom) {
            var regles = window.reglesTypesLicence;
            typeDemande = parseInt(typeDemande, 10);
            typeLicence = parseInt(typeLicence, 10);

            // Une validation de licence (7) ne concerne pas les licences ATE / ATC.
            if (typeDemande === 7 && ['ATE', 'ATC'].indexOf(nom) !== -1) {
                return false;
            }
            // Sans licence dans le système ou sans type de demande choisi : tous les types.
            if (!regles.detenus.length || isNaN(typeDemande)) {
                return true;
            }

            var detenu = regles.detenus.indexOf(typeLicence) !== -1;
            if (typeDemande === regles.initiale) {
                return !detenu;
            }
            if (regles.lies.indexOf(typeDemande) !== -1) {
                return detenu;
            }

            return true;
        };

        /**
         * Reconstruit la liste $select avec les seuls types permis, à partir de ses options d'origine.
         * Le choix courant est conservé s'il reste permis, sinon vidé.
         */
        window.filtrerTypesLicence = function ($select, typeDemande) {
            var $origine = $select.data('options-origine');
            if (!$origine) {
                $origine = $select.find('option').filter(function () { return this.value; }).clone();
                $select.data('options-origine', $origine);
            }

            var valeur = $select.val();
            $select.find('option').filter(function () { return this.value; }).remove();
            $origine.each(function () {
                var $option = $(this);
                if (window.typeLicencePermis(typeDemande, $option.val(), $option.data('nom'))) {
                    $select.append($option.clone());
                }
            });

            $select.val($select.find('option[value="' + valeur + '"]').length ? valeur : '');
            $select.trigger('change.select2');
        };
    </script>
@endonce
