<?php

namespace App\Services;

use App\Models\Demandeur;
use App\Models\Licence;

/**
 * Recherche rapide d'un titulaire par nom ou par n° de licence (au moins 2 caractères),
 * classée par pertinence. Reprise de l'autocomplétion de l'examinateur médical,
 * partagée par tous les espaces (composant <x-recherche-titulaire>).
 */
class RechercheTitulaireService
{
    public const LONGUEUR_MIN = 2;
    public const TYPES = ['all', 'licence', 'name'];

    /** @return array<int, array> résultats dédoublonnés par titulaire, le plus pertinent d'abord */
    public function rechercher(string $terme, string $type = 'all', int $limite = 10): array
    {
        $terme = trim($terme);
        if (mb_strlen($terme) < self::LONGUEUR_MIN) {
            return [];
        }
        $type = in_array($type, self::TYPES, true) ? $type : 'all';
        $resultats = [];

        if ($type !== 'name') {
            Licence::where('numero_licence', 'LIKE', "%{$terme}%")
                ->whereHas('demandeur')
                ->with('demandeur')
                ->limit($limite)
                ->get()
                ->each(function (Licence $licence) use (&$resultats, $terme) {
                    $resultats[] = $this->format($licence->demandeur, $licence, 'licence', $this->pertinence($licence->numero_licence, $terme));
                });
        }

        if ($type !== 'licence') {
            Demandeur::where('np', 'LIKE', "%{$terme}%")
                ->with('licence')
                ->limit($limite)
                ->get()
                ->each(function (Demandeur $demandeur) use (&$resultats, $terme) {
                    $resultats[] = $this->format($demandeur, $demandeur->licence, 'name', $this->pertinence($demandeur->np, $terme));
                });
        }

        usort($resultats, fn ($a, $b) => $b['relevance'] <=> $a['relevance']);

        // Un titulaire trouvé par son nom ET sa licence n'apparaît qu'une fois.
        return array_values(collect($resultats)->unique('id')->take($limite)->all());
    }

    private function format(Demandeur $demandeur, ?Licence $licence, string $type, int $pertinence): array
    {
        return [
            'type' => $type,
            'id' => $demandeur->id,
            'np' => $demandeur->np,
            'licence_id' => optional($licence)->id,
            'licence_number' => optional($licence)->numero_licence,
            'licence_type' => optional($licence)->type_licence,
            'date_naissance' => $demandeur->date_naissance,
            'nationalite' => $demandeur->nationalite,
            'photo' => $demandeur->photo,
            'relevance' => $pertinence,
        ];
    }

    private function pertinence(?string $texte, string $terme): int
    {
        $texte = mb_strtolower((string) $texte);
        $terme = mb_strtolower($terme);

        if ($texte === $terme) {
            return 100;
        }

        return str_starts_with($texte, $terme) ? 90 : 70;
    }
}
