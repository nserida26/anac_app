<?php

namespace App\Policies;

use App\Models\Demande;
use App\Models\MedicalExamination;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Modification du dossier d'une demande de licence (DossierDemandeService) :
 *  - le demandeur, sur ses propres demandes tant qu'il ne les a pas soumises
 *    (une demande rejetée lui revient, non soumise) ;
 *  - le PEL, à son étape : de l'annotation de la DSV à sa propre validation.
 */
class DemandePolicy
{
    use HandlesAuthorization;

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
            && (int) $demande->demandeur_id === (int) optional($user->demandeur)->id
            && !optional($etat)->demandeur_cree_demande;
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
