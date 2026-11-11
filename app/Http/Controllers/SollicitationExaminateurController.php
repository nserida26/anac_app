<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\CentreFormationConnecte;
use App\Models\DesignationExaminateur;
use App\Models\SollicitationExaminateur;
use App\Models\TypeFormation;
use App\Services\SollicitationExaminateurService;
use Illuminate\Http\Request;

/**
 * Côté centre de formation (ou instructeur) : solliciter un Examinateur ANAC
 * pour examiner un stagiaire, suivre et annuler ses sollicitations.
 */
class SollicitationExaminateurController extends Controller
{
    use CentreFormationConnecte;

    public function __construct(private SollicitationExaminateurService $sollicitations)
    {
    }

    public function index(Request $request)
    {
        $sollicitations = SollicitationExaminateur::where('centre_formation_id', $this->centreConnecte()->id)
            ->with(['designation.demandeur', 'demandeur', 'typeLicence', 'formation'])
            ->when(in_array($request->statut, SollicitationExaminateur::STATUTS, true), fn ($q) => $q->where('statut', $request->statut))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('centre.sollicitations.index', compact('sollicitations'));
    }

    public function create()
    {
        $this->centreConnecte();

        // Examinateurs ANAC dont l'autorisation est en vigueur aujourd'hui
        $autorisations = DesignationExaminateur::enVigueur()
            ->with(['demandeur', 'typesLicence'])
            ->get()
            ->sortBy(fn ($a) => optional($a->demandeur)->np);
        $typeFormations = TypeFormation::orderBy('id')->get();

        return view('centre.sollicitations.create', compact('autorisations', 'typeFormations'));
    }

    public function store(Request $request)
    {
        $donnees = $request->validate([
            'designation_examinateur_id' => 'required|integer|exists:designations_examinateur,id',
            'demandeur_id' => 'required|integer|exists:demandeurs,id',
            'type_licence_id' => 'required|integer|exists:type_licences,id',
            'type_formation_id' => 'nullable|integer|exists:type_formations,id',
            'date_examen' => 'required|date|after_or_equal:today',
            'lieu' => 'nullable|string|max:255',
            'message' => 'nullable|string|max:2000',
        ]);

        $refus = $this->sollicitations->solliciter($this->centreConnecte(), $donnees);
        if ($refus) {
            return back()->withInput()->with('error', $refus);
        }

        return redirect()->route('centre.sollicitations.index')->with('success', __('trans.sollicitation_envoyee'));
    }

    public function annuler(SollicitationExaminateur $sollicitation)
    {
        $this->authorize('gerer', $sollicitation);

        $refus = $this->sollicitations->annuler($sollicitation);

        return back()->with($refus ? 'error' : 'success', $refus ?: __('trans.sollicitation_annulee_succes'));
    }
}
