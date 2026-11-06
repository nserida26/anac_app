<?php

namespace App\Http\Controllers;

use App\Mail\SendFlightAuthorization;

use App\Models\Activity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use App\Models\Vol;
use App\Models\EquipeVol;
use App\Models\FretVol;
use App\Models\ReceivingParty;
use App\Models\AssistanceEscalePea;
use App\Models\Mdn;
use App\Models\DocumentAutorisation;
use App\Models\Itineraire;
use App\Models\TypeDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use App\Models\Aeroport;
use App\Models\Autorisation;
use App\Models\Compagnie;
use App\Models\DemandeAutorisation;
use App\Models\EtatDemandeAutorisation;
use App\Models\PersonneDeces;

use App\Models\PaiementAutorisation;
use App\Models\Pays;
use App\Models\Proprietaire;

use App\Models\TypeAvion;
use App\Models\TypeDemandeAutorisation;
use App\Models\TypeDocumentAutorisation;
use App\Models\TypeVol;
use App\Models\User;
use App\Services\DtaApplicationNotificationService;
use App\Services\DtaAutorisationNotificationService;
use App\Services\DirectionNotificationService;


use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class DemandeAutorisationController extends Controller
{
    /** Options de pagination proposées dans l'espace demandeur (liste blanche). */
    private const PER_PAGE_OPTIONS = [10, 25, 50, 100];

    /** Nombre de lignes affichées par défaut. */
    private const PER_PAGE_DEFAULT = 25;

    /** Statuts du workflow proposés dans le filtre (ordre d'affichage). */
    private const WORKFLOW_STATUSES = [
        'draft', 'submitted', 'under_review', 'service_approved',
        'paid', 'payment_confirmed', 'issued', 'rejected',
    ];

    /**
     * Précédence réelle du badge de statut : elle suit
     * DemandeAutorisation::getEtatWorkflowAttribute() avec `issued` en tête
     * (la vue affiche « Autorisation délivrée » dès qu'une autorisation existe).
     * Sert à exclure les statuts plus avancés pour que le filtre corresponde
     * exactement au badge affiché.
     */
    private const STATUS_PRECEDENCE = [
        'issued', 'rejected', 'payment_confirmed', 'paid',
        'service_approved', 'under_review', 'submitted',
    ];

    /** Statuts de paiement proposés dans le filtre de la page Factures. */
    private const PAYMENT_STATUSES = ['on_hold', 'invoice_paid', 'confirmed'];

    protected $dta;


    public function __construct(DtaAutorisationNotificationService $dta)
    {
        $this->dta = $dta;
    }
    /**
     * Tableau de bord des demandes d'AUTORISATIONS de l'utilisateur connecté,
     * paginé et filtrable côté serveur.
     * (Les demandes de LICENCES ont leur propre page : user.licences.index)
     *
     * @param  Request $request
     * @return \Illuminate\View\View
     */
    public function indexUser(Request $request)
    {
        $user = Auth::user();
        $search = trim((string) $request->query('q', ''));

        // Relations préchargées : la vue et ses partials (modal « erreurs »,
        // timeline, bouton d'impression) n'exécutent plus de requête par ligne.
        // Les compteurs servent à n'afficher le bouton d'envoi que si vols,
        // avions et documents sont renseignés.
        $query = $user->demandeAutorisations()
            ->getQuery()
            ->with([
                'etatDemande', 'type', 'typeVol', 'compagnie', 'autorisationDelivree',
                'avions', 'vols', 'equipe', 'fret', 'personnes', 'mdns',
                'receivingParties', 'documents',
            ])
            ->withCount(['documents', 'vols', 'avions']);

        $this->applySearch($query, $search, ['code'], [
            'compagnie' => 'nom_entreprise',
            'type' => 'libelle',
        ]);

        // Filtres avancés (modal « Filtrer ») : appliqués en base, ils se
        // combinent avec la recherche libre et restent actifs dans la pagination.
        $filters = $this->resolveFilters($request, self::WORKFLOW_STATUSES);

        $this->applyDemandeFilters($query, $filters);

        $demandeAutorisations = $this->paginateQuery($query, $request);

        // Champs formatés utilisés par le modal de détails (page courante uniquement).
        $demandeAutorisations->getCollection()->transform(function ($demande) {
            $demande->created_at_formatted = $demande->created_at
                ? date('d-m-Y', strtotime($demande->created_at))
                : 'N/A';

            $demande->date_soumission_formatted = $demande->date_soumission
                ? date('d-m-Y', strtotime($demande->date_soumission))
                : 'N/A';

            return $demande;
        });

        return view('user.autorisations.index', array_merge([
            'demandeAutorisations' => $demandeAutorisations,
            'compagnies' => Compagnie::all(),
            'activeFilterCount' => $this->countActiveFilters($filters),
        ], $this->filterFormData(self::WORKFLOW_STATUSES, 'trans.workflow_status_')));
    }

    /**
     * Affiche la page « Factures » du compte autorisation, paginée et filtrable.
     *
     * La page regroupe les autorisations de paiement du demandeur connecté,
     * auparavant affichées sur la liste des demandes.
     *
     * @param  Request $request
     * @return \Illuminate\View\View
     */
    public function factures(Request $request)
    {
        $search = trim((string) $request->query('q', ''));

        $query = Auth::user()->paiements()
            ->getQuery()
            ->with(['demande.type', 'demande.typeVol']);

        $this->applySearch($query, $search, ['reference'], ['demande' => 'code']);

        // Filtres avancés : le statut et la période portent sur le paiement
        // (colonnes réellement affichées), le type et le type de vol sur la
        // demande liée.
        $filters = $this->resolveFilters($request, self::PAYMENT_STATUSES);

        if ($filters['typeIds'] !== [] || $filters['flightTypeIds'] !== []) {
            $query->whereHas('demande', fn ($demandeQuery) => $this->applyDemandeFilters($demandeQuery, [
                'typeIds' => $filters['typeIds'],
                'flightTypeIds' => $filters['flightTypeIds'],
            ]));
        }

        $this->applyPaymentFilters($query, $filters);

        $paiementAutorisations = $this->paginateQuery($query, $request);

        return view('user.autorisations.factures', array_merge([
            'paiementAutorisations' => $paiementAutorisations,
            'activeFilterCount' => $this->countActiveFilters($filters),
        ], $this->filterFormData(self::PAYMENT_STATUSES, 'trans.payment_status_')));
    }

    /**
     * Résout le nombre de lignes par page à partir de la requête.
     *
     * Toute valeur absente ou hors liste blanche retombe sur la valeur par défaut.
     *
     * @param  Request $request
     * @return int
     */
    private function resolvePerPage(Request $request): int
    {
        $perPage = (int) $request->query('per_page', self::PER_PAGE_DEFAULT);

        return in_array($perPage, self::PER_PAGE_OPTIONS, true)
            ? $perPage
            : self::PER_PAGE_DEFAULT;
    }

    /**
     * Échappe les caractères spéciaux d'un motif LIKE (\, % et _) afin qu'ils
     * soient recherchés littéralement.
     *
     * @param  string $term
     * @return string
     */
    private function escapeLike(string $term): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
    }

    /**
     * Extrait et normalise l'ensemble des filtres avancés de la requête.
     *
     * Un seul passage par requête : les deux listes (demandes et factures)
     * partagent la même lecture des paramètres type/vol/status/from/to.
     *
     * @param  Request            $request
     * @param  array<int, string> $allowedStatuses Statuts acceptés (liste blanche).
     * @return array{typeIds: array<int, int>, flightTypeIds: array<int, int>, statuses: array<int, string>, dateFrom: string|null, dateTo: string|null}
     */
    private function resolveFilters(Request $request, array $allowedStatuses): array
    {
        [$dateFrom, $dateTo] = $this->normalizeDateRange(
            $this->resolveDate($request->query('from')),
            $this->resolveDate($request->query('to'))
        );

        return [
            'typeIds' => $this->resolveIdList($request->query('type', [])),
            'flightTypeIds' => $this->resolveIdList($request->query('vol', [])),
            'statuses' => $this->resolveStatusList($request->query('status', []), $allowedStatuses),
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ];
    }

    /**
     * Applique une recherche libre sur des colonnes locales et des relations.
     *
     * Les conditions sont regroupées entre parenthèses pour ne pas être
     * court-circuitées par les autres filtres de la requête.
     *
     * @param  Builder                $query
     * @param  string                 $search    Terme saisi (déjà trimé).
     * @param  array<int, string>     $columns   Colonnes locales recherchées.
     * @param  array<string, string>  $relations Relations recherchées (relation => colonne).
     * @return void
     */
    private function applySearch(Builder $query, string $search, array $columns, array $relations = []): void
    {
        if ($search === '') {
            return;
        }

        $like = '%' . $this->escapeLike($search) . '%';

        $query->where(function ($subQuery) use ($like, $columns, $relations) {
            foreach ($columns as $column) {
                $subQuery->orWhere($column, 'like', $like);
            }

            foreach ($relations as $relation => $column) {
                $subQuery->orWhereHas($relation, fn ($relatedQuery) => $relatedQuery->where($column, 'like', $like));
            }
        });
    }

    /**
     * Pagine une requête de liste, du plus récent au plus ancien, en conservant
     * les paramètres de l'URL dans les liens de pagination.
     *
     * @param  Builder $query
     * @param  Request $request
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    private function paginateQuery(Builder $query, Request $request)
    {
        return $query->orderByDesc('created_at')
            ->paginate($this->resolvePerPage($request))
            ->withQueryString();
    }

    /**
     * Données communes aux vues de liste : référentiels des filtres et
     * options de pagination.
     *
     * @param  array<int, string> $statuses    Statuts proposés dans le filtre.
     * @param  string             $transPrefix Préfixe de traduction des libellés.
     * @return array<string, mixed>
     */
    private function filterFormData(array $statuses, string $transPrefix): array
    {
        return [
            'type_vols' => TypeVol::all(),
            'type_demande_autorisations' => TypeDemandeAutorisation::all(),
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'perPageDefault' => self::PER_PAGE_DEFAULT,
            'filterStatuses' => array_map(fn ($status) => [
                'value' => $status,
                'label' => __($transPrefix . $status),
            ], $statuses),
        ];
    }

    /**
     * Applique les filtres avancés (type de demande, type de vol, statut du
     * workflow, période de validité) à une requête de demandes d'autorisation.
     *
     * Les listes vides ne filtrent rien : la même méthode sert à la liste des
     * demandes et, via whereHas('demande'), à la page Factures.
     *
     * @param  Builder              $query
     * @param  array<string, mixed> $filters Filtres normalisés (voir resolveFilters()).
     * @return void
     */
    private function applyDemandeFilters(Builder $query, array $filters): void
    {
        $typeIds = $filters['typeIds'] ?? [];
        $flightTypeIds = $filters['flightTypeIds'] ?? [];

        if ($typeIds !== []) {
            $query->whereIn('type_demande_autorisation_id', $typeIds);
        }

        // Les demandes multi-types (type 3) stockent leurs types de vol dans
        // type_vol_ids (JSON) et laissent type_vol_id à NULL : elles ne
        // remontent donc pas par ce filtre, conformément à la décision retenue.
        if ($flightTypeIds !== []) {
            $query->whereIn('type_vol_id', $flightTypeIds);
        }

        if (($filters['statuses'] ?? []) !== []) {
            $this->applyStatusFilter($query, $filters['statuses']);
        }

        $this->applyDateRangeFilter($query, $filters['dateFrom'] ?? null, $filters['dateTo'] ?? null);
    }

    /**
     * Filtre de période « entièrement contenue » : la demande doit commencer
     * après la borne basse et se terminer avant la borne haute.
     *
     * Les lignes dont la date comparée est NULL sont donc exclues dès que la
     * borne correspondante est renseignée (comportement SQL standard).
     *
     * @param  Builder     $query
     * @param  string|null $dateFrom
     * @param  string|null $dateTo
     * @return void
     */
    private function applyDateRangeFilter(Builder $query, ?string $dateFrom, ?string $dateTo): void
    {
        if ($dateFrom !== null) {
            $query->whereDate('date_debut', '>=', $dateFrom);
        }

        if ($dateTo !== null) {
            $query->whereDate('date_fin', '<=', $dateTo);
        }
    }

    /**
     * Filtres propres à la page Factures : statut et période portent sur le
     * paiement (date de création), seules valeurs affichées dans le tableau.
     *
     * @param  Builder              $query
     * @param  array<string, mixed> $filters Filtres normalisés (voir resolveFilters()).
     * @return void
     */
    private function applyPaymentFilters(Builder $query, array $filters): void
    {
        if (($filters['statuses'] ?? []) !== []) {
            $query->whereIn('statut', $filters['statuses']);
        }

        if (($filters['dateFrom'] ?? null) !== null) {
            $query->whereDate('created_at', '>=', $filters['dateFrom']);
        }

        if (($filters['dateTo'] ?? null) !== null) {
            $query->whereDate('created_at', '<=', $filters['dateTo']);
        }
    }

    /**
     * Applique une sélection multiple de statuts du workflow.
     *
     * Les statuts sont combinés en OR : une demande ressort dès qu'elle
     * correspond à l'un des statuts sélectionnés.
     *
     * @param  Builder            $query
     * @param  array<int, string> $statuses
     * @return void
     */
    private function applyStatusFilter(Builder $query, array $statuses): void
    {
        $query->where(function ($subQuery) use ($statuses) {
            foreach (array_values($statuses) as $index => $status) {
                $condition = fn ($inner) => $this->applySingleStatusCondition($inner, $status);

                $index === 0 ? $subQuery->where($condition) : $subQuery->orWhere($condition);
            }
        });
    }

    /**
     * Applique la condition SQL d'un statut du workflow.
     *
     * Le statut affiché n'existe pas en base : il est recalculé à partir des
     * indicateurs de etat_demande_autorisations et de l'existence d'une
     * autorisation, en respectant la précédence du badge.
     *
     * @param  Builder $query
     * @param  string  $status
     * @return void
     */
    private function applySingleStatusCondition(Builder $query, string $status): void
    {
        $position = array_search($status, self::STATUS_PRECEDENCE, true);

        // Les statuts plus avancés ont la priorité dans le badge : ils sont
        // exclus pour qu'une demande ne ressorte que sous son statut réel.
        $higherStatuses = $status === 'draft'
            ? self::STATUS_PRECEDENCE
            : ($position === false ? [] : array_slice(self::STATUS_PRECEDENCE, 0, $position));

        $this->excludeStatuses($query, $higherStatuses);

        if ($status === 'issued') {
            $query->whereHas('autorisationDelivree');
        } elseif ($status !== 'draft') {
            $query->whereHas('etatDemande', $this->statusFlagCondition($status));
        }
    }

    /**
     * Exclut les demandes appartenant à un statut plus avancé.
     *
     * @param  Builder            $query
     * @param  array<int, string> $higherStatuses
     * @return void
     */
    private function excludeStatuses(Builder $query, array $higherStatuses): void
    {
        $etatConditions = [];

        foreach ($higherStatuses as $status) {
            if ($status === 'issued') {
                $query->whereDoesntHave('autorisationDelivree');
                continue;
            }

            $etatConditions[] = $this->statusFlagCondition($status);
        }

        if ($etatConditions === []) {
            return;
        }

        // Une seule sous-requête NOT EXISTS, plutôt qu'un whereDoesntHave par
        // statut exclu : même résultat, une requête plus lisible et moins coûteuse.
        $query->whereDoesntHave('etatDemande', function ($subQuery) use ($etatConditions) {
            foreach ($etatConditions as $index => $condition) {
                $index === 0 ? $subQuery->where($condition) : $subQuery->orWhere($condition);
            }
        });
    }

    /**
     * Condition sur les indicateurs booléens d'une ligne d'état.
     *
     * Les colonnes reproduisent volontairement DemandeAutorisation::
     * getEtatWorkflowAttribute() (et non updateGlobalStatus()), afin que le
     * filtre corresponde exactement au badge affiché.
     *
     * @param  string $status
     * @return \Closure
     */
    private function statusFlagCondition(string $status): \Closure
    {
        return match ($status) {
            'rejected' => fn ($query) => $query->where('dg_rejeter', true)
                ->orWhere('dta_rejeter', true),
            'payment_confirmed' => fn ($query) => $query->where('daf_confirme_pay', true),
            'paid' => fn ($query) => $query->where('compagnie_payer', true),
            'service_approved' => fn ($query) => $query->where('service_valider', true)
                ->orWhere('dsv_valider', true)
                ->orWhere('dsna_valider', true)
                ->orWhere('dsad_valider', true)
                ->orWhere('dta_valider', true)
                ->orWhere('dg_valider', true)
                ->orWhere('dta_dg_valider', true),
            'under_review' => fn ($query) => $query->where('dg_annoter', true)
                ->orWhere('dta_annoter', true)
                ->orWhere('service_annoter', true),
            'submitted' => fn ($query) => $query->where('compagnie_cree_demande', true),
            default => fn ($query) => $query->whereRaw('1 = 0'),
        };
    }

    /**
     * Normalise une liste d'identifiants issue de la requête.
     *
     * Accepte une valeur scalaire ou un tableau, ignore tout ce qui n'est pas
     * un entier positif et déduplique le résultat.
     *
     * @param  mixed $value
     * @return array<int, int>
     */
    private function resolveIdList($value): array
    {
        $values = is_array($value) ? $value : [$value];
        $ids = [];

        foreach ($values as $item) {
            if (is_array($item) || !is_scalar($item)) {
                continue;
            }

            $id = (int) $item;

            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Normalise une liste de statuts issue de la requête, restreinte à une
     * liste blanche.
     *
     * @param  mixed              $value
     * @param  array<int, string> $allowed
     * @return array<int, string>
     */
    private function resolveStatusList($value, array $allowed): array
    {
        $values = is_array($value) ? $value : [$value];
        $statuses = [];

        foreach ($values as $item) {
            if (is_string($item) && in_array($item, $allowed, true)) {
                $statuses[] = $item;
            }
        }

        return array_values(array_unique($statuses));
    }

    /**
     * Valide une date au format Y-m-d et retourne sa forme canonique.
     *
     * @param  mixed $value
     * @return string|null
     */
    private function resolveDate($value): ?string
    {
        if (!is_string($value) || $value === '') {
            return null;
        }

        $date = \DateTime::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }

    /**
     * Inverse les bornes d'une période saisie à l'envers.
     *
     * @param  string|null $dateFrom
     * @param  string|null $dateTo
     * @return array{0: string|null, 1: string|null}
     */
    private function normalizeDateRange(?string $dateFrom, ?string $dateTo): array
    {
        if ($dateFrom !== null && $dateTo !== null && $dateFrom > $dateTo) {
            return [$dateTo, $dateFrom];
        }

        return [$dateFrom, $dateTo];
    }

    /**
     * Compte les filtres avancés réellement renseignés, pour le badge du bouton.
     *
     * Chaque liste (type, type de vol, statut) compte pour un filtre, et chaque
     * borne de date compte pour un filtre.
     *
     * @param  array<string, mixed> $filters Filtres normalisés (voir resolveFilters()).
     * @return int
     */
    private function countActiveFilters(array $filters): int
    {
        $values = [
            $filters['typeIds'] ?? [],
            $filters['flightTypeIds'] ?? [],
            $filters['statuses'] ?? [],
            $filters['dateFrom'] ?? null,
            $filters['dateTo'] ?? null,
        ];

        return count(array_filter($values, fn ($value) => $value !== [] && $value !== null));
    }

    /**
     * Affiche le formulaire de paiement d'une autorisation.
     *
     * @param  int $id Identifiant du paiement.
     * @return \Illuminate\View\View
     *
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     */
    public function autorisationPay($id)
    {
        $paiement = PaiementAutorisation::findOrFail($id);

        // Un demandeur ne peut accéder qu'à ses propres paiements.
        abort_unless((int) $paiement->user_id === (int) Auth::id(), 403);

        return view('user.autorisations.autorisationPay', compact('paiement'));
    }

    /**
     * Affiche la facture d'une autorisation de paiement.
     *
     * @param  int $id Identifiant du paiement.
     * @return \Illuminate\View\View
     *
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     */
    public function invoice($id)
    {
        $paiement = PaiementAutorisation::findOrFail($id);

        // Un demandeur ne peut accéder qu'à ses propres paiements.
        abort_unless((int) $paiement->user_id === (int) Auth::id(), 403);

        return view('user.autorisations.invoice', compact('paiement'));
    }
    /**
     * Enregistre une nouvelle demande d'autorisation
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        try {
            // Vérifier le type de demande
            $typeId = (int) $request->type_demande_autorisation_id;

            // Pour le type 4, forcer type_vol_id à 1 (VOL CARGO)
            if ($typeId === 4) {
                $request->merge(['type_vol_id' => '1']);
            }

            // Définir les règles de validation de base
            $validationRules = [
                'type_demande_autorisation_id' => 'required|exists:type_demande_autorisations,id',
                'date_debut' => [
                    'required',
                    'date',
                    'after_or_equal:today',
                    function ($attribute, $value, $fail) {
                        $maxDate = now()->addYear();
                        if (strtotime($value) > strtotime($maxDate)) {
                            $fail('La date de début ne peut pas dépasser un an dans le futur.');
                        }
                    },
                ],
                'date_fin' => [
                    'required',
                    'date',
                    'after_or_equal:date_debut',
                    function ($attribute, $value, $fail) use ($request) {
                        // Types exclus de la limite de 30 jours
                        $excludedTypes = [3, 5, 6, 7];
                        $type = (int) $request->type_demande_autorisation_id;

                        if (!in_array($type, $excludedTypes)) {
                            $dateDebut = strtotime($request->date_debut);
                            $dateFin = strtotime($value);
                            $maxDuration = 30 * 24 * 60 * 60; // 30 jours en secondes

                            if (($dateFin - $dateDebut) > $maxDuration) {
                                $fail('La durée de la demande ne peut pas dépasser 30 jours.');
                            }
                        }
                    },
                ],
                'sous_validite' => 'nullable|integer|min:12|max:72',
                'objet' => 'nullable|string|max:500',
                // Opérateur représenté par la demande : choisi explicitement par le demandeur
                // (un même demandeur peut représenter plusieurs opérateurs, voir User::compagnies()).
                'compagnie_id' => 'required|exists:compagnies,id',
            ];

            // Validation du type_vol selon le type de demande
            if ($typeId === 3) {
                // Type 3 : multi-select (array)
                $validationRules['type_vol_id'] = 'required|array|min:1';
                $validationRules['type_vol_id.*'] = 'in:1,2,14'; // VOL CARGO, VOL CHARTER, VOL COMMERCIAL
            } elseif ($typeId === 4) {
                // Type 4 : automatiquement VOL CARGO (id=1)
                $validationRules['type_vol_id'] = 'required|in:1';
            } else {
                // Autres types : single select normal
                $validationRules['type_vol_id'] = 'required|exists:type_vols,id';
            }

            // Messages d'erreur personnalisés en français
            $messages = [
                'type_demande_autorisation_id.required' => 'Veuillez sélectionner un type d\'autorisation.',
                'type_demande_autorisation_id.exists' => 'Le type d\'autorisation sélectionné n\'existe pas.',
                'date_debut.required' => 'La date de début est obligatoire.',
                'date_debut.date' => 'La date de début doit être une date valide.',
                'date_debut.after_or_equal' => 'La date de début doit être aujourd\'hui ou une date future.',
                'date_fin.required' => 'La date de fin est obligatoire.',
                'date_fin.date' => 'La date de fin doit être une date valide.',
                'date_fin.after_or_equal' => 'La date de fin doit être égale ou postérieure à la date de début.',
                'type_vol_id.required' => 'Veuillez sélectionner un type de vol.',
                'type_vol_id.array' => 'Format de type de vol invalide.',
                'type_vol_id.min' => 'Veuillez sélectionner au moins un type de vol.',
                'type_vol_id.*.in' => 'Seuls les types de vol "VOL CARGO", "VOL CHARTER" et "VOL COMMERCIAL" sont autorisés pour ce type de demande.',
                'type_vol_id.in' => 'Le type de vol doit être "VOL CARGO" pour le transport de dépouille mortelle.',
                'type_vol_id.exists' => 'Le type de vol sélectionné est invalide.',
                'sous_validite.integer' => 'La sous-validité doit être un nombre entier.',
                'sous_validite.min' => 'La sous-validité minimale est de 12 heures.',
                'sous_validite.max' => 'La sous-validité maximale est de 72 heures.',
                'objet.string' => 'L\'objet doit être une chaîne de caractères.',
                'objet.max' => 'L\'objet ne doit pas dépasser 500 caractères.',
                'compagnie_id.required' => "Veuillez sélectionner l'opérateur représenté par cette demande.",
                'compagnie_id.exists' => "L'opérateur sélectionné n'existe pas.",
            ];

            // Valider les données
            $validated = $request->validate($validationRules, $messages);

            // Vérifier si c'est une modification
            $isEditMode = $request->edit_mode == '1' && $request->demande_id;

            if ($isEditMode) {
                // ========== MISE À JOUR ==========
                $demande = DemandeAutorisation::findOrFail($request->demande_id);

                // Une demande déjà soumise n'est plus modifiable par le demandeur
                // (protection serveur, en plus du mode lecture seule côté UI).
                if ((int) $demande->user_id !== (int) auth()->id() && !auth()->user()?->hasRole('admin')) {
                    return response()->json([
                        'message' => 'Action non autorisée.',
                    ], 403);
                }
                if (optional($demande->etatDemande)->compagnie_cree_demande) {
                    return response()->json([
                        'message' => "Cette demande a déjà été soumise et ne peut plus être modifiée.",
                    ], 422);
                }

                $updateData = [
                    'date_debut' => $request->date_debut,
                    'date_fin' => $request->date_fin,
                    'type_demande_autorisation_id' => $typeId,
                    'objet' => $request->objet,
                    'sous_validite' => $request->sous_validite,
                    'compagnie_id' => $request->compagnie_id,
                ];

                // Gérer type_vol selon le type
                if ($typeId === 3) {
                    // Multi-select : convertir en JSON
                    $updateData['type_vol_ids'] = json_encode($request->type_vol_id);
                    $updateData['type_vol_id'] = null;
                } else {
                    // Single select
                    $updateData['type_vol_id'] = $request->type_vol_id;
                    $updateData['type_vol_ids'] = null;
                }

                $demande->update($updateData);

                return response()->json([
                    'success' => true,
                    'message' => 'Demande modifiée avec succès.'
                ]);
            } else {
                // ========== CRÉATION ==========
                $currentYear = now()->year;

                // Générer le code unique
                $countThisYear = DemandeAutorisation::whereYear('created_at', $currentYear)->count();
                $sequenceNumber = $countThisYear + 1;

                // Limiter à 9999 demandes par an
                if ($sequenceNumber > 9999) {
                    return response()->json([
                        'message' => 'Le nombre maximum de demandes pour cette année a été atteint.',
                        'errors' => ['system' => ['Limite annuelle atteinte. Veuillez contacter l\'administrateur.']]
                    ], 422);
                }

                $formattedSequence = str_pad($sequenceNumber, 4, '0', STR_PAD_LEFT);
                $code = "{$formattedSequence}/DTA/{$currentYear}";

                // Vérifier l'unicité du code
                while (DemandeAutorisation::where('code', $code)->exists()) {
                    $sequenceNumber++;
                    $formattedSequence = str_pad($sequenceNumber, 4, '0', STR_PAD_LEFT);
                    $code = "{$formattedSequence}/DTA/{$currentYear}";
                }

                // Préparer les données de création
                $creationData = [
                    'date_debut' => $request->date_debut,
                    'date_fin' => $request->date_fin,
                    'type_demande_autorisation_id' => $typeId,
                    'objet' => $request->objet,
                    'sous_validite' => $request->sous_validite,
                    'compagnie_id' => $request->compagnie_id,
                    'statut' => 'on_hold',
                    'user_id' => auth()->id(),
                    'code' => $code,
                ];

                // Gérer type_vol selon le type
                if ($typeId === 3) {
                    // Multi-select : convertir en JSON
                    $creationData['type_vol_ids'] = json_encode($request->type_vol_id);
                    $creationData['type_vol_id'] = null;
                } else {
                    // Single select
                    $creationData['type_vol_id'] = $request->type_vol_id;
                    $creationData['type_vol_ids'] = null;
                }

                // Créer la demande
                $demandeAutorisation = DemandeAutorisation::create($creationData);

                // Créer l'état initial de la demande
                EtatDemandeAutorisation::create([
                    'demande_id' => $demandeAutorisation->id,
                    'user_id' => auth()->id(),
                ]);

                // L'identifiant et l'URL d'édition permettent au front de rediriger
                // directement le demandeur vers le formulaire de sa nouvelle demande.
                return response()->json([
                    'success' => true,
                    'message' => 'Demande créée avec succès.',
                    'demande_id' => $demandeAutorisation->id,
                    'redirect_url' => route('user.autorisations.edit', $demandeAutorisation->id),
                ]);
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Renvoyer les erreurs de validation au format JSON
            return response()->json([
                'message' => 'Erreur de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Demande introuvable.',
                'errors' => ['demande_id' => ['La demande spécifiée n\'existe pas.']]
            ], 404);
        } catch (\Exception $e) {
            // Logguer l'erreur pour le débogage
            //Log::error('Erreur lors de la création/modification d\'une demande d\'autorisation', [
            //  'error' => $e->getMessage(),
            //'user_id' => auth()->id(),
            //'data' => $request->all()
            //]);

            return response()->json([
                'message' => 'Une erreur est survenue lors de l\'enregistrement.',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }



    public function edit($id)
    {
        $demandeAutorisation = DemandeAutorisation::find($id);
        if ($demandeAutorisation->type_demande_autorisation_id == 3) {
            // Cette ligne va déclencher l'accesseur
            $demandeAutorisation->type_vols_list;
        }
        $user = Auth::user();
        $vols = $demandeAutorisation->vols;
        $type_avions = TypeAvion::all();
        $avions = $demandeAutorisation->avions;
        $type_vols  = TypeVol::all();
        $proprietaires = Proprietaire::all();
        $mdns =  $demandeAutorisation->mdns;

        $equipe_vols = $demandeAutorisation->equipe;

        $fretVols  = $demandeAutorisation->fret;
        $receivingParties = $demandeAutorisation->receivingParties;
        $personnesDeces = PersonneDeces::where('demande_autorisation_id', $demandeAutorisation->id)->get();
        $requiredDocs = $demandeAutorisation->requiredDocumentTypes();
        $aeroports = Aeroport::all();
        $pays = Pays::orderBy('nom')->get();
        $compagnies = Compagnie::all();
        return view('user.autorisations.edit', compact('mdns', 'personnesDeces', 'pays', 'vols', 'type_vols', 'compagnies', 'avions', 'proprietaires', 'type_avions', 'receivingParties', 'requiredDocs', 'demandeAutorisation', 'equipe_vols', 'fretVols', 'aeroports'));
    }

    /**
     * Renseigne l'opérateur explicitement représenté par cette demande.
     * Sert notamment quand la demande n'a pas d'aéronef (type 4, dépouille
     * mortelle) : sans ce choix explicite, l'opérateur ne peut pas être déduit
     * et le repli sur $user->compagnie est arbitraire dès qu'un même demandeur
     * représente plusieurs opérateurs.
     */
    public function updateOperateur(Request $request, $id)
    {
        $demande = DemandeAutorisation::findOrFail($id);

        if ((int) $demande->user_id !== (int) auth()->id() && !auth()->user()?->hasRole('admin')) {
            return response()->json(['message' => 'Action non autorisée.'], 403);
        }

        if (optional($demande->etatDemande)->compagnie_cree_demande) {
            return response()->json([
                'message' => "Cette demande a déjà été soumise et ne peut plus être modifiée.",
            ], 422);
        }

        $validated = $request->validate([
            'compagnie_id' => 'required|exists:compagnies,id',
        ], [
            'compagnie_id.required' => "Veuillez sélectionner l'opérateur représenté par cette demande.",
        ]);

        $demande->update(['compagnie_id' => $validated['compagnie_id']]);

        return response()->json([
            'success' => true,
            'message' => 'Opérateur enregistré avec succès.',
            'data' => $demande->compagnie,
        ]);
    }

    /**
     * Store a newly created MDN.
     */
    public function storeMdn(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'date_autorisation' => 'required|date',
            'numero_mdn' => 'required|string|unique:mdns,numero_mdn',
            'pays_id' => 'required',
            'demande_autorisation_id' => 'required|exists:demande_autorisations,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $mdn = Mdn::create($request->all());

            return response()->json([
                'success' => true,
                'message' => 'MDN created successfully',
                'data' => $mdn
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error creating MDN: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified MDN.
     */
    public function updateMdn(Request $request, $id)
    {
        $mdn = Mdn::find($id);

        if (!$mdn) {
            return response()->json([
                'success' => false,
                'message' => 'MDN not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'date_autorisation' => 'required|date',
            'numero_mdn' => 'required|string|unique:mdns,numero_mdn,' . $id,
            'pays_id' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $mdn->update(array_merge($request->all(), ['valider' => 1, 'motif' => null]));

            return response()->json([
                'success' => true,
                'message' => 'MDN updated successfully',
                'data' => $mdn
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating MDN: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified MDN.
     */
    public function destroyMdn($id)
    {
        $mdn = Mdn::find($id);

        if (!$mdn) {
            return response()->json([
                'success' => false,
                'message' => 'MDN not found'
            ], 404);
        }

        try {
            $mdn->delete();

            return response()->json([
                'success' => true,
                'message' => 'MDN deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error deleting MDN: ' . $e->getMessage()
            ], 500);
        }
    }

    public function storeAeroports(Request $request)
    {
        try {
            $validated = $request->validate([
                'nom' => 'required|string|max:255',
                'codeIATA' => 'nullable|string|max:3|unique:aeroports,codeIATA',
                'codeICAO' => 'nullable|string|max:4|unique:aeroports,codeICAO',
                'pays_id' => 'required|exists:pays,id',
                'ville' => 'required|string|max:255',
                //'latitude' => 'required|numeric',
                //'longitude' => 'required|numeric',
            ], [
                'codeIATA.unique' => 'Ce code IATA est déjà utilisé par un autre aéroport',
                'codeICAO.unique' => 'Ce code ICAO est déjà utilisé par un autre aéroport',
                'nom.unique' => 'Un aéroport avec ce nom existe déjà dans cette ville',
            ]);

            // Normaliser les codes en majuscules
            if (!empty($validated['codeIATA'])) {
                $validated['codeIATA'] = strtoupper($validated['codeIATA']);
            }

            if (!empty($validated['codeICAO'])) {
                $validated['codeICAO'] = strtoupper($validated['codeICAO']);
            }

            // Vérification d'unicité nom+ville (validation composite)
            $existingAirport = Aeroport::where('nom', $validated['nom'])
                ->where('ville', $validated['ville'])
                ->where('pays_id', $validated['pays_id'])
                ->first();

            if ($existingAirport) {
                return response()->json([
                    'success' => false,
                    'message' => 'Un aéroport nommé "' . $validated['nom'] .
                        '" existe déjà à ' . $validated['ville']
                ], 422);
            }

            // Créer l'aéroport avec validation atomique
            DB::beginTransaction();
            try {
                $aeroport = Aeroport::create($validated);
                DB::commit();

                return response()->json([
                    'success' => true,
                    'message' => 'Aéroport créé avec succès !',
                    'aeroport' => $aeroport->load('pays')
                ], 201);
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            //\Log::error('Erreur création aéroport: ' . $e->getMessage());

            $message = 'Une erreur est survenue lors de la création de l\'aéroport.';

            if (str_contains($e->getMessage(), 'Duplicate entry')) {
                $message = 'Cet aéroport existe déjà (doublon détecté).';
            }

            return response()->json([
                'success' => false,
                'message' => $message
            ], 500);
        }
    }
    public function store_type_avions(Request $request)
    {
        try {
            $validated = $request->validate([
                'code' => [
                    'required',
                    'string',
                    'max:255',
                    'unique:type_avions,code',
                    'regex:/^[A-Za-z0-9\-]+$/' // Uniquement lettres, chiffres et tirets
                ],
                'capacite' => 'nullable|integer|min:0|max:1000',
                'charge_max' => 'nullable|integer|min:0|max:1000000',
            ], [
                'code.unique' => 'Ce code de type d\'avion existe déjà',
                'code.regex' => 'Le code ne doit contenir que des lettres, chiffres et tirets',
                'capacite.max' => 'La capacité ne peut pas dépasser 1000 passagers',
                'charge_max.max' => 'La charge maximale ne peut pas dépasser 1,000,000 kg',
            ]);

            // Normaliser le code en majuscules
            $validated['code'] = strtoupper($validated['code']);

            // Définir des valeurs par défaut si null
            $validated['capacite'] = $validated['capacite'] ?? 0;
            $validated['charge_max'] = $validated['charge_max'] ?? 0;

            DB::beginTransaction();
            try {
                $typeAvion = TypeAvion::create($validated);
                DB::commit();

                return response()->json([
                    'success' => true,
                    'message' => 'Type d\'avion créé avec succès',
                    'id' => $typeAvion->id,
                    'code' => $typeAvion->code,
                    'data' => $typeAvion
                ], 201);
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            //\Log::error('Erreur création type avion: ' . $e->getMessage());

            $message = 'Une erreur est survenue lors de la création du type d\'avion.';

            if (str_contains($e->getMessage(), 'Duplicate entry')) {
                $message = 'Ce type d\'avion existe déjà (doublon détecté).';
            }

            return response()->json([
                'success' => false,
                'message' => $message
            ], 500);
        }
    }
    public function storeCompagnies(Request $request)
    {
        try {
            $validated = $request->validate([
                'nom_entreprise' => [
                    'required',
                    'string',
                    'max:100',
                    // Vérification d'unicité composite: nom + user_id
                    Rule::unique('compagnies')->where(function ($query) {
                        return $query->where('user_id', auth()->id());
                    })
                ],
                // Facultatif pour le moment : pas indispensable à la saisie d'un opérateur.
                'code' => [
                    'nullable',
                    'string',
                    'max:100',
                    'unique:compagnies,code', // Le code doit être unique globalement s'il est renseigné
                    'regex:/^[A-Za-z0-9\-]+$/'
                ],
                'email' => 'nullable|email|max:100',
                'telephone' => [
                    'nullable',
                    'string',
                    'max:20',
                    //'regex:/^[+]?[0-9\s\-\(\)]+$/' 
                    // Format téléphone basique
                ],
                'adresse' => 'nullable|string|max:200',
            ], [
                'nom_entreprise.unique' => 'Vous avez déjà une compagnie avec ce nom',
                'code.unique' => 'Ce code de compagnie est déjà utilisé',
                'code.regex' => 'Le code ne doit contenir que des lettres, chiffres et tirets',
                'telephone.regex' => 'Format de téléphone invalide',
            ]);

            // Normaliser le code en majuscules (si renseigné)
            if (!empty($validated['code'])) {
                $validated['code'] = strtoupper($validated['code']);
            }

            // Vérification supplémentaire pour éviter les doublons par nom (insensible à la casse)
            $existingCompagnie = Compagnie::where('user_id', auth()->id())
                ->whereRaw('LOWER(nom_entreprise) = ?', [strtolower($validated['nom_entreprise'])])
                ->first();

            if ($existingCompagnie) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vous avez déjà une compagnie avec un nom similaire : "' .
                        $existingCompagnie->nom_entreprise . '"'
                ], 422);
            }

            DB::beginTransaction();
            try {
                $compagnie = Compagnie::create(array_merge($validated, [
                    'user_id' => auth()->id(),
                    'statut' => 'actif' // Statut par défaut
                ]));

                DB::commit();

                return response()->json([
                    'success' => true,
                    'message' => 'Compagnie créée avec succès',
                    'data' => $compagnie
                ], 201);
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            //\Log::error('Erreur création compagnie: ' . $e->getMessage());

            $message = 'Une erreur est survenue lors de la création de la compagnie.';

            if (str_contains($e->getMessage(), 'Duplicate entry')) {
                $message = 'Cette compagnie existe déjà (doublon détecté).';
            }

            return response()->json([
                'success' => false,
                'message' => $message
            ], 500);
        }
    }
    /**
     * Met à jour l'état d'une demande
     */
    public function updateDemandeState(Request $request, $demandeId)
    {

        try {
            DB::beginTransaction();

            // Validation de base
            $validated = $request->validate([
                'action' => 'required|string|in:compagnie_cree_demande,compagnie_rectifie_demande,dg_annoter,dg_annoter_admin,dg_rejeter,dta_dg_annoter,dta_annoter,dta_annoter_admin,dta_rejeter,dta_notifier,service_annoter,service_raturer,dsv_valider,dsv_verificateur_valider,dsna_valider,dsad_valider,dsf_valider,service_valider,srta_valider,dta_demande_reverif,service_tout_valider,dta_valider,dg_valider,dta_dg_valider,compagnie_payer,daf_confirme_pay,service_envoyer,reset_to_dta_stage,reset_to_admin_stage',
                'is_approved' => 'sometimes|boolean',
                'is_rejected' => 'sometimes|boolean',
                'motif' => 'required_if:action,dg_rejeter,dta_rejeter,dta_demande_reverif|nullable|string',
                'directions' => 'required_if:action,service_annoter|nullable|array',
                'directions.*' => 'in:dsv,dsad,dsna,dsf',
                'points' => 'nullable|string',
                'autorisation_annulee' => 'nullable|string|max:100',
            ]);


            // Récupération des données
            $demande = DemandeAutorisation::with(['user.demandeur', 'type', 'etatDemande', 'avions.type'])->findOrFail($demandeId);

            $notificationService = app(DtaAutorisationNotificationService::class);

            // Récupération des acteurs (une seule fois)
            $dg = User::role('dg')->whereHas('signature', fn($q) => $q->whereNotNull('signature'))->latest()->first();
            $dta = User::role('dta')->whereHas('signature', fn($q) => $q->whereNotNull('signature'))->latest()->first();
            $srta = User::role('admin')->whereHas('permissions', fn($q) => $q->where('name', 'menage-vi'))->whereHas('signature', fn($q) => $q->whereNotNull('signature'))->latest()->first();
            $daf = User::role('daf')->latest()->first();

            // Récupération des directeurs
            $dsv = User::role('dsv')->latest()->first();
            $dsna = User::role('dsna')->latest()->first();
            $dsad = User::role('dsad')->latest()->first();
            $dsf = User::role('dsf')->latest()->first();

            $action = $request->input('action');

            $this->authorizeWorkflowAction($action, $demande);

            // Traitement des actions
            switch ($action) {
                case 'compagnie_cree_demande':
                    // Sans aéronef (ex. dépouille mortelle), l'opérateur ne peut pas être déduit
                    // de la liste des avions : il doit avoir été choisi explicitement au préalable.
                    if ((int) $demande->type_demande_autorisation_id === 4 && empty($demande->compagnie_id)) {
                        throw new \Exception("Veuillez indiquer l'opérateur représenté par cette demande avant de l'envoyer.");
                    }

                    // Garde-fou serveur : le bouton est masqué côté vue, mais un POST direct
                    // ne doit pas permettre d'envoyer une demande incomplète.
                    if (!$demande->documents()->exists()) {
                        throw new \Exception(__('trans.submit_missing_documents'));
                    }
                    if (!$demande->vols()->exists()) {
                        throw new \Exception(__('trans.submit_missing_flights'));
                    }
                    if ((int) $demande->type_demande_autorisation_id !== 4 && !$demande->avions()->exists()) {
                        throw new \Exception(__('trans.submit_missing_aircraft'));
                    }

                    $state = $demande->etatDemande;
                    $wasRectification = (bool) $demande->mise_a_jour;
                    $previousWorkflow = $state ? [
                        'dg_annoter'       => (bool) $state->dg_annoter,
                        'dg_annoter_admin' => (bool) $state->dg_annoter_admin,
                        'dta_dg_annoter'   => (bool) $state->dta_dg_annoter,
                        'dta_annoter'      => (bool) $state->dta_annoter,
                    ] : [];

                    if ($wasRectification && !in_array(true, $previousWorkflow, true)) {
                        $previousWorkflow = [
                            'dg_annoter'       => Activity::where('demande_id', $demande->id)->where('action', 'dg_annoter')->exists(),
                            'dg_annoter_admin' => Activity::where('demande_id', $demande->id)->where('action', 'dg_annoter_admin')->exists(),
                            'dta_dg_annoter'   => Activity::where('demande_id', $demande->id)->where('action', 'dta_dg_annoter')->exists(),
                            'dta_annoter'      => Activity::where('demande_id', $demande->id)->where('action', 'dta_annoter')->exists(),
                        ];
                    }

                    // Si la demande était rejetée, on réinitialise les validations/motifs
                    // des lignes. En rectification, on conserve l'étape déjà atteinte :
                    // l'annotation DG ne doit pas être refaite, et la SRTA doit retrouver
                    // son dossier si elle l'avait déjà reçu avant rejet.
                    $demande->resetAllValidations();
                    $demande->resetAllMotifs();
                    if ($state) {
                        $state->resetAllApprovalStates();

                        if ($wasRectification) {
                            $state->update([
                                'compagnie_rectifie_demande' => true,
                                'dg_annoter'                 => $previousWorkflow['dg_annoter'] ?? false,
                                'dg_annoter_admin'           => $previousWorkflow['dg_annoter_admin'] ?? false,
                                'dta_dg_annoter'             => $previousWorkflow['dta_dg_annoter'] ?? false,
                                'dta_annoter'                => $previousWorkflow['dta_annoter'] ?? false,
                                'dg_rejeter'                 => false,
                                'dta_rejeter'                => false,
                            ]);
                        }
                    }

                    $demande->update([
                        'date_soumission' => now(),
                        'statut' => 'in_progress',
                        'dsv_motif' => null,
                        'dsna_motif' => null,
                        'dsad_motif' => null,
                        'dg_motif' => null,
                        'dta_motif' => null
                    ]);

                    // Notification au demandeur (accusé)
                    $notificationService->sendAcknowledgmentNotification($demande, auth()->user());

                    // Notifications au DG, DTA et SRTA (admin)
                    foreach ([$dg, $dta, $srta] as $user) {
                        if ($user && !empty($user->whatsapp)) {
                            if (!$demande->mise_a_jour) {
                                $notificationService->sendNewDemandeNotification($demande, $user);
                            } else {
                                $notificationService->sendRectifiedDemandeNotification($demande, $user);
                            }
                        }
                    }
                    $demande->update(['mise_a_jour' => false]);
                    break;

                case 'dg_annoter':
                    // DG annote à la DTA
                    if ($dta && !empty($dta->whatsapp)) {
                        $notificationService->sendDGAnnotateToDTANotification($demande, $dta);
                    }
                    break;

                case 'dg_annoter_admin':
                    // DG annote à l'admin (SRTA)
                    if ($dta && !empty($dta->whatsapp)) {
                        $notificationService->sendDGAnnotateToDTANotification($demande, $dta);
                    }
                    if ($srta && !empty($srta->whatsapp) && $dta && !empty($dta->whatsapp)) {
                        $notificationService->sendDGAnnotateToAdminNotification($demande, $srta, $dta);
                    }
                    break;

                case 'dg_rejeter':
                    // DG rejette la demande
                    if ($dta && !empty($dta->whatsapp) && $demande->user && !empty($demande->user->whatsapp)) {
                        $notificationService->sendDGRejectionNotification(
                            $demande,
                            $dta,
                            $demande->user,
                            $request->motif
                        );
                    }
                    $state = $demande->etatDemande()->firstOrCreate([]);
                    // Conserver les jalons d'annotation déjà atteints (voir case
                    // 'compagnie_cree_demande' pour le même principe côté redépôt).
                    $milestones = [
                        'dg_annoter'       => (bool) $state->dg_annoter,
                        'dg_annoter_admin' => (bool) $state->dg_annoter_admin,
                        'dta_dg_annoter'   => (bool) $state->dta_dg_annoter,
                        'dta_annoter'      => (bool) $state->dta_annoter,
                    ];
                    $state->resetAllApprovalStates();
                    $state->update(array_merge($milestones, ['compagnie_cree_demande' => false, 'dg_rejeter' => true]));
                    $demande->update(['dg_motif' => $request->motif, 'mise_a_jour' => true]);
                    break;

                case 'dta_dg_annoter':
                    // DTA annote à la place du DG
                    if ($dg && !empty($dg->whatsapp)) {
                        $notificationService->sendDTAAnnotateForDGNotification($demande, $dg);
                    }
                    break;


                case 'dta_rejeter':
                    // DTA rejette la demande
                    if ($demande->user && !empty($demande->user->whatsapp)) {
                        $notificationService->sendDTARejectionNotification(
                            $demande,
                            $demande->user,
                            $request->motif
                        );
                    }
                    $state = $demande->etatDemande()->firstOrCreate([]);
                    // Conserver les jalons d'annotation déjà atteints (voir case
                    // 'compagnie_cree_demande' pour le même principe côté redépôt).
                    $milestones = [
                        'dg_annoter'       => (bool) $state->dg_annoter,
                        'dg_annoter_admin' => (bool) $state->dg_annoter_admin,
                        'dta_dg_annoter'   => (bool) $state->dta_dg_annoter,
                        'dta_annoter'      => (bool) $state->dta_annoter,
                    ];
                    $state->resetAllApprovalStates();
                    $state->update(array_merge($milestones, ['compagnie_cree_demande' => false, 'dta_rejeter' => true]));
                    $demande->update(['dta_motif' => $request->motif, 'mise_a_jour' => true]);

                    break;

                case 'dta_annoter':
                    if ($srta && !empty($srta->whatsapp)) {
                        $notificationService->sendApplicationActionRequired(
                            demandeNumber: $demande->code,
                            demandeType: $demande->type->libelle,
                            recipientRole: 'CHEF SERVICE',
                            recipientPhone: $srta->whatsapp,
                            actionType: 'technical_review',
                            applicantName: $demande->user->demandeur->np,
                        );
                    }
                    break;

                case 'service_annoter':
                    $request->validate([
                        'directions' => 'required|array',
                        'directions.*' => 'in:dsv,dsad,dsna,dsf',
                        'points' => 'nullable|string',
                    ]);

                    $demande->directions_annotees = json_encode($request->directions);
                    $demande->points = $request->points;
                    $demande->save();

                    // Notification aux directions concernées
                    $directionsUsers = [];
                    if (in_array('dsv', $request->directions) && $dsv) $directionsUsers['dsv'] = $dsv;
                    if (in_array('dsna', $request->directions) && $dsna) $directionsUsers['dsna'] = $dsna;
                    if (in_array('dsad', $request->directions) && $dsad) $directionsUsers['dsad'] = $dsad;
                    if (in_array('dsf', $request->directions) && $dsf) $directionsUsers['dsf'] = $dsf;

                    if (!empty($directionsUsers)) {
                        $notificationService->sendDTATransmitToDirectionsNotification($demande, $directionsUsers);
                    }
                    break;

                case 'service_raturer':
                    $request->validate([
                        'directions_to_remove' => 'required|array',
                        'directions_to_remove.*' => 'in:dsv,dsna,dsad,dsf',
                        'motif_retrait' => 'nullable|string'
                    ]);

                    $annotatedDirections = json_decode($demande->directions_annotees) ?? [];
                    $directionsToRemove = $request->directions_to_remove;
                    $motifRetrait = $request->motif_retrait;

                    // Filtrer pour ne garder que les directions qui ne sont pas retirées
                    $remainingDirections = array_diff($annotatedDirections, $directionsToRemove);

                    // Mettre à jour les directions annotées
                    if (empty($remainingDirections)) {
                        // Plus aucune direction annotée
                        $demande->directions_annotees = null;
                        $demande->points = null;

                        // Réinitialiser l'état service_annoter
                        if ($demande->etatDemande) {
                            $demande->etatDemande->service_annoter = false;
                            $demande->etatDemande->save();
                        }
                    } else {
                        // Il reste des directions
                        $demande->directions_annotees = json_encode(array_values($remainingDirections));

                        // Ajouter le motif de retrait aux commentaires existants
                        $existingPoints = $demande->points;
                        $newPoints = $motifRetrait
                            ? ($existingPoints ? $existingPoints . "\n\n[RETRAIT " . now()->format('d/m/Y H:i') . "] " . $motifRetrait : "[RETRAIT] " . $motifRetrait)
                            : $existingPoints;
                        $demande->points = $newPoints;
                    }

                    // Réinitialiser les motifs des directions retirées
                    foreach ($directionsToRemove as $direction) {
                        $motifField = $direction . '_motif';
                        if (in_array($direction, ['dsv', 'dsna', 'dsad'])) {
                            $demande->$motifField = null;
                        }
                    }

                    $demande->save();

                    // Notifications aux directions retirées
                    $directionsUsers = [];
                    $users = [
                        'dsv' => $dsv ?? null,
                        'dsna' => $dsna ?? null,
                        'dsad' => $dsad ?? null,
                        'dsf' => $dsf ?? null
                    ];

                    foreach ($directionsToRemove as $direction) {
                        if (isset($users[$direction]) && $users[$direction] && !empty($users[$direction]->whatsapp)) {
                            $directionsUsers[$direction] = $users[$direction];
                        }
                    }

                    if (!empty($directionsUsers)) {
                        $notificationService->sendDTARemoveFromDirectionsNotification($demande, $directionsUsers, $motifRetrait);
                    }

                    // Notification à la DTA que certaines directions ont été retirées
                    if ($dta && !empty($dta->whatsapp)) {
                        $removedDirectionsList = implode(', ', array_map('strtoupper', $directionsToRemove));
                        $message = "Les directions suivantes ont été retirées de la demande {$demande->code} : {$removedDirectionsList}";
                        if ($motifRetrait) {
                            $message .= "\nMotif : {$motifRetrait}";
                        }

                        // Vous pouvez créer une méthode spécifique dans le service de notification
                        $notificationService->sendDirectionsRemovedNotification($demande, $dta, $directionsToRemove, $motifRetrait);
                    }
                    break;

                case 'dta_notifier':
                    $notificationService->sendRejectionNotification(
                        $demande,
                        $demande->user,
                        'DTA',
                        $demande->rejection_reasons_list
                    );
                    $state = $demande->etatDemande()->firstOrCreate([]);
                    // Conserver les jalons d'annotation déjà atteints (voir case
                    // 'compagnie_cree_demande' pour le même principe côté redépôt).
                    $milestones = [
                        'dg_annoter'       => (bool) $state->dg_annoter,
                        'dg_annoter_admin' => (bool) $state->dg_annoter_admin,
                        'dta_dg_annoter'   => (bool) $state->dta_dg_annoter,
                        'dta_annoter'      => (bool) $state->dta_annoter,
                    ];
                    $state->resetAllApprovalStates();
                    $state->update(array_merge($milestones, ['compagnie_cree_demande' => false, 'dta_rejeter' => true]));
                    $demande->update(['mise_a_jour' => true]);
                    break;

                case 'dsv_valider':
                case 'dsv_verificateur_valider':
                case 'dsad_valider':
                case 'dsna_valider':
                case 'dsf_valider':
                    // Notification à la DTA qu'une direction a validé
                    if ($dta && !empty($dta->whatsapp)) {
                        $direction = str_replace('_valider', '', $action);
                        $notificationService->sendDirectionValidationNotification($demande, $dta, $direction);
                    }
                    break;

                case 'service_valider':
                    if ($dta && !empty($dta->whatsapp)) {
                        $notificationService->sendSRTAValidationNotification($demande, $dta);
                    }

                    $demande->update([
                        'date_validation' => now(),
                        'statut' => 'validated',
                        'dsv_motif' => null,
                        'dsna_motif' => null,
                        'dsad_motif' => null,
                        'dg_motif' => null,
                        'dta_motif' => null,
                        'reverif_motif' => null,
                    ]);
                    $demande->etatDemande()->update(['dta_demande_reverif' => false]);
                    break;

                case 'srta_valider':
                    if ($dta && !empty($dta->whatsapp)) {
                        $notificationService->sendSRTAValidationNotification($demande, $dta);
                    }

                    $updateFields = [
                        'date_validation' => now(),
                        'statut' => 'validated',
                        'dsv_motif' => null,
                        'dsna_motif' => null,
                        'dsad_motif' => null,
                        'dg_motif' => null,
                        'dta_motif' => null
                    ];

                    // L'Administrateur peut également renseigner le numéro d'autorisation annulée/remplacée
                    if ($request->filled('autorisation_annulee')) {
                        $updateFields['autorisation_annulee'] = $request->input('autorisation_annulee');
                    }

                    $updateFields['reverif_motif'] = null;
                    $demande->update($updateFields);
                    $demande->etatDemande()->update(['dta_demande_reverif' => false]);
                    break;

                case 'service_tout_valider':
                    $demande->update([
                        'dsv_motif' => null,
                        'dsna_motif' => null,
                        'dsad_motif' => null,
                        'dg_motif' => null,
                        'dta_motif' => null
                    ]);
                    EtatDemandeAutorisation::updateState($demandeId, 'dta_valider', auth()->id(), true);
                    break;

                case 'compagnie_payer':
                    $justificatif = $request->hasFile('justificatif') ? $request->file('justificatif')->store('paiements') : null;
                    PaiementAutorisation::where('id', $request->paiement_id)->update([
                        'statut' => 'invoice_paid',
                        'methode' => $request->methode,
                        'date_paiement' => $request->date_paiement,
                        'justificatif' => $justificatif
                    ]);

                    foreach ([$dta, $daf] as $user) {
                        if ($user && !empty($user->whatsapp)) {
                            $notificationService->sendApplicationActionRequired(
                                demandeNumber: $demande->code,
                                demandeType: $demande->type->libelle,
                                recipientRole: $user->hasRole('dta') ? 'DTA' : 'DAF',
                                recipientPhone: $user->whatsapp,
                                actionType: 'payed',
                                applicantName: $demande->user->demandeur->np,
                            );
                        }
                    }
                    break;

                case 'daf_confirme_pay':
                    PaiementAutorisation::where('id', $request->paiement_id)->update(['statut' => 'confirmed']);

                    // Vérifie qu'aucune autorisation n'a déjà été délivrée pour cette demande
                    $this->assertNoExistingAutorisation($demandeId);

                    // Génération du code autorisation
                    $prefix = strtoupper($request->type_autorisation) === 'SURVOL' ? 'SUR' : 'SAT';
                    $currentYear = now()->format('y');

                    $this->createAutorisationOrRetry([
                        'demande_id' => $demandeId,
                        'date_delivrance' => $demande->date_debut,
                        'date_expiration' => $demande->date_fin,
                        'statut' => 'generated',
                        'cachet' => $dg?->cachet->cachet ?? '',
                        'nom_signataire' => $dg?->signature->nom ?? '',
                        'signature_dg' => $dg?->signature->signature ?? '',
                        'signature_dta' => $dta?->signature->signature ?? '',
                        'signature_srta' => $srta?->signature->signature ?? '',
                    ], function () use ($prefix, $currentYear) {
                        $lastCode = Autorisation::where('code_autorisation', 'like', "{$prefix}-%{$currentYear}")->latest()->first();
                        $sequenceNumber = $lastCode && preg_match('/-(\d{4})-/', $lastCode->code_autorisation, $matches) ? (int) $matches[1] + 1 : 1;
                        while (Autorisation::where('code_autorisation', "{$prefix}-" . str_pad($sequenceNumber, 4, '0', STR_PAD_LEFT) . "-{$currentYear}")->exists()) {
                            $sequenceNumber++;
                        }
                        return "{$prefix}-" . str_pad($sequenceNumber, 4, '0', STR_PAD_LEFT) . "-{$currentYear}";
                    });

                    // Notifications
                    foreach ([$demande->user, $dta] as $user) {
                        if ($user && !empty($user->whatsapp)) {
                            $notificationService->sendApplicationActionRequired(
                                demandeNumber: $demande->code,
                                demandeType: $demande->type->libelle,
                                recipientRole: $user->hasRole('dta') ? 'DTA' : 'DEMANDEUR',
                                recipientPhone: $user->whatsapp,
                                actionType: 'validated',
                                applicantName: $demande->user->demandeur->np,
                            );
                        }
                    }
                    break;

                case 'dta_valider':
                    // Seul le DTA peut renseigner le numéro d'autorisation annulée/remplacée
                    if ($request->filled('autorisation_annulee')) {
                        $demande->update(['autorisation_annulee' => $request->input('autorisation_annulee')]);
                    }

                    // DTA valide la demande pour signature DG
                    if ($dg && !empty($dg->whatsapp)) {
                        $notificationService->sendDTAValidationForDGSignatureNotification($demande, $dg);
                    }
                    break;

                case 'dg_valider':
                case 'dta_dg_valider':
                    $typeVolId = intval($request->input('type_vol_id'));

                    // Vérifie qu'aucune autorisation n'a déjà été délivrée pour cette demande
                    $this->assertNoExistingAutorisation($demandeId);

                    // Cas avec paiement
                    if ($demande->type->id === 2 && in_array($typeVolId, [1, 2, 5, 8, 14])) {
                        $montant = 0;
                        foreach ($demande->avions as $avion) {
                            if ($typeVolId === 1) {
                                $montant += 50000;
                            } elseif (in_array($typeVolId, [2, 5, 8, 14])) {
                                $montant += $avion->type->capacite <= 19 ? 30000 : 50000;
                            }
                        }

                        PaiementAutorisation::create([
                            'reference' => substr('PA-' . strtoupper(uniqid('', true)), 0, 10),
                            'demande_autorisation_id' => $demandeId,
                            'user_id' => $demande->user_id,
                            'montant_total' => $montant,
                            'statut' => 'on_hold',
                            'cachet_dg' => $dg?->cachet->cachet ?? '',
                            'signature_dg' => $dg?->signature->signature ?? '',
                            'dg_signataire' => $dg?->signature->nom ?? '',
                            'signature_daf' => 'sc/MLR1MEI0ZUQfbY5Tjqs346vnP6mTXDr7Yxil6rIH.png',
                            'daf_signataire' => 'Ahmed Ould Abdallah',
                        ]);

                        $actionType = 'payment';
                    }
                    // Cas sans paiement (autorisation directe)
                    // Type 2 (SURVOL ET ATTERRISSAGE) hors vols commerciaux : pas de facture
                    // (maintenance, convoyage, escale technique, évacuation sanitaire, etc.),
                    // l'autorisation est générée directement, comme pour un survol.
                    else if (in_array($demande->type->id, [1, 2, 3, 4])) {
                        //$prefix = strtoupper($request->type_autorisation) === 'SURVOL' ? 'SUR' : 'SAT';
                        $prefix = match (strtoupper($request->type_autorisation)) {
                            'SURVOL' => 'SUR',
                            'SURVOL ET ATTERRISSAGE' => 'SAT',
                            'BLOCK PERMIT' => 'BLP',
                            'TRANSPORT DÉPOUILLE MORTELLE' => 'ADM',
                            default => 'SUR',
                        };
                        $currentYear = now()->format('y');

                        $this->createAutorisationOrRetry([
                            'demande_id' => $demandeId,
                            'date_delivrance' => $demande->date_debut,
                            'date_expiration' => $demande->date_fin,
                            'statut' => 'generated',
                            'cachet' => $dg?->cachet->cachet ?? '',
                            'nom_signataire' => $dg?->signature->nom ?? '',
                            'signature_dg' => $dg?->signature->signature ?? '',
                            'signature_dta' => $dta?->signature->signature ?? '',
                            'signature_srta' => $srta?->signature->signature ?? '',
                        ], function () use ($prefix, $currentYear) {
                            $lastCode = Autorisation::where('code_autorisation', 'like', "{$prefix}-%{$currentYear}")->latest()->first();
                            $sequenceNumber = $lastCode && preg_match('/-(\d{4})-/', $lastCode->code_autorisation, $matches) ? (int) $matches[1] + 1 : 1;
                            while (Autorisation::where('code_autorisation', "{$prefix}-" . str_pad($sequenceNumber, 4, '0', STR_PAD_LEFT) . "-{$currentYear}")->exists()) {
                                $sequenceNumber++;
                            }
                            return "{$prefix}-" . str_pad($sequenceNumber, 4, '0', STR_PAD_LEFT) . "-{$currentYear}";
                        });

                        $actionType = 'validated';
                    } else if (in_array($demande->type->id, [5, 6, 7])) {

                        $currentYear = now()->year;

                        $this->createAutorisationOrRetry([
                            'demande_id' => $demandeId,
                            'date_delivrance' => $demande->date_debut,
                            'date_expiration' => $demande->date_fin,
                            'statut' => 'generated',
                            'cachet' => $dg?->cachet->cachet ?? '',
                            'nom_signataire' => $dg?->signature->nom ?? '',
                            'signature_dg' => $dg?->signature->signature ?? '',
                            'signature_dta' => $dta?->signature->signature ?? '',
                            'signature_srta' => $srta?->signature->signature ?? '',
                        ], function () use ($currentYear) {
                            // Numéros de séquence déjà utilisés cette année (format NNNN/AAAA)
                            $existingSequences = [];
                            foreach (Autorisation::where('code_autorisation', 'like', "%/{$currentYear}")->pluck('code_autorisation') as $existingCode) {
                                if (preg_match('/^(\d{4})\/\d{4}$/', $existingCode, $matches)) {
                                    $existingSequences[] = (int) $matches[1];
                                }
                            }

                            $nextAvailable = 1;
                            while (in_array($nextAvailable, $existingSequences, true)) {
                                $nextAvailable++;
                            }

                            return str_pad($nextAvailable, 4, '0', STR_PAD_LEFT) . "/{$currentYear}";
                        });

                        $actionType = 'validated';
                    } else {
                        // Aucune branche ne couvre ce cas : un message explicite vaut mieux
                        // qu'une variable indéfinie qui masque l'absence de facture et d'autorisation.
                        throw new \Exception("Type de demande non pris en charge pour la validation DG.");
                    }

                    // Notifications
                    foreach ([$demande->user, $dta] as $user) {
                        if ($user && !empty($user->whatsapp)) {
                            $notificationService->sendApplicationActionRequired(
                                demandeNumber: $demande->code,
                                demandeType: $demande->type->libelle,
                                recipientRole: $user->hasRole('dta') ? 'DTA' : 'DEMANDEUR',
                                recipientPhone: $user->whatsapp,
                                actionType: $actionType,
                                applicantName: $demande->user->demandeur->np,
                            );
                        }
                    }
                    break;

                case 'dta_demande_reverif':
                    // La DTA renvoie le dossier à la SRTA pour une revérification :
                    // on défait la validation SRTA/service et les validations de lignes,
                    // en conservant les annotations (DG/DTA) et les validations des directions.
                    if (!auth()->user()?->hasRole('dta')) {
                        throw new \Exception('Action non autorisée.');
                    }

                    $motifReverif = trim((string) $request->input('motif'));
                    if ($motifReverif === '') {
                        throw new \Exception("Le motif de la revérification est obligatoire.");
                    }

                    $state = $demande->etatDemande()->firstOrCreate([]);
                    $state->update([
                        'srta_valider'         => false,
                        'service_valider'      => false,
                        'service_tout_valider' => false,
                        'dta_valider'          => false,
                        'dta_demande_reverif'  => true,
                    ]);

                    // Réinitialise la validation ligne par ligne pour que la SRTA reprenne le dossier
                    foreach (['avions', 'vols', 'equipe', 'fret', 'personnes', 'mdns', 'receivingParties', 'documents'] as $rel) {
                        $demande->$rel()->update(['valider' => null, 'motif' => null]);
                    }

                    $demande->update([
                        'statut'        => 'in_progress',
                        'reverif_motif' => $motifReverif,
                    ]);

                    EtatDemandeAutorisation::updateGlobalStatus($demande->id);

                    // Notification à la SRTA (admin)
                    if ($srta && !empty($srta->whatsapp)) {
                        $notificationService->sendDTAReverificationRequestNotification($demande, $srta, $motifReverif);
                    }

                    Activity::log("dta_demande_reverif: {$motifReverif}", $demande->id);

                    DB::commit();
                    return redirect()->back()->with('success', 'Dossier renvoyé à la SRTA pour revérification.');

                case 'reset_to_dta_stage':
                    // Le DTA peut remettre la demande au point où il doit l'annoter,
                    // comme si le DG venait de l'annoter (défait toute annotation/validation ultérieure).
                    if (!auth()->user()?->hasRole('dta')) {
                        throw new \Exception('Action non autorisée.');
                    }

                    $state = $demande->etatDemande()->firstOrCreate([]);
                    $state->update([
                        'compagnie_cree_demande' => true,
                        'dg_rejeter'             => false,
                        'dta_rejeter'            => false,
                        'dta_annoter'            => false,
                        'service_annoter'        => false,
                        'service_raturer'        => false,
                        'dsv_valider'            => false,
                        'dsna_valider'           => false,
                        'dsad_valider'           => false,
                        'service_valider'        => false,
                        'srta_valider'           => false,
                        'service_tout_valider'   => false,
                        'dta_valider'            => false,
                        'dg_valider'             => false,
                        'dta_dg_valider'         => false,
                        'daf_demande_pay'        => false,
                        'compagnie_payer'        => false,
                        'daf_confirme_pay'       => false,
                        'service_envoyer'        => false,
                        'dta_notifier'           => false,
                    ]);

                    $demande->update([
                        'dsv_motif' => null,
                        'dsna_motif' => null,
                        'dsad_motif' => null,
                        'dg_motif' => null,
                        'dta_motif' => null,
                    ]);

                    EtatDemandeAutorisation::updateGlobalStatus($demande->id);

                    $motifReset = $request->input('motif');
                    Activity::log($motifReset ? "reset_to_dta_stage: {$motifReset}" : 'reset_to_dta_stage', $demande->id);

                    DB::commit();
                    return redirect()->back()->with('success', 'Demande remise au stade DTA.');

                case 'reset_to_admin_stage':
                    // L'admin (SRTA) peut remettre la demande à l'étape d'annotation admin,
                    // en repartant de dg_annoter_admin (défait toute annotation/validation ultérieure).
                    if (!auth()->user()?->hasRole('admin')) {
                        throw new \Exception('Action non autorisée.');
                    }

                    $state = $demande->etatDemande()->firstOrCreate([]);
                    $state->update([
                        'compagnie_cree_demande'     => true,
                        'compagnie_rectifie_demande' => false,
                        'dg_annoter'                 => false,
                        'dg_annoter_admin'           => true,
                        'dta_dg_annoter'             => false,
                        'dg_rejeter'                 => false,
                        'dta_annoter'                => false,
                        'dta_rejeter'                => false,
                        'service_annoter'            => false,
                        'service_raturer'            => false,
                        'dsv_valider'                => false,
                        'dsna_valider'               => false,
                        'dsad_valider'               => false,
                        'service_valider'            => false,
                        'srta_valider'               => false,
                        'service_tout_valider'       => false,
                        'dta_valider'                => false,
                        'dg_valider'                 => false,
                        'dta_dg_valider'             => false,
                        'daf_demande_pay'            => false,
                        'compagnie_payer'            => false,
                        'daf_confirme_pay'           => false,
                        'service_envoyer'            => false,
                        'dta_notifier'               => false,
                    ]);

                    $demande->update([
                        'dsv_motif' => null,
                        'dsna_motif' => null,
                        'dsad_motif' => null,
                        'dg_motif' => null,
                        'dta_motif' => null,
                    ]);

                    EtatDemandeAutorisation::updateGlobalStatus($demande->id);

                    $motifReset = $request->input('motif');
                    Activity::log($motifReset ? "reset_to_admin_stage: {$motifReset}" : 'reset_to_admin_stage', $demande->id);

                    DB::commit();
                    return redirect()->back()->with('success', 'Demande remise au stade Admin.');
            }

            // Mise à jour de l'état
            EtatDemandeAutorisation::updateState(
                $demandeId,
                $validated['action'],
                auth()->id(),
                $validated['is_approved'] ?? false,
                $validated['is_rejected'] ?? false
            );

            Activity::log($validated['action'], $demandeId);
            DB::commit();

            return redirect()->back()->with('success', 'État mis à jour avec succès');
        } catch (\Exception $e) {
            DB::rollBack();
            //\Log::error('Erreur updateDemandeState: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Erreur: ' . $e->getMessage());
        }
    }

    /**
     * Vérifie que l'utilisateur connecté a le droit de déclencher cette action
     * de workflow sur cette demande. Auparavant, seule l'UI (visibilité des
     * boutons) empêchait un rôle non concerné d'appeler /update-state avec
     * n'importe quelle action de la liste blanche.
     */
    private function authorizeWorkflowAction(string $action, DemandeAutorisation $demande): void
    {
        $user = auth()->user();

        if (!$user) {
            throw new \Exception('Action non autorisée.');
        }

        // Actions réservées à la compagnie propriétaire du dossier (un admin peut agir en support)
        if (in_array($action, ['compagnie_cree_demande', 'compagnie_rectifie_demande', 'compagnie_payer'])) {
            if ((int) $demande->user_id !== (int) $user->id && !$user->hasRole('admin')) {
                throw new \Exception('Action non autorisée.');
            }
            return;
        }

        $rolesByAction = [
            'dg_annoter'            => ['dg'],
            'dg_annoter_admin'      => ['dg'],
            'dg_rejeter'            => ['dg'],
            'dg_valider'            => ['dg'],

            'dta_dg_annoter'        => ['dta'],
            'dta_annoter'           => ['dta'],
            'dta_annoter_admin'     => ['dta'],
            'dta_rejeter'           => ['dta'],
            'dta_notifier'          => ['dta'],
            'dta_valider'           => ['dta'],
            'dta_dg_valider'        => ['dta'],
            'service_tout_valider'  => ['dta'],
            'reset_to_dta_stage'    => ['dta'],
            'dta_demande_reverif'   => ['dta'],

            'service_annoter'       => ['dta', 'admin'],
            'service_raturer'       => ['dta', 'admin'],
            'service_valider'       => ['dta', 'admin'],
            'srta_valider'          => ['admin'],
            'service_envoyer'       => ['dta', 'admin'],
            'reset_to_admin_stage'  => ['admin'],

            'dsv_valider'           => ['dsv'],
            'dsv_verificateur_valider' => ['dsv_verificateur'],
            'dsna_valider'          => ['dsna'],
            'dsad_valider'          => ['dsad'],
            'dsf_valider'           => ['dsf'],

            'daf_confirme_pay'      => ['daf'],
        ];

        $allowedRoles = $rolesByAction[$action] ?? null;

        if ($allowedRoles === null || !$user->hasAnyRole($allowedRoles)) {
            throw new \Exception('Action non autorisée pour votre rôle.');
        }
    }

    /**
     * Empêche la génération d'une nouvelle autorisation lorsqu'une autorisation
     * a déjà été délivrée pour cette demande (numéro déjà attribué).
     */
    private function assertNoExistingAutorisation($demandeId): void
    {
        $existante = Autorisation::where('demande_id', $demandeId)->first();

        if ($existante) {
            throw new \Exception(
                "Une autorisation (n° {$existante->code_autorisation}) existe déjà pour cette demande. "
                . "Impossible d'en générer une nouvelle."
            );
        }
    }

    /**
     * Crée une Autorisation en générant son code_autorisation via $generateCode (rappelé à
     * chaque tentative, donc doit relire l'état courant de la table à chaque appel).
     *
     * La génération du code (lire le dernier numéro puis l'incrémenter) n'est pas atomique :
     * deux validations proches dans le temps (double-clic, deux onglets...) peuvent lire le
     * même "dernier numéro" avant que l'une des deux n'ait inséré, provoquant une violation
     * de la contrainte unique `code_autorisation` (SQLSTATE 23000 / erreur MySQL 1062). Plutôt
     * que de laisser planter la requête, on intercepte ce cas précis et on réessaie avec un
     * nouveau code — la table `autorisations` étant en MyISAM (pas de transactions/verrous de
     * ligne, voir la note db-legacy-myisam-tables), c'est la seule protection fiable possible.
     */
    private function createAutorisationOrRetry(array $data, callable $generateCode, int $maxAttempts = 5): Autorisation
    {
        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $data['code_autorisation'] = $generateCode();

            try {
                return Autorisation::create($data);
            } catch (\Illuminate\Database\QueryException $e) {
                $isDuplicateCode = (int) ($e->errorInfo[1] ?? 0) === 1062
                    && str_contains($e->getMessage(), 'code_autorisation');

                if (!$isDuplicateCode || $attempt === $maxAttempts) {
                    throw $e;
                }

                Log::warning("Code d'autorisation '{$data['code_autorisation']}' déjà pris (tentative {$attempt}/{$maxAttempts}), nouvelle génération.");
            }
        }
    }

    /**
     * Modifier le numéro d'une autorisation déjà délivrée.
     * Réservé à la DTA et à l'Administrateur (SRTA). Le numéro doit rester unique.
     */
    public function updateAutorisationNumero(Request $request, Autorisation $autorisation)
    {
        if (!auth()->user()?->hasAnyRole(['dta', 'admin'])) {
            abort(403, 'Action non autorisée pour votre rôle.');
        }

        $request->merge([
            'code_autorisation' => trim((string) $request->input('code_autorisation')),
        ]);

        $validated = $request->validate([
            'code_autorisation' => [
                'required', 'string', 'max:50',
                Rule::unique('autorisations', 'code_autorisation')->ignore($autorisation->id),
            ],
        ], [
            'code_autorisation.required' => "Le numéro d'autorisation est obligatoire.",
            'code_autorisation.unique'   => "Ce numéro d'autorisation est déjà utilisé par une autre autorisation.",
        ]);

        $ancienNumero = $autorisation->code_autorisation;
        $nouveauNumero = $validated['code_autorisation'];

        if ($nouveauNumero === $ancienNumero) {
            return redirect()->back()->with('warning', "Le numéro d'autorisation est inchangé.");
        }

        $autorisation->update(['code_autorisation' => $nouveauNumero]);

        Activity::log(
            "autorisation_numero_modifie: {$ancienNumero} -> {$nouveauNumero}",
            $autorisation->demande_id
        );

        return redirect()->back()->with('success', "Numéro d'autorisation modifié avec succès ({$ancienNumero} → {$nouveauNumero}).");
    }

    /**
     * Store a newly created deceased person.
     */
    public function storeDeceasedPerson(Request $request)
    {
        $request->validate([
            'demande_autorisation_id' => 'required|exists:demande_autorisations,id',
            'nom_prenom' => 'required|string|max:255',
            'numero_passport' => 'nullable|string|max:50',
            'justificatif' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048'
        ]);

        $data = $request->all();

        if ($request->hasFile('justificatif')) {
            $file = $request->file('justificatif');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads'), $filename);
            $data['justificatif'] = $filename;
        }

        $personne = PersonneDeces::create($data);

        return response()->json(['success' => true, 'data' => $personne]);
    }

    /**
     * Update the specified deceased person.
     */
    public function updateDeceasedPerson(Request $request, $id)
    {
        $personne = PersonneDeces::findOrFail($id);

        $request->validate([
            'nom_prenom' => 'required|string|max:255',
            'numero_passport' => 'nullable|string|max:50',
            'justificatif' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048'
        ]);

        $data = $request->all();

        if ($request->hasFile('justificatif')) {
            // Delete old file if exists
            if ($personne->justificatif && file_exists(public_path('uploads/' . $personne->justificatif))) {
                unlink(public_path('uploads/' . $personne->justificatif));
            }

            $file = $request->file('justificatif');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads'), $filename);
            $data['justificatif'] = $filename;
        }

        $data['valider'] = 1;
        $data['motif'] = null;

        $personne->update($data);

        return response()->json(['success' => true, 'data' => $personne]);
    }

    /**
     * Remove the specified deceased person.
     */
    public function destroyDeceasedPerson($id)
    {
        $personne = PersonneDeces::findOrFail($id);

        // Delete file if exists
        if ($personne->justificatif && file_exists(public_path('uploads/' . $personne->justificatif))) {
            unlink(public_path('uploads/' . $personne->justificatif));
        }

        $personne->delete();

        return response()->json(['success' => true]);
    }
    //
    // Section Équipage

    /**
     * Ajouter un membre d'équipage
     */
    public function storeEquipe(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'demande_autorisation_id' => 'required|exists:demande_autorisations,id',
            //'nom' => 'required|string|max:255',
            //'prenom' => 'required|string|max:255',
            //'age' => 'required|integer|min:18|max:70',
            'fonction' => 'required|in:pilot,copilot,mechanic,steward,hostess',
            //'email' => 'required|email',
            'licence_numero' => 'nullable|string',
            'licence_expiration' => 'nullable|date',
            'justificatif' => 'nullable|file|mimes:pdf',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        $data = $request->except('justificatif');

        if ($request->hasFile('justificatif')) {
            $path = $request->file('justificatif')->store('equipes');
            $data['justificatif'] = $path;
        }

        $membre = EquipeVol::create($data);


        return response()->json($membre, 201);
    }

    /**
     * Mettre à jour un membre d'équipage
     */
    public function updateEquipe(Request $request, $id)
    {

        $membre = EquipeVol::findOrFail($id);

        $validator = Validator::make($request->all(), [
            //'nom' => 'required|string|max:255',
            //'prenom' => 'required|string|max:255',
            //'age' => 'required|integer|min:18|max:70',
            'fonction' => 'required|in:pilot,copilot,mechanic,steward,hostess',
            //'email' => 'required|email',
            'licence_numero' => 'nullable|string',
            'licence_expiration' => 'nullable|date',
            'justificatif' => 'nullable|file|mimes:pdf',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        $data = $request->except('justificatif');

        if ($request->hasFile('justificatif')) {
            $path = $request->file('justificatif')->store('equipes');
            $data['justificatif'] = $path;
        }
        $data['valider'] = 1;
        $data['motif'] = null;
        $membre->update($data);

        return response()->json($membre);
    }

    /**
     * Supprimer un membre d'équipage
     */
    public function destroyEquipe($id)
    {
        $membre = EquipeVol::findOrFail($id);
        $membre->delete();

        return response()->json(null, 204);
    }

    // Section Fret

    /**
     * Ajouter un fret
     */
    public function storeFret(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'demande_autorisation_id' => 'required|exists:demande_autorisations,id',
            'nature' => 'required|in:normal,dangerous,perishable,living,depouille_mortelle',
            'poids' => 'nullable|numeric|min:0',
            'numero_waybill' => 'nullable|string',
            'expediteur' => 'nullable|string',
            'destinataire' => 'nullable|string',
            'instructions_speciales' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $fret = FretVol::create($request->all());

        return response()->json($fret, 201);
    }

    /**
     * Mettre à jour un fret
     */
    public function updateFret(Request $request, $id)
    {
        $fret = FretVol::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'nature' => 'required|in:normal,dangerous,perishable,living,depouille_mortelle',
            'poids' => 'nullable|numeric|min:0',
            'numero_waybill' => 'nullable|string',
            'expediteur' => 'nullable|string',
            'destinataire' => 'nullable|string',
            'instructions_speciales' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }



        $fret->update(array_merge($request->all(), ['valider' => 1, 'motif' => null]));

        return response()->json($fret);
    }

    /**
     * Supprimer un fret
     */
    public function destroyFret($id)
    {
        $fret = FretVol::findOrFail($id);
        $fret->delete();

        return response()->json(null, 204);
    }



    // Section Receiving Parties

    /**
     * Ajouter un contact receiving party
     */
    public function storeReceivingParty(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'demande_autorisation_id' => 'required|exists:demande_autorisations,id',
            'nom_contact' => 'required|string|max:255',
            'telephone_contact' => 'required|string|max:20',
            'email_contact' => 'nullable|email',
            'fonction_contact' => 'nullable|string',
            'autres_renseignements' => 'nullable|string',
            'piece_identite' => 'nullable|file|mimes:pdf,jpg,png|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $request->except('piece_identite');

        if ($request->hasFile('piece_identite')) {
            $path = $request->file('piece_identite')->store('receiving_parties');
            $data['piece_identite_path'] = $path;
        }

        $party = ReceivingParty::create($data);

        return response()->json($party, 201);
    }

    /**
     * Mettre à jour un contact receiving party
     */
    public function updateReceivingParty(Request $request, $id)
    {
        $party = ReceivingParty::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'nom_contact' => 'required|string|max:255',
            'telephone_contact' => 'required|string|max:20',
            'email_contact' => 'nullable|email',
            'fonction_contact' => 'nullable|string',
            'autres_renseignements' => 'nullable|string',
            'piece_identite' => 'nullable|file|mimes:pdf,jpg,png|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $request->except('piece_identite');

        if ($request->hasFile('piece_identite')) {
            // Supprimer l'ancien fichier s'il existe
            if ($party->piece_identite_path) {
                Storage::delete($party->piece_identite_path);
            }

            $path = $request->file('piece_identite')->store('receiving_parties');
            $data['piece_identite_path'] = $path;
        }
        $data['valider'] = 1;
        $data['motif'] = null;

        $party->update($data);

        return response()->json($party);
    }

    /**
     * Supprimer un contact receiving party
     */
    public function destroyReceivingParty($id)
    {
        $party = ReceivingParty::findOrFail($id);

        // Supprimer le fichier associé s'il existe
        if ($party->piece_identite_path) {
            Storage::delete($party->piece_identite_path);
        }

        $party->delete();

        return response()->json(null, 204);
    }

    // Section Assistance Escale

    /**
     * Enregistrer ou mettre à jour les informations d'assistance
     */
    public function storeAssistance(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'demande_autorisation_id' => 'required|exists:demande_autorisations,id',
            'structure_assistance' => 'nullable|string',
            'etat_pea' => 'nullable|string',
            'renseignements_divers' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Mise à jour ou création
        $assistance = AssistanceEscalePea::updateOrCreate(
            ['demande_autorisation_id' => $request->demande_autorisation_id],
            $request->all()
        );

        return response()->json($assistance, 200);
    }

    // Section Documents

    /**
     * Ajouter ou mettre à jour des documents
     */
    public function storeDocuments(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'demande_autorisation_id' => 'required|exists:demande_autorisations,id',
            'type_document_id' => 'required|array',
            'type_document_id.*' => 'required|exists:type_document_autorisations,id',
            'pieces' => 'required|array',
            'pieces.*' => 'required|file|mimes:pdf|max:10240',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $demandeAutorisation = DemandeAutorisation::findOrFail($request->demande_autorisation_id);

        foreach ($request->type_document_id as $index => $typeDocumentId) {
            // Vérifier si un document de ce type existe déjà
            $existingDocument = $demandeAutorisation->documents()
                ->where('type_document_id', $typeDocumentId)
                ->first();

            if ($request->hasFile('pieces.' . $index)) {
                $file = $request->file('pieces.' . $index);

                if ($existingDocument) {
                    // Supprimer l'ancien fichier
                    if (Storage::exists('uploads/' . $existingDocument->url)) {
                        Storage::delete('uploads/' . $existingDocument->url);
                    }

                    // Mettre à jour le document existant
                    $path = $file->store('documents');
                    $existingDocument->update([
                        'url' => basename($path),
                        'updated_at' => now()
                    ]);
                } else {
                    // Créer un nouveau document
                    $path = $file->store('documents');
                    $demandeAutorisation->documents()->create([
                        'type_document_id' => $typeDocumentId,
                        'url' => basename($path)
                    ]);
                }
            }
        }

        return response()->json([
            'message' => 'Documents uploadés avec succès',
            'documents' => $demandeAutorisation->fresh()->documents
        ], 201);
    }

    /**
     * Supprimer un document spécifique
     */
    public function destroyDocument($id)
    {
        $document = DocumentAutorisation::findOrFail($id);

        // Supprimer le fichier physique
        if (Storage::exists('uploads/' . $document->url)) {
            Storage::delete('uploads/' . $document->url);
        }

        $document->delete();

        return response()->json([
            'message' => 'Document supprimé avec succès'
        ], 200);
    }

    /**
     * Remplacer un document spécifique
     */
    public function updateDocument(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'piece' => 'required|file|mimes:pdf|max:10240',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $document = DocumentAutorisation::findOrFail($id);

        // Supprimer l'ancien fichier
        if (Storage::exists('uploads/' . $document->url)) {
            Storage::delete('uploads/' . $document->url);
        }

        // Uploader le nouveau fichier
        $path = $request->file('piece')->store('documents');
        $document->update([
            'url' => basename($path),
            'valider' => 1,
            'motif' => null,
            'updated_at' => now()
        ]);

        return response()->json([
            'message' => 'Document mis à jour avec succès',
            'document' => $document->fresh()
        ], 200);
    }

    /**
     * Récupérer les documents requis pour un type de demande
     */
    public function getRequiredDocuments($typeDemandeId)
    {
        $documents = TypeDocument::where('type_demande_id', $typeDemandeId)->get();
        return response()->json($documents);
    }
    public function destroy($id)
    {
        $demandeAutorisation = DemandeAutorisation::with('etatDemande')->findOrFail($id);

        if ($demandeAutorisation->etatDemande && $demandeAutorisation->etatDemande->compagnie_cree_demande) {
            return redirect()->back()->with('error', __('trans.demande_delete_closed_error'));
        }

        $demandeAutorisation->delete();
        return redirect()->back()->with('success', __('trans.deleted_successfully'));
    }

    public function sendAuthorizationEmail(Autorisation $autorisation, $recipients)
    {
        foreach ($recipients as $recipient) {
            Mail::to($recipient)->queue(new SendFlightAuthorization($autorisation));
        }
    }

    /**
     * Envoyer des notifications par email et/ou WhatsApp
     */
    public function sendNotifications(Request $request, $id)
    {
        $demande = DemandeAutorisation::findOrFail($id);
        $autorisation = $demande->autorisation($id);
        $notificationService = app(DtaAutorisationNotificationService::class);
        try {
            // Validation des données
            $validator = Validator::make($request->all(), [
                'email_recipients' => 'nullable|array',
                'email_recipients.*' => 'email',
                'whatsapp_recipients' => 'nullable|array',
                'whatsapp_recipients.*' => 'regex:/^\+[0-9]{8,15}$/'
            ], [
                'email_recipients.*.email' => __('trans.invalid_email_format'),
                'whatsapp_recipients.*.regex' => __('trans.invalid_phone_format')
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()
                ], 422);
            }

            $emailRecipients = $request->input('email_recipients', []);
            $whatsappRecipients = $request->input('whatsapp_recipients', []);


            // Vérifier qu'il y a au moins un destinataire
            if ((empty($emailRecipients)) && (empty($whatsappRecipients))) {
                return response()->json([
                    'success' => false,
                    'message' => __('trans.select_at_least_one_recipient')
                ], 422);
            }

            $results = [
                'email_sent' => [],
                'email_failed' => [],
                'whatsapp_sent' => [],
                'whatsapp_failed' => []
            ];

            // Envoi des emails
            $this->sendAuthorizationEmail($autorisation, $emailRecipients);
            /*if (!empty($emailRecipients)) {
                foreach ($emailRecipients as $email) {
                    try {
                        Mail::to($email)->send(new SendFlightAuthorization(
                            $autorisation
                        ));
                        
                        $results['email_sent'][] = $email;
                    } catch (\Exception $e) {
                        
                        $results['email_failed'][] = $email;
                    }
                }
            }*/

            // Envoi des messages WhatsApp
            if (!empty($whatsappRecipients)) {
                foreach ($whatsappRecipients as $phone) {
                    try {
                        $sent = $notificationService->sendAutorisationNotification($autorisation, $phone);


                        if ($sent) {
                            $results['whatsapp_sent'][] = $phone;
                        } else {
                            $results['whatsapp_failed'][] = $phone;
                        }
                    } catch (\Exception $e) {

                        $results['whatsapp_failed'][] = $phone;
                    }
                }
            }

            // Sauvegarder comme modèle si demandé
            //$this->saveNotificationTemplate($request->subject, );

            // Journaliser l'envoi
            //$this->logNotification($request, $results);




            $successMessage = __('trans.notifications_sent_successfully');
            $successCount = count($results['email_sent']) + count($results['whatsapp_sent']);
            $failedCount = count($results['email_failed']) + count($results['whatsapp_failed']);

            if ($failedCount > 0) {
                $successMessage .= " ($successCount envoyés, $failedCount échoués)";
            }
            $demande->etatDemande->update(
                ['service_envoyer' => true]
            );
            return response()->json([
                'success' => true,
                'message' => $successMessage,
                'data' => $results
            ]);
        } catch (\Exception $e) {


            return response()->json([
                'success' => false,
                'message' => __('trans.error_occurred') . ': ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Sauvegarder un modèle de notification
     */
    private function saveNotificationTemplate($subject, $message)
    {
        // Implémentez la sauvegarde dans la base de données
        // Exemple:
        // NotificationTemplate::create([
        //     'subject' => $subject,
        //     'message' => $message,
        //     'user_id' => auth()->id(),
        // ]);
    }

    /**
     * Journaliser l'envoi de notification
     */
    private function logNotification($request, $results)
    {
        // Implémentez la journalisation
        // Exemple:
        // NotificationLog::create([
        //     'user_id' => auth()->id(),
        //     'email_recipients' => json_encode($request->email_recipients),
        //     'whatsapp_recipients' => json_encode($request->whatsapp_recipients),
        //     'subject' => $request->subject,
        //     'results' => json_encode($results),
        //     'sent_at' => now(),
        // ]);
    }
}
