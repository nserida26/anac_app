<?php

namespace App\Http\Controllers;

use App\Models\Demande;
use App\Models\ImputationDemande;
use App\Services\ImputationDemandeService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Imputation d'une demande par le PEL ou la SMA (les droits sont vérifiés par le service).
 */
class ImputationDemandeController extends Controller
{
    public function store(Request $request, Demande $demande, ImputationDemandeService $imputations)
    {
        $donnees = $request->validate([
            'type' => ['required', Rule::in([ImputationDemande::VERS_EVALUATEUR, ImputationDemande::VERS_SMA, ImputationDemande::TRAITEE_PAR_PEL])],
            'destinataire_id' => 'nullable|required_if:type,' . ImputationDemande::VERS_EVALUATEUR . '|integer|exists:users,id',
            'commentaire' => 'nullable|string|max:2000',
        ]);

        $refus = $imputations->imputer($demande, $request->user(), $donnees['type'], $donnees['destinataire_id'] ?? null, $donnees['commentaire'] ?? null);

        return back()->with($refus ? 'error' : 'success', $refus ?: __('trans.imputation_enregistree'));
    }
}
