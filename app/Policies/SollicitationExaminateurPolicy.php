<?php

namespace App\Policies;

use App\Models\SollicitationExaminateur;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Une sollicitation appartient au centre (ou à l'instructeur) qui l'a émise
 * et à l'Examinateur ANAC sollicité ; l'ANAC la consulte.
 */
class SollicitationExaminateurPolicy
{
    use HandlesAuthorization;

    /** Examinateur sollicité : accepter, refuser, déposer le rapport. */
    public function repondre(User $user, SollicitationExaminateur $sollicitation): bool
    {
        $demandeurId = (int) optional($user->demandeur)->id;

        return $demandeurId !== 0 && $demandeurId === (int) optional($sollicitation->designation)->demandeur_id;
    }

    /** Centre émetteur : suivre, annuler. */
    public function gerer(User $user, SollicitationExaminateur $sollicitation): bool
    {
        return (int) optional($user->centreFormation)->id === (int) $sollicitation->centre_formation_id;
    }
}
