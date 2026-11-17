<?php

namespace App\Http\Controllers\Evaluateur;

use App\Http\Controllers\Controller;
use App\Models\Licence;
use App\Services\RegistreTitulairesService;
use Illuminate\Http\Request;

/**
 * Registre des titulaires (évaluateur médical et SMA, en lecture) : dernière visite,
 * échéance, validité, centre ou examinateur, évaluateur ayant validé.
 */
class RegistreController extends Controller
{
    public function __invoke(Request $request, RegistreTitulairesService $registre)
    {
        $perPageOptions = RegistreTitulairesService::PAR_PAGE;
        $perPage = in_array((int) $request->input('per_page'), $perPageOptions, true)
            ? (int) $request->input('per_page')
            : 20;

        $lignes = $registre->paginer($request->only([
            'search', 'validite', 'tri', 'sens', 'type_licence', 'lieu',
            'echeance_du', 'echeance_au', 'visite_du', 'visite_au',
        ]), $perPage);

        // Licences des titulaires de la page, pour la fiche affichée par la modale « infos ».
        $licencesParTitulaire = $registre->licencesParTitulaire($lignes->pluck('demandeur_id')->all());

        // Types de licence proposés dans la modale de filtres (liste courte).
        $typesLicence = Licence::query()->distinct()->orderBy('type_licence')->pluck('type_licence');

        // Même page dans l'espace de chacun : mise en page de l'évaluateur ou de la SMA.
        $layout = $request->user()->hasRole('evaluateur') ? 'evaluateur.layouts.app' : 'sec.layouts.app';

        return view('evaluateur.registre.index', compact(
            'lignes',
            'registre',
            'layout',
            'perPage',
            'perPageOptions',
            'typesLicence',
            'licencesParTitulaire'
        ));
    }
}
