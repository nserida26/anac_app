<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\CentreFormationConnecte;
use App\Models\DeclarationFormation;
use App\Models\Demandeur;
use App\Models\DispositifFormation;
use App\Models\ExaminateurCentre;
use App\Models\Instructeur;
use App\Models\TypeFormation;
use App\Models\TypeLicence;
use App\Services\DeclarationFormationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Côté centre de formation (ou instructeur) : déclarer une formation pour un ou plusieurs
 * titulaires et/ou ressortissants mauritaniens non titulaires ; la déclaration va au PEL.
 */
class DeclarationFormationController extends Controller
{
    use CentreFormationConnecte;

    public const PARTICIPANT_TITULAIRE = 'titulaire';
    public const PARTICIPANT_NON_TITULAIRE = 'non_titulaire';

    public function __construct(private DeclarationFormationService $declarations)
    {
    }

    public function index()
    {
        $declarations = DeclarationFormation::where('centre_formation_id', $this->centreConnecte()->id)
            ->with(['typeFormation', 'participants'])
            ->latest()
            ->paginate(15);

        return view('centre.declarations.index', compact('declarations'));
    }

    public function create(Request $request)
    {
        $centre = $this->centreConnecte();

        return view('centre.declarations.create', [
            'centre' => $centre,
            // Titulaire présélectionné depuis la recherche du tableau de bord
            'titulaire' => $request->filled('demandeur_id') ? Demandeur::with('licence')->find($request->demandeur_id) : null,
            'typeFormations' => TypeFormation::orderBy('nom')->get(),
            'typeLicences' => TypeLicence::orderBy('nom')->get(),
            'instructeurs' => Instructeur::where('centre_formation_id', $centre->id)->where('statut', 'actif')->get(),
            'examinateurs' => ExaminateurCentre::where('centre_formation_id', $centre->id)->where('statut_validation', 'valide')
                ->where('date_fin_validite', '>=', now())->get(),
            'dispositifs' => DispositifFormation::where('centre_formation_id', $centre->id)->where('statut', 'operationnel')->with('simulateur')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $centre = $this->centreConnecte();
        $titulaire = self::PARTICIPANT_TITULAIRE;
        $nonTitulaire = self::PARTICIPANT_NON_TITULAIRE;

        $donnees = $request->validate([
            'type_formation_id' => 'required|integer|exists:type_formations,id',
            'type_licence_id' => 'nullable|integer|exists:type_licences,id',
            'intitule' => 'nullable|string|max:255',
            'date_formation' => 'required|date',
            'lieu' => 'nullable|string|max:255',
            // Personnel du centre connecté uniquement
            'instructeur_id' => ['nullable', Rule::exists('instructeurs', 'id')->where('centre_formation_id', $centre->id)->where('statut', 'actif')],
            'examinateur_id' => ['nullable', Rule::exists('examinateurs_centre', 'id')->where('centre_formation_id', $centre->id)
                ->where('statut_validation', 'valide')->where(fn ($q) => $q->where('date_fin_validite', '>=', now()->toDateString()))],
            'dispositif_formation_id' => ['nullable', Rule::exists('dispositifs_formation', 'id')->where('centre_formation_id', $centre->id)->where('statut', 'operationnel')],
        ]);

        $request->validate([
            'document' => 'required|file|mimes:pdf|max:10240',
            // Rapport d'examen obligatoire dès qu'un examinateur intervient
            'rapport' => 'nullable|required_with:examinateur_id|file|mimes:pdf|max:10240',
            'participants' => 'required|array|min:1',
            'participants.*.type' => ['required', Rule::in([$titulaire, $nonTitulaire])],
            'participants.*.demandeur_id' => "nullable|required_if:participants.*.type,{$titulaire}|integer|exists:demandeurs,id",
            'participants.*.nom' => "nullable|required_if:participants.*.type,{$nonTitulaire}|string|max:100",
            'participants.*.prenom' => "nullable|required_if:participants.*.type,{$nonTitulaire}|string|max:100",
            'participants.*.date_naissance' => "nullable|required_if:participants.*.type,{$nonTitulaire}|date|before:today",
            // NNI mauritanien : 10 chiffres
            'participants.*.nni' => "nullable|required_if:participants.*.type,{$nonTitulaire}|digits:10",
            'participants.*.attestation' => 'nullable|file|mimes:pdf|max:10240',
        ]);

        $participants = collect($request->input('participants'))->map(function (array $p, $index) use ($request, $titulaire) {
            $estTitulaire = $p['type'] === $titulaire;

            return [
                'demandeur_id' => $estTitulaire ? (int) $p['demandeur_id'] : null,
                'nom' => $estTitulaire ? null : $p['nom'],
                'prenom' => $estTitulaire ? null : $p['prenom'],
                'date_naissance' => $estTitulaire ? null : $p['date_naissance'],
                'nni' => $estTitulaire ? null : $p['nni'],
                'attestation' => $request->file("participants.{$index}.attestation"),
            ];
        })->values()->all();

        $refus = $this->declarations->declarer($centre, $donnees, $request->file('document'), $request->file('rapport'), $participants);
        if ($refus) {
            return back()->withInput()->with('error', $refus);
        }

        return redirect()->route('centre.declarations.index')->with('success', __('trans.declaration_envoyee_pel'));
    }

    public function show(DeclarationFormation $declaration)
    {
        $this->authorize('view', $declaration);
        $declaration->load(['typeFormation', 'typeLicence', 'instructeur', 'examinateur', 'participants.demandeur.licence', 'participants.formation']);

        return view('centre.declarations.show', compact('declaration'));
    }
}
