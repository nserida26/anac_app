<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ServitDocumentPrive;
use App\Http\Controllers\Controller;
use App\Models\CentreFormation;
use App\Models\DeclarationFormation;
use App\Models\Formation;
use App\Models\ParticipantDeclaration;
use App\Services\DeclarationFormationService;
use Illuminate\Http\Request;

/**
 * Côté PEL : déclarations de formation des centres ; validation ou rejet de chaque participant.
 */
class DeclarationFormationController extends Controller
{
    use ServitDocumentPrive;

    public function __construct(private DeclarationFormationService $declarations)
    {
    }

    public function index(Request $request)
    {
        $declarations = DeclarationFormation::with(['centreFormation', 'typeFormation', 'participants'])
            ->when(in_array($request->statut, [DeclarationFormation::SOUMISE, DeclarationFormation::TRAITEE], true), fn ($q) => $q->where('statut', $request->statut))
            ->when($request->filled('centre'), fn ($q) => $q->where('centre_formation_id', $request->centre))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $centres = CentreFormation::whereIn('id', DeclarationFormation::select('centre_formation_id'))->orderBy('libelle')->pluck('libelle', 'id');
        $enAttente = DeclarationFormation::where('statut', DeclarationFormation::SOUMISE)->count();

        return view('admin.declarations_formation.index', compact('declarations', 'centres', 'enAttente'));
    }

    public function show(DeclarationFormation $declaration)
    {
        $this->authorize('view', $declaration);
        $declaration->load(['centreFormation', 'typeFormation', 'typeLicence', 'instructeur', 'examinateur', 'dispositifFormation',
            'participants.demandeur.licence', 'participants.traitePar', 'participants.formation']);

        return view('admin.declarations_formation.show', compact('declaration'));
    }

    public function decider(Request $request, ParticipantDeclaration $participant)
    {
        $this->authorize('decider', $participant->declaration);
        $request->validate([
            'decision' => 'required|in:valider,rejeter',
            'motif_rejet' => 'nullable|required_if:decision,rejeter|string|max:2000',
        ]);

        $refus = $this->declarations->decider($participant, $request->user(), $request->decision === 'valider', $request->motif_rejet);

        return back()->with($refus ? 'error' : 'success', $refus ?: __('trans.decision_enregistree'));
    }

    public function toutValider(Request $request, DeclarationFormation $declaration)
    {
        $this->authorize('decider', $declaration);

        $refus = $this->declarations->toutValider($declaration, $request->user());

        return back()->with($refus ? 'error' : 'success', $refus ?: __('trans.declaration_validee'));
    }

    /** Rapport d'examen de la déclaration (disque privé). */
    public function rapport(DeclarationFormation $declaration)
    {
        $this->authorize('view', $declaration);

        return $this->servirDocumentPrive(Formation::DISQUE_RAPPORT, $declaration->rapport);
    }
}
