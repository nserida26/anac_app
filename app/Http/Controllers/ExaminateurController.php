<?php

namespace App\Http\Controllers;

use App\Models\ExamenMedical;
use App\Models\Demandeur;
use App\Models\Examinateur;
use App\Models\Licence;
use App\Services\RapportMedicalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ExaminateurController extends Controller
{
    // Liste des examens
    public function index()
    {
        $user = Auth::user();
        $examinateur = $user->examinateur;
        if(!empty($examinateur)){
            $demandeurs = Demandeur::distinct()->get();
            // Ses rapports et ceux que son centre d'expertise a saisis en son nom (lecture seule).
            $examens = ExamenMedical::visiblesPourExaminateur($examinateur)->with(['demandeur', 'examinateur', 'centreMedical'])->latest()->get();
            return view('examinateur.index', compact('examens', 'demandeurs'));
        } else {
            return redirect()->back()->with('error', 'Aucun examinateur n’est associé à votre compte.');
        }
    }

    // Formulaire de recherche avancée
    public function searchForm()
    {
        $user = Auth::user();
        $examinateur = $user->examinateur;
        
        if(!empty($examinateur)){
            return view('examinateur.search-advanced', compact('examinateur'));
        }
        
        return redirect()->back()->with('error', 'Aucun examinateur n’est associé à votre compte.');
    }

    // Recherche avancée avec filtres
    public function advancedSearch(Request $request)
    {
        $query = Demandeur::query();
        
        // Filtre par licence
        if ($request->filled('licence_number')) {
            $query->whereHas('licence', function($q) use ($request) {
                $q->where('numero_licence', 'LIKE', "%{$request->licence_number}%");
            });
        }
        
        // Filtre par nom
        if ($request->filled('name')) {
            $query->where('np', 'LIKE', "%{$request->name}%");
        }
        
        // Filtre par type de licence
        if ($request->filled('licence_type') && $request->licence_type != 'all') {
            $query->whereHas('licence', function($q) use ($request) {
                $q->where('type_licence', $request->licence_type);
            });
        }
        
        $demandeurs = $query->with('licence')->paginate(20);
        $licenceTypes = Licence::select('type_licence')->distinct()->whereNotNull('type_licence')->pluck('type_licence');
        
        if ($request->ajax()) {
            return response()->json([
                'demandeurs' => $demandeurs,
                'licenceTypes' => $licenceTypes
            ]);
        }
        
        return view('examinateur.search-results', compact('demandeurs', 'licenceTypes'));
    }

    // Formulaire de création
    public function create(Request $request, Demandeur $demandeur)
    {
        $user = Auth::user();
        $examinateur = $user->examinateur;
        
        if(!empty($examinateur)){
            $licenceNumber = $request->get('licence', '');
            return view('examinateur.create', compact('demandeur', 'examinateur', 'licenceNumber'));
        }
        
        return redirect()->route('examinateur')->with('error', 'Accès non autorisé');
    }

    // Stocker un nouvel examen
    public function store(Request $request, RapportMedicalService $rapports)
    {
        // L'examinateur est celui du compte connecté, jamais une valeur du formulaire.
        $examinateur = Auth::user()->examinateur;
        abort_unless($examinateur, 403);

        $donnees = $request->validate(RapportMedicalService::regles(true) + [
            'demandeur_id' => 'required|exists:demandeurs,id',
        ]);

        $rapports->creer($donnees, $request->file('rapport'), $request->file('attestation'), $examinateur);

        return redirect()->route('examinateur')->with('success', 'Examen médical ajouté avec succès.');
    }

    // Afficher un examen
    public function show(ExamenMedical $examen)
    {
        $this->authorize('view', $examen);

        return view('examinateur.show', compact('examen'));
    }

    // Formulaire d'édition
    public function edit(ExamenMedical $examen)
    {
        $this->authorize('update', $examen);

        return view('examinateur.edit', compact('examen'));
    }

    // Mettre à jour un examen
    public function update(Request $request, ExamenMedical $examen, RapportMedicalService $rapports)
    {
        $this->authorize('update', $examen);
        $donnees = $request->validate(RapportMedicalService::regles(false));

        $rapports->modifier($examen, $donnees, $request->file('rapport'), $request->file('attestation'));

        return redirect()->route('examinateur')->with('success', 'Examen médical mis à jour.');
    }

    // Supprimer un examen
    public function destroy(ExamenMedical $examen, RapportMedicalService $rapports)
    {
        $this->authorize('delete', $examen);
        $rapports->supprimer($examen);

        return redirect()->route('examinateur')->with('success', 'Examen médical supprimé.');
    }

    /** Transmet le rapport à l'ANAC (évaluateur) : il n'est plus modifiable ensuite. */
    public function valider(ExamenMedical $examen)
    {
        $this->authorize('transmettre', $examen);
        $examen->update([
            'valider_examinateur' => true
        ]);

        return redirect()->route('examinateur')->with('success', 'Examen médical validé.');
    }
}