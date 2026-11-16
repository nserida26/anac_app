<?php

namespace App\Services;

use App\Models\Demande;
use App\Models\MedicalExamination;

/**
 * Sélection du certificat médical imprimé sur les authentifications de licence.
 *
 * Les impressions ne lisent que la table `medical_examinations`. Une visite peut être
 * rattachée à une autre demande du même demandeur (renouvellement, prorogation) : ce
 * service assure alors le repli, afin que l'aptitude médicale soit toujours imprimée.
 */
class CertificatMedicalService
{
    /** Ordre de priorité : certificat validé d'abord, puis le plus récent saisi. */
    private const TRI = 'COALESCE(valider, 0) DESC';

    /**
     * Certificat médical à imprimer sur une authentification : le dernier de la demande
     * (validé d'abord, sinon le plus récent), à défaut le dernier du demandeur toutes
     * demandes confondues. Aucune condition de validité ni d'expiration n'est appliquée :
     * le certificat s'imprime même non validé ou périmé.
     *
     * @param  Demande  $demande  Demande dont on imprime l'authentification.
     * @return MedicalExamination|null  Certificat à afficher, ou null si le demandeur n'en a aucun.
     */
    public function pourImpression(Demande $demande): ?MedicalExamination
    {
        $certificat = $demande->medicalExaminations()
            ->orderByRaw(self::TRI)
            ->orderByDesc('id')
            ->first();

        if ($certificat !== null) {
            return $certificat;
        }

        return MedicalExamination::query()
            ->whereIn('demande_id', Demande::query()
                ->where('demandeur_id', $demande->demandeur_id)
                ->select('id'))
            ->orderByRaw(self::TRI)
            ->orderByDesc('id')
            ->first();
    }
}
