<?php

namespace App\Services;

use App\Models\TypeDemande;
use App\Models\TypeLicence;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Filtres, recherche et pagination des demandes de licence.
 *
 * Pendant de DemandeAutorisationFilters pour la liste /user/licences : les
 * filtres sont appliqués en base et restent actifs dans la pagination, de sorte
 * que seules les lignes de la page courante soient chargées.
 */
final class DemandeLicenceFilters extends ListFilters
{
    /** Statuts du workflow proposés dans le filtre (ordre d'affichage). */
    public const WORKFLOW_STATUSES = [
        'draft', 'submitted', 'under_review', 'service_approved',
        'paid', 'payment_confirmed', 'printed', 'rejected',
    ];

    /**
     * Précédence réelle du badge de statut : elle suit
     * Demande::getEtatWorkflowAttribute(). Sert à exclure les statuts plus
     * avancés pour que le filtre corresponde exactement au badge affiché.
     */
    public const STATUS_PRECEDENCE = [
        'printed', 'service_approved', 'payment_confirmed', 'paid',
        'rejected', 'under_review', 'submitted',
    ];

    /** Préfixe de traduction des libellés de statut. */
    private const STATUS_TRANS_PREFIX = 'trans.workflow_status_';

    /**
     * Résout les filtres avancés de la requête, statuts du workflow de licence
     * inclus.
     *
     * @param  Request            $request
     * @param  array<int, string> $allowedStatuses Statuts acceptés (liste blanche).
     * @return array<string, mixed>
     */
    public function resolve(Request $request, array $allowedStatuses = self::WORKFLOW_STATUSES): array
    {
        return parent::resolve($request, $allowedStatuses) + [
            'licenceTypeIds' => $this->resolveIdList($request->query('licence_type', [])),
        ];
    }

    /**
     * Données du formulaire de filtres : référentiels et options de pagination.
     *
     * @return array<string, mixed>
     */
    public function filterFormData(): array
    {
        return [
            'type_demandes' => TypeDemande::all(),
            'type_licences' => TypeLicence::all(),
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'perPageDefault' => self::PER_PAGE_DEFAULT,
            'filterStatuses' => array_map(fn ($status) => [
                'value' => $status,
                'label' => __(self::STATUS_TRANS_PREFIX . $status),
            ], self::WORKFLOW_STATUSES),
        ];
    }

    /**
     * Applique les filtres avancés (type de demande, type de licence, statut du
     * workflow, période) à une requête de demandes de licence.
     *
     * Les listes vides ne filtrent rien : un filtre non renseigné est neutre.
     *
     * @param  Builder              $query
     * @param  array<string, mixed> $filters Filtres normalisés (voir resolve()).
     * @return void
     */
    public function applyLicenceFilters(Builder $query, array $filters): void
    {
        if (($filters['typeIds'] ?? []) !== []) {
            $query->whereIn('type_demande_id', $filters['typeIds']);
        }

        if (($filters['licenceTypeIds'] ?? []) !== []) {
            $query->whereIn('type_licence_id', $filters['licenceTypeIds']);
        }

        if (($filters['statuses'] ?? []) !== []) {
            $this->applyStatusFilter($query, $filters['statuses']);
        }

        $this->applyDateRangeFilter($query, $filters['dateFrom'] ?? null, $filters['dateTo'] ?? null);
    }

    /**
     * Filtre de période appliqué à la date de la demande.
     *
     * Les lignes dont la date est NULL sont exclues dès que la borne
     * correspondante est renseignée (comportement SQL standard).
     *
     * @param  Builder     $query
     * @param  string|null $dateFrom
     * @param  string|null $dateTo
     * @return void
     */
    private function applyDateRangeFilter(Builder $query, ?string $dateFrom, ?string $dateTo): void
    {
        if ($dateFrom !== null) {
            $query->whereDate('date', '>=', $dateFrom);
        }

        if ($dateTo !== null) {
            $query->whereDate('date', '<=', $dateTo);
        }
    }

    /**
     * {@inheritDoc}
     */
    protected function statusPrecedence(): array
    {
        return self::STATUS_PRECEDENCE;
    }

    /**
     * Condition sur les indicateurs booléens d'une ligne d'état.
     *
     * Les colonnes reproduisent volontairement Demande::getEtatWorkflowAttribute()
     * (et non EtatDemande::updateGlobalStatus()), afin que le filtre corresponde
     * exactement au badge affiché.
     *
     * {@inheritDoc}
     */
    protected function statusCondition(string $status): \Closure
    {
        return match ($status) {
            'printed' => fn ($query) => $query->where('pel_licence_valider', true),
            'service_approved' => fn ($query) => $query->where('pel_valider', true),
            'payment_confirmed' => fn ($query) => $query->where('daf_confirme_pay', true),
            'paid' => fn ($query) => $query->where('demandeur_payer', true)
                ->orWhere('compagnie_payer', true),
            'rejected' => fn ($query) => $query->where('dg_rejeter', true)
                ->orWhere('dsv_rejeter', true),
            'under_review' => fn ($query) => $query->where('dg_annoter', true),
            'submitted' => fn ($query) => $query->where('demandeur_cree_demande', true),
            default => fn ($query) => $query->whereRaw('1 = 0'),
        };
    }
}
