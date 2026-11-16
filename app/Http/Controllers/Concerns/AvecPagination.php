<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

/**
 * Normalise la pagination côté serveur des listes de l'espace d'administration.
 *
 * Les modèles déclarent un $perPage propre à leur écran ; les listes refondues
 * imposent une valeur unique et une liste fermée d'options, afin que le nombre
 * d'éléments par page reste identique d'une page à l'autre et qu'aucune valeur
 * arbitraire venue de la requête ne puisse atteindre le paginateur.
 */
trait AvecPagination
{
    /**
     * Valeurs proposées dans la modale de filtres.
     *
     * @var array<int, int>
     */
    protected $perPageOptions = [10, 15, 25, 50, 100];

    /**
     * Nombre d'éléments par page appliqué lorsque la requête n'en demande pas un valide.
     *
     * @var int
     */
    protected $perPageParDefaut = 15;

    /**
     * Résout le nombre d'éléments par page demandé par la requête.
     *
     * @param  \Illuminate\Http\Request $request
     * @return int
     */
    protected function perPage(Request $request): int
    {
        $demande = (int) $request->input('per_page', $this->perPageParDefaut);

        return in_array($demande, $this->perPageOptions, true)
            ? $demande
            : $this->perPageParDefaut;
    }
}
