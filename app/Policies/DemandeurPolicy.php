<?php

namespace App\Policies;

use App\Models\Demandeur;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/** Droits d'une compagnie sur les demandeurs qui déclarent en faire partie. */
class DemandeurPolicy
{
    use HandlesAuthorization;

    /**
     * Valider ou rejeter le rattachement, ou demander l'accès au compte : la compagnie
     * à laquelle le demandeur est rattaché, même si elle ne l'a pas encore validé.
     *
     * @param  User  $user
     * @param  Demandeur  $demandeur
     * @return bool
     */
    public function gererRattachement(User $user, Demandeur $demandeur): bool
    {
        $compagnie = $user->hasRole('compagnie') ? $user->compagnie : null;

        return $compagnie !== null && (int) $demandeur->compagnie_id === (int) $compagnie->id;
    }
}
