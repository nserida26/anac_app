<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Filtres, recherche et pagination des demandes d'autorisation.
 *
 * Centralise la lecture des paramètres de l'URL, leur application en base et
 * les données du formulaire de filtres. Utilisé par l'espace demandeur (liste
 * des demandes et page Factures) et par la liste /dir/demandeAutorisations,
 * afin qu'un seul endroit définisse le comportement des filtres.
 */
final class DemandeAutorisationFilters
{
    /** Options de pagination proposées dans les listes (liste blanche). */
    public const PER_PAGE_OPTIONS = [10, 25, 50, 100];

    /** Nombre de lignes affichées par défaut. */
    public const PER_PAGE_DEFAULT = 25;

    /** Statuts du workflow proposés dans le filtre (ordre d'affichage). */
    public const WORKFLOW_STATUSES = [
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
    public const STATUS_PRECEDENCE = [
        'issued', 'rejected', 'payment_confirmed', 'paid',
        'service_approved', 'under_review', 'submitted',
    ];

    /**
     * Résout le nombre de lignes par page à partir de la requête.
     *
     * Toute valeur absente ou hors liste blanche retombe sur la valeur par défaut.
     *
     * @param  Request $request
     * @return int
     */
    public function resolvePerPage(Request $request): int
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
     * Un seul passage par requête : les listes (demandes et factures)
     * partagent la même lecture des paramètres type/vol/status/from/to.
     *
     * @param  Request            $request
     * @param  array<int, string> $allowedStatuses Statuts acceptés (liste blanche).
     * @return array{typeIds: array<int, int>, flightTypeIds: array<int, int>, statuses: array<int, string>, dateFrom: string|null, dateTo: string|null}
     */
    public function resolve(Request $request, array $allowedStatuses = self::WORKFLOW_STATUSES): array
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
    public function applySearch(Builder $query, string $search, array $columns, array $relations = []): void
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
    public function paginate(Builder $query, Request $request)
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
    public function filterFormData(array $statuses, string $transPrefix): array
    {
        return [
            'type_vols' => \App\Models\TypeVol::all(),
            'type_demande_autorisations' => \App\Models\TypeDemandeAutorisation::all(),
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
     * @param  array<string, mixed> $filters Filtres normalisés (voir resolve()).
     * @return void
     */
    public function applyDemandeFilters(Builder $query, array $filters): void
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
     * @param  array<string, mixed> $filters Filtres normalisés (voir resolve()).
     * @return void
     */
    public function applyPaymentFilters(Builder $query, array $filters): void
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
                ->orWhere('dta_dg_annoter', true)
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
     * @param  array<string, mixed> $filters Filtres normalisés (voir resolve()).
     * @return int
     */
    public function countActiveFilters(array $filters): int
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
}
