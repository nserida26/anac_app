<?php

namespace App\Services;

use App\Models\QualificationDemandeur;
use App\Models\User;
use App\Models\ValidationLicence;

/**
 * Validation d'une licence étrangère imprimable (vue admin.licences.print) : même document
 * pour le PEL et pour le demandeur. Les appareils viennent des qualifications du dossier.
 */
class ImpressionValidationService
{
    /**
     * @param  ValidationLicence  $validation
     * @return array<string, mixed>  Variables de la vue, par nom.
     */
    public function donnees(ValidationLicence $validation): array
    {
        return [
            'validation' => $validation,
            'dg' => User::role('dg')
                ->whereHas('signature', fn ($q) => $q->whereNotNull('signature'))
                ->latest()->first(),
            'qualification_types' => $this->qualifications($validation, 'Qualification Type Machine')
                ->select('type_avions.code', 'qualification_demandeurs.date_examen')
                ->get(),
            // Un même appareil n'est cité qu'une fois, avec sa qualification la plus récente.
            'qualification_amts' => $this->qualifications($validation, 'Qualifications AMT')
                ->select(
                    'qualification_demandeurs.amt',
                    'qualification_demandeurs.date_examen',
                    'qualification_demandeurs.machine',
                    'type_avions.code'
                )
                ->get()
                ->unique('code'),
        ];
    }

    /** Qualifications du dossier portant ce libellé, avec leur type d'avion, de la plus récente à la plus ancienne. */
    private function qualifications(ValidationLicence $validation, string $libelle)
    {
        return QualificationDemandeur::join('qualifications', 'qualifications.id', 'qualification_demandeurs.qualification_id')
            ->join('type_avions', 'type_avions.id', 'qualification_demandeurs.type_avion_id')
            ->where('qualifications.libelle', $libelle)
            ->where('qualification_demandeurs.demande_id', $validation->demande_id)
            ->orderByDesc('qualification_demandeurs.id');
    }
}
