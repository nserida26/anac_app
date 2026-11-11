<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ServitDocumentPrive;
use App\Models\Demandeur;
use App\Models\DesignationExaminateur;
use App\Models\Formation;
use App\Models\SollicitationExaminateur;
use App\Services\SollicitationExaminateurService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Espace de l'Examinateur ANAC (même présentation qu'un centre de formation).
 * Consultation toujours possible ; les actions exigent une autorisation en vigueur
 * pour la date et le type de licence de l'examen (contrôlé par le service).
 */
class EspaceExaminateurAnacController extends Controller
{
    use ServitDocumentPrive;

    public function __construct(private SollicitationExaminateurService $sollicitations)
    {
    }

    public function index()
    {
        $examinateur = $this->examinateur();

        $autorisations = $examinateur->designationsExaminateur()->with('typesLicence')->orderByDesc('date_fin')->get();
        $enAttente = SollicitationExaminateur::pourExaminateur($examinateur)
            ->where('statut', SollicitationExaminateur::EN_ATTENTE)
            ->with(['centreFormation', 'demandeur', 'typeLicence'])
            ->orderBy('date_examen')
            ->get();

        $stats = [
            'autorisations_en_vigueur' => $autorisations->filter->estEnVigueur()->count(),
            'sollicitations_en_attente' => $enAttente->count(),
            'sollicitations_acceptees' => SollicitationExaminateur::pourExaminateur($examinateur)->where('statut', SollicitationExaminateur::ACCEPTEE)->count(),
            'examens' => $this->requeteExamens($examinateur)->count(),
        ];

        return view('examinateur_anac.index', compact('examinateur', 'autorisations', 'enAttente', 'stats'));
    }

    public function sollicitations(Request $request)
    {
        $sollicitations = SollicitationExaminateur::pourExaminateur($this->examinateur())
            ->with(['centreFormation', 'demandeur', 'typeLicence', 'typeFormation', 'formation'])
            ->when(in_array($request->statut, SollicitationExaminateur::STATUTS, true), fn ($q) => $q->where('statut', $request->statut))
            ->orderByDesc('date_examen')
            ->paginate(15)
            ->withQueryString();

        return view('examinateur_anac.sollicitations', compact('sollicitations'));
    }

    public function examens()
    {
        $examens = $this->requeteExamens($this->examinateur())
            ->with(['demandeur', 'centreFormation', 'typeLicence', 'typeFormation'])
            ->orderByDesc('date_formation')
            ->paginate(15);

        return view('examinateur_anac.examens', compact('examens'));
    }

    public function accepter(SollicitationExaminateur $sollicitation)
    {
        $this->authorize('repondre', $sollicitation);

        return $this->retour($this->sollicitations->accepter($sollicitation), 'trans.sollicitation_acceptee_succes');
    }

    public function refuser(Request $request, SollicitationExaminateur $sollicitation)
    {
        $this->authorize('repondre', $sollicitation);
        $request->validate(['motif_refus' => 'required|string|max:2000']);

        return $this->retour($this->sollicitations->refuser($sollicitation, $request->motif_refus), 'trans.sollicitation_refusee_succes');
    }

    public function rapport(Request $request, SollicitationExaminateur $sollicitation)
    {
        $this->authorize('repondre', $sollicitation);
        $request->validate([
            'rapport' => 'required|file|mimes:pdf|max:10240',
            'attestation' => 'required|file|mimes:pdf|max:10240',
        ]);

        return $this->retour(
            $this->sollicitations->deposerRapport($sollicitation, $request->file('rapport'), $request->file('attestation')),
            'trans.rapport_examen_depose'
        );
    }

    /** Document de sa propre autorisation (disque privé). */
    public function document(DesignationExaminateur $designation)
    {
        abort_unless((int) $designation->demandeur_id === (int) $this->examinateur()->id, 403);

        return $this->servirDocumentPrive(DesignationExaminateur::DISQUE_DOCUMENT, $designation->document);
    }

    private function examinateur(): Demandeur
    {
        $demandeur = Auth::user()->demandeur;
        abort_unless($demandeur, 403);

        return $demandeur;
    }

    /** Examens enregistrés par l'examinateur (sollicitations réalisées ou saisie directe). */
    private function requeteExamens(Demandeur $examinateur)
    {
        return Formation::duFormateur($examinateur)->where('qualite_formateur', 'examinateur');
    }

    private function retour(?string $refus, string $succes)
    {
        return back()->with($refus ? 'error' : 'success', $refus ?: __($succes));
    }
}
