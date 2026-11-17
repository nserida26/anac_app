<?php

namespace App\Services;

use App\Models\ExamenMedical;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Rapports médicaux transmis à l'ANAC (examinateur ou centre) : liste paginée et
 * compteurs du tableau de bord SMA. La saisie reste dans RapportMedicalService.
 */
class RapportsTransmisService
{
    /** Tailles de page autorisées pour la liste. */
    public const PAR_PAGE = [10, 15, 25, 50];

    /** Statuts de validation SMA acceptés par les filtres. */
    public const STATUTS = ['a_valider', 'valide'];

    /** Aptitudes acceptées par le filtre « avis ». */
    public const APTITUDES = ['Apte', 'Inapte'];

    /** Délai au-delà duquel un rapport sans avis est considéré en retard. */
    public const DELAI_AVIS_JOURS = 15;

    /**
     * Rapports transmis, paginés et filtrables en base : recherche sur le titulaire,
     * statut de validation SMA, aptitude et période d'examen.
     *
     * @param  array{search?: ?string, statut?: ?string, avis?: ?string, du?: ?string, au?: ?string, retard?: mixed} $filtres
     * @param  int $parPage Taille de page demandée (whitelist).
     * @return LengthAwarePaginator
     */
    public function paginer(array $filtres, int $parPage = 15): LengthAwarePaginator
    {
        $parPage = in_array($parPage, self::PAR_PAGE, true) ? $parPage : 15;
        $recherche = trim((string) ($filtres['search'] ?? ''));
        $statut = (string) ($filtres['statut'] ?? '');
        $avis = (string) ($filtres['avis'] ?? '');
        $du = $this->dateFiltre($filtres['du'] ?? null);
        $au = $this->dateFiltre($filtres['au'] ?? null);
        $retard = ! empty($filtres['retard']);

        return ExamenMedical::query()
            ->transmis()
            ->with(['demandeur.licence', 'examinateur', 'evaluateur', 'centreMedical'])
            ->when(mb_strlen($recherche) >= 2, fn (Builder $query) => $query->whereHas(
                'demandeur',
                fn (Builder $d) => $d->where('np', 'LIKE', "%{$recherche}%")
            ))
            ->when($statut === 'a_valider', fn (Builder $query) => $query->where('valider_sma', false))
            ->when($statut === 'valide', fn (Builder $query) => $query->where('valider_sma', true))
            ->when(in_array($avis, self::APTITUDES, true), fn (Builder $query) => $query->where('aptitude', $avis))
            // Rapports transmis sans avis depuis plus de DELAI_AVIS_JOURS.
            ->when($retard, fn (Builder $query) => $query
                ->where('valider_evaluateur', false)
                ->whereDate('date_examen', '<', $this->dateLimiteRetard()))
            ->when(! is_null($du), fn (Builder $query) => $query->whereDate('date_examen', '>=', $du))
            ->when(! is_null($au), fn (Builder $query) => $query->whereDate('date_examen', '<=', $au))
            ->orderByDesc('date_examen')
            ->orderByDesc('id')
            ->paginate($parPage)
            ->withQueryString();
    }

    /**
     * Compteurs du tableau de bord SMA : rapports en attente de validation et
     * rapports déjà validés par la section.
     *
     * @return array{a_valider: int, valides: int}
     */
    public function compteurs(): array
    {
        $total = ExamenMedical::query()->transmis()->count();
        $aValider = ExamenMedical::query()->transmis()->where('valider_sma', false)->count();

        return ['a_valider' => $aValider, 'valides' => max(0, $total - $aValider)];
    }

    /**
     * Rapports transmis qui attendent un avis depuis plus de DELAI_AVIS_JOURS.
     *
     * @return int
     */
    public function compterEnRetard(): int
    {
        return ExamenMedical::query()
            ->transmis()
            ->where('valider_evaluateur', false)
            ->whereDate('date_examen', '<', $this->dateLimiteRetard())
            ->count();
    }

    /**
     * Rapports validés par la SMA depuis le début du mois. `updated_at` sert de
     * date de validation : aucune colonne dédiée n'existe sur `examens_medicaux`.
     *
     * @return int
     */
    public function compterValidesCeMois(): int
    {
        return ExamenMedical::query()
            ->transmis()
            ->where('valider_sma', true)
            ->where('updated_at', '>=', now()->startOfMonth())
            ->count();
    }

    /**
     * Dernière date d'examen encore dans le délai d'avis : un rapport plus ancien
     * est en retard.
     */
    private function dateLimiteRetard(): string
    {
        return today()->subDays(self::DELAI_AVIS_JOURS)->toDateString();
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
