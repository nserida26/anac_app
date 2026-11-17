<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AvecPagination;
use App\Services\CertificatMedicalService;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use App\Models\Activity;
use App\Models\Approbation;
use App\Models\Autorisation;
use App\Models\Avion;
use Illuminate\Http\Request;

use App\Models\TypeDemande;
use App\Models\TypeLicence;
use App\Models\Demande;
use App\Models\DemandePiece;
use App\Models\CarteStagiare;
use App\Models\ChecklistDemande;
use App\Models\ExaminateurCentre;
use App\Models\Examinateur;
use App\Models\CentreFormation;

use App\Models\Checklist;
use Carbon\Carbon;
use App\Models\CompetenceDemandeur;
use App\Models\DemandeApprobation;
use App\Models\DemandeAutorisation;
use App\Models\Document;
use App\Models\DocumentAutorisation;
use App\Models\EmployeurDemandeur;
use App\Models\EquipeVol;
use App\Models\EtatDemande;
use App\Models\Cachet;

use App\Models\ExperienceDemandeur;
use App\Models\ExperienceMaintenanceDemandeur;
use App\Models\FormationDemandeur;
use App\Models\FretVol;
use App\Models\InterruptionDemandeur;
use App\Models\Itineraire;
use App\Models\ItineraireVol;
use App\Models\Licence;
use App\Models\MedicalExamination;
use App\Models\Paiement;
use App\Models\QualificationDemandeur;
use App\Models\ReceivingParty;
use App\Models\Signature;
use App\Models\TrainingDemandeur;
use App\Models\Demandeur;
use App\Models\TypeAvion;
use App\Models\TypeDocumentAutorisation;
use App\Models\User;
use App\Models\ValidationLicence;
use App\Models\Vol;
use App\Models\VolApprobation;
use App\Services\DemandeLicenceFilters;
use App\Services\DtaApplicationNotificationService;
use App\Services\DtaAutorisationNotificationService;
use App\Services\LicenseApplicationNotificationService;
use App\Services\LicenceExpirationService;
use App\Services\ModificationDemandeService;
use App\Services\InstructeurService;
use App\Http\Requests\UpdateTypeDemandeRequest;
use App\Http\Requests\UpdateTypeLicenceRequest;
use DateInterval;
use DateTime;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;

class AdminController extends Controller
{
    use AvecPagination;


    protected $dsvNotificationService;
    protected $dtaNotificationService;
    protected $dtaAutorisationNotificationService;

    public function __construct(
        LicenseApplicationNotificationService $dsvNotificationService,
        DtaApplicationNotificationService $dtaNotificationService,
        DtaAutorisationNotificationService $dtaAutorisationNotificationService,
    ) {
        $this->dsvNotificationService = $dsvNotificationService;
        $this->dtaNotificationService = $dtaNotificationService;
        $this->dtaAutorisationNotificationService = $dtaAutorisationNotificationService;
    }
    /**
     * Liste des demandes de licence (tableau de bord PEL) au format des listes
     * ANAC : recherche et filtres appliqués en base, pagination côté serveur.
     *
     * @param  \Illuminate\Http\Request          $request
     * @param  \App\Services\DemandeLicenceFilters $filters
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request, DemandeLicenceFilters $filters)
    {
        $search = trim((string) $request->query('q', ''));

        $query = Demande::with([
                'demandeur', 'typeDemande', 'typeLicence', 'etatDemande',
                'imputationActive', 'ordre', 'paiement', 'licence', 'validation', 'facture',
            ])
            ->where('status', '<>', 'En attente');

        // Recherche libre : code de la demande, demandeur, type de demande et
        // type de licence, comme la liste DTA.
        $filters->applySearch($query, $search, ['code'], [
            'demandeur' => 'np',
            'typeDemande' => 'nom_fr',
            'typeLicence' => 'nom',
        ]);

        $resolved = $filters->resolve($request);

        $filters->applyLicenceFilters($query, $resolved);

        $demandes = $filters->paginate($query, $request);

        return view('admin.demandeLicences.index', array_merge([
            'demandes' => $demandes,
            'activeFilterCount' => $filters->countActiveFilters($resolved),
        ], $filters->filterFormData()));
    }

    /**
     * Liste des demandeurs : recherche libre, filtre par nationalité et pagination.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function indexDemandeur(Request $request)
    {
        $search = trim((string) $request->input('q'));
        $nationalite = (string) $request->input('nationalite', '');

        $demandeurs = Demandeur::with(['licence', 'user', 'compagnie'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('np', 'like', '%' . $search . '%')
                        ->orWhere('adresse', 'like', '%' . $search . '%')
                        ->orWhere('nationalite', 'like', '%' . $search . '%');
                });
            })
            ->when($nationalite !== '', function ($query) use ($nationalite) {
                $query->where('nationalite', $nationalite);
            })
            ->orderBy('np')
            ->paginate(15)
            ->withQueryString();

        $nationalites = Demandeur::query()
            ->whereNotNull('nationalite')
            ->distinct()
            ->orderBy('nationalite')
            ->pluck('nationalite');

        return view('admin.demandeurs.index', compact('demandeurs', 'nationalites'));
    }


    public function index_vr()
    {
        //
        $demandeApprobations = DemandeApprobation::with('compagnie')->with('user')
            //->where('statut', '<>', 'EN_ATTENTE')
            ->get();

        return view('admin.demandeApprobations.index', compact('demandeApprobations'));
    }
    public function show_vr($id)
    {
        $demandeApprobation = DemandeApprobation::find($id);
        $user = Auth::user();
        $vols = !empty($demandeApprobation->vols) ? $demandeApprobation->vols : [];
        $compagnie = $demandeApprobation->compagnie;
        $avions = $demandeApprobation->avions;
        $documents = $demandeApprobation->documents;
        $itineraires = $demandeApprobation->itineraires;




        return view('admin.demandeApprobations.show', compact(
            'vols',
            'avions',
            'compagnie',
            'demandeApprobation',
            'itineraires'
        ));
    }
    /**
     * Liste des demandes d'autorisation (espace admin), au format du tableau DTA :
     * recherche libre et pagination côté serveur.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function index_vi(Request $request)
    {
        $search = trim((string) $request->input('q'));

        $perPageOptions = [10, 20, 50, 100];
        $perPage = (int) $request->input('per_page', 20);
        if (! in_array($perPage, $perPageOptions, true)) {
            $perPage = 20;
        }

        $demandeAutorisations = DemandeAutorisation::with([
                'type',
                'typeVol',
                'user.demandeur',
                'etatDemande',
                'avions',
                'paiement',
            ])
            ->soumises() // les brouillons (non soumis par la compagnie) ne sont pas visibles côté ANAC
            ->when($search !== '', function ($query) use ($search) {
                $query->where('code', 'like', '%' . $search . '%');
            })
            ->orderByDesc('date_soumission')
            ->paginate($perPage)
            ->withQueryString();

        return view(
            'admin.demandeAutorisations.index',
            compact('demandeAutorisations', 'perPageOptions', 'perPage')
        );
    }

    function sc()
    {
        $signature  =  Auth::user()->signature;
        $cachet  =  Auth::user()->cachet;

        return view('admin.signature', compact('signature', 'cachet'));
    }

    public function store_sc(Request $request)
    {
        //
        $request->validate([
            'cachet' => 'required|file',
            'signature'  =>  'required|file'
        ]);
        if ($request->hasFile('signature')) {
            $signaturePath = $request->file('signature')->store('sc', 'public');
        } else {
            $signaturePath = null;
        }
        if ($request->hasFile('cachet')) {
            $cachetPath = $request->file('cachet')->store('sc', 'public');
        } else {
            $cachetPath = null;
        }
        $c = Cachet::create([
            'user_id' => auth()->user()->id,
            'cachet' => $cachetPath
        ]);
        $s = Signature::create([
            'nom' => $request->signatory_name,
            'user_id' => auth()->user()->id,
            'signature' => $signaturePath
        ]);

        return redirect()->route('admin.sc')->with('success', 'Signature cree avec succès.');
    }

    public function delete(Request $request)
    {
        $type = $request->type;
        $id = $request->id;

        try {
            if ($type === 'signature') {
                $record = Signature::find($id);
                if ($record) {
                    // Delete the file first
                    if (Storage::exists('uploads/' . $record->signature)) {
                        Storage::delete('uploads/' . $record->signature);
                    }
                    $record->delete();
                }
            } elseif ($type === 'cachet') {
                $record = Cachet::find($id);
                if ($record) {
                    // Delete the file first
                    if (Storage::exists('uploads/' . $record->cachet)) {
                        Storage::delete('uploads/' . $record->cachet);
                    }
                    $record->delete();
                }
            }

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['success' => false]);
        }
    }
    public function show_vi($id)
    {
        //
        $demandeAutorisation = DemandeAutorisation::findOrFail($id);

        // Un brouillon non soumis par la compagnie n'est pas consultable côté ANAC.
        if ($demandeAutorisation->estBrouillon()) {
            return redirect()->route('demandeAutorisations')
                ->with('error', "Cette demande n'a pas encore été soumise par la compagnie.");
        }

        $etatDemande = $demandeAutorisation->etatDemande;
        if (!optional($etatDemande)->dta_annoter && !optional($etatDemande)->dg_annoter_admin && !optional($etatDemande)->dta_rejeter) {
            return redirect()->route('demandeAutorisations')
                ->with('error', "Cette demande n'a pas encore été annotée par la DTA.");
        }

        $vols = $demandeAutorisation->vols;

        $equipe_vols = $demandeAutorisation->equipe;
        $fretVols  = $demandeAutorisation->fret;
        $personnesDeces  = $demandeAutorisation->personnes;
        $receivingParties = $demandeAutorisation->receivingParties;
        $requiredDocs = $demandeAutorisation->requiredDocumentTypes();

        $avions = $demandeAutorisation->avions;

        return view('admin.demandeAutorisations.show', compact('personnesDeces', 'avions', 'receivingParties', 'demandeAutorisation', 'vols', 'equipe_vols', 'fretVols', 'requiredDocs'));
    }

    public function approbations()
    {
        $approbations = Approbation::all();
        return view('admin.approbations.index', compact('approbations'));

        //

    }
    public function showApprobation(Approbation $approbation)
    {
        //

        return view('admin.approbations.show', compact('approbation'));
    }
    public function printApprobation(Approbation $approbation)
    {
        $dg = User::role('dg')->first();
        $demande = $approbation->demande;
        return view('admin.approbations.print', compact('approbation', 'dg', 'demande'));
    }

    public function print(Autorisation $autorisation)
    {

        return view('admin.autorisations.print', compact('autorisation'));
    }

    public function downloadAutorisationPdf(Autorisation $autorisation)
    {
        $pdf = Pdf::loadView('admin.autorisations.print', compact('autorisation'))
            ->setPaper('a4');

        $filename = 'autorisation-' . preg_replace('/[^A-Za-z0-9_-]+/', '-', $autorisation->code_autorisation) . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Liste des autorisations délivrées : recherche par numéro et filtre par validité.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function autorisations(Request $request)
    {
        $search = trim((string) $request->input('q'));
        $statut = (string) $request->input('statut', '');
        $today = now()->toDateString();

        $autorisations = Autorisation::with('demande')
            ->whereHas('demande')
            ->when($search !== '', function ($query) use ($search) {
                $query->where('code_autorisation', 'like', '%' . $search . '%');
            })
            ->when($statut === 'valid', function ($query) use ($today) {
                $query->whereDate('date_expiration', '>=', $today);
            })
            ->when($statut === 'expired', function ($query) use ($today) {
                $query->whereDate('date_expiration', '<', $today);
            })
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.autorisations.index', compact('autorisations'));
    }
    public function showAutorisation(Autorisation $autorisation)
    {
        //

        return view('admin.autorisations.show', compact('autorisation'));
    }
    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    /**
     * Liste des licences délivrées (espace PEL) au format des listes ANAC :
     * recherche et filtres appliqués en base, pagination côté serveur.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function licences(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $type = (string) $request->query('type', '');
        $statut = (string) $request->query('status', '');

        $perPageOptions = [10, 25, 50, 100];
        $perPage = (int) $request->query('per_page', 25);
        if (! in_array($perPage, $perPageOptions, true)) {
            $perPage = 25;
        }

        $query = Licence::with(['demandeur', 'demande'])
            ->when($search !== '', function ($subQuery) use ($search) {
                $like = '%' . $search . '%';

                $subQuery->where(function ($inner) use ($like) {
                    $inner->where('numero_licence', 'like', $like)
                        ->orWhere('np', 'like', $like)
                        ->orWhere('type_licence', 'like', $like)
                        ->orWhere('categorie_licence', 'like', $like)
                        ->orWhere('nationalite', 'like', $like);
                });
            })
            ->when($type !== '' && $type !== 'all', fn ($subQuery) => $subQuery->byType($type))
            ->when($statut === 'expired', fn ($subQuery) => $subQuery->expired())
            ->when($statut === 'expiring_soon', fn ($subQuery) => $subQuery->expiringSoon(15))
            ->when($statut === 'valid', fn ($subQuery) => $subQuery->valid());

        // Filtre de période sur la date d'expiration (bornes incluses).
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        if ($dateFrom && $dateTo) {
            $query->whereBetween('date_expiration', [
                Carbon::parse($dateFrom)->startOfDay(),
                Carbon::parse($dateTo)->endOfDay(),
            ]);
        } elseif ($dateFrom) {
            $query->where('date_expiration', '>=', Carbon::parse($dateFrom)->startOfDay());
        } elseif ($dateTo) {
            $query->where('date_expiration', '<=', Carbon::parse($dateTo)->endOfDay());
        }

        $licences = $query->orderBy('date_expiration')->paginate($perPage)->withQueryString();

        // Get distinct license types for filter dropdown
        $licenseTypes = Licence::getDistinctTypes();

        $activeFilterCount = collect([
            $type !== '' && $type !== 'all',
            $statut !== '',
            filled($dateFrom),
            filled($dateTo),
        ])->filter()->count();

        return view('admin.licences.index', compact(
            'licences',
            'licenseTypes',
            'dateFrom',
            'dateTo',
            'activeFilterCount',
            'perPageOptions',
            'perPage'
        ));
    }

    // Method to send manual notification for a specific licence
    public function sendExpiryNotification(Licence $licence)
    {
        try {
            $result = $licence->sendExpiryNotification();


            if ($result) {
                return redirect()->back()->with('success', __('trans.notification_sent_successfully'));
            }

            return redirect()->back()->with('error', __('trans.notification_failed'));
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    // Method to send notifications for all expiring licences
    public function sendAllExpiryNotifications()
    {
        try {
            $expiringLicences = Licence::valid()
                ->whereBetween('date_expiration', [now(), now()->addDays(15)])
                ->get();

            $sentCount = 0;
            $failedCount = 0;

            foreach ($expiringLicences as $licence) {
                if ($licence->sendExpiryNotification()) {
                    $sentCount++;
                } else {
                    $failedCount++;
                }
            }

            return redirect()->back()->with(
                'success',
                __('trans.notifications_sent', ['sent' => $sentCount, 'failed' => $failedCount])
            );
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
    /**
     * Cartes de stagiaire délivrées : recherche, période de délivrance et
     * pagination côté serveur.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\View\View
     */
    public function carteStagiares(Request $request)
    {
        $recherche = trim((string) $request->input('q'));
        $perPage = $this->perPage($request);
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $cartes = CarteStagiare::query()
            ->when($dateFrom && $dateTo, function ($query) use ($dateFrom, $dateTo) {
                $query->whereBetween('date_deliverance', [
                    Carbon::parse($dateFrom)->startOfDay(),
                    Carbon::parse($dateTo)->endOfDay(),
                ]);
            })
            ->when($dateFrom && ! $dateTo, function ($query) use ($dateFrom) {
                $query->where('date_deliverance', '>=', Carbon::parse($dateFrom)->startOfDay());
            })
            ->when(! $dateFrom && $dateTo, function ($query) use ($dateTo) {
                $query->where('date_deliverance', '<=', Carbon::parse($dateTo)->endOfDay());
            })
            ->when($recherche !== '', function ($query) use ($recherche) {
                $terme = '%' . $recherche . '%';

                $query->where(function ($sousRequete) use ($terme) {
                    $sousRequete->where('numero_carte', 'LIKE', $terme)
                        ->orWhere('np', 'LIKE', $terme);
                });
            })
            ->orderByDesc('date_deliverance')
            ->paginate($perPage)
            ->withQueryString();

        $perPageOptions = $this->perPageOptions;
        $activeFilterCount = collect(['date_from', 'date_to'])
            ->filter(function ($champ) use ($request) {
                return $request->filled($champ);
            })
            ->count();

        return view('admin.stagiares.index', compact(
            'cartes',
            'dateFrom',
            'dateTo',
            'perPage',
            'perPageOptions',
            'activeFilterCount',
            'recherche'
        ));
    }

    /**
     * Validations de licence délivrées : recherche, période, type de licence et
     * pagination côté serveur.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\View\View
     */
    public function validations(Request $request)
    {
        $recherche = trim((string) $request->input('q'));
        $perPage = $this->perPage($request);
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $validations = ValidationLicence::query()
            ->with(['typeLicence', 'demande.demandeur'])
            ->when($dateFrom && $dateTo, function ($query) use ($dateFrom, $dateTo) {
                $query->whereBetween('date_delivrance_licence', [
                    Carbon::parse($dateFrom)->startOfDay(),
                    Carbon::parse($dateTo)->endOfDay(),
                ]);
            })
            ->when($dateFrom && ! $dateTo, function ($query) use ($dateFrom) {
                $query->where('date_delivrance_licence', '>=', Carbon::parse($dateFrom)->startOfDay());
            })
            ->when(! $dateFrom && $dateTo, function ($query) use ($dateTo) {
                $query->where('date_delivrance_licence', '<=', Carbon::parse($dateTo)->endOfDay());
            })
            ->when($request->filled('type_licence'), function ($query) use ($request) {
                $query->where('type_licence_id', $request->input('type_licence'));
            })
            ->when($recherche !== '', function ($query) use ($recherche) {
                $terme = '%' . $recherche . '%';

                $query->where(function ($sousRequete) use ($terme) {
                    $sousRequete->where('num_licence', 'LIKE', $terme)
                        ->orWhereHas('demande.demandeur', function ($demandeur) use ($terme) {
                            $demandeur->where('np', 'LIKE', $terme);
                        });
                });
            })
            ->orderByDesc('date_delivrance_licence')
            ->paginate($perPage)
            ->withQueryString();

        $typeLicences = TypeLicence::orderBy('nom')->get();
        $perPageOptions = $this->perPageOptions;
        $activeFilterCount = collect(['date_from', 'date_to', 'type_licence'])
            ->filter(function ($champ) use ($request) {
                return $request->filled($champ);
            })
            ->count();

        return view('admin.validations.index', compact(
            'validations',
            'dateFrom',
            'dateTo',
            'typeLicences',
            'perPage',
            'perPageOptions',
            'activeFilterCount',
            'recherche'
        ));
    }

    public function showLicence(Licence $licence)
    {
        //

        return view('admin.licences.show', compact('licence'));
    }



    /**
     * Display the specified resource.
     *
     * @param  int  $id 
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
        $demande = Demande::find($id);
        $demandeur = $demande->demandeur;
        $examens = $demande->demandeur->examens;
        $formations = $demande->demandeur->formations;
        //
        $formation_demandeurs = FormationDemandeur::join('demandes', 'demandes.id', 'formation_demandeurs.demande_id')
            ->join('centre_formations', 'centre_formations.id', 'formation_demandeurs.centre_formation_id')
            ->where('formation_demandeurs.demande_id', $id)
            ->select('centre_formations.libelle as centre_formation', 'formation_demandeurs.*')
            ->get();
        $qualification_demandeurs = QualificationDemandeur::join('demandes', 'demandes.id', 'qualification_demandeurs.demande_id')
            ->join('qualifications', 'qualifications.id', 'qualification_demandeurs.qualification_id')
            ->join('centre_formations', 'centre_formations.id', 'qualification_demandeurs.centre_formation_id')
            ->where('qualification_demandeurs.demande_id', $id)
            ->select('centre_formations.libelle as centre_formation', 'qualifications.libelle as qualification', 'qualification_demandeurs.*')
            ->get();
        $medical_examinations = MedicalExamination::join('demandes', 'demandes.id', 'medical_examinations.demande_id')
            ->join('centre_medicals', 'centre_medicals.id', 'medical_examinations.centre_medical_id')
            ->where('medical_examinations.demande_id', $id)
            ->select('centre_medicals.libelle as centre_medical', 'medical_examinations.*')
            ->get();
        $experience_demandeurs = ExperienceDemandeur::join('demandes', 'demandes.id', 'experience_demandeurs.demande_id')
            ->where('experience_demandeurs.demande_id', $id)
            ->select('experience_demandeurs.*')
            ->get();


        $competence_demandeurs = CompetenceDemandeur::join('demandes', 'demandes.id', 'competence_demandeurs.demande_id')
            ->join('centre_formations', 'centre_formations.id', 'competence_demandeurs.centre_formation_id')
            ->where('competence_demandeurs.demande_id', $id)
            ->select('centre_formations.libelle as centre_formation', 'competence_demandeurs.*')
            ->get();


        $entrainement_demandeurs = TrainingDemandeur::join('demandes', 'demandes.id', 'training_demandeurs.demande_id')
            ->join('centre_formations', 'centre_formations.id', 'training_demandeurs.centre_formation_id')
            ->where('training_demandeurs.demande_id', $id)
            ->select('centre_formations.libelle as centre_formation', 'training_demandeurs.*')
            ->get();
        $interruption_demandeurs = InterruptionDemandeur::join('demandes', 'demandes.id', 'interruption_demandeurs.demande_id')
            ->where('interruption_demandeurs.demande_id', $id)
            ->select('interruption_demandeurs.*')
            ->get();
        $experience_maintenance_demandeurs = ExperienceMaintenanceDemandeur::join('demandes', 'demandes.id', 'experience_maintenance_demandeurs.demande_id')
            ->where('experience_maintenance_demandeurs.demande_id', $id)
            ->select('experience_maintenance_demandeurs.*')
            ->get();
        $employeur_demandeurs = EmployeurDemandeur::join('demandes', 'demandes.id', 'employeur_demandeurs.demande_id')
            ->where('employeur_demandeurs.demande_id', $id)
            ->select('employeur_demandeurs.*')
            ->get();
        $documents = Document::join('demandes', 'demandes.id', 'documents.demande_id')
            ->join('type_documents', 'type_documents.id', 'documents.type_document_id')
            ->where('documents.demande_id', $id)
            ->select('type_documents.*', 'documents.*')
            ->get();
        // Get checklists based on demande's type_demande_id and type_licence_id
        $checklists = Checklist::where('type_demande_id', $demande->type_demande_id)
            ->where('type_licence_id', $demande->type_licence_id)
            ->orderBy('section')
            ->orderBy('ordre')
            ->get()
            ->groupBy('section');



        // Get existing responses
        $reponses = ChecklistDemande::where('demande_id', $demande->id)
            ->get()
            ->keyBy('checklist_id');

        return view('admin.demandeLicences.show', compact('reponses', 'checklists', 'examens', 'formations', 'demande', 'demandeur', 'employeur_demandeurs', 'experience_maintenance_demandeurs', 'interruption_demandeurs', 'formation_demandeurs', 'documents', 'entrainement_demandeurs', 'competence_demandeurs', 'experience_demandeurs', 'medical_examinations', 'qualification_demandeurs'));
    }

    /**
     * Fiche d'un titulaire. Pour l'autorisation d'Examinateur ANAC, seuls les types de licence
     * couverts par une licence valide portant une qualification instructeur en cours sont proposés.
     *
     * @param  \App\Services\DesignationExaminateurService $autorisations
     * @param  int $id
     * @return \Illuminate\Contracts\View\View
     */
    public function showDemandeur(\App\Services\DesignationExaminateurService $autorisations, $id)
    {
        $demandeur = Demandeur::with(['user', 'designationsExaminateur.typesLicence'])->findOrFail($id);
        $typesLicence = TypeLicence::whereIn('id', $autorisations->typesCouverts($demandeur))->orderBy('id')->get();

        return view('admin.demandeurs.show', compact('demandeur', 'typesLicence'));
    }

    /** Désigne un détenteur de licence (déjà instructeur) comme examinateur. */
    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function approveAllStates($id)
    {

        try {
            $demande = Demande::find($id);
            $demande->etatDemande->approveAllStates();

            $paiement = Paiement::create([
                'demande_id' => $demande->id,
                'montant' => 0,
                'statut' => 'Payé',
                'date_paiement' => now(),

            ]);
            return response()->json([
                'success' => true,
                'message' => 'All states approved successfully'
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
    public function updateLicence(Request $request, Licence $licence)
    {

        $licence->update([
            'date_deliverance' => isset($request->date_deliverance) ? $request->date_deliverance :  $licence->date_deliverance,
            'date_mise_a_jour' => isset($request->date_mise_a_jour) ? $request->date_mise_a_jour :  $licence->date_mise_a_jour,
            'date_expiration' => isset($request->date_expiration) ? $request->date_expiration :  $licence->date_expiration,
            'numero_licence' => isset($request->numero_licence) ? $request->numero_licence :  $licence->numero_licence,
        ]);

        return redirect()->route('licences')->with('success', 'Licence mis à jour.');

        //
    }
    // Dans LicenceController.php

    public function updateCalculation(Request $request, $id)
    {

        try {
            $request->validate([
                'type_calcul' => 'required|in:none,jours,fin_mois',
                'jours_supplementaires' => 'required_if:type_calcul,jours|nullable|integer|min:1|max:365'
            ]);

            $licence = Licence::findOrFail($id);

            $licence->type_calcul = $request->type_calcul;

            if ($request->type_calcul == 'jours') {
                $licence->jours_supplementaires = $request->jours_supplementaires;
            } else {
                $licence->jours_supplementaires = null;
            }

            $licence->save();

            return response()->json([
                'success' => true,
                'message' => __('trans.calculation_settings_updated_success')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => __('trans.error_updating_calculation_settings')
            ], 400);
        }
    }


    public function imprimerAuth(LicenceExpirationService $expirationService, CertificatMedicalService $certificatMedical, $id)
    {
        $demande  = Demande::find($id);

        $demandeur = $demande->demandeur;
        $licence = $demande->licence;


        if ($licence->licence_valide) {
            # code...
            $medical_certificat = $certificatMedical->pourImpression($demande);

            $qualification_ulm = QualificationDemandeur::join('qualifications', 'qualifications.id', 'qualification_demandeurs.qualification_id')
                ->join('demandes', 'demandes.id', 'qualification_demandeurs.demande_id')
                ->where('qualifications.libelle', 'Qualification de Class')
                ->where('demandes.id', $id)
                ->whereNotNull('qualification_demandeurs.ulm')
                ->select('qualification_demandeurs.ulm', 'qualification_demandeurs.date_examen')
                ->orderByDesc('qualification_demandeurs.date_examen')
                ->first();
            $qualification_rpas = QualificationDemandeur::join('qualifications', 'qualifications.id', 'qualification_demandeurs.qualification_id')
                ->join('demandes', 'demandes.id', 'qualification_demandeurs.demande_id')
                ->where('qualifications.libelle', 'Qualification Type Machine')
                ->where('demandes.id', $id)
                ->whereNotNull('qualification_demandeurs.rpa')
                ->select('qualification_demandeurs.rpa', 'qualification_demandeurs.date_examen')
                ->orderByDesc('qualification_demandeurs.id')
                ->get();
            $qualification_atcs = QualificationDemandeur::join('qualifications', 'qualifications.id', 'qualification_demandeurs.qualification_id')
                ->join('demandes', 'demandes.id', 'qualification_demandeurs.demande_id')
                ->where('qualifications.libelle', 'Qualifications ATC')
                ->where('demandes.id', $id)
                ->select('qualification_demandeurs.atc', 'qualification_demandeurs.date_examen')
                ->orderByDesc('qualification_demandeurs.id')
                ->get();
            // Le type d'aéronef (code) fait partie de la qualification AMT affichée
            $qualification_amts = QualificationDemandeur::join('qualifications', 'qualifications.id', 'qualification_demandeurs.qualification_id')
                ->join('demandes', 'demandes.id', 'qualification_demandeurs.demande_id')
                ->leftJoin('type_avions', 'type_avions.id', 'qualification_demandeurs.type_avion_id')
                ->where('qualifications.libelle', 'Qualifications AMT')
                ->where('demandes.id', $id)
                ->select(
                    'qualification_demandeurs.amt',
                    'qualification_demandeurs.date_examen',
                    'qualification_demandeurs.machine',
                    'type_avions.code'
                )
                ->orderByDesc('qualification_demandeurs.id')
                ->get();

            $qualification_types = QualificationDemandeur::join('qualifications', 'qualifications.id', 'qualification_demandeurs.qualification_id')
                ->leftJoin('type_avions', 'type_avions.id', 'qualification_demandeurs.type_avion_id')
                ->join('demandes', 'demandes.id', 'qualification_demandeurs.demande_id')
                ->select('type_avions.code', 'qualification_demandeurs.date_examen')
                ->where('qualifications.libelle', 'Qualification Type Machine')
                ->where('demandes.id', $id)
                ->orderByDesc('qualification_demandeurs.id')
                ->get();
            $qualification_ifr = QualificationDemandeur::join('qualifications', 'qualifications.id', 'qualification_demandeurs.qualification_id')
                ->join('demandes', 'demandes.id', 'qualification_demandeurs.demande_id')
                ->select('qualification_demandeurs.date_examen')
                ->where('qualifications.libelle', 'Qualification IFR')
                ->where('demandes.id', $id)
                ->orderByDesc('qualification_demandeurs.date_examen')
                ->first();

            $qualification_classe = QualificationDemandeur::join('qualifications', 'qualifications.id', 'qualification_demandeurs.qualification_id')
                ->join('demandes', 'demandes.id', 'qualification_demandeurs.demande_id')
                ->select('qualification_demandeurs.date_examen', 'qualification_demandeurs.type_moteur')
                ->where('qualifications.libelle', 'Qualification de Class')
                ->where('demandes.id', $id)
                ->orderByDesc('qualification_demandeurs.date_examen')
                ->get();
            $qualification_instructeur = QualificationDemandeur::join('qualifications', 'qualifications.id', 'qualification_demandeurs.qualification_id')
                ->join('demandes', 'demandes.id', 'qualification_demandeurs.demande_id')
                ->leftJoin('type_avions', 'type_avions.id', 'qualification_demandeurs.type_avion_id')
                ->select('qualification_demandeurs.date_examen', 'qualification_demandeurs.machine', 'type_avions.code', 'qualification_demandeurs.type_privilege')
                ->where('qualifications.libelle', 'Qualification instructeur')
                ->where('demandes.id', $id)
                ->orderByDesc('qualification_demandeurs.id')
                ->get();
            $qualification_examinateur = QualificationDemandeur::join('qualifications', 'qualifications.id', 'qualification_demandeurs.qualification_id')
                ->join('demandes', 'demandes.id', 'qualification_demandeurs.demande_id')
                ->leftJoin('type_avions', 'type_avions.id', 'qualification_demandeurs.type_avion_id')
                ->select('qualification_demandeurs.date_examen', 'qualification_demandeurs.machine', 'type_avions.code', 'qualification_demandeurs.type_privilege')
                ->where('qualifications.libelle', 'Autorisation examinateur')
                ->where('demandes.id', $id)
                ->orderByDesc('qualification_demandeurs.id')
                ->get();
            $competence_demandeur = $expirationService->competenceLinguistiqueCourante($demande);





            return view('admin.licences.auth-v2', compact('qualification_ulm', 'qualification_atcs', 'qualification_amts', 'qualification_rpas', 'competence_demandeur', 'qualification_examinateur', 'qualification_instructeur', 'qualification_classe', 'qualification_ifr', 'qualification_types', 'demande', 'demandeur', 'licence', 'medical_certificat'));
        } else {
            return redirect()->back()->with('error', 'Licence n\' est pas encore valide.');
        }
    }
    public function imprimer(LicenceExpirationService $expirationService, $id)
    {
        $demande  = Demande::find($id);

        $demandeur = $demande->demandeur;
        $licence = $demande->licence;


        if ($licence->licence_valide) {
            # code...
            $medical_certificat = $demande->medicalExaminations()->orderByDesc('id')->where(
                'valider',
                true
            )->first();
            $qualification_ulm = QualificationDemandeur::join('qualifications', 'qualifications.id', 'qualification_demandeurs.qualification_id')
                ->join('demandes', 'demandes.id', 'qualification_demandeurs.demande_id')
                ->where('qualifications.libelle', 'Qualification de Class')
                ->where('demandes.id', $id)
                ->whereNotNull('qualification_demandeurs.ulm')
                ->select('qualification_demandeurs.ulm', 'qualification_demandeurs.date_examen')
                ->orderByDesc('qualification_demandeurs.date_examen')
                ->first();
            $qualification_rpas = QualificationDemandeur::join('qualifications', 'qualifications.id', 'qualification_demandeurs.qualification_id')
                ->join('demandes', 'demandes.id', 'qualification_demandeurs.demande_id')
                ->where('qualifications.libelle', 'Qualification Type Machine')
                ->where('demandes.id', $id)
                ->whereNotNull('qualification_demandeurs.rpa')
                ->select('qualification_demandeurs.rpa', 'qualification_demandeurs.date_examen')
                ->orderByDesc('qualification_demandeurs.id')
                ->get();
            $qualification_atcs = QualificationDemandeur::join('qualifications', 'qualifications.id', 'qualification_demandeurs.qualification_id')
                ->join('demandes', 'demandes.id', 'qualification_demandeurs.demande_id')
                ->where('qualifications.libelle', 'Qualifications ATC')
                ->where('demandes.id', $id)
                ->select('qualification_demandeurs.atc', 'qualification_demandeurs.date_examen')
                ->orderByDesc('qualification_demandeurs.id')
                ->get();
            $qualification_amts = QualificationDemandeur::join('qualifications', 'qualifications.id', 'qualification_demandeurs.qualification_id')
                ->join('demandes', 'demandes.id', 'qualification_demandeurs.demande_id')
                ->leftJoin('type_avions', 'type_avions.id', 'qualification_demandeurs.type_avion_id')
                ->where('qualifications.libelle', 'Qualifications AMT')
                ->where('demandes.id', $id)
                ->select(
                    'qualification_demandeurs.amt',
                    'qualification_demandeurs.date_examen',
                    'qualification_demandeurs.machine',
                    'type_avions.code'
                )
                ->orderByDesc('qualification_demandeurs.id')
                ->get();

            $qualification_types = QualificationDemandeur::join('qualifications', 'qualifications.id', 'qualification_demandeurs.qualification_id')
                ->leftJoin('type_avions', 'type_avions.id', 'qualification_demandeurs.type_avion_id')
                ->join('demandes', 'demandes.id', 'qualification_demandeurs.demande_id')
                ->select('type_avions.code', 'qualification_demandeurs.date_examen')
                ->where('qualifications.libelle', 'Qualification Type Machine')
                ->where('demandes.id', $id)
                ->orderByDesc('qualification_demandeurs.id')
                ->get();

            $qualification_ifr = QualificationDemandeur::join('qualifications', 'qualifications.id', 'qualification_demandeurs.qualification_id')
                ->join('demandes', 'demandes.id', 'qualification_demandeurs.demande_id')
                ->select('qualification_demandeurs.date_examen')
                ->where('qualifications.libelle', 'Qualification IFR')
                ->where('demandes.id', $id)
                ->orderByDesc('qualification_demandeurs.date_examen')
                ->first();

            $qualification_classe = QualificationDemandeur::join('qualifications', 'qualifications.id', 'qualification_demandeurs.qualification_id')
                ->join('demandes', 'demandes.id', 'qualification_demandeurs.demande_id')
                ->select('qualification_demandeurs.date_examen', 'qualification_demandeurs.type_moteur')
                ->where('qualifications.libelle', 'Qualification de Class')
                ->where('demandes.id', $id)
                ->orderByDesc('qualification_demandeurs.date_examen')
                ->get();
            $qualification_instructeur = QualificationDemandeur::join('qualifications', 'qualifications.id', 'qualification_demandeurs.qualification_id')
                ->join('demandes', 'demandes.id', 'qualification_demandeurs.demande_id')
                ->leftJoin('type_avions', 'type_avions.id', 'qualification_demandeurs.type_avion_id')
                ->select('qualification_demandeurs.date_examen', 'qualification_demandeurs.machine', 'type_avions.code', 'qualification_demandeurs.type_privilege')
                ->where('qualifications.libelle', 'Qualification instructeur')
                ->where('demandes.id', $id)
                ->orderByDesc('qualification_demandeurs.id')
                ->get();
            $qualification_examinateur = QualificationDemandeur::join('qualifications', 'qualifications.id', 'qualification_demandeurs.qualification_id')
                ->join('demandes', 'demandes.id', 'qualification_demandeurs.demande_id')
                ->leftJoin('type_avions', 'type_avions.id', 'qualification_demandeurs.type_avion_id')
                ->select('qualification_demandeurs.date_examen', 'qualification_demandeurs.machine', 'type_avions.code', 'qualification_demandeurs.type_privilege')
                ->where('qualifications.libelle', 'Autorisation examinateur')
                ->where('demandes.id', $id)
                ->orderByDesc('qualification_demandeurs.id')
                ->get();
            $competence_demandeur = $expirationService->competenceLinguistiqueCourante($demande);

            // La date imprimée est recalculée à partir des qualifications et du
            // contrôle de compétence linguistique (la première qui expire), afin de
            // ne pas afficher une date enregistrée devenue obsolète.
            $dateExpiration = $expirationService->calculer($demande) ?? $licence->date_expiration;

            return view('admin.licences.preview', compact('qualification_ulm', 'qualification_atcs', 'qualification_amts', 'qualification_rpas', 'competence_demandeur', 'qualification_examinateur', 'qualification_instructeur', 'qualification_classe', 'qualification_ifr', 'qualification_types', 'demande', 'demandeur', 'licence', 'medical_certificat', 'dateExpiration'));
        } else {
            return redirect()->back()->with('error', 'Licence n\' est pas encore valide.');
        }
    }

    public function imprimerCarte($id)
    {
        $demande  = Demande::find($id);

        $demandeur = $demande->demandeur;
        $carte_stagiare = $demande->carteStagiare;
        return view('admin.stagiares.preview', compact('demande', 'demandeur', 'carte_stagiare'));
    }
    public function validerLicence(Licence $licence)
    {
        $etat_demande = $licence->update(
            [
                'licence_valide' => true,
                'licence_bloque' => false,
            ]
        );

        $etat_demande = $licence->demande->etatDemande->update(
            [
                'pel_licence_valider' => true
            ]
        );
        $activity = Activity::log('pel_licence_valider', $licence->demande->id);

        return back()->with('success', 'Licence validée avec succès.');
    }

    public function bloquerLicence(Licence $licence)
    {
        $etat_demande = $licence->update(
            [
                'licence_bloque' => true,
                'licence_valide' => false,
            ]
        );
        $etat_demande = $licence->demande->etatDemande->update(
            [
                'pel_licence_valider' => false
            ]
        );
        $activity = Activity::log('pel_licence_valider', $licence->demande->id);

        return back()->with('success', 'Licence bloquée avec succès.');
    }
    public function supprimerLicence(Licence $licence)
    {
        $l = $licence->delete();
        return back()->with('success', 'Licence supprimée avec succès.');
    }

    public function supprimerValidation(ValidationLicence $validation)
    {
        // Sécurité optionnelle
        // $this->authorize('delete', $demande);

        $validation->delete();

        return redirect()->back()
            ->with('success', __('trans.deleted_successfully'));
    }
    public function supprimerCarte(CarteStagiare $carte)
    {
        $l = $carte->delete();
        return back()->with('success', 'Carte supprimée avec succès.');
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Demande $demande)
    {
        //
        $request->validate([
            'description' => 'required|string',
        ]);


        $demande->update([
            'description' => $request->description,
        ]);

        return redirect()->route('demandes')->with('success', 'Demande mis à jour.');
    }


    public function updateDemandeur(Request $request, Demandeur $demandeur)
    {
        //
        $request->validate([]);


        $demandeur->update([]);

        return redirect()->route('demandeurs')->with('success', 'Demandeur mis à jour.');
    }


    public function destroy(Demande $demande)
    {
        // Sécurité optionnelle
        // $this->authorize('delete', $demande);

        $demande->delete();

        return redirect()->back()
            ->with('success', __('trans.deleted_successfully'));
    }

    public function enroller($id)
    {

        $etat_demande = EtatDemande::where('demande_id', $id)->update(
            [
                'pel_valider_enrol' => true
            ]
        );
        $activity = Activity::log('pel_valider_enrol', $id);


        return back()->with('success', 'Demandeur enrolée avec succès.');
    }
    //ETAT DEMANDE
    public function annoterDemande($id)
    {

        $demande = Demande::find($id);
        $etat_demande = $demande->etatDemande->update(
            [
                'pel_annoter' => true
            ]
        );
        $activity = Activity::log('pel_annoter', $demande->id);
        // Aucun envoie a lieu
        /*if (!empty($demande->demandeur->user->whatsapp)) {
            # code...
            $this->dsvNotificationService->sendApplicationActionRequired(
                demandeNumber: $demande->code,
                demandeType: $demande->typeDemande->nom_en . ' ' . $demande->typeDemande->nom_fr,
                recipientRole: 'Service des licences aéronautiques - Section de médecine aéronautique',
                recipientPhone: $demande->demandeur->user->whatsapp,
                actionType: 'technical_review',
                applicantName: $demande->demandeur->np,
            );
        }*/


        return back()->with('success', 'Demande annotée avec succès.');
    }
    function signer($id)
    {

        $demande = Demande::find($id);
        $etat_demande = $demande->etatDemande->update(
            [
                'pel_dsv_signer' => Auth::user()->hasRole('admin')
            ]
        );
        $activity = Activity::log('pel_dsv_signer', $demande->id);
        $pel = User::pelSignataire();
        if (!empty($pel->whatsapp)) {
            $this->dsvNotificationService->sendApplicationActionRequired(
                demandeNumber: $demande->code,
                demandeType: $demande->typeDemande->nom_en . ' ' . $demande->typeDemande->nom_fr,
                recipientRole: 'PEL',
                recipientPhone: $pel->whatsapp,
                actionType: 'signed',
                applicantName: $demande->demandeur->np,
            );
        }
        # code...
        return back()->with('success', 'Demande signée avec succès.');
    }
    public function valider($id)
    {
        $demande = Demande::find($id);
        $etat_demande = $demande->etatDemande->update(
            [
                'pel_valider' => true
            ]
        );
        $activity = Activity::log('pel_valider', $demande->id);
        $dsv = User::role('dsv')
            ->whereHas('signature', function ($q) {
                $q->whereNotNull('signature');
            })
            ->latest()->first();
        if (!empty($dsv->whatsapp)) {
            $this->dsvNotificationService->sendValidationConfirmation(
                applicationNumber: $demande->code,
                applicationType: $demande->typeDemande->nom_en . ' ' . $demande->typeDemande->nom_fr,
                recipientPhone: $dsv->whatsapp,
                recipientRole: 'DSV',
                validatorRole: 'Chef service PEL',
                applicantName: $demande->demandeur->np,
                nextSteps: [
                    'Validation requise de votre part',
                ]
            );
        }
        return back()->with('success', 'Demande validée avec succès.');
    }
    // END ETAT DEMANDE

    function generateLicenceValidation(ValidationLicence $validation)
    {

        $dg = User::role('dg')
            ->whereHas('signature', function ($q) {
                $q->whereNotNull('signature');
            })
            ->latest()->first();
        $qualification_amts = QualificationDemandeur::join('qualifications', 'qualifications.id', 'qualification_demandeurs.qualification_id')
            ->join('demandes', 'demandes.id', 'qualification_demandeurs.demande_id')
            ->join('type_avions', 'type_avions.id', 'qualification_demandeurs.type_avion_id')
            ->where('qualifications.libelle', 'Qualifications AMT')
            ->where('demandes.id', $validation->demande_id)
            ->select(
                'qualification_demandeurs.amt',
                'qualification_demandeurs.date_examen',
                'qualification_demandeurs.machine',
                'type_avions.code'
            )
            ->orderByDesc('qualification_demandeurs.id')
            ->get()
            ->unique('code'); // Filter unique results by code after retrieval
        $qualification_types = QualificationDemandeur::join('qualifications', 'qualifications.id', 'qualification_demandeurs.qualification_id')
            ->join('type_avions', 'type_avions.id', 'qualification_demandeurs.type_avion_id')
            ->join('demandes', 'demandes.id', 'qualification_demandeurs.demande_id')
            ->select('type_avions.code', 'qualification_demandeurs.date_examen')
            ->where('qualifications.libelle', 'Qualification Type Machine')
            ->where('demandes.id', $validation->demande_id)
            ->orderByDesc('qualification_demandeurs.id')
            ->get();

        return view('admin.licences.print', compact('validation', 'qualification_types', 'qualification_amts', 'dg'));
    }
    function generateLicence(LicenceExpirationService $expirationService, $id)
    {
        $demande = Demande::findOrFail($id);
        $demandeur = $demande->demandeur;
        $dateExpiration = null;

        // Un demandeur peut détenir plusieurs licences (une par type). La licence
        // concernée par CETTE demande est celle dont le type correspond à
        // $demande->typeLicence, pas « la » licence du demandeur au sens large
        // (qui, avec plusieurs licences, serait ambiguë).
        $licenceConcernee = $demandeur->licences()
            ->where('type_licence', $demande->typeLicence->nom)
            ->latest('date_expiration')
            ->first();

        // Garde-fous exécutés avant toute écriture en base.
        if (in_array($demande->typeDemande->id, array(2, 4, 5, 6, 9)) && empty($licenceConcernee)) {
            return back()->with('error', "Aucune licence de type {$demande->typeLicence->nom} n'a été trouvée pour ce demandeur : impossible de traiter cette demande.");
        }
        if ($demande->typeDemande->id === 8 && CarteStagiare::where('demande_id', $demande->id)->exists()) {
            return back()->with('error', "Une carte stagiaire a déjà été générée pour cette demande.");
        }

        if (in_array($demande->typeDemande->id, array(2, 4, 5, 6, 8)) && !empty($licenceConcernee)) {
            $this->copierAcquisPrecedents($licenceConcernee->demande, $demande);
        }
        // La validation (7) a une durée fixe de 12 mois et la carte stagiaire (8)
        // n'expire pas selon les qualifications/compétences.
        if (!in_array($demande->typeDemande->id, array(7, 8))) {
            $dateExpirationCalculee = $expirationService->calculer($demande);
            if (is_null($dateExpirationCalculee)) {
                return back()->with('error', "Impossible de calculer la date d'expiration : la demande ne contient aucune qualification ni compétence avec une date valide.");
            }
            $dateExpiration = $dateExpirationCalculee->format('Y-m-d');
        }

        $licenseId = '';
        $first_part_code = strtoupper(substr($demande->typeLicence->nom, 0, 1)) . '' . strtoupper(substr($demande->typeLicence->machine, 0, 1));
        $countLicense = Licence::where('type_licence', 'LIKE', $demande->typeLicence->nom . '%')
            ->count();
        $nextNumber = str_pad(!empty($countLicense) ? $countLicense + 1 : 1, 3, '0', STR_PAD_LEFT);
        $second_part_code = $nextNumber;
        if (in_array($demande->typeLicence->id, array(27, 28, 29, 30, 31, 32, 33, 34))) {
            # code..
            $licenseId = $first_part_code . '-' . $second_part_code;
        } else if (in_array($demande->typeLicence->id, array(39))) {
            $licenseId = $second_part_code . '/' . date('Y');
        } else if (in_array($demande->typeLicence->id, array(37, 38))) {
            $licenseId = 'TE' . '-' . $second_part_code;
        } else if (in_array($demande->typeLicence->id, array(35))) {
            $licenseId = 'ATC' . '-' . $second_part_code;
        } else if (in_array($demande->typeLicence->id, array(36))) {
            $licenseId = 'ATE' . '-' . $second_part_code . '/' . date('Y');
        }
        // Get first DG user with non-null signature
        $dg = User::role('dg')
            ->whereHas('signature', function ($q) {
                $q->whereNotNull('signature');
            })
            ->latest()->first();

        // Get first DSV user with non-null signature  
        $dsv = User::role('dsv')
            ->whereHas('signature', function ($q) {
                $q->whereNotNull('signature');
            })
            ->latest()->first();

        // Chef de service PEL signataire
        $pel = User::pelSignataire();
        if (in_array($demande->typeDemande->id, array(1, 3, 10))) {
            // Règle d'unicité : un demandeur ne peut détenir qu'une seule licence
            // par type. Le garde-fou ne s'applique qu'à la délivrance initiale (1) :
            // la conversion (3) et la transformation au nouveau format (10) portent
            // par nature sur une licence déjà détenue par ce demandeur.
            if ($demande->typeDemande->id === 1 && !empty($licenceConcernee)) {
                return back()->with('error', "Ce demandeur détient déjà une licence de type {$demande->typeLicence->nom} (n° {$licenceConcernee->numero_licence}).");
            }

            //D + C + V
            $licence = Licence::create(
                [
                    'demande_id' => $demande->id,
                    'demandeur_id' => $demandeur->id,
                    'categorie_licence' => $demande->typeLicence->categorie,
                    'machine_licence' => !empty($demande->typeLicence->machine) ? strtoupper(substr($demande->typeLicence->machine, 0, 1)) : '',
                    'type_licence' => $demande->typeLicence->nom,
                    'numero_licence' => $licenseId,
                    'np' => $demandeur->np,
                    'date_naissance' => $demandeur->date_naissance,
                    'adresse' => $demandeur->adresse,
                    'nationalite' => $demandeur->nationalite,
                    'photo' => $demandeur->photo,
                    'signature' =>  $demandeur->signature,
                    'cachet' => optional(optional($dg)->cachet)->cachet ?? '',
                    'signature_dg' => $dg ? $dg->signature->signature : '',
                    'signature_dsv' => $dsv ? $dsv->signature->signature : '',
                    'signature_pel' => $pel ? $pel->signature->signature : '',
                    'date_deliverance' => date('Y-m-d'),
                    'date_expiration' => $dateExpiration,
                ]
            );
        } else if ($demande->typeDemande->id === 7) {
            $licenceEtrangere = $demande->licences->first();
            if (empty($licenceEtrangere)) {
                return back()->with('error', "La demande ne contient aucune licence étrangère à valider.");
            }
            if (empty($dsv)) {
                return back()->with('error', "Aucun DSV disposant d'une signature n'est configuré.");
            }
            if (ValidationLicence::where('demande_id', $demande->id)->exists()) {
                return back()->with('error', "Une validation a déjà été générée pour cette demande.");
            }
            $currentDate = Carbon::now();
            $dateExpiration = $currentDate->copy()->addMonths(12)->endOfMonth();
            $validation = ValidationLicence::create([
                'demande_id' => $demande->id,
                'type_licence_id' => $demande->type_licence_id,
                'compagnie_id' => $demande->demandeur->compagnie_id,
                'numero_validation' => 'ANAC-' . now()->format('Y') . '-' . str_pad(ValidationLicence::count() + 1, 4, '0', STR_PAD_LEFT),
                'num_licence' => $licenceEtrangere->num_licence,
                'date_delivrance_licence' => $licenceEtrangere->date_licence,
                'lieu_delivrance_licence' => $licenceEtrangere->lieu_delivrance,
                'type_appareil' => '',
                'immatriculation_appareil' => '',
                'date_debut_validite' => now(),
                'date_fin_validite' => $dateExpiration,
                'date_emission' => now(),
                'restrictions' => null,
                'is_active' => true,
                'signataire_nom' => 'Abba SIDI MHAMED',
                'signataire_titre' => 'Directeur de la Sécurité des Vols',
                'signature_path' => $dsv->signature->signature,
                'cachet_path' => optional($dsv->cachet)->cachet ?? '',
            ]);
        } else if ($demande->typeDemande->id === 9 && !empty($licenceConcernee)) {
            // reemission
        } else if (in_array($demande->typeDemande->id, array(2, 4, 5, 6)) && !empty($licenceConcernee)) {

            $licenceMiseAjour = $licenceConcernee;
            $licenceMiseAjour->date_mise_a_jour = date('Y-m-d');
            $oldDemande = $licenceConcernee->demande;
            $licenceMiseAjour->demande_id = $demande->id;
            $licenceMiseAjour->date_expiration = $dateExpiration;
            $licenceMiseAjour->licence_valide = 0;
            $licenceMiseAjour->signature_dg = $dg ? $dg->signature->signature : '';
            $licenceMiseAjour->signature_dsv = $dsv ? $dsv->signature->signature : '';
            $licenceMiseAjour->signature_pel = $pel ? $pel->signature->signature : '';
            $licenceMiseAjour->save();
            if (!empty($demande->demandeur->user->whatsapp)) {
                $response = $this->dsvNotificationService->notifyLicenseGenerated(
                    licenseNumber: $licenceMiseAjour->numero_licence,
                    licenseType: $licenceMiseAjour->type_licence,
                    recipientPhone: $demande->demandeur->user->whatsapp,
                    recipientName: $licenceMiseAjour->np,
                    issueDate: date('d-M-Y', strtotime($licenceMiseAjour->date_deliverance)),
                    expiryDate: date('d-M-Y', strtotime($licenceMiseAjour->date_expiration))
                );
            }
        } else if ($demande->typeDemande->id === 8) {

            // Récupérer la dernière carte
            $lastCarte = CarteStagiare::orderBy('id', 'desc')->first();

            if ($lastCarte && !empty($lastCarte->id)) {
                // Extraire le numéro de la dernière carte
                $parts = explode('/', $lastCarte->numero_carte);

                // Vérifier que le format est correct et qu'il y a un numéro
                if (count($parts) > 0 && is_numeric($parts[0])) {
                    $lastNumber = (int)$parts[0];
                    $nextNumber = str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);
                } else {
                    // Format invalide, recommencer à 1
                    $nextNumber = '001';
                }
            } else {
                // Aucune carte existante
                $nextNumber = '001';
            }

            $carteId = $nextNumber . '/' . date('Y') . '/PEL/DSV/ANAC';
            $currentDate = Carbon::now();
            $dateExpiration = $currentDate->copy()->addMonths(12)->endOfMonth();
            $carte = CarteStagiare::create(
                [
                    'demande_id' => $demande->id,
                    'demandeur_id' => $demandeur->id,
                    'numero_carte' => $carteId,
                    'np' => $demandeur->np,
                    'date_naissance' => $demandeur->date_naissance,
                    'adresse' => $demandeur->adresse,
                    'nationalite' => $demandeur->nationalite,
                    'photo' => $demandeur->photo,
                    'signature' =>  $demandeur->signature,
                    'cachet' => empty($dg->cachet->cachet) ? '' : $dg->cachet->cachet,
                    'signature_dg' => empty($dg->signature->signature) ? '' : $dg->signature->signature,
                    'signature_dsv' => empty($dsv->signature->signature) ? '' : $dsv->signature->signature,
                    'signature_pel' => empty($pel->signature->signature) ? '' : $pel->signature->signature,
                    'date_deliverance' => date('Y-m-d'),
                    'date_expiration' => $dateExpiration,
                ]
            );
        }
        return redirect()->route('licences')->with('success', 'Licence cree avec succès.');
    }

    /**
     * Recopie les qualifications et compétences de l'ancienne demande vers la
     * nouvelle. Idempotent : ne recopie ni sur elle-même (la licence peut déjà
     * pointer vers la nouvelle demande après une première génération), ni un
     * élément déjà présent sur la nouvelle demande.
     */
    private function copierAcquisPrecedents(?Demande $ancienne, Demande $nouvelle): void
    {
        if (empty($ancienne) || $ancienne->id === $nouvelle->id) {
            return;
        }

        $cleQualification = fn($q) => $q->qualification_id . '|' . $q->type_avion_id . '|' . $q->date_examen;
        $qualificationsExistantes = $nouvelle->qualifications()->get()->map($cleQualification);
        foreach ($ancienne->qualifications as $qualification) {
            if ($qualificationsExistantes->contains($cleQualification($qualification))) {
                continue;
            }
            $copie = $qualification->replicate();
            $copie->demande_id = $nouvelle->id;
            $copie->save();
        }

        $cleCompetence = fn($c) => $c->type . '|' . $c->date . '|' . $c->niveau;
        $competencesExistantes = $nouvelle->competences()->get()->map($cleCompetence);
        foreach ($ancienne->competences as $competence) {
            if ($competencesExistantes->contains($cleCompetence($competence))) {
                continue;
            }
            $copie = $competence->replicate();
            $copie->demande_id = $nouvelle->id;
            $copie->save();
        }
    }


    public function rejeter(Request $request)
    {
        $motif = $request->input('motif');
        if (!DB::getSchemaBuilder()->hasTable($request->table)) {
            return redirect()->back()->with('error', 'Table non trouvée.');
        }

        if (!DB::getSchemaBuilder()->hasColumn($request->table, 'valider') && !DB::getSchemaBuilder()->hasColumn($request->table, 'motif')) {
            return redirect()->back()->with('error', 'Colonne non trouvée dans la table.');
        }

        DB::table($request->table)->where('id', $request->id)->update(['valider' => 0, 'motif' => $motif]);

        $demande = DemandeAutorisation::find($request->demande_id);
        $state = $demande->etatDemande;
        if ($state) {
            $state->resetAllApprovalStates();
        }

        return redirect()->back()->with('success', 'Information rejetée avec succès.');
    }

    /**
     * Tables de lignes pouvant être rejetées/dé-rejetées pour une demande d'autorisation.
     * Liste blanche volontairement fermée (plutôt que "toute table possédant les
     * colonnes valider/motif") pour ne pas permettre de cibler une table arbitraire.
     */
    private const REJECTABLE_AUTORISATION_TABLES = [
        'avions', 'vols', 'equipe_vols', 'fret_vols',
        'personne_deces', 'mdns', 'receiving_parties', 'document_autorisations',
    ];

    /**
     * Annule un rejet fait par erreur sur une ligne (avion, vol, document...) d'une
     * demande d'autorisation : redonne la main à l'ANAC sur le dossier (au lieu d'obliger
     * le demandeur à "rectifier" une demande qui n'avait rien à corriger) et le notifie
     * que le rejet précédent était une erreur.
     */
    public function retirerRejet(Request $request)
    {
        // Route ouverte à deux groupes de rôles (admin/dsv/dg via 'autorisations.retirer-rejet',
        // dta via 'dir.autorisations.retirer-rejet') : seuls DTA et admin (SRTA) sont réellement
        // habilités à rejeter une ligne (handleApproval), donc à annuler ce rejet.
        if (!auth()->user()?->hasAnyRole(['dta', 'admin'])) {
            abort(403, 'Action non autorisée.');
        }

        $validated = $request->validate([
            'table' => ['required', 'string', Rule::in(self::REJECTABLE_AUTORISATION_TABLES)],
            'id' => 'required|integer',
            'demande_id' => 'required|integer|exists:demande_autorisations,id',
        ]);

        // La ligne doit bien appartenir à la demande indiquée.
        $row = DB::table($validated['table'])
            ->where('id', $validated['id'])
            ->where('demande_autorisation_id', $validated['demande_id'])
            ->first();

        if (!$row) {
            return redirect()->back()->with('error', "Cette ligne n'appartient pas à la demande indiquée.");
        }

        DB::table($validated['table'])
            ->where('id', $validated['id'])
            ->update([
                'valider' => null,
                'motif' => null,
                'valide_par_role' => null,
                'updated_at' => now(),
            ]);

        $demande = DemandeAutorisation::with('user')->findOrFail($validated['demande_id']);

        // Le rejet (handleApproval) avait "dé-soumis" le dossier (compagnie_cree_demande
        // = false, date_soumission = null) pour forcer le demandeur à rectifier. Puisque
        // le rejet était une erreur, on redonne directement la main à l'ANAC sans passer
        // par cette étape — sinon le dossier resterait invisible pour la DTA/DG/SRTA
        // ($canView exige compagnie_cree_demande) alors même que la ligne n'est plus rejetée.
        if ($demande->etatDemande) {
            $demande->etatDemande->update(['compagnie_cree_demande' => true]);
        }
        if (empty($demande->date_soumission)) {
            $demande->update(['date_soumission' => now()]);
        }

        Activity::log("rejet_retire: {$validated['table']}#{$validated['id']}", $demande->id);

        if ($demande->user && !empty($demande->user->whatsapp)) {
            $this->dtaAutorisationNotificationService->sendRejectionCancelledNotification($demande, $demande->user);
        }

        return redirect()->back()->with('success', 'Le rejet a été retiré et le demandeur a été notifié.');
    }

    /**
     * Validate an aircraft (avion) in the context of a demand
     */
    public function validateAvion(Request $request)
    {

        $request->validate([
            'item_id' => 'required|integer',
            'valider' => 'required|boolean',
            'motif' => 'nullable|string|max:500'
        ]);

        try {
            DB::table('avions')
                ->where('id', $request->item_id)
                ->update([
                    'valider' => $request->valider,
                    'motif' => $request->motif,
                    'updated_at' => now()
                ]);
            if (!$request->valider) {
                # code...

                $demande = DemandeApprobation::find($request->demande_id);
                $state = $demande->etatDemande;
                if ($state) {
                    $state->resetAllApprovalStates();
                }
                $recipientUser = $demande->user;

                $this->dtaNotificationService->sendRejectionNotification(
                    $demande,
                    $recipientUser,
                    'DTA'
                );
            }
            return response()->json([
                'success' => true,
                'message' => 'Validation de l\'avion mise à jour avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la validation: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Validate a flight (vol)
     */
    public function validateVol(Request $request)
    {

        $request->validate([
            'item_id' => 'required|integer',
            'valider' => 'required|boolean',
            'motif' => 'nullable|string|max:500'
        ]);

        try {

            DB::table('vol_approbations')
                ->where('id', $request->item_id)
                ->update([
                    'valider' => $request->valider,
                    'motif' => $request->motif,
                    'updated_at' => now()
                ]);

            if (!$request->valider) {
                # code...
                $demande = DemandeApprobation::find($request->demande_id);

                $state = $demande->etatDemande;

                if ($state) {
                    $state->resetAllApprovalStates();
                }
                $recipientUser = $demande->user;

                $this->dtaNotificationService->sendRejectionNotification(
                    $demande,
                    $recipientUser,
                    'DTA'
                );
            }

            return response()->json([
                'success' => true,
                'message' => 'Validation du vol mise à jour avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la validation: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Validate an itinerary (itineraire)
     */
    public function validateItineraire(Request $request)
    {
        $request->validate([
            'item_id' => 'required|integer',
            'valider' => 'required|boolean',
            'motif' => 'nullable|string|max:500'
        ]);


        try {

            DB::table('itineraire_vols')
                ->where('id', $request->item_id)
                ->update([
                    'valider' => $request->valider,
                    'motif' => $request->motif,
                    'updated_at' => now()
                ]);
            if (!$request->valider) {
                # code...
                $demande = DemandeApprobation::find($request->demande_id);
                $state = $demande->etatDemande;
                if ($state) {
                    $state->resetAllApprovalStates();
                }
                $recipientUser = $demande->user;

                $this->dtaNotificationService->sendRejectionNotification(
                    $demande,
                    $recipientUser,
                    'DTA'
                );
            }
            return response()->json([
                'success' => true,
                'message' => 'Validation de l\'itinéraire mise à jour avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la validation: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Validate a document in the context of a demand
     */
    public function validateDocument(Request $request)
    {


        $request->validate([
            'item_id' => 'required|integer',
            'valider' => 'required|boolean',
            'motif' => 'nullable|string|max:500'
        ]);


        try {

            DB::table('document_approbations')
                ->where('id', $request->item_id)
                ->update([
                    'valider' => $request->valider,
                    'motif' => $request->motif,
                    'updated_at' => now()
                ]);
            if (!$request->valider) {
                # code...
                $demande = DemandeApprobation::find($request->demande_id);
                $state = $demande->etatDemande;
                if ($state) {
                    $state->resetAllApprovalStates();
                }
                $recipientUser = $demande->user;

                $this->dtaNotificationService->sendRejectionNotification(
                    $demande,
                    $recipientUser,
                    'DTA'
                );
            }
            return response()->json([
                'success' => true,
                'message' => 'Validation du document mise à jour avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la validation: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Validate the entire demand (demande)
     */
    public function validateDemande(Request $request)
    {
        $request->validate([
            'item_id' => 'required|integer',
            'valider' => 'required|boolean',
            'motif' => 'nullable|string|max:500'
        ]);

        try {

            //DB::table('etat_demande_approbations')
            //  ->where('demande_id', $request->item_id)
            //->update([
            //  'service_valider' => $request->valider,
            //'updated_at' => now()
            //]);
            if (!$request->valider) {
                # code...
                $demande = DemandeApprobation::find($request->demande_id);
                $state = $demande->etatDemande;
                if ($state) {
                    $state->resetAllApprovalStates();
                }
                $recipientUser = $demande->user;

                $this->dtaNotificationService->sendRejectionNotification(
                    $demande,
                    $recipientUser,
                    'DTA'
                );
            }
            // If validating, optionally validate all related items
            if ($request->valider) {
                DB::table('avions')
                    ->where('demande_approbation_id', $request->item_id)
                    ->update(['valider' => true]);

                DB::table('vol_approbations')
                    ->where('demande_approbation_id', $request->item_id)
                    ->update(['valider' => true]);

                DB::table('itineraire_vols')
                    ->whereIn('vol_id', function ($query) use ($request) {
                        $query->select('id')
                            ->from('vol_approbations')
                            ->where('demande_approbation_id', $request->item_id);
                    })->update(['valider' => true]);

                DB::table('document_approbations')
                    ->where('demande_approbation_id', $request->item_id)
                    ->update(['valider' => true]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Validation de la demande mise à jour avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la validation: ' . $e->getMessage()
            ], 500);
        }
    }

    public function validateAllItems(Request $request)
    {
        try {
            $demande = DemandeAutorisation::findOrFail($request->demande_id);

            // Garde-fou serveur : le dossier ne doit plus accepter de décision une fois
            // la vérification terminée, même si la requête est forgée à la main.
            if (!$this->canDecideOnDemande($demande)) {
                return response()->json([
                    'success' => false,
                    'message' => trans('trans.decision_not_allowed_status'),
                ], 422);
            }

            if ($demande->hasInvalidComponents()) {
                return response()->json([
                    'success' => false,
                    'message' => trans('trans.validation_blocked_by_rejection')
                ], 422);
            }

            if (!empty($demande->autorisation($demande->id))) {
                return response()->json([
                    'success' => false,
                    'message' => trans('trans.autorisation_already_issued')
                ], 422);
            }

            // Valider tous les avions
            if ($demande->avions->isNotEmpty()) {
                foreach ($demande->avions as $avion) {
                    $avion->update([
                        'valider' => true,
                        //'motif' => $request->global_comments
                    ]);
                }
            }

            // Valider tous les vols
            if ($demande->vols->isNotEmpty()) {
                foreach ($demande->vols as $vol) {
                    $vol->update([
                        'valider' => true,
                        //'motif' => $request->global_comments
                    ]);
                }
            }

            // Valider tous les membres d'équipage
            if ($demande->equipe->isNotEmpty()) {
                foreach ($demande->equipe as $membre) {
                    $membre->update([
                        'valider' => true,
                        //'motif' => $request->global_comments
                    ]);
                }
            }

            // Valider tous les fret
            if ($demande->fret->isNotEmpty()) {
                foreach ($demande->fret as $fret) {
                    $fret->update([
                        'valider' => true,
                        //'motif' => $request->global_comments
                    ]);
                }
            }

            // Valider toutes les personnes décédées
            if ($demande->personnes->isNotEmpty()) {
                foreach ($demande->personnes as $personne) {
                    $personne->update([
                        'valider' => true,
                        //'motif' => $request->global_comments
                    ]);
                }
            }

            // Valider toutes les receiving parties
            if ($demande->receivingParties->isNotEmpty()) {
                foreach ($demande->receivingParties as $party) {
                    $party->update([
                        'valider' => true,
                        //'motif' => $request->global_comments
                    ]);
                }
            }

            // Valider tous les documents
            if ($demande->documents->isNotEmpty()) {
                foreach ($demande->documents as $document) {
                    $document->update([
                        'valider' => true,
                        //'motif' => $request->global_comments
                    ]);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Tous les éléments ont été validés avec succès!'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la validation globale: ' . $e->getMessage()
            ], 500);
        }
    }
    public function validateAvionVi(Request $request)
    {
        $request->validate([
            'item_id' => 'required|integer',
            'valider' => 'required|boolean',
            'motif' => 'nullable|string|max:500'
        ]);

        try {
            DB::table('avions')
                ->where('id', $request->item_id)
                ->update([
                    'valider' => $request->valider,
                    'motif' => $request->motif,
                    'updated_at' => now()
                ]);

            if (!$request->valider) {
                $demande = DemandeAutorisation::findOrFail($request->demande_id);
                $state = $demande->etatDemande;
                $recipientUser = $demande->user;

                $this->dtaAutorisationNotificationService->sendRejectionNotification(
                    $demande,
                    $recipientUser,
                    'DTA',
                    [$request->motif]
                );

                if ($state) {
                    $state->resetAllApprovalStates();
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Validation de l\'avion mise à jour avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la validation: ' . $e->getMessage()
            ], 500);
        }
    }

    public function validateVolVi(Request $request)
    {

        $request->validate([
            'item_id' => 'required|integer',
            'valider' => 'required|boolean',
            'motif' => 'nullable|string|max:500'
        ]);

        try {
            DB::table('vols')
                ->where('id', $request->item_id)
                ->update([
                    'valider' => $request->valider,
                    'motif' => $request->motif,
                    'updated_at' => now()
                ]);

            if (!$request->valider) {
                $demande = DemandeAutorisation::findOrFail($request->demande_id);

                $state = $demande->etatDemande;
                $recipientUser = $demande->user;

                $this->dtaAutorisationNotificationService->sendRejectionNotification(
                    $demande,
                    $recipientUser,
                    'DTA',
                    [$request->motif]
                );

                if ($state) {
                    $state->resetAllApprovalStates();
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Validation du vol mise à jour avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la validation: ' . $e->getMessage()
            ], 500);
        }
    }

    public function validateEquipageVi(Request $request)
    {
        $request->validate([
            'item_id' => 'required|integer',
            'valider' => 'required|boolean',
            'motif' => 'nullable|string|max:500'
        ]);

        try {
            DB::table('equipe_vols')
                ->where('id', $request->item_id)
                ->update([
                    'valider' => $request->valider,
                    'motif' => $request->motif,
                    'updated_at' => now()
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Validation de l\'équipage mise à jour avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la validation: ' . $e->getMessage()
            ], 500);
        }
    }

    public function validateFretVi(Request $request)
    {
        $request->validate([
            'item_id' => 'required|integer',
            'valider' => 'required|boolean',
            'motif' => 'nullable|string|max:500'
        ]);

        try {
            DB::table('fret_vols')
                ->where('id', $request->item_id)
                ->update([
                    'valider' => $request->valider,
                    'motif' => $request->motif,
                    'updated_at' => now()
                ]);

            if (!$request->valider) {
                $demande = DemandeAutorisation::findOrFail($request->demande_id);
                $state = $demande->etatDemande;
                $recipientUser = $demande->user;

                $this->dtaAutorisationNotificationService->sendRejectionNotification(
                    $demande,
                    $recipientUser,
                    'DTA',
                    [$request->motif]
                );

                if ($state) {
                    $state->resetAllApprovalStates();
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Validation du fret mise à jour avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la validation: ' . $e->getMessage()
            ], 500);
        }
    }

    public function validateReceivingVi(Request $request)
    {
        $request->validate([
            'item_id' => 'required|integer',
            'valider' => 'required|boolean',
            'motif' => 'nullable|string|max:500'
        ]);

        try {
            DB::table('receiving_parties')
                ->where('id', $request->item_id)
                ->update([
                    'valider' => $request->valider,
                    'motif' => $request->motif,
                    'updated_at' => now()
                ]);

            if (!$request->valider) {
                $demande = DemandeAutorisation::findOrFail($request->demande_id);
                $state = $demande->etatDemande;
                $recipientUser = $demande->user;

                $this->dtaAutorisationNotificationService->sendRejectionNotification(
                    $demande,
                    $recipientUser,
                    'DTA',
                    [$request->motif]
                );

                if ($state) {
                    $state->resetAllApprovalStates();
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Validation du destinataire mise à jour avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la validation: ' . $e->getMessage()
            ], 500);
        }
    }

    public function validateItineraireVi(Request $request)
    {
        $request->validate([
            'item_id' => 'required|integer',
            'valider' => 'required|boolean',
            'motif' => 'nullable|string|max:500'
        ]);

        try {
            DB::table('itineraires')
                ->where('id', $request->item_id)
                ->update([
                    'valider' => $request->valider,
                    'motif' => $request->motif,
                    'updated_at' => now()
                ]);

            if (!$request->valider) {
                $demande = DemandeAutorisation::findOrFail($request->demande_id);
                $state = $demande->etatDemande;
                $recipientUser = $demande->user;

                $this->dtaAutorisationNotificationService->sendRejectionNotification(
                    $demande,
                    $recipientUser,
                    'DTA',
                    [$request->motif]
                );

                if ($state) {
                    $state->resetAllApprovalStates();
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Validation de l\'itinéraire mise à jour avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la validation: ' . $e->getMessage()
            ], 500);
        }
    }

    public function validateDocumentVi(Request $request)
    {
        $request->validate([
            'item_id' => 'required|integer',
            'valider' => 'required|boolean',
            'motif' => 'nullable|string|max:500'
        ]);

        try {
            DB::table('document_autorisations')
                ->where('id', $request->item_id)
                ->update([
                    'valider' => $request->valider,
                    'motif' => $request->motif,
                    'updated_at' => now()
                ]);

            if (!$request->valider) {
                $demande = DemandeAutorisation::findOrFail($request->demande_id);
                $state = $demande->etatDemande;
                $recipientUser = $demande->user;

                $this->dtaAutorisationNotificationService->sendRejectionNotification(
                    $demande,
                    $recipientUser,
                    'DTA',
                    [$request->motif]
                );

                if ($state) {
                    $state->resetAllApprovalStates();
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Validation du document mise à jour avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la validation: ' . $e->getMessage()
            ], 500);
        }
    }

    public function validateDemandeVi(Request $request)
    {
        $request->validate([
            'item_id' => 'required|integer',
            'valider' => 'required|boolean',
            'motif' => 'nullable|string|max:500'
        ]);

        try {
            if (!$request->valider) {
                $demande = DemandeAutorisation::findOrFail($request->demande_id);
                $state = $demande->etatDemande;
                $recipientUser = $demande->user;

                $this->dtaAutorisationNotificationService->sendRejectionNotification(
                    $demande,
                    $recipientUser,
                    'DTA',
                    [$request->motif]
                );

                if ($state) {
                    $state->resetAllApprovalStates();
                }
            }

            if ($request->valider) {
                DB::table('avions')
                    ->where('demande_autorisation_id', $request->item_id)
                    ->update(['valider' => true]);

                DB::table('vols')
                    ->where('demande_autorisation_id', $request->item_id)
                    ->update(['valider' => true]);

                DB::table('itineraires')
                    ->whereIn('vol_id', function ($query) use ($request) {
                        $query->select('id')
                            ->from('vols')
                            ->where('demande_autorisation_id', $request->item_id);
                    })->update(['valider' => true]);

                DB::table('document_autorisations')
                    ->where('demande_autorisation_id', $request->item_id)
                    ->update(['valider' => true]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Validation de la demande mise à jour avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la validation: ' . $e->getMessage()
            ], 500);
        }
    }

    public function toggleStatus(Request $request, Demandeur $demandeur, InstructeurService $instructeurs)
    {
        $request->validate([
            // La qualité d'examinateur passe désormais par une désignation (types de licence + période).
            'field' => 'required|in:is_instructeur',
            'value' => 'required|boolean'
        ]);

        try {
            // Agrément d'instructeur : rôle « instructeur » + espace de type instructeur (le rôle fait foi).
            if ($request->boolean('value')) {
                if ($refus = $instructeurs->agreer($demandeur)) {
                    return response()->json(['success' => false, 'message' => $refus], 422);
                }
            } else {
                $instructeurs->retirer($demandeur);
            }

            return response()->json([
                'success' => true,
                'message' => 'Status updated successfully',
                'demandeur' => $demandeur->fresh()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating status'
            ], 500);
        }
    }

    /**
     * Indique si le dossier accepte encore une décision de vérification.
     *
     * Approuver / rejeter une ligne n'a de sens que pendant la vérification du dossier :
     * brouillon, déposé (vérification SRTA avant annotation) ou à l'étude. Une fois le
     * dossier validé, payé ou rejeté, toute décision est refusée côté serveur.
     *
     * @param  DemandeAutorisation  $demande
     * @return bool
     */
    private function canDecideOnDemande(DemandeAutorisation $demande): bool
    {
        return in_array($demande->etat_workflow, ['draft', 'submitted', 'under_review'], true);
    }

    public function handleApproval(Request $request)
    {
        $action = $request->input('action_type');
        $demandeId = $request->input('demande_id');
        $motif = $request->input('motif');

        // Format multi-sections : items = [{table: 'avions', ids: [1,2]}, {table: 'vols', ids: [3]}, ...]
        // permet d'approuver/rejeter en une seule fois des lignes venant de plusieurs sections
        // (avions, vols, équipage, ...). Reste rétro-compatible avec l'ancien format table + id/ids.
        $itemsInput = $request->input('items');
        if ($itemsInput) {
            $groups = is_string($itemsInput) ? json_decode($itemsInput, true) : $itemsInput;
        } else {
            $table = $request->input('table');
            $ids = $request->input('ids', $request->filled('id') ? [$request->input('id')] : []);
            $groups = $table ? [['table' => $table, 'ids' => $ids]] : [];
        }

        if (empty($groups)) {
            return response()->json(['success' => false, 'message' => 'No item selected'], 400);
        }

        foreach ($groups as $group) {
            $groupTable = $group['table'] ?? null;
            if (!$groupTable || !DB::getSchemaBuilder()->hasTable($groupTable)) {
                return response()->json(['success' => false, 'message' => 'Table not found'], 400);
            }
            if (empty($group['ids'])) {
                return response()->json(['success' => false, 'message' => 'No item selected'], 400);
            }
        }

        // Motifs saisis ligne par ligne (rejet multiple) : [{table, id, motif}, ...].
        // Le format historique à un seul motif reste accepté.
        $motifsInput = $request->input('motifs');
        $itemMotifs = [];
        if ($motifsInput) {
            $decodedMotifs = is_string($motifsInput) ? json_decode($motifsInput, true) : $motifsInput;

            foreach ((array) $decodedMotifs as $entry) {
                $entryTable = $entry['table'] ?? null;
                $entryId = $entry['id'] ?? null;
                $entryMotif = trim((string) ($entry['motif'] ?? ''));

                if ($entryTable && $entryId && $entryMotif !== '') {
                    $itemMotifs[$entryTable][(string) $entryId] = $entryMotif;
                }
            }
        }

        $demande = DemandeAutorisation::findOrFail($demandeId);

        // Garde-fou serveur : le dossier ne doit plus accepter de décision une fois
        // la vérification terminée, même si la requête est forgée à la main.
        if (!$this->canDecideOnDemande($demande)) {
            return response()->json([
                'success' => false,
                'message' => trans('trans.decision_not_allowed_status'),
            ], 422);
        }

        // Un rejet deja enregistre bloque l'approbation, mais pas la poursuite des rejets :
        // la DTA doit pouvoir rejeter d'autres lignes sans revenir en arriere.
        if ($action === 'approve' && $demande->hasInvalidComponents()) {
            return response()->json([
                'success' => false,
                'message' => trans('trans.validation_blocked_by_rejection')
            ], 422);
        }

        if (!empty($demande->autorisation($demande->id))) {
            return response()->json([
                'success' => false,
                'message' => trans('trans.autorisation_already_issued')
            ], 422);
        }

        $actorRole = auth()->user()->hasRole('dta') ? 'DTA' : 'ADMIN';

        if ($action === 'approve') {
            foreach ($groups as $group) {
                DB::table($group['table'])->whereIn('id', $group['ids'])->update([
                    'valider' => 1,
                    'motif' => null,
                    'valide_par_role' => $actorRole,
                    'updated_at' => now()
                ]);
            }

            Activity::log('approved', $demande->id);

            return response()->json(['success' => true]);
        } else {
            if (empty($itemMotifs)) {
                $request->validate(['motif' => 'required|string|max:500']);
            }

            $motifsAppliques = [];

            foreach ($groups as $group) {
                $groupTable = $group['table'];
                $groupMotifs = $itemMotifs[$groupTable] ?? [];

                foreach ($group['ids'] as $itemId) {
                    // Chaque ligne porte son propre motif ; à défaut, celui du formulaire global.
                    $itemMotif = $groupMotifs[(string) $itemId] ?? $motif;

                    if (empty($itemMotif)) {
                        return response()->json([
                            'success' => false,
                            'message' => trans('trans.decision_reasons_required'),
                        ], 422);
                    }

                    $motifsAppliques[] = $itemMotif;

                    DB::table($groupTable)->where('id', $itemId)->update([
                        'valider' => 0,
                        'motif' => $itemMotif,
                        'valide_par_role' => $actorRole,
                        'updated_at' => now()
                    ]);
                }
            }

            $motifsAppliques = array_values(array_unique($motifsAppliques));

            $demande->update(['mise_a_jour' => true]);
            $demande->update(['date_soumission' => null]);

            if ($demande->etatDemande) {
                $demande->etatDemande->update(['compagnie_cree_demande' => false]);
            }

            Activity::log('rejected', $demande->id);
            $recipientUser = $demande->user;

            // Le libellé envoyé au demandeur doit refléter qui a réellement rejeté
            // (DTA ou SRTA/ADMIN), pas être figé sur "DTA".
            $this->dtaAutorisationNotificationService->sendRejectionNotification(
                $demande,
                $recipientUser,
                $actorRole,
                $motifsAppliques
            );

            // Si c'est la SRTA (admin) qui rejette, la DTA doit également être notifiée.
            if ($actorRole === 'ADMIN') {
                $dta = User::role('dta')
                    ->whereHas('signature', fn($q) => $q->whereNotNull('signature'))
                    ->latest()->first();

                if ($dta && !empty($dta->whatsapp)) {
                    $this->dtaAutorisationNotificationService->sendRejectionNotification(
                        $demande,
                        $dta,
                        $actorRole,
                        $motifsAppliques
                    );
                }
            }

            return response()->json(['success' => true]);
        }
    }

    public function storeDemandePiece(Request $request)
    {
        $request->validate([
            'demande_id' => 'required|exists:demandes,id',
            'titre' => 'required|string|max:255',
            'document' => 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240'
        ]);

        try {
            $piece = new DemandePiece();
            $piece->demande_id = $request->demande_id;
            $piece->titre = $request->titre;

            // Handle file upload
            if ($request->hasFile('document')) {
                $file = $request->file('document');
                $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('pieces', $filename, 'public');
                $piece->url = $filename;
            }

            $piece->save();

            return response()->json([
                'success' => true,
                'message' => 'Pièce ajoutée avec succès',
                'piece' => $piece
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'ajout: ' . $e->getMessage()
            ], 500);
        }
    }

    public function updateDemandePiece(Request $request, $id)
    {
        $request->validate([
            'titre' => 'required|string|max:255',
            'document' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:2048'
        ]);

        try {
            $piece = DemandePiece::findOrFail($id);
            $piece->titre = $request->titre;

            // Handle file upload
            if ($request->hasFile('document')) {
                // Delete old file
                if ($piece->url) {
                    //Storage::disk('public')->delete('uploads/pieces/' . $piece->url);
                }

                $file = $request->file('document');
                $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('pieces', $filename, 'public');
                $piece->url = $filename;
            }

            $piece->save();

            return response()->json([
                'success' => true,
                'message' => 'Pièce mise à jour avec succès',
                'piece' => $piece
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroyDemandePiece($id)
    {
        try {
            $piece = DemandePiece::findOrFail($id);

            // Delete file
            if ($piece->url) {
                //Storage::disk('public')->delete('uploads/pieces/' . $piece->url);
            }

            $piece->delete();

            return response()->json([
                'success' => true,
                'message' => 'Pièce supprimée avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression: ' . $e->getMessage()
            ], 500);
        }
    }

    public function updatePhoto(Request $request, $id)
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);

        try {
            $licence = Licence::findOrFail($id);

            // Delete old photo if exists and not default
            if ($licence->photo && $licence->photo != 'default.png' && file_exists(public_path('uploads/' . $licence->photo))) {
                unlink(public_path('uploads/' . $licence->photo));
            }

            // Upload new photo
            if ($request->hasFile('photo')) {
                $file = $request->file('photo');
                $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads'), $filename);
                $licence->photo = $filename;
                $licence->save();
            }

            return redirect()->back()->with('success', __('trans.photo_updated_successfully'));
        } catch (\Exception $e) {
            return redirect()->back()->with('error', __('trans.error_updating_photo') . ': ' . $e->getMessage());
        }
    }
    public function updateType(UpdateTypeDemandeRequest $request, ModificationDemandeService $modification, $id)
    {
        return $this->modifierDemandeJson($id, 'type_demande_id', function (Demande $demande) use ($request, $modification) {
            $nouveauType = TypeDemande::findOrFail($request->type_demande_id);

            return [
                $modification->verifierTypeDemande($demande, $nouveauType, true),
                fn () => $modification->changerTypeDemande($demande, $nouveauType),
                __('trans.type_updated_successfully'),
            ];
        });
    }

    public function updateTypeLicence(UpdateTypeLicenceRequest $request, ModificationDemandeService $modification, $id)
    {
        return $this->modifierDemandeJson($id, 'type_licence_id', function (Demande $demande) use ($request, $modification) {
            $nouveauType = TypeLicence::findOrFail($request->type_licence_id);

            return [
                $modification->verifierTypeLicence($demande, $nouveauType, true),
                fn () => $modification->changerTypeLicence($demande, $nouveauType),
                __('trans.type_licence_updated_successfully'),
            ];
        });
    }

    /**
     * Applique une modification de demande et répond en JSON pour les modales admin.
     * $preparer renvoie [motif de refus ou null, action à exécuter, message de succès].
     */
    private function modifierDemandeJson($id, string $champ, callable $preparer)
    {
        try {
            $demande = Demande::findOrFail($id);
            [$refus, $modifier, $messageSucces] = $preparer($demande);

            if ($refus) {
                // Même format qu'une erreur de validation : le JS des modales l'affiche déjà.
                return response()->json([
                    'success' => false,
                    'message' => $refus,
                    'errors' => [$champ => [$refus]],
                ], 422);
            }

            $modifier();

            return response()->json([
                'success' => true,
                'message' => $messageSucces,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => __('trans.demande_not_found')
            ], 404);
        } catch (\Exception $e) {
            Log::error('Erreur modification demande (' . $champ . '): ' . $e->getMessage(), [
                'demande_id' => $id,
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => __('trans.error_updating_type')
            ], 500);
        }
    }


    /**
     * Examinateurs déclarés par un centre puis validés par l'ANAC, par type de centre.
     */
    private const EXAMINATEURS_DECLARES = [
        'formation' => ExaminateurCentre::class,
        'medical' => Examinateur::class,
    ];

    /** Type demandé (?type=medical), « formation » par défaut. */
    private function typeExaminateur(Request $request): string
    {
        return array_key_exists($request->input('type'), self::EXAMINATEURS_DECLARES) ? $request->input('type') : 'formation';
    }

    private function examinateursDeclares(string $type)
    {
        $classe = self::EXAMINATEURS_DECLARES[$type];

        return $classe::declares();
    }

    public function pendingExaminateurs(Request $request)
    {
        $type = $this->typeExaminateur($request);

        $examinateurs = $this->examinateursDeclares($type)->with(['centre', 'centre.user'])
            ->enAttente()
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'total_pending' => $this->examinateursDeclares($type)->enAttente()->count(),
            'total_validated' => $this->examinateursDeclares($type)->where('statut_validation', 'valide')->count(),
            'total_rejected' => $this->examinateursDeclares($type)->where('statut_validation', 'refuse')->count(),
            'total_expired' => $this->examinateursDeclares($type)->where('statut_validation', 'valide')
                ->where('date_fin_validite', '<', now()->toDateString())
                ->count()
        ];

        return view('admin.centre-examinateurs.pending', compact('examinateurs', 'stats', 'type'));
    }

    /**
     * Valider un examinateur
     */
    public function validateExaminateur(Request $request, $id)
    {
        $request->validate([
            'date_fin_validite' => 'nullable|date|after:today',
            'commentaire' => 'nullable|string|max:500'
        ]);

        // Hors du try : un examinateur introuvable pour ce type donne une 404, pas une erreur 500.
        $examinateur = $this->examinateursDeclares($this->typeExaminateur($request))->findOrFail($id);

        try {
            $examinateur->valider($request->input('date_fin_validite'));

            return response()->json([
                'success' => true,
                'message' => __('trans.examiner_validated_successfully')
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur validation examinateur: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => __('trans.error_validating_examiner')
            ], 500);
        }
    }

    /**
     * Rejeter un examinateur
     */
    public function rejectExaminateur(Request $request, $id)
    {
        $request->validate([
            'motif_refus' => 'required|string|max:500'
        ]);

        $examinateur = $this->examinateursDeclares($this->typeExaminateur($request))->findOrFail($id);

        try {
            $examinateur->refuser($request->motif_refus);

            return response()->json([
                'success' => true,
                'message' => __('trans.examiner_rejected_successfully')
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur rejet examinateur: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => __('trans.error_rejecting_examiner')
            ], 500);
        }
    }

    /**
     * Afficher tous les examinateurs (validés et rejetés)
     */
    public function allExaminateurs(Request $request)
    {
        $type = $this->typeExaminateur($request);
        $recherche = trim((string) $request->input('q'));
        $query = $this->examinateursDeclares($type)->with(['centre', 'validePar']);

        // Filtres
        if ($request->filled('statut')) {
            $query->where('statut_validation', $request->statut);
        }

        if ($recherche !== '') {
            $terme = '%' . $recherche . '%';

            $query->where(function ($requete) use ($terme) {
                $requete->where('nom', 'LIKE', $terme)
                    ->orWhere('prenom', 'LIKE', $terme)
                    ->orWhere('email', 'LIKE', $terme)
                    ->orWhere('numero_licence_examinateur', 'LIKE', $terme);
            });
        }

        $perPage = $this->perPage($request);
        $perPageOptions = $this->perPageOptions;

        $examinateurs = $query->orderBy('created_at', 'desc')->paginate($perPage)->withQueryString();

        $stats = [
            'total' => $this->examinateursDeclares($type)->count(),
            'pending' => $this->examinateursDeclares($type)->enAttente()->count(),
            'validated' => $this->examinateursDeclares($type)->where('statut_validation', 'valide')->count(),
            'rejected' => $this->examinateursDeclares($type)->where('statut_validation', 'refuse')->count()
        ];

        return view('admin.centre-examinateurs.index', compact(
            'examinateurs',
            'stats',
            'type',
            'perPage',
            'perPageOptions',
            'recherche'
        ));
    }

    /**
     * Afficher les détails d'un examinateur
     */
    public function showExaminateur(Request $request, $id)
    {
        $type = $this->typeExaminateur($request);
        $relations = $type === 'formation'
            ? ['centre', 'validePar', 'formations.typeFormation', 'formations.demandeur']
            : ['centre', 'validePar'];

        $examinateur = $this->examinateursDeclares($type)->with($relations)->findOrFail($id);

        return view('admin.centre-examinateurs.partials.details', compact('examinateur', 'type'));
    }
}
