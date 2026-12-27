<?php

namespace App\Http\Controllers;

use App\Services\CertificatMedicalService;
use App\Services\DemandeLicenceFilters;
use App\Services\EtapesDemandeLicenceService;
use App\Services\ImpressionValidationService;
use App\Services\LicenceExpirationService;
use App\Services\ModificationDemandeService;
use App\Services\TypesLicenceAutorisesService;
use App\Services\FormulaireDemandeService;
use App\Http\Requests\UpdateTypeDemandeRequest;
use App\Http\Requests\UpdateTypeLicenceRequest;
use App\Models\Activity;
use App\Models\CentreFormation;
use App\Models\CentreMedical;
use App\Models\Demande;
use App\Models\Demandeur;
use App\Models\EtatDemande;

use App\Models\Qualification;
use App\Models\User;
use App\Models\QualificationDemandeur;
use App\Models\Facture;
use App\Models\Paiement;
use App\Models\TypeDemande;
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

    /** Formulaire de dépôt de la quittance, pour le demandeur concerné. */
    public function pay($id)
    {
        $paiement = Paiement::findOrFail($id);
        $this->demandeDuDemandeurConnecte($paiement->demande_id);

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

    /** Un demandeur n'accède qu'à ses propres demandes (DemandePolicy::consulter). */
    private function demandeDuDemandeurConnecte($id): Demande
    {
        $demande = Demande::findOrFail($id);
        $this->authorize('consulter', $demande);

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

    /**
     * Enregistre la quittance d'un paiement en attente, déposée par le demandeur.
     *
     * @param  Request  $request
     * @param  Paiement  $paiement
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, Paiement $paiement)
    {
        $this->demandeDuDemandeurConnecte($paiement->demande_id);

        // Un double envoi ne doit ni remplacer la quittance ni revenir sur la confirmation de la DAF.
        if ($paiement->estRegle()) {
            return redirect()->route('user.licences.index')->with('error', __('trans.paiement_deja_regle'));
        }

        $request->validate([
            'quittance' => 'required|file|mimes:pdf',
            'date_paiement' => 'required|date'
        ]);

        $demande = $paiement->demande;
        $enregistre = DB::transaction(function () use ($request, $paiement, $demande) {
            // Verrou : la compagnie du demandeur peut régler ce paiement au même moment.
            if (Paiement::lockForUpdate()->findOrFail($paiement->id)->estRegle()) {
                return false;
            }

            $paiement->update([
                'quittance' => $request->file('quittance')->store('paiements', 'public'),
                'date_paiement' => $request->date_paiement,
                'statut' => 'Réglée'
            ]);
            $demande->etatDemande->update(['demandeur_payer' => true]);
            Activity::log('demandeur_payer', $demande->id);

            return true;
        });

        if (!$enregistre) {
            return redirect()->route('user.licences.index')->with('error', __('trans.paiement_deja_regle'));
        }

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

    /** Validation de licence imprimable, pour le demandeur concerné : même document que le PEL. */
    public function getLicenceValidation(ImpressionValidationService $impression, ValidationLicence $validation)
    {
        $this->demandeDuDemandeurConnecte($validation->demande_id);

        return view('admin.licences.print', $impression->donnees($validation));
    }

    /** Facture d'une demande, pour le demandeur concerné. */
    public function invoice($id)
    {
        $facture = Facture::findOrFail($id);
        $this->demandeDuDemandeurConnecte($facture->demande_id);

        return view('user.licences.invoice', compact('facture'));
    }

    /** Supprime une demande non soumise du demandeur connecté (DemandePolicy::supprimer). */
    public function destroy($id)
    {
        $demande = Demande::findOrFail($id);
        $this->authorize('supprimer', $demande);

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
    /**
     * Qualification à pré-remplir dans le formulaire de modification : réservée à qui peut
     * la modifier (DemandePolicy::modifierElement), demandeur ou PEL.
     */
    public function getQualification(\App\Services\DossierDemandeService $dossier, $id)
    {
        $qualification = $dossier->trouver('qualifications', $id);
        $this->authorize('modifierElement', [Demande::findOrFail($qualification->demande_id), $qualification]);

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
            // Pas de back() : sans page précédente, l'impression se redirigerait vers elle-même.
            return redirect()->route('user.licences.index')->with('error', __('trans.licence_pas_encore_valide'));
        }
    }

    /**
     * Fait avancer une demande de licence d'une étape.
     *
     * @param  Request  $request  « action » : étape demandée
     * @param  EtapesDemandeLicenceService  $etapes
     * @param  int|string  $demandeId
     * @return \Illuminate\Http\RedirectResponse  Étape déjà faite ou prématurée : message, sans modification
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException  Étape inconnue ou réservée à un autre rôle
     */
    public function updateDemandeState(Request $request, EtapesDemandeLicenceService $etapes, $demandeId)
    {
        $demande = Demande::with(['demandeur.user', 'typeDemande'])->findOrFail($demandeId);
        $action = $request->input('action');

        // Hors du try : un refus doit rester une réponse 403, pas un message d'erreur.
        $this->authorize('changerEtat', [$demande, $action]);

        try {
            DB::beginTransaction();

            // État relu et verrouillé : de deux envois simultanés, un seul franchit l'étape.
            $demande->setRelation('etatDemande', $demande->etatDemande()->lockForUpdate()->first());
            if (!$etapes->disponible(Auth::user(), $demande, $action)) {
                DB::rollBack();

                return $action === EtapesDemandeLicenceService::ENVOI
                    ? redirect()->route('user.licences.index')->with('success', __('trans.demande_deja_envoyee'))
                    : redirect()->back()->with('error', __('trans.etape_indisponible'));
            }

            // Récupération des acteurs (une seule fois)
            $dg = User::role('dg')
                ->whereHas('signature', fn($q) => $q->whereNotNull('signature'))
                ->latest()->first();

            $dsv = User::role('dsv')
                ->whereHas('signature', fn($q) => $q->whereNotNull('signature'))
                ->latest()->first();

            $pel = User::pelSignataire();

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

                default:
                    throw new \Exception("Action non reconnue: {$action}");
            }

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
