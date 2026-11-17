<?php 
namespace App\Http\Controllers;

use App\Models\RattachementExaminateurAnac;
use App\Services\RattachementExaminateurAnacService;
use App\Models\Formation;
use App\Models\TypeFormation;
use App\Models\TypeLicence;
use App\Models\Instructeur;
use App\Models\ExaminateurCentre;
use App\Models\DispositifFormation;
use App\Models\CentreFormation;
use App\Models\Demandeur;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;


use App\Models\CentreLicence;
use App\Models\Licence;
use App\Models\LicenceDemandeur;

use App\Models\Simulateur;
class CentreController extends Controller
{
    use Concerns\CentreFormationConnecte;


    /** Un instructeur (personne physique) n'a ni instructeurs ni examinateurs rattachÃ©s. */
    private function exigerPersonnelRattachable(): void
    {
        abort_if($this->centreConnecte()->estInstructeur(), 404);
    }

public function index(Request $request)
{
    $user = Auth::user();
    $centre = $this->centreConnecte();
    
    
    // Statistiques
    $totalFormations = Formation::where('centre_formation_id', $centre->id)->count();
    $totalInstructeurs = Instructeur::where('centre_formation_id', $centre->id)
                                    ->where('statut', 'actif')
                                    ->count();
    $totalExaminateurs = ExaminateurCentre::where('centre_formation_id', $centre->id)
                                          ->where('statut_validation', 'valide')
                                          ->where('date_fin_validite', '>=', now())
                                          ->count();
    $totalDispositifs = DispositifFormation::where('centre_formation_id', $centre->id)
                                           ->where('statut', 'operationnel')
                                           ->count();
    
    $formations = Formation::with(['typeFormation', 'typeLicence', 'instructeur', 'examinateur', 'dispositifFormation.simulateur', 'demandeur.user'])
                           ->where('centre_formation_id', $centre->id)
                           ->latest()
                           ->paginate(10);
    
    return view('centre.index', compact(
        'formations',
        'centre',
        'totalFormations',
        'totalInstructeurs',
        'totalExaminateurs',
        'totalDispositifs'
    ));
}

// Ajout d'une formation : voir DeclarationFormationController (dÃ©claration transmise au PEL).

    // Gestion des instructeurs
    public function instructeurs()
    {
        $this->exigerPersonnelRattachable();
        $user = Auth::user();
        $centre = $this->centreConnecte();
        
        $instructeurs = Instructeur::where('centre_formation_id', $centre->id)
                                   ->latest()
                                   ->paginate(10);
        
        return view('centre.instructeurs.index', compact('instructeurs', 'centre'));
    }
    
    public function storeInstructeur(Request $request)
    {
        $this->exigerPersonnelRattachable();
        $request->validate([
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'email' => 'required|email|unique:instructeurs,email',
            'telephone' => 'required|string|max:20',
            'numero_licence' => 'required|string|max:50',
            'date_naissance' => 'required|date',
            'nationalite' => 'required|string|max:100',
            'adresse' => 'required|string',
            'document_justificatif' => 'required|file|mimes:pdf|max:10240',
            'qualifications' => 'nullable|array'
        ]);
        
        try {
            $user = Auth::user();
            $centre = $this->centreConnecte();
            
            $instructeur = new Instructeur();
            $instructeur->centre_formation_id = $centre->id;
            $instructeur->nom = $request->nom;
            $instructeur->prenom = $request->prenom;
            $instructeur->email = $request->email;
            $instructeur->telephone = $request->telephone;
            $instructeur->numero_licence = $request->numero_licence;
            $instructeur->date_naissance = $request->date_naissance;
            $instructeur->nationalite = $request->nationalite;
            $instructeur->adresse = $request->adresse;
            $instructeur->qualifications = $request->qualifications;
            
            if ($request->hasFile('document_justificatif')) {
                $path = $request->file('document_justificatif')->store('instructeurs/documents', 'public');
                $instructeur->document_justificatif = $path;
            }
            
            $instructeur->save();
            
            return redirect()->route('centre.instructeurs')
                             ->with('success', __('trans.instructeur_added_successfully'));
                             
        } catch (\Exception $e) {
            return back()->withInput()
                         ->with('error', __('trans.error_adding_instructeur') . ': ' . $e->getMessage());
        }
    }
    
    // Gestion des examinateurs
    public function examinateurs()
    {
        $this->exigerPersonnelRattachable();
        $user = Auth::user();
        $centre = $this->centreConnecte();
        
        $examinateurs = ExaminateurCentre::where('centre_formation_id', $centre->id)
                                         ->latest()
                                         ->paginate(10);

        // Examinateurs ANAC déclarés par le centre (actifs ou non selon leur autorisation)
        $rattachementsAnac = RattachementExaminateurAnac::where('centre_formation_id', $centre->id)
            ->actifs()
            ->with(['examinateur.designationsExaminateur.typesLicence', 'examinateur.user'])
            ->latest()
            ->get();
        
        return view('centre.examinateurs.index', compact('examinateurs', 'centre', 'rattachementsAnac'));
    }

    /**
     * Déclare (rattache) un Examinateur ANAC existant au centre connecté.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Services\RattachementExaminateurAnacService  $rattachements
     * @return \Illuminate\Http\RedirectResponse
     */
    public function rattacherExaminateurAnac(Request $request, RattachementExaminateurAnacService $rattachements)
    {
        $this->exigerPersonnelRattachable();
        $request->validate(['demandeur_id' => 'required|integer|exists:demandeurs,id']);

        $refus = $rattachements->rattacher($this->centreConnecte(), Demandeur::findOrFail($request->demandeur_id));

        return redirect()->route('centre.examinateurs')
            ->with($refus ? 'error' : 'success', $refus ?: __('trans.rattachement_fait'));
    }

    /**
     * Retire un Examinateur ANAC de la liste du centre (historisé).
     *
     * @param  int  $id
     * @param  \App\Services\RattachementExaminateurAnacService  $rattachements
     * @return \Illuminate\Http\RedirectResponse
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException si le rattachement n'appartient pas au centre
     */
    public function retirerExaminateurAnac($id, RattachementExaminateurAnacService $rattachements)
    {
        $this->exigerPersonnelRattachable();
        $rattachement = RattachementExaminateurAnac::where('centre_formation_id', $this->centreConnecte()->id)->findOrFail($id);

        $refus = $rattachements->retirer($rattachement);

        return redirect()->route('centre.examinateurs')
            ->with($refus ? 'error' : 'success', $refus ?: __('trans.rattachement_retire'));
    }
    
    public function storeExaminateur(Request $request)
    {
        $this->exigerPersonnelRattachable();
        $request->validate(ExaminateurCentre::reglesDeclaration());

        try {
            ExaminateurCentre::declarer($this->centreConnecte()->id, $request->all(), $request->file('document_justificatif'));

            return redirect()->route('centre.examinateurs')
                             ->with('success', __('trans.examinateur_added_successfully'));

        } catch (\Exception $e) {
            return back()->withInput()
                         ->with('error', __('trans.error_adding_examinateur') . ': ' . $e->getMessage());
        }
    }

    // Gestion des dispositifs de formation
    public function dispositifs()
    {
        $user = Auth::user();
        $centre = $this->centreConnecte();
        
        $dispositifs = DispositifFormation::where('centre_formation_id', $centre->id)
                                          ->with('simulateur')
                                          ->latest()
                                          ->paginate(10);
        
        $simulateurs = Simulateur::all();
        
        return view('centre.dispositifs.index', compact('dispositifs', 'centre', 'simulateurs'));
    }
    
    public function storeDispositif(Request $request)
    {
        $request->validate($this->reglesDispositif(true));
        
        try {
            $user = Auth::user();
            $centre = $this->centreConnecte();
            
            $dispositif = new DispositifFormation();
            $dispositif->centre_formation_id = $centre->id;
            $dispositif->simulateur_id = $request->simulateur_id;
            $dispositif->date_acquisition = $request->date_acquisition;
            $dispositif->date_derniere_certification = $request->date_derniere_certification;
            $dispositif->date_expiration_certification = $request->date_expiration_certification;
            $dispositif->notes = $request->notes;
            $dispositif->statut = $request->input('statut', DispositifFormation::STATUT_OPERATIONNEL);
            
            if ($request->hasFile('certificat_document')) {
                $path = $request->file('certificat_document')->store('dispositifs/certificats', 'public');
                $dispositif->certificat_document = $path;
            }
            
            $dispositif->save();
            
            return redirect()->route('centre.dispositifs')
                             ->with('success', __('trans.dispositif_added_successfully'));
                             
        } catch (\Exception $e) {
            return back()->withInput()
                         ->with('error', __('trans.error_adding_dispositif') . ': ' . $e->getMessage());
        }
    }

    /**
     * Modifie un dispositif du centre connecté (dates, statut, notes, certificat facultatif).
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException si le dispositif n'appartient pas au centre
     */
    public function updateDispositif(Request $request, $id)
    {
        $donnees = $request->validate($this->reglesDispositif(false));

        $dispositif = DispositifFormation::where('centre_formation_id', $this->centreConnecte()->id)
            ->findOrFail($id);

        $donnees['statut'] = $donnees['statut'] ?? $dispositif->statut;
        $dispositif->fill(collect($donnees)->except('certificat_document')->all());

        if ($request->hasFile('certificat_document')) {
            if ($dispositif->certificat_document) {
                Storage::disk('public')->delete($dispositif->certificat_document);
            }
            $dispositif->certificat_document = $request->file('certificat_document')->store('dispositifs/certificats', 'public');
        }

        $dispositif->save();

        return redirect()->route('centre.dispositifs')
            ->with('success', __('trans.dispositif_updated_successfully'));
    }

    /**
     * Règles de validation d'un dispositif, communes à l'ajout et à la modification.
     *
     * @param  bool  $certificatObligatoire  vrai à l'ajout ; à la modification, l'ancien certificat est conservé
     * @return array<string, string>
     */
    private function reglesDispositif(bool $certificatObligatoire): array
    {
        return [
            'simulateur_id' => 'required|exists:simulateurs,id',
            'date_acquisition' => 'required|date',
            'date_derniere_certification' => 'required|date',
            'date_expiration_certification' => 'required|date|after:date_derniere_certification',
            'statut' => 'nullable|in:' . implode(',', DispositifFormation::STATUTS),
            'certificat_document' => ($certificatObligatoire ? 'required' : 'nullable') . '|file|mimes:pdf|max:10240',
            'notes' => 'nullable|string',
        ];
    }


public function searchDemandeurs(Request $request)
{
    $search = $request->get('search');
    $page = $request->get('page', 1);
    
    $query = Demandeur::with(['user', 'licences' => function($q) {
        $q->latest();
    }]);
    
    if ($search) {
        $query->where(function($q) use ($search) {
            $q->where('np', 'LIKE', "%{$search}%")
              ->orWhereHas('user', function($q) use ($search) {
                  $q->where('email', 'LIKE', "%{$search}%");
              })
              ->orWhereHas('licence', function($q) use ($search) {
                  $q->where('numero_licence', 'LIKE', "%{$search}%")
                    ->orWhere('num_licence', 'LIKE', "%{$search}%");
              });
        });
    }
    
    $demandeurs = $query->paginate(10, ['*'], 'page', $page);
    
    $results = $demandeurs->map(function($demandeur) {
        $licence = $demandeur->licences->first();
        $licenceNumber = null;
        
        if ($licence) {
            // Chercher dans les différentes tables de licences
            if ($licence instanceof Licence) {
                $licenceNumber = $licence->numero_licence;
            } elseif ($licence instanceof LicenceDemandeur) {
                $licenceNumber = $licence->num_licence;
            }
        }
        
        return [
            'id' => $demandeur->id,
            'np' => $demandeur->np,
            'email' => $demandeur->user->email ?? null,
            'licence_number' => $licenceNumber
        ];
    });
    
    return response()->json([
        'results' => $results,
        'pagination' => [
            'more' => $demandeurs->hasMorePages()
        ]
    ]);
}

// app/Http/Controllers/CentreController.php

public function searchByLicence(Request $request)
{
    $licenceNumber = $request->get('licence_number');
    
    if (strlen($licenceNumber) < 3) {
        return response()->json([
            'success' => false,
            'message' => __('trans.enter_at_least_3_characters')
        ]);
    }
    
    try {
        // Rechercher directement dans la table licences
        $licences = Licence::where('numero_licence', 'LIKE', "%{$licenceNumber}%")
            ->with(['demandeur.user'])
            ->get();
        
        $results = [];
        
        foreach ($licences as $licence) {
            if ($licence->demandeur) {
                $results[] = [
                    'id' => $licence->demandeur->id,
                    'np' => $licence->demandeur->np,
                    'email' => $licence->demandeur->user->email ?? null,
                    'licence_number' => $licence->numero_licence,
                    'date_naissance' => $licence->demandeur->date_naissance ? $licence->demandeur->date_naissance : null,
                    'nationalite' => $licence->demandeur->nationalite ?? 'N/A'
                ];
            }
        }
        
        return response()->json([
            'success' => true,
            'demandeurs' => $results
        ]);
        
    } catch (\Exception $e) {
        \Log::error('Erreur recherche par licence: ' . $e->getMessage());
        
        return response()->json([
            'success' => false,
            'message' => __('trans.error_searching_demandeur'),
            'demandeurs' => []
        ]);
    }
}

public function getDemandeurDetails(Request $request)
{
    $demandeurId = $request->get('demandeur_id');
    
    $demandeur = Demandeur::with(['user', 'licence'])->find($demandeurId);
    
    if (!$demandeur) {
        return response()->json([
            'success' => false,
            'message' => __('trans.demandeur_not_found')
        ]);
    }
    
    // Préparer les informations de la licence
    $licenceInfo = null;
    if ($demandeur->licence) {
        $licenceInfo = [
            'numero_licence' => $demandeur->licence->numero_licence,
            'categorie' => $demandeur->licence->categorie_licence ?? null,
            'type_licence' => $demandeur->licence->type_licence ?? null,
            'date_deliverance' => $demandeur->licence->date_deliverance ? $demandeur->licence->date_deliverance : null,
            'date_expiration' => $demandeur->licence->date_expiration ? $demandeur->licence->date_expiration : null,
            'machine_licence' => $demandeur->licence->machine_licence ?? null
        ];
    }
    
    return response()->json([
        'success' => true,
        'demandeur' => [
            'id' => $demandeur->id,
            'np' => $demandeur->np,
            'date_naissance' => $demandeur->date_naissance ? $demandeur->date_naissance : null,
            'lieu_naissance' => $demandeur->lieu_naissance,
            'nationalite' => $demandeur->nationalite,
            'adresse' => $demandeur->adresse,
            'adresse_employeur' => $demandeur->adresse_employeur,
            'user' => [
                'email' => $demandeur->user->email ?? null
            ],
            'licence' => $licenceInfo
        ]
    ]);
}
// app/Http/Controllers/CentreController.php

public function show($id)
{
    $user = Auth::user();
    $centre = $this->centreConnecte();
    
    
    // Récupérer la formation avec toutes ses relations
    $formation = Formation::with([
        'typeFormation',
        'typeLicence',
        'instructeur',
        'examinateur',
        'dispositifFormation.simulateur',
        'demandeur.user',
        'demandeur.licence',
        'centreFormation'
    ])->where('centre_formation_id', $centre->id)
      ->findOrFail($id);
    
    return view('centre.formations.show', compact('formation', 'centre'));
}
// app/Http/Controllers/CentreController.php

public function licences()
{
    $user = Auth::user();
    $centre = $this->centreConnecte();
    
    
    $licences = CentreLicence::where('centre_formation_id', $centre->id)
        ->with('typeLicence')
        ->orderBy('date_expiration', 'desc')
        ->paginate(10);
    
    $typeLicences = TypeLicence::all();
    
    return view('centre.licences.index', compact('licences', 'centre', 'typeLicences'));
}

public function storeLicence(Request $request)
{
    $request->validate([
        'type_licence_id' => 'required|exists:type_licences,id',
        'date_obtention' => 'required|date',
        'date_expiration' => 'required|date|after:date_obtention',
        'document_justificatif' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240'
    ]);
    
    try {
        $user = Auth::user();
        $centre = $this->centreConnecte();
        
        
        $licence = new CentreLicence();
        $licence->centre_formation_id = $centre->id;
        $licence->type_licence_id = $request->type_licence_id;
        $licence->date_obtention = $request->date_obtention;
        $licence->date_expiration = $request->date_expiration;
        $licence->statut = 'actif';
        
        if ($request->hasFile('document_justificatif')) {
            $path = $request->file('document_justificatif')->store('centre/licences', 'public');
            $licence->document_justificatif = $path;
        }
        
        $licence->save();
        
        return redirect()->route('centre.licences')
            ->with('success', __('trans.licence_added_successfully'));
            
    } catch (\Exception $e) {
        \Log::error('Erreur ajout licence centre: ' . $e->getMessage());
        
        return back()->withInput()
            ->with('error', __('trans.error_adding_licence') . ': ' . $e->getMessage());
    }
}


public function updateLicence(Request $request, $id)
{
    $request->validate([
        'type_licence_id' => 'required|exists:type_licences,id',
        'date_obtention' => 'required|date',
        'date_expiration' => 'required|date|after:date_obtention',
        'document_justificatif' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240'
    ]);
    
    try {
        $user = Auth::user();
        $centre = $this->centreConnecte();
        
        $licence = CentreLicence::where('centre_formation_id', $centre->id)
            ->findOrFail($id);
        
        $licence->type_licence_id = $request->type_licence_id;
        $licence->date_obtention = $request->date_obtention;
        $licence->date_expiration = $request->date_expiration;
        
        // Mise à jour automatique du statut
        if ($request->date_expiration < now()) {
            $licence->statut = 'expire';
        } else {
            $licence->statut = 'actif';
        }
        
        if ($request->hasFile('document_justificatif')) {
            // Supprimer l'ancien document
            if ($licence->document_justificatif) {
                Storage::disk('public')->delete($licence->document_justificatif);
            }
            
            $path = $request->file('document_justificatif')->store('centre/licences', 'public');
            $licence->document_justificatif = $path;
        }
        
        $licence->save();
        
        return redirect()->route('centre.licences')
            ->with('success', __('trans.licence_updated_successfully'));
            
    } catch (\Exception $e) {
        \Log::error('Erreur modification licence centre: ' . $e->getMessage());
        
        return back()->withInput()
            ->with('error', __('trans.error_updating_licence') . ': ' . $e->getMessage());
    }
}

public function destroyLicence($id)
{
    try {
        $user = Auth::user();
        $centre = $this->centreConnecte();
        
        $licence = CentreLicence::where('centre_formation_id', $centre->id)
            ->findOrFail($id);
        
        // Supprimer le document
        if ($licence->document_justificatif) {
            Storage::disk('public')->delete($licence->document_justificatif);
        }
        
        $licence->delete();
        
        return response()->json([
            'success' => true,
            'message' => __('trans.licence_deleted_successfully')
        ]);
        
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => __('trans.error_deleting_licence')
        ], 500);
    }
}
}