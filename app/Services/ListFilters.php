<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Mécanismes génériques de recherche, de filtrage et de pagination des listes
 * de demandes.
 *
 * Les services concrets (DemandeAutorisationFilters, DemandeLicenceFilters) ne
 * décrivent plus que ce qui leur est propre : la précédence de leurs statuts et
 * la condition SQL de chacun. Tout le reste — lecture des paramètres de l'URL,
 * recherche libre, pagination — est défini ici une seule fois.
 */
abstract class ListFilters
{
    /** Options de pagination proposées dans les listes (liste blanche). */
    public const PER_PAGE_OPTIONS = [10, 25, 50, 100];

    /** Nombre de lignes affichées par défaut. */
    public const PER_PAGE_DEFAULT = 25;

    /**
     * Statuts de la liste, du plus avancé au moins avancé : un statut exclut
     * tous ceux qui le précèdent, afin que le filtre corresponde exactement au
     * badge affiché.
     *
     * @return array<int, string>
     */
    abstract protected function statusPrecedence(): array;

    /**
     * Condition SQL d'un statut, évaluée sur la ligne de l'état de la demande.
     *
     * @param  string $status
     * @return \Closure
     */
    abstract protected function statusCondition(string $status): \Closure;

    /**
     * Relation dont l'existence suffit à établir le statut (ex. une autorisation
     * délivrée), si ce statut n'est pas porté par un indicateur d'état.
     *
     * @param  string $status
     * @return string|null
     */
    protected function statusRelation(string $status): ?string
    {
        return null;
    }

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
    protected function escapeLike(string $term): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
    }

    /**
     * Extrait et normalise l'ensemble des filtres avancés de la requête.
     *
     * @param  Request            $request
     * @param  array<int, string> $allowedStatuses Statuts acceptés (liste blanche).
     * @return array{typeIds: array<int, int>, flightTypeIds: array<int, int>, statuses: array<int, string>, dateFrom: string|null, dateTo: string|null}
     */
    public function resolve(Request $request, array $allowedStatuses): array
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
     * Compte les filtres avancés réellement renseignés, pour le badge du bouton.
     *
     * Chaque liste (type, type de vol, type de licence, statut) compte pour un
     * filtre, et chaque borne de date compte pour un filtre. Les clés absentes
     * de la liste concernée sont ignorées.
     *
     * @param  array<string, mixed> $filters Filtres normalisés (voir resolve()).
     * @return int
     */
    public function countActiveFilters(array $filters): int
    {
        $values = [
            $filters['typeIds'] ?? [],
            $filters['flightTypeIds'] ?? [],
            $filters['licenceTypeIds'] ?? [],
            $filters['statuses'] ?? [],
            $filters['dateFrom'] ?? null,
            $filters['dateTo'] ?? null,
        ];

        return count(array_filter($values, fn ($value) => $value !== [] && $value !== null));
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
    protected function applyStatusFilter(Builder $query, array $statuses): void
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
     * indicateurs d'état (et, le cas échéant, d'une relation), en respectant la
     * précédence du badge.
     *
     * @param  Builder $query
     * @param  string  $status
     * @return void
     */
    private function applySingleStatusCondition(Builder $query, string $status): void
    {
        $precedence = $this->statusPrecedence();
        $position = array_search($status, $precedence, true);

        // Les statuts plus avancés ont la priorité dans le badge : ils sont
        // exclus pour qu'une demande ne ressorte que sous son statut réel.
        $higherStatuses = $status === 'draft'
            ? $precedence
            : ($position === false ? [] : array_slice($precedence, 0, $position));

        $this->excludeStatuses($query, $higherStatuses);

        $relation = $this->statusRelation($status);

        if ($relation !== null) {
            $query->whereHas($relation);
        } elseif ($status !== 'draft') {
            $query->whereHas('etatDemande', $this->statusCondition($status));
        }
    }

    /**
     * Exclut les demandes appartenant à un statut plus avancé.
     *
     * @param  Builder            $query
     * @param  array<int, string> $statuses
     * @return void
     */
    private function excludeStatuses(Builder $query, array $statuses): void
    {
        $etatConditions = [];

        foreach ($statuses as $status) {
            $relation = $this->statusRelation($status);

            if ($relation !== null) {
                $query->whereDoesntHave($relation);
                continue;
            }

            $etatConditions[] = $this->statusCondition($status);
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
     * Normalise une liste d'identifiants issue de la requête.
     *
     * Accepte une valeur scalaire ou un tableau, ignore tout ce qui n'est pas
     * un entier positif et déduplique le résultat.
     *
     * @param  mixed $value
     * @return array<int, int>
     */
    protected function resolveIdList($value): array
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
    protected function resolveStatusList($value, array $allowed): array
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
    protected function resolveDate($value): ?string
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
    protected function normalizeDateRange(?string $dateFrom, ?string $dateTo): array
    {
        if ($dateFrom !== null && $dateTo !== null && $dateFrom > $dateTo) {
            return [$dateTo, $dateFrom];
        }

        return [$dateFrom, $dateTo];
    }
}
