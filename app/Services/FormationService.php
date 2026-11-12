<?php

namespace App\Services;

use App\Models\Formation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Point unique d'enregistrement d'une formation (ou d'un examen) dans le dossier d'un titulaire :
 * déclaration validée par le PEL, saisie d'un titulaire formateur, rapport d'un Examinateur ANAC.
 * Attestation sur le disque public (affichée via uploads/), rapport d'examen sur le disque privé.
 */
class FormationService
{
    public const DISQUE_ATTESTATION = 'public';
    public const DOSSIER_ATTESTATIONS = 'formations/attestations';
    public const DOSSIER_RAPPORTS = 'formations/rapports';

    /**
     * @param array $attributs colonnes de la formation (attestation / rapport : chemins déjà stockés, facultatifs)
     * @param UploadedFile|null $attestation fichier à stocker (remplace attributs['attestation'])
     * @param UploadedFile|null $rapport fichier à stocker (remplace attributs['rapport'])
     */
    public function enregistrer(array $attributs, ?UploadedFile $attestation = null, ?UploadedFile $rapport = null): Formation
    {
        $stockes = [];

        try {
            if ($attestation) {
                $attributs['attestation'] = $stockes[self::DISQUE_ATTESTATION] = $attestation->store(self::DOSSIER_ATTESTATIONS, self::DISQUE_ATTESTATION);
            }
            if ($rapport) {
                $attributs['rapport'] = $stockes[Formation::DISQUE_RAPPORT] = $rapport->store(self::DOSSIER_RAPPORTS, Formation::DISQUE_RAPPORT);
            }

            return DB::transaction(fn () => Formation::create($attributs));
        } catch (\Throwable $e) {
            // Pas de fichier orphelin si l'enregistrement échoue.
            foreach ($stockes as $disque => $chemin) {
                Storage::disk($disque)->delete($chemin);
            }
            throw $e;
        }
    }
}
