<?php

namespace App\Http\Controllers\Evaluateur;

use App\Http\Controllers\Controller;
use App\Models\Demande;
use App\Models\ExamenMedical;
use Illuminate\Http\Request;

/**
 * Visites des titulaires imputées à l'évaluateur connecté : liste, puis fiche de la demande
 * avec affichage croisé des rapports CEMPA / examinateur médical du même titulaire.
 */
class DemandeImputeeController extends Controller
{
    /** Tailles de page autorisées pour la liste des visites imputées. */
    private const PAR_PAGE = [10, 15, 25, 50];

    /**
     * Visites des titulaires imputées à l'évaluateur connecté.
     *
     * Recherche, statut de traitement et période d'imputation sont appliqués en
     * base : ils restent actifs à travers la pagination.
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

        $demandes = Demande::imputeeA($request->user())
            ->with([
                'demandeur' => fn ($q) => $q->withCount(['examens as rapports_count' => fn ($e) => $e->transmis()]),
                'demandeur.licence', 'typeDemande', 'etatDemande', 'imputationActive.auteur', 'medicalExaminations',
            ])
            ->when(mb_strlen($recherche) >= 2, fn ($q) => $q->whereHas('demandeur', fn ($d) => $d->where(fn ($w) => $w
                ->where('np', 'LIKE', "%{$recherche}%")
                ->orWhereHas('licences', fn ($l) => $l->where('numero_licence', 'LIKE', "%{$recherche}%")))))
            ->when($statut === 'a_traiter', fn ($q) => $q->whereDoesntHave(
                'etatDemande',
                fn ($e) => $e->where('evaluateur_valider', true)
            ))
            ->when($statut === 'validee', fn ($q) => $q->whereHas(
                'etatDemande',
                fn ($e) => $e->where('evaluateur_valider', true)
            ))
            // Période d'imputation : date de l'imputation active, sinon date de création de la demande.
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

        return view('evaluateur.demandes.index', compact(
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

    public function show(Request $request, Demande $demande)
    {
        // Seul l'évaluateur imputé consulte la demande.
        abort_unless((int) $demande->evaluateur_id === (int) $request->user()->id, 403);

        $demande->load([
            'demandeur.user', 'demandeur.licences', 'demandeur.compagnie',
            'typeDemande', 'typeLicence', 'etatDemande', 'medicalExaminations.centreMedical',
        ]);

        // Affichage croisé : rapports transmis du même titulaire (CEMPA ou examinateur médical).
        $rapports = ExamenMedical::transmis()
            ->where('demandeur_id', $demande->demandeur_id)
            ->with(['examinateur', 'centreMedical', 'evaluateur'])
            ->orderByDesc('date_examen')
            ->get();

        return view('evaluateur.demandes.show', compact('demande', 'rapports'));
    }
}
