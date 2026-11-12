<?php

namespace App\Services;

use App\Models\CentreFormation;
use App\Models\Demandeur;
use Illuminate\Support\Facades\DB;

/**
 * Agrément ANAC d'un instructeur (personne physique, titulaire de licence).
 * L'instructeur agréé a les fonctionnalités d'un centre de formation : il reçoit
 * le rôle « instructeur » et un espace centre_formations de type « instructeur »,
 * sur le même compte que son espace titulaire.
 */
class InstructeurService
{
    public const ROLE = 'instructeur';

    /** Renvoie le motif du refus, ou null si l'agrément est fait. */
    public function agreer(Demandeur $demandeur): ?string
    {
        $compte = $demandeur->user;
        if (!$compte) {
            return __('trans.instructeur_sans_compte');
        }

        // Un compte de centre de formation ne peut pas devenir l'espace d'un instructeur.
        $espace = CentreFormation::where('user_id', $compte->id)->first();
        if ($espace && $espace->type !== CentreFormation::TYPE_INSTRUCTEUR) {
            return __('trans.instructeur_compte_centre');
        }

        DB::transaction(function () use ($demandeur, $compte, $espace) {
            $compte->assignRole(self::ROLE);
            if (!$espace) {
                CentreFormation::create([
                    'libelle' => $demandeur->np,
                    'type' => CentreFormation::TYPE_INSTRUCTEUR,
                    'user_id' => $compte->id,
                ]);
            }
            // Ancienne case, gardée à jour par compatibilité (plus lue : le rôle fait foi).
            $demandeur->update(['is_instructeur' => true]);
        });

        return null;
    }

    /** Retire l'agrément ; l'espace et ses formations sont conservés. */
    public function retirer(Demandeur $demandeur): void
    {
        DB::transaction(function () use ($demandeur) {
            optional($demandeur->user)->removeRole(self::ROLE);
            $demandeur->update(['is_instructeur' => false]);
        });
    }
}
