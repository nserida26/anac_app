<?php

namespace App\Http\Controllers\Sec;

use App\Http\Controllers\Controller;
use App\Models\Demande;
use App\Models\TypeDemande;
use App\Services\CircuitDemandeService;
use Illuminate\Http\Request;

/**
 * Listes paginées des demandes du circuit SMA et du circuit SLA. Une seule
 * implémentation pour les deux espaces : seuls le périmètre, la colonne de
 * validation et les actions proposées changent.
 */
class DemandeListeController extends Controller
{
    public function __construct(private readonly CircuitDemandeService $circuit)
    {
    }

    /**
     * Demandes du circuit SMA (types de la section, annotées par le PEL).
     *
     * @param  Request $request
     * @return \Illuminate\View\View
     */
    public function sma(Request $request)
    {
        return $this->liste($request, 'sma');
    }

    /**
     * Demandes du circuit SLA (tout sauf les visites médicales).
     *
     * @param  Request $request
     * @return \Illuminate\View\View
     */
    public function sla(Request $request)
    {
        return $this->liste($request, 'sla');
    }

    /**
     * Liste paginée et filtrable d'un espace.
     *
     * @param  Request $request
     * @param  string  $espace « sma » ou « sla ».
     * @return \Illuminate\View\View
     */
    private function liste(Request $request, string $espace)
    {
        $filtres = $request->only(['search', 'statut', 'type', 'du', 'au']);
        $perPageOptions = CircuitDemandeService::PAR_PAGE;
        $perPage = in_array((int) $request->input('per_page'), $perPageOptions, true)
            ? (int) $request->input('per_page')
            : 15;

        $demandes = $this->circuit->paginer($espace, $filtres, $perPage);

        $recherche = trim((string) $request->input('search'));
        $activeFilterCount = collect([
            $recherche !== '' ? $recherche : null,
            $request->input('statut'),
            $request->input('type'),
            $request->input('du'),
            $request->input('au'),
        ])->filter(fn ($valeur) => ! is_null($valeur) && $valeur !== '')->count();

        // Types proposés dans la modale de filtres : uniquement ceux du circuit de
        // l'espace, sinon la SMA se verrait proposer des types qu'elle ne traite pas.
        $typesDemande = TypeDemande::query()
            ->when($espace === 'sma', fn ($query) => $query->whereIn('id', CircuitDemandeService::TYPES_SMA))
            ->when($espace === 'sla', fn ($query) => $query->where('id', '<>', Demande::TYPE_VISITE_MEDICALE))
            ->orderBy('nom_fr')
            ->pluck('nom_fr', 'id');

        return view('sec.demandes.index', compact(
            'demandes',
            'espace',
            'recherche',
            'activeFilterCount',
            'perPage',
            'perPageOptions',
            'typesDemande'
        ));
    }
}
