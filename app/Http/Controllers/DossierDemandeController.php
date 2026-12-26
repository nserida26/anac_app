<?php

namespace App\Http\Controllers;

use App\Models\Demande;
use App\Services\DossierDemandeService;
use App\Services\FormulaireDemandeService;
use App\Services\TypesLicenceAutorisesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Éléments du dossier d'une demande de licence, pour le demandeur (routes user.*) et
 * pour le PEL à son étape (routes admin.dossier.*). La rubrique vient de la route ;
 * les droits sont vérifiés par DemandePolicy. Les réponses JSON reprennent celles
 * attendues par le formulaire (user.licences.edit).
 */
class DossierDemandeController extends Controller
{
    private DossierDemandeService $dossier;

    public function __construct(DossierDemandeService $dossier)
    {
        $this->dossier = $dossier;
    }

    /**
     * Formulaire du dossier en mode PEL (même vue que le demandeur).
     *
     * @param  FormulaireDemandeService  $formulaire
     * @param  TypesLicenceAutorisesService  $typesAutorises
     * @param  Demande  $demande
     * @return \Illuminate\View\View
     */
    public function editPel(FormulaireDemandeService $formulaire, TypesLicenceAutorisesService $typesAutorises, Demande $demande)
    {
        $this->authorize('modifierDossier', $demande);

        return view('user.licences.edit', $formulaire->donnees($demande) + [
            'modePel' => true,
            'reglesTypesLicence' => $typesAutorises->regles($demande->demandeur),
            'typesDemandeModifiables' => collect(),
            'typesLicenceModifiables' => collect(),
        ]);
    }

    /**
     * Ajoute un élément. Demandeur : demande_id du formulaire ; PEL : demande de l'URL.
     * La rubrique vient de la route (defaults), comme la demande côté PEL.
     *
     * @param  Request  $request
     * @return JsonResponse|RedirectResponse  JSON en AJAX ; sinon retour à la fiche
     *         (envoi natif du formulaire, sans JavaScript).
     */
    public function store(Request $request)
    {
        $rubrique = $request->route('rubrique');
        $demande = Demande::findOrFail($request->route('demande') ?? $request->input('demande_id'));
        $this->authorize('modifierDossier', $demande);
        $request->validate($this->dossier->regles($rubrique, true));

        $resultat = $this->dossier->creer($rubrique, $demande, $request);

        if (!$request->expectsJson()) {
            return back()->with('success', $this->dossier->message($rubrique, 'ajout'));
        }

        return $this->reponse($rubrique, 'ajout', $rubrique === 'documents' ? 'documents' : null, $resultat);
    }

    /**
     * Modifie un élément du dossier (identifiant : paramètre de route « element »).
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function update(Request $request): JsonResponse
    {
        $rubrique = $request->route('rubrique');
        $element = $this->dossier->trouver($rubrique, $request->route('element'));
        $this->authorize('modifierElement', [Demande::findOrFail($element->demande_id), $element]);
        $request->validate($this->dossier->regles($rubrique, false));

        return $this->reponse($rubrique, 'modification', null, $this->dossier->modifier($rubrique, $element, $request));
    }

    /**
     * Supprime un élément du dossier (identifiant : paramètre de route « element »).
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function destroy(Request $request): JsonResponse
    {
        $rubrique = $request->route('rubrique');
        $element = $this->dossier->trouver($rubrique, $request->route('element'));
        $this->authorize('modifierElement', [Demande::findOrFail($element->demande_id), $element]);
        $this->dossier->supprimer($rubrique, $element);

        return $this->reponse($rubrique, 'suppression', null, null);
    }

    /** Réponse attendue par le formulaire : message, élément sous sa clé, message flash. */
    private function reponse(string $rubrique, string $action, ?string $cle, $resultat): JsonResponse
    {
        $config = $this->dossier->rubrique($rubrique);
        if ($config['flash'] && ($flash = $this->dossier->message($rubrique, $action, 1))) {
            session()->flash($config['flash'], $flash);
        }

        $donnees = ['success' => $this->dossier->message($rubrique, $action)];
        if ($resultat !== null) {
            $donnees[$cle ?? $config['cle']] = $resultat;
        }

        return response()->json($donnees);
    }
}
