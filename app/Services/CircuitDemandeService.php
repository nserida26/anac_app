<?php

namespace App\Services;

use App\Models\Demande;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Demandes des circuits SMA et SLA. Une seule définition du périmètre, partagée
 * par les cartes du tableau de bord et les listes paginées : les compteurs et les
 * tableaux ne peuvent pas diverger.
 */
class CircuitDemandeService
{
    /**
     * Types de demande traités par la section de médecine aéronautique : seuls les
     * renouvellements et prorogations de visite médicale relèvent de la SMA, les
     * autres demandes de licence reviennent à la SLA.
     */
    public const TYPES_SMA = [Demande::TYPE_VISITE_MEDICALE];

    /** Tailles de page autorisées pour les listes. */
    public const PAR_PAGE = [10, 15, 25, 50];

    /** Statuts de traitement acceptés par les filtres. */
    public const STATUTS = ['a_traiter', 'validee'];

    /**
     * Demandes du circuit SMA : renouvellements et prorogations de visite médicale,
     * annotées par le PEL et sorties de l'état « En attente ».
     */
    public function sma(): Builder
    {
        return Demande::query()
            ->whereIn('type_demande_id', self::TYPES_SMA)
            ->where('status', '<>', 'En attente')
            ->whereHas('etatDemande', fn (Builder $etat) => $etat->where('pel_annoter', true));
    }

    /**
     * Demandes du circuit SLA : tout sauf les visites médicales, qui reviennent à
     * la SMA, hors état « En attente ».
     */
    public function sla(): Builder
    {
        return Demande::query()
            ->where('type_demande_id', '<>', Demande::TYPE_VISITE_MEDICALE)
            ->where('status', '<>', 'En attente');
    }

    /**
     * Liste paginée d'un espace, filtrable en base : recherche (code, nom du
     * titulaire, n° de licence), statut de validation, type de demande et
     * période de dépôt. Les filtres restent actifs à travers la pagination.
     *
     * @param  string $espace  « sma » ou « sla ».
     * @param  array{search?: ?string, statut?: ?string, type?: mixed, du?: ?string, au?: ?string} $filtres
     * @param  int    $parPage Taille de page demandée (whitelist).
     * @return LengthAwarePaginator
     */
    public function paginer(string $espace, array $filtres, int $parPage = 15): LengthAwarePaginator
    {
        $parPage = in_array($parPage, self::PAR_PAGE, true) ? $parPage : 15;
        $colonneValidation = $this->colonneValidation($espace);
        $recherche = trim((string) ($filtres['search'] ?? ''));
        $statut = (string) ($filtres['statut'] ?? '');
        $type = filter_var($filtres['type'] ?? null, FILTER_VALIDATE_INT) ?: null;
        $du = $this->dateFiltre($filtres['du'] ?? null);
        $au = $this->dateFiltre($filtres['au'] ?? null);

        // Le badge de la colonne métier dépend de l'espace : examens (SMA) ou formations (SLA).
        $relations = [
            'demandeur.licence',
            $espace === 'sma' ? 'demandeur.examens:id,demandeur_id' : 'demandeur.formations:id,demandeur_id',
            'typeDemande',
            'typeLicence',
            'etatDemande',
            'imputationActive',
        ];

        return $this->pourEspace($espace)
            ->with($relations)
            ->when(mb_strlen($recherche) >= 2, fn (Builder $query) => $query->where(fn (Builder $w) => $w
                ->where('code', 'LIKE', "%{$recherche}%")
                ->orWhereHas('demandeur', fn (Builder $d) => $d->where('np', 'LIKE', "%{$recherche}%")
                    ->orWhereHas('licence', fn (Builder $l) => $l->where('numero_licence', 'LIKE', "%{$recherche}%")))))
            ->when($statut === 'a_traiter', fn (Builder $query) => $query->whereDoesntHave(
                'etatDemande',
                fn (Builder $etat) => $etat->where($colonneValidation, true)
            ))
            ->when($statut === 'validee', fn (Builder $query) => $query->whereHas(
                'etatDemande',
                fn (Builder $etat) => $etat->where($colonneValidation, true)
            ))
            ->when(! is_null($type), fn (Builder $query) => $query->where('type_demande_id', $type))
            ->when(! is_null($du), fn (Builder $query) => $query->whereDate('date', '>=', $du))
            ->when(! is_null($au), fn (Builder $query) => $query->whereDate('date', '<=', $au))
            ->latest('id')
            ->paginate($parPage)
            ->withQueryString();
    }

    /**
     * Compteurs du tableau de bord pour un espace : demandes restant à traiter et
     * demandes déjà validées, calculés sur le périmètre de la liste.
     *
     * @param  string $espace « sma » ou « sla ».
     * @return array{a_traiter: int, validees: int}
     */
    public function compteurs(string $espace): array
    {
        $colonneValidation = $this->colonneValidation($espace);

        $total = $this->pourEspace($espace)->count();
        $validees = $this->pourEspace($espace)
            ->whereHas('etatDemande', fn (Builder $etat) => $etat->where($colonneValidation, true))
            ->count();

        return ['a_traiter' => max(0, $total - $validees), 'validees' => $validees];
    }

    /**
     * Demandes validées par le service depuis le début du mois. La date de
     * validation vient de `activities` (action sm_valider / sl_valider), seule
     * source fiable : `etat_demandes.updated_at` bouge à chaque modification.
     * Les activités sont restreintes au périmètre du circuit, pour que le
     * compteur ne dépasse jamais le nombre de demandes de la liste.
     *
     * @param  string $espace « sma » ou « sla ».
     * @return int
     */
    public function compterValideesCeMois(string $espace): int
    {
        $query = DB::table('activities')
            ->join('demandes', 'demandes.id', '=', 'activities.demande_id')
            ->where('activities.action', $espace === 'sla' ? 'sl_valider' : 'sm_valider')
            ->where('activities.created_at', '>=', now()->startOfMonth());

        return ($espace === 'sla'
            ? $query->where('demandes.type_demande_id', '<>', Demande::TYPE_VISITE_MEDICALE)
            : $query->whereIn('demandes.type_demande_id', self::TYPES_SMA))
            ->distinct()
            ->count('activities.demande_id');
    }

    /**
     * Requête du périmètre correspondant à l'espace demandé.
     *
     * @param  string $espace « sma » ou « sla ».
     */
    private function pourEspace(string $espace): Builder
    {
        return $espace === 'sla' ? $this->sla() : $this->sma();
    }

    /**
     * Colonne d'état qui matérialise la validation du service : `sl_valider` pour
     * la SLA, `sm_valider` pour la SMA.
     *
     * @param  string $espace « sma » ou « sla ».
     */
    private function colonneValidation(string $espace): string
    {
        return $espace === 'sla' ? 'sl_valider' : 'sm_valider';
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
}
