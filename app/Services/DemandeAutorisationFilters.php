<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Filtres, recherche et pagination des demandes d'autorisation.
 *
 * Décrit uniquement les statuts et les colonnes propres aux autorisations : la
 * recherche libre, la pagination et le mécanisme des filtres de statut sont
 * fournis par ListFilters. Utilisé par l'espace demandeur (liste des demandes
 * et page Factures) et par la liste /dir/demandeAutorisations, afin qu'un seul
 * endroit définisse le comportement des filtres.
 */
final class DemandeAutorisationFilters extends ListFilters
{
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
     * Résout les filtres avancés de la requête, avec les statuts du workflow
     * d'autorisation par défaut.
     *
     * @param  Request            $request
     * @param  array<int, string> $allowedStatuses Statuts acceptés (liste blanche).
     * @return array<string, mixed>
     */
    public function resolve(Request $request, array $allowedStatuses = self::WORKFLOW_STATUSES): array
    {
        return parent::resolve($request, $allowedStatuses);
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
     * {@inheritDoc}
     */
    protected function statusPrecedence(): array
    {
        return self::STATUS_PRECEDENCE;
    }

    /**
     * Le statut « délivrée » ne vient pas d'un indicateur d'état mais de
     * l'existence d'une autorisation rattachée à la demande.
     *
     * {@inheritDoc}
     */
    protected function statusRelation(string $status): ?string
    {
        return $status === 'issued' ? 'autorisationDelivree' : null;
    }

    /**
     * Condition sur les indicateurs booléens d'une ligne d'état.
     *
     * Les colonnes reproduisent volontairement DemandeAutorisation::
     * getEtatWorkflowAttribute() (et non updateGlobalStatus()), afin que le
     * filtre corresponde exactement au badge affiché.
     *
     * {@inheritDoc}
     */
    protected function statusCondition(string $status): \Closure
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
}
