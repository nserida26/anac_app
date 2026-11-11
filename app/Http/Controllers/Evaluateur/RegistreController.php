<?php

namespace App\Http\Controllers\Evaluateur;

use App\Http\Controllers\Controller;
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
        $lignes = $registre->paginer($request->only(['search', 'validite', 'tri', 'sens']));

        // Même page dans l'espace de chacun : mise en page de l'évaluateur ou de la SMA.
        $layout = $request->user()->hasRole('evaluateur') ? 'evaluateur.layouts.app' : 'sec.layouts.app';

        return view('evaluateur.registre.index', compact('lignes', 'registre', 'layout'));
    }
}
