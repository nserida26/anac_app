<?php

namespace App\Policies;

use App\Models\ExamenMedical;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Un rapport médical n'est visible que par son auteur (l'examinateur individuel,
 * ou le centre d'expertise médicale qui l'a envoyé), par l'évaluateur et par la
 * SMA ; chacun n'agit qu'à son étape du circuit.
 * Les fichiers confidentiels (rapport médical, rapport de l'évaluateur) restent
 * fermés à la SMA, qui ne consulte que l'attestation (voir voirDocument).
 * L'examinateur et son centre d'expertise de rattachement voient aussi, en lecture
 * seule, les rapports saisis par l'autre (voir estPartenaire).
 */
class ExamenMedicalPolicy
{
    use HandlesAuthorization;

    public function view(User $user, ExamenMedical $examen): bool
    {
        return $this->estAuteur($user, $examen)
            || $this->estPartenaire($user, $examen)
            || ($examen->estTransmis() && $user->hasAnyRole(['evaluateur', 'sma']));
    }

    /**
     * Ouvrir un fichier du rapport : l'auteur et, une fois transmis, l'évaluateur
     * ouvrent tout ; la SMA n'ouvre que les documents non confidentiels (l'attestation).
     *
     * @param  User  $user  Compte connecté.
     * @param  ExamenMedical  $examen  Rapport médical.
     * @param  string  $document  Nom de colonne (voir ExamenMedical::DOCUMENTS).
     * @return bool
     */
    public function voirDocument(User $user, ExamenMedical $examen, string $document): bool
    {
        if ($this->estAuteur($user, $examen) || $this->estPartenaire($user, $examen)) {
            return true;
        }
        if (!$examen->estTransmis()) {
            return false;
        }

        return $user->hasRole('evaluateur')
            || ($user->hasRole('sma') && !ExamenMedical::estConfidentiel($document));
    }

    /** Modifier, supprimer ou transmettre : l'auteur, tant que le rapport n'est pas transmis. */
    public function update(User $user, ExamenMedical $examen): bool
    {
        return $this->estAuteur($user, $examen) && !$examen->estTransmis();
    }

    public function delete(User $user, ExamenMedical $examen): bool
    {
        return $this->update($user, $examen);
    }

    public function transmettre(User $user, ExamenMedical $examen): bool
    {
        return $this->update($user, $examen);
    }

    /** Avis de l'évaluateur : rapport transmis, pas encore validé par un évaluateur. */
    public function evaluer(User $user, ExamenMedical $examen): bool
    {
        return $user->hasRole('evaluateur') && $examen->estTransmis() && !$examen->valider_evaluateur;
    }

    /** La SMA relance tant que l'évaluateur n'a pas validé. */
    public function relancer(User $user, ExamenMedical $examen): bool
    {
        return $user->hasRole('sma') && $examen->estTransmis() && !$examen->valider_evaluateur;
    }

    public function validerSma(User $user, ExamenMedical $examen): bool
    {
        return $user->hasRole('sma') && $examen->valider_evaluateur && !$examen->valider_sma;
    }

    /**
     * Partenaire du rapport (lecture seule, documents confidentiels compris) :
     *  - le centre d'expertise, pour un rapport saisi par un examinateur qui lui est rattaché ;
     *  - l'examinateur, pour un rapport saisi en son nom par un centre.
     *
     * @param  User  $user  Compte connecté.
     * @param  ExamenMedical  $examen  Rapport médical.
     * @return bool
     */
    private function estPartenaire(User $user, ExamenMedical $examen): bool
    {
        if ($examen->centre_medical_id) {
            return $user->hasRole('examinateur')
                && (int) optional($user->examinateur)->id === (int) $examen->examinateur_id;
        }

        $centreRattachement = optional($examen->examinateur)->centre_medical_id;

        return $centreRattachement
            && $user->hasRole('centre_medical')
            && (int) optional($user->centreMedical)->id === (int) $centreRattachement;
    }

    private function estAuteur(User $user, ExamenMedical $examen): bool
    {
        // Envoyé par un centre : seul le compte de ce centre en est l'auteur.
        if ($examen->centre_medical_id) {
            return $user->hasRole('centre_medical')
                && (int) optional($user->centreMedical)->id === (int) $examen->centre_medical_id;
        }

        return $user->hasRole('examinateur')
            && (int) optional($user->examinateur)->id === (int) $examen->examinateur_id;
    }
}
