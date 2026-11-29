<?php

namespace App\Http\Controllers;

use App\Services\CertificatMedicalService;
use App\Services\DemandeLicenceFilters;
use App\Services\LicenceExpirationService;
use App\Services\ModificationDemandeService;
use App\Services\TypesLicenceAutorisesService;
use App\Services\FormulaireDemandeService;
use App\Http\Requests\UpdateTypeDemandeRequest;
use App\Http\Requests\UpdateTypeLicenceRequest;
use App\Models\Activity;
use App\Models\Autorite;
use App\Models\CentreFormation;
use App\Models\Compagnie;
use App\Models\CentreMedical;
use App\Models\CompetenceDemandeur;
use App\Models\Demande;
use App\Models\Demandeur;
use App\Models\TypeAvion;
use App\Models\Document;
use App\Models\EmployeurDemandeur;
use App\Models\EtatDemande;
use App\Models\ExperienceDemandeur;
use App\Models\ExperienceMaintenanceDemandeur;
use App\Models\ExprienceMaintenanceDemandeur;
use App\Models\FormationDemandeur;
use App\Models\InterruptionDemandeur;
use App\Models\MedicalExamination;
use App\Models\TypeVol;

use App\Models\Qualification;
use App\Models\User;
use App\Models\QualificationDemandeur;
use App\Models\Simulateur;
use App\Models\TrainingDemandeur;
use App\Models\Facture;
use App\Models\LicenceDemandeur;
use App\Models\Paiement;
use App\Models\PaiementAutorisation;
use App\Models\TypeDemande;
use App\Models\TypeDemandeAutorisation;
use App\Models\TypeDocument;
use App\Models\TypeLicence;
use App\Models\ValidationLicence;
use App\Services\LicenseApplicationNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DemandeController extends Controller
{
    protected $notificationService;
    protected $dsvNotificationService;

    public function __construct(
        LicenseApplicationNotificationService $notificationService,
        LicenseApplicationNotificationService $dsvNotificationService,
        DemandeLicenceFilters $filters
    ) {
        $this->notificationService = $notificationService;
        $this->dsvNotificationService = $dsvNotificationService;
        $this->filters = $filters;
    }

    /** Filtres, recherche et pagination de la liste des demandes de licence. */
    protected DemandeLicenceFilters $filters;

    /**
     * Tableau de bord des demandes de LICENCES de l'utilisateur connecté.
     * (Les demandes d'AUTORISATIONS ont leur propre page : user.autorisations.index)
     *
     * Liste paginée et filtrable côté serveur : les filtres sont appliqués en
     * base et restent actifs dans la pagination, seules les lignes de la page
     * courante étant chargées.
     *
     * @param  Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request, ModificationDemandeService $modification, TypesLicenceAutorisesService $typesAutorises)
    {
        $user = Auth::user();
        $search = trim((string) $request->query('q', ''));

        // Un utilisateur sans profil demandeur n'a aucune demande : la requête
        // est neutralisée plutôt que de provoquer une erreur sur une relation nulle.
        $query = $user->demandeur
            ? $user->demandeur->demandes()->getQuery()
            : Demande::query()->whereRaw('1 = 0');

        // Relations préchargées : la vue et sa modale « problèmes » inspectent
        // les composants de chaque demande et ne doivent pas déclencher une
        // requête par ligne.
        $query->with([
            'demandeur', 'typeDemande', 'typeLicence', 'etatDemande', 'paiement',
            'facture', 'licence', 'validation',
            'licences', 'documents', 'medicalExaminations', 'qualifications',
            'trainings', 'experiences', 'competences',
        ]);

        $this->filters->applySearch($query, $search, ['code'], [
            'typeLicence' => 'nom',
            'typeDemande' => 'nom_fr',
        ]);

        $filters = $this->filters->resolve($request);

        $this->filters->applyLicenceFilters($query, $filters);

        $demandes = $this->filters->paginate($query, $request);

        // La liste permet de changer le type d'une demande encore modifiable :
        // mêmes listes que la fiche, fournies par le service de modification.
        $typesDemandeModifiables = $modification->typesDemandePourUtilisateur();
        $typesLicenceModifiables = TypeLicence::orderBy('id')->get();

        return view('user.licences.index', array_merge([
            'demandes' => $demandes,
            'activeFilterCount' => $this->filters->countActiveFilters($filters),
            'typesDemandeModifiables' => $typesDemandeModifiables,
            'typesLicenceModifiables' => $typesLicenceModifiables,
            // Types de licence proposés selon le type de demande (modales d'ajout et de modification).
            'reglesTypesLicence' => $typesAutorises->regles($user->demandeur),
        ], $this->filters->filterFormData()));
    }
    public function create()
    {

        $type_demandes = TypeDemande::all();
        $type_licences = TypeLicence::all();
        return view('user.licences.create', compact('type_demandes', 'type_licences'));
    }

    public function pay($id)
    {
        $paiement = Paiement::find($id);
        return view('user.licences.pay', compact('paiement'));
    }
    public function store(Request $request, TypesLicenceAutorisesService $typesAutorises)
    {
        do {
            $code = rand(1000, 9999);
        } while (Demande::where('code', $code)->exists());


        $demandeur = Demandeur::where('user_id', auth()->id())->first();
        $request->validate([
            'type_demande_id' => 'required|integer|exists:type_demandes,id',
            'type_licence_id' => 'required|integer|exists:type_licences,id',
        ]);

        // Type de licence permis pour ce type de demande (TypesLicenceAutorisesService) :
        // pas de délivrance initiale d'un type détenu ; un titulaire ne choisit que ses
        // types pour une demande portant sur une licence détenue. Refus dès la soumission,
        // plutôt que de laisser tout le circuit d'instruction se dérouler pour rien.
        $message = $typesAutorises->refus(
            $demandeur,
            (int) $request->type_demande_id,
            TypeLicence::findOrFail($request->type_licence_id),
            false
        );
        if ($message) {
            // La modale de création affiche le refus sans quitter la page.
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->withInput()->with('error', $message);
        }

        // Créer l demande
        $demande = Demande::create(array_merge($request->all(), ['status' => 'En attente'], ['date' => date('Y-m-d')], ['code' => $code], ['demandeur_id' => $demandeur->id]));
        $etat_demande = EtatDemande::create([
            'demande_id' => $demande->id,
            'user_id' => auth()->id(),
        ]);
        $editUrl = route('user.licences.edit', $demande->id);

        // Le demandeur poursuit directement sur le formulaire de sa nouvelle
        // demande (vols, documents, expériences…), comme pour une autorisation.
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('trans.license_application_created'),
                'redirect_url' => $editUrl,
            ]);
        }

        return redirect()->to($editUrl)->with('success', __('trans.license_application_created'));
    }

    public function updateType(UpdateTypeDemandeRequest $request, ModificationDemandeService $modification, $id)
    {
        $demande = $this->demandeDuDemandeurConnecte($id);
        $nouveauType = TypeDemande::findOrFail($request->type_demande_id);

        return $this->appliquerModification(
            $demande,
            $modification->verifierTypeDemande($demande, $nouveauType, false),
            fn () => $modification->changerTypeDemande($demande, $nouveauType),
            __('trans.type_updated_successfully')
        );
    }

    public function updateTypeLicence(UpdateTypeLicenceRequest $request, ModificationDemandeService $modification, $id)
    {
        $demande = $this->demandeDuDemandeurConnecte($id);
        $nouveauType = TypeLicence::findOrFail($request->type_licence_id);

        return $this->appliquerModification(
            $demande,
            $modification->verifierTypeLicence($demande, $nouveauType, false),
            fn () => $modification->changerTypeLicence($demande, $nouveauType),
            __('trans.type_licence_updated_successfully')
        );
    }

    /** Un demandeur n'accède qu'à ses propres demandes. */
    private function demandeDuDemandeurConnecte($id): Demande
    {
        $demande = Demande::findOrFail($id);
        abort_unless((int) $demande->demandeur_id === (int) optional(Auth::user()->demandeur)->id, 403);

        return $demande;
    }

    private function appliquerModification(Demande $demande, ?string $refus, callable $modifier, string $messageSucces)
    {
        if ($refus) {
            return back()->with('error', $refus);
        }
        $modifier();

        return redirect()->route('user.licences.edit', $demande->id)->with('success', $messageSucces);
    }

    /**
     * Formulaire du dossier d'une demande, pour son demandeur (même vue que le mode PEL :
     * DossierDemandeController::editPel). Données préparées par FormulaireDemandeService.
     */
    public function edit(ModificationDemandeService $modification, TypesLicenceAutorisesService $typesAutorises, FormulaireDemandeService $formulaire, $id)
    {
        $demande = $this->demandeDuDemandeurConnecte($id);
        $modifiable = $modification->modifiableParUtilisateur($demande);

        return view('user.licences.edit', $formulaire->donnees($demande) + [
            'reglesTypesLicence' => $typesAutorises->regles($demande->demandeur),
            'typesDemandeModifiables' => $modifiable ? $modification->typesDemandePourUtilisateur() : collect(),
            'typesLicenceModifiables' => $modifiable ? TypeLicence::orderBy('id')->get() : collect(),
        ]);
    }

    public function update(Request $request, Paiement $paiement)
    {
        //
        $request->validate([
            'quittance' => 'required|file',
            'date_paiement' => 'required|date'
        ]);

        if ($request->hasFile('quittance')) {
            $quittancePath = $request->file('quittance')->store('paiements', 'public');
        } else {
            $quittancePath = null;
        }

        $p = $paiement->update(
            [
                'quittance' => $quittancePath,
                'date_paiement' => $request->date_paiement,
                'statut' => 'Réglée'
            ]
        );
        $demande = $paiement->demande;
        $etat_demande = $demande->etatDemande->update(
            [
                'demandeur_payer' => true
            ]
        );
        $activity = Activity::log('demandeur_payer', $demande->id);
        $daf = User::role('daf')
            ->latest()->first();
        if (!empty($daf->whatsapp)) {
            $this->notificationService->notifyPaymentSettled(
                invoiceNumber: $paiement->reference,
                applicationNumber: $demande->code,
                applicationType: $demande->typeDemande->nom_en . ' ' . $demande->typeDemande->nom_fr,
                recipientPhone: $daf->whatsapp,
                recipientRole: 'DAF',
                paymentDate: $paiement->date_paiement,
            );
        }
        return redirect()->route('user.licences.index')->with('success', 'Paiement mis à jour avec succès.');
    }

    public function validateDemande($id)
    {
        $demande = Demande::findOrFail($id);

        $etat_demande = $demande->etatDemande->update(
            [
                'demandeur_cree_demande' => true
            ]
        );
        $activity = Activity::log('demandeur_cree_demande', $demande->id);
        $demande->resetAllMotifs();
        $demande->resetAllValidations();
        $demande->etatDemande->resetAllApprovalStates();
        $demande->status = 'En cours de traitement';
        $demande->mise_a_jour = false;
        $demande->date = date('Y-m-d');
        $demande->save();
        $dg = User::role('dg')
            ->whereHas('signature', function ($q) {
                $q->whereNotNull('signature');
            })
            ->latest()->first();
        if (!$demande->mise_a_jour) {
            # code...
            if (!empty($dg->whatsapp)) {
                $this->notificationService->sendApplicationActionRequired(
                    demandeNumber: $demande->code,
                    demandeType: $demande->typeDemande->nom_en . ' ' . $demande->typeDemande->nom_fr,
                    recipientRole: 'DG',
                    recipientPhone: $dg->whatsapp,
                    actionType: '',
                    applicantName: $demande->demandeur->np,
                );
            }
        }
        return back()->with('success', 'Demande validée avec succès.');
    }

    function getLicenceValidation(ValidationLicence $validation)
    {
        return view('user.licences.validation.print', compact('validation'));
    }
    public function invoice($id)
    {

        //
        $facture = Facture::find($id);

        return view('user.licences.invoice', compact('facture'));
    }

    public function destroy($id)
    {
        $demande = Demande::findOrFail($id);

        $demande->delete();
        return redirect()->back()->with('success', 'Demande supprimée avec succès.');
    }
    public function storeMcentres(Request $request)
    {
        $request->validate([
            'libelle' => 'required'
        ]);

        $centre = CentreMedical::create($request->all());

        return response()->json([
            'success' => 'Centre créée avec succès.',
            'centre' => $centre
        ]);
    }

    public function storeCentres(Request $request)
    {
        $request->validate([
            'libelle' => 'required'
        ]);

        $centre = CentreFormation::create($request->all());

        return response()->json([
            'success' => 'Centre créée avec succès.',
            'centre' => $centre
        ]);
    }


    // Éléments du dossier (licences antérieures, qualifications, visites…) : DossierDemandeController.
    public function getQualification($id)
    {
        $qualification = QualificationDemandeur::findOrFail($id);
        return response()->json($qualification);
    }


    public function imprimer(LicenceExpirationService $expirationService, CertificatMedicalService $certificatMedical, $id)
    {
        $demande = $this->demandeDuDemandeurConnecte($id);

        $demandeur = $demande->demandeur;
        $licence = $demande->licence;


        if ($demande->authentificationDisponible()) {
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
            // Collections et jointure souple, comme sur la licence (partial licences.partials.qualifications)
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




            return view('user.licences.authentification.print-v2', compact('qualification_ulm', 'qualification_atcs', 'qualification_amts', 'qualification_rpas', 'competence_demandeur', 'qualification_examinateur', 'qualification_instructeur', 'qualification_classe', 'qualification_ifr', 'qualification_types', 'demande', 'demandeur', 'licence', 'medical_certificat'));
        } else {
            return redirect()->back()->with('error', 'Licence n\' est pas encore valide.');
        }
    }

    /**
     * Unified function to update demande state
     */
    public function updateDemandeState(Request $request, $demandeId)
    {

        try {
            DB::beginTransaction();

            // Validation de base
            $validated = $request->validate([
                'action' => 'required|string|in:demandeur_cree_demande,dg_valider,dsv_valider,pel_valider,sl_valider,sm_valider,evaluateur_valider,' .
                    'dg_annoter,dsv_annoter,pel_annoter,evaluateur_annoter,dsv_dg_annoter,' .
                    'dg_rejeter,dsv_rejeter,dsv_dg_rejeter,' .
                    'dg_signer,dsv_signer,pel_dsv_signer,dsv_dg_signer,' .
                    'daf_demande_pay,daf_confirme_pay,compagnie_payer,demandeur_payer,' .
                    'agent_enroler,pel_valider_enrol,pel_licence_valider,agent_imprimer,' .
                    'evaluateur_valider_medical',
                'is_approved' => 'sometimes|boolean',
                'is_rejected' => 'sometimes|boolean',
                'motif' => 'required_if:action,dg_rejeter,dsv_rejeter,dsv_dg_rejeter|nullable|string',
                'evaluateur_id' => 'required_if:action,evaluateur_annoter|nullable|exists:users,id',
                'medical_evaluator_id' => 'required_if:action,evaluateur_valider_medical|nullable|exists:users,id',
            ]);


            // Récupération des données
            $demande = Demande::with(['demandeur.user', 'typeDemande', 'etatDemande'])->findOrFail($demandeId);
            $action = $validated['action'];

            // Récupération des acteurs (une seule fois)
            $dg = User::role('dg')
                ->whereHas('signature', fn($q) => $q->whereNotNull('signature'))
                ->latest()->first();

            $dsv = User::role('dsv')
                ->whereHas('signature', fn($q) => $q->whereNotNull('signature'))
                ->latest()->first();

            $pel = User::pelSignataire();

            $daf = User::role('daf')->latest()->first();
            $sma = User::role('sma')->latest()->first();
            $sla = User::role('sla')->latest()->first();

            // Traitement des actions
            switch ($action) {
                // Validation actions
                case 'demandeur_cree_demande':
                    $demande->resetAllValidations();
                    $demande->resetAllMotifs();
                    if ($demande->etatDemande) {
                        $demande->etatDemande->resetAllApprovalStates();
                    }
                    $demande->update([
                        'status' => 'En cours de traitement',
                        'mise_a_jour' => false,
                        'date' => now()->format('Y-m-d')
                    ]);

                    $demande->etatDemande->update(['demandeur_cree_demande' => true]);

                    if ($dg && !empty($dg->whatsapp)) {
                        $this->notificationService->sendApplicationActionRequired(
                            demandeNumber: $demande->code,
                            demandeType: $demande->typeDemande->nom_en . ' ' . $demande->typeDemande->nom_fr,
                            recipientRole: 'DG',
                            recipientPhone: $dg->whatsapp,
                            actionType: '',
                            applicantName: $demande->demandeur->np,
                        );
                    }
                    break;

                case 'dg_valider':
                case 'dsv_dg_valider':
                    if ($demande->etatDemande) {
                        $demande->etatDemande->update([
                            'dg_valider' => true,
                            'dsv_dg_valider' => Auth::user()->hasRole('dsv')
                        ]);
                    }

                    if ($dg && !empty($dg->whatsapp)) {
                        $this->dsvNotificationService->sendValidationConfirmation(
                            applicationNumber: $demande->code,
                            applicationType: $demande->typeDemande->nom_en . ' ' . $demande->typeDemande->nom_fr,
                            recipientPhone: $dg->whatsapp,
                            recipientRole: 'DG',
                            validatorRole: 'DSV',
                            applicantName: $demande->demandeur->np,
                            nextSteps: ['Validation requise de votre part']
                        );
                    }
                    break;

                case 'dsv_valider':
                    if ($demande->etatDemande) {
                        $demande->etatDemande->update(['dsv_valider' => true]);
                    }

                    if ($dg && !empty($dg->whatsapp)) {
                        $this->dsvNotificationService->sendValidationConfirmation(
                            applicationNumber: $demande->code,
                            applicationType: $demande->typeDemande->nom_en . ' ' . $demande->typeDemande->nom_fr,
                            recipientPhone: $dg->whatsapp,
                            recipientRole: 'DG',
                            validatorRole: 'DSV',
                            applicantName: $demande->demandeur->np,
                            nextSteps: ['Validation requise de votre part']
                        );
                    }
                    break;

                case 'pel_valider':
                    if ($demande->etatDemande) {
                        $demande->etatDemande->update(['pel_valider' => true]);
                    }

                    if ($dsv && !empty($dsv->whatsapp)) {
                        $this->dsvNotificationService->sendValidationConfirmation(
                            applicationNumber: $demande->code,
                            applicationType: $demande->typeDemande->nom_en . ' ' . $demande->typeDemande->nom_fr,
                            recipientPhone: $dsv->whatsapp,
                            recipientRole: 'DSV',
                            validatorRole: 'Chef service PEL',
                            applicantName: $demande->demandeur->np,
                            nextSteps: ['Validation requise de votre part']
                        );
                    }
                    break;

                case 'sl_valider':
                    if ($demande->etatDemande) {
                        $demande->etatDemande->update(['sl_valider' => true]);
                    }

                    if ($pel && !empty($pel->whatsapp)) {
                        $this->notificationService->sendValidationConfirmation(
                            applicationNumber: $demande->code,
                            applicationType: $demande->typeDemande->nom_en . ' ' . $demande->typeDemande->nom_fr,
                            recipientPhone: $pel->whatsapp,
                            recipientRole: 'Chef service PEL',
                            validatorRole: 'Service des licences aéronautiques',
                            applicantName: $demande->demandeur->np,
                            nextSteps: ['Validation requise de votre part']
                        );
                    }
                    break;

                case 'sm_valider':
                    if ($demande->etatDemande) {
                        $demande->etatDemande->update(['sm_valider' => true]);
                    }

                    if ($pel && !empty($pel->whatsapp)) {
                        $this->notificationService->sendValidationConfirmation(
                            applicationNumber: $demande->code,
                            applicationType: $demande->typeDemande->nom_en . ' ' . $demande->typeDemande->nom_fr,
                            recipientPhone: $pel->whatsapp,
                            recipientRole: 'Chef service PEL',
                            validatorRole: 'Service des licences aéronautiques',
                            applicantName: $demande->demandeur->np,
                            nextSteps: ['Validation requise de votre part']
                        );
                    }
                    break;


                // Annotation actions
                case 'dg_annoter':
                case 'dsv_dg_annoter':
                    if ($demande->etatDemande) {
                        $demande->etatDemande->update([
                            'dg_annoter' => true,
                            'dsv_dg_annoter' => Auth::user()->hasRole('dsv')
                        ]);
                    }

                    if ($dsv && !empty($dsv->whatsapp)) {
                        $this->dsvNotificationService->sendApplicationActionRequired(
                            demandeNumber: $demande->code,
                            demandeType: $demande->typeDemande->nom_en . ' ' . $demande->typeDemande->nom_fr,
                            recipientRole: 'DSV',
                            recipientPhone: $dsv->whatsapp,
                            actionType: 'annotation',
                            applicantName: $demande->demandeur->np,
                        );
                    }
                    break;

                case 'dsv_annoter':
                    if ($demande->etatDemande) {
                        $demande->etatDemande->update(['dsv_annoter' => true]);
                    }

                    if ($pel && !empty($pel->whatsapp)) {
                        $this->dsvNotificationService->sendApplicationActionRequired(
                            demandeNumber: $demande->code,
                            demandeType: $demande->typeDemande->nom_en . ' ' . $demande->typeDemande->nom_fr,
                            recipientRole: 'Chef Service PEL',
                            recipientPhone: $pel->whatsapp,
                            actionType: 'annotation',
                            applicantName: $demande->demandeur->np,
                        );
                    }
                    break;

                case 'pel_annoter':
                    if ($demande->etatDemande) {
                        $demande->etatDemande->update(['pel_annoter' => true]);
                    }

                    if ($sma && !empty($sma->whatsapp)) {
                        $this->dsvNotificationService->sendApplicationActionRequired(
                            demandeNumber: $demande->code,
                            demandeType: $demande->typeDemande->nom_en . ' ' . $demande->typeDemande->nom_fr,
                            recipientRole: 'SMA',
                            recipientPhone: $sma->whatsapp,
                            actionType: 'annotation',
                            applicantName: $demande->demandeur->np,
                        );
                    }
                    if ($sla && !empty($sla->whatsapp)) {
                        $this->dsvNotificationService->sendApplicationActionRequired(
                            demandeNumber: $demande->code,
                            demandeType: $demande->typeDemande->nom_en . ' ' . $demande->typeDemande->nom_fr,
                            recipientRole: 'SLA',
                            recipientPhone: $sla->whatsapp,
                            actionType: 'annotation',
                            applicantName: $demande->demandeur->np,
                        );
                    }
                    break;



                // Signature actions
                case 'dg_signer':
                case 'dsv_dg_signer':
                    if ($demande->etatDemande) {
                        $demande->etatDemande->update([
                            'dg_signer' => true,
                            'dsv_dg_signer' => Auth::user()->hasRole('dsv')
                        ]);
                    }

                    if ($dsv && !empty($dsv->whatsapp)) {
                        $this->dsvNotificationService->sendApplicationActionRequired(
                            demandeNumber: $demande->code,
                            demandeType: $demande->typeDemande->nom_en . ' ' . $demande->typeDemande->nom_fr,
                            recipientRole: 'DSV',
                            recipientPhone: $dsv->whatsapp,
                            actionType: 'signed',
                            applicantName: $demande->demandeur->np,
                        );
                    }
                    break;

                case 'dsv_signer':
                    if ($demande->etatDemande) {
                        $demande->etatDemande->update(['dsv_signer' => true]);
                    }

                    if ($pel && !empty($pel->whatsapp)) {
                        $this->dsvNotificationService->sendApplicationActionRequired(
                            demandeNumber: $demande->code,
                            demandeType: $demande->typeDemande->nom_en . ' ' . $demande->typeDemande->nom_fr,
                            recipientRole: 'Service PEL',
                            recipientPhone: $pel->whatsapp,
                            actionType: 'signed',
                            applicantName: $demande->demandeur->np,
                        );
                    }
                    break;

                case 'pel_dsv_signer':
                    if ($demande->etatDemande) {
                        $demande->etatDemande->update(['pel_dsv_signer' => Auth::user()->hasRole('admin')]);
                    }

                    if ($dsv && !empty($dsv->whatsapp)) {
                        $this->dsvNotificationService->sendApplicationActionRequired(
                            demandeNumber: $demande->code,
                            demandeType: $demande->typeDemande->nom_en . ' ' . $demande->typeDemande->nom_fr,
                            recipientRole: 'DSV',
                            recipientPhone: $dsv->whatsapp,
                            actionType: 'signed',
                            applicantName: $demande->demandeur->np,
                        );
                    }
                    break;

                case 'daf_confirme_pay':
                    $paiement = $demande->paiement;
                    $p = $paiement->update(
                        [
                            'statut' => 'Payé'
                        ]
                    );
                    if ($demande->etatDemande) {
                        $demande->etatDemande->update(['daf_confirme_pay' => true]);
                    }
                    if (!empty($demande->demandeur->user->whatsapp)) {
                        $response = $this->notificationService->confirmToPayer(
                            invoiceNumber: $paiement->reference,
                            applicationNumber: $demande->code,
                            applicationType: $demande->typeDemande->nom_en . ' ' . $demande->typeDemande->nom_fr,
                            recipientPhone: $demande->demandeur->user->whatsapp,
                            recipientName: 'Demandeur',
                            amount: $paiement->montant,
                            paymentDate: $paiement->date_paiement
                        );
                    }
                    if (!empty($dg->whatsapp) && !empty($dsv->whatsapp)) {
                        if (in_array($demande->typeDemande->id, array(1, 3, 7))) {
                            # code...
                            $this->notificationService->sendApplicationActionRequired(
                                demandeNumber: $demande->code,
                                demandeType: $demande->typeDemande->nom_en . ' ' . $demande->typeDemande->nom_fr,
                                recipientRole: 'DG',
                                recipientPhone: $dg->whatsapp,
                                actionType: 'signature',
                                applicantName: $demande->demandeur->np,
                            );
                        } else {
                            # code...
                            $this->notificationService->sendApplicationActionRequired(
                                demandeNumber: $demande->code,
                                demandeType: $demande->typeDemande->nom_en . ' ' . $demande->typeDemande->nom_fr,
                                recipientRole: 'DSV',
                                recipientPhone: $dsv->whatsapp,
                                actionType: 'signature',
                                applicantName: $demande->demandeur->np,
                            );
                        }
                    }
                    break;

                case 'compagnie_payer':
                    if ($daf && !empty($daf->whatsapp)) {
                        $this->dsvNotificationService->sendApplicationActionRequired(
                            demandeNumber: $demande->code,
                            demandeType: $demande->typeDemande->nom_en . ' ' . $demande->typeDemande->nom_fr,
                            recipientRole: 'DAF',
                            recipientPhone: $daf->whatsapp,
                            actionType: 'payed',
                            applicantName: $demande->demandeur->np,
                        );
                    }
                    if ($demande->etatDemande) {
                        $demande->etatDemande->update(['compagnie_payer' => true]);
                    }
                    break;

                case 'demandeur_payer':
                    if ($daf && !empty($daf->whatsapp)) {
                        $this->dsvNotificationService->sendApplicationActionRequired(
                            demandeNumber: $demande->code,
                            demandeType: $demande->typeDemande->nom_en . ' ' . $demande->typeDemande->nom_fr,
                            recipientRole: 'DAF',
                            recipientPhone: $daf->whatsapp,
                            actionType: 'payed',
                            applicantName: $demande->demandeur->np,
                        );
                    }
                    if ($demande->etatDemande) {
                        $demande->etatDemande->update(['demandeur_payer' => true]);
                    }
                    break;

                // Enrolment and finalization actions
                case 'agent_enroler':
                    if ($demande->etatDemande) {
                        $demande->etatDemande->update(['agent_enroler' => true]);
                    }
                    break;

                case 'pel_valider_enrol':
                    if ($demande->etatDemande) {
                        $demande->etatDemande->update(['pel_valider_enrol' => true]);
                    }
                    break;

                case 'pel_licence_valider':
                    if ($demande->etatDemande) {
                        $demande->etatDemande->update(['pel_licence_valider' => true]);
                    }
                    break;

                case 'agent_imprimer':
                    if ($demande->etatDemande) {
                        $demande->etatDemande->update(['agent_imprimer' => true]);
                    }
                    break;

                default:
                    throw new \Exception("Action non reconnue: {$action}");
            }

            // Mise à jour de l'état via EtatDemande
            /*if ($demande->etatDemande) {
                
                EtatDemande::updateState(
                    $demandeId,
                    $action,
                    auth()->id(),
                    $validated['is_approved'] ?? false,
                    $validated['is_rejected'] ?? false
                );
            }
*/
            // Log activity

            Activity::log($action, $demande->id);

            DB::commit();

            return redirect()->back()->with('success', 'État mis à jour avec succès');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Erreur updateDemandeState: ' . $e->getMessage(), [
                'action' => $request->input('action'),
                'demande_id' => $demandeId,
                'trace' => $e->getTraceAsString()
            ]);
            return redirect()->back()->with('error', 'Erreur: ' . $e->getMessage());
        }
    }
}
