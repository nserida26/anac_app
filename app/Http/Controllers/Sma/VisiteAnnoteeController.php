<?php

namespace App\Http\Controllers\Sma;

use App\Http\Controllers\Controller;
use App\Services\ImputationDemandeService;
use Illuminate\Http\Request;

/**
 * Visites médicales que le PEL a annotées à la section de médecine aéronautique :
 * liste paginée, d'où la SMA consulte la fiche existante ou annote la visite à un
 * évaluateur médical (bouton partagé `imputations.bouton`).
 */
class VisiteAnnoteeController extends Controller
{
    /** Tailles de page autorisées pour la liste des visites annotées. */
    private const PAR_PAGE = [10, 15, 25, 50];

    public function __construct(private readonly ImputationDemandeService $imputations)
    {
    }

    /**
     * Visites médicales annotées à la SMA.
     *
     * Recherche, statut de validation et période d'annotation sont appliqués en
     * base : ils restent actifs à travers la pagination.
     *
     * @param  Request  $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $recherche = trim((string) $request->input('search'));
        $statut = (string) $request->input('statut');
        $du = $this->dateFiltre($request->input('du'));
        $au = $this->dateFiltre($request->input('au'));

        $perPageOptions = self::PAR_PAGE;
        $perPage = in_array((int) $request->input('per_page'), $perPageOptions, true)
            ? (int) $request->input('per_page')
            : 15;

        $demandes = $this->imputations->visitesAnnoteesSma()
            ->with([
                'demandeur' => fn ($q) => $q->withCount(['examens as rapports_count' => fn ($e) => $e->transmis()]),
                'demandeur.licence', 'typeDemande', 'etatDemande', 'imputationActive', 'medicalExaminations',
            ])
            ->when(mb_strlen($recherche) >= 2, fn ($q) => $q->whereHas('demandeur', fn ($d) => $d->where(fn ($w) => $w
                ->where('np', 'LIKE', "%{$recherche}%")
                ->orWhereHas('licences', fn ($l) => $l->where('numero_licence', 'LIKE', "%{$recherche}%")))))
            ->when($statut === 'a_traiter', fn ($q) => $q->whereDoesntHave(
                'etatDemande',
                fn ($e) => $e->where('sm_valider', true)
            ))
            ->when($statut === 'validee', fn ($q) => $q->whereHas(
                'etatDemande',
                fn ($e) => $e->where('sm_valider', true)
            ))
            // Période d'annotation : date de l'imputation active, sinon date de création de la demande.
            ->when($du !== null, fn ($q) => $q->where(function ($w) use ($du) {
                $w->whereHas('imputationActive', fn ($i) => $i->whereDate('created_at', '>=', $du))
                    ->orWhere(fn ($x) => $x->whereDoesntHave('imputationActive')->whereDate('created_at', '>=', $du));
            }))
            ->when($au !== null, fn ($q) => $q->where(function ($w) use ($au) {
                $w->whereHas('imputationActive', fn ($i) => $i->whereDate('created_at', '<=', $au))
                    ->orWhere(fn ($x) => $x->whereDoesntHave('imputationActive')->whereDate('created_at', '<=', $au));
            }))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        $activeFilterCount = collect([$recherche !== '' ? $recherche : null, $statut, $du, $au])
            ->filter(fn ($valeur) => ! is_null($valeur) && $valeur !== '')
            ->count();

        return view('sec.visites-annotees.index', compact(
            'demandes',
            'recherche',
            'activeFilterCount',
            'perPage',
            'perPageOptions'
        ));
    }

    /**
     * Date de filtre valide au format Y-m-d, sinon null (paramètre d'URL ignoré).
     *
     * @param  mixed $valeur Valeur brute du paramètre.
     */
    private function dateFiltre($valeur): ?string
    {
        if (! is_string($valeur) || $valeur === '') {
            return null;
        }

        $date = \DateTime::createFromFormat('Y-m-d', $valeur);

        return $date !== false && $date->format('Y-m-d') === $valeur ? $valeur : null;
    }
}
