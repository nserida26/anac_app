<?php

namespace App\Http\Controllers;

use App\Services\RechercheTitulaireService;
use Illuminate\Http\Request;

/**
 * Recherche rapide d'un titulaire (JSON) pour le composant <x-recherche-titulaire>.
 * Les routes qui l'exposent portent chacune le contrôle de rôle de leur espace.
 */
class RechercheTitulaireController extends Controller
{
    public function __invoke(Request $request, RechercheTitulaireService $recherche)
    {
        return response()->json($recherche->rechercher((string) $request->get('q', ''), (string) $request->get('type', 'all')));
    }
}
