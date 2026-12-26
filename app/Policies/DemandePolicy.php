<?php

namespace App\Policies;

use App\Models\Demande;
use App\Models\MedicalExamination;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Droits sur une demande de licence : consultation, suppression, changement d'étape et dossier.
 *
 * Modification du dossier (DossierDemandeService) :
 *  - le demandeur, sur ses propres demandes tant qu'il ne les a pas soumises
 *    (une demande rejetée lui revient, non soumise) ;
 *  - le PEL, à son étape : de l'annotation de la DSV à sa propre validation.
 */
class DemandePolicy
{
    use HandlesAuthorization;

    /** Étape franchie par le demandeur lui-même : l'envoi de sa demande. */
    private const ETAPE_ENVOI = 'demandeur_cree_demande';

    /** Rôles autorisés à franchir chaque étape de l'instruction ; toute autre étape est refusée. */
    private const ROLES_PAR_ETAPE = [
        'dg_annoter' => ['dg'],
        'dg_valider' => ['dg'],
        'dsv_annoter' => ['dsv'],
        'dsv_valider' => ['dsv'],
        'pel_annoter' => ['admin'],
        'pel_valider' => ['admin'],
        'sm_valider' => ['sma', 'admin'],
        'sl_valider' => ['sla', 'admin'],
    ];

    /**
     * Consulter la demande depuis l'espace demandeur (fiche, paiement, facture, impression).
     *
     * @param  User  $user
     * @param  Demande  $demande
     * @return bool
     */
    public function consulter(User $user, Demande $demande): bool
    {
        $demandeur = $user->demandeur;

        return $demandeur !== null && (int) $demande->demandeur_id === (int) $demandeur->id;
    }

    /**
     * Supprimer la demande : son demandeur, tant qu'elle n'est pas soumise.
     *
     * @param  User  $user
     * @param  Demande  $demande
     * @return bool
     */
    public function supprimer(User $user, Demande $demande): bool
    {
        return $this->consulter($user, $demande) && !$this->estSoumise($demande);
    }

    /**
     * Faire franchir une étape à la demande (DemandeController::updateDemandeState).
     *
     * @param  User  $user
     * @param  Demande  $demande
     * @param  mixed  $etape  Valeur reçue du formulaire, non validée.
     * @return bool
     */
    public function changerEtat(User $user, Demande $demande, $etape): bool
    {
        if ($etape === self::ETAPE_ENVOI) {
            return $user->hasRole('user') && $this->consulter($user, $demande) && !$this->estSoumise($demande);
        }

        return is_string($etape)
            && isset(self::ROLES_PAR_ETAPE[$etape])
            && $user->hasAnyRole(self::ROLES_PAR_ETAPE[$etape]);
    }

    /**
     * Ajouter, modifier ou supprimer des éléments du dossier de la demande.
     *
     * @param  User  $user
     * @param  Demande  $demande
     * @return bool
     */
    public function modifierDossier(User $user, Demande $demande): bool
    {
        $etat = $demande->etatDemande;

        // estPel() ne regarde que la permission manage-dsv donnée directement (comme User::pel()),
        // alors que les routes admin.dossier.* vérifient can:manage-dsv : les deux doivent rester alignés.
        if ($user->estPel()) {
            return $etat && $etat->dsv_annoter && !$etat->pel_valider;
        }

        return $user->hasRole('user')
            && $this->consulter($user, $demande)
            && !$this->estSoumise($demande);
    }

    /** La demande est chez l'ANAC : son demandeur ne peut plus la modifier. */
    private function estSoumise(Demande $demande): bool
    {
        return (bool) optional($demande->etatDemande)->demandeur_cree_demande;
    }

    /**
     * Modifier, supprimer ou recharger pour modification un élément du dossier.
     *  - une visite médicale validée par l'évaluateur médical est verrouillée pour tous ;
     *  - PEL : tout autre élément ;
     *  - demandeur : un élément pas encore validé.
     *
     * @param  User  $user
     * @param  Demande  $demande  Demande de l'élément.
     * @param  Model  $element
     * @return bool|Response  Refus motivé pour une visite validée par l'évaluateur.
     */
    public function modifierElement(User $user, Demande $demande, Model $element)
    {
        if ((int) $element->demande_id !== (int) $demande->id || !$this->modifierDossier($user, $demande)) {
            return false;
        }

        // Décision médicale : ni le PEL ni le demandeur ne la remettent en cause.
        if ($element instanceof MedicalExamination && $element->valider_evaluateur) {
            return $this->deny(__('trans.visite_validee_evaluateur'));
        }

        return $user->estPel() || !$element->valider;
    }
}
