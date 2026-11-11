<?php

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Registre des titulaires : une ligne par titulaire, construite à partir de sa dernière
 * visite médicale prise dans les deux sources :
 *  - visites jointes aux demandes (medical_examinations, centre médical) ;
 *  - rapports transmis par un CEMPA ou un examinateur médical (examens_medicaux).
 * Échéance = date de la visite + validité en mois. Tri, recherche et pagination en base.
 */
class RegistreTitulairesService
{
    /** Une échéance à moins de N jours est signalée. */
    public const SEUIL_ALERTE_JOURS = 30;
    /** Au-delà, la validité est suspecte (saisie en jours ?) et l'échéance est « à vérifier ». */
    public const VALIDITE_MAX_MOIS = 60;

    public const TRIS = ['np', 'date_examen', 'echeance'];
    public const FILTRES_VALIDITE = ['valide', 'bientot', 'expiree'];

    /**
     * @param array{search?: ?string, validite?: ?string, tri?: ?string, sens?: ?string} $filtres
     */
    public function paginer(array $filtres, int $parPage = 20): LengthAwarePaginator
    {
        $tri = in_array($filtres['tri'] ?? null, self::TRIS, true) ? $filtres['tri'] : 'echeance';
        $sens = ($filtres['sens'] ?? null) === 'desc' ? 'desc' : 'asc';
        $recherche = trim((string) ($filtres['search'] ?? ''));
        $aujourdhui = today()->toDateString();
        $alerte = today()->addDays(self::SEUIL_ALERTE_JOURS)->toDateString();

        return DB::query()->fromSub($this->registre(), 'registre')
            ->when(mb_strlen($recherche) >= 2, function (Builder $q) use ($recherche) {
                $terme = '%' . $recherche . '%';
                $q->where(fn ($w) => $w->where('np', 'LIKE', $terme)
                    ->orWhereExists(fn ($l) => $l->from('licences')->whereColumn('licences.demandeur_id', 'registre.demandeur_id')
                        ->where('licences.numero_licence', 'LIKE', $terme)));
            })
            ->when(($filtres['validite'] ?? null) === 'expiree', fn ($q) => $q->where('echeance', '<', $aujourdhui))
            ->when(($filtres['validite'] ?? null) === 'bientot', fn ($q) => $q->whereBetween('echeance', [$aujourdhui, $alerte]))
            ->when(($filtres['validite'] ?? null) === 'valide', fn ($q) => $q->where('echeance', '>', $alerte))
            ->orderBy($tri, $sens)
            ->orderBy('np')
            ->paginate($parPage)
            ->withQueryString();
    }

    /** Statut d'échéance d'une ligne : valide, bientot ou expiree. */
    public function statut(?string $echeance): string
    {
        if (!$echeance || $echeance < today()->toDateString()) {
            return 'expiree';
        }

        return $echeance <= today()->addDays(self::SEUIL_ALERTE_JOURS)->toDateString() ? 'bientot' : 'valide';
    }

    /** Dernière visite de chaque titulaire, avec son n° de licence le plus récent. */
    private function registre(): Builder
    {
        $classees = DB::query()->fromSub($this->visites(), 'v')
            ->selectRaw('v.*, ROW_NUMBER() OVER (PARTITION BY v.demandeur_id ORDER BY v.date_examen DESC, v.source DESC) AS rang');

        return DB::table('demandeurs as dem')
            ->joinSub($classees, 'r', fn ($j) => $j->on('r.demandeur_id', '=', 'dem.id')->where('r.rang', '=', 1))
            ->selectRaw('dem.id AS demandeur_id, dem.np, r.date_examen, r.validite, r.lieu, r.nature, r.evaluateur, r.source,
                DATE_ADD(r.date_examen, INTERVAL r.validite MONTH) AS echeance,
                (SELECT l.numero_licence FROM licences l WHERE l.demandeur_id = dem.id ORDER BY l.date_expiration DESC LIMIT 1) AS numero_licence');
    }

    /** Toutes les visites des deux sources, au même format. */
    private function visites(): Builder
    {
        // Visites jointes aux demandes : réalisées dans un centre médical ; évaluateur = celui de la demande.
        $demandes = DB::table('medical_examinations as me')
            ->join('demandes as d', 'd.id', '=', 'me.demande_id')
            ->leftJoin('centre_medicals as cm', 'cm.id', '=', 'me.centre_medical_id')
            ->leftJoin('users as u', 'u.id', '=', 'd.evaluateur_id')
            ->leftJoin('evaluateurs as ev', 'ev.user_id', '=', 'd.evaluateur_id')
            ->selectRaw("d.demandeur_id, me.date_examen, me.validite,
                CONVERT(cm.libelle USING utf8mb4) AS lieu, 'centre' AS nature,
                CASE WHEN me.valider_evaluateur = 1 THEN CONVERT(COALESCE(ev.np, u.email) USING utf8mb4) END AS evaluateur,
                'demande' AS source");

        // Rapports transmis par un CEMPA ou un examinateur ; validité retenue par l'évaluateur sinon celle de l'examinateur.
        $rapports = DB::table('examens_medicaux as em')
            ->leftJoin('centre_medicals as cm', 'cm.id', '=', 'em.centre_medical_id')
            ->leftJoin('examinateurs as ex', 'ex.id', '=', 'em.examinateur_id')
            ->leftJoin('evaluateurs as ev', 'ev.id', '=', 'em.evaluateur_id')
            ->where('em.valider_examinateur', true)
            ->selectRaw("em.demandeur_id, em.date_examen, COALESCE(NULLIF(em.validite_evaluateur, 0), em.validite) AS validite,
                CONVERT(CONCAT_WS(' – ', ex.np, cm.libelle) USING utf8mb4) AS lieu,
                CASE WHEN em.examinateur_id IS NULL THEN 'centre' ELSE 'examinateur' END AS nature,
                CASE WHEN em.valider_evaluateur = 1 THEN CONVERT(ev.np USING utf8mb4) END AS evaluateur,
                'rapport' AS source");

        return $demandes->unionAll($rapports);
    }
}
