<?php

namespace App\Services;

use App\Models\Demande;
use App\Models\ImputationDemande;
use App\Models\User;

/**
 * Ordre des étapes d'une demande de licence. Mêmes conditions que les boutons des écrans
 * (admin, dir et sec) ; le rôle exigé par chaque étape relève de DemandePolicy::changerEtat.
 */
class EtapesDemandeLicenceService
{
    /** Envoi de la demande par son demandeur. */
    public const ENVOI = 'demandeur_cree_demande';

    /**
     * L'étape peut-elle être franchie maintenant ? Une étape déjà faite n'est plus disponible.
     *
     * @param  User  $user  Compte qui agit (le SMA ne valide pas un dossier gardé par le PEL).
     * @param  Demande  $demande
     * @param  string  $etape
     * @return bool
     */
    public function disponible(User $user, Demande $demande, string $etape): bool
    {
        $etat = $demande->etatDemande;

        if ($etape === self::ENVOI) {
            return !optional($etat)->demandeur_cree_demande;
        }
        if (!$etat || !$etat->demandeur_cree_demande || $etat->{$etape}) {
            return false;
        }

        switch ($etape) {
            case 'dg_annoter':
                return !$etat->dg_rejeter;
            case 'dsv_annoter':
                return $etat->dg_annoter && !$etat->dg_rejeter && !$etat->dsv_rejeter;
            case 'pel_annoter':
                return (bool) $etat->dsv_annoter;
            case 'sm_valider':
                return $etat->pel_annoter && $demande->estVisiteMedicale()
                    && ($user->hasRole('admin') || $demande->valideurMedical() === ImputationDemande::ROLE_SMA);
            case 'sl_valider':
                return $etat->pel_annoter && !$demande->estVisiteMedicale();
            case 'pel_valider':
                return $etat->sm_valider || $etat->sl_valider;
            case 'dsv_valider':
                return (bool) $etat->pel_valider;
            case 'dg_valider':
                return $etat->pel_valider && $etat->dsv_valider;
            default:
                return false;
        }
    }
}
