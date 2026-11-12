<?php

namespace App\Policies;

use App\Models\DeclarationFormation;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Une déclaration est consultée par son centre (ou instructeur) et par l'ANAC ;
 * seul le PEL décide de ses participants.
 */
class DeclarationFormationPolicy
{
    use HandlesAuthorization;

    public const ROLES_ANAC = ['admin', 'dg', 'dsv'];

    public function view(User $user, DeclarationFormation $declaration): bool
    {
        return $user->hasAnyRole(self::ROLES_ANAC)
            || (int) optional($user->centreFormation)->id === (int) $declaration->centre_formation_id;
    }

    public function decider(User $user, DeclarationFormation $declaration): bool
    {
        return $user->estPel() && !$declaration->estTraitee();
    }
}
