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
    public function index(Request $request)
    {
        $recherche = trim((string) $request->search);

        $demandes = Demande::imputeeA($request->user())
            ->with([
                'demandeur' => fn ($q) => $q->withCount(['examens as rapports_count' => fn ($e) => $e->transmis()]),
                'demandeur.licence', 'typeDemande', 'etatDemande', 'imputationActive.auteur', 'medicalExaminations',
            ])
            ->when(mb_strlen($recherche) >= 2, fn ($q) => $q->whereHas('demandeur', fn ($d) => $d->where(fn ($w) => $w
                ->where('np', 'LIKE', "%{$recherche}%")
                ->orWhereHas('licences', fn ($l) => $l->where('numero_licence', 'LIKE', "%{$recherche}%")))))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('evaluateur.demandes.index', compact('demandes'));
    }

    public function show(Request $request, Demande $demande)
    {
        // Seul l'évaluateur imputé consulte la demande.
        abort_unless((int) $demande->evaluateur_id === (int) $request->user()->id, 403);

        $demande->load(['demandeur.user', 'demandeur.licences', 'typeDemande', 'etatDemande', 'medicalExaminations.centreMedical']);

        // Affichage croisé : rapports transmis du même titulaire (CEMPA ou examinateur médical).
        $rapports = ExamenMedical::transmis()
            ->where('demandeur_id', $demande->demandeur_id)
            ->with(['examinateur', 'centreMedical', 'evaluateur'])
            ->orderByDesc('date_examen')
            ->get();

        return view('evaluateur.demandes.show', compact('demande', 'rapports'));
    }
}
