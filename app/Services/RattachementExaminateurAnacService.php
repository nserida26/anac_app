<?php

namespace App\Services;

use App\Models\CentreFormation;
use App\Models\Demandeur;
use App\Models\RattachementExaminateurAnac;
use Illuminate\Support\Facades\Auth;

/**
 * Un centre de formation « déclare » un Examinateur ANAC en le rattachant à sa liste.
 * Pas de validation ANAC supplémentaire : la personne est déjà autorisée par l'ANAC.
 * Chaque méthode renvoie le motif du refus, ou null si l'action est faite.
 */
class RattachementExaminateurAnacService
{
    /**
     * Rattache l'examinateur au centre ; réactive le lien s'il avait été retiré.
     *
     * @param  CentreFormation $centre
     * @param  Demandeur       $examinateur
     * @return string|null     motif du refus
     */
    public function rattacher(CentreFormation $centre, Demandeur $examinateur): ?string
    {
        if (!$examinateur->designationsExaminateur()->actives()->exists()) {
            return __('trans.rattachement_pas_examinateur_anac');
        }

        $rattachement = RattachementExaminateurAnac::firstOrNew([
            'centre_formation_id' => $centre->id,
            'demandeur_id' => $examinateur->id,
        ]);

        if ($rattachement->exists && !$rattachement->retire_le) {
            return __('trans.rattachement_deja_fait');
        }

        $rattachement->fill([
            'rattache_par' => Auth::id(),
            'retire_le' => null,
            'retire_par' => null,
        ])->save();

        return null;
    }

    /**
     * Retire l'examinateur de la liste du centre (historisé, la ligne est conservée).
     *
     * @param  RattachementExaminateurAnac $rattachement
     * @return string|null motif du refus
     */
    public function retirer(RattachementExaminateurAnac $rattachement): ?string
    {
        if ($rattachement->retire_le) {
            return __('trans.rattachement_deja_retire');
        }

        $rattachement->update(['retire_le' => now(), 'retire_par' => Auth::id()]);

        return null;
    }
}
