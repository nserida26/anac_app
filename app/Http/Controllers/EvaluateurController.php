<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Demande;
use Illuminate\Http\Request;
use App\Models\ExamenMedical;
use App\Models\MedicalExamination;
use App\Models\EtatDemande;
use App\Models\Evaluateur;
use App\Models\Licence;
use App\Models\User;
use App\Services\LicenseApplicationNotificationService;
use App\Services\RapportMedicalService;
use App\Services\RapportsTransmisService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class EvaluateurController extends Controller
{
    /** Tables dont l'évaluateur peut valider une ligne via valider(). */
    private const TABLES_VALIDABLES = ['medical_examinations', 'examens_medicaux'];

    protected $notificationService;

    public function __construct(LicenseApplicationNotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /** Tailles de page autorisées pour le tableau confidentiel. */
    private const PAR_PAGE = [10, 15, 25, 50];

    /**
     * Tableau de bord de l'espace évaluateur : uniquement les états (visites annotées,
     * rapports à traiter et traités). Le tableau confidentiel est sur sa propre page
     * (rapports()), accessible depuis ces états.
     */
    public function index()
    {
        // Visites imputées encore à traiter (détail : page « Visites imputées »).
        $visitesATraiter = Demande::imputeeA(Auth::user())
            ->whereDoesntHave('etatDemande', fn ($q) => $q->where('evaluateur_valider', true))
            ->count();

        // Badges des onglets du tableau confidentiel : totaux globaux.
        $totalATraiter = ExamenMedical::transmis()->where('valider_evaluateur', false)->count();
        $totalTraites = ExamenMedical::transmis()->where('valider_evaluateur', true)->count();

        // Indicateurs de retard et de production du mois.
        $service = app(RapportsTransmisService::class);
        $rapportsEnRetard = $service->compterEnRetard();
        $rapportsTraitesMois = $service->compterValidesCeMois();

        $alertes = [];
        if ($rapportsEnRetard > 0) {
            $alertes[] = [
                'texte' => trans_choice('trans.alerte_rapports_retard', $rapportsEnRetard, ['nombre' => $rapportsEnRetard]),
                'route' => 'evaluateur.rapports.index',
                'parametres' => ['onglet' => 'a_traiter', 'retard' => 1],
            ];
        }

        return view('evaluateur.index', compact(
            'visitesATraiter',
            'totalATraiter',
            'totalTraites',
            'rapportsEnRetard',
            'rapportsTraitesMois',
            'alertes'
        ));
    }

    /**
     * Tableau confidentiel des rapports médicaux transmis.
     *
     * Les rapports sont paginés côté serveur par onglet (« à traiter » / « traités »)
     * et filtrables en base (recherche, avis, source, période de visite) : la
     * recherche reste active à travers la pagination.
     */
    public function rapports(Request $request)
    {
        $onglet = $request->input('onglet') === 'traites' ? 'traites' : 'a_traiter';
        $recherche = trim((string) $request->input('search'));
        $licence = trim((string) $request->input('licence'));
        $validite = filter_var($request->input('validite'), FILTER_VALIDATE_INT) ?: null;
        $employeur = trim((string) $request->input('employeur'));
        $perPageOptions = self::PAR_PAGE;
        $perPage = in_array((int) $request->input('per_page'), $perPageOptions, true)
            ? (int) $request->input('per_page')
            : 15;

        // Badges d'onglets : totaux globaux, indépendants des filtres.
        $totalATraiter = ExamenMedical::transmis()->where('valider_evaluateur', false)->count();
        $totalTraites = ExamenMedical::transmis()->where('valider_evaluateur', true)->count();

        // Types de licence proposés dans la modale de filtres (données réelles, liste courte).
        $licenceOptions = Licence::query()->distinct()->orderBy('type_licence')->pluck('type_licence');

        // Pagination nommée par onglet : les deux listes cohabitent sur la même URL.
        $rapports = $this->requeteExamens($request, $onglet === 'traites')
            ->paginate($perPage, ['*'], 'page_' . $onglet)
            ->withQueryString();

        $activeFilterCount = collect([
            // L'onglet est un filtre : seul « traités » s'écarte du défaut « à traiter ».
            $onglet === 'traites' ? $onglet : null,
            $recherche !== '' ? $recherche : null,
            $licence !== '' ? $licence : null,
            $validite,
            $employeur !== '' ? $employeur : null,
            $request->input('avis'),
            $request->input('source'),
            $request->input('du'),
            $request->input('au'),
            $request->boolean('retard') ? 'retard' : null,
        ])->filter(fn ($valeur) => ! is_null($valeur) && $valeur !== '')->count();

        return view('evaluateur.rapports.index', compact(
            'rapports',
            'onglet',
            'totalATraiter',
            'totalTraites',
            'recherche',
            'licence',
            'validite',
            'employeur',
            'licenceOptions',
            'activeFilterCount',
            'perPage',
            'perPageOptions'
        ));
    }

    /**
     * Rapports médicaux transmis, filtrés pour un onglet du tableau confidentiel.
     *
     * @param  bool $traites Vrai pour l'onglet « traités », faux pour « à traiter ».
     * @return \Illuminate\Database\Eloquent\Builder
     */
    private function requeteExamens(Request $request, bool $traites)
    {
        $recherche = trim((string) $request->input('search'));
        $licence = trim((string) $request->input('licence'));
        $validite = filter_var($request->input('validite'), FILTER_VALIDATE_INT) ?: null;
        $employeur = trim((string) $request->input('employeur'));
        $avis = (string) $request->input('avis');
        $source = (string) $request->input('source');
        $du = $this->dateFiltre($request->input('du'));
        $au = $this->dateFiltre($request->input('au'));

        return ExamenMedical::transmis()
            ->where('valider_evaluateur', $traites)
            // Rapports sans avis depuis plus de DELAI_AVIS_JOURS (onglet « à traiter »).
            ->when($request->boolean('retard'), fn ($q) => $q->whereDate(
                'date_examen',
                '<',
                today()->subDays(RapportsTransmisService::DELAI_AVIS_JOURS)->toDateString()
            ))
            ->with(['demandeur.user', 'demandeur.licences', 'demandeur.compagnie', 'examinateur', 'centreMedical'])
            ->when(mb_strlen($recherche) >= 2, function ($q) use ($recherche) {
                // Recherche unique : nom, n° de licence, employeur (opérateur ou employeur déclaré),
                // source (centre médical, examinateur, ou mot-clé CEMPA / MEA).
                $mot = mb_strtolower($recherche);

                $q->where(function ($w) use ($recherche, $mot) {
                    $w->whereHas('demandeur', fn ($d) => $d->where(fn ($x) => $x
                        ->where('np', 'LIKE', "%{$recherche}%")
                        ->orWhereHas('licences', fn ($l) => $l->where('numero_licence', 'LIKE', "%{$recherche}%"))
                        ->orWhereHas('compagnie', fn ($c) => $c->where('nom_entreprise', 'LIKE', "%{$recherche}%"))
                        ->orWhereHas('employeursDeclares', fn ($e) => $e->where('employeur', 'LIKE', "%{$recherche}%"))))
                        ->orWhereHas('centreMedical', fn ($c) => $c->where('libelle', 'LIKE', "%{$recherche}%"))
                        ->orWhereHas('examinateur', fn ($e) => $e->where(fn ($x) => $x
                            ->where('np', 'LIKE', "%{$recherche}%")
                            ->orWhere('nom', 'LIKE', "%{$recherche}%")
                            ->orWhere('prenom', 'LIKE', "%{$recherche}%")));

                    // Saisie exacte du libellé de la source : « CEMPA » ou « MEA ».
                    if ($mot === 'cempa') {
                        $w->orWhereNotNull('centre_medical_id');
                    }
                    if ($mot === 'mea') {
                        $w->orWhereNull('centre_medical_id');
                    }
                });
            })
            ->when($licence !== '', fn ($q) => $q->whereHas('demandeur.licences', fn ($l) => $l->where('type_licence', $licence)))
            ->when($validite !== null, fn ($q) => $q->where('validite', $validite))
            // L'employeur est calculé (opérateur rattaché ou dernier employeur déclaré) :
            // on filtre sur les deux sources, comme l'accesseur Demandeur::employeur.
            ->when($employeur !== '', fn ($q) => $q->whereHas('demandeur', fn ($d) => $d->where(fn ($w) => $w
                ->whereHas('compagnie', fn ($c) => $c->where('nom_entreprise', 'LIKE', "%{$employeur}%"))
                ->orWhereHas('employeursDeclares', fn ($e) => $e->where('employeur', 'LIKE', "%{$employeur}%")))))
            ->when($avis === 'aucun', fn ($q) => $q->whereNull('avis_evaluateur'))
            ->when(in_array($avis, ExamenMedical::AVIS, true), fn ($q) => $q->where('avis_evaluateur', $avis))
            ->when($source === 'cempa', fn ($q) => $q->whereNotNull('centre_medical_id'))
            ->when($source === 'mea', fn ($q) => $q->whereNull('centre_medical_id'))
            ->when($du !== null, fn ($q) => $q->whereDate('date_examen', '>=', $du))
            ->when($au !== null, fn ($q) => $q->whereDate('date_examen', '<=', $au))
            ->latest();
    }

    /**
     * Date de filtre valide au format Y-m-d, sinon null (paramètre d'URL ignoré).
     *
     * @param  mixed $valeur Valeur brute du paramètre.
     */
    private function dateFiltre($valeur): ?string
    {
        if (! is_string($valeur) || $valeur === '') {
            return null;
        }

        $date = \DateTime::createFromFormat('Y-m-d', $valeur);

        return $date !== false && $date->format('Y-m-d') === $valeur ? $valeur : null;
    }

    /** Avis et observations saisis directement dans le tableau confidentiel. */
    public function enregistrerAvis(Request $request, ExamenMedical $examen)
    {
        if ($refus = $this->refusSiNonEvaluable($examen)) {
            return $refus;
        }
        $request->validate($this->reglesAvis());

        $this->appliquerAvis($examen, [
            'avis_evaluateur' => $request->avis_evaluateur,
            'observations_evaluateur' => $request->observations_evaluateur,
            // Validité inchangée tant que l'évaluateur ne la réduit pas (formulaire complet).
            // La colonne vaut 0 par défaut (et non NULL) : 0 signifie « pas encore fixée ».
            'validite_evaluateur' => $examen->validite_evaluateur ?: $examen->validite,
        ]);

        return redirect()->route('evaluateur.rapports.index')->with('success', __('trans.avis_enregistre'));
    }

    // Afficher un examen
    public function show(ExamenMedical $examen)
    {
        $this->authorize('view', $examen);

        return view('evaluateur.show', compact('examen'));
    }

    /**
     * Avis de l'évaluateur (modale de la liste des rapports) : valider, émettre une
     * réserve ou une suggestion, et éventuellement réduire la validité (jamais l'augmenter).
     */
    public function update(Request $request, ExamenMedical $examen, RapportMedicalService $rapports)
    {
        if ($refus = $this->refusSiNonEvaluable($examen)) {
            return $refus;
        }

        $request->validate($this->reglesAvis() + [
            'validite_evaluateur' => 'required|integer|min:1|max:' . (int) $examen->validite,
            'rapport_evaluateur' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        // Sans nouveau fichier, on garde le rapport déjà déposé.
        $rapportPath = $examen->rapport_evaluateur;
        if ($request->hasFile('rapport_evaluateur')) {
            $rapportPath = $rapports->stocker($request->file('rapport_evaluateur'), 'evaluateur');
        }

        $this->appliquerAvis($examen, [
            'avis_evaluateur' => $request->avis_evaluateur,
            'observations_evaluateur' => $request->observations_evaluateur,
            'validite_evaluateur' => $request->validite_evaluateur,
            'rapport_evaluateur' => $rapportPath,
        ]);

        return redirect()->route('evaluateur.rapports.index')->with('success', 'Examen médical mis à jour.');
    }

    /** Règles communes de l'avis : observations obligatoires en cas de réserve ou de suggestion. */
    private function reglesAvis(): array
    {
        return [
            'avis_evaluateur' => 'required|in:' . implode(',', ExamenMedical::AVIS),
            'observations_evaluateur' => 'required_unless:avis_evaluateur,valide|nullable|string|max:5000',
        ];
    }

    /**
     * Enregistre l'avis au nom de l'évaluateur connecté. Sa fiche évaluateur est créée
     * au besoin : un compte sans fiche ne pouvait plus valider (page d'erreur 403).
     */
    private function appliquerAvis(ExamenMedical $examen, array $donnees): void
    {
        $evaluateur = Evaluateur::pourCompte(Auth::user());

        $examen->update($donnees + ['evaluateur_id' => $evaluateur->id]);
    }

    /**
     * Null si l'évaluateur peut agir sur ce rapport. Un rapport déjà traité (double clic,
     * onglet resté ouvert) renvoie un message au lieu d'une page d'erreur ; un rapport
     * qu'il ne peut pas voir (non transmis) reste refusé.
     */
    private function refusSiNonEvaluable(ExamenMedical $examen)
    {
        if (Gate::allows('evaluer', $examen)) {
            return null;
        }
        abort_unless(Gate::allows('view', $examen), 403);

        return redirect()->route('evaluateur.rapports.index')->with('error', __('trans.rapport_deja_traite'));
    }



    public function valider($table, $id)
    {
        // Seules ces tables peuvent être validées par un évaluateur (le nom vient de l'URL).
        abort_unless(in_array($table, self::TABLES_VALIDABLES, true), 404);
        abort_unless(DB::table($table)->where('id', $id)->exists(), 404);

        // Une visite médicale ne peut être validée que par l'évaluateur affecté à la demande.
        if ($table === 'medical_examinations') {
            $evaluateurId = DB::table('medical_examinations')
                ->join('demandes', 'demandes.id', 'medical_examinations.demande_id')
                ->where('medical_examinations.id', $id)
                ->value('demandes.evaluateur_id');
            abort_unless((int) $evaluateurId === (int) Auth::id(), 403);
        }

        // Un rapport médical ne se valide qu'une fois l'avis de l'évaluateur donné.
        if ($table === 'examens_medicaux') {
            $examen = ExamenMedical::findOrFail($id);
            if ($refus = $this->refusSiNonEvaluable($examen)) {
                return $refus;
            }
            if (!$examen->avis_evaluateur) {
                return redirect()->back()->with('error', __('trans.avis_evaluateur_requis'));
            }
        }

        // Mettez à jour la valeur du booléen 'valider_evaluateur' à 1
        DB::table($table)->where('id', $id)->update(['valider_evaluateur' => 1]);
        if ($table  !== 'examens_medicaux') {
            # code...
            $demande_id = DB::table($table)
                ->where('id', $id)
                ->value('demande_id');
            if (!$demande_id) {
                throw new \Exception("Could not find demande_id for the record");
            }

            $demande = Demande::find($demande_id);
            $etat  = $demande->etatDemande->update([
                'evaluateur_valider' => 1
            ]);
            $sma = User::role('sma')->latest()->first();
            $pel = User::pelSignataire();
            $activity = Activity::log('evaluateur_valider',$demande->id);
            if ($sma && !empty($sma->whatsapp)) {
                        $this->notificationService->sendValidationConfirmation(
                            applicationNumber: $demande->code,
                            applicationType: $demande->typeDemande->nom_en . ' ' . $demande->typeDemande->nom_fr,
                            recipientPhone: $sma->whatsapp,
                            recipientRole: 'SMA',
                            validatorRole: 'SMA',
                            applicantName: $demande->demandeur->np,
                            nextSteps: ['Validation requise de votre part']
                        );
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
        }


        return redirect()->back()->with('success', 'Information validée avec succès.');
    }
}
