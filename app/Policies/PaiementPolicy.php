<?php

namespace App\Policies;

use App\Models\Paiement;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/** Droits sur le paiement d'une demande de licence. */
class PaiementPolicy
{
    use HandlesAuthorization;

    /**
     * Payer au nom de la compagnie : seulement pour un demandeur qui lui est rattaché.
     *
     * @param  User  $user
     * @param  Paiement  $paiement
     * @return bool
     */
    public function payerPourCompagnie(User $user, Paiement $paiement): bool
    {
        $demandeur = optional($paiement->demande)->demandeur;

        return $demandeur !== null && $user->can('gererRattachement', $demandeur);
    }
}
